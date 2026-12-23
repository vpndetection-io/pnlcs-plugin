<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection\Tests;

use Error;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Addons\VPNDetection\Screen;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

final class ScreenTest extends TestCase
{
    private const BUYER = ['REMOTE_ADDR' => '45.83.91.1'];

    protected function setUp(): void
    {
        // Whatever the cache doesn't answer reaches no API.
        putenv('VPNDETECTION_BASE_URL=http://127.0.0.1:9');
        Log::$lines = [];
    }

    /** A paid answer lists each web server on the address, and the scoped SDK has to find that list's class. */
    public function testAVpnOrderIsRefusedThoughTheAddressRunsAWebServer(): void
    {
        Cache::$open = fn (): CacheInterface => $this->cached(self::paidAnswer());
        self::assertNotNull(Screen::checkout(['api_key' => 'test-key'], self::BUYER));
        self::assertContains("warning: VPNDetection: 45.83.91.1's checkout refused: vpn", Log::$lines);
    }

    /** Any fault in a lookup is a failed one, a broken class included: the order goes through and the log says so. */
    public function testWhateverALookupThrowsTheOrderGoesThroughAndIsLogged(): void
    {
        Cache::$open = static fn (): CacheInterface => throw new Error('broken on purpose');
        self::assertNull(Screen::checkout(['api_key' => 'test-key'], self::BUYER));
        self::assertContains('error: VPNDetection: 45.83.91.1 went through unchecked: broken on purpose', Log::$lines);
    }

    /** @param array<string, mixed> $answer */
    private function cached(array $answer): CacheInterface
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('getMultiple')->willReturnCallback(static fn (iterable $keys): array => array_fill_keys([...$keys], $answer));
        return $cache;
    }

    /** @return array<string, mixed> */
    private static function paidAnswer(): array
    {
        return [
            'ip' => '45.83.91.1',
            'is_bogon' => false,
            'is_vpn' => true,
            'is_tor' => false,
            'is_relay' => false,
            'is_anycast' => false,
            'is_web' => true,
            'web' => [[
                'port' => 443, 'tls_ok' => true, 'session_ok' => true, 'status_code' => 200, 'server' => 'nginx',
                'location' => '', 'title' => '', 'cert_subject_cn' => '', 'cert_subject_o' => '', 'cert_issuer_dn' => '',
                'cert_browser_trusted' => false, 'tls_version' => 'TLSv1.3', 'first_seen' => '2026-10-23', 'last_seen' => '2026-11-20',
            ]],
            'tor' => [],
            'relay' => [],
            'hostname' => '',
            'location' => [
                'continent' => 'EU', 'continent_name' => 'Europe', 'country' => 'SE', 'country_name' => 'Sweden',
                'timezone' => 'Europe/Stockholm', 'currency_code' => 'SEK', 'currency_name' => 'Swedish Krona',
                'currency_symbol' => 'kr', 'flag_emoji' => '', 'flag_unicode' => '',
            ],
            'asn' => [
                'asn' => 9009, 'name' => 'M247 Europe SRL', 'domain' => 'm247global.com', 'prefix' => '45.83.91.0/24',
                'country' => 'RO', 'rpki_status' => 'valid',
            ],
        ];
    }
}
