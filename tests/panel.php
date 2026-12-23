<?php

// What Screen reaches of the panel: its cache and log, here a test's to set and read, and the interface the
// module implements. The verdicts' table is left out, so each one is logged as unrecorded.

declare(strict_types=1);

namespace App\Contracts {
    interface AddonModuleInterface
    {
    }
}

namespace Illuminate\Support\Facades {
    use Closure;
    use Psr\SimpleCache\CacheInterface;

    final class Cache
    {
        /** @var Closure(): CacheInterface */
        public static Closure $open;

        public static function store(): CacheInterface
        {
            return (self::$open)();
        }
    }

    final class Log
    {
        /** @var list<string> */
        public static array $lines = [];

        /** @param array{string} $arguments */
        public static function __callStatic(string $level, array $arguments): void
        {
            self::$lines[] = "{$level}: {$arguments[0]}";
        }
    }
}
