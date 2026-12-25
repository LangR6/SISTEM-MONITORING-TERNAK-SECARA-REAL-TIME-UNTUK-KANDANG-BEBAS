<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Geofence extends Model
{
    protected $fillable = [
        'name',
        'description',
        'points',
        'center_latitude',
        'center_longitude',
        'radius_meters',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'array',
            'center_latitude' => 'decimal:7',
            'center_longitude' => 'decimal:7',
            'radius_meters' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
