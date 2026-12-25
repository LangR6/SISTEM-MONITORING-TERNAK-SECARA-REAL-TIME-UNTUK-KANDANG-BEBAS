
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('current_locations', function (Blueprint $table) {
            $table->id();

            // Satu lokasi terbaru untuk setiap tracker
            $table->foreignId('tracker_id')
                ->unique()
                ->constrained('trackers')
                ->cascadeOnDelete();

            // Koordinat GPS terbaru
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->unsignedSmallInteger('satellites')->nullable();

            // Waktu lokasi diterima
            $table->timestamp('recorded_at');

            // Status ternak terhadap area geofence
            $table->boolean('is_inside_geofence')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('current_locations');
    }
};
