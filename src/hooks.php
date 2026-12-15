<?php

declare(strict_types=1);

use App\Services\AddonManager;
use Modules\Addons\VPNDetection\VPNDetectionModule;
use Modules\Addons\VPNDetection\Screen;

// A string refuses the checkout, and the panel shows it on the page; null lets it through.
add_hook('ShoppingCartValidateCheckout', 1, static fn (array $vars): ?string => Screen::checkout(
    app(AddonManager::class)->settings(VPNDetectionModule::NAME),
    $_SERVER,
));
