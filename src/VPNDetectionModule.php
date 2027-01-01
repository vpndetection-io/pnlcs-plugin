<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

use App\Contracts\AddonModuleInterface;
use Illuminate\Http\Request;
use Throwable;

// The panel loads this file by name, then hooks.php while the add-on is on; the add-on's classes and
// its scoped SDK come from its own autoloader.
require_once __DIR__ . '/vendor/autoload.php';

final class VPNDetectionModule implements AddonModuleInterface
{
    public const VERSION = '1.1.14';
    /** The key pnlcs stores the add-on's state and settings under. */
    public const NAME = 'vpndetection';

    public function getName(): string
    {
        return self::NAME;
    }

    public function getDisplayName(): string
    {
        return 'VPNDetection';
    }

    public function getDescription(): string
    {
        return 'Screens each checkout, and flags sign-ups if you ask, by the visitor\'s IP address with VPNDetection.';
    }

    public function getVersion(): string
    {
        return self::VERSION;
    }

    public function getAuthor(): string
    {
        return 'VPNDetection';
    }

    public function activate(): array
    {
        return ['success' => true, 'message' => self::withTable('VPNDetection is on.')];
    }

    public function deactivate(): array
    {
        return ['success' => true, 'message' => 'VPNDetection is off.'];
    }

    public function output(Request $request): string
    {
        try {
            $list = Verdicts::html(Verdicts::recent());
        } catch (Throwable $e) {
            $list = '<p>' . e("The verdicts can't be read: {$e->getMessage()}") . '</p>';
        }
        return '<p>' . e($this->getDescription()) . '</p>' . $list;
    }

    public function sidebar(): array
    {
        return [];
    }

    public function config(): array
    {
        return Settings::fields();
    }

    public function upgrade(string $fromVersion): array
    {
        return ['success' => true, 'message' => self::withTable("VPNDetection upgraded from {$fromVersion}.")];
    }

    /** The verdicts table is made on activation and upgrade; without it the add-on still screens. */
    private static function withTable(string $message): string
    {
        $error = Verdicts::install();
        return $error === null ? $message : "{$message} Its verdicts page has no table: {$error}";
    }
}
