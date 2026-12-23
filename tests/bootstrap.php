<?php

// The unit suite runs the add-on's own classes without the panel: composer's dev autoloader gives
// them PHPUnit and Guzzle, and the built add-on's autoloader the scoped SDK.

declare(strict_types=1);

// The dev install holds the SDK under its own namespace too, as no panel does: a name the build failed to move
// would find its class there, and pass here what fails a lookup in the panel.
(require dirname(__DIR__) . '/vendor/autoload.php')->setPsr4('VPNDetection\\', []);
require glob(dirname(__DIR__) . '/dist/*/vendor/autoload.php')[0];
require __DIR__ . '/panel.php';
