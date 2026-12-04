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
        'no_dn',
        'storage_code',
        'tarik_storage',
        'pengisian',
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
        'toll_amount',
        'retribusi_amount',
        'cor_amount',
        'grand_total',
        'initial_balance',
        'balance_difference',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'km_start' => 'integer',
        'km_end' => 'integer',
        'distance_km' => 'integer',
        'rate_per_km' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'toll_amount' => 'decimal:2',
        'retribusi_amount' => 'decimal:2',
        'cor_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'initial_balance' => 'decimal:2',
        'balance_difference' => 'decimal:2',
        'start_latitude' => 'float',
        'start_longitude' => 'float',
        'end_latitude' => 'float',
        'end_longitude' => 'float',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /**
     * Recalculate distance, km cost, grand total, and balance difference.
     */
    public function recalculateFinancials(): void
    {
        if ($this->km_end !== null && $this->km_end >= $this->km_start) {
            $this->distance_km = (int) $this->km_end - (int) $this->km_start;
            $this->total_amount = (float) $this->distance_km * (float) ($this->rate_per_km ?? 0);
        } else {
            $this->total_amount = (float) ($this->distance_km ?? 0) * (float) ($this->rate_per_km ?? 0);
        }

        $this->grand_total = (float) $this->total_amount
            + (float) ($this->toll_amount ?? 0)
            + (float) ($this->retribusi_amount ?? 0)
            + (float) ($this->cor_amount ?? 0);

        $this->balance_difference = (float) ($this->initial_balance ?? 0) - (float) $this->grand_total;
    }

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
