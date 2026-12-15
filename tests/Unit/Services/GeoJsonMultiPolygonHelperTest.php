<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use Emoti\CommonResources\DTO\GeoJsonGeometryDTO;
use Emoti\CommonResources\Enums\GeoJsonGeometryType;
use Emoti\CommonResources\Services\LocationsHelper;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class GeoJsonMultiPolygonHelperTest extends TestCase
{
    private const FIRST_SQUARE = [[[21.0, 52.0], [21.1, 52.0], [21.1, 52.1], [21.0, 52.1], [21.0, 52.0]]];
    private const SECOND_SQUARE = [[[22.0, 53.0], [22.1, 53.0], [22.1, 53.1], [22.0, 53.1], [22.0, 53.0]]];

    public function test_multipolygon_with_one_polygon_expands_to_polygon_without_merging_in_database(): void
    {
        DB::shouldReceive('selectOne')->never();

        $multiPolygon = new GeoJsonGeometryDTO(GeoJsonGeometryType::MULTIPOLYGON, [self::FIRST_SQUARE]);

        $expanded = LocationsHelper::extendGeometryWithRadius($multiPolygon, 1.0);

        $this->assertSame(GeoJsonGeometryType::POLYGON, $expanded->type);
        $this->assertCount(1, $expanded->coordinates);
        $this->assertIsFloat($expanded->coordinates[0][0][0]);
    }

    public function test_multipolygon_with_many_polygons_is_merged_in_database_as_multipolygon(): void
    {
        $merged = ['type' => 'MultiPolygon', 'coordinates' => [self::FIRST_SQUARE, self::SECOND_SQUARE]];

        DB::shouldReceive('selectOne')
            ->once()
            ->withArgs(function (string $sql, array $bindings): bool {
                $geoJson = json_decode($bindings[0], true);

                return $geoJson['type'] === 'MultiPolygon'
                    && count($geoJson['coordinates']) === 2
                    && is_float($geoJson['coordinates'][0][0][0][0]);
            })
            ->andReturn((object) ['geojson' => json_encode($merged)]);

        $multiPolygon = new GeoJsonGeometryDTO(
            GeoJsonGeometryType::MULTIPOLYGON,
            [self::FIRST_SQUARE, self::SECOND_SQUARE],
        );

        $expanded = LocationsHelper::extendGeometryWithRadius($multiPolygon, 1.0);

        $this->assertSame(GeoJsonGeometryType::MULTIPOLYGON, $expanded->type);
        $this->assertCount(2, $expanded->coordinates);
    }
}
