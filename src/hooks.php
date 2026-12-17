<?php

declare(strict_types=1);

use App\Models\ClientNote;
use App\Services\AddonManager;
use Modules\Addons\VPNDetection\VPNDetectionModule;
use Modules\Addons\VPNDetection\Screen;
use Modules\Addons\VPNDetection\Settings;

// A string refuses the checkout, and the panel shows it on the page; null lets it through.
add_hook('ShoppingCartValidateCheckout', 1, static fn (array $vars): ?string => Screen::checkout(
    app(AddonManager::class)->settings(VPNDetectionModule::NAME),
    $_SERVER,
));

// A new account is flagged, never refused: it exists before this runs. Only ClientCreated, since the
// panel fires ClientAdd beside it. An account opened through the API is the caller's doing, so the
// request's address says nothing of the customer.
add_hook('ClientCreated', 1, static function (array $vars): void {
    $settings = app(AddonManager::class)->settings(VPNDetectionModule::NAME);
    if (!Settings::flagSignups($settings) || request()->is('api/*')) {
        return;
    }
    $note = Screen::signup($settings, $_SERVER);
    if ($note !== null) {
        ClientNote::create([
            'client_id' => $vars['client']->id,
            'admin' => 'VPNDetection',
            'note' => $note,
            'sticky' => true,
        ]);
    }
});
