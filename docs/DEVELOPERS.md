# Smart Remarketing for WooCommerce — Developer Guide

Version 4.0.0 · Requires WordPress 5.8+, WooCommerce 5.0+, PHP 7.4+

## Architecture

| File | Responsibility |
|---|---|
| `smart-remarketing-for-woocommerce.php` | Bootstrap, constants, DB schema (dbDelta), activation/deactivation |
| `includes/class-advanced-reports.php` | Main singleton, hook wiring, dashboard widget, digest, unsubscribe, AJAX |
| `includes/class-advanced-reports-segments.php` | All segment queries (both order storages), RFM, trends, cart parsing |
| `includes/class-advanced-reports-campaigns.php` | Campaign CRUD, A/B split, scheduling, conversion + revenue tracking |
| `includes/class-advanced-reports-messaging.php` | Channels (e-mail / SMS / Telegram), providers, routing, queue processing |
| `includes/class-advanced-reports-automation.php` | Rule storage and the hourly runner |
| `includes/class-advanced-reports-coupons.php` | Personal single-use coupon generation |
| `includes/class-advanced-reports-export.php` | Batched CSV export with injection protection |
| `includes/class-advanced-reports-api.php` | REST routes and WP-CLI commands |
| `includes/class-advanced-reports-settings.php` | Settings API registration and sanitization |
| `includes/class-advanced-reports-page.php` | Admin page controller (all tabs) |

Access services through the singleton: `advanced_reports()->segments`,
`->messaging`, `->campaigns`, `->coupons`, `->automation`, `->api`.

## Database

Two tables, created with `dbDelta()` (never dropped or truncated on update —
see the data-safety policy in `advanced_reports_install_schema()`):

**`{$prefix}advanced_reports_campaigns`** — one row per campaign.
`id, name, segment, channel(email|sms|telegram), subject, message,
coupon_enabled, scheduled_at (GMT, NULL = immediate), ab_group, rule_id,
revenue, total, sent, failed, converted, created_at (GMT)`

**`{$prefix}advanced_reports_recipients`** — snapshot of every recipient.
`id, campaign_id, user_id, recipient (e-mail / normalized phone / chat id),
coupon_code, status(pending|sent|failed), error, converted, converted_at`

Options: `advanced_reports_version`, `advanced_reports_settings`,
`advanced_reports_automations`, `advanced_reports_trends`.

User meta: `_advanced_reports_last_login`, `_advanced_reports_status`,
`_advanced_reports_note`, `_advanced_reports_optout`.

Segment caches are transients prefixed `advanced_reports_seg_` (15 min TTL).

## Filters

| Filter | Default | Purpose |
|---|---|---|
| `advanced_reports_order_statuses` | `['completed','processing','on-hold']` | Statuses counted as a purchase |
| `advanced_reports_cache_ttl` | `900` | Segment cache lifetime (seconds) |
| `advanced_reports_phone_meta_keys` | billing_phone, digits_phone, … | Meta keys checked for a phone number |
| `advanced_reports_sms_providers` | built-ins + detected plugins | Register/replace SMS providers |
| `advanced_reports_digits_send_functions` | `['digits_send_sms', …]` | Candidate Digits send functions |
| `advanced_reports_telegram_chat_id_key` | `telegram_chat_id` | User-meta key holding the Telegram chat ID |
| `advanced_reports_max_campaign_recipients` | `5000` | Cap per manually created campaign |
| `advanced_reports_automation_batch` | `200` | Max users messaged per automation run |
| `advanced_reports_rfm_limit` | `1000` | Max customers analyzed in the RFM tab |

### Registering a custom SMS provider

```php
add_filter( 'advanced_reports_sms_providers', function ( $providers ) {
    $providers['my_gateway'] = array(
        'label'    => 'My Gateway',
        'callback' => function ( $phone, $message ) {
            $response = wp_remote_post( 'https://gateway.example/send', array(
                'body' => array( 'to' => $phone, 'text' => $message ),
            ) );
            if ( is_wp_error( $response ) ) {
                return $response;
            }
            return 200 === wp_remote_retrieve_response_code( $response )
                ? true
                : new WP_Error( 'failed', 'Gateway rejected the message.' );
        },
    );
    return $providers;
} );
```

The provider ID (`my_gateway`) can then be selected in the settings and used
in country-routing rules (`98=my_gateway`).

## Cron events

| Hook | Schedule | Action |
|---|---|---|
| `advanced_reports_process_queue` | single events, self-rescheduling | Sends pending messages in batches of 25 |
| `advanced_reports_run_automations` | hourly | Executes enabled automation rules |
| `advanced_reports_daily_snapshot` | daily | Records segment counts for the Trends tab |
| `advanced_reports_weekly_digest` | weekly (opt-in) | E-mails the summary to the admin |

If the site has low traffic, point a real server cron at `wp-cron.php` so
scheduled sends fire on time.

## REST API

Namespace `advanced-reports/v1`; every route requires an authenticated user
with `manage_woocommerce` (use an Application Password for external calls).

```
GET /wp-json/advanced-reports/v1/segments
GET /wp-json/advanced-reports/v1/segments/{key}/users?page=1&per_page=50
GET /wp-json/advanced-reports/v1/campaigns
```

Segment keys: `never`, `abandoned`, `one_time`, `at_risk`.

```bash
curl -u admin:APP_PASSWORD https://example.com/wp-json/advanced-reports/v1/segments
```

## WP-CLI

```bash
wp advanced-reports segments          # segment counts as a table
wp advanced-reports run-queue         # process a queue batch now
wp advanced-reports run-automations   # execute all enabled rules now
```

## Telegram channel

Telegram bots **cannot start a conversation with an arbitrary user** — the
user must press Start on the bot first. Practical flow:

1. Create a bot with `@BotFather`, paste its token into the plugin settings.
2. Have customers start your bot (link it from the site, order e-mails, etc.).
3. Capture each user's `chat_id` (from the Bot API `getUpdates` webhook or a
   Telegram-login plugin) and store it in the `telegram_chat_id` user meta —
   or point the plugin at an existing meta key:

```php
add_filter( 'advanced_reports_telegram_chat_id_key', fn() => 'my_chat_id_meta' );
```

Recipients without a chat ID are marked failed with a clear error, never
silently skipped.

## Unsubscribe mechanics

Every campaign e-mail appends a link to
`home_url('/?ar_action=unsubscribe&ar_uid={id}&ar_token={token}')`.
The token is `substr( wp_hash( 'advanced-reports-optout-' . $user_id ), 0, 16 )`
and verified with `hash_equals()`. A valid click sets
`_advanced_reports_optout = 1`; opted-out users are excluded from all
campaigns and automation rules. SMS/Telegram opt-out depends on your
provider's own reply handling — honor it by setting the same meta.

## Message placeholders

`{first_name} {last_name} {display_name} {email} {phone} {site_name} {coupon}`
— replaced per recipient at send time. `{coupon}` triggers per-user coupon
generation when the campaign has coupons enabled.

## Translations

English source strings; shipped locales: `fa_IR`, `ckb` (Sorani), `kmr`
(Kurmanji). Template: `languages/advanced-reports.pot`. After editing a
`.po`, rebuild the binary catalogs:

```powershell
pwsh ./build-mo.ps1
```

## Data-safety policy

Upgrades only ever run `dbDelta()` (adds tables/columns, never removes) and
`uninstall.php` deletes data **only** when the administrator enabled
"Remove all plugin data on uninstall". Keep every future migration
non-destructive.
