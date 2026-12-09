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
            $table->string('payment_source', 30)->default('midtrans')->after('dp_status');
            $table->string('midtrans_order_id', 100)->nullable()->after('payment_source')->index();
            $table->string('midtrans_transaction_id', 100)->nullable()->after('midtrans_order_id');
            $table->string('midtrans_payment_type', 50)->nullable()->after('midtrans_transaction_id');
            $table->string('midtrans_snap_token')->nullable()->after('midtrans_payment_type');
            $table->text('midtrans_payload')->nullable()->after('midtrans_snap_token');
            $table->timestamp('dp_expires_at')->nullable()->after('midtrans_payload');
            $table->timestamp('dp_paid_at')->nullable()->after('dp_expires_at');
        });

        // Data existing / seeder sebelumnya berasal dari pembayaran manual studio
        DB::table('appointments')
            ->whereNull('midtrans_order_id')
            ->update(['payment_source' => 'manual']);

        // Isi dp_paid_at untuk transaksi lama yang sudah terverifikasi
        DB::table('appointments')
            ->where('dp_status', 'verified')
            ->whereNull('dp_paid_at')
            ->update(['dp_paid_at' => DB::raw('COALESCE(dp_verified_at, updated_at, created_at)')]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['midtrans_order_id']);
            $table->dropColumn([
                'payment_source',
                'midtrans_order_id',
                'midtrans_transaction_id',
                'midtrans_payment_type',
                'midtrans_snap_token',
                'midtrans_payload',
                'dp_expires_at',
                'dp_paid_at',
            ]);
        });
    }
};
