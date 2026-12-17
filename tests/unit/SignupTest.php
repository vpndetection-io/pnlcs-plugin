<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection\Tests;

use Modules\Addons\VPNDetection\Screen;
use Modules\Addons\VPNDetection\Settings;
use PHPUnit\Framework\TestCase;

final class SignupTest extends TestCase
{
    public function testSignUpsGoUnflaggedUntilTheOperatorTicksTheBox(): void
    {
        self::assertFalse(Settings::flagSignups([]));
        self::assertFalse(Settings::flagSignups(['flag_signups' => '0']));
        self::assertTrue(Settings::flagSignups(['flag_signups' => '1']));
        $fields = array_column(Settings::fields(), null, 'name');
        self::assertSame(['checkbox', '0'], [$fields['flag_signups']['type'], $fields['flag_signups']['default']]);
    }

    public function testTheNoteNamesEachSignalWithoutWhatItNeeds(): void
    {
        self::assertSame(
            'VPNDetection: this account was opened from 45.83.91.1, flagged as VPN, Hosting or datacenter address.',
            Screen::note('45.83.91.1', ['vpn', 'hosting']),
        );
    }
}
