<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection\Tests;

use Modules\Addons\VPNDetection\ClientAddress;
use PHPUnit\Framework\TestCase;

final class ClientAddressTest extends TestCase
{
    public function testAForwardingHeaderFromAnUnlistedPeerIsIgnored(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.7', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1'];
        self::assertSame('203.0.113.7', ClientAddress::from($server, []));
    }

    public function testAListedProxysNearestUnlistedHopIsTheVisitor(): void
    {
        $server = ['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => '198.51.100.1, 192.0.2.9, 10.0.0.5'];
        self::assertSame('192.0.2.9', ClientAddress::from($server, ClientAddress::parse("10.0.0.0/8\n")));
    }

    public function testCloudflaresHeaderWinsFromAListedProxy(): void
    {
        $server = ['REMOTE_ADDR' => '2400:cb00::1', 'HTTP_CF_CONNECTING_IP' => '2001:db8::7'];
        self::assertSame('2001:db8::7', ClientAddress::from($server, ['2400:cb00::/32']));
    }

    public function testCloudflaresHeaderFromAnotherListedProxyIsIgnored(): void
    {
        // nginx's stock proxy_pass appends its peer to X-Forwarded-For and passes CF-Connecting-IP as sent.
        $server = [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '185.220.101.1',
            'HTTP_CF_CONNECTING_IP' => '81.2.69.142',
        ];
        self::assertSame('185.220.101.1', ClientAddress::from($server, ClientAddress::parse('127.0.0.1')));
    }

    public function testAHopWrittenWithItsPortIsReadWithoutIt(): void
    {
        $from = static fn (string $forwarded): ?string => ClientAddress::from(
            ['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => $forwarded],
            ['10.0.0.0/8'],
        );
        self::assertSame('192.0.2.9', $from('198.51.100.1, 192.0.2.9:52110, 10.0.0.5:443'));
        self::assertSame('2001:db8::1', $from('[2001:db8::1]:52110'));
        self::assertSame('2001:db8::1', $from('[2001:db8::1]'));
        self::assertSame('2001:db8::1', $from('2001:db8::1'));
        // An entry with no address never gives way to the one before it, which a visitor can write.
        self::assertSame('10.0.0.2', $from('198.51.100.1, []:0'));
    }

    public function testAnIpv4AddressWrittenAsIpv6IsTheIpv4One(): void
    {
        $server = ['REMOTE_ADDR' => '::ffff:10.0.0.2', 'HTTP_X_FORWARDED_FOR' => '192.0.2.9:52110, [::ffff:10.0.0.5]:443'];
        foreach (['10.0.0.0/8', '::ffff:10.0.0.0/104'] as $proxies) {
            self::assertSame('192.0.2.9', ClientAddress::from($server, [$proxies]), $proxies);
        }
        self::assertSame('192.0.2.9', ClientAddress::from(['REMOTE_ADDR' => '::ffff:192.0.2.9'], []));
        self::assertSame('10.0.0.5', ClientAddress::from($server, ['::ffff:10.0.0.2']));
    }

    public function testAGarbledHopFallsBackToThePeer(): void
    {
        $server = ['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => 'not-an-address'];
        self::assertSame('10.0.0.2', ClientAddress::from($server, ['10.0.0.2']));
    }

    public function testTheSettingDropsWhatIsNoAddressOrRange(): void
    {
        self::assertSame(['10.0.0.0/8', '2001:db8::1'], ClientAddress::parse('10.0.0.0/8, nonsense 10.0.0.0/33 2001:db8::1'));
    }
}
