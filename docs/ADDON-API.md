# ResellerFront add-on API

Features that only some businesses need are plugins of their own. They bring their own code and connect to ResellerFront through the hooks below.

This page is the contract. A test fails when a hook or function listed here is missing in the code, and when the code has a hook that isn't listed.

## Rules

- ResellerFront is complete without an add-on, and knows nothing about what one brings.
- `WLRS_API` (now **1**) goes up only when something below is renamed, removed or gets other arguments. Adding a hook keeps the number.
- Names: plugin folder `resellerfront-<feature>`, functions and own hooks `wlrs_<addon>_`, text domain like the folder.
- An add-on may keep data on ResellerFront's records, in post meta of its own. Settings go into the option `wlrs` with `wlrs_opt_set()`, and fields of a website into the website object. ResellerFront keeps fields it doesn't know when it saves a website.
- Switching an add-on off must leave websites and requests usable, and its data in place.

## Starting

```php
/*
 * Plugin Name: ResellerFront Example
 * Requires Plugins: resellerfront
 */
add_action( 'wlrs_loaded', function () {
	if ( ! wlrs_register_addon( 'resellerfront-example', array(
		'name'     => 'ResellerFront Example',
		'version'  => '0.1.0',
		'requires' => '0.1.0-beta.9', // The oldest ResellerFront it works with.
		'api'      => 1,              // The WLRS_API it was made for.
	) ) ) {
		return; // ResellerFront tells the administrator why.
	}
	require __DIR__ . '/includes/example.php';
} );
```

`wlrs_loaded` fires on `plugins_loaded` with priority 5. `wlrs_register_addon()` returns false when this ResellerFront is older than `requires` or has another API version.

## What the arguments are

| Name | What |
|---|---|
| `$s` | A website: an object with `id`, `name`, `slug`, `live` and the fields of `wlrs_site_defaults()` |
| `$q` | A request: an object with `id`, `number`, `site`, `status`, `ok`, `items`, `names`, `view` and more |
| `$i` | An item of the catalog |
| `$me` | Who is signed in: `owner` (true or false), `site`, `email`, `key` |
| `$x` | The path of the screen, split at the slashes |
| `$in` | What was posted, without slashes added, or an empty array. The sign-in and the form key are checked already |
| `$html` | HTML so far, to add to. An add-on escapes what it adds |
| `$bad` | What is wrong, as a sentence for the person, or an empty string |

An action that says "may end the request" shows a screen with `wlrs_ui()` or goes on with `wlrs_go()`, which both end it. When it doesn't, ResellerFront goes on.

## Hooks for everything

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_loaded` | action | `$api` | ResellerFront is loaded |
| `wlrs_setting_defaults` | filter | `$defaults` | Settings of an add-on and their standard values |
| `wlrs_site_defaults` | filter | `$defaults` | Fields of a website and their standard values |
| `wlrs_page_files` | filter | `$files, $part, $kind` | Styles and scripts: handle and address. `$part` is `portal` or `site`, `$kind` is `css` or `js`. Use `wlrs_asset( $file, $plugin_file )` for the address |
| `wlrs_form_origins` | filter | `$list` | Other websites that forms of the portals may lead to |
| `wlrs_messages` | filter | `$messages` | Messages after saving, for `?ok=` in the address |
| `wlrs_setups` | filter | `$setups` | Starting setups |
| `wlrs_setup_done` | action | `$key` | The owner chose a starting setup |
| `wlrs_section_types` | filter | `$types` | Kinds of sections for pages |
| `wlrs_hosts` | filter | `$hosts` | Addresses of the websites |
| `wlrs_other_hosts` | filter | `$hosts` | Names in front of the website's own domain that aren't for resellers and stay with WordPress, such as `de.example.com` for a language |
| `wlrs_dns` | filter | `null, $domain` | Another way to look up a domain |
| `wlrs_owner_cap` | filter | `$capability` | Which WordPress users get into the owner's portal without an email |
| `wlrs_admin_screen` | action | | The end of the screen in the dashboard |

There is also the daily task `wlrs_daily`, an action without arguments that WordPress runs once a day.

## Both portals

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_portal_menu` | filter | `$menu, $me` | Entries of the menu: path and name |
| `wlrs_portal_counts` | filter | `$counts, $me` | Numbers next to them, by path |
| `wlrs_portal_top` | filter | `$html, $me, $tab` | A line above the screen |
| `wlrs_request_boxes` | filter | `$html, $place, $me, $q, $s` | Boxes on a request. `$place`: `reseller`, or `left` and `right` in the owner's portal |
| `wlrs_pay_fields` | filter | `$html, $s, $in` | Fields for how customers pay the reseller. An empty string leaves the part out |
| `wlrs_pay_save` | filter | `$bad, $s, $in` | Reads those fields into `$s` |
| `wlrs_offer_top` | filter | `$html, $me, $s` | The top of a website's catalog screen |
| `wlrs_offer_fields` | filter | `$html, $me, $s` | Fields after the usual price there |
| `wlrs_offer_item_note` | filter | `$text, $i, $me, $s` | A short note next to an item there |
| `wlrs_offer_save` | filter | `$bad, $s, $in` | Checks that screen before it is saved |

