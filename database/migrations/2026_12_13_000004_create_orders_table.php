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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('tipe', 20);
            $table->string('pelanggan')->nullable();
            $table->string('metode_bayar', 30);
            $table->unsignedInteger('total')->default(0);
            $table->string('sumber', 10)->default('manual');
            $table->foreignId('upload_id')->nullable()->constrained('uploads')->nullOnDelete();
            $table->boolean('is_preorder')->default(false)->index();
            $table->date('tanggal_pengambilan')->nullable()->index();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();

            $table->index(['tanggal', 'is_preorder']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
