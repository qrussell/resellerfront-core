# Setting up ResellerFront

For ResellerFront 0.1.0-beta.9. It takes you from a new WordPress to the first live reseller website, and explains the web addresses, which need the most care.

In the examples, `example.com` is the neutral domain for the resellers' websites, `office.example.com` is where WordPress itself runs, `203.0.113.10` is the server, and `acme` is a reseller. Replace them with your own.

[What has been tried](#what-has-been-tried) says which ways ran on a real server and which did not.

## 1. Choose the kind of address

Every reseller website gets an address. You can begin with the first kind and change later: old links keep leading to the website.

| Kind | Looks like | What it needs | Shows your domain |
|---|---|---|---|
| A path, from the start | `yourshop.com/partner-site/acme/` | Nothing | Yes |
| A name under a neutral domain | `acme.example.com` | A wildcard in DNS, at the hosting and in a certificate, once | No |
| A name under your website's domain | `acme.yourshop.com` | The same | Yes |
| One domain or name at a time | `acme-orders.com` | DNS, hosting and certificate for each one | No |

**Recommended for most businesses: a neutral domain.** Register one that doesn't name your business, with registration privacy. Install WordPress at a name in front of it, such as `office.example.com`. Then `example.com` itself shows only a plain page, and every other name can be a reseller.

- WordPress must be at the top of its domain or name, not in a folder.
- WordPress can't be at the neutral domain itself. The settings refuse its own address there.
- A name under your website's domain needs no entry in the domain field. Leave it empty.

## 2. Before you install

- WordPress 6.2 or newer and PHP 7.4 or newer.
- An `https` address with a working certificate.
- WordPress can send email. Both portals sign people in with a link by email. Test it first, because a failed email leaves no message in the portal.
- A backup, if the website is in use already.

## 3. Install

1. Under Plugins > Add New > Upload Plugin, choose `resellerfront.zip` and activate it.
2. If a red notice says "ResellerFront needs one more step", press **Switch on readable addresses**. Any permalink structure works except Plain.
3. Open **Reseller websites** in the WordPress menu. Enter the email addresses of the people who may use the owner portal, and save. They need no WordPress account.
4. Press **Open the portal**. Its address is `/partner-portal/` on your website.
5. Choose what your business does: Products, Services, Software and hosting, Repairs, or Something else. This fills in the words, the request form, the steps and the page templates. All of it can be changed.

If a sign-in email doesn't arrive, **Make a sign-in link** on the WordPress screen gets that person in.

## 4. Give every reseller a name: `acme.example.com`

You do this once. After that, a new reseller needs no change in DNS, at the hosting or in the certificate.

Four things have to be right, in this order. The wildcard in DNS and the one at the hosting are different things, and you need both.

### 4.1 DNS

Add the records where the domain's name servers are. If they are at Cloudflare, add them there, and not in cPanel's Zone Editor, which then has no effect.

| Type | Name | Value |
|---|---|---|
| A | `*` | `203.0.113.10` |
| A | `@` | `203.0.113.10` |

- If the resellers' names go in front of a longer name, such as `acme.shops.example.com`, the record's name is `*.shops`.
- Delete AAAA records for these names, unless the server really answers there.
- A record for one name, such as `mail`, counts more than the wildcard. Names that have their own record keep it, and a reseller can't use them unless they point to this server too.
- At Cloudflare, 4.3 decides whether the proxy is on (orange cloud) or off ("DNS only").

### 4.2 The hosting

The server has to send every name to this WordPress. In cPanel:

1. Open Domains > Create A New Domain.
2. Enter `*.example.com`.
3. Switch off "Share document root", if it is shown, and enter **the same folder as WordPress**, for example `public_html`.
4. Do the same for `example.com`, if it isn't on the account yet.

cPanel accepts a wildcard only in front of a domain that belongs to the same account. For another domain it says that it "must have a valid TLD label". Make the neutral domain the account's main domain or add it first, or use [one name at a time](#5-one-name-at-a-time).

On other hosting, ask for: "Please send `example.com` and all names `*.example.com` to the folder of this WordPress, without a redirect." If the hosting can't do it, see [A Cloudflare Worker](#a-cloudflare-worker-when-the-hosting-has-no-wildcards).

### 4.3 The certificate

It has to cover `*.example.com` and `example.com`. **ResellerFront opens a made-up name over https and doesn't switch the names on while the certificate is wrong.** Clicking past a browser warning doesn't help.

A wildcard covers exactly one level: `*.example.com` covers `acme.example.com`, but not `acme.shops.example.com`.

| Your situation | What to use | Renews by itself |
|---|---|---|
| DNS runs on the cPanel server | AutoSSL with the Let's Encrypt provider | Yes |
| DNS at Cloudflare, names directly in front of the domain | Proxy on, and a Cloudflare Origin CA certificate in cPanel | Yes for visitors. The Origin CA one lasts up to 15 years |
| DNS at Cloudflare, names one level deeper | Proxy off and Let's Encrypt with DNS, or a paid Advanced Certificate at Cloudflare | See below |
| DNS somewhere else | Let's Encrypt with DNS | Only with access to the DNS service |

**AutoSSL.** In WHM, the server's administrator chooses Let's Encrypt under Manage AutoSSL. In cPanel, run SSL/TLS Status > Run AutoSSL. AutoSSL [can't make a wildcard certificate](https://docs.cpanel.net/knowledge-base/third-party/the-lets-encrypt-plugin/) when the DNS is somewhere else, also not when you add its record by hand.

**Cloudflare with the proxy on.** Its free certificate [covers the domain and one level of names](https://developers.cloudflare.com/ssl/edge-certificates/universal-ssl/limitations/).

1. In Cloudflare, switch the proxy on for `*` and `@`.
2. Under SSL/TLS > Origin Server, create a certificate for `example.com` and `*.example.com`. Copy the key right away, because it is shown once.
3. In cPanel, install both under SSL/TLS > Manage SSL sites, for `example.com` and for `*.example.com`.
4. In Cloudflare, set SSL/TLS to **Full (strict)**. "Flexible" causes endless redirects.

An Origin CA certificate works only behind the proxy. With the proxy off, browsers and ResellerFront's check refuse it.

**Let's Encrypt with DNS, renewed by itself.** With SSH and a DNS service that [acme.sh](https://github.com/acmesh-official/acme.sh/wiki/dnsapi) can change. For Cloudflare, make an API token that may only edit the DNS of this one zone:

```bash
export CF_Token='...' CF_Zone_ID='...'
acme.sh --issue --server letsencrypt --dns dns_cf -d '*.example.com'
acme.sh --deploy -d '*.example.com' --deploy-hook cpanel_uapi
```

Let AutoSSL make the one for `example.com`. Don't put both into one certificate: when it renews, the [cPanel hook](https://github.com/acmesh-official/acme.sh/wiki/deployhooks) installs it for the first domain only. The token stays on the server so that the renewal works, so protect the account.

**Let's Encrypt with DNS, by hand.** For a test, or when nobody can give access to the DNS:

```bash
acme.sh --issue --server letsencrypt --dns -d '*.example.com' \
  --yes-I-know-dns-manual-mode-enough-go-ahead-please
```

It answers with a TXT record. Add it in DNS as `_acme-challenge`, or `_acme-challenge.shops` for `*.shops.example.com`. Wait until `dig +short TXT _acme-challenge.example.com` shows it, then:

```bash
acme.sh --renew --server letsencrypt -d '*.example.com' \
  --yes-I-know-dns-manual-mode-enough-go-ahead-please
acme.sh --deploy -d '*.example.com' --deploy-hook cpanel_uapi
```

This one **ends after 90 days or less and doesn't renew by itself**. Every renewal needs a new TXT record. Put it in your calendar, because all resellers' websites stop opening on the same day. Don't try again and again after an error: Let's Encrypt limits how often you can.

### 4.4 Check it, then switch the names on

On any computer, with a name nobody uses:

```bash
dig +short A check123.example.com       # the server, or Cloudflare's addresses when the proxy is on
curl -sS -o /dev/null -w '%{http_code}\n' https://check123.example.com/
```

`curl` must not complain about the certificate. Any status is fine here, also 404.

Then in the owner portal, under **Settings > Addresses and privacy**:

1. Enter `example.com` under "Neutral domain for resellers' websites". Leave it empty to use your website's own domain.
2. Tick "Give each website the address name.example.com" and save.

ResellerFront opens a made-up name, and the neutral domain itself when WordPress isn't at a name in front of it. The names go on only if both lead to this WordPress. If not, nothing changes, and the message says what is wrong.

What changes for websites you have already:

- Websites at a path move to their names. Links to the path lead to the new address.
- Websites at their own domain stay where they are.
- Your main website and the owner portal stay where they are.
- Resellers sign in once more at the new address.
- A name that has its own DNS record or its own entry at the hosting may open something else. Open every live website once.

### What visitors see afterwards

- **`http://` leads to `https://`** on resellers' websites and in the portals, when your WordPress address starts with `https://`. Check it with `curl -sI http://acme.example.com/`, with a reseller's name: the answer leads to `https://`.
- **A name that no reseller has shows "Page not found".** Names such as `www` and `mail` are left alone. Does your main website use a name in front of its own domain, such as `de.yourshop.com` for a language? With the domain field empty, a developer has to list it with the hook `wlrs_other_hosts`, or it shows "Page not found" too.

To go back, take the tick away and save. Changing the neutral domain later breaks links to names under the old one.

## 5. One name at a time

For hosting without wildcards, and for a reseller's own domain. For each one:

1. **DNS:** an A record to the server. For a whole domain, also `www`.
2. **Hosting:** in cPanel, Domains > Create A New Domain, with the same folder as WordPress. Your plan may limit how many you can add.
3. **Certificate:** SSL/TLS Status > Run AutoSSL. It often takes less than an hour.
4. **ResellerFront:** open the website in the owner portal, go to **Address and access**, enter it under "Their own domain", and save. Saving tests it.

A name such as `acme.yourshop.com` can go in the same field. This doesn't need the setting in 4.4.

### Resellers can begin this themselves

In the reseller's portal, **Web address** offers three ways:

| Way | What the reseller does | What you do |
|---|---|---|
| Their name with you | Types a new name | Nothing |
| Forward a domain | Sets up forwarding where they bought the domain: permanent (301), without masking | Nothing |
| Connect a domain | Adds an A record with the value the page shows, then presses "Check it" | You get an email. Do steps 2 and 3 above, then press **Test it and switch it on** under Address and access |

- The page shows the address under Settings > Addresses and privacy > "IP address for resellers' own domains". Fill it in when the server is behind a proxy or has a private address. Without one, resellers can only forward.
- A domain behind Cloudflare's proxy hides where it points. The page asks the reseller to compare the A record, and then to press "Ask us to add it".
- If a domain opens on your server already, only you can connect it. This stops one reseller from taking another's domain.
- The last six earlier addresses keep leading to the website, as long as they still point to the server.
- To keep addresses in your own hands, take the tick away from "Their web address" under Settings > General.

## A Cloudflare Worker, when the hosting has no wildcards

Settings > Addresses and privacy has the code under "If your hosting can't point the domain here". The neutral domain has to be at Cloudflare.

1. Enter the neutral domain and save without the tick.
2. In Cloudflare, add AAAA records for `@` and `*` with the value `100::` and the proxy on.
3. Create a Worker with the code, and give it the routes `example.com/*` and `*.example.com/*`.
4. Tick the names and save.

The code holds a key. Keep it out of emails, chats and public places. Resellers can forward a domain in this setup, but not connect one.

## 6. Email

- Set the address that customers' emails come from under Settings > Addresses and privacy > "Send customer emails from", such as `requests@example.com`. Without it, they come from your own address and show who you are.
- Your mail service must be allowed to send for that domain. Add its SPF and DKIM records. In cPanel, Email Deliverability shows them. Add them where the domain's DNS is.
- Send a test request and look at the customer's email, in the inbox and in the spam folder.

## 7. The first reseller

1. In the owner portal, press **Create a website**. Enter the reseller's name and email, and choose a design and pages.
2. Look at the pages, catalog and contact details. Nobody else can open the website yet.
3. Under **Address and access**, read the **Privacy check**. It looks for your business name, domain, phone number and the other words in Settings. It can't read pictures, return labels or the server names inside emails.
4. Press **Publish the website**.
5. Under "Send them their portal", press **Email a sign-in link**. Their portal is at `/portal/` on their website.
6. Open the website in a private window and send a request. Check the emails to you, the reseller and the customer, and the request in both portals.

## 8. Keep it running

- **Page caching:** ResellerFront switches it off for its own pages. If your caching plugin or hosting ignores that, leave out `/partner-site/`, `/partner-portal/` and all reseller addresses.
- **Certificates:** check when the wildcard one ends, and who renews it.
- **Backups:** daily, files and database, and a copy away from the server. All resellers depend on this one WordPress.
- **Updates:** replace the plugin with the new version, and never use Delete for that. Deleting erases all data if the tick for it is set on the WordPress screen.
- **Moving WordPress:** keep the salts in `wp-config.php`. The key in the Worker's code is made from them.

## When something is wrong

| You see | Why | What to do |
|---|---|---|
| "The security certificate does not cover ..." | No certificate for that level of names, an Origin CA one with the proxy off, or AutoSSL isn't done | 4.3 |
| "The server could not open ... The domain may not point here yet" | No DNS record yet, a wrong one, or the server can't open its own public address | Look it up with `dig`. If it is right, run `curl` on the server itself and ask the hosting |
| "... opens something else than this WordPress" | The name isn't at the hosting, has another folder, or something redirects it | 4.2. On a shared server, an unknown name opens somebody else's website |
| "WordPress has to be at the top of its domain, not in a folder" | The WordPress address has a path | Move WordPress to a name of its own |
| cPanel: "must have a valid TLD label" | The wildcard is in front of a domain that isn't on this account | 4.2 |
| Endless redirects | Cloudflare is set to "Flexible" | Full (strict) |
| "Not found" on every page | Permalinks are Plain, or the server doesn't send addresses to WordPress | Settings > Permalinks, save once |
| "This name is kept for email or the server" | Names such as `www`, `mail`, `admin` and `test`, and the name WordPress is at, are reserved | Another name |
| No sign-in email | WordPress can't send, or the address isn't on the list | "Make a sign-in link" on the WordPress screen, then repair email |
| A name opens at `http://` without going to https | The WordPress address starts with `http://` | Settings > General in WordPress: change both addresses to `https://`, once the certificate works |
| A language or other part of your main website shows "Page not found" after switching the names on | It is at a name in front of your own domain | [What visitors see afterwards](#what-visitors-see-afterwards) |
| A connected domain still opens the old website | DNS changes can take up to a day, or an AAAA record is left | Delete the AAAA record, wait, check again |

## What has been tried

Tried on a real cPanel server with DNS at Cloudflare, up to January 1, 2027:

| | Result |
|---|---|
| Install, setup, requests, both portals, and a page cache | Works |
| One name at a time, each added in cPanel, behind Cloudflare's proxy | Works |
| A reseller connecting a name from the Web address page | Works |
| cPanel refusing a wildcard for a domain of another account | Seen |
| A wildcard record with the proxy off, a wildcard in cPanel, and a Let's Encrypt certificate made by hand | Works. A new reseller opened at a new name with nothing added in cPanel for it. Websites at a path moved to names, and the old addresses led there. The main website, the owner portal and a name added earlier stayed as they were |

That certificate was installed with cPanel's own tools, not with acme.sh's cPanel hook.

Not tried on a real server yet: a separate neutral domain, AutoSSL wildcards, Cloudflare Origin CA certificates, the cPanel hook and automatic renewal of acme.sh, the Cloudflare Worker, forwarding with a real domain, a domain with DNS outside Cloudflare, and the button that switches on readable addresses. The automatic tests cover the plugin's part of forwarding and the button. The rest follows the documentation of cPanel, Cloudflare and acme.sh.

## For developers

- Settings are in the option `wlrs`. Read single values, for example `wp option pluck wlrs domain`. Change addresses in the portal, never in the database, because only the portal tests them.
- Websites, templates, catalog items and requests are private post types whose names start with `wlrs_`.
- On your own computer, the path `/partner-site/NAME/` works without DNS. Names need a local resolver for a wildcard, because WordPress itself opens a made-up name.
- To add features, use the hooks in [ADDON-API.md](ADDON-API.md). `wlrs_setups` adds a starting setup, and `wlrs_owner_cap` changes who gets into the owner portal from WordPress.

An AI assistant can guide you through all of this with the [setup skill](../skills/resellerfront-setup/SKILL.md).
