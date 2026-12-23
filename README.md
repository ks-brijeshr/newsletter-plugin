# Newsletter Plugin

A newsletter plugin for Craft CMS 4 with a free **Lite** edition and a paid **Pro** edition. You manage subscribers and send campaigns from the Craft control panel.

This is a practice plugin for local sites. It is not on the Craft Plugin Store, and its payments use fake money.

> **In progress:** the Lite and Pro editions and the upgrade popup work now. The other features are being added one at a time.

## Lite and Pro

| Area | Lite (free) | Pro ($99, one-time) |
| --- | --- | --- |
| Subscribers | Add, edit, delete, status | CSV import and export |
| Lists | Up to 3 | Unlimited |
| Campaigns | HTML, preview, test email, merge tags, send now | Send to a segment |
| Forms | Subscribe form, unsubscribe link | Same as Lite |
| Reports | Sent, failed, unsubscribed | Date filter, export |

Pro includes everything in Lite. Switching edition never deletes your data.

## Requirements

- Craft CMS 4
- PHP 8.0.2 or later

## Install

1. Put this folder at `plugins/newsletter-plugin` inside your Craft project. With Docker, you can mount it there instead.
2. Run these in your Craft project:

   ```bash
   composer config repositories.newsletter-plugin path plugins/newsletter-plugin
   composer require "local/newsletter-plugin:@dev"
   php craft plugin/install newsletter-plugin
   ```

3. Open the control panel and click **Newsletter Plugin** in the menu.

A new install starts on Lite.

## Upgrade to Pro

Click **Upgrade to Pro**, or **Upgrade** next to any locked feature, to see the price and what Pro adds. Paying with PayPal is the next feature to be built.

Until then, or to test quickly without paying, switch the edition with a command:

```bash
php craft project-config/set plugins.newsletter-plugin.edition pro
php craft project-config/set plugins.newsletter-plugin.edition lite
```

## Change what is free and what is paid

Open `src/editions/EditionMap.php` and change the feature's line. For example, this makes CSV export free:

```php
Feature::CSV_EXPORT => Plugin::EDITION_LITE, // was Plugin::EDITION_PRO
```

The number of free lists is in the same file. The Pro price is in `src/editions/ProPlan.php`.

## Uninstall

This also deletes the plugin's data.

```bash
php craft plugin/uninstall newsletter-plugin
composer remove local/newsletter-plugin
composer config --unset repositories.newsletter-plugin
```
