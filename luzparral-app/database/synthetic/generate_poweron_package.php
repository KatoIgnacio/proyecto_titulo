<?php

declare(strict_types=1);

if (! class_exists(ZipArchive::class)) {
    fwrite(STDERR, "La extensión PHP zip es obligatoria.\n");
    exit(1);
}

$options = getopt('', ['count::', 'output::', 'through-august-2026']);
$count = filter_var($options['count'] ?? 300, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 1000],
]);
if ($count === false) {
    fwrite(STDERR, "--count debe ser un entero entre 1 y 1000.\n");
    exit(1);
}

$defaultOutput = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'artifacts'.DIRECTORY_SEPARATOR.'SIGCEL-PowerOn-sintetico-'.$count.'.zip';
$output = (string) ($options['output'] ?? $defaultOutput);
$directory = dirname($output);
if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
    fwrite(STDERR, "No fue posible crear el directorio de salida.\n");
    exit(1);
}

$headers = [
    'orders' => [
        'BD', 'ORDER_ID', 'ORGANIZACION', 'TYPES', 'PRIORITY', 'SPECIAL', 'LOCATION', 'POWER_STATUS',
        'CREW', 'STATUS', 'ETR', 'ETR_STATUS', 'ALIMENTADOR', 'NORMAL_FEEDERS', 'CURRENT_SUBSTATIONS',
        'CURRENT_FEEDERS', 'CUSTOMERS', 'NUMBER_OF_CALLS', 'TIPO_ORDEN', 'CREATION_TIME', 'MINUTOS',
        'NAME', 'ACCOUNT_NUMBER', 'ORIGINATING_NUMBER', 'RECEIVED_BY', 'COMENTARIO_LLAMADA', 'X', 'Y',
        'UGRUPO8', 'UGRUPO4', 'UHRS', 'UXCLI', 'DESPACHO_DESC', 'CAUSE', 'SUBCAUSE', 'T08', 'T09', 'T10',
    ],
    'customers' => [
        'INCIDENT_ID', 'CUSTOMER_ID', 'DATE_OF_ACTION', 'ACTION', 'NETWORK_EVENT_ID', 'CUSTOMER_ACCOUNT',
        'NOMBRE', 'LOCATION_DESC', 'CITY', 'STATE', 'NAME', 'PHONE_NUMBER', 'DESCRIPTION', 'X', 'Y',
        'ORDER_ID', 'POWER_STATUS', 'CREW', 'STATUS', 'ETR', 'TIPO_ORDEN', 'CREATION_TIME', 'MINUTOS',
        'CAUSE', 'SUBCAUSE', 'AUX', 'AUX2',
    ],
    'electrodependents' => [
        'NIS', 'NOMBRE', 'DIRECCION', 'COMUNA', 'OBSERVACION', 'EMPRESA', 'SED', 'X', 'Y', 'ACTION',
        'DATE_OF_ACTION', 'U_HRS',
    ],
    'critical' => [
        'NIS', 'TIPO', 'PRIORIDAD', 'EMPRESA', 'X', 'Y', 'NOMBRE', 'CITY', 'ACTION', 'DATE_OF_ACTION', 'U_HRS',
    ],
];

// Synthetic UTM 19S anchors checked against the IDE MOP commune polygons.
$communes = [
    ['PARRAL', 245807.0, 5996914.0],
    ['LONGAVI', 272935.0, 6003768.0],
    ['RETIRO', 235700.0, 6015600.0],
    ['SAN CARLOS', 235071.0, 5963522.0],
];
$feeders = ['AL-01', 'AL-02', 'AL-03', 'AL-04', 'AL-05', 'AL-06', 'AL-07', 'AL-08', 'AL-09', 'AL-10'];
$statuses = ['Nuevo', 'Asignado', 'En atención', 'Suspendido'];
$causes = ['Clima', 'Vegetación', 'Falla de equipo', 'Colisión vehicular', 'Tercero', 'Sin determinar'];
$capture = '202611301200';
$throughAugust = isset($options['through-august-2026']);
$firstDay = new DateTimeImmutable('2025-01-01 06:00:00');
$lastDay = new DateTimeImmutable('2026-08-31 06:00:00');
$days = $firstDay->diff($lastDay)->days;
$orders = [];
$customers = [];
$electrodependents = [];
$critical = [];

