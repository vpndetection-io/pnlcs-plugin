<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

/** The add-on's fields on the panel's Extensions page, and what their stored values mean. */
final class Settings
{
    /** Each signal the add-on acts on, with its default action. */
    public const SIGNALS = [
        'vpn' => Verdict::REFUSE,
        'tor' => Verdict::REFUSE,
        'relay' => Verdict::ALLOW,
        'pubproxy' => Verdict::ALLOW,
        'resproxy' => Verdict::ALLOW,
        'mobproxy' => Verdict::ALLOW,
        'dcproxy' => Verdict::ALLOW,
        'ispproxy' => Verdict::ALLOW,
        'hosting' => Verdict::ALLOW,
    ];
    private const LABELS = [
        'vpn' => 'VPN',
        'tor' => 'Tor',
        'relay' => 'Privacy relay (iCloud Private Relay and the like)',
        'pubproxy' => 'Public proxy (needs a paid plan)',
        'resproxy' => 'Residential proxy (needs a paid plan)',
        'mobproxy' => 'Mobile proxy (needs a paid plan)',
        'dcproxy' => 'Datacenter proxy (needs a paid plan)',
        'ispproxy' => 'ISP proxy (needs a paid plan)',
        'hosting' => 'Hosting or datacenter address (needs a paid plan)',
    ];
    private const MESSAGE = "We can't accept this order from your current connection. "
        . 'Turn off your VPN or proxy and try again, or contact us.';

    /** @return list<array<string, mixed>> */
    public static function fields(): array
    {
        $fields = [[
            'name' => 'api_key',
            'label' => 'VPNDetection API key. Optional: without one, only some lookups carry the VPN signal. '
                . 'Get a free key, with no card, at https://vpndetection.io',
            'type' => 'password',
        ]];
        foreach (self::SIGNALS as $signal => $default) {
            $fields[] = [
                'name' => "action_{$signal}",
                'label' => self::LABELS[$signal],
                'type' => 'select',
                'options' => [Verdict::REFUSE => 'Refuse the checkout', Verdict::ALLOW => 'Allow'],
                'default' => $default,
            ];
        }
        $fields[] = [
            'name' => 'trusted_proxies',
            'label' => 'Trusted proxies: addresses or CIDR ranges whose forwarding headers to believe, one a line',
            'type' => 'textarea',
        ];
        $fields[] = [
            'name' => 'message',
            'label' => 'Message a refused visitor reads',
            'type' => 'text',
            'default' => self::MESSAGE,
        ];
        $fields[] = [
            'name' => 'flag_signups',
            'label' => 'Flag sign-ups: a new account opened from an address these rules refuse gets a sticky '
                . 'staff note. The account is never refused, since it exists before the add-on sees it',
            'type' => 'checkbox',
            'default' => '0',
        ];
        return $fields;
    }

    /** @param array<string, mixed> $settings */
    public static function flagSignups(array $settings): bool
    {
        return (string) ($settings['flag_signups'] ?? '0') === '1';
    }

    /** A signal's name for a staff note: its label without what it needs. */
    public static function name(string $signal): string
    {
        return preg_replace('/ \(.*\)$/', '', self::LABELS[$signal] ?? $signal);
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, string>
     */
    public static function actions(array $settings): array
    {
        $actions = [];
        foreach (self::SIGNALS as $signal => $default) {
            $action = $settings["action_{$signal}"] ?? $default;
            $actions[$signal] = $action === Verdict::REFUSE ? Verdict::REFUSE : Verdict::ALLOW;
        }
        return $actions;
    }

    /** @param array<string, mixed> $settings */
    public static function message(array $settings): string
    {
        $message = trim((string) ($settings['message'] ?? ''));
        return $message !== '' ? $message : self::MESSAGE;
    }
}
