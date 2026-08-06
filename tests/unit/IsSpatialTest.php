<?php

declare(strict_types=1);

namespace sjaakp\spatial\tests\unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use sjaakp\spatial\ActiveRecord;

/**
 * Tests for ActiveRecord::isSpatial(), the one pure-logic method on the
 * ActiveRecord class. It inspects a column schema's dbType and needs no DB
 * connection — a lightweight column stub is enough.
 */
#[CoversClass(ActiveRecord::class)]
final class IsSpatialTest extends TestCase
{
    /** Mimics yii\db\ColumnSchema for the single property isSpatial() reads. */
    private static function column(string $dbType): object
    {
        return (object) ['dbType' => $dbType, 'name' => 'geom'];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function spatialTypeProvider(): array
    {
        return [
            'point'              => ['point'],
            'linestring'         => ['linestring'],
            'polygon'            => ['polygon'],
            'multipoint'         => ['multipoint'],
            'multilinestring'    => ['multilinestring'],
            'multipolygon'       => ['multipolygon'],
            'geometry'           => ['geometry'],
            'geometrycollection' => ['geometrycollection'],
        ];
    }

    #[DataProvider('spatialTypeProvider')]
    public function testSpatialColumnTypesAreDetected(string $dbType): void
    {
        self::assertTrue(ActiveRecord::isSpatial(self::column($dbType)));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonSpatialTypeProvider(): array
    {
        return [
            'varchar' => ['varchar'],
            'int'     => ['int'],
            'text'    => ['text'],
            'decimal' => ['decimal'],
            'empty'   => [''],
        ];
    }

    #[DataProvider('nonSpatialTypeProvider')]
    public function testNonSpatialColumnTypesAreRejected(string $dbType): void
    {
        self::assertFalse(ActiveRecord::isSpatial(self::column($dbType)));
    }

    public function testNullColumnIsNotSpatial(): void
    {
        // getColumn() returns null for an unknown field; isSpatial() must short-circuit.
        self::assertFalse(ActiveRecord::isSpatial(null));
    }

    public function testDetectionIsCaseSensitive(): void
    {
        // in_array() is case-sensitive; MySQL reports dbType lowercase, so uppercase
        // must NOT match. This pins current behaviour (a guard against silent change).
        self::assertFalse(ActiveRecord::isSpatial(self::column('POINT')));
    }
}
