<?php
/**
 * MIT licence
 * Version 1.1.0
 * Sjaak Priester, Amsterdam 21-06-2014 ... 02-04-2019.
 *
 * ActiveRecord with spatial attributes in Yii 2.0 framework
 *
 * @link https://github.com/sjaakp/yii2-spatial
 */

namespace sjaakp\spatial;

use geoPHP\Geometry\Geometry;
use Yii;
use yii\db\Expression;
use yii\db\ActiveRecord as YiiActiveRecord;
use yii\base\InvalidCallException;

/**
 * Class ActiveRecord
 * @package sjaakp\spatial
 */
class ActiveRecord extends YiiActiveRecord
{
    /** @var  float - virtual attribute used by ActiveQuery::nearest() */
    public $_d;

    /**
     * @return object|\yii\db\ActiveQuery
     * @throws \yii\base\InvalidConfigException
     */
    #[\Override]
    public static function find()
    {
        return Yii::createObject(ActiveQuery::class, [static::class]);
    }

    public static function isSpatial($column): bool
    {
        $spatialFields = [
            'point',
            'linestring',
            'polygon',
            'multipoint',
            'multilinestring',
            'multipolygon',
            'geometry',
            'geometrycollection'
        ];

        return $column && in_array($column->dbType, $spatialFields);
    }

    protected $_saved = [];

    /**
     * @param bool $insert
     * @return bool
     * @throws \yii\base\InvalidConfigException
     */
    #[\Override]
    public function beforeSave($insert)
    {
        $r = parent::beforeSave($insert);
        if ($r) {
            $scheme = static::getTableSchema();
            foreach ($scheme->columns as $column) {
                if (static::isSpatial($column)) {
                    $field = $column->name;
                    $attr = $this->getAttribute($field);

                    if ($attr) {
                        $this->_saved[$field] = $attr;
                        $wkt = is_a($attr, Geometry::class) ? $attr->out('wkt') : SpatialHelper::geomToWkt($attr);
                        $this->setAttribute($field, new Expression("ST_GeomFromText('$wkt')"));
                    }
                }
            }
        }
        return $r;
    }

    /**
     * @param bool $insert
     * @param array $changedAttributes
     */
    #[\Override]
    public function afterSave($insert, $changedAttributes): void
    {
        foreach ($this->_saved as $field => $attr) {
            $this->setAttribute($field, $attr);
        }
        parent::afterSave($insert, $changedAttributes);
    }

    /**
     * @throws \yii\base\InvalidConfigException
     */
    #[\Override]
    public function afterFind(): void
    {
        parent::afterFind();

        $scheme = static::getTableSchema();
        foreach ($scheme->columns as $column) {
            if (static::isSpatial($column)) {
                $field = $column->name;
                $attr = $this->getAttribute($field);    // get WKT
                if ($attr) {
                    if (YII_DEBUG && preg_match('/[\\x80-\\xff]+/', (string) $attr)) {
                        /* If you get an exception here, it probably means you have overridden find()
                             and did not return sjaakp\spatial\ActiveQuery. */
                        throw new InvalidCallException('Spatial attribute not converted.');
                    }
                    $geom = SpatialHelper::wktToGeom($attr);

                    $this->setAttribute($field, $geom);
                }
            }
        }
    }

    /**
     * Override this function to set more Feature properties
     * @param $field
     * @param $geometry
     */
    public function featureProperties($field, $geometry): array
    {
        return [ 'id' => $this->getPrimaryKey() ];
    }
}
