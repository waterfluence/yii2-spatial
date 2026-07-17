<?php

declare(strict_types=1);

namespace sjaakp\spatial\tests\unit;

use geoPHP\geoPHP;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use sjaakp\spatial\SpatialHelper;

/**
 * Pure-logic tests for the geoPHP format converters in SpatialHelper.
 *
 * No database is required: every method wraps geoPHP::load()->out(), so these
 * exercise the geoPHP v2.1.0 integration directly — the surface most at risk in
 * the PHP 8.3 upgrade.
 */
#[CoversClass(SpatialHelper::class)]
final class SpatialHelperTest extends TestCase
{
    /**
     * geoPHP emits WKT with a space after the type keyword: "POINT (x y)".
     * Assertions below match that canonical form.
     */
    private const POINT_WKT = 'POINT (4.9 52.3)';
    private const POINT_JSON = '{"type":"Point","coordinates":[4.9,52.3]}';

    // ---- wkt <-> json ---------------------------------------------------

    public function testWktToJsonProducesGeoJson(): void
    {
        $json = SpatialHelper::wktToJson(self::POINT_WKT);

        $decoded = json_decode((string) $json, true);
        self::assertSame('Point', $decoded['type']);
        self::assertSame([4.9, 52.3], $decoded['coordinates']);
    }

    public function testJsonToWktProducesWkt(): void
    {
        self::assertSame(self::POINT_WKT, SpatialHelper::jsonToWkt(self::POINT_JSON));
    }

    public function testWktJsonRoundTripIsStable(): void
    {
        $json = SpatialHelper::wktToJson(self::POINT_WKT);
        $backToWkt = SpatialHelper::jsonToWkt($json);

        self::assertSame(self::POINT_WKT, $backToWkt);
    }

    // ---- wktToGeom / geomToWkt / geomToArray ----------------------------

    public function testWktToGeomReturnsDecodedGeoJsonObject(): void
    {
        $geom = SpatialHelper::wktToGeom(self::POINT_WKT);

        self::assertIsObject($geom);
        self::assertSame('Point', $geom->type);
        self::assertSame([4.9, 52.3], $geom->coordinates);
    }

    public function testGeomToWktFromGeoJsonObject(): void
    {
        $geom = json_decode(self::POINT_JSON);   // stdClass, as returned by wktToGeom()

        self::assertSame(self::POINT_WKT, SpatialHelper::geomToWkt($geom));
    }

    public function testWktToGeomThenGeomToWktRoundTrip(): void
    {
        $geom = SpatialHelper::wktToGeom(self::POINT_WKT);

        self::assertSame(self::POINT_WKT, SpatialHelper::geomToWkt($geom));
    }

    public function testGeomToArrayNormalisesObjectToArray(): void
    {
        $obj = json_decode(self::POINT_JSON);   // stdClass

        $arr = SpatialHelper::geomToArray($obj);

        self::assertIsArray($arr);
        self::assertSame('Point', $arr['type']);
        self::assertSame([4.9, 52.3], $arr['coordinates']);
    }

    // ---- round trips across every geometry type -------------------------

    /**
     * @return array<string, array{0: string}>
     */
    public static function geometryWktProvider(): array
    {
        return [
            'point'              => ['POINT (4.9 52.3)'],
            'linestring'         => ['LINESTRING (0 0, 1 1, 2 2)'],
            'polygon'            => ['POLYGON ((0 0, 4 0, 4 4, 0 4, 0 0))'],
            'polygon with hole'  => ['POLYGON ((0 0, 6 0, 6 6, 0 6, 0 0), (2 2, 2 3, 3 3, 3 2, 2 2))'],
            'multipoint'         => ['MULTIPOINT (0 0, 1 1)'],
            'multilinestring'    => ['MULTILINESTRING ((0 0, 1 1), (2 2, 3 3))'],
            'multipolygon'       => ['MULTIPOLYGON (((0 0, 1 0, 1 1, 0 1, 0 0)), ((2 2, 3 2, 3 3, 2 3, 2 2)))'],
        ];
    }

