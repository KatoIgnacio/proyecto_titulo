<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ElectricNetworkController extends Controller
{
    public const DATA_FILE = 'maps/red-lp-paso-hondo.geojson';

    public function __invoke(Request $request): JsonResponse
    {
        $bounds = $request->validate([
            'north' => ['required', 'numeric', 'between:-90,90'],
            'south' => ['required', 'numeric', 'between:-90,90'],
            'east' => ['required', 'numeric', 'between:-180,180'],
            'west' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $width = (float) $bounds['east'] - (float) $bounds['west'];
        $height = (float) $bounds['north'] - (float) $bounds['south'];

        if ($width <= 0 || $height <= 0 || $width > 10 || $height > 10) {
            throw ValidationException::withMessages([
                'viewport' => 'El área visible de la red eléctrica no es válida.',
            ]);
        }

        $file = Storage::disk('local')->get(self::DATA_FILE);
        abort_if($file === null, 404);

        $network = json_decode($file, true);
        abort_unless(($network['type'] ?? null) === 'FeatureCollection' && is_array($network['features'] ?? null), 503);

        $visible = [];

        foreach ($network['features'] as $feature) {
            $geometry = $feature['geometry'] ?? [];

            if (($geometry['type'] ?? null) !== 'LineString' || ! is_array($geometry['coordinates'] ?? null)) {
                continue;
            }

            $longitudes = array_column($geometry['coordinates'], 0);
            $latitudes = array_column($geometry['coordinates'], 1);

            if (
                count($longitudes) < 2 || count($latitudes) !== count($longitudes)
                || max($longitudes) < $bounds['west'] || min($longitudes) > $bounds['east']
                || max($latitudes) < $bounds['south'] || min($latitudes) > $bounds['north']
            ) {
                continue;
            }

            $visible[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'LineString',
                    'coordinates' => $geometry['coordinates'],
                ],
                'properties' => null,
            ];
        }

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $visible,
        ])->header('Content-Type', 'application/geo+json')->header('Cache-Control', 'private, no-store');
    }
}
