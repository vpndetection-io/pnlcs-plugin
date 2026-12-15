<?php

declare(strict_types=1);

use Isolated\Symfony\Component\Finder\Finder;

/*
 * Only the SDK moves under the add-on's own namespace, so a panel that someday installs the SDK
 * itself never loads ours in its place. Guzzle, PSR and Composer stay global: the add-on runs on the
 * panel's own copies, which pnlcs's lock pins, since an add-on can't add a package to it.
 */
return [
    'prefix' => 'VPNDetection\\Pnlcs\\Vendor',
    'finders' => [
        Finder::create()->files()->in('vendor/vpndetection/vpndetection')->name(['*.php', 'composer.json', 'LICENSE']),
    ],
    'exclude-namespaces' => ['GuzzleHttp', 'Psr', 'Composer'],
];
