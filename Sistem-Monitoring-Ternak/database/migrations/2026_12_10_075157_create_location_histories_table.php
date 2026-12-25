
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_histories', function (Blueprint $table) {
            $table->id();

            // Tracker yang mengirimkan koordinat
            $table->foreignId('tracker_id')
                ->constrained('trackers')
                ->cascadeOnDelete();

            // Koordinat GPS
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            // Informasi kualitas sinyal GPS dan LoRa
            $table->unsignedSmallInteger('satellites')->nullable();
            $table->float('rssi')->nullable();
            $table->float('snr')->nullable();

            // Waktu data GPS direkam
            $table->timestamp('recorded_at');

            $table->timestamps();

            // Mempercepat pencarian riwayat berdasarkan tracker dan waktu
            $table->index(['tracker_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_histories');
    }
};
