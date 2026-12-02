<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricelistAddonTest extends TestCase
{
    use RefreshDatabase;

    public function test_consumer_services_page_displays_official_rupiah_addon_pricelist(): void
    {
        $response = $this->get(route('services'));

        $response->assertOk()
            ->assertSee('Glitter')
            ->assertSee('Rp 3.000 / Jari')
            ->assertSee('Additional Fake Nails')
            ->assertSee('Rp 10.500 / Jari')
            ->assertSee('Additional Nail Extension')
            ->assertSee('Rp 17.500 / Jari')
            ->assertSee('Remove Manicure Gell')
            ->assertSee('Rp 3.500 / Jari')
            ->assertSee('Aksesoris')
            ->assertSee('Rp 1.000 - Rp 5.000 / Pcs');
    }

    public function test_terapis_can_add_per_finger_addon_and_calculate_total_in_database(): void
    {
        $artist = User::factory()->create([
            'name' => 'Aurel',
            'role' => 'nail_artist',
        ]);

        $appointment = Appointment::create([
            'booking_code' => 'APT-901',
            'artist_id' => $artist->id,
            'client_name' => 'Nadia',
            'client_phone' => '08123456789',
            'client_type' => 'Pelanggan Baru',
            'appointment_date' => Carbon::today()->toDateString(),
            'time_slot' => '10:00 - 11:00 WIB',
            'guests' => 1,
            'station' => 'Station 01',
            'status' => 'Sedang Berlangsung',
            'dp_amount' => 50000,
            'dp_status' => 'verified',
            'initial_total' => 150000,
            'addons_total' => 0,
            'final_total' => 150000,
        ]);

        $glitter = Service::where('name', 'Glitter')
            ->where('service_type', 'addon')
            ->firstOrFail();

        $res = $this->actingAs($artist)->postJson(route('appointments.addons.store', $appointment), [
            'service_id' => $glitter->id,
            'quantity' => 4,
            'price' => 3000,
        ]);

        $res->assertOk()
            ->assertJsonPath('item.nama', 'Glitter (4 Jari)')
            ->assertJsonPath('item.harga', 12000)
            ->assertJsonPath('addons_total', 12000)
            ->assertJsonPath('final_total', 162000);

        $this->assertDatabaseHas('appointment_items', [
            'appointment_id' => $appointment->id,
            'service_id' => $glitter->id,
            'item_name' => 'Glitter (4 Jari)',
            'price' => 12000,
            'is_addon' => true,
        ]);
    }
}
