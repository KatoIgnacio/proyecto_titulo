<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Commune;
use App\Models\Contingency;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class PowerOnContingencyImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_power_on_package_can_be_previewed_and_imported_without_persisting_personal_data(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $existingCommune = Commune::query()->create([
            'code' => 'COM-01',
            'name' => 'PARRAL',
            'center_lat' => -36.143,
            'center_lon' => -71.826,
            'active' => true,
        ]);
        $previewFile = $this->package();

        $this->actingAs($admin)
            ->postJson(route('imports.preview'), [
                'source' => 'power_on_snapshot_v1',
                'file' => $previewFile,
            ])
            ->assertOk()
            ->assertJsonPath('total_rows', 1)
            ->assertJsonPath('accepted_rows', 1)
            ->assertJsonPath('rejected_rows', 0)
            ->assertJsonPath('can_import', true);

        $file = $this->package();
        $checksum = hash_file('sha256', $file->getRealPath());
        $this->actingAs($admin)
            ->post(route('imports.store'), [
                'source' => 'power_on_snapshot_v1',
                'file' => $file,
                'checksum' => $checksum,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $batch = ImportBatch::query()->firstOrFail();
        $contingency = Contingency::query()->with(['commune', 'feeder'])->firstOrFail();
        $this->assertSame('Captura Power On', $batch->source_name);
        $this->assertSame('ORD-REAL-1', $contingency->osf_code);
        $this->assertSame(3, $contingency->affected_total);
        $this->assertSame(1, $contingency->critical_affected);
        $this->assertSame(1, $contingency->electrodependent_affected);
        $this->assertSame('PARRAL', $contingency->commune->name);
        $this->assertSame($existingCommune->id, $contingency->commune_id);
        $this->assertDatabaseCount('communes', 1);
        $this->assertSame('AL-01', $contingency->feeder->name);
        $this->assertSame('Interrupción de suministro registrada en Power On.', $contingency->description);
        $this->assertStringNotContainsString('100', $contingency->description);
        $this->assertDatabaseCount('contingency_history', 1);
    }

    private function package(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'power-on-feature-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('20250612160040_clientes.txt', $this->dataset('customers', [
            'INCIDENT_ID' => 'INC-1',
            'CUSTOMER_ID' => 'CUSTOMER-1',
            'CUSTOMER_ACCOUNT' => '100',
            'CITY' => 'Parral',
            'ORDER_ID' => 'ORD-REAL-1',
            'X' => '245806.892',
            'Y' => '5996914.165',
        ], windows1252: true));
        $zip->addFromString('20250612160114_ed.txt', $this->dataset('electrodependents', ['NIS' => '100']));
        $zip->addFromString('20250612160131_criticos.txt', $this->dataset('critical', ['NIS' => '100']));
        $zip->addFromString('20250612160150.txt', $this->dataset('orders', [
            'BD' => 'BD',
            'ORDER_ID' => 'ORD-REAL-1',
            'TIPO_ORDEN' => 'RED',
            'ALIMENTADOR' => 'AL-01',
            'CUSTOMERS' => '3',
            'STATUS' => 'Nuevo',
            'PRIORITY' => '1',
            'CREATION_TIME' => '2025-06-12T10:00:00',
            'ETR' => '2025-06-12T12:00:00',
            'X' => '245806.892',
            'Y' => '5996914.165',
        ]));
        $zip->close();

        return new UploadedFile($path, 'captura-power-on.zip', 'application/zip', null, true);
    }

    /** @param array<string, string> $overrides */
    private function dataset(string $type, array $overrides, bool $windows1252 = false): string
    {
        $headers = $this->headers($type);
        $values = array_fill_keys($headers, '');
        foreach ($overrides as $field => $value) {
            $values[$field] = $value;
        }
        $contents = $this->csv($headers).$this->csv(array_values($values));

        return $windows1252 ? mb_convert_encoding($contents, 'Windows-1252', 'UTF-8') : $contents;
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
