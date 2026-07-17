Yii2-spatial
============

ActiveRecord with spatial attributes. Those attributes are transformed from the internal [MySQL format](https://dev.mysql.com/doc/refman/5.5/en/spatial-datatypes.html) to [GeoJSON format](http://geojson.org/geojson-spec.html) after finding, and vice versa before storing.

**Yii-spatial** can also be used to find the model or models which are nearest to a given location.

**Notice that this extension is intended to be used with a MySQL database exclusively.**

Compatible with MySQL 8.x.

## Requirements ##

- PHP `>= 8.2` (tested on 8.2, 8.3 and 8.4)
- [`yiisoft/yii2`](https://www.yiiframework.com/)
- [`funiq/geophp`](https://github.com/funiq/geoPHP) `^2.1.0` (this fork tracks
  `waterfluence/geoPHP`, which ships the PHP-8.3-capable `v2.1.0` tag)

> This is the `waterfluence` fork of [`sjaakp/yii2-spatial`](https://github.com/sjaakp/yii2-spatial),
> modernized for PHP 8.3. `funiq/geophp` is resolved through the VCS repository
> declared in `composer.json`; keep that `repositories` entry in the consuming
> app's `composer.json`.

## Installation ##

Install **Yii2-spatial** with [Composer](https://getcomposer.org/). Either add the following to the require section of your `composer.json` file:

`"sjaakp/yii2-spatial": "*"` 

Or run:

`composer require sjaakp/yii2-spatial "*"`

You can manually install **Yii2-spatial** by [downloading the source in ZIP-format](https://github.com/sjaakp/yii2-spatial/archive/master.zip).

## Usage ##

Simply use a `sjaakp\spatial\ActiveRecord` as base class for your models, like so:

	<?php

	use sjaakp\spatial\ActiveRecord;

	class MySpatialModel extends ActiveRecord
	{
	    // ...
	}


**Notice:** if you override `find()` in a `sjaakp\spatial\ActiveRecord`-derived class, be sure to return a `sjaakp\spatial\ActiveQuery` and not an 'ordinary' `yii\db\ActiveQuery`.

## ActiveRecord method ##

#### featureProperties() ####


    public function featureProperties($field, $geometry)

Override this function to add properties to the GeoJSON encoded attribute.

- `$field` is the attribute name.
- `$geometry` is an array with the GeoJSON-information, like decoded JSON.

The default implementation adds the ActiveRecord's primary key as the property `'id'`.

## ActiveQuery method ##

#### nearest() ####

    public function nearest($from, $attribute, $radius)

Change the query so that it finds the model(s) nearest to the point given by `$from`.

- `$from` - `string|array`
     - `string`: GeoJSON representation of search `Point` or `Feature`.
     - `array`:  location in the form `[<lng>, <lat>]` (two `floats`).
- `$attribute` - `string` attribute name of `Point` in the model.
- `$radius` - `number` search radius in kilometers. Default `100`.

> **Known limitation:** the `string` (GeoJSON) form of `$from` is currently
> broken — `nearest()` calls `SpatialHelper::jsonToGeom()`, which does not exist,
> and fatals. Use the `array` form `[<lng>, <lat>]` until this is fixed.

Example usages:

    $here = [4.9, 52.3];     // longitude and latitude of my place

	$here2 = '{"type":"Point","coordinates":[4.9,52.3]}';	// another representation (see limitation above)
     

	$nearestModel = <model>::find()->nearest($here, <attributeName>, 200)->one();    // search radius is 200 km
    
	$fiveNearestModels =  <model>::find()->nearest($here, <attributeName>)->limit(5)->all();	// search radius is 100 km (default)
    
	$dataProvider = new ActiveDataProvider([ 'query' => <model>::find()->nearest($here, <attributeName>) ]);

## Development ##

A two-version PHP-CLI Docker environment is included so the extension can be
exercised on both the minimum supported version (8.2) and the target (8.3). It
is CLI + Composer only — the spatial database tests run against MySQL (see
[Testing](#testing-)).

Build the images:

    docker compose build

Install dependencies (the `funiq/geophp` VCS repo is fetched over `git://`;
inside the container this resolves anonymously):

    docker compose run --rm php83 composer install

Common tasks:

    docker compose run --rm php83 composer update                     # refresh the lock
    docker compose run --rm php83 vendor/bin/rector process --dry-run  # modernization check
    docker compose run --rm php83 php -l SpatialHelper.php             # lint a source file
    docker compose run --rm php82 composer install                    # lower-bound (PHP 8.2) check

> `vendor/` is shared through the bind mount, so re-run `composer install` in the
> target container when switching PHP versions (or pass `--ignore-platform-reqs`).

## Testing ##

Tests use PHPUnit. There are two suites:

- **`unit`** — pure-logic tests (no database). Covers the `SpatialHelper`
  GeoJSON/WKT/KML/GPX/GeoRSS converters and `ActiveRecord::isSpatial()`.
- **`db`** — integration tests for the save/find round trip and `nearest()`.
  They require a live MySQL and **self-skip** unless `SPATIAL_TEST_DSN` is set.

Run the unit suite in Docker:

    docker compose run --rm php83 vendor/bin/phpunit --testsuite unit
    docker compose run --rm php82 vendor/bin/phpunit --testsuite unit   # PHP 8.2

Run the database suite against your own MySQL:

    SPATIAL_TEST_DSN="mysql:host=127.0.0.1;dbname=spatial_test" \
    SPATIAL_TEST_USER=root SPATIAL_TEST_PASS=secret \
    vendor/bin/phpunit --testsuite db

CI (`.github/workflows/php.yml`) runs `composer validate`, a `php -l` lint, and
the unit suite across PHP 8.2 / 8.3 / 8.4.

## Thanks
 - **fpolito** for finding a very subtle bug.
