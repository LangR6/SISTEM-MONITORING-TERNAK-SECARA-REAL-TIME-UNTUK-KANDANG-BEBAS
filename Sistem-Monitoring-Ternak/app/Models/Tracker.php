<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tracker extends Model
{
    protected $fillable = [
        'animal_id',
        'tracker_code',
        'device_type',
        'status',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    // Tracker dimiliki oleh satu ternak
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class);
    }

    // Lokasi terbaru tracker
    public function currentLocation(): HasOne
    {
        return $this->hasOne(CurrentLocation::class);
    }

    // Seluruh riwayat lokasi tracker
    public function locationHistories(): HasMany
    {
        return $this->hasMany(LocationHistory::class);
    }
}
