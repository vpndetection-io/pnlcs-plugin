<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** The add-on's record of each checkout and sign-up it looked up, listed on its admin page. */
final class Verdicts
{
    public const TABLE = 'vpndetection_verdicts';
    /** Days a verdict is kept before the daily prune drops it. */
    public const KEEP_DAYS = 90;
    /** Verdicts the admin page lists, newest first. */
    public const SHOWN = 100;
    private const OUTCOMES = [
        'refused' => 'Refused',
        'flagged' => 'Flagged',
        'passed' => 'Passed',
        'unchecked' => 'Not checked',
    ];
    private const KINDS = ['checkout' => 'Checkout', 'signup' => 'Sign-up'];

    /**
     * Makes the table if it is missing, since the panel's own `migrate` sees the add-on's migrations only
     * while it is on. The error, or null once the table exists.
     */
    public static function install(): ?string
    {
        try {
            if (!Schema::hasTable(self::TABLE)) {
                Artisan::call('migrate', [
                    '--path' => __DIR__ . '/Database/Migrations',
                    '--realpath' => true,
                    '--force' => true,
                ]);
            }
            return Schema::hasTable(self::TABLE) ? null : 'the migration made no table';
        } catch (Throwable $e) {
            return $e->getMessage();
        }
    }

    /**
     * Records one verdict. A failure is logged and never stops the checkout or sign-up it judged.
     *
     * @param list<string> $flagged the signals the answer was true for
     */
    public static function record(string $kind, string $address, Verdict $verdict, array $flagged, ?string $provider): void
    {
        try {
            DB::table(self::TABLE)->insert(self::row($kind, $address, $verdict, $flagged, $provider));
        } catch (Throwable $e) {
            Log::error("VPNDetection: the verdict on {$address} went unrecorded: {$e->getMessage()}");
        }
    }

    /**
     * @param list<string> $flagged
     * @return array{kind: string, address: string, outcome: string, flags: string, provider: ?string}
     */
    public static function row(string $kind, string $address, Verdict $verdict, array $flagged, ?string $provider): array
    {
        $outcome = match (true) {
            $verdict->error !== null => 'unchecked',
            $verdict->refused => $kind === 'signup' ? 'flagged' : 'refused',
            default => 'passed',
        };
        return [
            'kind' => $kind,
            'address' => $address,
            'outcome' => $outcome,
            'flags' => implode(',', $flagged),
            'provider' => $provider === null || $provider === '' ? null : mb_substr($provider, 0, 255),
        ];
    }

    /** @return list<array<string, mixed>> the newest verdicts */
    public static function recent(): array
    {
        return DB::table(self::TABLE)->orderByDesc('id')->limit(self::SHOWN)->get()
            ->map(static fn (object $row): array => (array) $row)->all();
    }

    public static function prune(): void
    {
        DB::table(self::TABLE)->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }

    /**
     * The admin page's list, in the panel's own table style. Pure, so the unit suite renders it.
     *
     * @param list<array<string, mixed>> $rows
     */
    public static function html(array $rows): string
    {
        if ($rows === []) {
            return '<p>No checkout or sign-up has been looked up yet.</p>';
        }
        $h = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $out = '<p>The last ' . self::SHOWN . ' checkouts and sign-ups looked up, newest first. Each is kept '
            . self::KEEP_DAYS . ' days.</p><div class="card"><table class="data-table"><thead><tr>'
            . '<th>When</th><th>Address</th><th>For</th><th>Outcome</th><th>Flagged as</th><th>Provider</th>'
            . '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $flags = array_filter(explode(',', (string) ($row['flags'] ?? '')));
            $outcome = (string) ($row['outcome'] ?? '');
            $kind = (string) ($row['kind'] ?? '');
            $out .= '<tr><td>' . $h((string) ($row['created_at'] ?? '')) . '</td>'
                . '<td>' . $h((string) ($row['address'] ?? '')) . '</td>'
                . '<td>' . $h(self::KINDS[$kind] ?? $kind) . '</td>'
                . '<td>' . $h(self::OUTCOMES[$outcome] ?? $outcome) . '</td>'
                . '<td>' . $h(implode(', ', array_map(Settings::name(...), $flags))) . '</td>'
                . '<td>' . $h((string) ($row['provider'] ?? '')) . '</td></tr>';
        }
        return $out . '</tbody></table></div>';
    }
}
