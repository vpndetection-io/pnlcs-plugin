# Changelog

What each release changed for you, newest first. Each line is a commit's summary, linked to its full description and diff.

## 1.0.1 - 2026-12-16

### Fixes

- Believe `CF-Connecting-IP` only from Cloudflare's own addresses, and read `X-Forwarded-For` from every other listed proxy ([`d952f22`](https://github.com/vpndetection-io/pnlcs-plugin/commit/d952f226209e11582e4fc9838f00b640ad994ddd))

## 1.0.0 - 2026-12-15

### Features

- Check the visitor's address at checkout and refuse orders from a VPN or Tor, with no key or with an API key, believing a forwarding header only from proxies the operator lists ([`fd76fef`](https://github.com/vpndetection-io/pnlcs-plugin/commit/fd76fef7aac1ad41eb9f3d6e3176e8132847cf2f))
- Screen on the five proxy signals and hosting too, each allowed by default, and spare an allowed relay its hosting network ([`4ab47b2`](https://github.com/vpndetection-io/pnlcs-plugin/commit/4ab47b27b499053d9ef87f76b66726b6313d49c4))
