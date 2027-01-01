---
name: resellerfront-setup
description: Use when someone installs, sets up or troubleshoots ResellerFront, the WordPress plugin for white label reseller websites. Covers the owner portal, reseller names and wildcard subdomains, cPanel, Cloudflare, certificates, resellers' own domains, email, the first reseller and add-ons.
---

# Set up ResellerFront

ResellerFront is a free WordPress plugin. Every reseller gets a website with their own name, logo and prices. Customers send requests there, and the business behind it stays out of sight. This skill is for version 0.1.0-beta.9. If the installed version is newer, its own screens and `docs/SETUP.md` in the plugin's repository win.

Words used here: the **owner** runs the business and the WordPress. A **reseller** has one website in it. The **owner portal** is at `/partner-portal/` on the main website. The **reseller portal** is at `/portal/` on a reseller's website.

## How to help

1. Find out who you help. An owner needs plain steps, one screen at a time, with the exact names of buttons. A developer wants commands and causes.
2. Ask only what you can't find out yourself: the domain of WordPress, the domain for the resellers, where its name servers are, and which hosting it is. Ask for these in one message.
3. Look before you change anything. Use the checks below, and say what you saw.
4. Go in the order of this skill. Most trouble comes from switching the names on before DNS, hosting and certificate are right.
5. After each part, test it and say what works, what doesn't, and what you could not test.

Rules:

- **Ask before** you change DNS, certificates, hosting or settings of a website that is in use. Say what changes, and how to go back. Make a backup first.
- Never use Delete on the plugin to update or repair it. Replace it with the new version.
- Never show, store or send keys, API tokens, sign-in links, `wp-config.php` or the Worker code. The Worker code holds a key.
- Change addresses in the owner portal, never in the database. Only the portal tests them.
- Don't switch off certificate checks, and don't tell people to click past a browser warning. The plugin refuses such names anyway.
- After a failed Let's Encrypt order, find the cause before another try, because it limits how often you can.
- Email only test addresses that belong to the person you help.

## 1. Choose the address

| Kind | Example | Needs |
|---|---|---|
| Path, works at once | `yourshop.com/partner-site/acme/` | Nothing. Shows the owner's domain |
| Name under a neutral domain, recommended | `acme.example.com` | A wildcard in DNS, at the hosting and in a certificate, once |
| Name under the website's own domain | `acme.yourshop.com` | The same, with the domain field left empty. Shows the owner's domain |
| One name or domain at a time | `acme-orders.com` | DNS, hosting and certificate for each |

For a neutral domain, WordPress goes at a name in front of it, such as `office.example.com`, and never at `example.com` itself. WordPress can't be in a folder. Starting with paths and changing later is fine, because old links lead to the new address.

## 2. Install

1. It needs WordPress 6.2, PHP 7.4, https, and email that arrives.
2. Plugins > Add New > Upload Plugin > `resellerfront.zip`, then activate. With WP-CLI: `wp plugin install resellerfront.zip --activate`.
3. Permalinks: anything except Plain. A red notice has the button **Switch on readable addresses**.
4. **Reseller websites** in the WordPress menu: enter who may use the owner portal, save, press **Open the portal**.
5. Choose the closest business: Products, Services, Software and hosting, Repairs, or Something else.

No sign-in email? **Make a sign-in link** on the same WordPress screen.

## 3. Names for all resellers

Look first:

```bash
dig +short NS example.com                  # who runs the DNS. Records go there and nowhere else
dig +short A check123.example.com          # the wildcard. 104.x or 172.64-71.x usually means Cloudflare's proxy
dig +short AAAA check123.example.com       # should be empty, unless the server or Cloudflare answers there
curl -sSI https://check123.example.com/    # certificate errors show here
```

**DNS:** A records for `*` and `@` to the server's IP address. For `acme.shops.example.com`, the name is `*.shops`. Names with their own record don't follow the wildcard.

**Hosting:** the server must send every name to this WordPress. In cPanel: Domains > Create A New Domain > `*.example.com`, not shared with another domain, with **the same folder as WordPress**. This is needed as well as the DNS record. cPanel accepts a wildcard only in front of a domain on the same account. Otherwise it says "must have a valid TLD label".

**Certificate:** it must cover `*.example.com` and `example.com`. A wildcard covers one level only. Choose by where the DNS is:

- **DNS on the cPanel server:** AutoSSL, with Let's Encrypt as the provider in WHM. With DNS elsewhere, AutoSSL can't make wildcards.
- **Cloudflare, one level (`acme.example.com`):** proxy on, a Cloudflare Origin CA certificate for both names installed in cPanel, and SSL/TLS set to Full (strict). An Origin CA certificate is refused as soon as the proxy is off.
- **Cloudflare, two levels (`acme.shops.example.com`):** the free Cloudflare certificate doesn't cover it. Use proxy off ("DNS only") with Let's Encrypt, or a paid Advanced Certificate with the proxy on. Proxy off makes the server's IP address public.
- **Anywhere else:** Let's Encrypt with a DNS check.

Let's Encrypt with acme.sh, renewed by itself. The token may only edit the DNS of this zone:

```bash
export CF_Token='...' CF_Zone_ID='...'
acme.sh --issue --server letsencrypt --dns dns_cf -d '*.example.com'
acme.sh --deploy -d '*.example.com' --deploy-hook cpanel_uapi
```

Keep the wildcard in a certificate of its own, because the cPanel hook installs a renewed one for its first domain only. The person types the token on the server, not in the chat.

