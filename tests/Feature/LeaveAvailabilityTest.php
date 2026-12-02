<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeaveAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_cannot_book_artist_on_approved_leave_date_but_pending_leave_still_allows_booking(): void
    {
        Storage::fake('public');

        $aurel = User::factory()->create([
            'name' => 'Aurel',
            'role' => 'nail_artist',
        ]);

        $bella = User::factory()->create([
            'name' => 'Bella',
            'role' => 'nail_artist',
        ]);

        $service = Service::create([
            'name' => 'Glazed Pearl',
            'category' => 'nail-art-custom',
            'category_label' => 'Nail art custom',
            'service_type' => 'catalog',
            'price' => 150000,
            'duration' => 60,
            'nail_shape' => 'Almond',
            'image' => 'nails/gallery-1.jpg',
            'uploaded_by' => 'Aurel',
            'uploader_role' => 'Nail Artist (Aurel)',
            'is_active' => true,
        ]);

        $approvedLeaveDate = Carbon::today()->addDays(3)->toDateString();
        LeaveRequest::create([
            'user_id' => $aurel->id,
            'artist_name' => 'Aurel',
            'leave_type' => 'Cuti Bulanan',
            'start_date' => $approvedLeaveDate,
            'end_date' => Carbon::today()->addDays(5)->toDateString(),
            'duration_days' => 3,
            'reason' => 'Acara keluarga',
            'status' => 'disetujui',
        ]);

        // Availability endpoint menandai Aurel sedang cuti & mengalihkan slot ke Bella
        $availabilityResponse = $this->getJson(route('jadwal.availability', [
            'date' => $approvedLeaveDate,
            'creator' => 'Aurel',
        ]));

        $availabilityResponse->assertOk()
            ->assertJsonPath('creator_on_leave', true);

        $slots = $availabilityResponse->json('slots');
        $this->assertNotEmpty($slots);
        $this->assertSame('Bella', $slots[0]['assigned_artist']['name']);

        // Buyer tidak bisa memaksa booking ke Aurel pada tanggal cuti yang disetujui
        $blockedBooking = $this->postJson(route('booking.store'), [
            'client_name' => 'Dina',
            'client_phone' => '081234567890',
            'appointment_date' => $approvedLeaveDate,
            'time_slot' => '09:00 - 10:00 WIB',
            'guests' => 1,
            'artist_id' => $aurel->id,
            'design_type' => 'catalog',
            'nail_art_id' => $service->id,
            'dp_payment_method' => 'qris',
            'dp_payment_proof' => UploadedFile::fake()->image('dp.jpg'),
        ]);

        $blockedBooking->assertStatus(422);
        $this->assertDatabaseCount('appointments', 0);

        // Cuti berstatus menunggu TIDAK memblokir booking ke Bella
        $pendingLeaveDate = Carbon::today()->addDays(6)->toDateString();
        LeaveRequest::create([
            'user_id' => $bella->id,
            'artist_name' => 'Bella',
            'leave_type' => 'Cuti Bulanan',
            'start_date' => $pendingLeaveDate,
            'end_date' => $pendingLeaveDate,
            'duration_days' => 1,
            'reason' => 'Menunggu approval admin',
            'status' => 'menunggu',
        ]);

        $allowedBooking = $this->postJson(route('booking.store'), [
            'client_name' => 'Dina',
            'client_phone' => '081234567890',
            'appointment_date' => $pendingLeaveDate,
            'time_slot' => '09:00 - 10:00 WIB',
            'guests' => 1,
            'artist_id' => $bella->id,
            'design_type' => 'catalog',
            'nail_art_id' => $service->id,
            'dp_payment_method' => 'qris',
            'dp_payment_proof' => UploadedFile::fake()->image('dp.jpg'),
        ]);

        $allowedBooking->assertOk();
        $this->assertDatabaseHas('appointments', [
            'artist_id' => $bella->id,
            'client_name' => 'Dina',
        ]);
    }

    public function test_terapis_and_admin_dashboards_receive_approved_leave_dates(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Amanails',
            'role' => 'admin',
        ]);

        $aurel = User::factory()->create([
            'name' => 'Aurel',
            'role' => 'nail_artist',
        ]);

        $startDate = Carbon::today()->addDays(2)->toDateString();
        $endDate = Carbon::today()->addDays(4)->toDateString();

        LeaveRequest::create([
            'user_id' => $aurel->id,
            'artist_name' => 'Aurel',
            'leave_type' => 'Cuti Tahunan',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration_days' => 3,
            'reason' => 'Libur keluarga',
            'status' => 'disetujui',
        ]);

        $terapisResponse = $this->actingAs($aurel)->get(route('terapis.dashboard'));
        $terapisResponse->assertOk();
        $terapisCutiByDate = $terapisResponse->viewData('cutiByDate');
        $this->assertArrayHasKey($startDate, $terapisCutiByDate);
        $this->assertArrayHasKey($endDate, $terapisCutiByDate);

        $adminResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $adminResponse->assertOk();
        $adminCutiByDate = $adminResponse->viewData('cutiByDate');
        $this->assertArrayHasKey($startDate, $adminCutiByDate);
        $this->assertSame('Aurel', $adminCutiByDate[$startDate][0]['artist_name']);
    }

    public function test_terapis_profile_reads_station_joined_at_and_leave_status_from_database(): void
    {
        $artist = User::factory()->create([
            'name' => 'Mayang',
            'role' => 'nail_artist',
            'station' => 'Station 02',
            'joined_at' => '2022-06-15',
        ]);

        // Tidak sedang cuti hari ini -> status Tersedia
        $response = $this->actingAs($artist)->get(route('terapis.dashboard'));
        $response->assertOk();
        $terapis = $response->viewData('terapis');
        $this->assertSame('Station 02', $terapis['meja_kerja']);
        $this->assertSame('June 2022', $terapis['bergabung_sejak']);
        $this->assertSame('Tersedia', $terapis['status']);
        $this->assertArrayNotHasKey('rating', $terapis);
        $this->assertArrayNotHasKey('total_ulasan', $terapis);

        // Sedang cuti disetujui hari ini -> status Sedang Cuti
        LeaveRequest::create([
            'user_id' => $artist->id,
            'artist_name' => 'Mayang',
            'leave_type' => 'Izin Sakit',
            'start_date' => Carbon::today()->toDateString(),
            'end_date' => Carbon::today()->toDateString(),
            'duration_days' => 1,
            'reason' => 'Demam',
            'status' => 'disetujui',
        ]);

        $onLeaveResponse = $this->actingAs($artist)->get(route('terapis.dashboard'));
        $onLeaveResponse->assertOk();
        $this->assertSame('Sedang Cuti', $onLeaveResponse->viewData('terapis')['status']);
    }
}
