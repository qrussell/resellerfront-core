<?php
/**
 * Signing in to the two portals, without passwords and without the WordPress dashboard: a link arrives by email.
 * wlrs_me() is the only way in. The owner's sessions and each website's sessions are stored apart, so a cookie from one website means nothing on another.
 */
defined( 'ABSPATH' ) || exit;

const WLRS_DAYS = 30; // How long a sign-in lasts.

function wlrs_owner_url( $path = '', $args = array() ) {
	$u = home_url( WLRS_OWNER . '/' . ( '' === $path ? '' : $path . '/' ) );
	return $args ? add_query_arg( $args, $u ) : $u;
}
/** An address in this person's portal. */
function wlrs_to( $me, $path = '', $args = array() ) {
	return $me->owner ? wlrs_owner_url( $path, $args ) : wlrs_url( $me->site, 'portal' . ( '' === $path ? '' : '/' . $path ), $args );
}
function wlrs_managers() {
	$m = array_values( array_filter( (array) wlrs_opt( 'managers' ) ) );
	return $m ? $m : array_filter( array( strtolower( (string) get_option( 'admin_email' ) ) ) );
}
/** May a signed-in WordPress user open the owner's portal without a link? */
function wlrs_wp_owner() {
	return is_user_logged_in() && current_user_can( apply_filters( 'wlrs_owner_cap', 'manage_options' ) );
}

/* ---------- Sessions. $s is a website, or null for the owner's portal ---------- */

function wlrs_sessions( $s ) {
	return array_filter( (array) ( $s ? get_post_meta( $s->id, '_wlrs_sess', true ) : get_option( 'wlrs_sess', array() ) ), function ( $x ) {
		return is_array( $x ) && $x[0] > time();
	} );
}
function wlrs_sessions_set( $s, $all ) {
	$all = array_slice( $all, -30, null, true );
	$s ? update_post_meta( $s->id, '_wlrs_sess', wp_slash( $all ) ) : update_option( 'wlrs_sess', $all, false );
}
function wlrs_cookie( $s, $value, $expires ) {
	$path = $s && ! wlrs_origin( $s ) ? (string) wp_parse_url( wlrs_url( $s ), PHP_URL_PATH ) : ( $s ? '/' : (string) wp_parse_url( wlrs_owner_url(), PHP_URL_PATH ) );
	setcookie( $s ? 'wlrs_site' : 'wlrs_owner', $value, array( 'expires' => $expires, 'path' => $path, 'secure' => 'https' === wlrs_scheme(), 'httponly' => true, 'samesite' => 'Lax' ) );
}
/** Who is signed in to this portal, or null. */
function wlrs_me( $s ) {
	if ( ! $s && wlrs_wp_owner() ) {
		return (object) array( 'owner' => true, 'site' => null, 'email' => wp_get_current_user()->user_email, 'wp' => true, 'key' => hash_hmac( 'sha256', 'wlrs-form|' . wp_get_session_token() . get_current_user_id(), wp_salt() ) );
	}
	$token = $_COOKIE[ $s ? 'wlrs_site' : 'wlrs_owner' ] ?? ''; // phpcs:ignore -- only hashed.
	if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{43}$/', $token ) ) {
		return null;
	}
	$x = wlrs_sessions( $s )[ hash( 'sha256', $token ) ] ?? null;
	// The address must still be allowed in. Taking someone off the list ends their session at once.
	if ( ! $x || ! in_array( $x[1], $s ? $s->login : wlrs_managers(), true ) ) {
		return null;
	}
	return (object) array( 'owner' => ! $s, 'site' => $s, 'email' => $x[1], 'wp' => false, 'key' => hash_hmac( 'sha256', 'wlrs-form|' . $token, wp_salt() ) );
}
/** Every change in a portal needs the key that only its own pages carry. */
function wlrs_key_ok( $me ) {
	$k = $_POST['k'] ?? ''; // phpcs:ignore -- this is the check.
	return is_string( $k ) && hash_equals( $me->key, $k );
}
function wlrs_may( $me, $what ) {
	return $me->owner || in_array( $what, (array) wlrs_opt( 'may' ), true );
}

/* ---------- The link ---------- */

