<?php
/**
 * Zavaděč unit testů: testy běží bez WordPressu, jen s autoloaderem.
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/vendor/autoload.php';
