<?php
/** The one screen in the dashboard: who may use the owner's portal, and a way in when email doesn't work. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( __( 'Reseller websites', 'resellerfront' ), __( 'Reseller websites', 'resellerfront' ), 'manage_options', 'wlrs', 'wlrs_admin_screen', 'dashicons-networking', 26 );
} );
add_action( 'admin_post_wlrs', function () {
	check_admin_referer( 'wlrs' );
	current_user_can( 'manage_options' ) || wp_die( '', 403 );
	$in = wp_unslash( $_POST );
	wlrs_opt_set( array( 'managers' => wlrs_emails( $in['managers'] ?? '' ), 'wipe' => empty( $in['wipe'] ) ? '' : '1' ) );
	$to = is_string( $in['link'] ?? '' ) ? $in['link'] ?? '' : '';
	if ( in_array( $to, wlrs_managers(), true ) ) {
		set_transient( 'wlrs_show_' . get_current_user_id(), array( $to, wlrs_link_new( null, $to, DAY_IN_SECONDS / 60 ) ), 5 * MINUTE_IN_SECONDS );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=wlrs&saved=1' ) );
	exit;
} );
/**
 * A new WordPress has Plain permalinks. Many servers then answer "Not found" for every page of ours before WordPress runs.
 * The notice shows on every screen of the dashboard, because nothing works until this is done.
 */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$done = isset( $_GET['wlrs_links'] ) ? ( 'ok' === $_GET['wlrs_links'] ? 'ok' : 'bad' ) : ''; // phpcs:ignore -- picks a message, nothing more.
	if ( ! get_option( 'permalink_structure' ) ) {
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'ResellerFront needs one more step.', 'resellerfront' ) . '</strong> ' . esc_html__( 'Your WordPress uses plain addresses like ?p=123, so the portal and the reseller websites can\'t open. This button switches to readable ones, with the name of the post. Links to your existing posts and pages keep working.', 'resellerfront' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wlrs_links">';
		wp_nonce_field( 'wlrs_links' );
		echo '<p><button class="button button-primary">' . esc_html__( 'Switch on readable addresses', 'resellerfront' ) . '</button></p></form></div>';
	} elseif ( 'ok' === $done ) {
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Readable addresses are on, and the portal opens.', 'resellerfront' ) . '</p></div>';
	} elseif ( 'bad' === $done ) {
		/* translators: %s: address */
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'Readable addresses are on, but this server could not open %s. Try the button "Open the portal". If it says "Not found", open Settings > Permalinks and save once, or ask your hosting to send all addresses to WordPress.', 'resellerfront' ), wlrs_owner_url() ) ) . '</p></div>';
	}
} );
add_action( 'admin_post_wlrs_links', function () {
	check_admin_referer( 'wlrs_links' );
	current_user_can( 'manage_options' ) || wp_die( '', 403 );
	if ( ! get_option( 'permalink_structure' ) ) { // Never changes a choice somebody made.
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->flush_rules( true );
	}
	$r = wp_remote_get( wlrs_owner_url(), array( 'timeout' => 15 ) );
	wp_safe_redirect( admin_url( 'admin.php?page=wlrs&wlrs_links=' . ( 200 === wp_remote_retrieve_response_code( $r ) ? 'ok' : 'bad' ) ) );
	exit;
} );
function wlrs_admin_screen() {
	$k    = 'wlrs_show_' . get_current_user_id();
	$show = get_transient( $k );
	delete_transient( $k );
	echo '<div class="wrap"><h1>' . esc_html__( 'Reseller websites', 'resellerfront' ) . '</h1>';
	if ( isset( $_GET['saved'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Saved.', 'resellerfront' ) . '</p></div>';
	}
	if ( $show ) {
		/* translators: %s: email address */
		echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( 'This link signs in %s once, within a day. Send it to nobody else.', 'resellerfront' ), $show[0] ) ) . '</p><p><input readonly class="large-text code" onclick="this.select()" value="' . esc_attr( $show[1] ) . '"></p></div>';
	}
	echo '<p>' . esc_html__( 'Everything is done in the portal: websites, page templates, the catalog, requests and settings.', 'resellerfront' ) . '</p>' . ( get_option( 'permalink_structure' ) ? '<p><a class="button button-primary button-hero" href="' . esc_url( wlrs_owner_url() ) . '">' . esc_html__( 'Open the portal', 'resellerfront' ) . '</a></p>' : '' )
		. '<h2>' . esc_html__( 'Who can use the portal', 'resellerfront' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wlrs">';
	wp_nonce_field( 'wlrs' );
	echo '<p><label for="wlrs-m">' . esc_html__( 'Email addresses, one per line. These people sign in at the portal with a link by email and need no WordPress account.', 'resellerfront' ) . '</label></p><p><textarea id="wlrs-m" name="managers" rows="4" class="large-text">' . esc_textarea( implode( "\n", wlrs_managers() ) ) . '</textarea></p>'
		/* translators: %s: address */
		. '<p>' . wp_kses( sprintf( __( 'Their address for signing in: %s', 'resellerfront' ), '<code>' . esc_html( wlrs_owner_url() ) . '</code>' ), array( 'code' => array() ) ) . '</p><p><label><input type="checkbox" name="wipe" value="1"' . checked( wlrs_opt( 'wipe' ), '1', false ) . '> ' . esc_html__( 'Delete all reseller websites, requests and settings when the plugin is deleted', 'resellerfront' ) . '</label></p><p><button class="button button-primary">' . esc_html__( 'Save', 'resellerfront' ) . '</button></p><h2>' . esc_html__( 'If the email doesn\'t arrive', 'resellerfront' ) . '</h2><p>';
	foreach ( wlrs_managers() as $m ) {
		/* translators: %s: email address */
		echo '<button class="button" name="link" value="' . esc_attr( $m ) . '">' . esc_html( sprintf( __( 'Make a sign-in link for %s', 'resellerfront' ), $m ) ) . '</button> ';
	}
	echo '</p></form>';
	do_action( 'wlrs_admin_screen' );
	echo '</div>';
}
add_filter( 'plugin_action_links_' . plugin_basename( WLRS_FILE ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( get_option( 'permalink_structure' ) ? wlrs_owner_url() : admin_url( 'admin.php?page=wlrs' ) ) . '">' . esc_html__( 'Open the portal', 'resellerfront' ) . '</a>' );
	return $l;
} );
