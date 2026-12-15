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
        Schema::create('stock_daily', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->unsignedInteger('stok_awal');
            $table->unsignedInteger('terjual')->default(0);
            $table->unsignedInteger('sisa')->default(0);
            $table->unsignedInteger('terbuang')->default(0);
            $table->string('alasan_terbuang')->nullable();
            $table->time('jam_habis')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_daily');
    }
};
