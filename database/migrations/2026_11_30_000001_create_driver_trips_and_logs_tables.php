<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('fleet_id')->nullable()->constrained('fleets')->nullOnDelete();
            $table->string('driver_name', 120);
            $table->string('plate_number', 30);

            // Data Keberangkatan
            $table->unsignedInteger('km_start');
            $table->string('start_location_photo')->nullable();
            $table->string('start_speedometer_photo')->nullable();
            $table->decimal('start_latitude', 10, 7)->nullable();
            $table->decimal('start_longitude', 10, 7)->nullable();
            $table->timestamp('started_at')->nullable();

            // Data Tiba di Lokasi
            $table->unsignedInteger('km_end')->nullable();
            $table->string('end_location_photo')->nullable();
            $table->string('end_speedometer_photo')->nullable();
            $table->decimal('end_latitude', 10, 7)->nullable();
            $table->decimal('end_longitude', 10, 7)->nullable();
            $table->timestamp('ended_at')->nullable();

            // Perhitungan Otomatis
            $table->unsignedInteger('distance_km')->nullable();
            $table->decimal('rate_per_km', 12, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);

            // Status & Catatan Admin
            $table->string('status', 30)->default('berjalan'); // berjalan, selesai, disetujui, ditolak
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('driver_trip_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_trip_id')->constrained('driver_trips')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kmh', 6, 2)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();
        });

        // Seed default driver_rate_per_km setting if not exists
        if (Schema::hasTable('site_settings')) {
            $exists = DB::table('site_settings')->where('key', 'driver_rate_per_km')->exists();
            if (!$exists) {
                DB::table('site_settings')->insert([
                    'key' => 'driver_rate_per_km',
                    'value' => '2500',
                    'group' => 'driver',
                    'type' => 'number',
                    'label' => 'Tarif Perjalanan Supir per Km (Rp)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_trip_logs');
        Schema::dropIfExists('driver_trips');
    }
};
