<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

use VPNDetection\Pnlcs\Vendor\VPNDetection\Client;
use VPNDetection\Pnlcs\Vendor\VPNDetection\Options;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\RequestInterface;
use Throwable;

/** Looks a checkout's visitor up and judges the answer by the operator's settings. */
final class Screen
{
    /** Seconds a lookup may take before the order goes through unchecked. */
    private const TIMEOUT = 3.0;
    /** Seconds an answer is kept, per address. */
    private const CACHE_TTL = 6 * 3600;

    /**
     * The message refusing the checkout, or null to let it through.
     *
     * @param array<string, mixed> $settings the add-on's stored settings
     * @param array<string, mixed> $server the request's `$_SERVER`
     */
    public static function checkout(array $settings, array $server): ?string
    {
        $address = ClientAddress::from($server, ClientAddress::parse((string) ($settings['trusted_proxies'] ?? '')));
        if ($address === null) {
            return null;
        }
        $verdict = self::judge($settings, $address, 'checkout');
        $tag = "VPNDetection: {$address}";
        if ($verdict->error !== null) {
            Log::error("{$tag} went through unchecked: {$verdict->error}");
        } elseif ($verdict->refused) {
            Log::warning("{$tag}'s checkout refused: " . implode(', ', $verdict->refusedFor));
        } elseif ($verdict->unchecked !== []) {
            Log::info("{$tag} went through, the answer lacking " . implode(', ', $verdict->unchecked));
        }
        return $verdict->refused ? Settings::message($settings) : null;
    }

    /**
     * The staff note flagging a new account, or null to leave it as it is.
     *
     * @param array<string, mixed> $settings the add-on's stored settings
     * @param array<string, mixed> $server the request's `$_SERVER`
     */
    public static function signup(array $settings, array $server): ?string
    {
        $address = ClientAddress::from($server, ClientAddress::parse((string) ($settings['trusted_proxies'] ?? '')));
        if ($address === null) {
            return null;
        }
        $verdict = self::judge($settings, $address, 'signup');
        $tag = "VPNDetection: {$address}";
        if ($verdict->error !== null) {
            Log::error("{$tag}'s sign-up went unchecked: {$verdict->error}");
            return null;
        }
        if (!$verdict->refused) {
            return null;
        }
        Log::warning("{$tag}'s sign-up flagged: " . implode(', ', $verdict->refusedFor));
        return self::note($address, $verdict->refusedFor);
    }

    /** @param list<string> $signals the signals that flagged the sign-up */
    public static function note(string $address, array $signals): string
    {
        $names = implode(', ', array_map(Settings::name(...), $signals));
        return "VPNDetection: this account was opened from {$address}, flagged as {$names}.";
    }

    /**
     * Looks the address up, judges the answer and records the verdict for the admin page.
     *
     * @param array<string, mixed> $settings
     * @param string $kind `checkout` or `signup`
     */
    private static function judge(array $settings, string $address, string $kind): Verdict
    {
        $actions = Settings::actions($settings);
        try {
            $result = self::client($settings)->lookup($address);
        } catch (Throwable $e) {
            $verdict = Verdict::failed($e->getMessage());
            Verdicts::record($kind, $address, $verdict, [], null);
            return $verdict;
        }
        $flags = [];
        foreach (array_keys($actions) as $signal) {
            $flags[$signal] = $result->{'is' . ucfirst($signal)} ?? null;
        }
        $verdict = Verdict::judge($actions, $flags);
        $flagged = array_keys(array_filter($flags, static fn (?bool $flag): bool => $flag === true));
        Verdicts::record($kind, $address, $verdict, $flagged, self::provider($result, $flagged));
        return $verdict;
    }

    /**
     * The provider the first flagged signal names, by its catalog name where it has one.
     *
     * @param list<string> $flagged
     */
    private static function provider(object $result, array $flagged): ?string
    {
        foreach ($flagged as $signal) {
            $detail = $result->{$signal} ?? null;
            $name = ($detail->providerName ?? '') ?: ($detail->provider ?? '');
            if (is_string($name) && $name !== '') {
                return $name;
            }
        }
        return null;
    }

    /** @param array<string, mixed> $settings */
    private static function client(array $settings): Client
    {
        $stack = HandlerStack::create();
        $product = 'vpndetection-pnlcs/' . VPNDetectionModule::VERSION;
        $stack->push(Middleware::mapRequest(static fn (RequestInterface $request): RequestInterface => $request->withHeader(
            'User-Agent',
            trim($product . ' ' . $request->getHeaderLine('User-Agent')),
        )));
        $baseUrl = getenv(strtoupper('vpndetection') . '_BASE_URL');
        return new Client(new Options(
            apiKey: trim((string) ($settings['api_key'] ?? '')) ?: null,
            baseUrl: is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : Client::DEFAULT_BASE_URL,
            retries: 0,
            timeout: self::TIMEOUT,
            httpClient: new GuzzleClient(['handler' => $stack]),
            cacheStore: Cache::store(),
            cacheTtlSeconds: (float) self::CACHE_TTL,
        ));
    }
}
