<?php
/**
 * Addresses. Each website is at NAME.reseller-domain, at the reseller's own domain, or, before any domain is set up, at a path on this website.
 * One wildcard DNS record and certificate covers every name, so a new website needs no DNS change.
 */
defined( 'ABSPATH' ) || exit;

/** Names that belong to email or the server, and never to a reseller. */
const WLRS_RESERVED = array( 'www', 'mail', 'email', 'webmail', 'smtp', 'imap', 'pop', 'pop3', 'mx', 'ftp', 'sftp', 'ssh', 'cpanel', 'whm', 'autodiscover', 'autoconfig', 'ns', 'ns1', 'ns2', 'dns', 'vpn', 'admin', 'login', 'api', 'cdn', 'static', 'assets', 'secure', 'dev', 'staging', 'test' );

function wlrs_scheme() {
	return (string) wp_parse_url( home_url(), PHP_URL_SCHEME );
}
/** This WordPress's own host name, with a port if there is one. */
function wlrs_main() {
	$u = wp_parse_url( home_url() );
	return preg_replace( '/^www\./', '', strtolower( $u['host'] ?? '' ) ) . ( isset( $u['port'] ) ? ':' . $u['port'] : '' );
}
/** The domain that reseller names go in front of: a separate one from Settings, or this website's. */
function wlrs_base() {
	return wlrs_opt( 'domain' ) ? wlrs_opt( 'domain' ) : wlrs_main();
}
function wlrs_clean_domain( $d ) {
	$d = preg_replace( '~^(?:https?://)?(?:www\.)?|/.*$~', '', strtolower( trim( is_scalar( $d ) ? (string) $d : '' ) ) );
	return preg_match( '/^[a-z0-9-]+(?:\.[a-z0-9-]+)+(?::\d+)?$/', $d ) && wlrs_main() !== $d ? $d : '';
}
/** The host name this request came in on. */
function wlrs_host() {
	return strtolower( (string) ( $GLOBALS['wlrs_host'] ?? ( $_SERVER['HTTP_HOST'] ?? '' ) ) ); // phpcs:ignore -- only compared with known names.
}
function wlrs_ip() {
	return (string) ( $GLOBALS['wlrs_ip'] ?? ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore -- only hashed.
}
/** Resellers' own domains, as host => website id, and names they had before, as /name => website id. Kept apart, so that finding the website for a request is one lookup. */
function wlrs_hosts() {
	return (array) apply_filters( 'wlrs_hosts', (array) get_option( 'wlrs_hosts', array() ) );
}
function wlrs_hosts_build() {
	$h   = array();
	$all = wlrs_sites();
	foreach ( $all as $s ) {
		foreach ( (array) $s->olds as $x ) {
			$h[ ( false === strpos( $x, '.' ) ? '/' : '' ) . $x ] = $s->id;
		}
	}
	foreach ( $all as $s ) { // Last, because an address in use counts more than an earlier one.
		$s->host && $h[ $s->host ] = $s->id;
	}
	update_option( 'wlrs_hosts', $h );
}
/** The website with this name, now or earlier. */
function wlrs_site_by_name( $slug ) {
	$s = wlrs_site_by_slug( $slug );
	return $s ? $s : wlrs_site( wlrs_hosts()[ '/' . $slug ] ?? 0 );
}
function wlrs_name_ok( $slug ) {
	return preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $slug ) && 0 !== strpos( $slug, 'xn--' ) && 0 !== strpos( $slug, 'wlrs-check' ) && ! in_array( $slug, WLRS_RESERVED, true );
}
/** https://name.domain or the reseller's own domain. Empty when the website only has a path on this website. */
function wlrs_origin( $s ) {
	if ( $s->host ) {
		return wlrs_scheme() . '://' . $s->host;
	}
	return wlrs_opt( 'sites' ) && wlrs_name_ok( $s->slug ) && wlrs_main() !== $s->slug . '.' . wlrs_base() ? wlrs_scheme() . '://' . $s->slug . '.' . wlrs_base() : '';
}
/** An address on a reseller's website. */
function wlrs_url( $s, $path = '', $args = array() ) {
	$o = wlrs_origin( $s );
	$u = ( $o ? $o . '/' : home_url( WLRS_PATH . '/' . $s->slug . '/' ) ) . ( '' === $path ? '' : $path . '/' );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $u ) : $u;
}
function wlrs_address( $s ) {
	return untrailingslashit( preg_replace( '~^https?://~', '', wlrs_url( $s ) ) );
}

