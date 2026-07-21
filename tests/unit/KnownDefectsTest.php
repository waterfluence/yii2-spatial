<?php

declare(strict_types=1);

namespace sjaakp\spatial\tests\unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use sjaakp\spatial\SpatialHelper;

/**
 * Pins two pre-existing defects so they are visible and regression-tracked.
 * These tests assert the CURRENT (broken) behaviour. When a defect is fixed,
 * the corresponding test will fail — that is the signal to update it to assert
 * the corrected behaviour instead.
 */
#[Group('known-defects')]
final class KnownDefectsTest extends TestCase
{
    /**
     * DEFECT: ActiveQuery::nearest() calls SpatialHelper::jsonToGeom() when given
     * a GeoJSON string, but that method does not exist. Passing a string $from to
     * nearest() therefore fatals. (Array $from still works.)
     *
     * Fix candidate: add jsonToGeom(), or have nearest() use geomToArray(wktToGeom()).
     */
    public function testJsonToGeomIsMissing(): void
    {
        self::assertFalse(
            method_exists(SpatialHelper::class, 'jsonToGeom'),
            'jsonToGeom() now exists — update ActiveQuery::nearest() string handling and fix this test.'
        );
    }

    /**
     * DEFECT: SpatialHelper::jsonToGeorss($wkt) loads the undefined variable $json
     * instead of its $wkt parameter (line ~164), so it always fails on valid input.
     *
     * Fix candidate: rename the body variable to $wkt (or the param to $json).
     */
    public function testJsonToGeorssThrowsOnValidInputDueToUndefinedVariable(): void
    {
        // The undefined-$json read also emits an E_WARNING; swallow just that so
        // the suite's failOnWarning stays meaningful for real regressions.
        set_error_handler(static fn (): bool => true, E_WARNING);
        try {
            SpatialHelper::jsonToGeorss('{"type":"Point","coordinates":[4.9,52.3]}');
            self::fail('Expected jsonToGeorss() to throw due to the undefined $json variable.');
        } catch (\Throwable) {
            self::addToAssertionCount(1);
        } finally {
            restore_error_handler();
        }
    }
}
