<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    /**
     * Notification Webhook dari Midtrans (otomatis update status DP & jadwal).
     */
    public function webhook(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();

        if (! $midtrans->verifySignature($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $appointment = Appointment::where('midtrans_order_id', $orderId)->first();

        if (! $appointment) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $midtrans->applyMidtransPayload($appointment, $payload);

        return response()->json([
            'success' => true,
            'booking_code' => $appointment->booking_code,
            'dp_status' => $appointment->dp_status,
            'status' => $appointment->status,
        ]);
    }

    /**
     * Buat atau ganti channel pembayaran Core API (QRIS / BCA VA / Mandiri Bill) pada modal buyer.
     */
    public function charge(Request $request, Appointment $appointment, MidtransService $midtrans): JsonResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:qris,bca,mandiri'],
        ]);

        if ($appointment->dp_status === 'verified') {
            return response()->json([
                'success' => true,
                'already_paid' => true,
                'dp_status' => $appointment->dp_status,
                'status' => $appointment->status,
                'message' => 'Pembayaran DP untuk '.$appointment->booking_code.' sudah diterima.',
            ]);
        }

        if ($appointment->dp_status === 'expired' || ($appointment->dp_expires_at && $appointment->dp_expires_at->isPast())) {
            Appointment::expireOverduePending();

            return response()->json([
                'success' => false,
                'message' => 'Batas waktu pembayaran 15 menit sudah habis. Silakan buat reservasi baru.',
            ], 422);
        }

        try {
            $appointment->loadMissing('user');
            $chargeData = $midtrans->chargeCoreApi($appointment, $validated['channel']);

            return response()->json([
                'success' => true,
                'appointment_id' => $appointment->id,
                'booking_code' => $appointment->booking_code,
                'charge' => $chargeData,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cek status pembayaran DP untuk modal buyer (sekalian fallback sync di localhost).
     */
    public function status(Appointment $appointment, MidtransService $midtrans): JsonResponse
    {
        Appointment::expireOverduePending();
        $appointment->refresh();

        if (
            $appointment->dp_status === 'pending'
            && $appointment->midtrans_order_id
            && $midtrans->isConfigured()
        ) {
            try {
                $remote = $midtrans->getTransactionStatus($appointment->midtrans_order_id);
                $appointment = $midtrans->applyMidtransPayload($appointment, $remote);
            } catch (\Throwable $e) {
                // Abaikan error sementara jika transaksi belum dibuat/terbaca di Midtrans
            }
        }

        return response()->json([
            'success' => true,
            'booking_code' => $appointment->booking_code,
            'dp_status' => $appointment->dp_status,
            'status' => $appointment->status,
            'dp_amount' => $appointment->dp_amount,
            'dp_expires_at' => $appointment->dp_expires_at?->toIso8601String(),
            'dp_paid_at' => $appointment->dp_paid_at?->toIso8601String(),
        ]);
    }
}
