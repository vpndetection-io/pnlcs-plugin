# [<img src="https://s3.vpndetection.io/vpndetection-public/brand/mark.svg" alt="VPNDetection" height="28"/>](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin) VPNDetection Add-on for pnlcs

[![release](https://img.shields.io/github/v/release/vpndetection-io/pnlcs-plugin)](CHANGELOG.md)
[![license](https://img.shields.io/github/license/vpndetection-io/pnlcs-plugin)](LICENSE)

The official [VPNDetection](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin) add-on for [pnlcs](https://github.com/Panelica/pnlcs), the open-source billing panel for hosting companies. It checks the visitor's IP address at checkout and refuses the order when it comes from a VPN or Tor. With Flag sign-ups ticked, it also puts a staff note on a new account opened from one. Its page under Extensions lists each address it checked and what it decided.

## Getting Started

Download `vpndetection-pnlcs-<version>.zip` from the [latest release](https://github.com/vpndetection-io/pnlcs-plugin/releases/latest) and unpack it into your panel's `modules/Addons/`, so the folder is `modules/Addons/VPNDetection/`. Then switch it on under Settings > Extensions and pick what to refuse.

## What it sends

At each checkout, and at each sign-up when Flag sign-ups is ticked, the add-on sends the visitor's IP address to the VPNDetection API at `https://api.vpndetection.io`, and nothing else about the order or the account. Our terms are at [vpndetection.io/terms](https://vpndetection.io/terms?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin) and our privacy policy at [vpndetection.io/privacy](https://vpndetection.io/privacy?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin).

## Building from source

The add-on carries the [PHP SDK](https://github.com/vpndetection-io/sdk-php) under its own namespace and runs on the panel's Guzzle. Building needs Docker and nothing else:

```bash
./scripts/build.sh      # dist/vpndetection-pnlcs-<version>.zip
./scripts/test.sh       # the unit suite
```

## About VPNDetection

VPN Detection API: Accurate anonymity detection identifying VPNs, residential proxies, hosting servers, Tor nodes, CDNs, relays and more.

[<picture><source media="(prefers-color-scheme: dark)" srcset="https://s3.vpndetection.io/vpndetection-public/brand/logo-dark.svg"><img src="https://s3.vpndetection.io/vpndetection-public/brand/logo.svg" alt="VPNDetection" height="40"/></picture>](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin)

## License

This project is licensed under the [MIT License](LICENSE).
