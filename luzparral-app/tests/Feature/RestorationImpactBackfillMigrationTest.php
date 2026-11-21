<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestorationImpactBackfillMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_restored_contingencies_receive_consistent_impact_data(): void
    {
        $now = now();
        $communeId = DB::table('communes')->insertGetId([
            'code' => 'RESTORE-QA',
            'name' => 'COMUNA REPOSICION',
            'center_lat' => -36.14,
            'center_lon' => -71.82,
            'active' => true,
        ]);
        $feederId = DB::table('feeders')->insertGetId([
            'commune_id' => $communeId,
            'code' => 'SYN-AL-RESTORE',
            'name' => 'Alimentador reposición',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $supplyPointId = DB::table('supply_points')->insertGetId([
            'synthetic_code' => 'SYN-SP-RESTORE-QA',
            'customer_code' => 'SYN-CL-RESTORE-QA',
            'commune_id' => $communeId,
            'feeder_id' => $feederId,
            'latitude' => -36.14,
            'longitude' => -71.82,
            'criticality' => 'normal',
            'active' => true,
            'installed_at' => '2024-01-01',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $contingencyId = DB::table('contingencies')->insertGetId([
            'code' => 'SYN-CONT-RESTORE-QA',
            'osf_code' => 'SYN-OSF-RESTORE-QA',
            'commune_id' => $communeId,
            'feeder_id' => $feederId,
            'status' => 'restored',
            'priority' => 'medium',
            'cause' => 'equipment_failure',
            'description' => 'Interrupción asociada a falla de equipamiento.',
            'started_at' => '2026-11-20 10:00:00',
            'restored_at' => '2026-11-20 12:00:00',
            'latitude' => -36.14,
            'longitude' => -71.82,
            'affected_total' => 1,
            'critical_affected' => 0,
            'electrodependent_affected' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('contingency_impacts')->insert([
            'contingency_id' => $contingencyId,
            'supply_point_id' => $supplyPointId,
            'status' => 'affected',
            'affected_at' => '2026-11-20 10:30:00',
            'restored_at' => null,
            'outage_minutes' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migration = require database_path('migrations/2026_11_20_000700_sync_restored_contingency_impacts.php');
        $migration->up();

        $this->assertDatabaseHas('contingency_impacts', [
            'contingency_id' => $contingencyId,
            'status' => 'restored',
            'restored_at' => '2026-11-20 12:00:00',
            'outage_minutes' => 90,
        ]);
    }
}
