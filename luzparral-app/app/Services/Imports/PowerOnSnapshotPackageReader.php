<?php

namespace App\Services\Imports;

use App\Data\PowerOnSnapshotPackage;
use App\Exceptions\PowerOnPackageException;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class PowerOnSnapshotPackageReader
{
    private const MAX_ENTRIES = 4;

    private const MAX_UNCOMPRESSED_BYTES = 20 * 1024 * 1024;

    private const MAX_CAPTURE_SPAN_SECONDS = 300;

    /** @var array<string, list<string>> */
    private const HEADERS = [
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

    public function __construct(private readonly PowerOnOperationalProjector $projector) {}

    public function read(UploadedFile $file): PowerOnSnapshotPackage
    {
        $path = $file->getRealPath();
        $checksum = hash_file('sha256', $path);

        if ($checksum === false) {
            throw new PowerOnPackageException('UNREADABLE_PACKAGE', 'No fue posible leer el paquete Power On.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new PowerOnPackageException('INVALID_ZIP', 'El archivo no corresponde a un ZIP válido.');
        }

        try {
            return $this->readArchive($zip, $checksum);
        } finally {
            $zip->close();
        }
    }

    private function readArchive(ZipArchive $zip, string $checksum): PowerOnSnapshotPackage
    {
        if ($zip->numFiles !== self::MAX_ENTRIES) {
            throw new PowerOnPackageException(
                'INVALID_FILE_SET',
                'El paquete debe contener exactamente los cuatro archivos de una captura Power On.',
            );
        }

        $datasets = [];
        $records = [];
        $timestamps = [];
        $uncompressedBytes = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            if (! is_array($stat)) {
                throw new PowerOnPackageException('UNREADABLE_ENTRY', 'No fue posible inspeccionar un archivo del paquete.');
            }

            $name = str_replace('\\', '/', (string) $stat['name']);
            if ($name === '' || str_contains($name, '/') || str_contains($name, '..')) {
                throw new PowerOnPackageException('UNSAFE_ENTRY', 'El ZIP contiene una ruta no permitida.');
            }

            [$dataset, $timestamp] = $this->classify($name);
            if (isset($datasets[$dataset])) {
                throw new PowerOnPackageException('DUPLICATE_DATASET', "El paquete repite el archivo {$dataset}.");
            }

            $size = (int) ($stat['size'] ?? 0);
            $uncompressedBytes += $size;
            if ($size <= 0 || $uncompressedBytes > self::MAX_UNCOMPRESSED_BYTES) {
                throw new PowerOnPackageException('PACKAGE_TOO_LARGE', 'El contenido descomprimido excede el límite permitido.');
            }

            $contents = $zip->getFromIndex($index);
            if (! is_string($contents)) {
                throw new PowerOnPackageException('UNREADABLE_ENTRY', "No fue posible leer {$name}.");
            }

            [$datasets[$dataset], $records[$dataset]] = $this->inspectDataset($dataset, $name, $contents);
            $timestamps[] = $timestamp;
        }

        $missing = array_values(array_diff(array_keys(self::HEADERS), array_keys($datasets)));
        if ($missing !== []) {
            throw new PowerOnPackageException('MISSING_DATASET', 'Faltan archivos requeridos: '.implode(', ', $missing).'.');
        }

        sort($timestamps);
        $startedAt = $timestamps[0];
        $completedAt = $timestamps[array_key_last($timestamps)];
        if ($completedAt->getTimestamp() - $startedAt->getTimestamp() > self::MAX_CAPTURE_SPAN_SECONDS) {
            throw new PowerOnPackageException('MIXED_CAPTURE', 'Los archivos no pertenecen a la misma ventana de captura.');
        }

        ksort($datasets);

        $contingencies = $this->projector->project(
            $records['orders'],
            $records['customers'],
            $records['electrodependents'],
            $records['critical'],
        );
        $networkOrders = count(array_filter(
            $records['orders'],
            static fn (array $order): bool => mb_strtoupper(trim($order['TIPO_ORDEN'] ?? ''), 'UTF-8') === 'RED',
        ));
        if (count($contingencies) !== $networkOrders) {
            throw new PowerOnPackageException(
                'UNPROJECTABLE_ORDER',
                'Una o más órdenes de red no contienen los campos necesarios para su incorporación.',
            );
        }
        if (count(array_unique(array_column($contingencies, 'code'))) !== count($contingencies)) {
            throw new PowerOnPackageException('DUPLICATE_ORDER', 'El paquete contiene órdenes de red repetidas.');
        }

        return new PowerOnSnapshotPackage($checksum, $startedAt, $completedAt, $datasets, $contingencies);
    }

    /** @return array{string, DateTimeImmutable} */
    private function classify(string $name): array
    {
        if (preg_match('/^(\d{14})(_clientes|_ed|_criticos)?\.txt$/i', $name, $matches) !== 1) {
            throw new PowerOnPackageException('INVALID_FILENAME', "Nombre de archivo no reconocido: {$name}.");
        }

        $timestamp = DateTimeImmutable::createFromFormat('!YmdHis', $matches[1]);
        if (! $timestamp) {
            throw new PowerOnPackageException('INVALID_TIMESTAMP', "El nombre {$name} contiene una fecha inválida.");
        }

        $dataset = match (mb_strtolower($matches[2] ?? '', 'UTF-8')) {
            '_clientes' => 'customers',
            '_ed' => 'electrodependents',
            '_criticos' => 'critical',
            default => 'orders',
        };

        return [$dataset, $timestamp];
    }

    /**
     * @return array{
     *     array{file: string, encoding: string, rows: int, headers: list<string>},
     *     list<array<string, string>>
     * }
     */
    private function inspectDataset(string $dataset, string $name, string $rawContents): array
    {
        [$contents, $encoding] = $this->normalizeEncoding($rawContents);
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false || fwrite($stream, $contents) === false || rewind($stream) === false) {
            throw new PowerOnPackageException('UNREADABLE_ENTRY', "No fue posible procesar {$name}.");
        }

        $rawHeaders = fgetcsv($stream, 0, ';', '"', '');
        if (! is_array($rawHeaders)) {
            fclose($stream);
            throw new PowerOnPackageException('EMPTY_DATASET', "El archivo {$name} está vacío.");
        }

        $headers = array_map(
            static fn (string $header): string => mb_strtoupper(trim($header, " \t\n\r\0\x0B\xEF\xBB\xBF"), 'UTF-8'),
            $rawHeaders,
        );

        if ($headers !== self::HEADERS[$dataset]) {
            fclose($stream);
            throw new PowerOnPackageException('INVALID_HEADER', "La cabecera de {$name} no coincide con el formato Power On esperado.");
        }

        $rows = 0;
        $records = [];
        $trailerSeen = false;
        while (($values = fgetcsv($stream, 0, ';', '"', '')) !== false) {
            if ($values === [null] || $values === ['']) {
                continue;
            }

            if (($values[0] ?? '') === 'BDVR' && count($values) !== count($headers)) {
                if ($trailerSeen) {
                    fclose($stream);
                    throw new PowerOnPackageException('DUPLICATE_TRAILER', "El archivo {$name} repite su registro de cierre.");
                }

                $trailerSeen = true;

                continue;
            }

            if ($trailerSeen) {
                fclose($stream);
                throw new PowerOnPackageException('DATA_AFTER_TRAILER', "El archivo {$name} contiene datos después de su registro de cierre.");
            }

            $rows++;
            if (count($values) !== count($headers)) {
                fclose($stream);
                throw new PowerOnPackageException(
                    'COLUMN_COUNT',
                    sprintf('El registro CSV %d de %s no coincide con la cabecera.', $rows + 1, $name),
                );
            }

            /** @var array<string, string> $record */
            $record = array_combine($headers, array_map(
                static fn (?string $value): string => trim((string) $value),
                $values,
            ));
            $records[] = $record;
        }
        fclose($stream);

        return [[
            'file' => $name,
            'encoding' => $encoding,
            'rows' => $rows,
            'headers' => $headers,
        ], $records];
    }

    /** @return array{string, string} */
    private function normalizeEncoding(string $contents): array
    {
        if (str_starts_with($contents, "\xEF\xBB\xBF")) {
            return [substr($contents, 3), 'UTF-8'];
        }

        if (mb_check_encoding($contents, 'UTF-8')) {
            return [$contents, 'UTF-8'];
        }

        $converted = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        if (! mb_check_encoding($converted, 'UTF-8')) {
            throw new PowerOnPackageException('INVALID_ENCODING', 'El paquete contiene texto con una codificación no admitida.');
        }

        return [$converted, 'Windows-1252'];
    }
}
