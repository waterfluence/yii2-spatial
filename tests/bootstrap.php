<?php
/**
 * PHPUnit bootstrap for waterfluence/yii2-spatial.
 *
 * Loads the Composer autoloader (provides geoPHP + the sjaakp\spatial classes)
 * and defines the Yii2 debug constants the ActiveRecord code paths read.
 */

declare(strict_types=1);

$autoload = __DIR__ . '/../vendor/autoload.php';
if (! is_file($autoload)) {
    fwrite(STDERR, "Composer autoloader missing. Run: composer install\n");
    exit(1);
}
require $autoload;

// Yii2 normally defines these; the pure-logic unit tests reference YII_DEBUG.
if (! defined('YII_DEBUG')) {
    define('YII_DEBUG', true);
}
if (! defined('YII_ENV')) {
    define('YII_ENV', 'test');
}
