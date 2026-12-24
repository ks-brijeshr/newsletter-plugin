# Newsletter Plugin

A newsletter plugin for Craft CMS 4 with a free **Lite** edition and a paid **Pro** edition. You manage subscribers and send campaigns from the Craft control panel.

This is a practice plugin for local sites. It is not on the Craft Plugin Store, and its payments use fake money.

> **In progress:** features are being added one at a time. Subscribers, lists, CSV import and export, and the PayPal payment work now. The subscribe form comes next.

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

Payments go through PayPal's sandbox, so no real money is used. Set it up once:

1. In the [PayPal developer dashboard](https://developer.paypal.com/dashboard/), create two sandbox accounts with the country **United States**: a **Business** account that receives the money and a **Personal** account that pays.
2. Go to **Apps & Credentials**, choose **Sandbox**, and create an app linked to the Business account.
3. Add the app's keys to your Craft project's `.env` file:

   ```
   NEWSLETTER_PAYPAL_CLIENT_ID="your client ID"
   NEWSLETTER_PAYPAL_SECRET="your secret"
   ```

Then open the plugin as an admin, click **Upgrade to Pro** and pay with the Personal account. Pro features unlock right after the payment.

## Import subscribers from a CSV file

With Pro, go to **Subscribers → Import CSV**. The first row of the file must have the column names:

| Column | Needed | Notes |
| --- | --- | --- |
| Email | Yes | |
| First name, Last name, Phone | No | |
| Status | No | `subscribed`, `unsubscribed`, `bounced` or `suppressed`. Empty means subscribed |

- The order of the columns doesn't matter, and other columns are ignored. A file from **Export CSV** works too, but choose the lists on the import page: its Lists column isn't read.
- People who are already subscribers are skipped, unless you turn on **Update existing subscribers**. Even then, someone who unsubscribed is never subscribed again.
- A row with a problem is shown with its row number, and the other rows are still imported.
- A file can have up to 2,000 rows and must be saved as UTF-8. In Excel, choose **CSV UTF-8**.

## Add subscribers from your own code

Your site's code can put someone on a list, for example when they finish a course:

```php
use local\newsletterplugin\Plugin as NewsletterPlugin;

NewsletterPlugin::getInstance()->getSubscribers()->addToList('ana@example.com', 'Customers');
```

- If the email is new, the subscriber is created.
- If the person is already a subscriber, only the list is added. Their details, other lists and status stay the same, so someone who unsubscribed stays unsubscribed.
- The list must already exist. A wrong list name or an invalid email throws a `yii\base\InvalidArgumentException`.

The same from the terminal:

```bash
php craft newsletter-plugin/subscribers/add-to-list ana@example.com "Customers"
```

## Uninstall

This also deletes the plugin's data, including the saved payment. If you install the plugin again, it starts on Lite.

```bash
php craft plugin/uninstall newsletter-plugin
composer remove local/newsletter-plugin
composer config --unset repositories.newsletter-plugin
```
