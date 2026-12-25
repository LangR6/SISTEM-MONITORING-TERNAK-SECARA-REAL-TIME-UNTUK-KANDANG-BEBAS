<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationHistory extends Model
{
    protected $fillable = [
        'tracker_id',
        'latitude',
        'longitude',
        'satellites',
        'rssi',
        'snr',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'satellites' => 'integer',
            'rssi' => 'float',
            'snr' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    // Riwayat lokasi dimiliki oleh satu tracker
    public function tracker(): BelongsTo
    {
        return $this->belongsTo(Tracker::class);
    }
}
