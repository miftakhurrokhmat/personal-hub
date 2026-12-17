<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weather_locations', function (Blueprint $table): void {
            $table->string('muslimpro_url')->nullable()->after('bmkg_url');
        });
    }

    public function down(): void
    {
        Schema::table('weather_locations', function (Blueprint $table): void {
            $table->dropColumn('muslimpro_url');
        });
    }
};