    #[DataProvider('geometryWktProvider')]
    public function testWktSurvivesGeomRoundTrip(string $wkt): void
    {
        // Normalise the input through geoPHP so whitespace matches the library's output.
        $canonical = geoPHP::load($wkt, 'wkt')->out('wkt');

        $geom = SpatialHelper::wktToGeom($canonical);
        self::assertSame($canonical, SpatialHelper::geomToWkt($geom), 'WKT changed across wkt->geom->wkt');
    }

    #[DataProvider('geometryWktProvider')]
    public function testWktSurvivesJsonRoundTrip(string $wkt): void
    {
        $canonical = geoPHP::load($wkt, 'wkt')->out('wkt');

        $json = SpatialHelper::wktToJson($canonical);
        self::assertSame($canonical, SpatialHelper::jsonToWkt($json), 'WKT changed across wkt->json->wkt');
    }

    // ---- kml family -----------------------------------------------------

    public function testWktToKmlAndBack(): void
    {
        $kml = SpatialHelper::wktToKml(self::POINT_WKT);

        self::assertStringContainsString('<Point>', $kml);
        self::assertStringContainsString('4.9,52.3', $kml);
        self::assertSame(self::POINT_WKT, SpatialHelper::kmlToWkt($kml));
    }

    public function testKmlToJsonRoundTrip(): void
    {
        $kml = SpatialHelper::wktToKml(self::POINT_WKT);

        $json = SpatialHelper::kmlToJson($kml);
        self::assertSame(self::POINT_WKT, SpatialHelper::jsonToWkt($json));
    }

    public function testJsonToKml(): void
    {
        $kml = SpatialHelper::jsonToKml(self::POINT_JSON);

        self::assertStringContainsString('<Point>', $kml);
        self::assertStringContainsString('4.9,52.3', $kml);
    }

    // ---- gpx family (gpx carries lines/points, not bare coordinates) ----

    public function testWktToGpxAndBack(): void
    {
        $wkt = geoPHP::load('LINESTRING (0 0, 1 1, 2 2)', 'wkt')->out('wkt');

        $gpx = SpatialHelper::wktToGpx($wkt);
        self::assertStringContainsString('<gpx', $gpx);
        self::assertSame($wkt, SpatialHelper::gpxToWkt($gpx));
    }

    public function testGpxToJsonRoundTrip(): void
    {
        $wkt = geoPHP::load('LINESTRING (0 0, 1 1, 2 2)', 'wkt')->out('wkt');
        $gpx = SpatialHelper::wktToGpx($wkt);

        $json = SpatialHelper::gpxToJson($gpx);
        self::assertSame($wkt, SpatialHelper::jsonToWkt($json));
    }

    public function testJsonToGpx(): void
    {
        $wkt = geoPHP::load('LINESTRING (0 0, 1 1, 2 2)', 'wkt')->out('wkt');
        $json = SpatialHelper::wktToJson($wkt);

        $gpx = SpatialHelper::jsonToGpx($json);
        self::assertStringContainsString('<gpx', $gpx);
    }

    // ---- georss family --------------------------------------------------

    public function testWktToGeorssAndBack(): void
    {
        $georss = SpatialHelper::wktToGeorss(self::POINT_WKT);

        self::assertStringContainsString('point', $georss);
        // georss lists lat before lng
        self::assertStringContainsString('52.3 4.9', $georss);
        self::assertSame(self::POINT_WKT, SpatialHelper::georssToWkt($georss));
    }

    public function testGeorssToJsonRoundTrip(): void
    {
        $georss = SpatialHelper::wktToGeorss(self::POINT_WKT);

        $json = SpatialHelper::georssToJson($georss);
        self::assertSame(self::POINT_WKT, SpatialHelper::jsonToWkt($json));
    }

    public function testGeorssToKml(): void
    {
        $georss = SpatialHelper::wktToGeorss(self::POINT_WKT);

        $kml = SpatialHelper::georssToKml($georss);
        self::assertStringContainsString('<Point>', $kml);
    }

    // ---- error handling -------------------------------------------------

    public function testLoadingGarbageWktThrows(): void
    {
        $this->expectException(\Throwable::class);
        SpatialHelper::wktToJson('this is not wkt');
    }
}
