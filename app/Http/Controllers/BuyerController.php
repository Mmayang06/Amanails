<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentItem;
use App\Models\LeaveRequest;
use App\Models\Service;
use App\Models\User;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BuyerController extends Controller
{
    /**
     * Daftar slot jam standar studio per hari.
     *
     * @return array<int, string>
     */
    private function studioTimeSlots(): array
    {
        return [
            '09:00 - 10:00 WIB',
            '10:15 - 11:30 WIB',
            '11:45 - 13:00 WIB',
            '13:30 - 14:45 WIB',
            '15:00 - 16:30 WIB',
            '16:45 - 18:00 WIB',
            '18:30 - 19:45 WIB',
        ];
    }

    /**
     * Tampilkan katalog layanan (POV Buyer - Sela).
     */
    public function katalog(Request $request): View
    {
        $categories = [
            ['id' => 'all', 'name' => 'Semua'],
            ['id' => 'gel-polish', 'name' => 'Gel Polish'],
            ['id' => 'nail-art-custom', 'name' => 'Nail art custom'],
            ['id' => 'nail-extension', 'name' => 'Nail Extension'],
        ];

        $services = Service::where('is_active', true)
            ->where('service_type', 'catalog')
            ->get();

        return view('buyer.katalog', compact('categories', 'services'));
    }

    /**
     * Tampilkan jadwal ketersediaan (POV Buyer - Liat Jadwal Avail).
     */
    public function jadwal(Request $request, MidtransService $midtrans): View
    {
        Appointment::expireOverduePending();

        $allServices = Service::where('is_active', true)
            ->where('service_type', 'catalog')
            ->get();

        $manicureServices = Service::where('is_active', true)
            ->where('service_type', 'manicure')
            ->get();

        $removeServices = Service::where('is_active', true)
            ->where('service_type', 'remove')
            ->get();

        $selectedServicesRaw = $request->query('services', '3');
        $selectedServiceIds = array_filter(explode(',', (string) $selectedServicesRaw));

        $rebookData = null;
        $rebookCode = $request->query('rebook');
        if ($rebookCode && Auth::check()) {
            $prevAppt = Appointment::with('items')
                ->where('booking_code', $rebookCode)
                ->where('user_id', Auth::id())
                ->first();

            if ($prevAppt) {
                $manicureItem = $prevAppt->items->firstWhere('item_type', 'manicure');
                $nailArtItem = $prevAppt->items->firstWhere('item_type', 'nail_art');
                $removeItem = $prevAppt->items->firstWhere('item_type', 'remove');

                $rebookData = [
                    'booking_code' => $prevAppt->booking_code,
                    'manicure_id' => $manicureItem?->service_id,
                    'nail_art_id' => $nailArtItem?->service_id,
                    'remove_id' => $removeItem?->service_id,
                    'design_type' => $prevAppt->design_type ?? 'catalog',
                    'custom_design_note' => $prevAppt->custom_design_note,
                    'guests' => $prevAppt->guests ?? 1,
                ];

                if ($nailArtItem?->service_id) {
                    $selectedServiceIds = [(string) $nailArtItem->service_id];
                }
            }
        }

        $primaryServiceId = ! empty($selectedServiceIds) ? (int) $selectedServiceIds[0] : 3;
        $primaryService = $allServices->firstWhere('id', $primaryServiceId) ?? $allServices->first();

        if (! $primaryService) {
            $primaryService = new Service([
                'id' => 3,
                'name' => 'Handpainted Custom Nail Art',
                'service_type' => 'catalog',
                'price' => 180000,
                'duration' => 90,
                'uploaded_by' => 'Aurel',
                'image' => 'nails/gallery-3.jpg',
                'is_active' => true,
            ]);
        }

        // Ambil roster Nail Artist & Admin dari database users
        $staffUsers = User::whereIn('role', ['nail_artist', 'admin'])->get();
        $roster = [];
        foreach ($staffUsers as $staff) {
            $roster[$staff->name] = [
                'id' => $staff->id,
                'name' => $staff->name,
                'role' => $staff->role === 'admin' ? 'Admin & Lead Technician' : 'Nail Artist',
                'specialty' => $staff->specialty ?? 'Nail Art Specialist',
                'avatar' => asset($staff->avatar ?? 'img/tech-1.jpg'),
            ];
        }

        // Ambil semua appointment aktif dari database untuk menghitung slot terpakai & tanggal penuh
        $today = Carbon::today()->toDateString();
        $activeAppointments = Appointment::with('artist')
            ->where('appointment_date', '>=', $today)
            ->where('status', '!=', 'Dibatalkan')
            ->get();

        $studioSlots = $this->studioTimeSlots();
        $bookedSlotsByDate = [];
        $fullyBookedDates = [];

        foreach ($activeAppointments->groupBy(fn ($a) => $a->appointment_date->toDateString()) as $dateStr => $apptsOnDate) {
            $bookedTimes = $apptsOnDate->pluck('time_slot')->unique()->values()->all();
            $bookedSlotsByDate[$dateStr] = $bookedTimes;

            if (count($bookedTimes) >= count($studioSlots)) {
                $fullyBookedDates[] = $dateStr;
            }
        }

        $approvedLeavesByDate = LeaveRequest::approvedLeavesByDate($today);
        $totalNailArtists = $staffUsers->where('role', 'nail_artist')->count();

        foreach ($approvedLeavesByDate as $dateStr => $leavesOnDate) {
            $onLeaveNamesOnDate = collect($leavesOnDate)->pluck('artist_name')->unique()->count();
            if ($totalNailArtists > 0 && $onLeaveNamesOnDate >= $totalNailArtists && ! in_array($dateStr, $fullyBookedDates, true)) {
                $fullyBookedDates[] = $dateStr;
            }
        }

        $creator = $primaryService ? $primaryService->uploaded_by : 'Aurel';
        $todayBooked = $bookedSlotsByDate[$today] ?? [];
        $onLeaveToday = $this->onLeaveArtistNamesForDate($today);
        $timeSlots = $this->buildSlotsForDate($todayBooked, $creator, $roster, $onLeaveToday);

        $dpPerGuest = 50000;
        $midtransConfigured = $midtrans->isConfigured();
        $midtransClientKey = $midtrans->clientKey();
        $midtransSnapJsUrl = $midtrans->snapJsUrl();
        $midtransExpiryMinutes = $midtrans->expiryMinutes();

        return view('buyer.jadwal', compact(
            'timeSlots',
            'selectedServiceIds',
            'primaryService',
            'allServices',
            'manicureServices',
            'removeServices',
            'roster',
            'dpPerGuest',
            'bookedSlotsByDate',
            'fullyBookedDates',
            'studioSlots',
            'today',
            'rebookData',
            'midtransConfigured',
            'midtransClientKey',
            'midtransSnapJsUrl',
            'midtransExpiryMinutes'
        ));
    }

    /**
     * Endpoint JSON untuk mengecek ketersediaan slot pada tanggal tertentu dari database.
     */
    public function availability(Request $request): JsonResponse
    {
        Appointment::expireOverduePending();

        $date = $request->query('date', Carbon::today()->toDateString());
        $creator = $request->query('creator', 'Aurel');

        $bookedTimes = Appointment::whereDate('appointment_date', $date)
            ->where('status', '!=', 'Dibatalkan')
            ->pluck('time_slot')
            ->unique()
            ->values()
            ->all();

        $staffUsers = User::whereIn('role', ['nail_artist', 'admin'])->get();
        $roster = [];
        foreach ($staffUsers as $staff) {
            $roster[$staff->name] = [
                'id' => $staff->id,
                'name' => $staff->name,
                'role' => $staff->role === 'admin' ? 'Admin & Lead Technician' : 'Nail Artist',
                'specialty' => $staff->specialty ?? 'Nail Art Specialist',
                'avatar' => asset($staff->avatar ?? 'img/tech-1.jpg'),
            ];
        }

        $onLeaveNames = $this->onLeaveArtistNamesForDate($date);
        $slots = $this->buildSlotsForDate($bookedTimes, $creator, $roster, $onLeaveNames);

        return response()->json([
            'date' => $date,
            'slots' => $slots,
            'on_leave_artists' => $onLeaveNames,
            'creator_on_leave' => in_array($creator, $onLeaveNames, true),
        ]);
    }

    /**
     * Simpan reservasi baru (Booking + Items + Custom Design + Bukti DP) ke database.
     */
    public function storeBooking(Request $request, MidtransService $midtrans): JsonResponse
    {
        Appointment::expireOverduePending();

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'client_phone' => ['required', 'string', 'max:50'],
            'appointment_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:50'],
            'guests' => ['required', 'integer', 'min:1', 'max:4'],
            'artist_id' => ['nullable', 'integer', 'exists:users,id'],
            'manicure_id' => ['nullable', 'integer', 'exists:services,id'],
            'design_type' => ['required', 'in:catalog,custom'],
            'nail_art_id' => ['nullable', 'integer', 'exists:services,id'],
            'remove_id' => ['nullable', 'integer', 'exists:services,id'],
            'custom_design_image' => ['required_if:design_type,custom', 'nullable', 'image', 'max:5120'],
            'custom_design_note' => ['nullable', 'string', 'max:1000'],
            'dp_payment_method' => ['required', 'in:qris,bca,mandiri,bank_transfer,midtrans'],
            'dp_payment_proof' => ['nullable', 'image', 'max:5120'],
        ]);

        // Simpan file upload jika ada
        $customDesignPath = null;
        if ($request->hasFile('custom_design_image')) {
            $customDesignPath = $request->file('custom_design_image')->store('custom-designs', 'public');
        }

        $dpProofPath = null;
        if ($request->hasFile('dp_payment_proof')) {
            $dpProofPath = $request->file('dp_payment_proof')->store('payment-proofs', 'public');
        }

        // Tentukan Nail Artist yang bertugas (prioritaskan artist yang sudah ditampilkan ke buyer di jadwal)
        $bookingDate = Carbon::parse($validated['appointment_date'])->toDateString();
        $nailArtists = User::where('role', 'nail_artist')->get();
        $availableArtists = $nailArtists
            ->filter(fn (User $artist): bool => ! LeaveRequest::isArtistOnLeave($artist, $bookingDate))
            ->values();

        $assignedArtist = null;

        if (! empty($validated['artist_id'])) {
            $requestedArtist = User::where('id', $validated['artist_id'])
                ->where('role', 'nail_artist')
                ->first();
            if ($requestedArtist) {
                if (LeaveRequest::isArtistOnLeave($requestedArtist, $bookingDate)) {
                    return response()->json([
                        'message' => 'Terapis '.$requestedArtist->name.' sedang cuti pada tanggal tersebut. Silakan pilih tanggal lain atau terapis yang tersedia.',
                        'errors' => [
                            'appointment_date' => ['Terapis '.$requestedArtist->name.' sedang cuti pada tanggal tersebut.'],
                        ],
                    ], 422);
                }

                $assignedArtist = $requestedArtist;
            }
        }

        if (! $assignedArtist) {
            if ($availableArtists->isEmpty()) {
                return response()->json([
                    'message' => 'Semua nail artist sedang cuti pada tanggal tersebut. Silakan pilih tanggal lain.',
                    'errors' => [
                        'appointment_date' => ['Semua nail artist sedang cuti pada tanggal tersebut.'],
                    ],
                ], 422);
            }

            $assignedArtist = $availableArtists->first();

            if ($validated['design_type'] === 'custom') {
                // Randomly assign nail artist yang tersedia untuk request desain sendiri
                $assignedArtist = $availableArtists->random();
            } elseif (! empty($validated['nail_art_id'])) {
                $catalogService = Service::find($validated['nail_art_id']);
                if ($catalogService) {
                    $creatorUser = User::where('name', $catalogService->uploaded_by)->first();
                    if ($creatorUser && $creatorUser->role === 'nail_artist' && ! LeaveRequest::isArtistOnLeave($creatorUser, $bookingDate)) {
                        $assignedArtist = $creatorUser;
                    } else {
                        $assignedArtist = $availableArtists->random();
                    }
                }
            }
        }

        $useMidtrans = $midtrans->isConfigured();

        $appointment = DB::transaction(function () use ($validated, $customDesignPath, $dpProofPath, $assignedArtist, $useMidtrans, $midtrans): Appointment {
            $guests = (int) $validated['guests'];
            $dpAmount = 50000 * $guests;

            $bookingCode = 'APT-'.strtoupper(substr(uniqid(), -5));

            $appointment = Appointment::create([
                'booking_code' => $bookingCode,
                'user_id' => Auth::id(),
                'artist_id' => $assignedArtist?->id,
                'client_name' => $validated['client_name'],
                'client_phone' => $validated['client_phone'],
                'client_type' => Auth::check() ? 'Member' : 'Pelanggan Baru',
                'appointment_date' => $validated['appointment_date'],
                'time_slot' => $validated['time_slot'],
                'station' => 'Station 01',
                'guests' => $guests,
                'design_type' => $validated['design_type'],
                'custom_design_image' => $customDesignPath,
                'custom_design_note' => $validated['custom_design_note'] ?? null,
                'dp_amount' => $dpAmount,
                'dp_payment_method' => $useMidtrans ? 'midtrans' : $validated['dp_payment_method'],
                'dp_payment_proof' => $dpProofPath,
                'dp_status' => 'pending',
                'payment_source' => $useMidtrans ? 'midtrans' : 'manual',
                'dp_expires_at' => $useMidtrans ? now()->addMinutes($midtrans->expiryMinutes()) : null,
                'status' => $useMidtrans ? 'Menunggu Pembayaran' : 'Menunggu',
                'notes' => $validated['custom_design_note'] ?? 'Reservasi online via Amanails.',
            ]);

            // Tambahkan item Manicure
            if (! empty($validated['manicure_id'])) {
                $mani = Service::find($validated['manicure_id']);
                if ($mani) {
                    AppointmentItem::create([
                        'appointment_id' => $appointment->id,
                        'service_id' => $mani->id,
                        'item_name' => $mani->name,
                        'item_type' => 'manicure',
                        'price' => $mani->price,
                        'duration' => $mani->duration,
                        'is_addon' => false,
                    ]);
                }
            }

            // Tambahkan item Nail Art (Katalog atau Custom Request)
            if ($validated['design_type'] === 'custom') {
                AppointmentItem::create([
                    'appointment_id' => $appointment->id,
                    'service_id' => null,
                    'item_name' => 'Request Desain Sendiri (Custom Request)',
                    'item_type' => 'nail_art',
                    'price' => 160000,
                    'duration' => 90,
                    'is_addon' => false,
                ]);
            } elseif (! empty($validated['nail_art_id'])) {
                $art = Service::find($validated['nail_art_id']);
                if ($art) {
                    AppointmentItem::create([
                        'appointment_id' => $appointment->id,
                        'service_id' => $art->id,
                        'item_name' => $art->name,
                        'item_type' => 'nail_art',
                        'price' => $art->price,
                        'duration' => $art->duration,
                        'is_addon' => false,
                    ]);
                }
            }

            // Tambahkan item Remove
            if (! empty($validated['remove_id'])) {
                $rem = Service::find($validated['remove_id']);
                if ($rem) {
                    AppointmentItem::create([
                        'appointment_id' => $appointment->id,
                        'service_id' => $rem->id,
                        'item_name' => $rem->name,
                        'item_type' => 'remove',
                        'price' => $rem->price,
                        'duration' => $rem->duration,
                        'is_addon' => false,
                    ]);
                }
            }

            $appointment->recalculateTotals();

            return $appointment;
        });

        // Jika user sedang login & belum punya nomor telepon di profilnya, simpan otomatis
        if (Auth::check() && empty(Auth::user()->phone)) {
            Auth::user()->update(['phone' => $validated['client_phone']]);
        }

        $chargeData = null;
        if ($useMidtrans) {
            try {
                $appointment->loadMissing('user');
                $channel = match ($validated['dp_payment_method']) {
                    'bca', 'bank_transfer' => 'bca',
                    'mandiri' => 'mandiri',
                    default => 'qris',
                };
                $chargeData = $midtrans->chargeCoreApi($appointment, $channel);
            } catch (\Throwable $e) {
                $appointment->items()->delete();
                $appointment->delete();

                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        return response()->json([
            'success' => true,
            'appointment_id' => $appointment->id,
            'booking_code' => $appointment->booking_code,
            'payment_mode' => $useMidtrans ? 'midtrans' : 'manual',
            'charge' => $chargeData,
            'midtrans_order_id' => $chargeData['order_id'] ?? null,
            'expires_at' => $chargeData['expires_at'] ?? null,
            'dp_amount' => $appointment->dp_amount,
            'final_total' => $appointment->final_total,
            'remaining_balance' => max(0, $appointment->final_total - $appointment->dp_amount),
            'artist_name' => $assignedArtist?->name ?? 'Aurel',
            'message' => $useMidtrans
                ? 'Reservasi dibuat. Silakan selesaikan pembayaran DP dalam 15 menit.'
                : 'Reservasi berhasil disimpan ke database! Kode Booking: '.$appointment->booking_code,
        ], 201);
    }

    /**
     * Halaman Profil Buyer, History Appointment & Fitur Rebooking.
     */
    public function profile(): View
    {
        $user = Auth::user();
        $appointments = Appointment::with(['items', 'artist'])
            ->where('user_id', $user->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('created_at')
            ->get();

        return view('buyer.profile', compact('user', 'appointments'));
    }

    /**
     * Perbarui data profil buyer (nama dan nomor WhatsApp).
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor HP / WhatsApp wajib diisi.',
        ]);

        Auth::user()->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
        ]);

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    /**
     * Halaman Daftar Layanan & Pricelist lengkap untuk konsumen.
     */
    public function services(): View
    {
        $addonPricelist = Service::where('is_active', true)
            ->where('service_type', 'addon')
            ->orderBy('id')
            ->get();

        return view('buyer.services', compact('addonPricelist'));
    }

    /**
     * Halaman Bantuan / FAQ Buyer.
     */
    public function bantuan(): View
    {
        return view('buyer.bantuan');
    }

    /**
     * Ambil daftar nama terapis yang sedang cuti (disetujui) pada tanggal tertentu.
     *
     * @return array<int, string>
     */
    private function onLeaveArtistNamesForDate(string $date): array
    {
        return LeaveRequest::approvedForDate($date)
            ->pluck('artist_name')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Bangun daftar slot jam beserta penugasan artist berdasarkan slot yang sudah terbooking di DB.
     *
     * @param  array<int, string>  $bookedTimes
     * @param  array<string, array<string, mixed>>  $roster
     * @param  array<int, string>  $onLeaveNames
     * @return array<int, array<string, mixed>>
     */
    private function buildSlotsForDate(array $bookedTimes, string $creator, array $roster, array $onLeaveNames = []): array
    {
        $artistNames = array_keys($roster);
        $availableList = array_values(array_filter(
            $artistNames,
            fn (string $name): bool => $name !== 'Admin' && ! in_array($name, $onLeaveNames, true)
        ));

        $slots = [];
        foreach ($this->studioTimeSlots() as $index => $time) {
            if (empty($availableList)) {
                $slots[] = [
                    'time' => $time,
                    'status' => 'booked',
                    'assigned_artist' => null,
                    'assignment_type' => 'on_leave',
                ];

                continue;
            }

            $isBooked = in_array($time, $bookedTimes, true);
            $fallbackName = $availableList[$index % count($availableList)];

            if (! $isBooked) {
                $creatorAvailable = isset($roster[$creator])
                    && $creator !== 'Admin'
                    && ! in_array($creator, $onLeaveNames, true);

                if ($creatorAvailable) {
                    $assigned = $roster[$creator];
                    $assignmentType = 'creator';
                } else {
                    $assigned = $roster[$fallbackName] ?? reset($roster);
                    $assignmentType = 'auto';
                }
            } else {
                $assigned = $roster[$fallbackName] ?? reset($roster);
                $assignmentType = 'booked';
            }

            $slots[] = [
                'time' => $time,
                'status' => $isBooked ? 'booked' : 'available',
                'assigned_artist' => $assigned,
                'assignment_type' => $assignmentType,
            ];
        }

        return $slots;
    }
}
