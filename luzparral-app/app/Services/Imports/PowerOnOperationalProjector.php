<?php

namespace App\Services\Imports;

use DateTimeImmutable;
use Throwable;

class PowerOnOperationalProjector
{
    public function __construct(private readonly Utm19SouthConverter $coordinates) {}

    /**
     * Projects Power On records into operational rows without retaining customer identifiers or personal data.
     *
     * @param  list<array<string, string>>  $orders
     * @param  list<array<string, string>>  $customers
     * @param  list<array<string, string>>  $electrodependents
     * @param  list<array<string, string>>  $criticalCustomers
     * @return list<array<string, mixed>>
     */
    public function project(
        array $orders,
        array $customers,
        array $electrodependents,
        array $criticalCustomers,
    ): array {
        $electrodependentAccounts = $this->identifierSet($electrodependents, 'NIS');
        $criticalAccounts = $this->identifierSet($criticalCustomers, 'NIS');
        $customersByOrder = [];
        $communeCoordinates = [];

        foreach ($customers as $customer) {
            $orderId = $this->clean($customer['ORDER_ID'] ?? '');
            $commune = $this->communeName($customer['CITY'] ?? '');
            if ($orderId !== '') {
                $customersByOrder[$orderId][] = $customer;
            }

            $point = $this->utmPoint($customer['X'] ?? '', $customer['Y'] ?? '');
            if ($commune !== '' && $point !== null) {
                $communeCoordinates[$commune][] = $point;
            }
        }

        $communeCentroids = array_map($this->centroid(...), $communeCoordinates);
        $projected = [];

        foreach ($orders as $index => $order) {
            if ($this->normalized($order['TIPO_ORDEN'] ?? '') !== 'RED') {
                continue;
            }

            $orderId = $this->clean($order['ORDER_ID'] ?? '');
            $point = $this->utmPoint($order['X'] ?? '', $order['Y'] ?? '');
            $startedAt = $this->date($order['CREATION_TIME'] ?? '');
            $feeder = $this->clean($order['ALIMENTADOR'] ?? '');
            if ($orderId === '' || $point === null || $startedAt === null || $feeder === '') {
                continue;
            }

            $linkedCustomers = $customersByOrder[$orderId] ?? [];
            $commune = $this->majorityCommune($linkedCustomers)
                ?? $this->nearestCommune($point, $communeCentroids);
            if ($commune === null || ! isset($communeCentroids[$commune])) {
                continue;
            }

            $wgs84 = $this->coordinates->toWgs84($point['x'], $point['y']);
            $estimatedRestoreAt = $this->date($order['ETR'] ?? '');
            if ($estimatedRestoreAt !== null && $estimatedRestoreAt < $startedAt) {
                $estimatedRestoreAt = null;
            }

            $accounts = [];
            foreach ($linkedCustomers as $customer) {
                $account = $this->identifier($customer['CUSTOMER_ACCOUNT'] ?? '');
                if ($account !== '') {
                    $accounts[$account] = true;
                }
            }

            $communeCode = $this->referenceCode('PO-COM-', $commune, 20);
            $feederKey = $commune.'|'.$feeder;
            $communeCenter = $this->coordinates->toWgs84(
                $communeCentroids[$commune]['x'],
                $communeCentroids[$commune]['y'],
            );
            $projected[] = [
                'source_row_number' => $index + 2,
                'code' => $this->referenceCode('PO-', $orderId, 40),
                'osf_code' => mb_substr($orderId, 0, 40, 'UTF-8'),
                'status' => $this->status($order['STATUS'] ?? ''),
                'priority' => $this->priority($order['PRIORITY'] ?? ''),
                'cause' => $this->cause($order['CAUSE'] ?? ''),
                'description' => 'Interrupción de suministro registrada en Power On.',
                'started_at' => $startedAt->format('Y-m-d H:i:s'),
                'estimated_restore_at' => $estimatedRestoreAt?->format('Y-m-d H:i:s'),
                'restored_at' => null,
                'latitude' => $wgs84['latitude'],
                'longitude' => $wgs84['longitude'],
                'affected_total' => $this->nonNegativeInteger($order['CUSTOMERS'] ?? ''),
                'critical_affected' => count(array_intersect_key($accounts, $criticalAccounts)),
                'electrodependent_affected' => count(array_intersect_key($accounts, $electrodependentAccounts)),
                'commune_reference' => [
                    'code' => $communeCode,
                    'name' => $commune,
                    'center_lat' => $communeCenter['latitude'],
                    'center_lon' => $communeCenter['longitude'],
                ],
                'feeder_reference' => [
                    'code' => $this->referenceCode('PO-', $feederKey, 30),
                    'name' => mb_substr($feeder, 0, 120, 'UTF-8'),
                ],
            ];
        }

        return $projected;
    }

