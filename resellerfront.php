<?php
/**
 * Plugin Name: ResellerFront
 * Description: Give every reseller their own branded website, made from your catalog, pages and request form. Your business stays out of sight.
 * Version: 0.1.0-beta.9
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Cielo Cloud Plugins
 * Author URI: https://cielocloud.org/
 * Update URI: https://cielocloud.org/resellerfront/
 * License: GPL-2.0-or-later
 * Text Domain: resellerfront
 */
defined( 'ABSPATH' ) || exit;

if ( defined( 'WLRS_VER' ) ) { // Still active under its earlier name. The data is shared, so activating this one switches the other off.
	register_activation_hook( __FILE__, function () {
		deactivate_plugins( 'white-label-reseller-sites/white-label-reseller-sites.php' );
	} );
	return;
}

const WLRS_VER  = '0.1.0-beta.9';
const WLRS_PATH = 'partner-site'; // Websites live under this path until a reseller domain is set up.
const WLRS_OWNER = 'partner-portal'; // The owner's portal, on the main website.
const WLRS_FILE = __FILE__;

require_once __DIR__ . '/cielo-license/cielo-license.php'; // Not in the version for WordPress.org.
cielo_license_register( __FILE__, array( 'option' => 'wlrs_updates', 'license_page' => false ) ); // Not in the version for WordPress.org.
require __DIR__ . '/includes/updates.php'; // Not in the version for WordPress.org.

foreach ( array( 'addons', 'setups', 'data', 'design', 'sections', 'help', 'blog', 'hosts', 'address', 'site', 'requests', 'auth', 'ui', 'editor', 'desk', 'owner', 'export', 'privacy' ) as $wlrs_f ) {
	require __DIR__ . '/includes/' . $wlrs_f . '.php';
}
unset( $wlrs_f );
if ( is_admin() ) {
	require __DIR__ . '/includes/admin.php';
}

/** All data sits in private post types. Nobody edits them in the dashboard: the two portals do that. */
add_action( 'init', function () {
	foreach ( array( 'wlrs_site' => __( 'Reseller websites', 'resellerfront' ), 'wlrs_tpl' => __( 'Page templates', 'resellerfront' ), 'wlrs_item' => __( 'Reseller catalog', 'resellerfront' ), 'wlrs_ask' => __( 'Catalog requests', 'resellerfront' ), 'wlrs_request' => __( 'Reseller requests', 'resellerfront' ) ) as $type => $name ) {
		register_post_type( $type, array( 'label' => $name, 'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'rewrite' => false, 'query_var' => false, 'can_export' => true, 'supports' => array( 'title' ), 'capability_type' => 'wlrs', 'map_meta_cap' => true ) );
	}
	register_taxonomy( 'wlrs_group', 'wlrs_item', array( 'label' => __( 'Catalog groups', 'resellerfront' ), 'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'rewrite' => false, 'query_var' => false ) );
}, 5 );

/** The daily task, for add-ons: they use the action wlrs_daily. */
add_action( 'init', function () {
	wp_next_scheduled( 'wlrs_daily' ) || wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wlrs_daily' );
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'wlrs_daily' );
} );
