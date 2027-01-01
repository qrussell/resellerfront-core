<?php
/**
 * The reseller's web address: a name with the shop, a domain of their own that forwards to it, or a domain of their own that stays in the address bar.
 * A new address is used only after it opened this website. Names and domains that were used before keep leading to the website, in $s->olds.
 *
 * $s->want is the domain a reseller is setting up: how (forward or connect), domain, state (new, proxy, shop, ok). With "shop", the shop was asked to add it to the server.
 * With "proxy", it is behind Cloudflare, which hides where it points. The reseller then says that it points here; cf remembers that nobody could check it.
 */
defined( 'ABSPATH' ) || exit;

function wlrs_may_address( $me ) {
	return $me->owner || 'no' !== wlrs_opt( 'addr' );
}
/** The address that resellers point their domain to: from Settings, or this server's own if it is a public one. */
function wlrs_server_ip() {
	$ip = (string) wlrs_opt( 'ip' );
	return $ip ? $ip : (string) filter_var( $_SERVER['SERVER_ADDR'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ); // phpcs:ignore -- validated here.
}
/** Call before saving a website whose address changed. Links to the earlier address of a live website keep working. */
function wlrs_moved( $s, $old ) {
	$l = (array) $s->olds;
	foreach ( $old->live ? array( 'slug', 'host' ) : array() as $k ) {
		'' !== (string) $old->$k && $old->$k !== $s->$k && $l[] = (string) $old->$k;
	}
	$s->olds = array_slice( array_values( array_unique( array_diff( $l, array( $s->slug, $s->host ) ) ) ), -6 );
	if ( $s->host && ( $s->want['domain'] ?? '' ) === $s->host ) {
		$s->want = array();
	}
}
/** Tells the shop, and everyone who signs in there, that a website has moved. */
function wlrs_moved_tell( $s, $was ) {
	/* translators: 1: reseller name, 2: address */
	$subject = sprintf( __( '%1$s is now at %2$s', 'resellerfront' ), $s->name, wlrs_address( $s ) );
	/* translators: %s: address */
	$body = sprintf( __( 'The address was %s before. Links to it lead to the new one for as long as it points to our server.', 'resellerfront' ), $was );
	wlrs_mail( wlrs_opt( 'email' ), $subject, $body . "\n\n" . wlrs_url( $s ) . "\n" . wlrs_owner_url( 'sites/' . $s->id . '/access' ) );
	foreach ( $s->login as $to ) {
		wlrs_mail( $to, $subject, $body . "\n\n" . __( 'Sign in to your portal here from now on:', 'resellerfront' ) . "\n" . wlrs_url( $s, 'portal' ), wlrs_opt( 'email' ) );
	}
}

/* ---------- Looking at a domain ---------- */

/** A domain as a reseller typed it, or an empty string. Never an IP address, and a port only where this WordPress has one too. */
function wlrs_own_domain( $v ) {
	$d = wlrs_clean_domain( $v );
	return preg_match( '/\.(?:[a-z]{2,}|xn--[a-z0-9-]+)(:\d+)?$/', $d, $m ) && ( empty( $m[1] ) || wp_parse_url( home_url(), PHP_URL_PORT ) ) ? $d : '';
}
/** The IP addresses a domain points to, as [ v4, v6 ], or null when that can't be found out. */
function wlrs_dns( $domain ) {
	$d   = (string) strtok( $domain, ':' );
	$out = apply_filters( 'wlrs_dns', null, $d );
	if ( null !== $out ) {
		return $out;
	}
	$a = function_exists( 'dns_get_record' ) ? @dns_get_record( $d, DNS_A ) : false; // phpcs:ignore -- warns when a name server doesn't answer.
	if ( false === $a ) {
		return null;
	}
	return array( array_column( $a, 'ip' ), array_column( (array) @dns_get_record( $d, DNS_AAAA ), 'ipv6' ) ); // phpcs:ignore
}
/** Is this one of the addresses that Cloudflare answers on for its customers? From cloudflare.com/ips, which last changed in 2023. */
function wlrs_is_cloudflare( $ip ) {
	$ip = @inet_pton( $ip ); // phpcs:ignore -- false for anything that isn't an address.
	foreach ( false === $ip ? array() : array( '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32' ) as $range ) {
		list( $net, $bits ) = explode( '/', $range );
		$net  = inet_pton( $net );
		$full = intdiv( (int) $bits, 8 );
		$mask = 0xff << ( 8 - $bits % 8 ) & 0xff;
		if ( strlen( $net ) === strlen( $ip ) && substr( $net, 0, $full ) === substr( $ip, 0, $full ) && ( ! $mask || ( ord( $net[ $full ] ) & $mask ) === ( ord( $ip[ $full ] ) & $mask ) ) ) {
			return true;
		}
	}
	return false;
}
/** What has to happen before this domain can open the website: [ who, text ]. Empty when nothing has. */
function wlrs_connect_check( $domain ) {
	if ( '' === wlrs_check( array( $domain ), true ) ) {
		return array();
	}
	$ip  = wlrs_server_ip();
	$dns = wlrs_dns( $domain );
	if ( null === $dns ) {
		return array( 'you', __( 'We could not look up this domain just now. Please try again in a few minutes.', 'resellerfront' ) );
	}
	if ( ! $dns[0] && ! $dns[1] ) {
		/* translators: %s: domain */
		return array( 'you', sprintf( __( '%s doesn\'t point anywhere yet. A new record can take from a few minutes to a day to work.', 'resellerfront' ), $domain ) );
	}
	$else = array_merge( array_diff( $dns[0], array( $ip ) ), $dns[1] );
	if ( ! in_array( $ip, $dns[0], true ) && count( array_filter( $else, 'wlrs_is_cloudflare' ) ) === count( $else ) ) {
		return array( 'proxy', '' );
	}
	if ( ! in_array( $ip, $dns[0], true ) ) {
		/* translators: 1: domain, 2: IP address, 3: IP address */
		return array( 'you', sprintf( __( '%1$s still points to %2$s instead of %3$s. A change can take up to a day.', 'resellerfront' ), $domain, implode( ', ', $else ), $ip ) );
	}
	if ( $else ) {
		/* translators: 1: domain, 2: IP addresses */
		return array( 'you', sprintf( __( '%1$s also points to %2$s. Delete that record, of the type A or AAAA.', 'resellerfront' ), $domain, implode( ', ', $else ) ) );
	}
	return array( 'shop', '' );
}
/** Follows a forwarded domain. Empty when it leads to the website, otherwise what is wrong. */
function wlrs_forward_check( $domain, $s ) {
	$goal = wlrs_address( $s );
	$url  = 'http://' . $domain . '/';
	for ( $n = 0; $n < 5; $n++ ) {
		if ( 0 === strpos( preg_replace( '~^https?://~', '', $url ) . '/', $goal . '/' ) ) {
			return '';
		}
		$res = wp_safe_remote_get( $url, array( 'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 200000 ) );
		if ( is_wp_error( $res ) ) {
			/* translators: %s: domain */
			return sprintf( __( '%s doesn\'t open yet. A change can take up to a day.', 'resellerfront' ), $domain );
		}
		$to = wp_remote_retrieve_header( $res, 'location' );
		$to = is_array( $to ) ? end( $to ) : $to;
		if ( ! $to ) {
			break;
		}
		$url = WP_Http::make_absolute_url( $to, $url );
	}
	if ( false !== strpos( (string) wp_remote_retrieve_body( $res ), $goal ) ) {
		return __( 'The domain shows your website inside another page. Switch off "masking", "framing" or "stealth" in the forwarding settings.', 'resellerfront' );
	}
	/* translators: 1: domain, 2: address */
	return sprintf( __( '%1$s doesn\'t lead to %2$s yet. A change can take up to a day.', 'resellerfront' ), $domain, $goal );
}
/** Is this the domain itself, without a name in front? The part in front goes into the "Name" of a DNS record. */
function wlrs_dns_name( $domain ) {
	$l = explode( '.', (string) strtok( $domain, ':' ) );
	$n = count( $l ) > 2 && 2 === strlen( end( $l ) ) && in_array( $l[ count( $l ) - 2 ], array( 'co', 'com', 'org', 'net', 'ac', 'gov', 'edu', 'or', 'ne', 'ltd', 'plc' ), true ) ? 3 : 2;
	return count( $l ) > $n ? implode( '.', array_slice( $l, 0, -$n ) ) : '@';
}

/* ---------- What a reseller does ---------- */

/** Starts with a domain. Returns what is wrong, or an empty string. */
function wlrs_want_new( $s, $typed, $how ) {
	$d = wlrs_own_domain( $typed );
	if ( '' === $d ) {
		return __( 'Write your domain like example.com.', 'resellerfront' );
	}
	foreach ( array( wlrs_base(), wlrs_main() ) as $ours ) {
		if ( $d === $ours || substr( $d, -strlen( $ours ) - 1 ) === '.' . $ours ) {
			return __( 'This address belongs to us. To get a name there, use "Your name with us".', 'resellerfront' );
		}
	}
	if ( $d === $s->host ) {
		return __( 'Your website is at this domain already.', 'resellerfront' );
	}
	$has = array( wlrs_hosts()[ $d ] ?? $s->id );
	foreach ( wlrs_sites() as $o ) {
		( $o->want['domain'] ?? '' ) === $d && $has[] = $o->id;
	}
	if ( array_diff( $has, array( $s->id ) ) ) {
		return __( 'Another website already uses this domain. If it is yours, please contact us.', 'resellerfront' );
	}
	// Pointing a domain here is what proves that it is theirs. One that opens here already could be anybody's, so a person has to look at it.
	if ( 'connect' === $how && ! isset( wlrs_hosts()[ $d ] ) && '' === wlrs_check( array( $d ), true ) ) {
		return __( 'This domain already points to our server. Please contact us, and we connect it for you.', 'resellerfront' );
	}
	$s->want = array( 'how' => $how, 'domain' => $d, 'state' => 'new' );
	return '';
}
/** Moves the website to the domain in $s->want, which was just checked. */
function wlrs_want_done( $s ) {
	$old     = clone $s;
	$was     = wlrs_address( $s );
	$s->host = $s->want['domain'];
	wlrs_moved( $s, $old );
	wlrs_site_save( $s );
	wlrs_moved_tell( $s, $was );
}
function wlrs_want_to_shop( $s ) {
	$s->want['state'] = 'shop';
	wlrs_site_save( $s );
	/* translators: 1: reseller name, 2: domain */
	wlrs_mail( wlrs_opt( 'email' ), sprintf( __( '%1$s wants to use %2$s', 'resellerfront' ), $s->name, $s->want['domain'] ), ( empty( $s->want['cf'] ) ? __( 'The domain points to your server.', 'resellerfront' ) : __( 'The domain is behind Cloudflare, so nobody can see from outside whether it points to your server. The reseller says that it does.', 'resellerfront' ) ) . ' ' . __( 'Now the server has to accept it: add it at your hosting, with a security certificate. The steps, and a button that tests it and switches it on, are here:', 'resellerfront' ) . "\n" . wlrs_owner_url( 'sites/' . $s->id . '/access' ), $s->login[0] ?? '' );
}
/** After a move the sign-in belongs to the earlier address, so there is a new one. */
function wlrs_moved_page( $me, $s ) {
	wlrs_bare( $s->name, '<h1>' . esc_html__( 'Your website has a new address', 'resellerfront' ) . '</h1><p>' . esc_html( wlrs_address( $s ) ) . '</p><p>' . wlrs_a( wlrs_link_new( $s, $me->email ), __( 'Go on there', 'resellerfront' ), 'b main' ) . '</p>' );
}
/** Handles a form of the address screen. Returns what is wrong, or ends the request. */
function wlrs_address_do( $me, $s, $in ) {
	$do   = is_string( $in['do'] ?? '' ) ? $in['do'] ?? '' : '';
	$ok   = function () use ( $me ) {
		wlrs_go( wlrs_to( $me, 'address', array( 'ok' => 'saved' ) ) );
	};
	$many = __( 'Too many tries in the last hour. Please try again later.', 'resellerfront' );
	if ( 'save' === $do ) {
		$slug = wlrs_name_tidy( is_string( $in['slug'] ?? '' ) ? $in['slug'] ?? '' : '' );
		if ( $slug === $s->slug ) {
			wlrs_go( wlrs_to( $me, wlrs_pending( $s ) ? '' : 'address', array( 'ok' => 'saved' ) ) );
		}
		$has = wlrs_site_by_name( $slug );
		if ( $has && $has->id !== $s->id ) { // Without saying whose it is.
			return __( 'This name is taken. Choose another one.', 'resellerfront' );
		}
		$bad = wlrs_name_problem( $slug, $s );
		if ( $bad ) {
			return $bad;
		}
		if ( ! wlrs_limit( 'slug' . $s->id, 10 ) ) {
			return $many;
		}
		if ( wlrs_address_problem( $slug, '', $s ) ) {
			return __( 'This name doesn\'t work on our server right now. Choose another one, or contact us.', 'resellerfront' );
		}
		$s       = wlrs_site( $s->id ); // The test took a while.
		$old     = clone $s;
		$was     = wlrs_address( $s );
		$s->slug = $slug;
		wlrs_moved( $s, $old );
		wlrs_site_save( $s );
		do_action( 'wlrs_reseller_did', $s, 'address' );
		if ( wlrs_address( $s ) === $was ) { // At their own domain, the name only leads there.
			$ok();
		}
		$s->live && wlrs_moved_tell( $s, $was );
		wlrs_moved_page( $me, $s );
	}
	if ( ! wlrs_may_address( $me ) ) {
		wlrs_missing( $s );
	}
	if ( 'want' === $do ) {
		$how = 'connect' === ( $in['how'] ?? '' ) && wlrs_server_ip() ? 'connect' : 'forward';
		if ( ! wlrs_limit( 'adr' . $s->id, 30 ) ) {
			return $many;
		}
		$bad = wlrs_want_new( $s, $in['domain'] ?? '', $how );
		if ( $bad ) {
			return $bad;
		}
		$want    = $s->want;
		$s       = wlrs_site( $s->id );
		$s->want = $want;
		wlrs_site_save( $s );
		wlrs_go( wlrs_to( $me, 'address' ) . '#own' );
	}
	if ( 'check' === $do && $s->want ) {
		if ( ! wlrs_limit( 'adr' . $s->id, 30 ) ) {
			return $many;
		}
		$want = $s->want;
		$left = 'connect' === $want['how'] ? wlrs_connect_check( $want['domain'] ) : array_filter( array( 'you', wlrs_forward_check( $want['domain'], $s ) ) );
		$s    = wlrs_site( $s->id );
		if ( $s->want !== $want ) { // Changed in another window meanwhile.
			$ok();
		}
		if ( 'forward' === $want['how'] ) {
			$s->want['state'] = isset( $left[1] ) ? 'new' : 'ok';
			wlrs_site_save( $s );
		} elseif ( ! $left ) {
			wlrs_want_done( $s );
			wlrs_moved_page( $me, $s );
		} elseif ( 'shop' === $left[0] ) {
			unset( $s->want['cf'] );
			'shop' === $want['state'] || wlrs_want_to_shop( $s );
			wlrs_go( wlrs_to( $me, 'address' ) . '#own' );
		} elseif ( 'shop' !== $want['state'] ) {
			$s->want['state'] = 'proxy' === $left[0] ? 'proxy' : 'new';
			wlrs_site_save( $s );
		}
		if ( 'proxy' === $left[0] ) {
			wlrs_go( wlrs_to( $me, 'address' ) . '#own' );
		}
		if ( ! isset( $left[1] ) ) {
			wlrs_go( wlrs_to( $me, 'address' ) . '#own' );
		}
		return $left[1];
	}
	if ( 'ask' === $do && 'proxy' === ( $s->want['state'] ?? '' ) ) {
		$s->want['cf'] = '1';
		wlrs_want_to_shop( $s );
		wlrs_go( wlrs_to( $me, 'address' ) . '#own' );
	}
	if ( 'nowant' === $do ) {
		$s->want = array();
		wlrs_site_save( $s );
		$ok();
	}
	if ( 'back' === $do && $s->host ) {
		if ( wlrs_opt( 'sites' ) && '' !== wlrs_check( array( $s->slug . '.' . wlrs_base() ) ) ) {
			return __( 'Your name with us doesn\'t open right now, so nothing was changed. Please contact us.', 'resellerfront' );
		}
		$s       = wlrs_site( $s->id );
		$old     = clone $s;
		$was     = wlrs_address( $s );
		$s->host = '';
		wlrs_moved( $s, $old );
		wlrs_site_save( $s );
		$s->live && wlrs_moved_tell( $s, $was );
		wlrs_moved_page( $me, $s );
	}
	if ( 'unold' === $do ) {
		wlrs_unold( $s, $in['old'] ?? '' );
		$ok();
	}
	return '';
}
function wlrs_unold( $s, $old ) {
	$s->olds = array_values( array_diff( (array) $s->olds, array( is_string( $old ) ? $old : '' ) ) );
	wlrs_site_save( $s );
}

/* ---------- The screens ---------- */

/** Earlier addresses that still lead to the website. */
function wlrs_olds_list( $me, $s ) {
	$o = '';
	foreach ( (array) $s->olds as $x ) {
		$name = false === strpos( $x, '.' ) ? wlrs_name_address( $x ) : $x;
		/* translators: %s: address */
		$o .= '<li><div><span>' . esc_html( $name ) . '</span></div><form method="post">' . wlrs_key( $me, 'unold' ) . '<button class="lnk" name="old" value="' . esc_attr( $x ) . '" data-ask="' . esc_attr( sprintf( __( 'Give up %s? Links to it stop working, and someone else can take it.', 'resellerfront' ), $name ) ) . '">' . esc_html__( 'Give up', 'resellerfront' ) . '</button></form></li>';
	}
	return $o ? '<h3>' . esc_html__( 'Earlier addresses that still lead here', 'resellerfront' ) . '</h3><ul class="list">' . $o . '</ul>' : '';
}
function wlrs_name_address( $slug ) {
	return wlrs_opt( 'sites' ) ? $slug . '.' . wlrs_base() : preg_replace( '~^https?://~', '', home_url( WLRS_PATH . '/' . $slug ) );
}
/** The address screen of the reseller's portal. Always ends the request. */
function wlrs_address_route( $me, $s, $in ) {
	if ( ! wlrs_may_address( $me ) && ! wlrs_pending( $s ) ) {
		wlrs_missing( $s );
	}
	if ( $in ) {
		$bad                 = wlrs_address_do( $me, $s, $in );
		$GLOBALS['wlrs_bad'] = 'check' === ( $in['do'] ?? '' ) ? '' : $bad;
		$s                   = wlrs_site( $s->id );
	}
	$typed = function ( $k, $else = '' ) use ( $in ) {
		return isset( $in[ $k ] ) ? wlrs_line( $in[ $k ] ) : $else;
	};
	$at = wlrs_name_address( $s->slug );
	$o  = wlrs_h1( __( 'Web address', 'resellerfront' ) ) . '<div class="box narrow"><p>' . esc_html__( 'Your website is at:', 'resellerfront' ) . '</p><p class="big">' . wlrs_a( wlrs_url( $s ), wlrs_address( $s ), 'lnk', ' target="_blank" rel="noopener"' ) . '</p>';
	if ( $s->host && wlrs_may_address( $me ) ) {
		/* translators: 1: domain, 2: address */
		$o .= '<form method="post">' . wlrs_key( $me, 'back' ) . '<button class="lnk" data-ask="' . esc_attr( sprintf( __( 'Stop using %1$s? Your website moves to %2$s.', 'resellerfront' ), $s->host, $at ) ) . '">' . esc_html( sprintf( /* translators: %s: address */ __( 'Use %s instead', 'resellerfront' ), $at ) ) . '</button></form>';
	}
	$o .= wlrs_olds_list( $me, $s ) . '</div>';
	$o .= '<form method="post" class="box narrow">' . wlrs_key( $me ) . '<h2>' . esc_html__( 'Your name with us', 'resellerfront' ) . '</h2>' . wlrs_slug_in( $typed( 'slug', $s->slug ), $s->host ? __( 'It leads to your own domain.', 'resellerfront' ) : ( $s->live ? __( 'Letters, numbers and dashes. After a change, the earlier name keeps leading to your website.', 'resellerfront' ) : __( 'Letters, numbers and dashes.', 'resellerfront' ) ) ) . '<p class="end">' . wlrs_save_btn() . '</p></form>';
	if ( wlrs_may_address( $me ) ) {
		$o .= '<div class="box narrow" id="own"><h2>' . esc_html__( 'A domain of your own', 'resellerfront' ) . '</h2>' . ( $s->want ? wlrs_want_box( $me, $s, 'check' === ( $in['do'] ?? '' ) ? $bad : '' ) : wlrs_want_form( $me, $typed ) ) . '</div>';
	}
	wlrs_ui( $me, __( 'Web address', 'resellerfront' ), $o, 'address' );
}
function wlrs_want_form( $me, $typed ) {
	$o = '<form method="post">' . wlrs_key( $me, 'want' ) . '<p>' . esc_html__( 'Do you own a domain, or want to buy one? Use it for this website.', 'resellerfront' ) . '</p>' . wlrs_in( __( 'Your domain', 'resellerfront' ), 'domain', $typed( 'domain' ), 'text', __( 'If the domain has a website or email already, put a name in front, like orders.example.com. The rest then stays as it is.', 'resellerfront' ), array(), 'required maxlength="200" placeholder="example.com" autocapitalize="none" spellcheck="false" inputmode="url"' );
	$h = array( 'forward' => array( __( 'Forward it', 'resellerfront' ), __( 'The easy way. People type your domain and land on the address above. You do it yourself, where you bought the domain.', 'resellerfront' ) ) );
	if ( wlrs_server_ip() ) {
		$h['connect'] = array( __( 'Connect it', 'resellerfront' ), __( 'Your domain stays in the address bar. You change a setting where you bought the domain, and then we add it to our server.', 'resellerfront' ) );
	}
	$o .= '<fieldset class="choices"><legend>' . esc_html__( 'How should it work?', 'resellerfront' ) . '</legend>';
	foreach ( $h as $k => $t ) {
		$o .= '<label><input type="radio" name="how" value="' . $k . '"' . checked( $typed( 'how', 'forward' ), $k, false ) . '><b>' . esc_html( $t[0] ) . '</b><span>' . esc_html( $t[1] ) . '</span></label>';
	}
	return $o . '</fieldset><p class="end"><button class="b main">' . esc_html__( 'Show me the steps', 'resellerfront' ) . '</button></p></form>';
}
/** The steps for the domain being set up, with the button that looks whether they worked. */
function wlrs_want_box( $me, $s, $bad ) {
	$d   = $s->want['domain'];
	$fwd = 'forward' === $s->want['how'];
	$ip  = wlrs_server_ip();
	$o   = $bad ? '<p class="note wait" role="alert"><b>' . esc_html__( 'Not yet.', 'resellerfront' ) . '</b> ' . esc_html( $bad ) . '</p>' : '';
	if ( 'proxy' === $s->want['state'] && ! $bad ) {
		/* translators: 1: domain, 2: IP address */
		$o .= '<p class="note wait" role="status">' . esc_html( sprintf( __( '%1$s is behind Cloudflare, which hides where it leads, so we can\'t check it. Look at its A record at Cloudflare. If the value there is %2$s, press "Ask us to add it".', 'resellerfront' ), $d, $ip ) ) . '</p>';
	}
	if ( 'ok' === $s->want['state'] ) {
		/* translators: %s: domain */
		$o .= '<p class="note" role="status">' . esc_html( sprintf( __( '%s leads to your website.', 'resellerfront' ), $d ) ) . '</p>';
	} elseif ( 'shop' === $s->want['state'] ) {
		/* translators: %s: domain */
		$o .= '<p class="note" role="status"><b>' . esc_html__( 'Your part is done.', 'resellerfront' ) . '</b> ' . esc_html( sprintf( __( 'We got an email about %s and add it to our server. You get one when your website has moved. Until then, everything works as before.', 'resellerfront' ), $d ) ) . '</p>';
	} elseif ( $fwd ) {
		$o .= '<ol class="how"><li>' . esc_html( sprintf( /* translators: %s: domain */ __( 'Sign in at the company where you bought %s, such as GoDaddy or Namecheap.', 'resellerfront' ), $d ) ) . '</li><li>' . esc_html__( 'Open the settings of the domain and find "Forwarding" or "Redirect".', 'resellerfront' ) . '</li><li>' . esc_html__( 'Forward it to this address. Choose "Permanent (301)", and leave "masking" off. If it asks about www, forward that too.', 'resellerfront' ) . wlrs_copy( __( 'Forward to', 'resellerfront' ), wlrs_url( $s ) ) . '</li><li>' . esc_html__( 'Save it, wait a few minutes and press "Check it".', 'resellerfront' ) . '</li></ol>';
	} else {
		$n  = wlrs_dns_name( $d );
		$o .= '<ol class="how"><li>' . esc_html( sprintf( /* translators: %s: domain */ __( 'Sign in at the company where you bought %s, such as GoDaddy or Namecheap.', 'resellerfront' ), $d ) ) . '</li><li>' . esc_html__( 'Open the DNS settings of the domain and add this record:', 'resellerfront' ) . '<dl class="sum"><dt>' . esc_html__( 'Type', 'resellerfront' ) . '</dt><dd>A</dd><dt>' . esc_html__( 'Name', 'resellerfront' ) . '</dt><dd>' . esc_html( $n ) . '</dd></dl>' . wlrs_copy( __( 'Value', 'resellerfront' ), wlrs_server_ip() ) . '</li>';
		if ( '@' === $n ) {
			$o .= '<li>' . esc_html__( 'Add a second one, so that www works too:', 'resellerfront' ) . '<dl class="sum"><dt>' . esc_html__( 'Type', 'resellerfront' ) . '</dt><dd>CNAME</dd><dt>' . esc_html__( 'Name', 'resellerfront' ) . '</dt><dd>www</dd><dt>' . esc_html__( 'Value', 'resellerfront' ) . '</dt><dd>' . esc_html( $d ) . '</dd></dl></li>';
		}
		$o .= '<li>' . esc_html__( 'Delete other records of the type A, AAAA or CNAME with the same names. Leave the MX and TXT records alone, because email needs them.', 'resellerfront' ) . ( '@' === $n ? ' <b>' . esc_html( sprintf( /* translators: %s: domain */ __( 'A website that is at %s now stops showing there.', 'resellerfront' ), $d ) ) . '</b>' : '' ) . '</li><li>' . esc_html__( 'Save it, wait a few minutes and press "Check it".', 'resellerfront' ) . '</li></ol>';
	}
	$ask  = 'proxy' === $s->want['state'];
	$drop = 'ok' === $s->want['state'] ? __( 'Remove it from this page', 'resellerfront' ) : __( 'Stop and use another domain', 'resellerfront' );
	return $o . '<form method="post" action="' . esc_url( wlrs_to( $me, 'address' ) ) . '#own" class="acts">' . wlrs_key( $me ) . ( $ask ? '<button class="b main" name="do" value="ask">' . esc_html__( 'Ask us to add it', 'resellerfront' ) . '</button>' : '' ) . '<button class="b' . ( 'new' === $s->want['state'] ? ' main' : '' ) . '" name="do" value="check">' . esc_html( 'new' === $s->want['state'] ? __( 'Check it', 'resellerfront' ) : __( 'Check again', 'resellerfront' ) ) . '</button><button class="lnk" name="do" value="nowant">' . esc_html( $drop ) . '</button></form>';
}

/** The owner's part, on the screen "Address and access": a domain that waits for the server, and earlier addresses. */
function wlrs_want_owner( $me, $s, $bad ) {
	$o = '';
	if ( 'connect' === ( $s->want['how'] ?? '' ) ) {
		$d  = $s->want['domain'];
		$o .= '<div class="box narrow"><h2>' . esc_html( sprintf( /* translators: %s: domain */ __( 'They want to use %s', 'resellerfront' ), $d ) ) . '</h2>' . ( $bad ? '<p class="note bad" role="alert">' . esc_html( $bad ) . '</p>' : '' );
		if ( 'shop' === $s->want['state'] ) {
			/* translators: %s: IP address */
			$o .= '<p>' . esc_html( empty( $s->want['cf'] ) ? __( 'The domain points to your server. Now the server has to accept it:', 'resellerfront' ) : sprintf( __( 'The domain is behind Cloudflare. That hides where it points, so the reseller told us that it is your server (%s). Now the server has to accept it:', 'resellerfront' ), wlrs_server_ip() ) ) . '</p><ol class="how"><li>' . esc_html( sprintf( /* translators: 1: domain, 2: folder */ __( 'At your hosting, add %1$s to this WordPress, with the same folder: %2$s. In cPanel, that is Domains > Create A New Domain.', 'resellerfront' ), '@' === wlrs_dns_name( $d ) ? $d . ' + www.' . $d : $d, untrailingslashit( ABSPATH ) ) ) . '</li><li>' . esc_html__( 'Get a security certificate for it. cPanel makes one by itself, often within an hour. SSL/TLS Status > Run AutoSSL starts it right away.', 'resellerfront' ) . '</li><li>' . esc_html__( 'Test it here. If it works, the website moves there and the reseller gets an email.', 'resellerfront' ) . '</li></ol>';
		} else {
			$o .= '<p>' . esc_html__( 'They have the steps for pointing it to your server. You get an email when that is done.', 'resellerfront' ) . '</p>';
		}
		$o .= '<form method="post" class="acts">' . wlrs_key( $me ) . '<button class="b' . ( 'shop' === $s->want['state'] ? ' main' : '' ) . '" name="do" value="wantok">' . esc_html__( 'Test it and switch it on', 'resellerfront' ) . '</button><button class="lnk red" name="do" value="wantno" data-ask="' . esc_attr__( 'Remove this domain? The reseller gets no email about it, so tell them why.', 'resellerfront' ) . '">' . esc_html__( 'Remove', 'resellerfront' ) . '</button></form></div>';
	}
	$l = wlrs_olds_list( $me, $s );
	return $o . ( $l ? '<div class="box narrow">' . $l . '</div>' : '' );
}
/** Handles the forms above. Returns what is wrong with the domain, or null when it was another form. */
function wlrs_want_owner_do( $s, $in ) {
	$do  = $in['do'] ?? '';
	$url = wlrs_owner_url( 'sites/' . $s->id . '/access', array( 'ok' => 'saved' ) );
	if ( 'unold' === $do ) {
		wlrs_unold( $s, $in['old'] ?? '' );
		wlrs_go( $url );
	}
	if ( 'wantno' === $do ) {
		$s->want = array();
		wlrs_site_save( $s );
		wlrs_go( $url );
	}
	if ( 'wantok' !== $do ) {
		return null;
	}
	if ( 'connect' === ( $s->want['how'] ?? '' ) ) {
		$want = $s->want;
		$bad  = wlrs_check( array( $want['domain'] ) );
		if ( $bad ) {
			return $bad;
		}
		$s = wlrs_site( $s->id );
		$s->want === $want && wlrs_want_done( $s );
	}
	wlrs_go( $url );
}
