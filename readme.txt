=== HG Order Notifier for Telegram ===
Contributors: hgcode
Tags: telegram, woocommerce, notifications, orders, bot
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Get Telegram messages for new WooCommerce orders and order status changes, with templates, logs and re-send.

== Description ==

HG Order Notifier for Telegram sends a message to your Telegram bot, group or channel when a new order is placed in your WooCommerce store or when an order moves to a status you choose.

* Works with classic checkout, block checkout, the REST API and orders created in the admin area. Each order is announced once.
* Edit the message with simple placeholders such as {order_number}, {total}, {customer_name}, {items} and {order_link}.
* Send to one or several chats (separate the chat IDs with commas).
* Order status change messages: choose the statuses that should notify you, with their own template and an {old_status} placeholder.
* Minimum order total, so small orders can be skipped.
* Optional private order note each time a message is sent.
* Silent delivery and link-preview switches.
* "Test connection" and "Send test message" buttons.
* Notification log with search, filter, automatic clean-up, re-send and CSV export. Logging can be turned off.
* Compatible with WooCommerce High-Performance Order Storage.

Nothing is sent until you enter a bot token and at least one chat ID.

**Developer**

HG Coupon Slider is developed by HG.

For more information, documentation, and support, visit the official website: 
[HG Order Notifier for Telegram Documentation & Support](https://hgcode.dev/product/hg-woocommerce-telegram-notifier/)

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen, then activate it.
3. In Telegram, open @BotFather, send `/newbot` and copy the bot token.
4. Open your bot and press Start (or add it to a group or channel).
5. Go to Telegram Notifier > Settings, paste the bot token and your chat ID, and save.
6. On the Dashboard click "Send test message".

== Screenshots ==

1. Instant Order Notifications.
2. Stock Alert Notifications.
3. Built-In Notification Logs.
4. Flexible Bot Configuration.
5. Lightweight Modular Design.

== Frequently Asked Questions ==

= How do I find my chat ID? =

Message @userinfobot in Telegram for your personal ID, or open the Help page of the plugin for the other options. Groups and channels use negative IDs.

= Is the bot token stored safely? =

It is stored in the WordPress options table like most plugin settings, shown only in masked form in the admin area, and removed from error messages. Anyone with administrator access to your database or site can read it, so create a bot that is used only for this site and revoke the token in @BotFather if you suspect it leaked.

= What personal data is sent? =

The message you configure is sent to Telegram. With the default template this is the customer name, email, phone number, payment method, ordered items, order total and a link to the order in your admin area. Remove placeholders from the template if you do not want to send some of this. A copy of each message is kept in your database (30 days by default; you can change this or turn logging off).

= Can I run it together with HG WooCommerce Telegram Notifier Pro? =

No. Both plugins send the same notifications, so only one should be active. If the other plugin is active, this one stays inactive and shows a notice on the Plugins screen with a button to deactivate it.

= What happens to my data when I delete the plugin? =

Nothing, unless you switched on "Delete settings and the log table when the plugin is deleted" in Settings. Data is also kept when the Pro plugin is installed.

== External services ==

This plugin connects to the Telegram Bot API, which is required to deliver the notifications. It is the only external service it uses.

**Telegram Bot API (https://api.telegram.org)**

* What it is used for: sending order notifications to your Telegram bot, group or channel, and checking that the bot token works.
* When data is sent: when a new order is placed or an order moves to a status you selected (only after you have saved a bot token and a chat ID), when you click "Send test message", when you re-send a message from the Logs page and when you click "Test connection". No request is made before you configure the plugin, and none is made on the public side of your site except while an order is being placed.
* What is sent: your bot token (as part of the request address, as Telegram requires), the chat ID, and the message text built from your template. With the default template the text contains the order number, total, customer name, billing email, billing phone, payment method, ordered items and the admin link of the order. "Test connection" sends only the bot token.
* Service provided by Telegram Messenger Inc. Terms of Service: https://telegram.org/tos. Bot developer terms: https://telegram.org/tos/bot-developers. Privacy Policy: https://telegram.org/privacy.

The plugin loads no remote scripts, styles or fonts, has no license check and does not track you.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
