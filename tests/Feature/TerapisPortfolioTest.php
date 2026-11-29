<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TerapisPortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_terapis_can_upload_custom_karya_and_it_appears_in_portfolio_and_buyer_catalog(): void
    {
        Storage::fake('public');

        $artist = User::factory()->create([
            'name' => 'Aurel',
            'role' => 'nail_artist',
        ]);

        $response = $this->actingAs($artist)->post(route('terapis.karya.store'), [
            'name' => 'Aurora Lilac Custom',
            'category' => 'nail-art-custom',
            'price' => 175000,
            'duration' => 90,
            'nail_shape' => 'Almond',
            'image' => UploadedFile::fake()->image('karya.jpg'),
            'description' => 'Chrome lilac dengan aksen mutiara.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $service = Service::where('name', 'Aurora Lilac Custom')->first();
        $this->assertNotNull($service);
        $this->assertSame('catalog', $service->service_type);
        $this->assertSame('nail-art-custom', $service->category);
        $this->assertSame('Nail art custom', $service->category_label);
        $this->assertSame(175000, $service->price);
        $this->assertSame(90, $service->duration);
        $this->assertSame('Almond', $service->nail_shape);
        $this->assertSame('Aurel', $service->uploaded_by);
        $this->assertTrue($service->is_active);
        Storage::disk('public')->assertExists($service->image);

        // Muncul di Portofolio Terapis
        $this->actingAs($artist)
            ->get(route('terapis.karya'))
            ->assertOk()
            ->assertSee('Aurora Lilac Custom')
            ->assertSee('Almond');

        // Muncul di Katalog Buyer
        $this->get(route('katalog'))
            ->assertOk()
            ->assertSee('Aurora Lilac Custom');
    }

    public function test_terapis_can_edit_and_delete_their_own_portfolio_karya(): void
    {
        Storage::fake('public');

        $artist = User::factory()->create([
            'name' => 'Aurel',
            'role' => 'nail_artist',
        ]);

        $otherArtist = User::factory()->create([
            'name' => 'Mayang',
            'role' => 'nail_artist',
        ]);

        $service = Service::create([
            'name' => 'Karya Awal',
            'category' => 'gel-polish',
            'category_label' => 'Gel Polish',
            'service_type' => 'catalog',
            'price' => 100000,
            'duration' => 60,
            'nail_shape' => 'Oval',
            'image' => 'nails/gallery-1.jpg',
            'uploaded_by' => 'Aurel',
            'uploader_role' => 'Nail Artist (Aurel)',
            'description' => 'Deskripsi awal',
            'is_active' => true,
        ]);

        // Terapis lain tidak bisa edit atau hapus
        $this->actingAs($otherArtist)
            ->put(route('terapis.karya.update', $service), [
                'name' => 'Dibajak',
                'category' => 'gel-polish',
                'price' => 50000,
                'duration' => 60,
                'nail_shape' => 'Square',
            ])
            ->assertForbidden();

        $this->actingAs($otherArtist)
            ->delete(route('terapis.karya.destroy', $service))
            ->assertForbidden();

        // Pemilik karya bisa edit
        $this->actingAs($artist)
            ->put(route('terapis.karya.update', $service), [
                'name' => 'Karya Revisi Chrome',
                'category' => 'nail-extension',
                'price' => 210000,
                'duration' => 105,
                'nail_shape' => 'Coffin',
                'description' => 'Update deskripsi chrome',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $service->refresh();
        $this->assertSame('Karya Revisi Chrome', $service->name);
        $this->assertSame('nail-extension', $service->category);
        $this->assertSame('Nail Extension', $service->category_label);
        $this->assertSame(210000, $service->price);
        $this->assertSame(105, $service->duration);
        $this->assertSame('Coffin', $service->nail_shape);

        // Perubahan ikut tampil di Katalog Buyer
        $this->get(route('katalog'))
            ->assertOk()
            ->assertSee('Karya Revisi Chrome');

        // Pemilik karya bisa hapus
        $this->actingAs($artist)
            ->delete(route('terapis.karya.destroy', $service))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }
}
