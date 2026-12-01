<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            if (!Schema::hasColumn('reservations', 'payment_status')) {
                $table->string('payment_status', 30)->default('unpaid')->after('status');
            }
            if (!Schema::hasColumn('reservations', 'midtrans_order_id')) {
                $table->string('midtrans_order_id', 100)->nullable()->unique()->after('payment_status');
            }
            if (!Schema::hasColumn('reservations', 'snap_token')) {
                $table->string('snap_token')->nullable()->after('midtrans_order_id');
            }
            if (!Schema::hasColumn('reservations', 'payment_type')) {
                $table->string('payment_type', 50)->nullable()->after('snap_token');
            }
            if (!Schema::hasColumn('reservations', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('reservations', 'payment_status') ? 'payment_status' : null,
                Schema::hasColumn('reservations', 'midtrans_order_id') ? 'midtrans_order_id' : null,
                Schema::hasColumn('reservations', 'snap_token') ? 'snap_token' : null,
                Schema::hasColumn('reservations', 'payment_type') ? 'payment_type' : null,
                Schema::hasColumn('reservations', 'paid_at') ? 'paid_at' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};