<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection\Tests;

use Modules\Addons\VPNDetection\Verdict;
use Modules\Addons\VPNDetection\Verdicts;
use PHPUnit\Framework\TestCase;

final class VerdictsTest extends TestCase
{
    public function testARefusalIsRefusedAtCheckoutAndFlaggedAtSignUp(): void
    {
        $refused = Verdict::judge(['vpn' => Verdict::REFUSE], ['vpn' => true]);
        self::assertSame(
            ['kind' => 'checkout', 'address' => '45.83.91.1', 'outcome' => 'refused', 'flags' => 'vpn,hosting', 'provider' => 'NordVPN'],
            Verdicts::row('checkout', '45.83.91.1', $refused, ['vpn', 'hosting'], 'NordVPN'),
        );
        self::assertSame('flagged', Verdicts::row('signup', '45.83.91.1', $refused, ['vpn'], null)['outcome']);
    }

    public function testAPassAndAFailedLookupAreToldApart(): void
    {
        $clean = Verdict::judge(['vpn' => Verdict::REFUSE], ['vpn' => false]);
        self::assertSame(
            ['kind' => 'checkout', 'address' => '8.8.8.8', 'outcome' => 'passed', 'flags' => '', 'provider' => null],
            Verdicts::row('checkout', '8.8.8.8', $clean, [], ''),
        );
        self::assertSame('unchecked', Verdicts::row('signup', '8.8.8.8', Verdict::failed('timeout'), [], null)['outcome']);
    }

    public function testThePageNamesEachSignalAndEscapesWhatTheAnswerSaid(): void
    {
        $page = Verdicts::html([[
            'created_at' => '2026-12-17 15:00:00',
            'kind' => 'signup',
            'address' => '45.83.91.1',
            'outcome' => 'flagged',
            'flags' => 'vpn,hosting',
            'provider' => '<b>Nord</b>',
        ]]);
        self::assertStringContainsString('<td>Sign-up</td><td>Flagged</td><td>VPN, Hosting or datacenter address</td>', $page);
        self::assertStringContainsString('<td>&lt;b&gt;Nord&lt;/b&gt;</td>', $page);
        self::assertSame('<p>No checkout or sign-up has been looked up yet.</p>', Verdicts::html([]));
    }
}
