<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    private bool $isProduction;

    private string $serverKey;

    private string $clientKey;

    private string $signatureKey;

    private int $expiryMinutes;

    public function __construct()
    {
        $this->isProduction = (bool) config('services.midtrans.is_production', false);
        $this->serverKey = trim((string) config('services.midtrans.server_key', ''));
        $this->clientKey = trim((string) config('services.midtrans.client_key', ''));
        $this->signatureKey = trim((string) config('services.midtrans.signature_key', ''));
        $this->expiryMinutes = max(1, (int) config('services.midtrans.expiry_minutes', 15));
    }

    public function isConfigured(): bool
    {
        return $this->serverKey !== '' && $this->clientKey !== '';
    }

    public function clientKey(): string
    {
        return $this->clientKey;
    }

    public function expiryMinutes(): int
    {
        return $this->expiryMinutes;
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function snapApiBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/v1'
            : 'https://app.sandbox.midtrans.com/snap/v1';
    }

    private function coreApiBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    private function httpClient(int $timeoutSeconds = 20): PendingRequest
    {
        $client = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->timeout($timeoutSeconds);

        $caInfo = trim((string) ini_get('curl.cainfo'));
        $caFile = trim((string) ini_get('openssl.cafile'));
        $hasSystemCa = ($caInfo !== '' && is_file($caInfo)) || ($caFile !== '' && is_file($caFile));

        if (! $hasSystemCa && ! $this->isProduction && app()->environment('local')) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    /**
     * Buat transaksi Midtrans Snap untuk pembayaran DP saja (batas waktu 15 menit).
     */
    public function createSnapTransaction(Appointment $appointment): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans Server Key / Client Key belum dikonfigurasi di file .env.');
        }

        $orderId = $appointment->midtrans_order_id ?: ('DP-'.$appointment->booking_code.'-'.time());
        $expiresAt = $appointment->dp_expires_at ?: now()->addMinutes($this->expiryMinutes);

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $appointment->dp_amount,
            ],
            'item_details' => [
                [
                    'id' => 'DP-'.$appointment->booking_code,
                    'price' => (int) $appointment->dp_amount,
                    'quantity' => 1,
                    'name' => 'DP Reservasi Amanails ('.$appointment->booking_code.')',
                ],
            ],
            'customer_details' => array_filter([
                'first_name' => $appointment->client_name,
                'phone' => $appointment->client_phone,
                'email' => $appointment->user?->email,
            ]),
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $this->expiryMinutes,
            ],
        ];

        $response = $this->httpClient(20)
            ->post($this->snapApiBaseUrl().'/transactions', $payload);

        if (! $response->successful()) {
            $errMsg = $response->json('error_messages.0') ?? $response->body();
            throw new RuntimeException('Gagal membuat transaksi Midtrans: '.$errMsg);
        }

        $data = $response->json() ?? [];
        $token = (string) ($data['token'] ?? '');

        if ($token === '') {
            throw new RuntimeException('Midtrans tidak mengembalikan Snap Token.');
        }

        $appointment->update([
            'payment_source' => 'midtrans',
            'midtrans_order_id' => $orderId,
            'midtrans_snap_token' => $token,
            'dp_expires_at' => $expiresAt,
        ]);

        return [
            'token' => $token,
            'redirect_url' => $data['redirect_url'] ?? null,
            'order_id' => $orderId,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Buat transaksi Midtrans Core API langsung (QRIS, BCA VA, atau Mandiri Bill)
     * agar UI modal pembayaran custom Amanails tetap utuh.
     */
    public function chargeCoreApi(Appointment $appointment, string $channel = 'qris'): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans Server Key / Client Key belum dikonfigurasi di file .env.');
        }

        $channel = in_array($channel, ['qris', 'bca', 'mandiri'], true) ? $channel : 'qris';

        // Best-effort batalkan order pending sebelumnya jika buyer ganti channel sebelum bayar
        if (! empty($appointment->midtrans_order_id) && $appointment->dp_status === 'pending') {
            try {
                $this->httpClient(8)->post($this->coreApiBaseUrl().'/'.$appointment->midtrans_order_id.'/cancel');
            } catch (\Throwable $e) {
                // Abaikan jika order lama belum/tidak bisa dibatalkan
            }
        }

        $orderId = 'DP-'.$appointment->booking_code.'-'.strtoupper($channel).'-'.time();
        $expiresAt = $appointment->dp_expires_at ?: now()->addMinutes($this->expiryMinutes);

        $remainingMinutes = max(1, (int) ceil(now()->diffInSeconds($expiresAt, false) / 60));
        $durationMinutes = min($this->expiryMinutes, $remainingMinutes);

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $appointment->dp_amount,
            ],
            'item_details' => [
                [
                    'id' => 'DP-'.$appointment->booking_code,
                    'price' => (int) $appointment->dp_amount,
                    'quantity' => 1,
                    'name' => 'DP Reservasi Amanails ('.$appointment->booking_code.')',
                ],
            ],
            'customer_details' => array_filter([
                'first_name' => $appointment->client_name,
                'phone' => $appointment->client_phone,
                'email' => $appointment->user?->email,
            ]),
            'custom_expiry' => [
                'expiry_duration' => $durationMinutes,
                'unit' => 'minute',
            ],
        ];

        if ($channel === 'bca') {
            $payload['payment_type'] = 'bank_transfer';
            $payload['bank_transfer'] = ['bank' => 'bca'];
        } elseif ($channel === 'mandiri') {
            $payload['payment_type'] = 'echannel';
            $payload['echannel'] = [
                'bill_info1' => 'DP Amanails:',
                'bill_info2' => $appointment->booking_code,
            ];
        } else {
            $payload['payment_type'] = 'qris';
        }

        $response = $this->httpClient(20)
            ->post($this->coreApiBaseUrl().'/charge', $payload);

        $data = $response->json() ?? [];
        $statusCode = (string) ($data['status_code'] ?? '');
        if (! $response->successful() || ! in_array($statusCode, ['200', '201'], true)) {
            $errMsg = $data['status_message'] ?? $response->body();
            throw new RuntimeException('Gagal membuat pembayaran Midtrans: '.$errMsg);
        }

        $qrUrl = null;
        if (! empty($data['actions']) && is_array($data['actions'])) {
            foreach ($data['actions'] as $action) {
                if (in_array($action['name'] ?? '', ['generate-qr-code', 'generate-qr-code-v2'], true) && ! empty($action['url'])) {
                    $qrUrl = (string) $action['url'];
                    if (($action['name'] ?? '') === 'generate-qr-code') {
                        break;
                    }
                }
            }
        }

        $vaNumber = $data['va_numbers'][0]['va_number'] ?? null;
        $billerCode = $data['biller_code'] ?? null;
        $billKey = $data['bill_key'] ?? null;

        $appointment->update([
            'payment_source' => 'midtrans',
            'dp_payment_method' => $data['payment_type'] ?? ($channel === 'mandiri' ? 'echannel' : ($channel === 'bca' ? 'bank_transfer' : 'qris')),
            'midtrans_order_id' => $data['order_id'] ?? $orderId,
            'midtrans_transaction_id' => $data['transaction_id'] ?? null,
            'midtrans_payment_type' => $data['payment_type'] ?? null,
            'midtrans_payload' => $data,
            'dp_expires_at' => $expiresAt,
        ]);

        return [
            'channel' => $channel,
            'order_id' => $appointment->midtrans_order_id,
            'transaction_id' => $appointment->midtrans_transaction_id,
            'payment_type' => $appointment->midtrans_payment_type,
            'qr_url' => $qrUrl,
            'qr_string' => $data['qr_string'] ?? null,
            'va_number' => $vaNumber,
            'biller_code' => $billerCode,
            'bill_key' => $billKey,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_label' => $expiresAt->timezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i').' WIB',
        ];
    }

    /**
     * Ambil status terbaru transaksi dari Midtrans Core API.
     */
    public function getTransactionStatus(string $orderId): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Midtrans Server Key belum dikonfigurasi di file .env.');
        }

        $response = $this->httpClient(15)
            ->get($this->coreApiBaseUrl().'/'.$orderId.'/status');

        if (! $response->successful()) {
            $errMsg = $response->json('status_message') ?? $response->body();
            throw new RuntimeException('Gagal cek status Midtrans: '.$errMsg);
        }

        return $response->json() ?? [];
    }

    /**
     * Validasi signature_key dari webhook Midtrans (SHA-512).
     */
    public function verifySignature(array $payload): bool
    {
        $secret = $this->signatureKey !== '' ? $this->signatureKey : $this->serverKey;
        if ($secret === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$secret);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Sinkronkan status appointment berdasarkan payload notifikasi / status Midtrans.
     */
    public function applyMidtransPayload(Appointment $appointment, array $payload): Appointment
    {
        $txStatus = strtolower((string) ($payload['transaction_status'] ?? 'pending'));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
        $paymentType = (string) ($payload['payment_type'] ?? $appointment->midtrans_payment_type ?? '');

        $appointment->payment_source = 'midtrans';
        $appointment->midtrans_transaction_id = $payload['transaction_id'] ?? $appointment->midtrans_transaction_id;
        $appointment->midtrans_payment_type = $paymentType !== '' ? $paymentType : $appointment->midtrans_payment_type;
        $appointment->midtrans_payload = $payload;

        if ($paymentType !== '') {
            $appointment->dp_payment_method = $paymentType;
        }

        $isSettled = $txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept');

        if ($isSettled) {
            $paidAt = ! empty($payload['settlement_time'])
                ? Carbon::parse($payload['settlement_time'])
                : ($appointment->dp_paid_at ?? now());

            $appointment->dp_status = 'verified';
            $appointment->dp_paid_at = $paidAt;
            $appointment->dp_verified_at = $appointment->dp_verified_at ?? $paidAt;

            if (! in_array($appointment->status, ['Sedang Berlangsung', 'Selesai'], true)) {
                $appointment->status = 'Terkonfirmasi';
            }
        } elseif ($txStatus === 'expire') {
            $appointment->dp_status = 'expired';
            if (! in_array($appointment->status, ['Sedang Berlangsung', 'Selesai'], true)) {
                $appointment->status = 'Dibatalkan';
            }
        } elseif (in_array($txStatus, ['deny', 'cancel', 'failure'], true)) {
            $appointment->dp_status = 'rejected';
            if (! in_array($appointment->status, ['Sedang Berlangsung', 'Selesai'], true)) {
                $appointment->status = 'Dibatalkan';
            }
        } else {
            // pending / authorize
            $appointment->dp_status = 'pending';
            if (! in_array($appointment->status, ['Sedang Berlangsung', 'Selesai', 'Terkonfirmasi'], true)) {
                $appointment->status = 'Menunggu Pembayaran';
            }
        }

        $appointment->save();

        return $appointment;
    }
}
