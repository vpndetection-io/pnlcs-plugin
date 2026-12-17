<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/** What pnlcs boots beside hooks.php while the add-on is on: the verdicts table's migration and its daily prune. */
final class VPNDetectionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->call(static fn () => Verdicts::prune())->daily()->name('vpndetection:prune-verdicts');
        });
    }
}
