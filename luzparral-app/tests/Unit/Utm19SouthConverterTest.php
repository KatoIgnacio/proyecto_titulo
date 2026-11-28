<?php

namespace Tests\Unit;

use App\Services\Imports\Utm19SouthConverter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class Utm19SouthConverterTest extends TestCase
{
    #[Test]
    public function it_converts_utm_zone_19_south_coordinates_to_wgs84(): void
    {
        $centralMeridian = (new Utm19SouthConverter)->toWgs84(500000, 10000000);
        $regionalPoint = (new Utm19SouthConverter)->toWgs84(245806.892, 5996914.165);

        $this->assertEqualsWithDelta(0.0, $centralMeridian['latitude'], 0.0000001);
        $this->assertEqualsWithDelta(-69.0, $centralMeridian['longitude'], 0.0000001);
        $this->assertGreaterThanOrEqual(-37.0, $regionalPoint['latitude']);
        $this->assertLessThanOrEqual(-35.0, $regionalPoint['latitude']);
        $this->assertGreaterThanOrEqual(-73.0, $regionalPoint['longitude']);
        $this->assertLessThanOrEqual(-71.0, $regionalPoint['longitude']);
    }

    #[Test]
    public function it_rejects_values_outside_the_utm_range(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Utm19SouthConverter)->toWgs84(0, 5996914.165);
    }
}
