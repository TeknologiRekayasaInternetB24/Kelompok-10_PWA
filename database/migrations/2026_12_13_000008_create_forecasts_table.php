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
        Schema::create('forecasts', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_target')->unique();
            $table->unsignedInteger('prediksi');
            $table->unsignedInteger('rentang_min');
            $table->unsignedInteger('rentang_max');
            $table->json('faktor');
            $table->json('alasan')->nullable();
            $table->string('mode', 20)->default('seimbang');
            $table->unsignedInteger('jumlah_final_dimasak')->nullable();
            $table->unsignedInteger('aktual_terjual')->nullable();
            $table->boolean('prediksi_awal')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forecasts');
    }
};
