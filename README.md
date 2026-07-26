# Smart Remarketing for WooCommerce

**English** | [فارسی](README.fa.md) | [کوردی](README.ckb.md)

Customer segmentation and remarketing for WooCommerce — find the customers WooCommerce doesn't show you, and win them back with SMS, e-mail and Telegram campaigns, directly from your WordPress dashboard.

## Features

- **Customer segments** — never purchased, abandoned carts, one-time buyers, at-risk customers, product targeting (bought X but not Y), and **all members** for store-wide campaigns — all working with both WooCommerce order storages (HPOS + legacy).
- **RFM analysis** — customers scored by recency, frequency and monetary value: Champions, Loyal, Promising, At risk, Hibernating.
- **Campaigns** — e-mail, SMS and Telegram; scheduling, A/B testing with a statistical reliability verdict, personal single-use coupons, conversion and revenue tracking, built-in unsubscribe.
- **Automation** — rule-based recurring campaigns (welcome nudge, cart reminder, win-back) running hourly with per-rule cooldown and statistics.
- **Order notifications** — instant Telegram/e-mail/SMS alerts on any order event, with conditions (order source, coupon, note keyword) and 18+ placeholders.
- **Built-in lightweight CRM** — follow-up status, notes and next-follow-up dates per customer.
- **Trends** — daily segment-size history with dependency-free SVG charts.
- **Event log** — a Logs tab records campaign sends, automation runs and order notifications; failures are always captured, and a debug mode adds full detail when you need it.
- **Quiet hours, role exclusion, weekly digest, CSV export, REST API, WP-CLI, GDPR privacy tools.**

## SMS providers

Twilio, Kavenegar, MeliPayamak, IPPanel, WhatsApp Cloud API, a **universal custom webhook** (connects any SMS panel in any country), plus zero-config auto-detection of installed SMS plugins (WP SMS, PersianWooCommerce SMS, Digits) and **country-based routing** (e.g. `98=kavenegar`, `1=twilio`).

## Requirements

- WordPress 5.8+ (tested up to 7.0)
- WooCommerce 5.0+
- PHP 7.4+

## Installation

1. Download the latest release zip and install it via **Plugins → Add New → Upload Plugin**, or copy the folder to `wp-content/plugins/`.
2. Activate the plugin (WooCommerce must be active).
3. Go to **WooCommerce → Smart Remarketing**.

## Languages

English (source), Persian (fa_IR), Kurdish Sorani (ckb) and Kurdish Kurmanji (kmr) — all bundled and 100% complete. A POT template is included for new translations.

## Data safety

Updates are always non-destructive (tables are only created or extended). Uninstalling keeps all data unless you explicitly enable "Remove all plugin data on uninstall" in the settings.

## Developer documentation

See [docs/DEVELOPERS.md](docs/DEVELOPERS.md) — architecture, filters, REST API, WP-CLI commands, custom SMS provider example. The same guide is embedded in the plugin's **Guide** tab.

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).

Author: [Mostafa Sadeghi](https://github.com/mostafasadeghidev)
