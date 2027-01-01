=== ResellerFront ===
Contributors: qrussell
Tags: white label, reseller, multisite, catalog, request form
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0-beta.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Give every reseller their own branded website, made from your catalog, pages and request form.

== Description ==

Your resellers get a website with their own name, logo, colors and words. Customers send requests there, and you do the work without being named.

* **Page templates.** Every page is a template that you can add to any reseller's website. A change to a template reaches every website, except the parts a reseller changed.
* **Designs.** Resellers start from a ready-made design and choose their own colors, fonts and styles with a live preview.
* **Reseller portal.** Resellers change their pages, design, catalog and contact details at their own address. They see only their own website and requests.
* **Owner portal.** You manage websites, requests, the catalog, page templates and settings at /partner-portal/, without the WordPress dashboard.
* **Catalog requests.** Resellers can ask for an item that isn't listed. You add it for everyone, add it for them only, or decline with a reply.
* **Requests.** Each request has its own page for the customer, with the steps you choose. Resellers can approve requests first, and add a link to their own payment page.
* **Export.** Download requests, items and customers for Microsoft Access or a spreadsheet.
* **Privacy check.** Looks for your business name, domain, phone number and other words you list on a reseller's website.

Starting setups: products, services, software, repairs, or blank.

== Installation ==

1. Turn on any permalink structure except Plain.
2. Install and activate the plugin, then open Reseller websites in the WordPress menu.
3. Choose a starting setup. Add the email addresses of the people who may use the owner portal. They sign in with a link sent by email, so check first that this website can send email.

= A neutral domain for resellers' websites =

Without one, websites open under your own domain, and customers can see who is behind them.

1. Register a domain that doesn't name your business, with registration privacy.
2. Point the domain and *.domain to this server, with a certificate that covers both.
3. Send every request for those names to WordPress, including addresses that end in .css or .jpg.
4. Enter the domain under Settings > Addresses and privacy. The plugin tests it before turning it on.

Install WordPress at a name in front of that domain, such as office.example.com, and not at the domain itself. In cPanel, add *.example.com under Domains with the same folder as WordPress. The DNS record alone is not enough. A wildcard certificate covers one level of names: acme.example.com, but not acme.shops.example.com.

If your hosting can't do that, the same screen has code for a free Cloudflare Worker. Exclude the reseller addresses from page caching.

= What the plugin can't hide =

Return labels and shipping addresses, text inside pictures, the server names in email headers, and text that is also published on your own website.

== External services ==

Updates: this plugin contacts Cielo Cloud's server (cielocloud.org) about twice a day with WordPress's update check, when you use Check for updates, when you install an update, and when the plugin is turned off or deleted. It sends this site's domain (and, on a multisite network where the plugin is turned on for the whole network, the main site's domain), the plugin's slug and version, whether it is active, and the WordPress and PHP versions. The server says where the new version is: on cielocloud.org itself or on GitHub (github.com and api.github.com), which then gets a plain download request. If another plugin on this site uses the same update service, the system report chosen in that plugin's License box is sent too: web server, database, memory limits, language, multisite, theme, and the other active plugins with their versions. No names, email addresses, users or content are sent. Terms and privacy: https://cielocloud.org/. GitHub: https://docs.github.com/site-policy

Checks: this plugin opens addresses of your own websites, and of a domain that you or a reseller typed in, to check that they work.

== Changelog ==

= 0.1.0-beta.9 =
The first public version. It is a preview: try it on a test website first.

* Reseller websites made from page templates. A change to a template reaches every website, except the parts a reseller changed.
* Designs: 8 ready-made ones, 12 color sets, 8 fonts from your own server and many style choices, with a live preview.
* Two portals. Resellers change their pages, design, catalog, prices, articles and contact details. You manage websites, requests, the catalog, templates, articles and settings, without the WordPress dashboard.
* Requests with the steps you choose, emails to the customer and the reseller, and an optional approval by the reseller.
* Web addresses: a path on your website, a name under a neutral domain, or a domain of the reseller's own. Resellers can set theirs in their portal. Earlier addresses keep leading to the website.
* Articles from your own blog or written in the portal, and a search across pages, answers and the catalog.
* Export of requests, items and customers, made for Microsoft Access and also fine for a spreadsheet.
* A privacy check that looks for your business name, domain and phone number on a reseller's website.
* Hooks for add-ons of your own.
* Updates come through cielocloud.org, free and without a license, until the plugin is listed on WordPress.org.

== Fonts ==

The fonts in assets/fonts are under the SIL Open Font License 1.1. Each font's license is next to it.
