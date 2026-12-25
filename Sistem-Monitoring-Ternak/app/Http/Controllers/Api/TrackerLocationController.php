<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tracker;
use App\Models\Geofence;
use Illuminate\Http\Request;

class TrackerLocationController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tracker_code' => 'required|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'satellites' => 'nullable|integer|min:0',
            'rssi' => 'nullable|numeric',
            'snr' => 'nullable|numeric',
            'recorded_at' => 'nullable|date',
        ]);

        $tracker = Tracker::where(
            'tracker_code',
            $validated['tracker_code']
        )->first();

        if (!$tracker) {
            return response()->json([
                'success' => false,
                'message' => 'Tracker tidak ditemukan.',
            ], 404);
        }

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $recordedAt = $validated['recorded_at'] ?? now();

        // Ambil geofence polygon yang aktif.
        $geofences = Geofence::where('is_active', true)->get();

        $validGeofences = $geofences->filter(
            fn ($geofence) =>
                is_array($geofence->points)
                && count($geofence->points) >= 3
        );

        $isInsideGeofence = null;

        if ($validGeofences->isNotEmpty()) {
            $isInsideGeofence = false;

            foreach ($validGeofences as $geofence) {
                if ($this->pointInPolygon(
                    $latitude,
                    $longitude,
                    $geofence->points
                )) {
                    $isInsideGeofence = true;
                    break;
                }
            }
        }

        // Simpan riwayat lokasi.
        $tracker->locationHistories()->create([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'satellites' => $validated['satellites'] ?? null,
            'rssi' => $validated['rssi'] ?? null,
            'snr' => $validated['snr'] ?? null,
            'recorded_at' => $recordedAt,
        ]);

        // Perbarui lokasi terkini.
        $tracker->currentLocation()->updateOrCreate(
            ['tracker_id' => $tracker->id],
            [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'satellites' => $validated['satellites'] ?? null,
                'recorded_at' => $recordedAt,
                'is_inside_geofence' => $isInsideGeofence,
            ]
        );

        // Perbarui waktu komunikasi tracker.
        $tracker->update([
            'last_seen_at' => $recordedAt,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data GPS berhasil disimpan.',
            'tracker_code' => $tracker->tracker_code,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'is_inside_geofence' => $isInsideGeofence,
            'status_kandang' => $isInsideGeofence === null
                ? 'Geofence belum dikonfigurasi'
                : ($isInsideGeofence
                    ? 'Di dalam kandang'
                    : 'Di luar kandang'),
        ], 201);
    }

    /**
     * Memeriksa apakah koordinat GPS berada di dalam polygon.
     */
    private function pointInPolygon(
        float $lat,
        float $lng,
        array $polygon
    ): bool {
        $inside = false;
        $count = count($polygon);

        if ($count < 3) {
            return false;
        }

        for (
            $i = 0, $j = $count - 1;
            $i < $count;
            $j = $i++
        ) {
            $latI = (float) $polygon[$i]['lat'];
            $lngI = (float) $polygon[$i]['lng'];

            $latJ = (float) $polygon[$j]['lat'];
            $lngJ = (float) $polygon[$j]['lng'];

            $intersects = (
                (($latI > $lat) !== ($latJ > $lat))
                &&
                (
                    $lng < (
                        ($lngJ - $lngI)
                        * ($lat - $latI)
                        / (($latJ - $latI) ?: 0.000000001)
                        + $lngI
                    )
                )
            );

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
