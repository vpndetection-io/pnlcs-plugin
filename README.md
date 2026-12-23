# [<img src="https://s3.vpndetection.io/vpndetection-public/brand/mark.svg" alt="VPNDetection" height="28"/>](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin) VPNDetection Add-on for pnlcs

[![release](https://img.shields.io/github/v/release/vpndetection-io/pnlcs-plugin)](CHANGELOG.md)
[![license](https://img.shields.io/github/license/vpndetection-io/pnlcs-plugin)](LICENSE)

Refuse hosting orders that come through a VPN or Tor in pnlcs, the open-source billing panel, before a server is set up for them. This is [VPNDetection](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin)'s own add-on for [pnlcs](https://github.com/Panelica/pnlcs), and it keeps a list of every order it looked at.

## Getting Started

1. Download `vpndetection-pnlcs-<version>.zip` from the [latest release](https://github.com/vpndetection-io/pnlcs-plugin/releases/latest) and unpack it into the panel's `modules/Addons/`, so that the folder is `modules/Addons/VPNDetection/`.
2. In the panel, go to **Setup** > **Add-ons**, unfold VPNDetection, and choose **Activate**, then **Open**.
3. Paste in an API key ([make one](https://app.vpndetection.io/auth/signup?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin), it's free and needs no card) and **Save Changes**.

Somebody who now orders over a VPN stays on the checkout page and reads this:

> We can't accept this order from your current connection. Turn off your VPN or proxy and try again, or contact us.

No account has been opened and nothing charged, and their cart is as they left it. A customer who switches the VPN off can place the same order a moment later. You can change the sentence, but leave a way to reach you in it, since people who rent servers often have a good reason to use a VPN.

## Look for a week before you refuse

The add-on's page lists each order beside the time it was placed. With a free key it looks like this:

| Address | For | Outcome | Flagged as | Provider |
| --- | --- | --- | --- | --- |
| 84.17.42.116 | Checkout | Refused | VPN | |
| 192.42.116.16 | Checkout | Refused | Tor | |
| 172.225.42.64 | Checkout | Passed | Privacy relay | Apple iCloud Private Relay |
| 130.237.28.40 | Checkout | Passed | | |

Orders are listed even when nothing is refused. So set **VPN** and **Tor** to **Allow** for the first week, and the page tells you whom you would have turned away. It shows the last 100, so look more often if you sell more than that in a week. Each line is kept for 90 days.

## Settings

| Setting | At first | What it does |
| --- | --- | --- |
| **VPN**, **Tor** | Refuse the checkout | refuses the order, or lets it through and lists it |
| **Privacy relay** | Allow | iPhones on iCloud Private Relay, and offices behind a company gateway. While it is on **Allow**, the proxy and hosting rows leave them alone too |
| **Public**, **Residential**, **Mobile**, **Datacenter** and **ISP proxy**, **Hosting or datacenter address** | Allow | the same choice for each, on [a paid plan that answers them](https://vpndetection.io/pricing?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin). With a free key these rows refuse nobody |
| **Trusted proxies** | empty | the addresses or ranges of your own proxies, one a line |
| **Message a refused visitor reads** | the sentence above | what the checkout page says |
| **Flag sign-ups** | off | marks new accounts, and never refuses one |

**If Cloudflare or another proxy stands in front of the panel, fill in Trusted proxies first.** Until then the add-on sees the proxy's address on every order, and every order passes. List each proxy on the way, one on your own server or in Docker included, since the add-on starts from whichever connects to the panel. Where Cloudflare connects to it and its ranges are listed, the customer's address comes from `CF-Connecting-IP`, and behind any other proxy you list, from `X-Forwarded-For`. It ignores these headers from everyone else, so nobody can order under an address they made up.

A residential or mobile proxy runs through some household's line or somebody's phone, and the next person on that address may be a real customer. Refuse on those two last, if at all ([who shares an address](https://docs.vpndetection.io/guides/relays?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin)).

With **Flag sign-ups** ticked, an account opened from an address you refuse gets a pinned note that only your staff sees: "VPNDetection: this account was opened from 84.17.42.116, flagged as VPN." The account is there by the time the add-on hears of it, so a note is all it can do. Orders your staff enter, and accounts made through the panel's API, aren't looked at.

## When we don't answer

The order goes through. The add-on waits 3 seconds, doesn't try twice, writes "went through unchecked" with the reason to the panel's log, as an error, and lists the order as **Not checked**. A used-up quota and a revoked key end the same way, so have somebody look for those lines. An answer is kept for 6 hours, and a customer who comes back within them costs no second lookup.

## What it sends

At each checkout, and at each sign-up if you flag them, the add-on sends the visitor's IP address to `https://api.vpndetection.io`, with your key, and nothing else about the order or the account. Our terms are at [vpndetection.io/terms](https://vpndetection.io/terms?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin) and our privacy policy at [vpndetection.io/privacy](https://vpndetection.io/privacy?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin).

## Update it, or build it yourself

Unpack a newer zip over the old folder and run `php artisan pnlcs:addons-upgrade` in the panel. Your settings and the list stay.

The add-on brings the [PHP library](https://github.com/vpndetection-io/sdk-php) with it, under a namespace of its own, and uses the panel's Guzzle. To build the zip from this repository you need Docker and nothing else:

```bash
./scripts/build.sh      # dist/vpndetection-pnlcs-<version>.zip
./scripts/test.sh       # the unit tests
```

## About VPNDetection

VPN Detection API: Accurate anonymity detection identifying VPNs, residential proxies, hosting servers, Tor nodes, CDNs, relays and more.

[<picture><source media="(prefers-color-scheme: dark)" srcset="https://s3.vpndetection.io/vpndetection-public/brand/logo-dark.svg"><img src="https://s3.vpndetection.io/vpndetection-public/brand/logo.svg" alt="VPNDetection" height="40"/></picture>](https://vpndetection.io/?utm_source=readme&utm_medium=referral&utm_campaign=pnlcs-plugin)

## License

This project is licensed under the [MIT License](LICENSE).
