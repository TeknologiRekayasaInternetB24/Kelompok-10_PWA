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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('nama_usaha');
            $table->string('jam_buka', 5)->default('10:00');
            $table->string('jam_tutup', 5)->default('22:00');
            $table->string('mode_risiko', 20)->default('seimbang');
            $table->string('location_name')->nullable();
            $table->decimal('latitude', 6, 2)->nullable();
            $table->decimal('longitude', 6, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
