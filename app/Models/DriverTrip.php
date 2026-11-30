<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverTrip extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'fleet_id',
        'driver_name',
        'plate_number',
        'destination',
        'km_start',
        'start_location_photo',
        'start_speedometer_photo',
        'start_latitude',
        'start_longitude',
        'started_at',
        'km_end',
        'end_location_photo',
        'end_speedometer_photo',
        'end_latitude',
        'end_longitude',
        'ended_at',
        'distance_km',
        'rate_per_km',
        'total_amount',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'km_start' => 'integer',
        'km_end' => 'integer',
        'distance_km' => 'integer',
        'rate_per_km' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'start_latitude' => 'float',
        'start_longitude' => 'float',
        'end_latitude' => 'float',
        'end_longitude' => 'float',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function driver()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fleet()
    {
        return $this->belongsTo(Fleet::class, 'fleet_id');
    }

    public function routeLogs()
    {
        return $this->hasMany(DriverTripLog::class, 'driver_trip_id')->orderBy('recorded_at', 'asc');
    }
}
