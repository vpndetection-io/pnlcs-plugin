# Changelog

What each release changed for you, newest first. Each line is a commit's summary, linked to its full description and diff.

## 1.1.14 - 2027-01-01

### Fixes

- Bundle vpndetection 5.6.0, the current release of our PHP library. The add-on decides as before and runs on the same panels ([`d2c76e8`](https://github.com/vpndetection-io/pnlcs-plugin/commit/d2c76e8427aede78c0f676abb45a75b7489cfe52))

## 1.1.13 - 2026-12-31

### Fixes

- Bundle vpndetection 5.5.2, which refuses an API address whose backslash or tab would send your key to another host ([`363d7af`](https://github.com/vpndetection-io/pnlcs-plugin/commit/363d7af6b221f831c6cc96ddd0f925c35c2f9b4a))

## 1.1.12 - 2026-12-29

### Fixes

- Bundle vpndetection 5.5.1, whose options written as JSON show neither your API key nor a login in the API address ([`a6b10ce`](https://github.com/vpndetection-io/pnlcs-plugin/commit/a6b10cec6ab7007747a9e8a1d8f54d8a364c7c41))

## 1.1.11 - 2026-12-28

### Fixes

- Bundle vpndetection 5.5.0, which refuses an API address that no request could be sent to ([`e0880d9`](https://github.com/vpndetection-io/pnlcs-plugin/commit/e0880d913e648275c3b87fb3e928623923c30ad3))

## 1.1.10 - 2026-12-28

### Fixes

- Check visitors behind a proxy that writes their address with its port, such as Azure's Application Gateway: the add-on checked the proxy instead, and let everybody through ([`2b05657`](https://github.com/vpndetection-io/pnlcs-plugin/commit/2b056575cf93ba6d2812625c391252d0ace29e50))
- Recognize a trusted proxy on a server that writes IPv4 addresses as IPv6, such as `::ffff:10.0.0.2`: the add-on checked the proxy there too ([`d138caf`](https://github.com/vpndetection-io/pnlcs-plugin/commit/d138cafae7aecad2608ecc72302d8b17a9addef8))

## 1.1.9 - 2026-12-27

### Fixes

- Bundle vpndetection 5.4.3, which keeps your API key out of error dumps ([`074babc`](https://github.com/vpndetection-io/pnlcs-plugin/commit/074babc57162382144ea307e289b1a65e72ea6f7))

## 1.1.8 - 2026-12-26

### Fixes

- Bundle vpndetection 5.4.1 ([`71939a4`](https://github.com/vpndetection-io/pnlcs-plugin/commit/71939a44a3aed81cc0ca5e036f434c2adfef7b30))

## 1.1.7 - 2026-12-25

### Fixes

- Bundle vpndetection 5.4.0 ([`9eef103`](https://github.com/vpndetection-io/pnlcs-plugin/commit/9eef10366b81d661c3b252bb64d5d082c0d6ebbf))

## 1.1.6 - 2026-12-24

### Fixes

- Bundle vpndetection 5.3.0 ([`8cdba2c`](https://github.com/vpndetection-io/pnlcs-plugin/commit/8cdba2cb17d69f48addf312676ca09649889287c))

## 1.1.5 - 2026-12-23

### Fixes

- Screen addresses that run a web server, on a paid plan that answers which do: a VPN or Tor order from one went through as Not checked, and a sign-up went unflagged ([`2f4b6d5`](https://github.com/vpndetection-io/pnlcs-plugin/commit/2f4b6d58a66d2d07e8e197fc1a928b72d43030f2))

## 1.1.4 - 2026-12-23

### Fixes

- Bundle vpndetection 5.2.7 ([`e3aa207`](https://github.com/vpndetection-io/pnlcs-plugin/commit/e3aa207cd3c8ac3326f92284a5bec282369d9b16))

## 1.1.3 - 2026-12-22

### Fixes

- Bundle vpndetection 5.2.6 ([`f656290`](https://github.com/vpndetection-io/pnlcs-plugin/commit/f6562904ce84e4ffffac563dd3b224cdccf51298))

## 1.1.2 - 2026-12-21

### Fixes

- Bundle vpndetection 5.2.5 ([`8047118`](https://github.com/vpndetection-io/pnlcs-plugin/commit/804711811c077a4b5cc7bc38fc19f81396c11cb1))

## 1.1.1 - 2026-12-19

### Fixes

- Bundle vpndetection 5.2.4 ([`12df09e`](https://github.com/vpndetection-io/pnlcs-plugin/commit/12df09e7f6536562e04db3b2676a483db9539abb))

## 1.1.0 - 2026-12-17

### Features

- Flag sign-ups from a refused address with a staff note ([`4a905c3`](https://github.com/vpndetection-io/pnlcs-plugin/commit/4a905c3cc45533c48d53d898dfd955dfc991e3c8))
- List each checkout and sign-up verdict on the add-on's page ([`75bbd4c`](https://github.com/vpndetection-io/pnlcs-plugin/commit/75bbd4cfe9b6c25b086b5db8e5838edf66274651))

## 1.0.1 - 2026-12-16

### Fixes

- Believe `CF-Connecting-IP` only from Cloudflare's own addresses, and read `X-Forwarded-For` from every other listed proxy ([`d952f22`](https://github.com/vpndetection-io/pnlcs-plugin/commit/d952f226209e11582e4fc9838f00b640ad994ddd))

## 1.0.0 - 2026-12-15

### Features

- Check the visitor's address at checkout and refuse orders from a VPN or Tor, with no key or with an API key, believing a forwarding header only from proxies the operator lists ([`fd76fef`](https://github.com/vpndetection-io/pnlcs-plugin/commit/fd76fef7aac1ad41eb9f3d6e3176e8132847cf2f))
- Screen on the five proxy signals and hosting too, each allowed by default, and spare an allowed relay its hosting network ([`4ab47b2`](https://github.com/vpndetection-io/pnlcs-plugin/commit/4ab47b27b499053d9ef87f76b66726b6313d49c4))
