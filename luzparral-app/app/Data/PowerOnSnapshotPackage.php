<?php

namespace App\Data;

use DateTimeImmutable;

class PowerOnSnapshotPackage
{
    /**
     * @param  array<string, array{file: string, encoding: string, rows: int, headers: list<string>}>  $datasets
     * @param  list<array<string, mixed>>  $contingencies
     */
    public function __construct(
        public readonly string $checksum,
        public readonly DateTimeImmutable $startedAt,
        public readonly DateTimeImmutable $completedAt,
        public readonly array $datasets,
        public readonly array $contingencies = [],
    ) {}

    public function totalRows(): int
    {
        return array_sum(array_column($this->datasets, 'rows'));
    }
}
