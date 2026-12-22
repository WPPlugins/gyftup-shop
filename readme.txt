=== Gyftup Shop ===
Contributors: gyftup
Tags: shop, ecommerce, online store, buy button, basket
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your Gyftup shop on any page of your website. Customers browse, fill their basket and pay securely, then come straight back to your page.

== Description ==

Gyftup Shop puts your Gyftup shop on your own website, in your own colours.

* Connect in one click. No code to copy.
* Add the Gyftup Shop block to any page: the whole shop, one product, or a Buy button.
* Matches your theme's colours and font by itself, or set your own colours, corners, light or dark, and width.
* Fully responsive on phones, tablets and computers.
* One basket across your whole website. Show it inside the shop, floating in a corner of every page, or both.
* Customers pay securely by card or PayPal, then come back to your page for their receipt.
* Works with any theme, the classic editor and page builders through the [gyftup_shop] shortcode.
* The plugin sets no cookies. The floating basket is on by default after connection. Choose "In the shop only" in Gyftup Shop settings to limit the shop loader to pages with a shop, product or Buy button.

You need a Gyftup business account with the Website Shop add-on. The plugin is free. The Website Shop add-on is a paid monthly subscription, billed by Gyftup.

== External services ==

This plugin connects to Gyftup (https://gyftup.com), which runs your shop, basket and payments.

* When you press Connect to Gyftup, your browser opens gyftup.com to approve the connection. Gyftup receives your site address, the WordPress return address and a temporary identifier. The plugin checks for approval while you wait.
* The plugin sends the addresses of published shop pages and your plugin, WordPress and PHP versions to Gyftup. It does this when you connect, twice a day while connected, when you check the status and when you save a shop page. Gyftup uses this information to authorise shop pages and recommend PHP updates.
* The plugin uses a bundled list of PHP releases until you connect. Once connected, it can also fetch an updated list from Gyftup up to twice a day.
* The block editor loads a live preview from Gyftup when you edit a connected shop block. On the public site, Gyftup loads on shop pages and on all pages when the floating basket is enabled. These requests send the browser's IP address and browser details to gyftup.com.
* To keep a visitor's basket between pages, a random basket reference is saved in their browser's local storage. It holds no personal details. The basket itself is kept on Gyftup.
* When a visitor pays, they pay on gyftup.com, and Gyftup handles their order and payment details under its privacy policy.

Gyftup Terms: https://gyftup.com/terms
Gyftup Privacy Policy: https://gyftup.com/privacy-policy

== Installation ==

1. Install and activate Gyftup Shop.
2. Open Gyftup Shop in the WordPress menu and press Connect to Gyftup.
3. Edit any page, add the Gyftup Shop block and publish.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes. The shop sits in its own box and never changes your theme's styles. Block themes share their colours and font with the shop by themselves.

= Does it work with page builders? =

Yes. Paste [gyftup_shop] where the shop should go. To show one product, use [gyftup_shop item="123"], and for a Buy button add style="button".

= Where do customers pay? =

On Gyftup's secure checkout. They come straight back to your page afterwards.

= What happens if I disconnect? =

The shop stops showing on your pages straight away. Nothing else on your website changes.

== Changelog ==

= 1.0.6 =
* Shows PHP information in Gyftup Shop settings and leaves plugin updates to WordPress.
* Displays connection results once for the administrator who performed the action.
* Lets you retry when approval times out or the connection is interrupted.

= 1.0.5 =
* The PHP security reminder shows only on the Gyftup Shop page, not on the dashboard or plugins screen.

= 1.0.4 =
* Fixes Connect to Gyftup opening an empty tab on a new site.

= 1.0.3 =
* Translations load the standard WordPress way.

= 1.0.2 =
* Connect to Gyftup opens Gyftup in a new tab and finishes by itself once you approve, so it also works when your dashboard is shown inside another page.

= 1.0.1 =
* Contacts Gyftup only after you connect.
* Check for updates button and version on the Gyftup Shop page.
* Choose where the basket shows: in the shop, floating, or both.

= 1.0.0 =
* First release.
