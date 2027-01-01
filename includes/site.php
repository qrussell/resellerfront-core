<?php
/** The public pages of a reseller's website. */
defined( 'ABSPATH' ) || exit;

function wlrs_dispatch( $s, $path ) {
	$post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$x    = explode( '/', $path );
	if ( 'portal' === $x[0] ) { // Also before the website is live, so that the reseller can prepare it.
		wlrs_desk_route( $s, implode( '/', array_slice( $x, 1 ) ) );
	}
	if ( 'peek' === $x[0] && 2 === count( $x ) ) {
		wlrs_peek_ok( $s, $x[1] ) || wlrs_missing( $s );
		setcookie( 'wlrs_peek', $x[1], array( 'path' => (string) wp_parse_url( wlrs_url( $s ), PHP_URL_PATH ), 'secure' => 'https' === wlrs_scheme(), 'httponly' => true, 'samesite' => 'Lax' ) );
		wlrs_go( wlrs_url( $s ) );
	}
	do_action( 'wlrs_private_page', $s, $x, $post ); // Pages that open with a private link, also while the website is offline.
	if ( 'track' === $x[0] && 2 === count( $x ) ) { // These two keep working after a website goes offline.
		$q = wlrs_by_token( 'view', $x[1], $s->id );
		$q ? wlrs_send( $s, $q->number, wlrs_view_track( $s, $q ), array( 'private' => true ) ) : wlrs_missing( $s );
	}
	if ( 'approve' === $x[0] && 2 === count( $x ) ) {
		$q = wlrs_by_token( 'approve', $x[1], $s->id );
		if ( ! $q ) {
			wlrs_missing( $s );
		}
		if ( $post && isset( $_POST['approve'] ) ) { // phpcs:ignore -- the long random link grants access. A button, because mail scanners open links by themselves.
			wlrs_approve( $q, $s->name );
			wlrs_go( wlrs_url( $s, 'approve/' . $x[1] ) );
		}
		wlrs_send( $s, $q->number, wlrs_view_approve( $s, $q ), array( 'private' => true ) );
	}
	do_action( 'wlrs_dispatch', $s, $path );
	if ( ! $s->live && ! wlrs_peek( $s ) ) {
		wlrs_missing();
	}
	if ( 'robots.txt' === $path ) {
		header( 'Content-Type: text/plain' );
		echo $s->index ? "User-agent: *\nAllow: /\n" : "User-agent: *\nDisallow: /\n";
		exit;
	}
	if ( 'item' === $x[0] && 2 === count( $x ) ) {
		foreach ( wlrs_page_with( $s, 'catalog' ) ? wlrs_items( $s ) : array() as $i ) {
			if ( $i->slug === $x[1] ) {
				wlrs_send( $s, $i->name, wlrs_view_item( $s, $i ), array( 'about' => $i->text ) );
			}
		}
		wlrs_missing( $s );
	}
	foreach ( wlrs_pages( $s ) as $p ) {
		if ( $p->slug !== $path ) {
			continue;
		}
		$ctx = array( 'get' => wp_unslash( $_GET ) ); // phpcs:ignore -- fills in the form, nothing more.
		if ( $post && wlrs_has( $p, 'form' ) ) {
			$ctx = $s->live ? wlrs_form_post( $s, $p ) : array( 'f' => wlrs_form_clean( wp_unslash( $_POST ), $s ), 'e' => array( 'form' => __( 'The website isn\'t live yet, so this was not sent.', 'resellerfront' ) ) ); // phpcs:ignore
		}
		wlrs_send( $s, wlrs_fill( $p->title, $s ), wlrs_sections( $s, $p, $ctx ), array( 'page' => $p, 'embed' => isset( $_GET['embed'] ) && ! wlrs_has( $p, 'form' ), 'status' => empty( $ctx['e'] ) ? 200 : 422 ) ); // phpcs:ignore
	}
	if ( 'search' === $path ) {
		$q = isset( $_GET['q'] ) ? wlrs_line( wp_unslash( $_GET['q'] ), 80 ) : ''; // phpcs:ignore -- looks something up, nothing more.
		wlrs_send( $s, __( 'Search', 'resellerfront' ), wlrs_view_search( $s, $q ), array( 'private' => true, 'about' => __( 'Search', 'resellerfront' ) ) );
	}
	wlrs_missing( $s );
}
function wlrs_has( $p, $type ) {
	foreach ( $p->sections as $x ) {
		if ( $x['on'] && $x['type'] === $type ) {
			return true;
		}
	}
	return false;
}

