<?php

namespace App\Services\Imports;

use InvalidArgumentException;

class Utm19SouthConverter
{
    private const SEMI_MAJOR_AXIS = 6378137.0;

    private const ECCENTRICITY_SQUARED = 0.00669437999014;

    private const SCALE_FACTOR = 0.9996;

    /** @return array{latitude: float, longitude: float} */
    public function toWgs84(float $easting, float $northing): array
    {
        if ($easting < 100000 || $easting > 900000 || $northing < 0 || $northing > 10000000) {
            throw new InvalidArgumentException('Las coordenadas no pertenecen al rango UTM admitido.');
        }

        $x = $easting - 500000.0;
        $y = $northing - 10000000.0;
        $eccentricitySquared = self::ECCENTRICITY_SQUARED;
        $eccentricityPrimeSquared = $eccentricitySquared / (1.0 - $eccentricitySquared);
        $meridionalArc = $y / self::SCALE_FACTOR;
        $mu = $meridionalArc / (self::SEMI_MAJOR_AXIS * (1.0
            - $eccentricitySquared / 4.0
            - 3.0 * ($eccentricitySquared ** 2) / 64.0
            - 5.0 * ($eccentricitySquared ** 3) / 256.0));

        $e1 = (1.0 - sqrt(1.0 - $eccentricitySquared)) / (1.0 + sqrt(1.0 - $eccentricitySquared));
        $footpointLatitude = $mu
            + (3.0 * $e1 / 2.0 - 27.0 * ($e1 ** 3) / 32.0) * sin(2.0 * $mu)
            + (21.0 * ($e1 ** 2) / 16.0 - 55.0 * ($e1 ** 4) / 32.0) * sin(4.0 * $mu)
            + (151.0 * ($e1 ** 3) / 96.0) * sin(6.0 * $mu)
            + (1097.0 * ($e1 ** 4) / 512.0) * sin(8.0 * $mu);

        $sinFootpoint = sin($footpointLatitude);
        $cosFootpoint = cos($footpointLatitude);
        $tanFootpoint = tan($footpointLatitude);
        $n1 = self::SEMI_MAJOR_AXIS / sqrt(1.0 - $eccentricitySquared * ($sinFootpoint ** 2));
        $r1 = self::SEMI_MAJOR_AXIS * (1.0 - $eccentricitySquared)
            / ((1.0 - $eccentricitySquared * ($sinFootpoint ** 2)) ** 1.5);
        $t1 = $tanFootpoint ** 2;
        $c1 = $eccentricityPrimeSquared * ($cosFootpoint ** 2);
        $d = $x / ($n1 * self::SCALE_FACTOR);

        $latitude = $footpointLatitude - ($n1 * $tanFootpoint / $r1) * (
            ($d ** 2) / 2.0
            - (5.0 + 3.0 * $t1 + 10.0 * $c1 - 4.0 * ($c1 ** 2) - 9.0 * $eccentricityPrimeSquared) * ($d ** 4) / 24.0
            + (61.0 + 90.0 * $t1 + 298.0 * $c1 + 45.0 * ($t1 ** 2) - 252.0 * $eccentricityPrimeSquared - 3.0 * ($c1 ** 2)) * ($d ** 6) / 720.0
        );

        $longitude = (
            $d
            - (1.0 + 2.0 * $t1 + $c1) * ($d ** 3) / 6.0
            + (5.0 - 2.0 * $c1 + 28.0 * $t1 - 3.0 * ($c1 ** 2) + 8.0 * $eccentricityPrimeSquared + 24.0 * ($t1 ** 2)) * ($d ** 5) / 120.0
        ) / $cosFootpoint;

        // UTM zone 19 has its central meridian at 69 degrees west.
        $longitude += deg2rad(-69.0);

        return [
            'latitude' => round(rad2deg($latitude), 7),
            'longitude' => round(rad2deg($longitude), 7),
        ];
    }
}
