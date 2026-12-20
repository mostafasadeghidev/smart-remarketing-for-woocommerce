=== Smart Remarketing for WooCommerce ===
Contributors: mostafasadeghi020
Tags: woocommerce, remarketing, abandoned cart, sms, telegram
Requires at least: 5.8
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 5.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find the customers WooCommerce doesn't show you and win them back with SMS, e-mail and Telegram campaigns.

== Description ==

Your store has customers WooCommerce never tells you about: people who registered but never bought anything, carts that were filled and forgotten, good customers who quietly stopped coming back. This plugin finds them and gives you the tools to bring them back.

Everything runs inside your WordPress admin. No external dashboard, no subscription, and your data stays on your server.

= What it finds =

* Registered users who never placed a paid order (guest purchases made with the same e-mail are recognized)
* Abandoned carts, with item count and cart value
* One-time buyers who never returned
* Customers whose last order is older than a limit you choose
* Buyers of product X who never bought product Y, for cross-selling
* An RFM view of your best customers: Champions, Loyal, Promising, At risk, Hibernating
* All members, for when you simply want to reach everyone
* Daily trend charts of every segment, drawn without any external library

Both WooCommerce order storages are supported, HPOS and the classic post tables, including compatibility mode.

= What you can do about it =

* Send e-mail, SMS or Telegram campaigns to a whole segment or to hand-picked users
* Schedule sends, run A/B tests (with a plain-language verdict on whether the difference is statistically reliable), and attach a personal single-use coupon to each recipient
* See who converted and how much revenue each campaign actually brought back
* Let automation handle the routine: a welcome coupon a week after registration, a cart reminder after a few hours, a win-back message for at-risk customers
* Get an instant Telegram message when an order comes in, changes status, or receives a note from another plugin
* Keep follow-up notes per customer (contacted, responded, no answer, next follow-up date) right in the report table
* Check the Logs tab to see what went out, what failed and why — with an optional debug mode for deeper troubleshooting
* Export any list to CSV, or pull the data through the REST API and WP-CLI

= SMS that works anywhere =

Twilio, Kavenegar, MeliPayamak, IPPanel and the WhatsApp Cloud API are built in. A custom webhook connects any other panel in any country. If you already use WP SMS, PersianWooCommerce SMS or Digits, the plugin detects it and reuses your existing gateway with no extra setup. Routing rules can send each country prefix through a different provider.

Faraz SMS is built in as well. Enter the API key and line number from the Faraz SMS panel; requests use the official https://api.iranpayamak.com web service. Leave the pattern code empty to send a simple SMS, or set a pattern code to send through the pattern endpoint.

= Safety nets =

* Every campaign e-mail carries an unsubscribe link; opted-out users are excluded from everything
* Quiet hours pause marketing messages at night and resume them in the morning
* Administrators and shop managers never show up in reports or receive campaigns (the excluded-role list is yours to edit)
* Updates never touch your data, and uninstalling keeps it too unless you explicitly enable cleanup in the settings

= Privacy =

All data stays on your server. The plugin contacts an external service only when you configure an SMS provider or a Telegram bot yourself. It also integrates with the WordPress privacy tools (personal data export and erasure).

== Installation ==

1. Upload the plugin to `/wp-content/plugins/smart-remarketing-for-woocommerce/`, or install it through the WordPress Plugins screen.
2. Activate it. WooCommerce must be installed and active.
3. Go to **WooCommerce → Smart Remarketing**.
4. To send SMS campaigns, pick a provider under the Settings tab first.

== Frequently Asked Questions ==

= Does it support High-Performance Order Storage (HPOS)? =

Yes. Purchases are detected in both the HPOS tables and the legacy post tables at the same time, so results are correct in every configuration, including compatibility mode.

= Which orders count as a purchase? =

Completed, processing and on-hold orders. Pending, cancelled, failed and refunded orders do not count. Developers can change this with the `advanced_reports_order_statuses` filter.

= Can it use the SMS plugin I already have? =

Yes. WP SMS and PersianWooCommerce SMS are detected automatically and offered as providers, reusing your existing gateway settings. Digits is supported where the installed build exposes a compatible send function. If you never pick a provider, the first detected SMS plugin is used.

= Can I use my local SMS provider? =

Yes. The custom webhook option connects any SMS panel: set the URL, optional headers, and the request body your panel expects, using the `{phone}` and `{message}` placeholders. Developers can also register providers via the `advanced_reports_sms_providers` filter.

= Can I route different countries through different providers? =

Yes. Add routing rules in the settings, one per line, such as `98=kavenegar` and `1=twilio`. Numbers matching a rule go through that provider; everything else uses the default.

= How are phone numbers formatted? =

Set your default country calling code in the settings (98, 1, 44 and so on). Numbers starting with 0 are converted to international format automatically for SMS and WhatsApp links.

= What is a conversion? =

A campaign recipient who later places a paid order. Each campaign shows its conversion count and rate in the Campaigns tab.

= Does the plugin slow my site down? =

No. Queries only run on the report page, results are cached, lists are paginated, and messages go out in background batches.

= Will I lose my data when I update or delete the plugin? =

No. Updates only create or extend tables, never drop them. Deleting the plugin also keeps your data unless you explicitly enable "Remove all plugin data on uninstall" in the settings first.

= Which languages are included? =

English, Persian (fa_IR), Kurdish Sorani (ckb) and Kurdish Kurmanji (kmr). A POT template is bundled for additional translations.

== External services ==

This plugin can connect to an SMS gateway, but only when you configure one in the settings and create an SMS campaign. The recipient phone number and your message text are sent to the service you selected:

* **Twilio** (api.twilio.com) — [Terms](https://www.twilio.com/legal/tos), [Privacy](https://www.twilio.com/legal/privacy)
* **Kavenegar** (api.kavenegar.com) — [Terms](https://kavenegar.com/terms.html)
* **MeliPayamak** (rest.payamak-panel.com) — [Terms](https://www.melipayamak.com/terms/)
* **IPPanel** (api2.ippanel.com) — [Website](https://ippanel.com/)
* **Faraz SMS** (api.iranpayamak.com) — [Docs](https://docs.farazsms.com)
* **WhatsApp Cloud API** (graph.facebook.com) — [Terms](https://www.whatsapp.com/legal/business-terms), [Privacy](https://www.whatsapp.com/legal/business-data-processing-terms)
* **Telegram Bot API** (api.telegram.org) — only when you configure a bot token. [Terms](https://telegram.org/tos), [Privacy](https://telegram.org/privacy)
* **Custom webhook** — any URL you enter yourself.

No data is sent anywhere when no SMS provider or Telegram bot is configured.

== Screenshots ==

1. Segment report with filters, bulk selection and follow-up tracking
2. Campaign composer with placeholders and personal coupons
3. Campaigns tab with sent/failed counts and conversion rate
4. Settings: SMS providers, templates and coupons
5. Dashboard widget

== Changelog ==

= 5.3.1 =
* First public release.
