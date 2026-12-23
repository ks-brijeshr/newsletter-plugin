# Newsletter Plugin

A newsletter plugin for Craft CMS 4 with a free **Lite** edition and a paid **Pro** edition. You manage subscribers and send campaigns from the Craft control panel.

This is a practice plugin for local sites. It is not on the Craft Plugin Store, and its payments use fake money.

> **In progress:** features are being added one at a time. Subscribers and the upgrade popup work now,, and the PayPal payment comes next.

## Lite and Pro

| Area | Lite (free) | Pro ($99, one-time) |
| --- | --- | --- |
| Subscribers | Add, edit, delete, status | CSV import and export |
| Lists | Up to 3 | Unlimited |
| Campaigns | HTML, preview, test email, merge tags, send now | Send to a segment |
| Forms | Subscribe form, unsubscribe link | Same as Lite |
| Reports | Sent, failed, unsubscribed | Date filter, export |

Pro includes everything in Lite. Upgrading keeps all your data.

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

   Instead of the last command, you can install it in the control panel: go to **Settings → Plugins**, click the gear icon next to Newsletter Plugin, and choose **Install**.

3. Open the control panel and click **Newsletter Plugin** in the menu. Every free feature is ready to use.

## Upgrade to Pro

Open the plugin, click **Upgrade to Pro** and pay with PayPal. Pro features unlock right after the payment.

## Uninstall

This also deletes the plugin's data.

```bash
php craft plugin/uninstall newsletter-plugin
composer remove local/newsletter-plugin
composer config --unset repositories.newsletter-plugin
```
