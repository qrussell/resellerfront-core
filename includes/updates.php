<?php
/**
 * Updates until WordPress.org lists this plugin. The version for WordPress.org has neither this file nor cielo-license/, because WordPress.org brings the updates itself.
 * The store on cielocloud.org names the newest version and hands out the zip. ResellerFront is free: there is no license to enter, and nothing here asks for one.
 */
defined( 'ABSPATH' ) || exit;

/** The update check then sends only the minimum about this website: nobody could choose that here, without a License box. Another plugin with such a box keeps the choice made there. */
add_action( 'plugins_loaded', function () {
	if ( count( (array) ( $GLOBALS['cielo_license_sdk']['queue'] ?? array() ) ) < 2 ) {
		add_filter( 'default_option_cielo_license_report', function () {
			return 'minimum';
		} );
	}
}, 0 );
