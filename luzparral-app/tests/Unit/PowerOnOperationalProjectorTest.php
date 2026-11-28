<?php

namespace Tests\Unit;

use App\Services\Imports\PowerOnOperationalProjector;
use App\Services\Imports\Utm19SouthConverter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PowerOnOperationalProjectorTest extends TestCase
{
    #[Test]
    public function it_projects_only_network_orders_and_aggregates_impacts_without_personal_data(): void
    {
        $projector = new PowerOnOperationalProjector(new Utm19SouthConverter);
        $rows = $projector->project(
            [
                $this->order('RED', 'ORD-1'),
                $this->order('DOM', 'ORD-2'),
            ],
            [
                $this->customer('ORD-1', '100', 'Parral'),
                $this->customer('ORD-1', '200', 'Parral'),
                $this->customer('ORD-1', '300', 'Retiro'),
            ],
            [['NIS' => '100']],
            [['NIS' => '200']],
        );

        $this->assertCount(1, $rows);
        $this->assertSame('PARRAL', $rows[0]['commune_reference']['name']);
        $this->assertSame(12, $rows[0]['affected_total']);
        $this->assertSame(1, $rows[0]['electrodependent_affected']);
        $this->assertSame(1, $rows[0]['critical_affected']);
        $this->assertSame('reported', $rows[0]['status']);
        $this->assertSame('critical', $rows[0]['priority']);
        $this->assertArrayNotHasKey('NIS', $rows[0]);
        $this->assertArrayNotHasKey('CUSTOMER_ACCOUNT', $rows[0]);
    }

    #[Test]
    public function it_uses_the_nearest_customer_commune_when_an_order_has_no_customer_rows(): void
    {
        $projector = new PowerOnOperationalProjector(new Utm19SouthConverter);
        $rows = $projector->project(
            [$this->order('RED', 'ORD-1')],
            [$this->customer('ANOTHER', '100', 'Longaví')],
            [],
            [],
        );

        $this->assertSame('LONGAVI', $rows[0]['commune_reference']['name']);
    }

    /** @return array<string, string> */
    private function order(string $type, string $id): array
    {
        return [
            'TIPO_ORDEN' => $type,
            'ORDER_ID' => $id,
            'X' => '245806.892',
            'Y' => '5996914.165',
            'CREATION_TIME' => '2025-06-12T10:00:00',
            'ETR' => '2025-06-12T12:00:00',
            'ALIMENTADOR' => 'AL-01',
            'CUSTOMERS' => '12',
            'STATUS' => 'Nuevo',
            'PRIORITY' => '1',
            'CAUSE' => '',
        ];
    }

    /** @return array<string, string> */
    private function customer(string $orderId, string $account, string $city): array
    {
        return [
            'ORDER_ID' => $orderId,
            'CUSTOMER_ACCOUNT' => $account,
            'CITY' => $city,
            'X' => '245806.892',
            'Y' => '5996914.165',
        ];
    }
}
