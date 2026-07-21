<?php

declare(strict_types=1);

namespace sjaakp\spatial\tests\db;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use sjaakp\spatial\ActiveRecord;
use Yii;
use yii\console\Application;
use yii\db\Connection;

/**
 * Integration tests for the spatial ActiveRecord round trip. These need a live
 * MySQL/MariaDB with spatial support — they are NOT run by the default unit
 * suite in CI. Point them at a database with:
 *
 *   SPATIAL_TEST_DSN="mysql:host=<MYSQL_HOST>;dbname=<MYSQL_DATABASE>" \
 *   SPATIAL_TEST_USER=<MYSQL_USER> SPATIAL_TEST_PASS=<MYSQL_PASSWORD> \
 *   php phpunit.phar --testsuite db
 *
 * The parent app (waterfluence/commercial) runs the equivalent coverage via its
 * own Codeception spatial tests; this file lets the extension be exercised
 * standalone when a DB is available.
 */
#[Group('db')]
final class SpatialActiveRecordDbTest extends TestCase
{
    private const TABLE = 'spatial_fixture';

    public static function setUpBeforeClass(): void
    {
        $dsn = getenv('SPATIAL_TEST_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('SPATIAL_TEST_DSN not set — skipping DB integration tests.');
        }

        new Application([
            'id' => 'spatial-test',
            'basePath' => dirname(__DIR__),
            'components' => [
                'db' => [
                    'class' => Connection::class,
                    'dsn' => $dsn,
                    'username' => getenv('SPATIAL_TEST_USER') ?: 'root',
                    'password' => getenv('SPATIAL_TEST_PASS') ?: '',
                    'charset' => 'utf8mb4',
                ],
            ],
        ]);

        $db = Yii::$app->db;
        $db->createCommand()->dropTable(self::TABLE)->execute();
        // NOT NULL SRID-less POINT keeps this portable across MySQL 5.7/8 + MariaDB.
        $db->createCommand(
            'CREATE TABLE ' . self::TABLE . ' (id INT PRIMARY KEY AUTO_INCREMENT, name VARCHAR(64), center POINT NOT NULL)'
        )->execute();
    }

    public static function tearDownAfterClass(): void
    {
        if (Yii::$app !== null) {
            Yii::$app->db->createCommand()->dropTable(self::TABLE)->execute();
            Yii::$app = null;
        }
    }

    public function testIsSpatialUsesRealSchema(): void
    {
        $schema = SpatialFixture::getTableSchema();

        self::assertFalse(ActiveRecord::isSpatial($schema->getColumn('name')));
        self::assertTrue(ActiveRecord::isSpatial($schema->getColumn('center')));
    }

    public function testSaveWktStringAndReadBackAsGeometry(): void
    {
        $model = new SpatialFixture();
        $model->name = 'amsterdam';
        $model->center = 'POINT (4.9 52.3)';   // WKT string in; beforeSave wraps it
        self::assertTrue($model->save(), print_r($model->errors, true));

        $reloaded = SpatialFixture::findOne($model->id);
        self::assertNotNull($reloaded);

        // afterFind() must convert the raw WKT column into a decoded GeoJSON object.
        self::assertIsObject($reloaded->center);
        self::assertSame('Point', $reloaded->center->type);
        self::assertEqualsWithDelta(4.9, $reloaded->center->coordinates[0], 1e-6);
        self::assertEqualsWithDelta(52.3, $reloaded->center->coordinates[1], 1e-6);
    }

    public function testAttributeIsRestoredAfterSave(): void
    {
        // afterSave() restores the in-memory attribute to its pre-save value,
        // so the saved instance keeps the original geometry (not the Expression).
        $model = new SpatialFixture();
        $model->name = 'rotterdam';
        $model->center = 'POINT (4.48 51.92)';
        self::assertTrue($model->save());

        self::assertSame('POINT (4.48 51.92)', $model->center);
    }

    public function testNearestOrdersByDistanceWithArrayInput(): void
    {
        SpatialFixture::deleteAll();
        $seed = [
            'near' => 'POINT (4.90 52.30)',
            'mid'  => 'POINT (5.10 52.10)',
            'far'  => 'POINT (6.50 53.00)',
        ];
        foreach ($seed as $name => $wkt) {
            $m = new SpatialFixture();
            $m->name = $name;
            $m->center = $wkt;
            self::assertTrue($m->save());
        }

        // Array input [lng, lat] avoids the jsonToGeom() defect (see KnownDefectsTest).
        $rows = SpatialFixture::find()->nearest([4.9, 52.3], 'center', 200)->all();

        self::assertNotEmpty($rows);
        self::assertSame('near', $rows[0]->name, 'nearest() did not order by ascending distance');
    }
}

/**
 * Minimal spatial model backed by the fixture table created in setUpBeforeClass().
 */
class SpatialFixture extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'spatial_fixture';
    }
}
