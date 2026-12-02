<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('tamu')->change();
            });

            DB::table('users')
                ->whereNull('role')
                ->orWhere('role', '')
                ->update(['role' => 'tamu']);
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('tamu')->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->nullable()->default(null)->change();
            });
        }
    }
};