## The reseller's portal

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_reseller_route` | action | `$me, $s, $x, $in` | Screens of an add-on. May end the request |
| `wlrs_reseller_request_post` | action | `$me, $s, $q, $in` | Forms on a request. May end the request |
| `wlrs_reseller_did` | action | `$s, $what` | The reseller saved a part of their website: `design`, `pages`, `catalog`, `details` or `address` |

## The owner's portal

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_owner_open_page` | action | `$x` | Pages without a sign-in. May end the request |
| `wlrs_owner_route` | action | `$me, $x, $in` | Screens of an add-on. May end the request |
| `wlrs_websites_top` | filter | `$html, $me` | The top of the list of websites |
| `wlrs_pending` | filter | `$state, $s` | For a website that isn't live: a state while an add-on is still preparing it. It then isn't in the list with the others |
| `wlrs_websites_pending` | filter | `$html, $list, $me` | Shows those websites |
| `wlrs_site_tabs` | filter | `$tabs, $s` | Tabs of a website: path and name |
| `wlrs_owner_site_route` | action | `$me, $s, $path, $in` | Their screens. May end the request |
| `wlrs_site_new_fields` | filter | `$html, $in` | Fields for a new website |
| `wlrs_site_new_problem` | filter | `$bad, $in, $emails` | Refuses a new website |
| `wlrs_site_new_set` | filter | `$fields, $in, $emails` | Fields of the website to fill in |
| `wlrs_site_new` | action | `$id, $in, $emails` | The website was made. May end the request |
| `wlrs_publish_at` | filter | `$url, $s` | A screen of an add-on that publishes this website instead |
| `wlrs_access_saved` | action | `$s, $old` | Address and access were saved |
| `wlrs_owner_request_post` | filter | `$in, $me, $q, $s` | Forms of an add-on on a request. Returns an empty array when it was one of its own |
| `wlrs_reseller_approves` | filter | `$yes, $q, $s` | Shows the reseller's approval on a request |
| `wlrs_item_fields` | filter | `$html, $i, $in` | Fields of an item |
| `wlrs_item_problem` | filter | `$bad, $in` | Checks them |
| `wlrs_item_saved` | action | `$id, $in` | Saves them |
| `wlrs_settings_tabs` | filter | `$tabs` | Tabs of the settings: key and name |
| `wlrs_settings_form` | filter | `$html, $tab, $in` | The fields of such a tab |
| `wlrs_settings_save` | filter | `$bad, $tab, $in` | Saves them |
| `wlrs_settings_end` | filter | `$html, $tab` | Below the form of any tab |

