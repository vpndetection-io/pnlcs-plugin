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
    // PHP-Scoper prefixes a class named in a string only where the name is all the string holds. The SDK reads
    // an answer by types such as '\VPNDetection\Internal\Model\WebDetail[]' and 'array<string,...>', which it
    // leaves naming classes that aren't there. So any name still without the prefix gets it here, in a comment
    // too, and build.sh refuses a build that holds one.
    'patchers' => [
        static function (string $path, string $prefix, string $code): string {
            if (!str_ends_with($path, '.php')) {
                return $code;
            }
            $unprefixed = '/(?<![\w\\\\])\\\\*\K(?!VPNDetection\\\\+Pnlcs\\\\)(?=VPNDetection\\\\[A-Z\\\\])/';
            return preg_replace($unprefixed, $prefix . '\\', $code);
        },
    ],
];