/* ---------- A proxy in front, for hosting that can't point the reseller domain here ---------- */

function wlrs_proxy_key() {
	return hash_hmac( 'sha256', 'wlrs-proxy', wp_salt() );
}
/** Reads /wlrs-site/HOST/PATH from the proxy. The path differs per host, so a page cache can't mix the websites up. */
function wlrs_from_proxy() {
	$key = (string) ( $_SERVER['HTTP_X_WLRS_KEY'] ?? '' ); // phpcs:ignore
	if ( '' === $key || ! preg_match( '~^/wlrs-site/([a-z0-9.:-]+)(/.*)$~', (string) ( $_SERVER['REQUEST_URI'] ?? '' ), $m ) || ! hash_equals( wlrs_proxy_key(), $key ) ) { // phpcs:ignore
		return;
	}
	$GLOBALS['wlrs_host']   = $m[1];
	$GLOBALS['wlrs_ip']     = (string) ( $_SERVER['HTTP_X_WLRS_IP'] ?? '' ); // phpcs:ignore
	$_SERVER['REQUEST_URI'] = $m[2];
}
function wlrs_worker() {
	return "export default {
  async fetch(req) {
    const u = new URL(req.url);
    if (u.protocol === 'http:') { u.protocol = 'https:'; return Response.redirect(u, 301); }
    if (/^\\/(wp-|xmlrpc)/i.test(u.pathname)) return new Response('Not found', { status: 404 });
    const h = new Headers(req.headers);
    h.set('X-Wlrs-Key', '" . wlrs_proxy_key() . "');
    h.set('X-Wlrs-Ip', req.headers.get('CF-Connecting-IP') || '');
    const own = (req.headers.get('Cookie') || '').split(/;\\s*/).filter(c => c.startsWith('wlrs_'));
    h.delete('Cookie');
    if (own.length) h.set('Cookie', own.join('; '));
    const r = await fetch('" . untrailingslashit( home_url() ) . "/wlrs-site/' + u.host + u.pathname + u.search, { method: req.method, headers: h, body: req.body, redirect: 'manual' });
    const out = new Headers();
    for (const k of ['content-type', 'cache-control', 'location', 'x-robots-tag', 'referrer-policy', 'x-frame-options', 'content-security-policy', 'x-content-type-options']) if (r.headers.has(k)) out.set(k, r.headers.get(k));
    for (const c of r.headers.getSetCookie()) if (c.startsWith('wlrs_')) out.append('Set-Cookie', c);
    return new Response(r.body, { status: r.status, headers: out });
  }
};";
}

/* ---------- Pictures and styles, without this website's name or folders in the address ---------- */