## Requests

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_form_note` | filter | `$text, $s` | A sentence above the button of the form |
| `wlrs_request_new` | action | `$s, $id, $rows` | A customer sent the form. `$rows`: item id and how many, for each row |
| `wlrs_request_changed` | action | `$q` | It was approved, or the owner saved it |
| `wlrs_request_stop` | action | `$id` | It was cancelled or is about to be deleted |
| `wlrs_hold` | filter | `$why, $q, $s` | What the work waits for, as a key, or an empty string. ResellerFront's own is `ok`: not approved yet |
| `wlrs_hold_names` | filter | `$names` | The words for those keys |
| `wlrs_approve_why` | filter | `$why, $q, $s` | Why a request can't be approved now, or an empty string |

## Websites and customers' pages

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_dispatch` | action | `$s, $path` | Any page of a website, before ResellerFront's own. May end the request |
| `wlrs_private_page` | action | `$s, $x, $post` | Pages that open with a private link, also while the website is offline. May end the request |
| `wlrs_offered_item` | filter | `$i, $s` | An item as this website offers it |
| `wlrs_price_shown` | filter | `$text, $s` | A price as visitors see it |
| `wlrs_track_view` | filter | `$view, $s, $q` | The customer's page of a request: `title`, `text`, `top` and `more` (HTML), `wait` (say that the work starts after approval), `pay` (address of the button) |
| `wlrs_public_words` | filter | `$text, $s` | More text that customers see, for the check that looks for the owner's name |

## Records

| Hook | Type | Arguments | What for |
|---|---|---|---|
| `wlrs_export_files` | filter | `$files` | Files of the export: key, name and explanation |
| `wlrs_export_rows` | filter | `$rows, $file, $since` | The rows of such a file, column names first |
| `wlrs_export_request_columns` | filter | `$columns` | Columns of the file of requests |
| `wlrs_export_request` | filter | `$row, $q` | One row of it, by column |
| `wlrs_privacy_request` | filter | `$data, $q` | What the privacy export says about a request. It goes to the customer |
| `wlrs_privacy_keep` | filter | `$keep, $q` | Keep a request without the person instead of deleting it, because the accounts need it |

## Functions

Besides the ones above, these stay as they are: `wlrs_opt`, `wlrs_opt_set`, `wlrs_site`, `wlrs_sites`, `wlrs_site_save`, `wlrs_site_make`, `wlrs_site_defaults`, `wlrs_site_head`, `wlrs_site_by_name`, `wlrs_items`, `wlrs_item`, `wlrs_request`, `wlrs_request_store`, `wlrs_statuses`, `wlrs_status_name`, `wlrs_ended`, `wlrs_hold`, `wlrs_hold_name`, `wlrs_by_token`, `wlrs_cents`, `wlrs_pay_url`, `wlrs_pay_fields`, `wlrs_pay_in_post`, `wlrs_put`, `wlrs_get`, `wlrs_mail`, `wlrs_limit`, `wlrs_ip`, `wlrs_url`, `wlrs_owner_url`, `wlrs_to`, `wlrs_address`, `wlrs_peek_url`, `wlrs_link_new`, `wlrs_go`, `wlrs_send`, `wlrs_missing`, `wlrs_bare`, `wlrs_ui`, `wlrs_key`, `wlrs_h1`, `wlrs_a`, `wlrs_in`, `wlrs_save_btn`, `wlrs_copy`, `wlrs_md`, `wlrs_line`, `wlrs_lines`, `wlrs_link`, `wlrs_emails`, `wlrs_contact`, `wlrs_fill`, `wlrs_traces`, `wlrs_asset`, `wlrs_name_tidy`, `wlrs_name_ok`, `wlrs_address_problem`, `wlrs_hosts_build`, `wlrs_page_with`, `wlrs_button_code`, `wlrs_other`, `wlrs_export_customer`, `wlrs_register_addon`, `wlrs_addons`, `wlrs_addon_active`.
