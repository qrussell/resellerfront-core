<?php
/** Removes the data, but only when the owner chose that. */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/cielo-license/cielo-license.php'; // Not in the version for WordPress.org.
cielo_license_uninstall( 'resellerfront' ); // Not in the version for WordPress.org.

$wlrs_o = (array) get_option( 'wlrs', array() );
if ( empty( $wlrs_o['wipe'] ) ) {
	return;
}
global $wpdb;
foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('wlrs_request','wlrs_item','wlrs_tpl','wlrs_ask','wlrs_invoice','wlrs_site')" ) as $wlrs_id ) { // phpcs:ignore WordPress.DB
	wp_delete_post( (int) $wlrs_id, true );
}
register_taxonomy( 'wlrs_group', 'wlrs_item' );
foreach ( get_terms( array( 'taxonomy' => 'wlrs_group', 'hide_empty' => false, 'fields' => 'ids' ) ) as $wlrs_id ) {
	wp_delete_term( $wlrs_id, 'wlrs_group' );
}
wp_clear_scheduled_hook( 'wlrs_daily' );
foreach ( array( 'wlrs', 'wlrs_cards', 'wlrs_hosts', 'wlrs_sess' ) as $wlrs_k ) {
	delete_option( $wlrs_k );
}
