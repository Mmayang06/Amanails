<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('dp_status')->default('pending')->change();
            $table->foreignId('dp_verified_by')->nullable()->after('dp_status')->constrained('users')->nullOnDelete();
            $table->timestamp('dp_verified_at')->nullable()->after('dp_verified_by');
        });

        // Booking yang masih menunggu verifikasi tidak boleh langsung berstatus verified
        DB::table('appointments')
            ->where('status', 'Menunggu')
            ->where('dp_status', 'verified')
            ->update(['dp_status' => 'pending']);

        // Tandai waktu verifikasi untuk appointment lama yang memang sudah berjalan/selesai
        DB::table('appointments')
            ->whereIn('status', ['Sedang Berlangsung', 'Selesai'])
            ->where('dp_status', 'verified')
            ->whereNull('dp_verified_at')
            ->update(['dp_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dp_verified_by');
            $table->dropColumn('dp_verified_at');
            $table->string('dp_status')->default('verified')->change();
        });
    }
};
