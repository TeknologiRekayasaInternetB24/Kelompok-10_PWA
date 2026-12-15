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
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 6, 2)->nullable()->after('password');
            $table->decimal('longitude', 6, 2)->nullable()->after('latitude');
            $table->string('location_name')->nullable()->after('longitude');
            $table->timestamp('location_updated_at')->nullable()->after('location_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'location_name', 'location_updated_at']);
        });
    }
};
