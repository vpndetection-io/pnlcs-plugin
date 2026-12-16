#!/bin/bash

# Rewrites src/Ranges.php from cloudflare.com/ips: Cloudflare's edge addresses, the only peers the
# add-on believes to name the visitor in CF-Connecting-IP. Run before a release; a diff is a change to
# ship.
#
#   ./scripts/update-ranges.sh

set -euo pipefail

cd "$(dirname "$0")/.."

command -v curl > /dev/null || { echo "update-ranges.sh needs curl" >&2; exit 1; }

scratch="$(mktemp -d)"
trap 'rm -rf "$scratch"' EXIT

for family in v4 v6 ; do
    curl -fsSL --max-time 30 -A "Mozilla/5.0 (compatible; vpndetection-pnlcs ranges)" \
        -o "${scratch}/${family}.txt" "https://www.cloudflare.com/ips-${family}"
done

# One PHP string literal a line, eight spaces in. Cloudflare ends each file without a newline.
cloudflare="$({ cat "${scratch}/v4.txt"; echo; cat "${scratch}/v6.txt"; echo; } |
    grep -vE '^\s*$' | sed -E "s/^\s*(.*)\s*$/        '\1',/")"
[ "$(grep -c "'" <<< "$cloudflare")" -gt 0 ] || { echo "no Cloudflare ranges came back" >&2; exit 1; }

cat > src/Ranges.php <<EOF
<?php

declare(strict_types=1);

namespace Modules\\Addons\\VPNDetection;

/**
 * Address blocks their operators publish. Written by scripts/update-ranges.sh on $(date -u +%Y-%m-%d); edit that,
 * never this.
 */
final class Ranges
{
    /** Cloudflare's edge, from cloudflare.com/ips. */
    public const CLOUDFLARE = [
${cloudflare}
    ];
}
EOF
echo "src/Ranges.php: $(grep -c "^        '" src/Ranges.php) blocks"
