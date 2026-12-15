<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

use App\Contracts\AddonModuleInterface;
use Illuminate\Http\Request;

// The panel loads this file by name, then hooks.php while the add-on is on; the add-on's classes and
// its scoped SDK come from its own autoloader.
require_once __DIR__ . '/vendor/autoload.php';

final class VPNDetectionModule implements AddonModuleInterface
{
    public const VERSION = '1.0.0';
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
        return 'Screens each checkout by the visitor\'s IP address with VPNDetection.';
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
        return ['success' => true, 'message' => 'VPNDetection is on.'];
    }

    public function deactivate(): array
    {
        return ['success' => true, 'message' => 'VPNDetection is off.'];
    }

    public function output(Request $request): string
    {
        return '<p>' . e($this->getDescription()) . '</p>';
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
        return ['success' => true, 'message' => "VPNDetection upgraded from {$fromVersion}."];
    }
}
