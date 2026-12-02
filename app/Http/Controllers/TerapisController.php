<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentItem;
use App\Models\LeaveRequest;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TerapisController extends Controller
{
    /**
     * Tampilkan Dashboard Terapis dengan data dari database.
     */
    public function dashboard()
    {
        $today = Carbon::today()->toDateString();
        $artist = $this->resolveCurrentArtist();
        $artistName = $artist?->name ?? 'Aurel';

        $terapis = $this->buildTerapisProfile($artist, $today);

        // Ambil semua appointment dari database
        $allAppointments = Appointment::with(['items', 'artist'])
            ->orderBy('appointment_date')
            ->orderBy('time_slot')
            ->get();

        // Format appointment dari DB untuk UI terapis
        $mapAppointment = function (Appointment $appt): array {
            $initialItems = $appt->items->where('is_addon', false)->values();
            $addonItems = $appt->items->where('is_addon', true)->values();

            $layananNames = $initialItems->pluck('item_name')->implode(' + ');
            if ($layananNames === '') {
                $layananNames = 'Konsultasi Perawatan Studio';
            }

            $guests = max(1, (int) ($appt->guests ?? 1));

            return [
                'db_id' => $appt->id,
                'id' => $appt->booking_code,
                'jam' => $appt->time_slot,
                'tanggal' => $appt->appointment_date->toDateString(),
                'klien' => $appt->client_name,
                'kontak' => $appt->client_phone,
                'guests' => $guests,
                'layanan' => $layananNames,
                'durasi' => $appt->total_duration.' Menit',
                'status' => $appt->status,
                'catatan' => $appt->custom_design_note ?? $appt->notes,
                'tipe_klien' => $appt->client_type,
                'kursi' => $appt->station,
                'artist_name' => $appt->artist?->name ?? 'Aurel',
                'has_website_reference' => $initialItems->isNotEmpty(),
                'layanan_awal' => $initialItems->map(fn ($i) => [
                    'id' => $i->id,
                    'nama' => $i->item_name,
                    'harga' => $i->price,
                    'qty' => $guests,
                ])->all(),
                'addons' => $addonItems->map(fn ($i) => [
                    'id' => $i->id,
                    'name' => $i->item_name,
                    'price' => $i->price,
                    'qty' => 1,
                ])->all(),
                'dp_terbayar' => $appt->dp_amount ?: (50000 * $guests),
                'final_total' => $appt->final_total,
                'final_payment_status' => $appt->final_payment_status,
                'foto_desain' => $appt->custom_design_url,
            ];
        };

        $todayAppts = $allAppointments->filter(fn ($a) => $a->appointment_date->toDateString() === $today);
        if ($todayAppts->isEmpty()) {
            $todayAppts = $allAppointments->take(5);
        }

        $jadwalHariIni = $todayAppts->map($mapAppointment)->values()->all();

        $jadwalSatuBulan = [];
        foreach ($allAppointments->groupBy(fn ($a) => $a->appointment_date->toDateString()) as $dateKey => $group) {
            $jadwalSatuBulan[$dateKey] = $group->map($mapAppointment)->values()->all();
        }

        // Ambil daftar layanan tambahan hari-h (add-on) dari database
        $addonServices = Service::where('is_active', true)
            ->where('service_type', 'addon')
            ->get();

        // Ringkasan Statistik Kinerja dari DB
        $statistik = [
            'janji_hari_ini' => count($jadwalHariIni),
            'total_pelanggan_bulan_ini' => $allAppointments->count(),
            'klien_baru_bulan_ini' => $allAppointments->where('client_type', 'Pelanggan Baru')->count(),
            'layanan_selesai_minggu_ini' => $allAppointments->where('status', 'Selesai')->count(),
            'estimasi_komisi_mingguan' => 'Rp '.number_format((int) $allAppointments->sum('final_total'), 0, ',', '.'),
        ];

        // Data Kuota & Riwayat Pengajuan Cuti Terapis dari Database
        $dataCuti = $this->buildDataCuti($artist, $artistName);
        $cutiByDate = LeaveRequest::approvedLeavesByDate(null, $artist);

        // Karya Unggulan Terapis dari Database (sekaligus tampil di Katalog Buyer)
        $karyaTerapis = Service::where('is_active', true)
            ->where('service_type', 'catalog')
            ->where('uploaded_by', $artistName)
            ->orderByDesc('id')
            ->take(6)
            ->get()
            ->map(fn (Service $service): array => $this->mapKaryaFromService($service))
            ->values()
            ->all();

        $todayDate = $today;
        $todayShort = Carbon::today()->format('d M');
        $todayFullShort = Carbon::today()->format('d M Y');

        return view('terapis.dashboard', compact('terapis', 'statistik', 'jadwalHariIni', 'dataCuti', 'cutiByDate', 'karyaTerapis', 'jadwalSatuBulan', 'addonServices', 'todayDate', 'todayShort', 'todayFullShort'));
    }

    /**
     * Format data Service menjadi item portofolio terapis.
     *
     * @return array<string, mixed>
     */
    private function mapKaryaFromService(Service $service): array
    {
        return [
            'id' => $service->id,
            'judul' => $service->name,
            'gaya' => $service->category_label,
            'category' => $service->category,
            'price' => $service->price,
            'nail_shape' => $service->nail_shape ?: 'Almond',
            'durasi' => $service->duration.' Menit',
            'img' => $service->image_url,
            'suka' => (int) ($service->likes ?? 0),
            'tanggal' => $service->created_at?->format('d M Y') ?? date('d M Y'),
            'deskripsi' => $service->description ?? 'Karya nail art studio Amanails.',
        ];
    }

    /**
     * Susun profil terapis dari tabel users & status cuti hari ini di database.
     *
     * @return array<string, string>
     */
    private function buildTerapisProfile(?User $artist, string $today): array
    {
        $isOnLeaveToday = $artist ? LeaveRequest::isArtistOnLeave($artist, $today) : false;
        $joinedDate = $artist?->joined_at ?? $artist?->created_at;

        return [
            'nama' => $artist?->name ?? 'Aurel',
            'role' => $artist?->role === 'admin' ? 'Nail Art Lead & Senior Technician' : 'Nail Artist',
            'spesialisasi' => $artist?->specialty ?: 'Freehand Florals, Chrome & Micro-Detailing',
            'foto' => asset($artist?->avatar ?: 'img/tech-1.jpg'),
            'status' => $isOnLeaveToday ? 'Sedang Cuti' : 'Tersedia',
            'bergabung_sejak' => $joinedDate ? $joinedDate->format('F Y') : Carbon::today()->format('F Y'),
            'meja_kerja' => $artist?->station ?: 'Station 01',
        ];
    }

    /**
     * Halaman Khusus Lookbook Karya Terapis (Galeri Lengkap Hasil Nail Art).
     */
    public function karya()
    {
        $artist = $this->resolveCurrentArtist();
        $artistName = $artist?->name ?? 'Aurel';

        $terapis = $this->buildTerapisProfile($artist, Carbon::today()->toDateString());

        $karyaTerapis = Service::where('is_active', true)
            ->where('service_type', 'catalog')
            ->where('uploaded_by', $artistName)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Service $service): array => $this->mapKaryaFromService($service))
            ->values()
            ->all();

        // Daftar 7 Bentuk Kuku Resmi Sesuai Nail Shape Guide
        $nailShapes = ['Square', 'Squoval', 'Round', 'Oval', 'Almond', 'Coffin', 'Stiletto'];

        return view('terapis.karya', compact('terapis', 'karyaTerapis', 'nailShapes'));
    }

    /**
     * Simpan karya custom terapis ke tabel services agar tampil di Katalog Buyer & Portofolio Terapis.
     */
    public function storeKarya(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:gel-polish,nail-art-custom,nail-extension'],
            'price' => ['required', 'integer', 'min:0'],
            'duration' => ['required', 'integer', 'min:15', 'max:600'],
            'nail_shape' => ['required', 'in:Square,Squoval,Round,Oval,Almond,Coffin,Stiletto'],
            'image' => ['required', 'image', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Nama / model karya wajib diisi.',
            'category.required' => 'Kategori katalog wajib dipilih.',
            'price.required' => 'Harga layanan wajib diisi.',
            'duration.required' => 'Estimasi pengerjaan wajib dipilih.',
            'nail_shape.required' => 'Bentuk kuku wajib dipilih.',
            'image.required' => 'Foto karya wajib diunggah.',
            'image.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
        ]);

        $artist = $this->resolveCurrentArtist();
        $artistName = $artist?->name ?? 'Aurel';

        $categoryLabelMap = [
            'gel-polish' => 'Gel Polish',
            'nail-art-custom' => 'Nail art custom',
            'nail-extension' => 'Nail Extension',
        ];

        $imagePath = $request->file('image')->store('nails', 'public');

        Service::create([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'category_label' => $categoryLabelMap[$validated['category']] ?? 'Nail art custom',
            'service_type' => 'catalog',
            'price' => (int) $validated['price'],
            'duration' => (int) $validated['duration'],
            'nail_shape' => $validated['nail_shape'],
            'image' => $imagePath,
            'uploaded_by' => $artistName,
            'uploader_role' => 'Nail Artist ('.$artistName.')',
            'description' => $validated['description'] ?: 'Karya custom nail art oleh '.$artistName.'.',
            'likes' => 0,
            'is_active' => true,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Karya "'.$validated['name'].'" berhasil disimpan ke Portofolio Terapis & Katalog Buyer!');
    }

    /**
     * Perbarui karya portofolio terapis di tabel services.
     */
    public function updateKarya(Request $request, Service $service): RedirectResponse
    {
        if ($service->service_type !== 'catalog') {
            abort(404);
        }

        $user = Auth::user();
        if ($user && $user->role === 'nail_artist' && $service->uploaded_by !== $user->name) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah karya ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:gel-polish,nail-art-custom,nail-extension'],
            'price' => ['required', 'integer', 'min:0'],
            'duration' => ['required', 'integer', 'min:15', 'max:600'],
            'nail_shape' => ['required', 'in:Square,Squoval,Round,Oval,Almond,Coffin,Stiletto'],
            'image' => ['nullable', 'image', 'max:5120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Nama / model karya wajib diisi.',
            'category.required' => 'Kategori katalog wajib dipilih.',
            'price.required' => 'Harga layanan wajib diisi.',
            'duration.required' => 'Estimasi pengerjaan wajib dipilih.',
            'nail_shape.required' => 'Bentuk kuku wajib dipilih.',
            'image.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
        ]);

        $categoryLabelMap = [
            'gel-polish' => 'Gel Polish',
            'nail-art-custom' => 'Nail art custom',
            'nail-extension' => 'Nail Extension',
        ];

        $imagePath = $service->image;
        if ($request->hasFile('image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('nails', 'public');
        }

        $service->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'category_label' => $categoryLabelMap[$validated['category']] ?? 'Nail art custom',
            'price' => (int) $validated['price'],
            'duration' => (int) $validated['duration'],
            'nail_shape' => $validated['nail_shape'],
            'image' => $imagePath,
            'description' => $validated['description'] ?: $service->description,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Karya "'.$validated['name'].'" berhasil diperbarui di Portofolio Terapis & Katalog Buyer!');
    }

    /**
     * Hapus karya portofolio terapis dari tabel services.
     */
    public function destroyKarya(Service $service): RedirectResponse
    {
        if ($service->service_type !== 'catalog') {
            abort(404);
        }

        $user = Auth::user();
        if ($user && $user->role === 'nail_artist' && $service->uploaded_by !== $user->name) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus karya ini.');
        }

        $deletedName = $service->name;
        if ($service->image && Storage::disk('public')->exists($service->image)) {
            Storage::disk('public')->delete($service->image);
        }

        $service->delete();

        return redirect()
            ->back()
            ->with('success', 'Karya "'.$deletedName.'" berhasil dihapus dari Portofolio Terapis & Katalog Buyer.');
    }

    /**
     * Tentukan akun nail artist aktif (dari user login atau fallback pertama).
     */
    private function resolveCurrentArtist(): ?User
    {
        $user = Auth::user();
        if ($user && $user->role === 'nail_artist') {
            return $user;
        }

        return User::where('role', 'nail_artist')->orderBy('id')->first();
    }

    /**
     * Susun data kuota dan riwayat pengajuan cuti terapis dari database.
     *
     * @return array<string, mixed>
     */
    private function buildDataCuti(?User $artist, string $artistName): array
    {
        $leaveQuery = LeaveRequest::query()
            ->when($artist, function ($q) use ($artist) {
                $q->where(function ($sub) use ($artist) {
                    $sub->where('user_id', $artist->id)
                        ->orWhere('artist_name', $artist->name);
                });
            }, function ($q) use ($artistName) {
                $q->where('artist_name', $artistName);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $kuotaBulanan = 8;
        $cutiTerpakai = (int) $leaveQuery->where('status', 'disetujui')->sum('duration_days');
        $sisaCuti = max(0, $kuotaBulanan - $cutiTerpakai);

        $riwayat = $leaveQuery->map(function (LeaveRequest $item): array {
            $statusLabel = match ($item->status) {
                'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
                default => 'Menunggu Persetujuan',
            };

            return [
                'id' => $item->id,
                'tipe' => $item->leave_type,
                'tanggal' => $item->formatted_date_range,
                'durasi' => $item->duration_days.' Hari',
                'alasan' => $item->reason,
                'status_key' => $item->status,
                'status' => $statusLabel,
                'admin_note' => $item->admin_note,
                'tanggal_pengajuan' => $item->created_at?->format('d M Y') ?? '-',
            ];
        })->values()->all();

        return [
            'kuota_bulanan' => $kuotaBulanan,
            'cuti_terpakai' => $cutiTerpakai,
            'sisa_cuti' => $sisaCuti,
            'periode' => 'Bulan Ini ('.date('F Y').')',
            'riwayat' => $riwayat,
        ];
    }

    /**
     * Halaman Khusus Pengajuan & Manajemen Cuti Terapis.
     */
    public function cuti()
    {
        $artist = $this->resolveCurrentArtist();
        $artistName = $artist?->name ?? 'Aurel';

        $terapis = $this->buildTerapisProfile($artist, Carbon::today()->toDateString());

        $dataCuti = $this->buildDataCuti($artist, $artistName);

        return view('terapis.cuti', compact('terapis', 'dataCuti'));
    }

    /**
     * Simpan pengajuan cuti baru dari nail artist ke database.
     */
    public function storeCuti(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'leave_type.required' => 'Jenis cuti / izin wajib dipilih.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'reason.required' => 'Alasan / keterangan cuti wajib diisi.',
        ]);

        $artist = $this->resolveCurrentArtist();
        $artistName = $artist?->name ?? 'Aurel';

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->startOfDay();
        $durationDays = (int) $start->diffInDays($end) + 1;

        LeaveRequest::create([
            'user_id' => $artist?->id,
            'artist_name' => $artistName,
            'leave_type' => $validated['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'duration_days' => $durationDays,
            'reason' => $validated['reason'],
            'status' => 'menunggu',
        ]);

        return redirect()
            ->route('terapis.cuti')
            ->with('success', 'Pengajuan cuti berhasil dikirim dan menunggu persetujuan Admin.');
    }

    /**
     * Tambahkan layanan ekstra hari-h ke appointment di database.
     */
    public function addAddon(Request $request, Appointment $appointment): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'item_name' => ['required_without:service_id', 'nullable', 'string', 'max:255'],
            'price' => ['required_without:service_id', 'nullable', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'guest_label' => ['nullable', 'string', 'max:100'],
        ]);

        $qty = max(1, (int) ($validated['quantity'] ?? 1));

        if (! empty($validated['service_id'])) {
            $service = Service::findOrFail($validated['service_id']);
            $unit = $service->unit ?: 'Jari';
            $unitPrice = isset($validated['price']) ? (int) $validated['price'] : $service->price;
            $guestSuffix = ! empty($validated['guest_label']) ? ' - '.$validated['guest_label'] : '';
            $name = $service->name.' ('.$qty.' '.$unit.$guestSuffix.')';
            $price = $unitPrice * $qty;
            $duration = $service->duration * $qty;
            $serviceId = $service->id;
        } else {
            $unit = 'x';
            $unitPrice = (int) $validated['price'];
            $name = (string) $validated['item_name'];
            $price = $unitPrice * $qty;
            $duration = 15 * $qty;
            $serviceId = null;
        }

        $item = AppointmentItem::create([
            'appointment_id' => $appointment->id,
            'service_id' => $serviceId,
            'item_name' => $name,
            'item_type' => 'addon',
            'price' => $price,
            'duration' => $duration,
            'is_addon' => true,
        ]);

        $appointment->recalculateTotals();

        return response()->json([
            'success' => true,
            'item' => [
                'id' => $item->id,
                'nama' => $item->item_name,
                'harga' => $item->price,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'unit' => $unit,
            ],
            'initial_total' => $appointment->initial_total,
            'addons_total' => $appointment->addons_total,
            'final_total' => $appointment->final_total,
            'remaining_balance' => max(0, $appointment->final_total - $appointment->dp_amount),
        ]);
    }

    /**
     * Hapus layanan tambahan hari-h dari appointment di database.
     */
    public function removeAddon(Appointment $appointment, AppointmentItem $item): JsonResponse
    {
        if ($item->appointment_id !== $appointment->id || ! $item->is_addon) {
            return response()->json(['success' => false, 'message' => 'Item tidak valid.'], 422);
        }

        $item->delete();
        $appointment->recalculateTotals();

        return response()->json([
            'success' => true,
            'initial_total' => $appointment->initial_total,
            'addons_total' => $appointment->addons_total,
            'final_total' => $appointment->final_total,
            'remaining_balance' => max(0, $appointment->final_total - $appointment->dp_amount),
        ]);
    }

    /**
     * Mulai layanan appointment di database.
     */
    public function startAppointment(Appointment $appointment): JsonResponse
    {
        $appointment->status = 'Sedang Berlangsung';
        $appointment->save();

        return response()->json([
            'success' => true,
            'status' => $appointment->status,
        ]);
    }

    /**
     * Selesaikan appointment & catat pelunasan di database.
     */
    public function completeAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,qris,edc'],
        ]);

        $appointment->recalculateTotals();
        $appointment->final_payment_method = $validated['payment_method'];
        $appointment->final_payment_status = 'paid';
        $appointment->status = 'Selesai';
        $appointment->save();

        return response()->json([
            'success' => true,
            'status' => $appointment->status,
            'final_total' => $appointment->final_total,
            'remaining_balance' => max(0, $appointment->final_total - $appointment->dp_amount),
        ]);
    }
}