By hand, without access to the DNS service:

```bash
acme.sh --issue --server letsencrypt --dns -d '*.example.com' --yes-I-know-dns-manual-mode-enough-go-ahead-please
# Add the TXT record it shows, wait until dig +short TXT _acme-challenge.example.com has it, then:
acme.sh --renew --server letsencrypt -d '*.example.com' --yes-I-know-dns-manual-mode-enough-go-ahead-please
acme.sh --deploy -d '*.example.com' --deploy-hook cpanel_uapi
```

Warn the person: this doesn't renew by itself. It ends after 90 days or less, and then every reseller's website stops opening.

**Switch on:** owner portal > Settings > Addresses and privacy. Enter the neutral domain, or leave it empty for the website's own domain. Tick "Give each website the address ..." and save. The plugin opens a made-up name and goes on only if this WordPress answers with a valid certificate. If it refuses, nothing has changed.

Afterwards websites move from their paths to their names, and old links lead there. Websites at their own domain, the main website and the owner portal stay. Resellers sign in once more. Open every live website once. Taking the tick away goes back.

Afterwards check two things:

- `curl -sI http://acme.example.com/` with a reseller's name leads to `https://`. If it doesn't, the WordPress address still starts with `http://`.
- A name that no reseller has shows "Page not found". Before switching on with the domain field empty, ask whether the main website uses names in front of its own domain, such as `de.yourshop.com` for a language. Those need the hook `wlrs_other_hosts`, or they show "Page not found" too. Names such as `www` and `mail` are left alone.

**No wildcard at the hosting?** Add names one at a time (part 4), or use the Cloudflare Worker from the same screen: proxied AAAA records for `@` and `*` with the value `100::`, and the routes `example.com/*` and `*.example.com/*`. Resellers then can't connect a domain, only forward one.

## 4. A reseller's own domain, or one name at a time

1. DNS: an A record to the server, and no AAAA record. For a whole domain, also `www`.
2. cPanel: Domains > Create A New Domain, with the same folder as WordPress.
3. SSL/TLS Status > Run AutoSSL, and wait for it.
4. Owner portal > the website > Address and access > "Their own domain", then save. If the reseller began it, press **Test it and switch it on** there instead.

Resellers begin at **Web address** in their portal:

- **Forward it:** permanent (301), without masking. The owner has nothing to do.
- **Connect it:** they add the A record and press "Check it". The owner gets an email and does steps 2 to 4. Behind Cloudflare's proxy the check can't see the server, so the reseller compares the record and presses "Ask us to add it".

If the page offers no "Connect it", fill in Settings > Addresses and privacy > "IP address for resellers' own domains".

## 5. Email and privacy

- Settings > Addresses and privacy: set "Send customer emails from" to an address at the neutral domain. The mail service must allow it, with SPF and DKIM records where the DNS is.
- Fill in the words that must never show on resellers' websites: business name, phone number, domain, email address.
- The plugin can't hide return labels, text in pictures or server names in email headers. Say so.

## 6. The first reseller

1. Owner portal > **Create a website**: name, email, design, pages.
2. Check pages, catalog and contact details. Read the **Privacy check** under Address and access.
3. **Publish the website**, then **Email a sign-in link**.
4. In a private window, send a test request. Check all three emails, and the request in both portals.

It is done when a visitor can open the website without a certificate warning, a test request arrives, and the reseller can sign in. Also tell the person who renews the certificate and when, and that backups must be kept away from the server.

## When something is wrong

| Message or sign | Look at |
|---|---|
| "The security certificate does not cover" | Level of the name, proxy off with an Origin CA certificate, AutoSSL not done: `curl -sSI` shows it |
| "The server could not open" | `dig` from outside, then `curl` on the server itself. Some servers can't open their own public address |
| "opens something else than this WordPress" | The name is missing at the hosting, has another folder, or is redirected. On a shared server another customer's website opens |
| "WordPress has to be at the top of its domain" | The address of WordPress has a folder in it |
| "This name is kept for email or the server" | `www`, `mail`, `admin`, `test` and others are reserved |
| Endless redirects | Cloudflare's SSL mode must be Full (strict), not Flexible |
| "Not found" everywhere | Permalinks are Plain, or must be saved once more |
| Old or wrong pages | Leave `/partner-site/`, `/partner-portal/` and the reseller addresses out of page caching |
| No email | Test WordPress's own email first. A failed email leaves no message in the portal |

## For developers

- Settings: the option `wlrs`. Read one value with `wp option pluck wlrs domain`, and never print all options, because add-ons may keep keys there.
- Records: private post types starting with `wlrs_`.
- On a local computer use the path `/partner-site/NAME/`. Names need a wildcard in a local resolver, because WordPress opens a made-up name itself.
- Add-ons are plugins of their own. Use only the hooks and functions in `docs/ADDON-API.md`, start on `wlrs_loaded` with `wlrs_register_addon()`, and never change ResellerFront's files. An add-on's own readme says how to set it up. Install or update ResellerFront first, then the add-on.

## What is proven

On a real cPanel server with DNS at Cloudflare: install, requests, both portals, single names added in cPanel, a name connected by a reseller, a page cache, and names in front of the website's own domain with a wildcard in cPanel and a Let's Encrypt certificate made by hand. Not tried there yet: a separate neutral domain, AutoSSL wildcards, Origin CA certificates, acme.sh's cPanel hook and automatic renewal, the Worker, and forwarding a real domain. Treat those steps as documented by their makers, and test the result.
