<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

/**
 * What one answer means for one checkout or sign-up, free of the panel's and the SDK's types.
 *
 * A signal the operator refuses on and the answer leaves out is unchecked, never clean: keyless,
 * `is_vpn` comes on only some lookups. Everything but a refusal lets the visitor through, an error
 * included, so a slow or spent API never stops an order.
 */
final class Verdict
{
    public const REFUSE = 'refuse';
    public const ALLOW = 'allow';
    /** What a relay's answer isn't judged on: its shared exits sit on hosting networks. */
    private const NOT_FOR_RELAYS = ['hosting', 'pubproxy', 'resproxy', 'mobproxy', 'dcproxy', 'ispproxy'];

    /**
     * @param list<string> $refusedFor the signals that refused, in the order the operator listed them
     * @param list<string> $unchecked the refused-on signals the answer left out
     */
    private function __construct(
        public readonly bool $refused,
        public readonly array $refusedFor,
        public readonly array $unchecked,
        public readonly ?string $error,
    ) {
    }

    /**
     * @param array<string, string> $actions each signal's action, REFUSE or ALLOW
     * @param array<string, bool|null> $flags the answer's flags by signal, null where it left one out
     */
    public static function judge(array $actions, array $flags): self
    {
        $refusedFor = [];
        $unchecked = [];
        $spared = ($flags['relay'] ?? false) === true && ($actions['relay'] ?? self::ALLOW) !== self::REFUSE;
        foreach ($actions as $signal => $action) {
            if ($action !== self::REFUSE || ($spared && in_array($signal, self::NOT_FOR_RELAYS, true))) {
                continue;
            }
            $flag = $flags[$signal] ?? null;
            if ($flag === null) {
                $unchecked[] = $signal;
            } elseif ($flag) {
                $refusedFor[] = $signal;
            }
        }
        return new self($refusedFor !== [], $refusedFor, $unchecked, null);
    }

    /** The lookup failed: a timeout, a refused key or a spent quota. The visitor goes through. */
    public static function failed(string $error): self
    {
        return new self(false, [], [], $error);
    }

    /** Whether the answer said nothing the operator refuses on, every such signal present. */
    public function clean(): bool
    {
        return !$this->refused && $this->unchecked === [] && $this->error === null;
    }
}
