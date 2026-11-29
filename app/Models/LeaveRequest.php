<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'artist_name',
        'leave_type',
        'start_date',
        'end_date',
        'duration_days',
        'reason',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'duration_days' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Format rentang tanggal cuti agar rapi untuk tampilan tabel & riwayat.
     */
    public function getFormattedDateRangeAttribute(): string
    {
        if (! $this->start_date || ! $this->end_date) {
            return '-';
        }

        if ($this->start_date->isSameDay($this->end_date)) {
            return $this->start_date->format('d M Y');
        }

        if ($this->start_date->format('M Y') === $this->end_date->format('M Y')) {
            return $this->start_date->format('d').'–'.$this->end_date->format('d M Y');
        }

        return $this->start_date->format('d M Y').' – '.$this->end_date->format('d M Y');
    }

    /**
     * Ambil daftar pengajuan cuti yang sudah disetujui untuk tanggal tertentu.
     *
     * @return Collection<int, self>
     */
    public static function approvedForDate(string $date): Collection
    {
        return self::query()
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->get();
    }

    /**
     * Cek apakah seorang nail artist sedang dalam masa cuti yang sudah disetujui pada tanggal tertentu.
     */
    public static function isArtistOnLeave(User $artist, string $date): bool
    {
        return self::query()
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->where(function ($query) use ($artist) {
                $query->where('user_id', $artist->id)
                    ->orWhere('artist_name', $artist->name);
            })
            ->exists();
    }

    /**
     * Kelompokkan cuti yang sudah disetujui berdasarkan tanggal (YYYY-MM-DD).
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function approvedLeavesByDate(?string $fromDate = null, ?User $artist = null): array
    {
        $query = self::query()
            ->where('status', 'disetujui')
            ->orderBy('start_date');

        if ($fromDate !== null) {
            $query->whereDate('end_date', '>=', $fromDate);
        }

        if ($artist !== null) {
            $query->where(function ($sub) use ($artist) {
                $sub->where('user_id', $artist->id)
                    ->orWhere('artist_name', $artist->name);
            });
        }

        $grouped = [];
        foreach ($query->get() as $leave) {
            if (! $leave->start_date || ! $leave->end_date) {
                continue;
            }

            $period = CarbonPeriod::create($leave->start_date, $leave->end_date);
            foreach ($period as $day) {
                $dateKey = $day->toDateString();
                $grouped[$dateKey][] = [
                    'id' => $leave->id,
                    'artist_name' => $leave->artist_name,
                    'leave_type' => $leave->leave_type,
                    'reason' => $leave->reason,
                    'date_range' => $leave->formatted_date_range,
                ];
            }
        }

        return $grouped;
    }
}