for ($index = 1; $index <= $count; $index++) {
    $communeIndex = ($index - 1) % count($communes);
    [$commune, $baseX, $baseY] = $communes[$communeIndex];
    $statusIndex = (intdiv($index - 1, count($communes)) + $communeIndex) % count($statuses);
    $status = $statuses[$statusIndex];
    $orderId = sprintf($throughAugust ? 'SYN-PO-AUG26-V2-%04d' : 'SYN-QA2-%04d', $index);
    $x = $baseX + (($index * 137) % 2400) - 1200;
    $y = $baseY + (($index * 211) % 2400) - 1200;
    $dayOffset = $throughAugust ? intdiv(($index - 1) * $days, max(1, $count - 1)) : ($index * 29) % 335;
    $startedAt = $firstDay->modify('+'.$dayOffset.' days')->modify('+'.(($index * 37) % 720).' minutes');
    $etr = $startedAt->modify('+'.(30 + (($index * 17) % 420)).' minutes');
    $affected = 8 + (($index * 43) % 493);
    $priority = (string) (1 + (($index * 7) % 4));

    $orders[] = row($headers['orders'], [
        'BD' => 'SYNTHETIC',
        'ORDER_ID' => $orderId,
        'ORGANIZACION' => 'SIGCEL-QA',
        'TYPES' => 'INCIDENTE',
        'PRIORITY' => $priority,
        'LOCATION' => $commune,
        'POWER_STATUS' => 'INTERRUMPIDO',
        'STATUS' => $status,
        'ETR' => $etr->format('Y-m-d H:i:s'),
        'ALIMENTADOR' => $feeders[($index - 1) % count($feeders)],
        'CUSTOMERS' => (string) $affected,
        'NUMBER_OF_CALLS' => (string) (($index * 3) % 25),
        'TIPO_ORDEN' => 'RED',
        'CREATION_TIME' => $startedAt->format('Y-m-d H:i:s'),
        'MINUTOS' => (string) (30 + (($index * 17) % 420)),
        'X' => number_format($x, 3, '.', ''),
        'Y' => number_format($y, 3, '.', ''),
        'CAUSE' => $causes[($index - 1) % count($causes)],
        'SUBCAUSE' => 'Escenario sintético QA',
    ]);

    for ($customerIndex = 1; $customerIndex <= 4; $customerIndex++) {
        $account = sprintf('SYN-NIS-%04d-%02d', $index, $customerIndex);
        $customers[] = row($headers['customers'], [
            'INCIDENT_ID' => sprintf('SYN-INC-%04d', $index),
            'CUSTOMER_ID' => sprintf('SYN-CUSTOMER-%04d-%02d', $index, $customerIndex),
            'DATE_OF_ACTION' => $startedAt->format('Y-m-d H:i:s'),
            'ACTION' => 'CREATED',
            'NETWORK_EVENT_ID' => sprintf('SYN-NET-%04d', $index),
            'CUSTOMER_ACCOUNT' => $account,
            'CITY' => $commune,
            'STATE' => 'SYNTHETIC',
            'DESCRIPTION' => 'Registro sintético sin datos personales',
            'X' => number_format($x + $customerIndex, 3, '.', ''),
            'Y' => number_format($y + $customerIndex, 3, '.', ''),
            'ORDER_ID' => $orderId,
            'STATUS' => $status,
            'ETR' => $etr->format('Y-m-d H:i:s'),
            'TIPO_ORDEN' => 'RED',
            'CREATION_TIME' => $startedAt->format('Y-m-d H:i:s'),
            'CAUSE' => $causes[($index - 1) % count($causes)],
        ]);

        if (($index + $customerIndex) % 17 === 0) {
            $electrodependents[] = row($headers['electrodependents'], [
                'NIS' => $account,
                'COMUNA' => $commune,
                'OBSERVACION' => 'Referencia sintética QA',
                'EMPRESA' => 'SIGCEL-QA',
                'X' => number_format($x + $customerIndex, 3, '.', ''),
                'Y' => number_format($y + $customerIndex, 3, '.', ''),
                'ACTION' => 'ACTIVE',
                'DATE_OF_ACTION' => $startedAt->format('Y-m-d H:i:s'),
            ]);
        }
        if (($index * $customerIndex) % 13 === 0) {
            $critical[] = row($headers['critical'], [
                'NIS' => $account,
                'TIPO' => 'SINTETICO',
                'PRIORIDAD' => 'QA',
                'EMPRESA' => 'SIGCEL-QA',
                'X' => number_format($x + $customerIndex, 3, '.', ''),
                'Y' => number_format($y + $customerIndex, 3, '.', ''),
                'CITY' => $commune,
                'ACTION' => 'ACTIVE',
                'DATE_OF_ACTION' => $startedAt->format('Y-m-d H:i:s'),
            ]);
        }
    }
}

$datasets = [
    $capture.'40_clientes.txt' => csv($headers['customers'], $customers),
    $capture.'55_ed.txt' => csv($headers['electrodependents'], $electrodependents),
    ($capture + 1).'10_criticos.txt' => csv($headers['critical'], $critical),
    ($capture + 1).'30.txt' => csv($headers['orders'], $orders),
];

$zip = new ZipArchive;
if ($zip->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "No fue posible crear el ZIP.\n");
    exit(1);
}
foreach ($datasets as $name => $contents) {
    $zip->addFromString($name, $contents);
}
$zip->close();

$checksum = hash_file('sha256', $output);
file_put_contents($output.'.sha256', $checksum.'  '.basename($output).PHP_EOL);
file_put_contents($output.'.metadata.json', json_encode([
    'format' => 'power_on_snapshot_v1',
    'synthetic' => true,
    'contingencies' => $count,
    'linked_customer_references' => count($customers),
    'critical_references' => count($critical),
    'electrodependent_references' => count($electrodependents),
    'sha256' => $checksum,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL);

echo "Paquete: {$output}\n";
echo "Contingencias: {$count}\n";
echo "SHA-256: {$checksum}\n";

/** @param list<string> $headers @param array<string, string> $values @return list<string> */
function row(array $headers, array $values): array
{
    return array_map(static fn (string $header): string => $values[$header] ?? '', $headers);
}

/** @param list<string> $headers @param list<list<string>> $rows */
function csv(array $headers, array $rows): string
{
    $lines = [csvLine($headers)];
    foreach ($rows as $row) {
        $lines[] = csvLine($row);
    }

    return implode("\r\n", $lines)."\r\n";
}

/** @param list<string> $values */
function csvLine(array $values): string
{
    return implode(';', array_map(
        static fn (string $value): string => '"'.str_replace('"', '""', $value).'"',
        $values,
    ));
}
