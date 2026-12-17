<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('weather_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weather_location_id')->constrained()->cascadeOnDelete();

            $table->dateTime('forecast_at');
            $table->dateTime('utc_at')->nullable();
            $table->dateTime('analysis_date')->nullable();

            $table->decimal('temperature', 5, 2)->nullable();
            $table->unsignedTinyInteger('humidity')->nullable();
            $table->unsignedTinyInteger('cloud_cover')->nullable();

            $table->unsignedSmallInteger('weather_code')->nullable();
            $table->string('weather_desc')->nullable();
            $table->string('weather_desc_en')->nullable();

            $table->decimal('wind_speed', 6, 2)->nullable();
            $table->string('wind_direction')->nullable();
            $table->string('wind_direction_to')->nullable();
            $table->unsignedSmallInteger('wind_direction_deg')->nullable();

            $table->unsignedInteger('visibility_meters')->nullable();
            $table->string('visibility_text')->nullable();
            $table->string('icon_url')->nullable();

            $table->timestamps();

            $table->unique(['weather_location_id', 'forecast_at']);
            $table->index('forecast_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weather_forecasts');
    }
};