    /** @param list<array<string, string>> $records */
    private function identifierSet(array $records, string $field): array
    {
        $set = [];
        foreach ($records as $record) {
            $identifier = $this->identifier($record[$field] ?? '');
            if ($identifier !== '') {
                $set[$identifier] = true;
            }
        }

        return $set;
    }

    /** @param list<array<string, string>> $customers */
    private function majorityCommune(array $customers): ?string
    {
        $counts = [];
        foreach ($customers as $customer) {
            $commune = $this->communeName($customer['CITY'] ?? '');
            if ($commune !== '') {
                $counts[$commune] = ($counts[$commune] ?? 0) + 1;
            }
        }
        if ($counts === []) {
            return null;
        }

        arsort($counts);
        $communes = array_keys($counts);
        if (isset($communes[1]) && $counts[$communes[0]] === $counts[$communes[1]]) {
            return null;
        }

        return $communes[0];
    }

    /** @param array{x: float, y: float} $point @param array<string, array{x: float, y: float}> $centroids */
    private function nearestCommune(array $point, array $centroids): ?string
    {
        $nearest = null;
        $distance = INF;
        foreach ($centroids as $commune => $centroid) {
            $candidate = (($point['x'] - $centroid['x']) ** 2) + (($point['y'] - $centroid['y']) ** 2);
            if ($candidate < $distance) {
                $nearest = $commune;
                $distance = $candidate;
            }
        }

        return $nearest;
    }

    /** @param list<array{x: float, y: float}> $points @return array{x: float, y: float} */
    private function centroid(array $points): array
    {
        return [
            'x' => array_sum(array_column($points, 'x')) / count($points),
            'y' => array_sum(array_column($points, 'y')) / count($points),
        ];
    }

    /** @return array{x: float, y: float}|null */
    private function utmPoint(string $x, string $y): ?array
    {
        $x = str_replace(',', '.', $this->clean($x));
        $y = str_replace(',', '.', $this->clean($y));
        if (! is_numeric($x) || ! is_numeric($y)) {
            return null;
        }

        $easting = (float) $x;
        $northing = (float) $y;
        if ($easting < 100000 || $easting > 900000 || $northing < 0 || $northing > 10000000) {
            return null;
        }

        return ['x' => $easting, 'y' => $northing];
    }

    private function date(string $value): ?DateTimeImmutable
    {
        try {
            return $this->clean($value) === '' ? null : new DateTimeImmutable($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function status(string $value): string
    {
        return match ($this->normalized($value)) {
            'NUEVO' => 'reported',
            'ASIGNADO', 'SUSPENDIDO' => 'assigned',
            default => 'in_progress',
        };
    }

    private function priority(string $value): string
    {
        return match ($this->clean($value)) {
            '1' => 'critical',
            '2' => 'high',
            '3' => 'medium',
            default => 'low',
        };
    }

    private function cause(string $value): string
    {
        $value = $this->normalized($value);

        return match (true) {
            str_contains($value, 'CLIMA'), str_contains($value, 'TEMPORAL') => 'weather',
            str_contains($value, 'VEGET') => 'vegetation',
            str_contains($value, 'EQUIPO'), str_contains($value, 'FALLA') => 'equipment_failure',
            str_contains($value, 'VEHIC') => 'vehicle_collision',
            str_contains($value, 'TERCERO') => 'third_party',
            default => 'unknown',
        };
    }

    private function communeName(string $value): string
    {
        $value = $this->normalized($value);

        return match (true) {
            str_starts_with($value, 'LONGAV') => 'LONGAVI',
            str_starts_with($value, 'NIQU') => 'NIQUEN',
            default => $value,
        };
    }

    private function referenceCode(string $prefix, string $value, int $limit): string
    {
        $slug = preg_replace('/[^A-Z0-9]+/', '-', $this->normalized($value)) ?? '';
        $slug = trim($slug, '-');
        $hash = mb_strtoupper(substr(hash('sha256', $value), 0, 6), 'UTF-8');
        $available = $limit - strlen($prefix) - strlen($hash) - 1;

        return $prefix.substr($slug, 0, max(1, $available)).'-'.$hash;
    }

    private function nonNegativeInteger(string $value): int
    {
        return max(0, (int) round((float) str_replace(',', '.', $this->clean($value))));
    }

    private function identifier(string $value): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', $this->clean($value)) ?? '', 'UTF-8');
    }

    private function normalized(string $value): string
    {
        $value = mb_strtoupper($this->clean($value), 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        return trim($ascii === false ? $value : $ascii);
    }

    private function clean(string $value): string
    {
        return trim($value, " \t\n\r\0\x0B");
    }
}
