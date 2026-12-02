<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Biaya tambahan per malam untuk tiap fasilitas.
     * Tarif unit kamar = base_price tipe kamar + total additional_price fasilitasnya.
     */
    public function up(): void
    {
        if (Schema::hasColumn('facilities', 'additional_price')) {
            return;
        }

        Schema::table('facilities', function (Blueprint $table) {
            $table->decimal('additional_price', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('facilities', 'additional_price')) {
            return;
        }

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn('additional_price');
        });
    }
};
