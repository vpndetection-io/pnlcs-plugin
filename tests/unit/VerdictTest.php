<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection\Tests;

use Modules\Addons\VPNDetection\Settings;
use Modules\Addons\VPNDetection\Verdict;
use PHPUnit\Framework\TestCase;

final class VerdictTest extends TestCase
{
    private const ACTIONS = ['vpn' => Verdict::REFUSE, 'tor' => Verdict::REFUSE, 'hosting' => Verdict::ALLOW];

    public function testRefusesOnEachRefusedSignalTheAnswerRaises(): void
    {
        $verdict = Verdict::judge(self::ACTIONS, ['vpn' => true, 'tor' => true, 'hosting' => true]);
        self::assertTrue($verdict->refused);
        self::assertSame(['vpn', 'tor'], $verdict->refusedFor);
    }

    public function testAnAllowedSignalNeverRefuses(): void
    {
        $verdict = Verdict::judge(self::ACTIONS, ['vpn' => false, 'tor' => false, 'hosting' => true]);
        self::assertFalse($verdict->refused);
        self::assertTrue($verdict->clean());
    }

    public function testAMissingFlagIsUncheckedNeverClean(): void
    {
        $verdict = Verdict::judge(self::ACTIONS, ['vpn' => null, 'tor' => false]);
        self::assertFalse($verdict->refused);
        self::assertSame(['vpn'], $verdict->unchecked);
        self::assertFalse($verdict->clean());
    }

    public function testAnAllowedRelayIsNotJudgedOnItsHostingNetwork(): void
    {
        $actions = ['relay' => Verdict::ALLOW, 'hosting' => Verdict::REFUSE, 'dcproxy' => Verdict::REFUSE];
        $verdict = Verdict::judge($actions, ['relay' => true, 'hosting' => true, 'dcproxy' => true]);
        self::assertFalse($verdict->refused);
        self::assertTrue($verdict->clean());
    }

    public function testHostingStillRefusesAnAddressThatIsNoRelay(): void
    {
        $actions = ['relay' => Verdict::ALLOW, 'hosting' => Verdict::REFUSE];
        $verdict = Verdict::judge($actions, ['relay' => false, 'hosting' => true]);
        self::assertSame(['hosting'], $verdict->refusedFor);
    }

    public function testAFailedLookupLetsTheVisitorThrough(): void
    {
        $verdict = Verdict::failed('timed out');
        self::assertFalse($verdict->refused);
        self::assertFalse($verdict->clean());
        self::assertSame('timed out', $verdict->error);
    }

    public function testStoredSettingsFallBackToEachSignalsDefault(): void
    {
        $actions = Settings::actions(['action_relay' => Verdict::REFUSE, 'action_vpn' => 'something else']);
        self::assertSame(Verdict::REFUSE, $actions['relay']);
        self::assertSame(Verdict::ALLOW, $actions['vpn']);
        self::assertSame(Verdict::REFUSE, $actions['tor']);
    }
}
