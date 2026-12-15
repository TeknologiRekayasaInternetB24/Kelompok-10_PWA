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
        Schema::create('weather_daily', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->decimal('latitude', 6, 2);
            $table->decimal('longitude', 6, 2);
            $table->unsignedTinyInteger('prob_hujan')->nullable();
            $table->decimal('curah_hujan', 5, 2)->nullable();
            $table->decimal('suhu_max', 4, 1)->nullable();
            $table->unsignedSmallInteger('weather_code')->nullable();
            $table->string('sumber', 10)->default('forecast');
            $table->timestamps();

            $table->unique(['tanggal', 'latitude', 'longitude'], 'weather_daily_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weather_daily');
    }
};