/* ---------- Page shell ---------- */

function wlrs_html( $s, $title, $body, $o = array() ) {
	$page  = $o['page'] ?? null;
	$embed = ! empty( $o['embed'] );
	$logo  = wlrs_pic_url( $s->logo, 'medium' );
	$name  = $page && $page->home ? $s->name : $title . ' | ' . $s->name;
	$about = $o['about'] ?? '';
	foreach ( $page && ! $about ? $page->sections : array() as $x ) {
		$about = $about ? $about : wlrs_fill( $x['on'] ? ( $x['set']['text'] ?? ( $x['set']['body'] ?? '' ) ) : '', $s );
	}
	$private = ! empty( $o['private'] ) || ! $s->index || ! wlrs_origin( $s ) || $embed;
	$link    = function ( $p ) use ( $s, $page ) {
		return '<a href="' . esc_url( wlrs_url( $s, $p->slug ) ) . '"' . ( $page && $page->id === $p->id ? ' aria-current="page"' : '' ) . '>' . esc_html( wlrs_fill( $p->title, $s ) ) . '</a>';
	};
	$menu = '';
	$foot = '';
	$arts = in_array( 'home', wp_list_pluck( wlrs_pages( $s ), 'place' ), true );
	foreach ( $s->live || ! empty( $GLOBALS['wlrs_preview'] ) || ! empty( $GLOBALS['wlrs_peek'] ) ? wlrs_pages( $s ) : array() as $p ) {
		if ( ! $arts && ! array_diff( wp_list_pluck( $p->sections, 'type' ), array( 'cards' ) ) ) {
			continue; // A list of articles without any.
		}
		'menu' === $p->place && ! $p->home && $menu .= $link( $p );
		in_array( $p->place, array( 'menu', 'footer' ), true ) && ! $p->home && $foot .= $link( $p );
	}
	if ( $s->site ) {
		$menu .= '<a href="' . esc_url( $s->site ) . '">' . esc_html__( 'Main website', 'resellerfront' ) . '</a>';
	}
	$here = $page && wlrs_has( $page, 'form' );
	ob_start();
	?><!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $name ); ?></title>
<?php echo empty( $GLOBALS['wlrs_preview'] ) ? '' : '<meta name="preview" content="1">'; ?>
<?php echo $private ? '<meta name="robots" content="noindex, nofollow">' : '<link rel="canonical" href="' . esc_url( wlrs_url( $s, wlrs_path_here() ) ) . '">'; ?>
<?php echo $about ? '<meta name="description" content="' . esc_attr( wp_html_excerpt( wlrs_md( $about ), 155, '…' ) ) . '">' : ''; ?>
<link rel="icon" href="<?php echo $logo ? esc_url( $logo ) : 'data:,'; ?>">
<?php wlrs_print_files( 'site', 'css', wlrs_design_css( $s ) ); ?>
</head>
<body class="<?php echo esc_attr( wlrs_design_class( $s ) . ( $embed ? ' embed' : '' ) ); ?>">
	<?php if ( ! $embed ) : ?>
<a class="skip" href="#main"><?php esc_html_e( 'Skip to the content', 'resellerfront' ); ?></a>
<header class="top"><div class="w">
<a class="brand" href="<?php echo esc_url( wlrs_url( $s ) ); ?>"><?php echo $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $s->name ) . '">' : esc_html( $s->name ); ?></a>
		<?php if ( $menu ) : ?>
<button type="button" class="burger" aria-expanded="false" aria-controls="menu" hidden><?php esc_html_e( 'Menu', 'resellerfront' ); ?></button>
<nav id="menu"><?php echo $menu; // phpcs:ignore -- escaped above. ?></nav>
		<?php endif; ?>
		<?php echo $here || empty( $page ) && empty( $o['about'] ) ? '' : wlrs_btn( $s, 'btn small' ); // phpcs:ignore ?>
