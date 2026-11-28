<?php

namespace Tests\Unit;

use App\Exceptions\PowerOnPackageException;
use App\Services\Imports\PowerOnSnapshotPackageReader;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

class PowerOnSnapshotPackageReaderTest extends TestCase
{
    #[Test]
    public function it_recognizes_the_four_power_on_datasets_without_exposing_values(): void
    {
        $package = app(PowerOnSnapshotPackageReader::class)->read($this->package());

        $this->assertSame(4, $package->totalRows());
        $this->assertSame(['critical', 'customers', 'electrodependents', 'orders'], array_keys($package->datasets));
        $this->assertSame('2026-06-12 16:00:40', $package->startedAt->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-12 16:01:50', $package->completedAt->format('Y-m-d H:i:s'));
        $this->assertSame('Windows-1252', $package->datasets['customers']['encoding']);
        $this->assertArrayNotHasKey('records', $package->datasets['customers']);
    }

    #[Test]
    public function it_rejects_packages_with_a_missing_dataset(): void
    {
        $this->expectException(PowerOnPackageException::class);
        $this->expectExceptionMessage('exactamente los cuatro archivos');

        app(PowerOnSnapshotPackageReader::class)->read($this->package(exclude: 'critical'));
    }

    #[Test]
    public function it_rejects_files_from_different_capture_windows(): void
    {
        try {
            app(PowerOnSnapshotPackageReader::class)->read($this->package(orderTimestamp: '20260612170000'));
            $this->fail('El paquete debía rechazarse.');
        } catch (PowerOnPackageException $error) {
            $this->assertSame('MIXED_CAPTURE', $error->errorCode);
        }
    }

    #[Test]
    public function it_rejects_an_unexpected_header(): void
    {
        try {
            app(PowerOnSnapshotPackageReader::class)->read($this->package(invalidOrdersHeader: true));
            $this->fail('El paquete debía rechazarse.');
        } catch (PowerOnPackageException $error) {
            $this->assertSame('INVALID_HEADER', $error->errorCode);
        }
    }

    #[Test]
    public function it_accepts_quoted_multiline_fields_from_power_on(): void
    {
        $package = app(PowerOnSnapshotPackageReader::class)->read($this->package(multilineCustomerField: true));

        $this->assertSame(1, $package->datasets['customers']['rows']);
    }

    #[Test]
    public function it_accepts_the_power_on_bdvr_trailer_without_counting_it_as_data(): void
    {
        $package = app(PowerOnSnapshotPackageReader::class)->read($this->package(withTrailer: true));

        $this->assertSame(1, $package->datasets['customers']['rows']);
        $this->assertSame(1, $package->datasets['orders']['rows']);
    }

    private function package(
        ?string $exclude = null,
        string $orderTimestamp = '20260612160150',
        bool $invalidOrdersHeader = false,
        bool $multilineCustomerField = false,
        bool $withTrailer = false,
    ): UploadedFile {
        $path = tempnam(sys_get_temp_dir(), 'power-on-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        $datasets = [
            'customers' => [
                '20260612160040_clientes.txt',
                $this->customers($this->headers('customers'), $multilineCustomerField)
                    .($withTrailer ? $this->csv(['BDVR', 'REGISTROS GENERADOS', '2026-06-12 16:00']) : ''),
            ],
            'electrodependents' => ['20260612160114_ed.txt', $this->row($this->headers('electrodependents'), 'ED')],
            'critical' => ['20260612160131_criticos.txt', $this->row($this->headers('critical'), 'CRIT')],
            'orders' => [
                "{$orderTimestamp}.txt",
                $this->row($invalidOrdersHeader ? ['INVALID'] : $this->headers('orders'), 'ORD')
                    .($withTrailer ? $this->csv(['BDVR', 'REGISTROS', 'FECHA', 'CAMPO4', 'CAMPO5', 'CAMPO6', 'CAMPO7']) : ''),
            ],
        ];

        foreach ($datasets as $key => [$name, $contents]) {
            if ($key !== $exclude) {
                $zip->addFromString($name, $contents);
            }
        }
        $zip->close();

        return new UploadedFile($path, 'captura-power-on.zip', 'application/zip', null, true);
    }

    /** @param list<string> $headers */
    private function row(array $headers, string $prefix): string
    {
        return $this->csv($headers).$this->csv(array_map(
            static fn (int $index): string => "{$prefix}-{$index}",
            array_keys($headers),
        ));
    }

    /** @param list<string> $headers */
    private function customers(array $headers, bool $multilineField = false): string
    {
        $values = array_map(
            static fn (int $index): string => "CLIENTE-Ñ-{$index}",
            array_keys($headers),
        );
        if ($multilineField) {
            $values[array_search('DESCRIPTION', $headers, true)] = "Observación primera línea\nsegunda línea";
        }

        return mb_convert_encoding($this->csv($headers).$this->csv($values), 'Windows-1252', 'UTF-8');
    }

    /** @param list<string> $values */
    private function csv(array $values): string
    {
        return implode(';', array_map(
            static fn (string $value): string => '"'.str_replace('"', '""', $value).'"',
            $values,
        ))."\r\n";
    }

    /** @return list<string> */
    private function headers(string $dataset): array
    {
        return match ($dataset) {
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
        };
    }
}
