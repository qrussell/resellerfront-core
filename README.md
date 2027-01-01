# ResellerFront

A WordPress plugin for white label businesses. Every reseller gets a website with their own name, logo, colors, words and prices. Customers send requests there, and your business does the work without being named.

The plugin is a preview: 0.1.0-beta releases only.

## What it does

- **Reseller websites** made from page templates, with ready-made designs, at a name under your neutral domain, on a domain of the reseller's own, or under a path on your website.
- **Reseller portal** for pages, design, catalog, prices, articles, contact details and requests. A reseller sees only their own website.
- **Owner portal** at `/partner-portal/` for websites, requests, catalog, templates, articles and settings. No WordPress dashboard needed.
- **Requests** with steps, emails to the customer and the reseller, and an optional approval by the reseller.
- **Export** of requests, items and customers as CSV files.

It is free and complete by itself.

## Install

1. Download `resellerfront.zip` from the newest [release](https://github.com/qrussell/resellerfront-core/releases).
2. In WordPress, open Plugins > Add New > Upload Plugin and choose the file.
3. Open **Reseller websites** in the menu and choose a starting setup.

It needs WordPress 6.2 and PHP 7.4 or newer. New versions show up on the Plugins screen. [docs/SETUP.md](docs/SETUP.md) is the full setup guide, with web addresses, cPanel, Cloudflare and certificates. [readme.txt](readme.txt) says what the plugin sends to other servers.

An AI assistant can guide you through the setup: see [skills](skills/README.md).

## For developers

Other plugins can add features through the hooks in [docs/ADDON-API.md](docs/ADDON-API.md).

This repository gets one commit for each release. Development happens elsewhere, so please report problems and ideas as [issues](https://github.com/qrussell/resellerfront-core/issues) instead of pull requests.

## License

GPL-2.0-or-later.
