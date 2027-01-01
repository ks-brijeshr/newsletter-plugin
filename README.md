# Newsletter Plugin

A newsletter plugin for Craft CMS 4 with a free **Lite** edition and a paid **Pro** edition. You manage subscribers and send campaigns from the Craft control panel.

This is a practice plugin for local sites. It is not on the Craft Plugin Store, and its payments use fake money.

## Lite and Pro

| Area | Lite (free) | Pro ($99, one-time) |
| --- | --- | --- |
| Dashboard | New subscribers, totals, last campaign | Same as Lite |
| Subscribers | Add, edit, delete, status | CSV import and export |
| Lists | Up to 3 | Unlimited |
| Campaigns | HTML, preview, test email, merge tags, send now | Drag & drop editor, send to a segment |
| Forms | Subscribe form, double opt-in, unsubscribe link | Same as Lite |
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

## Configure PayPal

Only needed to upgrade to Pro. Lite works without it. Payments go through PayPal's sandbox, so no real money is used.

1. In the [PayPal developer dashboard](https://developer.paypal.com/dashboard/), create two sandbox accounts with the country **United States**: a **Business** account that receives the money and a **Personal** account that pays.
2. Go to **Apps & Credentials**, choose **Sandbox**, and create an app linked to the Business account.
3. Add the app's keys to your Craft project's `.env` file:

   ```
   NEWSLETTER_PAYPAL_CLIENT_ID="your client ID"
   NEWSLETTER_PAYPAL_SECRET="your secret"
   ```

## How to use

### 1. Create a list

Go to **Lists → New list** and give it a name, such as "Customers".

### 2. Add subscribers

Go to **Subscribers → New subscriber**, enter the email, and choose the lists. The status says who gets your emails: only **Subscribed** people do. On the **Lists** page, **Subscribed** counts these people and **Total** counts everyone on the list.

### 3. Let visitors subscribe on your website

Every list has its own subscribe form. Open the list and choose one:

- **Link to a ready page:** share the link in an email, on social media, or behind a button.
- **Code for your own page:** copy it into your website's template, for example in the footer.

Visitors enter their email and, if they like, their name. Someone who unsubscribed can subscribe again with the form, after they confirm it with a link in an email.

**Double opt-in** makes sure that an email really belongs to the person who typed it. Turn it on in the list:

1. The visitor fills in the form and gets the status **Pending**.
2. They get an email with a link to confirm. It is sent with your site's own settings under **Settings → Email**.
3. They open the link and click **Confirm**. Now their status is **Subscribed**.

People you add yourself or import don't get this email. With Craft Pro, you can change its text under **Utilities → System Messages**.

### 4. Write and send a campaign

A campaign is one newsletter. Go to **Campaigns → New campaign** and fill in:

- **Name:** only you see it.
- **Subject:** the line your subscribers see in their inbox.
- **List:** who gets the campaign. Only people with the status **Subscribed** get it.
- **HTML:** the code of the email. Write it, paste it from an email template, or build it with the drag & drop editor.

A campaign needs only a name to be saved, so you can finish it later. To save and keep writing, press Ctrl+S, or ⌘S on a Mac.

**Drag & drop editor (Pro):** build the email without code. Click **Drag & drop editor** above the HTML field. A new campaign starts with a simple email, and you can also open HTML that you already have.

1. Drag blocks, such as a button or an image, from the right into the email. **2 columns**, **3 columns** and **Side column** are empty boxes next to each other: drag other blocks into them.
2. Click a text to change its words. Its toolbar has bold, italic, links and a menu with the merge tags.
3. Click any part of the email to see its settings on the right, such as the colors, the size, the space around it, or the address that a button opens. Click **×** to see the blocks again.
4. Use the bar at the bottom to undo a change, or to see the email on a phone.
5. Click **Done editing** and save the campaign.

**Images in the editor:** click a grey image box, then **Upload image**. You can also drop an image file from your computer into the email, or choose one that is already in Craft's assets.

- Before the first upload, an admin goes to **Settings → Plugins → Newsletter Plugin** and chooses the **Volume for campaign images**. People who upload also need the permission to save files in that volume.
- JPG, PNG and GIF images work. A grey box that is still empty is left out of the email.
- An email has only the address of an image, not the file. So people see your images and the social icons only if your site is online. On a site that runs only on your computer, they stay empty in the emails.
- Don't delete an image after you sent it, because it would also disappear from the emails.

**Unsubscribe link in the editor:** the block **Footer** has it. To make your own, click a link or a button and choose **Opens → Unsubscribe page**.

The editor writes the HTML field, so you can still change the code yourself.

**Merge tags** put each person's own details in the subject or the HTML:

| Merge tag | In the email |
| --- | --- |
| `{{ first_name }}` | First name |
| `{{ last_name }}` | Last name |
| `{{ email }}` | Email |
| `{{ unsubscribe_url }}` | The person's own link to unsubscribe |

Not everyone gives you their name. Add `or` and a text in quotes to say what to show then: `Hi {{ first_name or "there" }}` becomes "Hi Ana" or "Hi there".

For the unsubscribe link, use the tag as the address of a link: `<a href="{{ unsubscribe_url }}">Unsubscribe</a>`.

**Check the email** before you send it. Both ways work before you save, too:

- **Preview** shows the email with your own name.
- **Send test** sends it to one address, with your site's own settings under **Settings → Email**. A subscriber gets it with their own name and unsubscribe link, and that link really works. For any other address, the fallback texts are used and the unsubscribe link doesn't work.

**Send it:** save the campaign, open it again and click **Send now**. Check the audience and the number of people in the question that appears, because you can't undo it. Sending needs a subject, a list or a segment, and HTML with the merge tag `{{ unsubscribe_url }}`.

- The emails go out in the background, so you can close the page. The status changes from **Draft** to **Sending** and then to **Sent**. Open the campaign to see how many emails were sent and how many failed.
- Everyone gets their own email, and nobody gets the same campaign twice. Someone who unsubscribes while the campaign is being sent doesn't get it anymore.
- From then on, the campaign can't be changed. To stop it halfway, delete it.
- If your mail server stops working, the status changes to **Stopped**. Fix the settings under **Settings → Email**, then open the campaign and click **Continue sending**. It continues with the people who didn't get the email yet.
- Your site needs its full address as **Base URL** under **Settings → Sites**, such as `https://example.com/`. The unsubscribe links in the emails use it, so a campaign can't be sent without it.

### 5. Let people unsubscribe

Every subscriber has their own unsubscribe link. In a campaign, the merge tag `{{ unsubscribe_url }}` adds it. You also find it at the bottom of the subscriber's page. It opens a page with a button, and one click on it stops all your newsletters for that person. They stay on their lists, but with the status **Unsubscribed**.

Unsubscribing always works, in Lite and in Pro.

### 6. Import subscribers from a CSV file (Pro)

Go to **Subscribers → Import CSV**. The first row of the file must have the column names:

| Column | Needed | Notes |
| --- | --- | --- |
| Email | Yes | |
| First name, Last name, Phone | No | |
| Status | No | `subscribed`, `pending`, `unsubscribed`, `bounced` or `suppressed`. Empty means subscribed |

- The order of the columns doesn't matter, and other columns are ignored. Choose the lists on the import page.
- People who are already subscribers are skipped, unless you turn on **Update existing subscribers**. Even then, someone who unsubscribed is never subscribed again.
- A row with a problem is shown with its row number, and the other rows are still imported.
- A file can have up to 2,000 rows and must be saved as UTF-8. In Excel, choose **CSV UTF-8**.

### 7. Export subscribers to a CSV file (Pro)

Go to **Subscribers → Export CSV**. The file has all your subscribers with their status and lists.

### 8. Read the reports

**Reports** has the numbers of every campaign that was sent: recipients, sent, failed, and people who unsubscribed with its link. Search by name or audience, or choose a status. Pro also filters by send time and exports a CSV file.

## Upgrade to Pro

First add your PayPal keys, as described in [Configure PayPal](#configure-paypal). Then open the plugin as an admin, click **Upgrade plan** in the menu and pay with your PayPal sandbox Personal account. Pro features unlock right after the payment.

## Uninstall

This also deletes the plugin's data, including the saved payment. If you install the plugin again, it starts on Lite.

```bash
php craft plugin/uninstall newsletter-plugin
composer remove local/newsletter-plugin
composer config --unset repositories.newsletter-plugin
```