/** A link that signs this address in once, within the given minutes. */
function wlrs_link_new( $s, $email, $minutes = 30 ) {
	$t = wp_generate_password( 43, false );
	set_transient( 'wlrs_in_' . hash( 'sha256', $t ), array( $s ? $s->id : 0, $email ), $minutes * MINUTE_IN_SECONDS );
	return $s ? wlrs_url( $s, 'portal/in/' . $t ) : wlrs_owner_url( 'in/' . $t );
}
/** The pages for someone who isn't signed in. Always ends the request. */
function wlrs_signin( $s, $path ) {
	$post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$base = $s ? wlrs_url( $s, 'portal' ) : wlrs_owner_url();
	$name = $s ? $s->name : ( wlrs_opt( 'name' ) ? wlrs_opt( 'name' ) : __( 'Reseller websites', 'resellerfront' ) );
	$note = '';
	if ( preg_match( '~^in/([A-Za-z0-9]{43})$~', $path, $m ) ) {
		$key = 'wlrs_in_' . hash( 'sha256', $m[1] );
		$x   = get_transient( $key );
		if ( is_array( $x ) && $x[0] === ( $s ? $s->id : 0 ) && in_array( $x[1], $s ? $s->login : wlrs_managers(), true ) ) {
			if ( ! $post ) { // A button, because mail scanners open links by themselves and would use it up.
				wlrs_bare( $name, '<h1>' . esc_html( $name ) . '</h1><p>' . esc_html( $x[1] ) . '</p><form method="post"><button class="b main">' . esc_html__( 'Sign in', 'resellerfront' ) . '</button></form>' );
			}
			if ( delete_transient( $key ) ) {
				$token = wp_generate_password( 43, false );
				$exp   = time() + WLRS_DAYS * DAY_IN_SECONDS;
				wlrs_sessions_set( $s, wlrs_sessions( $s ) + array( hash( 'sha256', $token ) => array( $exp, $x[1] ) ) );
				wlrs_cookie( $s, $token, $exp );
				wlrs_go( $base );
			}
		}
		$note = __( 'This link was used already or is too old. Ask for a new one.', 'resellerfront' );
	} elseif ( $post && isset( $_POST['email'] ) ) { // phpcs:ignore
		$to = wlrs_emails( wp_unslash( $_POST['email'] ) )[0] ?? ''; // phpcs:ignore
		if ( in_array( $to, $s ? $s->login : wlrs_managers(), true ) && wlrs_limit( 'in' . wlrs_ip(), 20 ) && wlrs_limit( 'in' . ( $s ? $s->id : 0 ) . $to, 6 ) ) {
			/* translators: %s: name of the portal */
			wlrs_mail( $to, sprintf( __( 'Sign in to %s', 'resellerfront' ), $name ), __( 'Open this link to sign in. It works once, for 30 minutes.', 'resellerfront' ) . "\n\n" . wlrs_link_new( $s, $to ) . "\n\n" . __( "Didn't ask for this? You can ignore this email.", 'resellerfront' ), '', $s ? $s->name : '' );
		}
		// The same answer for every address, so that nobody can find out who has access.
		wlrs_bare( $name, '<h1>' . esc_html__( 'Check your email', 'resellerfront' ) . '</h1><p>' . esc_html__( 'If that address has access, a sign-in link is on its way. It works for 30 minutes.', 'resellerfront' ) . '</p><p><a href="' . esc_url( $base ) . '">' . esc_html__( 'Try another address', 'resellerfront' ) . '</a></p>' );
	}
	wlrs_bare( $name, '<h1>' . esc_html( $name ) . '</h1>' . ( $note ? '<p class="note bad" role="alert">' . esc_html( $note ) . '</p>' : '' ) . '<form method="post" action="' . esc_url( $base ) . '"><p class="f"><label for="email">' . esc_html__( 'Your email address', 'resellerfront' ) . '</label><input id="email" name="email" type="email" autocomplete="email" required autofocus></p><button class="b main">' . esc_html__( 'Email me a sign-in link', 'resellerfront' ) . '</button></form>' );
}
function wlrs_signout( $me ) {
	$t = $_COOKIE[ $me->site ? 'wlrs_site' : 'wlrs_owner' ] ?? ''; // phpcs:ignore
	$l = wlrs_sessions( $me->site );
	unset( $l[ hash( 'sha256', is_string( $t ) ? $t : '' ) ] );
	wlrs_sessions_set( $me->site, $l );
	wlrs_cookie( $me->site, '', 1 );
	wlrs_go( wlrs_to( $me ) );
}
