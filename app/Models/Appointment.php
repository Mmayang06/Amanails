<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'user_id',
        'artist_id',
        'client_name',
        'client_phone',
        'client_type',
        'appointment_date',
        'time_slot',
        'station',
        'guests',
        'design_type',
        'custom_design_image',
        'custom_design_note',
        'dp_amount',
        'dp_payment_method',
        'dp_payment_proof',
        'dp_status',
        'payment_source',
        'midtrans_order_id',
        'midtrans_transaction_id',
        'midtrans_payment_type',
        'midtrans_snap_token',
        'midtrans_payload',
        'dp_expires_at',
        'dp_paid_at',
        'dp_verified_by',
        'dp_verified_at',
        'initial_total',
        'addons_total',
        'final_total',
        'final_payment_method',
        'final_payment_status',
        'status',
        'total_duration',
        'notes',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'guests' => 'integer',
        'dp_amount' => 'integer',
        'dp_expires_at' => 'datetime',
        'dp_paid_at' => 'datetime',
        'dp_verified_at' => 'datetime',
        'midtrans_payload' => 'array',
        'initial_total' => 'integer',
        'addons_total' => 'integer',
        'final_total' => 'integer',
        'total_duration' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $appointment): void {
            // Booking baru yang masih menunggu belum terverifikasi/terbayar otomatis
            if (
                in_array($appointment->status, ['Menunggu', 'Menunggu Pembayaran'], true)
                && empty($appointment->dp_verified_at)
                && empty($appointment->dp_paid_at)
            ) {
                $appointment->dp_status = 'pending';
            }
        });
    }

    /**
     * Tandai otomatis booking DP yang melewati batas waktu 15 menit sebagai kedaluwarsa.
     */
    public static function expireOverduePending(): int
    {
        return static::where('dp_status', 'pending')
            ->whereNotNull('dp_expires_at')
            ->where('dp_expires_at', '<=', now())
            ->update([
                'dp_status' => 'expired',
                'status' => 'Dibatalkan',
                'updated_at' => now(),
            ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dp_verified_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AppointmentItem::class);
    }

    /**
     * Accessor URL gambar desain custom jika ada.
     */
    public function getCustomDesignUrlAttribute(): ?string
    {
        if (! $this->custom_design_image) {
            return null;
        }

        if (str_starts_with($this->custom_design_image, 'http://') || str_starts_with($this->custom_design_image, 'https://')) {
            return $this->custom_design_image;
        }

        return asset('storage/'.$this->custom_design_image);
    }

    /**
     * Accessor URL gambar bukti transfer DP jika ada.
     */
    public function getDpProofUrlAttribute(): ?string
    {
        if (! $this->dp_payment_proof) {
            return null;
        }

        if (str_starts_with($this->dp_payment_proof, 'http://') || str_starts_with($this->dp_payment_proof, 'https://')) {
            return $this->dp_payment_proof;
        }

        if (file_exists(public_path($this->dp_payment_proof))) {
            return asset($this->dp_payment_proof);
        }

        return asset('storage/'.$this->dp_payment_proof);
    }

    /**
     * Hitung ulang total dari item layanan dan simpan ke database.
     */
    public function recalculateTotals(): void
    {
        $initialSum = (int) $this->items()->where('is_addon', false)->sum('price');
        $addonsSum = (int) $this->items()->where('is_addon', true)->sum('price');
        $totalDuration = (int) $this->items()->sum('duration');

        $this->initial_total = $initialSum * max(1, $this->guests);
        $this->addons_total = $addonsSum;
        $this->final_total = $this->initial_total + $this->addons_total;
        $this->total_duration = $totalDuration > 0 ? $totalDuration : $this->total_duration;
        $this->save();
    }
}