function wlrs_file_url( $path, $origin ) {
	$path = strtok( html_entity_decode( $path ), '?#' );
	if ( ! function_exists( 'openssl_encrypt' ) ) {
		return $origin . '/wp-content/' . $path;
	}
	$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$file = WP_CONTENT_DIR . '/' . rawurldecode( $path );
	$path = $path . '?' . ( is_file( $file ) ? filemtime( $file ) : 0 ); // A changed file gets a new address, because browsers keep these for a week.
	$k    = wp_salt();
	$iv   = substr( hash_hmac( 'sha256', 'wlrs|' . $path, $k, true ), 0, 16 );
	// The dash instead of a dot and PageSpeed=off keep web servers and their optimizers from answering in WordPress's place.
	return $origin . '/files/' . bin2hex( $iv . openssl_encrypt( $path, 'aes-256-ctr', hash( 'sha256', $k, true ), OPENSSL_RAW_DATA, $iv ) ) . '-' . $ext . '?PageSpeed=off';
}
/** The rules of an .htaccess file that count for one file name. Security plugins often close a folder for .php files only. */
function wlrs_rules_for( $rules, $name ) {
	$rules = (string) preg_replace( '/^\s*#.*$/m', '', $rules );
	return (string) preg_replace_callback( '~<Files(Match)?\s+(\~\s*)?(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))\s*>(.*?)</Files(?:Match)?>~is', function ( $m ) use ( $name ) {
		$for = $m[3] . $m[4] . $m[5];
		if ( $m[1] || $m[2] ) {
			$hit = @preg_match( '~' . str_replace( '~', '\~', $for ) . '~', $name ); // phpcs:ignore -- A pattern that PHP can't read counts as a match.
		} else {
			$hit = preg_match( '~^' . strtr( preg_quote( $for, '~' ), array( '\*' => '.*', '\?' => '.' ) ) . '$~i', $name );
		}
		return 0 === $hit ? '' : $m[6];
	}, $rules );
}
/** Does a folder on the way to this file refuse visitors, as shops do for paid downloads? Then it stays closed here too. */
function wlrs_file_closed( $path ) {
	for ( $dir = dirname( rawurldecode( $path ) ); '.' !== $dir && '/' !== $dir && '' !== $dir; $dir = dirname( $dir ) ) {
		$f = WP_CONTENT_DIR . '/' . $dir . '/.htaccess';
		if ( is_file( $f ) && preg_match( '/deny\s+from\s+all|require\s+all\s+denied/i', wlrs_rules_for( (string) file_get_contents( $f ), basename( rawurldecode( $path ) ) ) ) ) { // phpcs:ignore
			return true;
		}
	}
	return (bool) preg_match( '~(?:^|/)(?:woocommerce_uploads|edd|protected|private)/~i', $path );
}
function wlrs_file_send( $hex ) {
	$types = array( 'css' => 'text/css', 'js' => 'text/javascript', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif', 'svg' => 'image/svg+xml', 'pdf' => 'application/pdf', 'woff2' => 'font/woff2' );
	$raw   = strlen( $hex ) % 2 ? '' : (string) hex2bin( $hex );
	$iv    = substr( $raw, 0, 16 );
	$k     = wp_salt();
	$path  = strlen( $raw ) > 16 ? (string) openssl_decrypt( substr( $raw, 16 ), 'aes-256-ctr', hash( 'sha256', $k, true ), OPENSSL_RAW_DATA, $iv ) : '';
	$fine  = '' !== $path && hash_equals( substr( hash_hmac( 'sha256', 'wlrs|' . $path, $k, true ), 0, 16 ), $iv );
	$path  = explode( '?', $path )[0];
	$file  = $fine ? realpath( WP_CONTENT_DIR . '/' . rawurldecode( $path ) ) : false;
	$ext   = $file ? strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) : '';
	if ( ! $file || false !== strpos( $path, '..' ) || ! isset( $types[ $ext ] ) || ! is_file( $file ) || wlrs_file_closed( $path ) ) {
		wlrs_missing();
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	header_remove( 'Set-Cookie' );
	header( 'Content-Type: ' . $types[ $ext ] );
	header( 'Content-Length: ' . filesize( $file ) );
	header( 'Cache-Control: public, max-age=604800, no-transform' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex' );
	'svg' === $ext && header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox" );
	readfile( $file ); // phpcs:ignore
	exit;
}
/** Swaps every address in this website's content folder for one on the reseller's own address. */
function wlrs_hide_files( $html, $origin ) {
	$base = preg_replace( '~^https?://(www\.)?~', '', content_url( '/' ) );
	$re   = '~https?:(\\\\?/)\1(?:www\.)?' . str_replace( '/', '\\\\?/', preg_quote( $base, '~' ) ) . '((?:[^"\'\s<>)\\\\]|\\\\/)+)~i';
	return preg_replace_callback( $re, function ( $m ) use ( $origin ) {
		return wlrs_file_url( str_replace( '\\/', '/', $m[2] ), $origin );
	}, $html );
}
/** Scripts and styles get a number made from what is in the file, so a changed file is never mixed up with the one a browser kept, whatever the version says. */
function wlrs_asset( $file, $plugin = WLRS_FILE ) {
	static $sums = array();
	$url = plugins_url( 'assets/' . $file, $plugin );
	if ( ! preg_match( '/\.(js|css)$/', $file ) ) {
		return $url;
	}
	$sums[ $url ] = $sums[ $url ] ?? substr( (string) md5_file( dirname( $plugin ) . '/assets/' . $file ), 0, 12 );
	return add_query_arg( 'v', $sums[ $url ], $url );
}
/**
 * Prints our styles or scripts, and nothing of other plugins: these pages must not show whose WordPress this is.
 * $part: portal or site. $kind: css or js. $more: CSS that belongs to the page.
 */
function wlrs_print_files( $part, $kind, $more = '' ) {
	$css = 'css' === $kind;
	$all = $css ? wp_styles() : wp_scripts();
	$out = (array) apply_filters( 'wlrs_page_files', array( 'wlrs-' . $part => wlrs_asset( $part . '.' . $kind ) ), $part, $kind ); // Handle => address.
	foreach ( array( 'style_loader_src', 'style_loader_tag', 'script_loader_src', 'script_loader_tag' ) as $k ) { // Optimizers move files to other addresses.
		remove_all_filters( $k );
	}
	foreach ( $out as $k => $url ) {
		$all->remove( $k );
		$all->done = array_values( array_diff( $all->done, array( $k ) ) ); // The check for the owner's name makes many pages in a row.
		$css ? wp_register_style( $k, $url, array(), null ) : wp_register_script( $k, $url, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters -- the address has a number made from what is in the file.
	}
	'' !== $more && wp_add_inline_style( (string) array_key_last( $out ), $more );
	$all->do_items( array_keys( $out ) );
}

/* ---------- Which website is this? ---------- */

/** The path of this request inside this WordPress, without slashes around it. */
function wlrs_path_here() {
	$path = (string) wp_parse_url( 'http://x' . ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH ); // phpcs:ignore -- only compared.
	$home = (string) wp_parse_url( home_url(), PHP_URL_PATH );
	if ( '' !== $home && wlrs_on_main() && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	return trim( preg_replace( '~^/index\.php(?=/|$)~', '', rawurldecode( $path ) ), '/' );
}
function wlrs_on_main() {
	return preg_replace( '/^www\./', '', wlrs_host() ) === wlrs_main();
}
/** Is every page of this host ours to answer? */
function wlrs_host_ours() {
	$h = wlrs_host();
	$d = wlrs_opt( 'domain' );
	if ( wlrs_on_main() ) {
		return false;
	}
	if ( isset( wlrs_hosts()[ preg_replace( '/^www\./', '', $h ) ] ) || $d && ( $h === $d || substr( $h, -strlen( $d ) - 1 ) === '.' . $d ) ) {
		return true;
	}
	// Names in front of this website's own domain. Names for email and the server stay as they are, and so do others that the filter gives back, such as de.example.com for a language.
	$end = '.' . wlrs_main();
	if ( $d || ! wlrs_opt( 'sites' ) || substr( $h, -strlen( $end ) ) !== $end ) {
		return false;
	}
	$name = explode( '.', substr( $h, 0, -strlen( $end ) ) );
	return ! in_array( end( $name ), WLRS_RESERVED, true ) && ! in_array( $h, (array) apply_filters( 'wlrs_other_hosts', array() ), true );
}
/** Sends a visitor from http to https when this WordPress is at https. A proxy in front often asks the server over http, so what it says counts, and the cookie ends a loop when it says nothing. */
function wlrs_secure() {
	$sent = strtolower( ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) . ' ' . ( $_SERVER['HTTP_CF_VISITOR'] ?? '' ) . ' ' . ( $_SERVER['HTTP_FORWARDED'] ?? '' ) ); // phpcs:ignore -- only compared.
	$on   = 'on' === strtolower( (string) ( $_SERVER['HTTP_X_FORWARDED_SSL'] ?? $_SERVER['HTTP_FRONT_END_HTTPS'] ?? '' ) ); // phpcs:ignore -- only compared.
	if ( 'https' !== wlrs_scheme() || is_ssl() || $on || false !== strpos( $sent, 'https' ) || isset( $GLOBALS['wlrs_host'] ) || isset( $_COOKIE['wlrs_secure'] ) || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	setcookie( 'wlrs_secure', '1', array( 'expires' => time() + 20, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax' ) );
	wlrs_go( 'https://' . wlrs_host() . '/' . ltrim( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/' ), 302 ); // phpcs:ignore -- wp_redirect cleans it. Not 301, which browsers keep.
}
function wlrs_site_here() {
	$h   = preg_replace( '/^www\./', '', wlrs_host() );
	$own = wlrs_hosts();
	if ( isset( $own[ $h ] ) ) {
		return wlrs_site( $own[ $h ] );
	}
	if ( ! wlrs_opt( 'sites' ) || wlrs_on_main() || ! preg_match( '/^([a-z0-9-]+)\.' . preg_quote( wlrs_base(), '/' ) . '$/', $h, $m ) ) {
		return null;
	}
	return wlrs_site_by_name( $m[1] );
}

/** Runs before WordPress looks for a page, so nothing else on this WordPress opens at a reseller's address. */
function wlrs_route() {
	if ( 'cli' === PHP_SAPI || wp_doing_cron() ) {
		return;
	}
	wlrs_from_proxy();
	$path = wlrs_path_here();
	$main = wlrs_on_main();
	$try  = isset( $_GET['wlrs_check'] ) && is_string( $_GET['wlrs_check'] ) ? $_GET['wlrs_check'] : ''; // phpcs:ignore
	if ( '' !== $try && ! $main && ( wlrs_host_ours() || in_array( wlrs_host(), (array) get_transient( 'wlrs_trying' ), true ) || wlrs_site_here() ) ) {
		nocache_headers();
		header( 'Content-Type: text/plain' );
		echo esc_html( wlrs_check_answer( $try ) );
		exit;
	}
	if ( $main ) {
		if ( is_admin() || ! preg_match( '~^(' . WLRS_PATH . '|' . WLRS_OWNER . ')(?:/(.*))?$~', $path, $m ) ) {
			return;
		}
		wlrs_headers();
		wlrs_secure();
		if ( WLRS_OWNER === $m[1] ) {
			wlrs_owner_route( trim( $m[2] ?? '', '/' ) );
		}
		$x = explode( '/', $m[2] ?? '', 2 );
		$n = sanitize_title( $x[0] );
		$s = wlrs_site_by_name( $n );
		if ( ! $s ) {
			wlrs_missing();
		}
		if ( ( wlrs_origin( $s ) || $n !== $s->slug ) && 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // Older links move to the website's own address.
			wlrs_go( wlrs_url( $s, trim( $x[1] ?? '', '/' ) ) . wlrs_query(), 301 );
		}
		wlrs_dispatch( $s, trim( $x[1] ?? '', '/' ) );
	}
	$s = wlrs_site_here();
	if ( ! $s && ! wlrs_host_ours() ) {
		return; // Someone else's subdomain.
	}
	header_remove( 'Set-Cookie' ); // Other plugins' cookies don't belong on a reseller's website.
	if ( preg_match( '~^files/([0-9a-f]+)-[a-z0-9]+$~', $path, $m ) ) {
		wlrs_file_send( $m[1] );
	}
	wlrs_headers();
	wlrs_secure();
	if ( ! $s && '' === $path && wlrs_host() === wlrs_opt( 'domain' ) ) {
		wlrs_plain( __( 'Welcome', 'resellerfront' ), __( 'To open a website here, use the link from the company you buy from.', 'resellerfront' ), 200 );
	}
	if ( ! $s || is_admin() || 'index.php' !== basename( $_SERVER['SCRIPT_NAME'] ?? '' ) ) { // phpcs:ignore
		wlrs_missing();
	}
	$want = wlrs_origin( $s );
	if ( $want && $want !== wlrs_scheme() . '://' . wlrs_host() && 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // Its name.domain address, or www.
		wlrs_go( wlrs_url( $s, $path ) . wlrs_query(), 301 );
	}
	ob_start( function ( $html ) use ( $want ) {
		return wlrs_hide_files( $html, $want );
	} );
	wlrs_dispatch( $s, $path );
}
add_action( 'init', 'wlrs_route', 99 );
function wlrs_query() {
	$q = (string) ( $_SERVER['QUERY_STRING'] ?? '' ); // phpcs:ignore
	return '' === $q ? '' : '?' . $q;
}
function wlrs_go( $url, $code = 303 ) {
	wp_redirect( $url, $code, '' ); // phpcs:ignore -- resellers' own hosts.
	exit;
}
function wlrs_headers() {
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	nocache_headers();
	header( 'X-Cache-Enabled: False' ); // SiteGround's page cache.
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	header( 'Referrer-Policy: strict-origin' ); // Private links never leave in a referrer.
	header( 'X-Content-Type-Options: nosniff' );
}

/* ---------- Checking the server ---------- */

function wlrs_check_answer( $n ) {
	return 'wlrs ' . hash_hmac( 'sha256', 'wlrs-check|' . $n, wp_salt() );
}
/** Opens the hosts and looks whether this WordPress answers. Empty when all do, otherwise what went wrong. $safe: a stranger typed the host, so it must not be one inside this network. */
function wlrs_check( $hosts, $safe = false ) {
	if ( '' !== trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' ) ) {
		return __( 'WordPress has to be at the top of its domain, not in a folder.', 'resellerfront' );
	}
	set_transient( 'wlrs_trying', $hosts, 60 );
	foreach ( $hosts as $host ) {
		$n   = wp_generate_password( 20, false );
		$res = wp_remote_get( wlrs_scheme() . '://' . $host . '/?wlrs_check=' . $n, array( 'timeout' => 15, 'redirection' => 0, 'reject_unsafe_urls' => $safe ) );
		if ( is_wp_error( $res ) ) {
			$why = $res->get_error_message();
			/* translators: 1: host name, 2: technical message */
			return sprintf( preg_match( '/ssl|certificate/i', $why ) ? __( 'The security certificate does not cover %1$s yet. (%2$s)', 'resellerfront' ) : __( 'The server could not open %1$s. The domain may not point here yet, or needs more time. (%2$s)', 'resellerfront' ), $host, $why );
		}
		if ( ! hash_equals( wlrs_check_answer( $n ), trim( wp_remote_retrieve_body( $res ) ) ) ) {
			/* translators: %s: host name */
			return sprintf( __( '%s opens something else than this WordPress.', 'resellerfront' ), $host );
		}
	}
	return '';
}
/** Tests a made-up name on the domain, and the domain itself when it is a separate one. */
function wlrs_check_domain( $domain ) {
	$base  = $domain ? $domain : wlrs_main();
	$hosts = array( 'wlrs-check-' . strtolower( wp_generate_password( 5, false ) ) . '.' . $base );
	if ( $domain && substr( wlrs_main(), -strlen( $domain ) - 1 ) !== '.' . $domain ) {
		$hosts[] = $domain;
	}
	return wlrs_check( $hosts );
}
/** Tidies a typed name: "https://Bright Labels.example.com/" => "bright-labels". */
function wlrs_name_tidy( $v ) {
	$v = strtolower( remove_accents( trim( (string) $v ) ) );
	$v = preg_replace( '~^https?://|/.*$~', '', $v );
	$v = preg_replace( '/\.' . preg_quote( wlrs_base(), '/' ) . '$/', '', $v );
	return trim( substr( preg_replace( '/-+/', '-', preg_replace( '/[^a-z0-9]+/', '-', $v ) ), 0, 50 ), '-' );
}
/** What is wrong with a website's name, or an empty string. $old is the saved website, if any. */
function wlrs_name_problem( $slug, $old = null ) {
	if ( '' === $slug ) {
		return __( 'Write a name with letters or numbers.', 'resellerfront' );
	}
	if ( ! wlrs_name_ok( $slug ) || wlrs_main() === $slug . '.' . wlrs_base() ) {
		return __( 'This name is kept for email or the server. Choose another name.', 'resellerfront' );
	}
	$other = wlrs_site_by_name( $slug );
	if ( $other && $other->id !== ( $old ? $old->id : 0 ) ) {
		/* translators: %s: reseller name */
		return sprintf( __( '%s already uses this name. Choose another name.', 'resellerfront' ), $other->name );
	}
	return '';
}
/** The same for the name and an own domain, which are also opened to see whether they work. */
function wlrs_address_problem( $slug, $host, $old = null ) {
	$id  = $old ? $old->id : 0;
	$bad = wlrs_name_problem( $slug, $old );
	if ( $bad ) {
		return $bad;
	}
	if ( $host && ( ! $old || $old->host !== $host ) ) {
		$has = wlrs_hosts()[ $host ] ?? 0;
		if ( $has && $has !== $id || wlrs_opt( 'domain' ) === $host ) {
			return __( 'Another website already uses this domain.', 'resellerfront' );
		}
		$bad = wlrs_check( array( $host ) );
		if ( $bad ) {
			return $bad;
		}
	} elseif ( ! $host && wlrs_opt( 'sites' ) && ( ! $old || $old->slug !== $slug ) ) { // Something else on the domain may already answer there.
		$bad = wlrs_check( array( $slug . '.' . wlrs_base() ) );
		if ( $bad ) {
			return $bad;
		}
	}
	return '';
}
