<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurrentLocation extends Model
{
    protected $fillable = [
        'tracker_id',
        'latitude',
        'longitude',
        'satellites',
        'recorded_at',
        'is_inside_geofence',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'satellites' => 'integer',
            'recorded_at' => 'datetime',
            'is_inside_geofence' => 'boolean',
        ];
    }

    // Lokasi terbaru dimiliki oleh satu tracker
    public function tracker(): BelongsTo
    {
        return $this->belongsTo(Tracker::class);
    }
}