</div></header>
	<?php endif; ?>
	<?php echo empty( $GLOBALS['wlrs_peek'] ) ? '' : '<p class="draft">' . esc_html__( 'Only you can see this website. It isn\'t live yet.', 'resellerfront' ) . '</p>'; ?>
<main id="main"<?php echo $page && $page->home ? ' class="home"' : ''; ?>><?php echo $body; // phpcs:ignore -- escaped where it is made. ?></main>
	<?php if ( ! $embed ) : ?>
<footer><div class="w"><p><b><?php echo esc_html( $s->name ); ?></b><?php echo $s->phone ? '<br>' . wlrs_contact( $s->phone ) : ''; // phpcs:ignore ?><?php echo $s->email ? '<br>' . wlrs_contact( $s->email ) : ''; // phpcs:ignore ?><?php echo $s->hours ? '<br>' . esc_html( $s->hours ) : ''; ?></p>
		<?php echo $foot ? '<nav aria-label="' . esc_attr__( 'More pages', 'resellerfront' ) . '">' . $foot . '</nav>' : ''; // phpcs:ignore ?></div></footer>
	<?php endif; ?>
<?php wlrs_print_files( 'site', 'js' ); ?>
</body>
</html>
	<?php
	return ob_get_clean();
}
function wlrs_send( $s, $title, $body, $o = array() ) {
	status_header( $o['status'] ?? 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	if ( empty( $o['embed'] ) ) {
		header( "Content-Security-Policy: frame-ancestors 'self'" );
	}
	if ( ! empty( $o['private'] ) || ! $s->index || ! wlrs_origin( $s ) ) {
		header( 'X-Robots-Tag: noindex, nofollow' );
	}
	echo wlrs_html( $s, $title, $body, $o ); // phpcs:ignore -- escaped where it is made.
	exit;
}
/** A page that names nobody. */
function wlrs_plain( $title, $text, $status ) {
	status_header( $status );
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header_remove( 'Link' );
	echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><link rel="icon" href="data:,"><title>' . esc_html( $title ) . '</title><style>body{margin:0;min-height:100vh;display:grid;place-content:center;padding:24px;font:18px/1.55 system-ui,sans-serif;color:#1c1c1c}h1{font-size:30px;line-height:1.2;margin:0 0 12px}p{margin:0;max-width:46ch}</style></head><body><main><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p></main></body></html>';
	exit;
}
function wlrs_missing( $s = null ) {
	if ( $s && $s->live ) {
		wlrs_send( $s, __( 'Page not found', 'resellerfront' ), '<section class="part"><div class="w"><h1>' . esc_html__( 'Page not found', 'resellerfront' ) . '</h1><p>' . esc_html__( 'The link may be old or incomplete.', 'resellerfront' ) . ' <a href="' . esc_url( wlrs_url( $s ) ) . '">' . esc_html__( 'Go to the home page', 'resellerfront' ) . '</a></p></div></section>', array( 'status' => 404, 'private' => true ) );
	}
	wlrs_plain( __( 'Page not found', 'resellerfront' ), __( 'Check the link, or ask the company that sent you here.', 'resellerfront' ), 404 );
}

/* ---------- Single pages ---------- */

function wlrs_view_item( $s, $i ) {
	$btn = wlrs_btn( $s, 'btn', array( 'item' => $i->id ) );
	$fix = wlrs_item_fixes( $s, $i );
	return '<section class="part"><div class="w"><div class="duo left">' . wlrs_img( $i->pic ) . '<div class="prose"><h1>' . esc_html( $i->name ) . '</h1>' . ( '' !== $i->price ? '<p class="price">' . esc_html( wlrs_price_shown( $i->price, $s ) ) . '</p>' : '' ) . wlrs_md( wlrs_fill( $i->text, $s ) ) . ( $i->code ? '<p class="note">' . esc_html__( 'Code:', 'resellerfront' ) . ' ' . esc_html( $i->code ) . '</p>' : '' ) . wlrs_downloads( $i ) . ( $btn ? "<p>$btn</p>" : '' ) . '</div></div></div></section>' . ( $fix ? '<section class="part"><div class="w"><h2>' . esc_html__( 'Try this first', 'resellerfront' ) . '</h2><ul class="links">' . $fix . '</ul></div></section>' : '' );
}
function wlrs_details( $q ) {
	$o = '';
	foreach ( $q->items as $n => $x ) {
		$o .= ( count( $q->items ) > 1 ? '<h3>' . esc_html( ( wlrs_opt( 'item' ) ? wlrs_opt( 'item' ) : __( 'Item', 'resellerfront' ) ) . ' ' . ( $n + 1 ) ) . '</h3>' : '' ) . '<dl class="sum">';
		foreach ( $x as $p ) {
			$o .= '<dt>' . esc_html( $p[0] ) . '</dt><dd>' . nl2br( esc_html( $p[1] ) ) . '</dd>';
		}
		$o .= '</dl>';
	}
	return $o;
}
function wlrs_details_once( $q ) {
	$o = '<dl class="sum"><dt>' . esc_html__( 'Name', 'resellerfront' ) . '</dt><dd>' . esc_html( $q->name ) . '</dd><dt>' . esc_html__( 'Email', 'resellerfront' ) . '</dt><dd>' . esc_html( $q->email ) . '</dd>';
	foreach ( $q->once as $p ) {
		$o .= '<dt>' . esc_html( $p[0] ) . '</dt><dd>' . nl2br( esc_html( $p[1] ) ) . '</dd>';
	}
	return $o . '</dl>';
}
/** Where customers send things, for a business that asks for it. */
function wlrs_ship_to( $q, $s ) {
	return trim( strtr( wlrs_fill( str_replace( '{package}', $s->ship ? $s->ship : $s->name, wlrs_opt( 'ship' ) ), $s ), array( '{number}' => $q->number ) ) );
}
function wlrs_view_track( $s, $q ) {
	$steps = wlrs_statuses();
	$keys  = array_map( 'strval', array_keys( $steps ) );
	$at    = array_search( $q->status, $keys, true );
	$gone  = WLRS_CANCELLED === $q->status;
	$first = 0 === $at;
	$ship  = $first ? wlrs_ship_to( $q, $s ) : '';
	$ends  = in_array( $q->status, wlrs_ended(), true );
	/*
	 * What an add-on can change on this page: title and text at the top, top and more (HTML before and after the sentence about approval),
	 * wait (say that the work starts after approval) and pay (the address of the button, or empty).
	 */
	$v  = (object) apply_filters( 'wlrs_track_view', array(
		'title' => $gone ? __( 'This request was cancelled', 'resellerfront' ) : wlrs_status_name( $q->status ),
		'text'  => $gone ? __( 'Contact us with any questions.', 'resellerfront' ) : wlrs_fill( $steps[ $q->status ] ?? '', $s ),
		'top'   => '',
		'wait'  => $s->approve && ! $q->ok && ! $gone,
		'more'  => '',
		'pay'   => $s->pay && ! $q->ok && ! $ends ? strtr( $s->pay, array( '{number}' => rawurlencode( $q->number ), '{amount}' => '' ) ) : '',
	), $s, $q );
	$o  = '<section class="hero h-light private"><div class="fill"><div class="w"><div class="say"><p class="num">' . esc_html( $q->number ) . '</p><h1>' . esc_html( $v->title ) . '</h1><div class="lede"><p>' . esc_html( $v->text ) . '</p></div>';
	$o .= '' !== $q->public ? '<div class="msg">' . wlrs_md( $q->public ) . '</div>' : '';
	$o .= $v->top . ( $v->wait ? '<p>' . esc_html__( 'Work starts once your request is confirmed.', 'resellerfront' ) . '</p>' : '' ) . $v->more;
	$o .= ( $v->pay ? '<p><a class="btn" href="' . esc_url( $v->pay ) . '">' . esc_html__( 'Pay now', 'resellerfront' ) . '</a></p>' : '' ) . '</div></div></div></section><section class="part"><div class="w">';
	if ( ! $gone && false !== $at ) {
		$o .= '<ol class="track">';
		foreach ( $keys as $i => $k ) {
			$o .= '<li class="' . ( $i < $at ? 'done' : ( $i === $at ? 'now' : '' ) ) . '"' . ( $i === $at ? ' aria-current="step"' : '' ) . '>' . esc_html( $k ) . '</li>';
		}
		$o .= '</ol>';
	}
	$o .= '<div class="slip"><div class="slip-top"><div><p>' . esc_html( $s->name ) . '</p><strong>' . esc_html( $q->number ) . '</strong></div>' . wlrs_barcode( $q->number ) . '</div>';
	$o .= $ship ? '<h2>' . esc_html__( 'Send it to', 'resellerfront' ) . '</h2><address>' . nl2br( esc_html( $ship ) ) . '</address><p>' . esc_html__( 'Print this page and put it in the box.', 'resellerfront' ) . '</p>' : '';
	$o .= '<h2>' . esc_html__( 'Your request', 'resellerfront' ) . '</h2>' . wlrs_details( $q ) . '<h2>' . esc_html__( 'Your details', 'resellerfront' ) . '</h2>' . wlrs_details_once( $q ) . '<p class="note">' . esc_html( $q->date ) . '</p></div>';
	return $o . '<p class="noprint"><button type="button" class="btn plain" id="print" hidden>' . esc_html__( 'Print this page', 'resellerfront' ) . '</button></p></div></section>';
}
function wlrs_view_approve( $s, $q ) {
	$why = wlrs_approve_why( $q, $s );
	$can = '' === $why;
	/* translators: %s: request number */
	$o = '<section class="part"><div class="w"><h1>' . esc_html( $q->ok ? sprintf( __( '%s is approved', 'resellerfront' ), $q->number ) : sprintf( __( 'Approve %s?', 'resellerfront' ), $q->number ) ) . '</h1><p>' . esc_html( $q->ok ? __( 'Thank you. The work can start.', 'resellerfront' ) : ( $can ? __( 'Work starts once you approve this request. Check first that your customer has paid you, if you ask for that.', 'resellerfront' ) : $why ) ) . '</p>' . wlrs_details( $q ) . wlrs_details_once( $q );
	return $o . ( $can ? '<form method="post"><p><button class="btn" name="approve" value="1">' . esc_html__( 'Approve this request', 'resellerfront' ) . '</button></p></form>' : '' ) . '</div></section>';
}
/** Code 128 (set B) as a drawing, so that a scanner can read the number. */
function wlrs_barcode( $text ) {
	if ( ! preg_match( '/^[ -~]{1,40}$/', $text ) ) {
		return '';
	}
	$w = explode( ' ', '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232 2331112' );
	$c = array( 104 );
	$t = 104;
	foreach ( str_split( $text ) as $i => $ch ) {
		$c[] = ord( $ch ) - 32;
		$t  += ( $i + 1 ) * ( ord( $ch ) - 32 );
	}
	$c[] = $t % 103;
	$c[] = 106;
	$x   = 10;
	$d   = '';
	foreach ( $c as $code ) {
		foreach ( str_split( $w[ $code ] ) as $i => $n ) {
			$d .= $i % 2 ? '' : "M$x 0h{$n}v40h-{$n}z";
			$x += (int) $n;
		}
	}
	return '<svg class="bc" viewBox="0 0 ' . ( $x + 10 ) . ' 40" preserveAspectRatio="none" role="img" aria-label="' . esc_attr( $text ) . '" shape-rendering="crispEdges"><path d="' . $d . '"/></svg>';
}

/* ---------- Looking at a website before it is live ---------- */

/** A link that lets the owner see a draft for two hours. */
function wlrs_peek_url( $s ) {
	$x = time() + 2 * HOUR_IN_SECONDS;
	return wlrs_url( $s, 'peek/' . $x . '-' . hash_hmac( 'sha256', "wlrs-peek|{$s->id}|$x", wp_salt() ) );
}
function wlrs_peek_ok( $s, $v ) {
	return is_string( $v ) && preg_match( '/^(\d{10})-([0-9a-f]{64})$/', $v, $m ) && $m[1] > time() && hash_equals( hash_hmac( 'sha256', "wlrs-peek|{$s->id}|{$m[1]}", wp_salt() ), $m[2] );
}
/** May this visitor see the draft? The reseller who is signed in, or the owner with a link. */
function wlrs_peek( $s ) {
	if ( wlrs_peek_ok( $s, $_COOKIE['wlrs_peek'] ?? '' ) || wlrs_me( $s ) ) { // phpcs:ignore -- checked against a signature.
		$GLOBALS['wlrs_peek'] = true;
		return true;
	}
	return false;
}
