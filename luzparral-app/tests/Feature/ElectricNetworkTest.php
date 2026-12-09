<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Controllers\ElectricNetworkController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ElectricNetworkTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/contingencias/mapa/red-electrica?north=-36&south=-36.3&east=-71.6&west=-72';

    public function test_only_map_roles_can_get_network_geometry_in_the_requested_area(): void
    {
        Storage::fake('local');
        $line = [[-72.1, -36.2], [-71.9, -36.1]];
        Storage::disk('local')->put(ElectricNetworkController::dataFile('paso-hondo'), json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                ['geometry' => ['type' => 'LineString', 'coordinates' => $line], 'properties' => ['internal' => 'test']],
                ['geometry' => ['type' => 'LineString', 'coordinates' => [[-73, -35], [-73.1, -35.1]]]],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->getJson(self::URL)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => UserRole::Viewer]))
            ->getJson(self::URL)->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => UserRole::Operator]))
            ->getJson(self::URL)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/geo+json')
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.geometry.coordinates', $line)
            ->assertJsonPath('features.0.properties', null);

        $this->get('/contingencias/mapa')->assertInertia(fn (Assert $page) => $page
            ->where('electricNetworkSectors', [['id' => 'paso-hondo', 'name' => 'Paso Hondo']])
            ->missing('electricNetwork'));
    }

    public function test_each_sector_is_requested_and_advertised_independently(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(ElectricNetworkController::dataFile('retiro'), json_encode([
            'type' => 'FeatureCollection',
            'features' => [['geometry' => ['type' => 'LineString', 'coordinates' => [[-71.9, -36.2], [-71.8, -36.1]]]]],
        ], JSON_THROW_ON_ERROR));
        $this->actingAs(User::factory()->create(['role' => UserRole::Operator]));

        $this->getJson(self::URL.'&sector=retiro')->assertOk()->assertJsonCount(1, 'features');
        $this->getJson(self::URL.'&sector=paso-hondo')->assertNotFound();
        $this->getJson(self::URL.'&sector=ln')->assertUnprocessable()->assertJsonValidationErrors('sector');
        $this->get('/contingencias/mapa')->assertInertia(fn (Assert $page) => $page
            ->where('electricNetworkSectors', [['id' => 'retiro', 'name' => 'Retiro']]));
    }

    public function test_map_still_opens_when_the_optional_dataset_is_missing(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::Operator]))
            ->getJson(self::URL)->assertNotFound();
        $this->getJson('/contingencias/mapa/red-electrica?north=-37&south=-36&east=-71.6&west=-72')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('viewport');
        $this->get('/contingencias/mapa')->assertInertia(fn (Assert $page) => $page
            ->component('Contingencies/Map')
            ->where('electricNetworkSectors', []));
    }
}
