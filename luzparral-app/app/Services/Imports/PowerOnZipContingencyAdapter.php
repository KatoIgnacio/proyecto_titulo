<?php

namespace App\Services\Imports;

use App\Contracts\ContingencyImportAdapter;
use App\Data\ContingencyImportPreview;
use App\Exceptions\PowerOnPackageException;
use App\Models\Contingency;
use Illuminate\Http\UploadedFile;

class PowerOnZipContingencyAdapter implements ContingencyImportAdapter
{
    public function __construct(private readonly PowerOnSnapshotPackageReader $reader) {}

    public function key(): string
    {
        return 'power_on_snapshot_v1';
    }

    public function label(): string
    {
        return 'Captura Power On';
    }

    public function preview(UploadedFile $file): ContingencyImportPreview
    {
        try {
            $package = $this->reader->read($file);
        } catch (PowerOnPackageException $error) {
            return new ContingencyImportPreview(
                hash_file('sha256', $file->getRealPath()) ?: str_repeat('0', 64),
                'No determinada',
                ';',
                0,
                [],
                [[
                    'source_row_number' => 1,
                    'field_name' => 'file',
                    'error_code' => $error->errorCode,
                    'message' => $error->getMessage(),
                    'synthetic_reference' => 'POWER-ON-PACKAGE',
                ]],
                true,
            );
        }

        $rows = $package->contingencies;
        $existingCodes = Contingency::query()->whereIn('code', array_column($rows, 'code'))->pluck('code')->flip();
        $existingOsfCodes = Contingency::query()->whereIn('osf_code', array_column($rows, 'osf_code'))->pluck('osf_code')->flip();
        $accepted = [];
        $errors = [];

        foreach ($rows as $row) {
            $duplicates = [];
            if ($existingCodes->has($row['code'])) {
                $duplicates[] = $this->duplicate($row, 'code', 'La contingencia Power On ya existe en la base.');
            }
            if ($existingOsfCodes->has($row['osf_code'])) {
                $duplicates[] = $this->duplicate($row, 'osf', 'La orden Power On ya existe en la base.');
            }

            if ($duplicates === []) {
                $accepted[] = $row;
            } else {
                array_push($errors, ...$duplicates);
            }
        }

        $encodings = array_values(array_unique(array_column($package->datasets, 'encoding')));

        return new ContingencyImportPreview(
            $package->checksum,
            implode(' / ', $encodings),
            ';',
            count($rows),
            $accepted,
            $errors,
        );
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function duplicate(array $row, string $field, string $message): array
    {
        return [
            'source_row_number' => $row['source_row_number'],
            'field_name' => $field,
            'error_code' => 'DUPLICATE_DATABASE',
            'message' => $message,
            'synthetic_reference' => $row['code'],
        ];
    }
}
