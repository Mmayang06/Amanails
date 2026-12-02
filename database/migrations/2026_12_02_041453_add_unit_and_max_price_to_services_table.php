<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('unit', 20)->nullable()->default('Jari')->after('price');
            $table->unsignedInteger('max_price')->nullable()->after('unit');
        });

        // Nonaktifkan item add-on lama yang tidak termasuk pricelist resmi
        $officialItems = [
            ['name' => 'Glitter', 'price' => 3000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Tambahan aksen glitter berkilau per jari.'],
            ['name' => '3D Transparant', 'price' => 7000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 10, 'description' => 'Desain 3D transparan timbul per jari.'],
            ['name' => '3D Chrome', 'price' => 10000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 10, 'description' => 'Desain 3D timbul dengan finishing chrome per jari.'],
            ['name' => 'Chrome', 'price' => 5000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Efek kilau chrome metalik per jari.'],
            ['name' => 'Blush', 'price' => 7000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Efek gradasi blush lembut di tengah kuku per jari.'],
            ['name' => 'Air Brush', 'price' => 10000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 10, 'description' => 'Gradasi warna halus teknik airbrush per jari.'],
            ['name' => 'Kertas Emas', 'price' => 5000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Aksen gold foil / kertas emas per jari.'],
            ['name' => 'Cat Eye', 'price' => 5000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Efek magnetik cat eye berkilau per jari.'],
            ['name' => 'French Nails', 'price' => 4000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Garis ujung kuku French klasik/modern per jari.'],
            ['name' => 'Aksesoris', 'price' => 1000, 'max_price' => 5000, 'unit' => 'Pcs', 'duration' => 5, 'description' => 'Tambahan manik-manik, mutiara, atau charm per pcs (Rp 1.000 - Rp 5.000).'],
            ['name' => 'Additional Fake Nails', 'price' => 10500, 'max_price' => null, 'unit' => 'Jari', 'duration' => 10, 'description' => 'Tambahan pemasangan fake nails per jari.'],
            ['name' => 'Additional Nail Extension', 'price' => 17500, 'max_price' => null, 'unit' => 'Jari', 'duration' => 15, 'description' => 'Tambahan penyambungan kuku (nail extension) per jari.'],
            ['name' => 'Remove Manicure Gell', 'price' => 3500, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Pelepasan kutek gel manicure per jari.'],
            ['name' => 'Remove Fake Nails', 'price' => 5000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 5, 'description' => 'Pelepasan fake nails dengan lembut per jari.'],
            ['name' => 'Remove Nail Extension/BIAB', 'price' => 6000, 'max_price' => null, 'unit' => 'Jari', 'duration' => 10, 'description' => 'Pelepasan nail extension atau BIAB secara aman per jari.'],
        ];

        $officialNames = array_column($officialItems, 'name');
        DB::table('services')
            ->where('service_type', 'addon')
            ->whereNotIn('name', $officialNames)
            ->update(['is_active' => false]);

        $now = now();
        foreach ($officialItems as $item) {
            DB::table('services')->updateOrInsert(
                ['name' => $item['name'], 'service_type' => 'addon'],
                [
                    'category' => 'addon',
                    'category_label' => 'Tambahan Hari-H',
                    'price' => $item['price'],
                    'max_price' => $item['max_price'],
                    'unit' => $item['unit'],
                    'duration' => $item['duration'],
                    'image' => 'img/services/addon-3d-charm.jpg',
                    'uploaded_by' => 'Admin',
                    'uploader_role' => 'Admin',
                    'description' => $item['description'],
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['unit', 'max_price']);
        });
    }
};
