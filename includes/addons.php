<?php
/**
 * Add-ons are plugins of their own that bring more code. This file is how they find this one. docs/ADDON-API.md describes every hook.
 * Nothing here asks what an add-on costs or whether it is paid for.
 */
defined( 'ABSPATH' ) || exit;

const WLRS_API = 1; // Goes up when a documented hook or function changes in a way that breaks add-ons.

/** Before this, add-ons are loaded but can't rely on this plugin. wlrs_loaded passes the version of the API. */
add_action( 'plugins_loaded', function () {
	do_action( 'wlrs_loaded', WLRS_API );
}, 5 );

/**
 * An add-on registers itself on wlrs_loaded. Returns false when it can't work with this version, and tells the administrator why. Then the add-on must stay off.
 * $a: name, version, requires (lowest version of this plugin) and api.
 */
function wlrs_register_addon( $slug, $a ) {
	$a   = (array) $a + array( 'name' => $slug, 'version' => '', 'requires' => '', 'api' => 0 );
	$why = '';
	if ( '' !== $a['requires'] && version_compare( WLRS_VER, $a['requires'], '<' ) ) {
		/* translators: 1: name of an add-on, 2: version number, 3: version number */
		$why = sprintf( __( '%1$s is off. It needs ResellerFront %2$s or newer, and this is %3$s. Update ResellerFront.', 'resellerfront' ), $a['name'], $a['requires'], WLRS_VER );
	} elseif ( WLRS_API !== (int) $a['api'] ) {
		/* translators: 1: name of an add-on, 2: version number */
		$why = sprintf( __( '%1$s is off, because it was made for another version of ResellerFront than %2$s. Update both.', 'resellerfront' ), $a['name'], WLRS_VER );
	}
	if ( '' === $why ) {
		wlrs_addons( $slug, $a );
		return true;
	}
	add_action( 'admin_notices', function () use ( $why ) {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $why ) . '</p></div>';
		}
	} );
	return false;
}
/** The add-ons that are on. */
function wlrs_addons( $slug = '', $a = array() ) {
	static $all = array();
	if ( '' !== $slug ) {
		$all[ $slug ] = $a;
	}
	return $all;
}
function wlrs_addon_active( $slug ) {
	return isset( wlrs_addons()[ $slug ] );
}
