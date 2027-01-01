<?php
/** The owner's portal, on the main website: websites, requests, catalog, page templates and settings. */
defined( 'ABSPATH' ) || exit;

function wlrs_owner_route( $path ) {
	do_action( 'wlrs_owner_open_page', explode( '/', $path ) ); // Pages that need no sign-in. They end the request.
	$me = wlrs_me( null );
	if ( ! $me ) {
		wlrs_signin( null, $path );
	}
	$post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$in   = $post ? wp_unslash( $_POST ) : array(); // phpcs:ignore -- checked with wlrs_key_ok().
	if ( $post && ! wlrs_key_ok( $me ) ) {
		wlrs_plain( __( 'Please try again', 'resellerfront' ), __( 'Go back, open the page again and repeat what you did.', 'resellerfront' ), 403 );
	}
	if ( 'signout' === ( $in['do'] ?? '' ) ) {
		wlrs_signout( $me );
	}
	if ( 'upload' === ( $in['do'] ?? '' ) && 0 !== strpos( $path, 'sites/' ) ) {
		wlrs_upload( $me );
	}
	if ( '' === wlrs_opt( 'setup' ) ) {
		wlrs_owner_setup( $me, $in );
	}
	$x = explode( '/', $path );
	if ( 'sites' === $x[0] ) {
		wlrs_owner_site( $me, $x[1] ?? '', implode( '/', array_slice( $x, 2 ) ), $in );
	}
	do_action( 'wlrs_owner_route', $me, $x, $in ); // Screens of add-ons, which end the request.
	$call = array( '' => 'websites', 'in' => 'websites', 'requests' => 'requests', 'catalog' => 'catalog', 'pages' => 'tpls', 'articles' => 'articles', 'settings' => 'settings', 'export' => 'export' )[ $x[0] ] ?? '';
	if ( ! $call ) {
		wlrs_missing();
	}
	call_user_func( 'wlrs_owner_' . $call, $me, $x[1] ?? '', $in );
}

/* ---------- First steps ---------- */

function wlrs_owner_setup( $me, $in ) {
	if ( isset( $in['setup'] ) && is_string( $in['setup'] ) ) {
		wlrs_opt_set( array( 'name' => wlrs_line( $in['name'] ?? '' ), 'email' => sanitize_email( wlrs_line( $in['email'] ?? '' ) ) ) );
		if ( wlrs_setup_apply( $in['setup'], ! empty( $in['examples'] ) ) ) {
			wlrs_go( wlrs_owner_url( '', array( 'ok' => 'setup' ) ) );
		}
	}
	$o = '<h1>' . esc_html__( 'What does your business do?', 'resellerfront' ) . '</h1><p>' . esc_html__( 'This fills in the words, the request form, the progress steps and a set of page templates. You can change all of it later.', 'resellerfront' ) . '</p><form method="post" class="box">' . wlrs_key( $me ) . '<fieldset class="choices"><legend>' . esc_html__( 'Closest match', 'resellerfront' ) . '</legend>';
	$n = 0;
	foreach ( wlrs_setups() as $k => $s ) {
		$o .= '<label><input type="radio" name="setup" value="' . esc_attr( $k ) . '" required' . checked( 0 === $n++, true, false ) . '><b>' . esc_html( $s['name'] ) . '</b><span>' . esc_html( $s['about'] ) . '</span></label>';
	}
	$o .= '</fieldset>' . wlrs_in( __( 'Your business name', 'resellerfront' ), 'name', html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ), 'text', __( 'Shown only to you. The privacy check makes sure it stays off resellers\' websites.', 'resellerfront' ) ) . wlrs_in( __( 'Email for new requests', 'resellerfront' ), 'email', $me->email, 'email' ) . wlrs_in( __( 'Add a few examples to the catalog', 'resellerfront' ), 'examples', '1', 'tick' ) . '<p class="end"><button class="b main">' . esc_html__( 'Continue', 'resellerfront' ) . '</button></p></form>';
	wlrs_bare( __( 'Set up', 'resellerfront' ), $o );
}

/* ---------- Websites ---------- */

function wlrs_owner_websites( $me ) {
	$all = wlrs_sites();
	$new = wlrs_a( wlrs_owner_url( 'sites/new' ), __( 'Create a website', 'resellerfront' ), 'b main' );
	$o   = wlrs_h1( __( 'Reseller websites', 'resellerfront' ), $all ? $new : '' );
	$o  .= apply_filters( 'wlrs_websites_top', '', $me );
	if ( ! wlrs_opt( 'sites' ) ) {
		$o .= '<p class="note wait">' . esc_html__( 'Websites open at an address on your own domain for now, so customers can see who is behind them. Set up a neutral domain to change that.', 'resellerfront' ) . ' ' . wlrs_a( wlrs_owner_url( 'settings/addresses' ), __( 'Set up addresses', 'resellerfront' ), 'lnk' ) . '</p>';
	}
	if ( ! $all ) {
		wlrs_ui( $me, __( 'Websites', 'resellerfront' ), $o . '<div class="box empty"><h2>' . esc_html__( 'Create the first reseller website', 'resellerfront' ) . '</h2><p>' . esc_html__( 'You need the reseller\'s name. The logo, words and pages can follow, from you or from the reseller.', 'resellerfront' ) . '</p>' . $new . '</div>', '' );
	}
	$join = array_filter( $all, 'wlrs_pending' );
	$o   .= $join ? apply_filters( 'wlrs_websites_pending', '', $join, $me ) : '';
	$all = array_udiff( $all, $join, function ( $a, $b ) {
		return $a->id <=> $b->id;
	} );
	$o  .= $join && $all ? '<h2>' . esc_html__( 'Websites', 'resellerfront' ) . '</h2>' : '';
	$o  .= '<ul class="list">';
	foreach ( $all as $s ) {
		$n  = wlrs_requests( $s->id, '', 'open', 1, 1 )[1];
		$o .= '<li><div><b><a href="' . esc_url( wlrs_owner_url( 'sites/' . $s->id ) ) . '">' . esc_html( $s->name ) . '</a></b><span>' . esc_html( wlrs_address( $s ) ) . '</span></div><div class="acts">' . ( $n ? wlrs_a( wlrs_owner_url( 'requests', array( 'site' => $s->id, 'status' => 'open' ) ), sprintf( /* translators: %d: number of requests */ _n( '%d open request', '%d open requests', $n, 'resellerfront' ), $n ), 'lnk' ) : '' ) . ( 'shop' === ( $s->want['state'] ?? '' ) ? '<span class="tag wait">' . esc_html__( 'Domain to add', 'resellerfront' ) . '</span>' : '' ) . '<span class="tag' . ( $s->live ? '' : ' off' ) . '">' . esc_html( $s->live ? __( 'Live', 'resellerfront' ) : __( 'Offline', 'resellerfront' ) ) . '</span></div></li>';
	}
	wlrs_ui( $me, __( 'Websites', 'resellerfront' ), $o . '</ul>', '' );
}
/** The heading and tabs above every screen of one website. */
function wlrs_site_head( $s, $tab ) {
	$o = wlrs_h1( $s->name, ( $s->live ? wlrs_a( wlrs_url( $s ), __( 'Open the website', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) : wlrs_a( wlrs_peek_url( $s ), __( 'See the website', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) . '<span class="tag off">' . esc_html__( 'Offline', 'resellerfront' ) . '</span>' ), array( wlrs_owner_url(), __( 'All websites', 'resellerfront' ) ) ) . '<nav class="tabs">';
	foreach ( (array) apply_filters( 'wlrs_site_tabs', array( 'pages' => __( 'Pages', 'resellerfront' ), 'articles' => __( 'Articles', 'resellerfront' ), 'design' => __( 'Design', 'resellerfront' ), 'catalog' => __( 'Catalog', 'resellerfront' ), 'details' => __( 'Contact details', 'resellerfront' ), 'access' => __( 'Address and access', 'resellerfront' ) ), $s ) as $k => $t ) {
		$o .= '<a href="' . esc_url( wlrs_owner_url( 'sites/' . $s->id . '/' . $k ) ) . '"' . ( $k === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $t ) . '</a>';
	}
	return $o . '</nav>';
}
function wlrs_owner_site( $me, $id, $path, $in ) {
	if ( 'new' === $id ) {
		wlrs_owner_site_new( $me, $in );
	}
	$s = wlrs_site( (int) $id );
	if ( ! $s ) {
		wlrs_missing();
	}
	do_action( 'wlrs_owner_site_route', $me, $s, $path, $in );
	if ( 'access' === $path ) {
		wlrs_owner_access( $me, $s, $in );
	}
	$in && wlrs_site_do( $me, $s, $path, $in );
	wlrs_site_screen( $me, $s, $path );
}
function wlrs_owner_site_new( $me, $in ) {
	$name = wlrs_line( $in['name'] ?? '' );
	$slug = wlrs_name_tidy( ! empty( $in['slug'] ) && is_string( $in['slug'] ) ? $in['slug'] : $name );
	if ( $in ) {
		$to  = wlrs_emails( $in['login'] ?? '' );
		$bad = (string) apply_filters( 'wlrs_site_new_problem', '', $in, $to );
		$bad = $bad ? $bad : ( '' === $name ? __( 'Add the reseller\'s name.', 'resellerfront' ) : wlrs_address_problem( $slug, '' ) );
		if ( ! $bad ) {
			$new = wlrs_site_make( $name, $slug, $to, (array) ( $in['tpl'] ?? array() ), is_string( $in['preset'] ?? '' ) ? $in['preset'] ?? '' : '', (array) apply_filters( 'wlrs_site_new_set', array(), $in, $to ) );
			do_action( 'wlrs_site_new', $new, $in, $to );
			wlrs_go( wlrs_owner_url( 'sites/' . $new . '/pages', array( 'ok' => 'added' ) ) );
		}
		$GLOBALS['wlrs_bad'] = $bad;
	}
	$o = wlrs_h1( __( 'Create a website', 'resellerfront' ), '', array( wlrs_owner_url(), __( 'All websites', 'resellerfront' ) ) ) . '<form method="post" class="box narrow">' . wlrs_key( $me ) . wlrs_in( __( 'Reseller\'s name', 'resellerfront' ), 'name', $name, 'text', '', array(), 'required maxlength="100"' ) . wlrs_slug_in( $in['slug'] ?? '', __( 'Leave empty to use their name.', 'resellerfront' ) ) . wlrs_in( __( 'Reseller\'s email', 'resellerfront' ), 'login', $in['login'] ?? '', 'text', __( 'They sign in to their own portal with it and get an email for each request. Separate several addresses with a comma.', 'resellerfront' ) ) . apply_filters( 'wlrs_site_new_fields', '', $in ) . wlrs_in( __( 'Design to start with', 'resellerfront' ), 'preset', is_string( $in['preset'] ?? '' ) ? $in['preset'] ?? 'clear' : 'clear', 'pick', __( 'You and the reseller can change every part of it later.', 'resellerfront' ), wp_list_pluck( wlrs_presets(), 'name' ) ) . '<fieldset class="f"><legend>' . esc_html__( 'Pages to start with', 'resellerfront' ) . '</legend>';
	foreach ( wlrs_tpls() as $t ) {
		$o .= $t->home ? '' : '<div class="tick"><label><input type="checkbox" name="tpl[]" value="' . $t->id . '"' . checked( $in ? in_array( (string) $t->id, (array) ( $in['tpl'] ?? array() ), true ) : (bool) $t->auto, true, false ) . '> ' . esc_html( str_replace( '{reseller}', __( 'the reseller', 'resellerfront' ), $t->title ) ) . '</label></div>';
	}
	wlrs_ui( $me, __( 'Create a website', 'resellerfront' ), $o . '</fieldset><p class="end"><button class="b main">' . esc_html__( 'Create', 'resellerfront' ) . '</button></p></form>', '' );
}
function wlrs_slug_in( $v, $hint ) {
	$on = wlrs_opt( 'sites' );
	return wlrs_in( $on ? __( 'Subdomain', 'resellerfront' ) : __( 'Name in the address', 'resellerfront' ), 'slug', is_string( $v ) ? $v : '', 'text', ( $on ? 'name.' . wlrs_base() : preg_replace( '~^https?://~', '', home_url( WLRS_PATH . '/name' ) ) ) . '. ' . $hint, array(), 'maxlength="60" autocapitalize="none" spellcheck="false"' );
}
function wlrs_owner_access( $me, $s, $in ) {
	$do = $in['do'] ?? '';
	if ( 'drop' === $do ) {
		wp_trash_post( $s->id );
		wlrs_hosts_build();
		wlrs_go( wlrs_owner_url( '', array( 'ok' => 'gone' ) ) );
	}
	$link = '';
	$bad  = wlrs_want_owner_do( $s, $in );
	if ( null !== $bad ) {
		$wait = $bad;
	} elseif ( 'link' === $do || 'invite' === $do ) {
		$to = is_string( $in['to'] ?? '' ) ? $in['to'] ?? '' : '';
		if ( in_array( $to, $s->login, true ) ) {
			$link = wlrs_link_new( $s, $to, 7 * DAY_IN_SECONDS / 60 );
			if ( 'invite' === $do ) {
				/* translators: %s: reseller name */
				wlrs_mail( $to, sprintf( __( 'Your website: %s', 'resellerfront' ), $s->name ), __( 'Your website is ready for you. Sign in to change its words, pictures and pages, and to follow your customers\' requests.', 'resellerfront' ) . "\n\n" . $link . "\n\n" . __( 'The link works once, within 7 days. After that, sign in here with your email address:', 'resellerfront' ) . "\n" . wlrs_url( $s, 'portal' ), wlrs_opt( 'email' ), $s->name );
				wlrs_go( wlrs_owner_url( 'sites/' . $s->id . '/access', array( 'ok' => 'mailed' ) ) );
			}
		}
	} elseif ( $in ) {
		$old      = clone $s;
		$s->name  = wlrs_line( $in['name'] ?? '' );
		$s->slug  = wlrs_name_tidy( ! empty( $in['slug'] ) && is_string( $in['slug'] ) ? $in['slug'] : $s->name );
		$s->host  = wlrs_clean_domain( $in['host'] ?? '' );
		$s->login = wlrs_emails( $in['login'] ?? '' );
		$s->ship  = wlrs_line( $in['ship'] ?? '' );
		$s->need  = array_values( array_filter( (array) ( $in['need'] ?? array() ), 'is_string' ) );
		foreach ( array( 'approve', 'index' ) as $k ) {
			$s->$k = empty( $in[ $k ] ) ? '' : '1';
		}
		$go      = 'live' === $do ? (string) apply_filters( 'wlrs_publish_at', '', $old ) : ''; // An add-on can have its own screen for publishing this website.
		$s->live = 'live' === $do && ! $go || 'save' === $do && $s->live;
		$bad     = '' === $s->name ? __( 'Add the reseller\'s name.', 'resellerfront' ) : wlrs_address_problem( $s->slug, $s->host, $old );
		$bad     = ! $bad && '' === $s->host && '' !== trim( wlrs_line( $in['host'] ?? '' ) ) ? __( 'Write their own domain like example.com.', 'resellerfront' ) : $bad;
		if ( ! $bad ) {
			wlrs_moved( $s, $old );
			wlrs_site_save( $s );
			do_action( 'wlrs_access_saved', $s, $old );
			$go && wlrs_go( $go );
			wlrs_go( wlrs_owner_url( 'sites/' . $s->id . '/access', array( 'ok' => 'live' === $do ? 'live' : ( 'off' === $do ? 'draft' : 'saved' ) ) ) );
		}
		$GLOBALS['wlrs_bad'] = $bad;
		$s->live             = $old->live;
	}
	$shown = clone $s;
	$s     = wlrs_site( $s->id ); // What is saved, for everything except the form.
	$o     = wlrs_site_head( $s, 'access' );
	if ( $link ) {
		$o .= '<div class="note">' . wlrs_copy( __( 'This link signs them in once, within 7 days.', 'resellerfront' ), $link ) . '</div>';
	}
	$o .= wlrs_want_owner( $me, $s, $wait ?? '' );
	$o .= '<form method="post" class="box narrow">' . wlrs_key( $me ) . '<h2>' . esc_html__( 'Website', 'resellerfront' ) . '</h2><p>' . ( $s->live ? '<span class="tag">' . esc_html__( 'Live', 'resellerfront' ) . '</span> ' . wlrs_a( wlrs_url( $s ), wlrs_address( $s ), 'lnk' ) : '<span class="tag off">' . esc_html__( 'Offline', 'resellerfront' ) . '</span> ' . esc_html__( 'Nobody can open it except you and the reseller\'s portal.', 'resellerfront' ) ) . '</p>'
		. wlrs_in( __( 'Reseller\'s name', 'resellerfront' ), 'name', $shown->name, 'text', '', array(), 'required maxlength="100"' ) . wlrs_slug_in( $shown->slug, __( 'After a change, the earlier name keeps leading to the website.', 'resellerfront' ) )
		. wlrs_in( __( 'Their own domain (optional)', 'resellerfront' ), 'host', $shown->host ? $shown->host : ( empty( $GLOBALS['wlrs_bad'] ) ? '' : wlrs_line( $in['host'] ?? '' ) ), 'text', __( 'The domain has to point to this server first, with a certificate for it. Saving tests that.', 'resellerfront' ), array(), 'placeholder="example.com" autocapitalize="none" spellcheck="false"' )
		. wlrs_in( __( 'Search engines may list this website', 'resellerfront' ), 'index', $shown->index, 'tick', __( 'Works only at a neutral domain or their own domain.', 'resellerfront' ) )
		. '<h2>' . esc_html__( 'Reseller', 'resellerfront' ) . '</h2>' . wlrs_in( __( 'Who can sign in to the reseller\'s portal', 'resellerfront' ), 'login', implode( ', ', $shown->login ), 'text', __( 'Email addresses, separated with a comma. Each one also gets an email for every request.', 'resellerfront' ) )
		. wlrs_in( __( 'The reseller approves each request before work starts', 'resellerfront' ), 'approve', $shown->approve, 'tick', __( 'For example, once the customer has paid them.', 'resellerfront' ) );
	if ( '' !== wlrs_opt( 'ship' ) ) {
		$o .= wlrs_in( __( 'Name on packages', 'resellerfront' ), 'ship', $shown->ship, 'text', __( 'Customers write this name above your street address. Leave empty to use the reseller\'s name.', 'resellerfront' ) );
	}
	$opt = array_filter( (array) wlrs_opt( 'fields' ), function ( $f ) {
		return ! $f['req'];
	} );
	if ( $opt ) {
		$o .= '<fieldset class="f"><legend>' . esc_html__( 'Also required on this website\'s form', 'resellerfront' ) . '</legend>';
		foreach ( $opt as $f ) {
			$o .= '<div class="tick"><label><input type="checkbox" name="need[]" value="' . esc_attr( $f['id'] ) . '"' . checked( in_array( $f['id'], $shown->need, true ), true, false ) . '> ' . esc_html( $f['label'] ) . '</label></div>';
		}
		$o .= '</fieldset>';
	}
	$o .= '<p class="end acts">' . ( $s->live ? wlrs_save_btn() . '<button class="b" name="do" value="off" data-ask="' . esc_attr__( 'Take this website offline? Its address stops working until you publish it again.', 'resellerfront' ) . '">' . esc_html__( 'Take offline', 'resellerfront' ) . '</button>' : '<button class="b main" name="do" value="live">' . esc_html__( 'Publish the website', 'resellerfront' ) . '</button>' . wlrs_save_btn( __( 'Save without publishing', 'resellerfront' ) ) ) . '</p></form>';
	if ( $s->login ) {
		$o .= '<form method="post" class="box narrow">' . wlrs_key( $me ) . '<h2>' . esc_html__( 'Send them their portal', 'resellerfront' ) . '</h2>' . wlrs_in( __( 'To', 'resellerfront' ), 'to', '', 'pick', '', array_combine( $s->login, $s->login ) ) . '<p class="acts"><button class="b" name="do" value="invite">' . esc_html__( 'Email a sign-in link', 'resellerfront' ) . '</button><button class="b" name="do" value="link">' . esc_html__( 'Show a link to copy', 'resellerfront' ) . '</button></p></form>';
	}
	$o .= '<div class="box narrow"><h2>' . esc_html__( 'Privacy check', 'resellerfront' ) . '</h2>';
	$t  = wlrs_traces( $s );
	foreach ( $t as $page => $words ) {
		/* translators: 1: page name, 2: words */
		$o .= '<p class="note bad">' . esc_html( sprintf( __( '%1$s shows: %2$s', 'resellerfront' ), $page, implode( ', ', $words ) ) ) . '</p>';
	}
	$o .= $t ? '' : '<p>' . esc_html__( 'None of the words on your list show on the pages, in the catalog or in the progress messages.', 'resellerfront' ) . '</p>';
	$o .= wlrs_origin( $s ) ? '' : '<p class="note wait">' . esc_html__( 'The address itself shows your domain until you set up a neutral one.', 'resellerfront' ) . '</p>';
	$o .= wlrs_opt( 'from' ) ? '' : '<p class="note wait">' . esc_html__( 'Emails to customers come from your own mail address until you add a neutral one in Settings.', 'resellerfront' ) . '</p>';
	$o .= '<p class="soft">' . esc_html__( 'The check can\'t read pictures, return labels or the server names inside emails.', 'resellerfront' ) . ' ' . wlrs_a( wlrs_owner_url( 'settings/addresses' ), __( 'Change the list', 'resellerfront' ), 'lnk' ) . '</p></div>';
	$o .= '<form method="post" class="narrow">' . wlrs_key( $me ) . '<button class="lnk red" name="do" value="drop" data-ask="' . esc_attr__( 'Delete this website? Its address stops working. Requests stay.', 'resellerfront' ) . '">' . esc_html__( 'Delete this website', 'resellerfront' ) . '</button></form>';
	wlrs_ui( $me, $s->name, $o, '' );
}

/* ---------- Requests ---------- */

function wlrs_owner_requests( $me, $id, $in ) {
	if ( '' === $id ) {
		$site = isset( $_GET['site'] ) ? (int) $_GET['site'] : 0; // phpcs:ignore
		wlrs_ui( $me, __( 'Requests', 'resellerfront' ), wlrs_h1( __( 'Requests', 'resellerfront' ), wlrs_a( wlrs_owner_url( 'export' ), __( 'Export', 'resellerfront' ) ) ) . wlrs_request_table( $me, $site, wlrs_owner_url( 'requests' ) ), 'requests' );
	}
	$q = wlrs_request( (int) $id );
	if ( ! $q ) {
		wlrs_missing();
	}
	$s = wlrs_site( $q->site );
	if ( 'drop' === ( $in['do'] ?? '' ) ) {
		do_action( 'wlrs_request_stop', $q->id );
		wp_trash_post( $q->id );
		wlrs_go( wlrs_owner_url( 'requests', array( 'ok' => 'gone' ) ) );
	}
	$in = $in ? (array) apply_filters( 'wlrs_owner_request_post', $in, $me, $q, $s ) : $in; // An add-on answers its own forms, and returns an empty list when something in them is wrong.
	if ( $in ) {
		$to = is_string( $in['status'] ?? '' ) ? $in['status'] ?? '' : '';
		if ( in_array( $to, array_merge( array_map( 'strval', array_keys( wlrs_statuses() ) ), array( WLRS_CANCELLED, $q->status ) ), true ) ) {
			update_post_meta( $q->id, '_wlrs_status', wp_slash( $to ) );
			WLRS_CANCELLED === $to && do_action( 'wlrs_request_stop', $q->id );
		}
		update_post_meta( $q->id, '_wlrs_public', wp_slash( wlrs_lines( $in['public'] ?? '' ) ) );
		update_post_meta( $q->id, '_wlrs_notes', wp_slash( wlrs_lines( $in['notes'] ?? '', 20000 ) ) );
		if ( ! empty( $in['ok'] ) && ! $q->ok ) {
			add_post_meta( $q->id, '_wlrs_ok', current_time( 'mysql' ), true );
			update_post_meta( $q->id, '_wlrs_ok_by', wp_slash( $me->email ) );
		} elseif ( empty( $in['ok'] ) && $q->ok && isset( $in['ok'] ) ) {
			delete_post_meta( $q->id, '_wlrs_ok' );
			delete_post_meta( $q->id, '_wlrs_ok_by' );
		}
		$q = wlrs_request( $q->id );
		do_action( 'wlrs_request_changed', $q );
		if ( ! empty( $in['tell'] ) && $s ) {
			/* translators: %s: request number */
			wlrs_mail( $q->email, sprintf( __( 'News about your request %s', 'resellerfront' ), $q->number ), wlrs_mail_text( $s, $q, $q->status ), $s->email, $s->name );
		}
		wlrs_go( wlrs_owner_url( 'requests/' . $q->id, array( 'ok' => 'saved' ) ) );
	}
	$pick = array();
	foreach ( array_merge( array_keys( wlrs_statuses() ), array( WLRS_CANCELLED, $q->status ) ) as $k ) {
		$pick[ (string) $k ] = wlrs_status_name( (string) $k );
	}
	$o = wlrs_h1( $q->number, wlrs_request_state( $q, $s ), array( wlrs_owner_url( 'requests' ), __( 'All requests', 'resellerfront' ) ) ) . '<div class="two"><div><div class="box">' . wlrs_details( $q ) . '</div><div class="box"><h2>' . esc_html__( 'Customer', 'resellerfront' ) . '</h2>' . wlrs_details_once( $q ) . '<p>' . esc_html( $q->site_name . ' · ' . $q->date ) . '</p>' . ( $s ? '<p>' . wlrs_a( wlrs_url( $s, 'track/' . $q->view ), __( 'See the customer\'s page', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) . '</p>' : '' ) . '</div>' . apply_filters( 'wlrs_request_boxes', '', 'left', $me, $q, $s ) . '</div><div>';
	$o .= '<form method="post" class="box">' . wlrs_key( $me ) . '<h2>' . esc_html__( 'Progress', 'resellerfront' ) . '</h2>' . wlrs_in( __( 'Status', 'resellerfront' ), 'status', $q->status, 'pick', '', $pick ) . wlrs_in( __( 'Message to the customer (optional)', 'resellerfront' ), 'public', $q->public, 'area', __( 'Shown on their page, for example a tracking number.', 'resellerfront' ), array(), 'rows="3"' ) . wlrs_in( __( 'Email the customer about this', 'resellerfront' ), 'tell', '', 'tick' );
	if ( apply_filters( 'wlrs_reseller_approves', $s && $s->approve || $q->ok, $q, $s ) ) {
		/* translators: %s: who approved */
		$o .= wlrs_in( __( 'Approved', 'resellerfront' ), 'ok', $q->ok, 'tick', $q->ok_by ? sprintf( __( 'By %s', 'resellerfront' ), $q->ok_by ) : __( 'The reseller normally does this.', 'resellerfront' ) );
	}
	$o .= wlrs_in( __( 'Notes, only for you', 'resellerfront' ), 'notes', $q->notes, 'area' ) . '<p class="end acts">' . wlrs_save_btn() . '<button class="lnk red" name="do" value="drop" data-ask="' . esc_attr__( 'Delete this request? The customer\'s page stops working.', 'resellerfront' ) . '">' . esc_html__( 'Delete', 'resellerfront' ) . '</button></p></form>' . apply_filters( 'wlrs_request_boxes', '', 'right', $me, $q, $s ) . '</div></div>';
	wlrs_ui( $me, $q->number, $o, 'requests' );
}

/* ---------- Catalog ---------- */

function wlrs_lists_in( $v ) {
	$brand = array_values( array_unique( array_filter( wp_list_pluck( wlrs_items(), 'brand' ) ) ) );
	return '<div class="pair">' . wlrs_in( __( 'Group', 'resellerfront' ), 'group', $v->group, 'text', '', wlrs_groups(), 'list="x-group-l" maxlength="80"' ) . wlrs_in( __( 'Brand (optional)', 'resellerfront' ), 'brand', $v->brand, 'text', '', $brand, 'list="x-brand-l" maxlength="80"' ) . '</div>';
}
function wlrs_owner_catalog( $me, $id, $in ) {
	$do = $in['do'] ?? '';
	if ( '' !== $id ) {
		$i = 'new' === $id ? (object) array( 'id' => 0, 'model' => wlrs_line( $_GET['name'] ?? '', 150 ), 'brand' => '', 'group' => '', 'price' => '', 'code' => '', 'links' => '', 'text' => '', 'pic' => 0, 'all' => '1', 'for' => array(), 'rank' => 0 ) : wlrs_item( (int) $id ); // phpcs:ignore
		if ( ! $i ) {
			wlrs_missing();
		}
		if ( 'drop' === $do && $i->id ) {
			wp_trash_post( $i->id );
			wlrs_go( wlrs_owner_url( 'catalog', array( 'ok' => 'gone' ) ) );
		}
		if ( $in ) {
			$v         = array( 'name' => wlrs_line( $in['name'] ?? '', 150 ), 'all' => 'one' === ( $in['where'] ?? '' ) ? '' : '1', 'for' => array_filter( array_map( 'intval', array_filter( (array) ( $in['for'] ?? array() ), 'is_string' ) ) ), 'pic' => wlrs_pic_ok( (int) ( $in['pic'] ?? 0 ), 0 ), 'rank' => (int) ( $in['rank'] ?? 0 ) );
			foreach ( array( 'brand', 'group', 'price', 'code', 'text', 'links' ) as $k ) {
				$v[ $k ] = is_string( $in[ $k ] ?? '' ) ? $in[ $k ] ?? '' : '';
			}
			$same = wlrs_item_find( trim( wlrs_line( $v['brand'] ) . ' ' . $v['name'] ), $i->id );
			$bad  = (string) apply_filters( 'wlrs_item_problem', '', $in );
			$bad  = $bad ? $bad : ( '' === $v['name'] ? __( 'Add a name.', 'resellerfront' ) : ( $same ? sprintf( /* translators: %s: item name */ __( '%s is in the catalog already.', 'resellerfront' ), $same->name ) : ( ! $v['all'] && ! $v['for'] ? __( 'Choose at least one website, or all of them.', 'resellerfront' ) : '' ) ) );
			if ( ! $bad ) {
				$new = wlrs_item_save( $i->id, $v );
				do_action( 'wlrs_item_saved', $new, $in );
				wlrs_go( wlrs_owner_url( 'catalog', array( 'ok' => 'saved' ) ) );
			}
			$GLOBALS['wlrs_bad'] = $bad;
			$i                   = (object) ( array( 'model' => $v['name'] ) + $v + (array) $i );
		}
		$o  = wlrs_h1( $i->id ? $i->model : __( 'Add to the catalog', 'resellerfront' ), '', array( wlrs_owner_url( 'catalog' ), __( 'Catalog', 'resellerfront' ) ) ) . '<form method="post" class="box narrow">' . wlrs_key( $me ) . wlrs_in( __( 'Name or model', 'resellerfront' ), 'name', $i->model, 'text', '', array(), 'required maxlength="150"' ) . wlrs_lists_in( $i ) . '<div class="pair">' . wlrs_in( __( 'Price', 'resellerfront' ), 'price', $i->price, 'text', __( 'Any words, such as "From 49". Resellers can show their own.', 'resellerfront' ), array(), 'maxlength="60"' ) . wlrs_in( __( 'Code', 'resellerfront' ), 'code', $i->code, 'text', __( 'Visitors see it.', 'resellerfront' ), array(), 'maxlength="80"' ) . '</div>' . apply_filters( 'wlrs_item_fields', '', $i, $in ) . wlrs_in( __( 'Description', 'resellerfront' ), 'text', $i->text, 'area', __( 'Start a line with - for a list of facts.', 'resellerfront' ), array(), 'rows="6"' ) . wlrs_in( __( 'Manuals and downloads (optional)', 'resellerfront' ), 'links', $i->links, 'area', __( 'One per line: the name, then | and the address.', 'resellerfront' ), array(), 'rows="3" placeholder="User guide | https://"' ) . wlrs_pic( __( 'Picture', 'resellerfront' ), 'pic', $i->pic ) . wlrs_in( __( 'Position', 'resellerfront' ), 'rank', $i->rank, 'number', __( 'Lower numbers come first. The same number sorts by name.', 'resellerfront' ) ) . wlrs_in( __( 'Offer it to', 'resellerfront' ), 'where', $i->all ? 'all' : 'one', 'pick', '', array( 'all' => __( 'Every reseller', 'resellerfront' ), 'one' => __( 'Only these resellers', 'resellerfront' ) ), 'data-shows="one"' ) . '<fieldset class="f" data-for="one"><legend>' . esc_html__( 'Resellers', 'resellerfront' ) . '</legend>';
		foreach ( wlrs_sites() as $s ) {
			$o .= '<div class="tick"><label><input type="checkbox" name="for[]" value="' . $s->id . '"' . checked( in_array( $s->id, array_map( 'intval', $i->for ), true ), true, false ) . '> ' . esc_html( $s->name ) . '</label></div>';
		}
		wlrs_ui( $me, __( 'Catalog', 'resellerfront' ), $o . '</fieldset><p class="end acts">' . wlrs_save_btn() . ( $i->id ? '<button class="lnk red" name="do" value="drop" data-ask="' . esc_attr__( 'Delete this from the catalog and every website?', 'resellerfront' ) . '">' . esc_html__( 'Delete', 'resellerfront' ) . '</button>' : '' ) . '</p></form>', 'catalog' );
	}
	if ( in_array( $do, array( 'all', 'one', 'no' ), true ) ) {
		wlrs_ask_answer( (int) ( $in['ask'] ?? 0 ), $do, $in, wlrs_lines( $in['reply'] ?? '', 1000 ) );
		wlrs_go( wlrs_owner_url( 'catalog', array( 'ok' => 'answered' ) ) );
	}
	$o    = wlrs_h1( __( 'Catalog', 'resellerfront' ), wlrs_a( wlrs_owner_url( 'catalog/new' ), __( 'Add an item', 'resellerfront' ), 'b main' ) );
	$asks = wlrs_asks( 0, 'wait' );
	if ( $asks ) {
		$o .= '<h2>' . esc_html__( 'Resellers ask for', 'resellerfront' ) . '</h2>';
		foreach ( $asks as $a ) {
			/* translators: %s: reseller name */
			$only = sprintf( __( 'Add for %s only', 'resellerfront' ), $a->site_name );
			$o   .= '<form method="post" class="box">' . wlrs_key( $me ) . '<input type="hidden" name="ask" value="' . $a->id . '"><p><b>' . esc_html( $a->site_name ) . '</b> · ' . esc_html( $a->date ) . '</p>' . ( $a->note ? '<p>' . nl2br( esc_html( $a->note ) ) . '</p>' : '' ) . '<div class="three">';
			foreach ( array( 'group' => __( 'Group', 'resellerfront' ), 'brand' => __( 'Brand', 'resellerfront' ), 'name' => __( 'Name or model', 'resellerfront' ) ) as $k => $l ) {
				$o .= str_replace( 'x-' . $k, 'x-' . $k . $a->id, wlrs_in( $l, $k, $a->$k ) );
			}
			$o .= '</div>' . str_replace( 'x-reply', 'x-reply' . $a->id, wlrs_in( __( 'Message to the reseller (optional)', 'resellerfront' ), 'reply', '', 'area', '', array(), 'rows="2"' ) ) . '<p class="acts"><button class="b main" name="do" value="all">' . esc_html__( 'Add for every reseller', 'resellerfront' ) . '</button><button class="b" name="do" value="one">' . esc_html( $only ) . '</button><button class="b" name="do" value="no">' . esc_html__( 'Decline', 'resellerfront' ) . '</button></p></form>';
		}
	}
	$o .= '<ul class="list">';
	$n  = 0;
	foreach ( wlrs_grouped( wlrs_items() ) as $g => $list ) {
		$o .= '<li class="head">' . esc_html( '' !== (string) $g ? $g : __( 'Not in a group', 'resellerfront' ) ) . '</li>';
		foreach ( $list as $i ) {
			$n++;
			$o .= '<li><div><b><a href="' . esc_url( wlrs_owner_url( 'catalog/' . $i->id ) ) . '">' . esc_html( $i->name ) . '</a></b><span>' . esc_html( $i->price ) . '</span></div>' . ( $i->all ? '' : '<span class="tag off">' . esc_html__( 'Some resellers', 'resellerfront' ) . '</span>' ) . '</li>';
		}
	}
	$o .= '</ul>' . ( $n ? '' : '<p class="soft">' . esc_html__( 'The catalog is empty.', 'resellerfront' ) . '</p>' );
	$more = wlrs_typed_items();
	if ( $more ) {
		$o .= '<h2>' . esc_html__( 'Customers also asked for', 'resellerfront' ) . '</h2><p>' . esc_html__( 'They typed these in the form because the catalog doesn\'t have them.', 'resellerfront' ) . '</p><ul class="list">';
		foreach ( $more as $x ) {
			$o .= '<li><div><b>' . esc_html( $x[0] ) . '</b><span>' . esc_html( sprintf( /* translators: %d: how often */ _n( '%d time', '%d times', $x[1], 'resellerfront' ), $x[1] ) ) . '</span></div>' . wlrs_a( wlrs_owner_url( 'catalog/new', array( 'name' => rawurlencode( $x[0] ) ) ), __( 'Add', 'resellerfront' ) ) . '</li>';
		}
		$o .= '</ul>';
	}
	wlrs_ui( $me, __( 'Catalog', 'resellerfront' ), $o, 'catalog' );
}
/** Names that customers typed and the catalog doesn't have, from the last 300 requests. */
function wlrs_typed_items() {
	$have = array_map( 'wlrs_same', wp_list_pluck( wlrs_items(), 'name' ) );
	$out  = array();
	foreach ( wlrs_requests( 0, '', '', 1, 300 )[0] as $q ) {
		foreach ( $q->other as $n ) {
			$k = wlrs_same( $n );
			if ( '' !== $k && ! in_array( $k, $have, true ) ) {
				$out[ $k ] = array( $out[ $k ][0] ?? $n, ( $out[ $k ][1] ?? 0 ) + 1 );
			}
		}
	}
	usort( $out, function ( $a, $b ) {
		return $b[1] <=> $a[1];
	} );
	return array_slice( $out, 0, 20 );
}

/* ---------- Page templates ---------- */

function wlrs_owner_tpls( $me, $id, $in, $art = false ) {
	$do  = $in['do'] ?? '';
	$top = $art ? 'articles' : 'pages';
	if ( '' === $id ) {
		if ( 'block' === $do || 'unblock' === $do ) {
			wlrs_own_block( is_string( $in['own'] ?? '' ) ? $in['own'] ?? '' : '', 'block' === $do );
			wlrs_go( wlrs_owner_url( 'pages', array( 'ok' => 'saved' ) ) );
		}
		$use = array_count_values( array_merge( array(), ...array_map( function ( $s ) {
			return array_unique( array_column( $s->pages, 'tpl' ) );
		}, wlrs_sites() ) ) );
		$o   = wlrs_h1( __( 'Page templates', 'resellerfront' ), wlrs_a( wlrs_owner_url( 'pages/new' ), __( 'Create a template', 'resellerfront' ), 'b main' ) ) . '<p>' . esc_html__( 'Resellers build their websites from these pages. When you change a template, every website gets the change, except for words a reseller has rewritten.', 'resellerfront' ) . '</p><ul class="list">';
		foreach ( wlrs_tpls() as $t ) {
			$n  = $use[ $t->id ] ?? 0;
			$o .= '<li><div><b><a href="' . esc_url( wlrs_owner_url( 'pages/' . $t->id ) ) . '">' . esc_html( $t->title ) . '</a></b><span>' . esc_html( $t->about ) . '</span></div><span class="tag' . ( $n ? '' : ' off' ) . '">' . esc_html( sprintf( /* translators: %d: number of websites */ _n( '%d website', '%d websites', $n, 'resellerfront' ), $n ) ) . '</span></li>';
		}
		wlrs_ui( $me, __( 'Page templates', 'resellerfront' ), $o . '</ul>' . wlrs_own_box( $me ), 'pages' );
	}
	$t = 'new' === $id ? (object) array( 'id' => 0, 'title' => '', 'slug' => '', 'place' => $art ? 'home' : 'menu', 'auto' => '', 'about' => '', 'home' => '', 'article' => $art ? 'pick' : '', 'from' => 0, 'ver' => '', 'held' => '', 'rank' => 50, 'sections' => array( array( 'id' => 's1', 'type' => 'text', 'set' => array( 'side' => 'right' ), 'on' => '1', 'lock' => '', 'open' => 1 ) ) ) : wlrs_tpl( (int) $id );
	if ( ! $t || $art !== (bool) $t->article ) {
		wlrs_missing();
	}
	if ( 'spread' === $do && $t->id ) {
		wlrs_tpl_to_all( $t );
		wlrs_go( wlrs_owner_url( 'pages/' . $t->id, array( 'ok' => 'saved' ) ) );
	}
	if ( 'drop' === $do && $t->id && ! $t->home ) {
		wp_trash_post( $t->id );
		wlrs_go( wlrs_owner_url( $top, array( 'ok' => 'gone' ) ) );
	}
	if ( $in ) {
		$had = array_column( $t->sections, null, 'id' );
		$sec = array();
		foreach ( wlrs_sec_posted( $in ) as $k => $x ) {
			$type  = $had[ $k ]['type'] ?? $x['type'];
			$sec[] = array( 'id' => (string) $k, 'type' => $type, 'set' => wlrs_section_clean( $type, $x['set'], 0 ), 'on' => $x['on'], 'lock' => $x['lock'] );
		}
		if ( $t->from && wp_json_encode( array_column( $sec, 'set' ) ) !== wp_json_encode( array_map( function ( $x ) {
			return wlrs_section_clean( $x['type'], $x['set'], 0 );
		}, $t->sections ) ) ) {
			$t->ver = 'own'; // From here on it no longer follows the blog post.
		}
		$t->sections = $sec;
		if ( $art && is_string( $in['article'] ?? '' ) && isset( wlrs_article_states()[ $in['article'] ?? '' ] ) ) {
			$t->article = $in['article'];
		}
		$t->title    = wlrs_line( $in['title'] ?? '', 120 );
		$t->about    = wlrs_line( $in['about'] ?? '' );
		$t->auto     = empty( $in['auto'] ) ? '' : '1';
		$t->place    = is_string( $in['place'] ?? '' ) && isset( wlrs_places()[ $in['place'] ?? '' ] ) ? $in['place'] : $t->place;
		$t->slug     = sanitize_title( ! empty( $in['slug'] ) && is_string( $in['slug'] ) ? $in['slug'] : $t->title );
		if ( 'preview' === $do ) {
			$all = wlrs_sites();
			$s   = $all ? $all[0] : (object) ( array( 'id' => 0, 'name' => __( 'Reseller name', 'resellerfront' ), 'slug' => 'name', 'live' => true ) + wlrs_site_defaults() );
			$sec = array_map( function ( $x ) {
				return $x + array( 'own' => false );
			}, $t->sections );
			wlrs_preview( $s, (object) array( 'id' => '', 'tpl' => $t, 'home' => (bool) $t->home, 'title' => $t->title, 'slug' => $t->slug, 'place' => $t->place, 'sections' => $sec, 'own' => false, 'block' => false ) );
		}
		if ( '' !== $t->title ) {
			$new = wlrs_tpl_save( $t->id, $t->title, wlrs_tpl_meta( $t ), $t->rank );
			wlrs_go( wlrs_owner_url( $top . '/' . $new, array( 'ok' => 'saved' ) ) );
		}
		$GLOBALS['wlrs_bad'] = __( 'Add a name for the page.', 'resellerfront' );
	}
	$o = '<form method="post" class="cols" data-live>' . wlrs_key( $me ) . '<div>' . wlrs_h1( $t->id ? $t->title : ( $art ? __( 'Write an article', 'resellerfront' ) : __( 'Create a template', 'resellerfront' ) ), wlrs_save_btn(), array( wlrs_owner_url( $top ), $art ? __( 'Articles', 'resellerfront' ) : __( 'Page templates', 'resellerfront' ) ) ) . ( $t->from ? '<p class="note">' . esc_html( 'own' === $t->ver ? __( 'You changed this article here, so it no longer follows the blog post.', 'resellerfront' ) : __( 'This article follows a post on your blog. If you change its words here, it stops following.', 'resellerfront' ) ) . '</p>' : '' ) . '<div class="box">' . wlrs_in( $art ? __( 'Title', 'resellerfront' ) : __( 'Name of the page', 'resellerfront' ), 'title', $t->title, 'text', '', array(), 'maxlength="120" required' ) . ( $art ? wlrs_in( __( 'Where it goes', 'resellerfront' ), 'article', $t->article, 'pick', '', wlrs_article_states() ) : '' ) . ( $art ? '' : wlrs_in( __( 'What it is for', 'resellerfront' ), 'about', $t->about, 'text', __( 'Resellers read this when they choose a page.', 'resellerfront' ) ) );
	if ( ! $t->home && ! $art ) {
		$o .= wlrs_in( __( 'Where people find it', 'resellerfront' ), 'place', $t->place, 'pick', '', wlrs_places() ) . wlrs_in( __( 'Address', 'resellerfront' ), 'slug', $t->slug, 'text', __( 'The part after the website\'s address. Existing pages keep theirs.', 'resellerfront' ), array(), 'maxlength="60" autocapitalize="none" spellcheck="false"' ) . wlrs_in( __( 'New websites get this page', 'resellerfront' ), 'auto', $t->auto, 'tick' );
	}
	$miss = $t->id && ! $t->home && ! $art ? count( array_filter( wlrs_sites(), function ( $s ) use ( $t ) {
		return ! in_array( $t->id, array_map( 'intval', array_column( $s->pages, 'tpl' ) ), true );
	} ) ) : 0;
	/* translators: %d: number of websites */
	$o .= $miss ? '<p><button class="b" name="do" value="spread" data-ask="' . esc_attr__( 'Add this page to every website that does not have it? Save your changes here first.', 'resellerfront' ) . '">' . esc_html( sprintf( _n( 'Add it to the %d website without this page', 'Add it to the %d websites without this page', $miss, 'resellerfront' ), $miss ) ) . '</button></p>' : '';
	$o .= '</div><h2>' . esc_html__( 'Sections', 'resellerfront' ) . '</h2><p class="soft">' . esc_html__( 'Write {reseller}, {phone}, {email}, {hours} or {website} where the reseller\'s own details belong.', 'resellerfront' ) . '</p>' . wlrs_sec_list( $t->sections, $me, true ) . '<p class="end acts">' . wlrs_save_btn() . ( $t->id && ! $t->home ? '<button class="lnk red" name="do" value="drop" data-ask="' . esc_attr__( 'Delete this template? The page disappears from every website that uses it.', 'resellerfront' ) . '">' . esc_html__( 'Delete', 'resellerfront' ) . '</button>' : '' ) . '</p></div>' . wlrs_preview_box() . '</form>';
	wlrs_ui( $me, $art ? __( 'Articles', 'resellerfront' ) : __( 'Page templates', 'resellerfront' ), $o, $top, true );
}

/* ---------- Settings ---------- */

function wlrs_owner_settings( $me, $tab, $in ) {
	$tabs = array( '' => __( 'General', 'resellerfront' ), 'form' => __( 'Request form', 'resellerfront' ), 'addresses' => __( 'Addresses and privacy', 'resellerfront' ) );
	$own  = $tabs;
	$tabs = (array) apply_filters( 'wlrs_settings_tabs', $tabs );
	if ( ! isset( $tabs[ $tab ] ) ) {
		wlrs_missing();
	}
	$str = function ( $k, $max = 200 ) use ( $in ) {
		return wlrs_line( $in[ $k ] ?? '', $max );
	};
	if ( $in && '' === $tab ) {
		$to = wlrs_emails( $in['managers'] ?? '' );
		$me->wp || in_array( $me->email, $to, true ) || array_unshift( $to, $me->email ); // Nobody locks themselves out.
		wlrs_opt_set( array( 'name' => $str( 'name' ), 'email' => sanitize_email( $str( 'email' ) ), 'managers' => $to, 'may' => array_values( array_intersect( array( 'design', 'pages', 'catalog', 'details' ), (array) ( $in['may'] ?? array() ) ) ), 'addr' => in_array( 'address', (array) ( $in['may'] ?? array() ), true ) ? '' : 'no', 'cta' => $str( 'cta', 60 ), 'item' => $str( 'item', 40 ), 'money' => mb_substr( wp_strip_all_tags( is_string( $in['money'] ?? '' ) ? $in['money'] ?? '' : '' ), 0, 5 ) ) );
	} elseif ( $in && 'form' === $tab ) {
		$f = is_string( $in['fields'] ?? '' ) ? json_decode( $in['fields'] ?? '', true ) : null;
		wlrs_opt_set( array( 'statuses' => wlrs_lines( $in['statuses'] ?? '' ), 'prefix' => preg_replace( '/[^A-Za-z0-9-]/', '', $str( 'prefix', 10 ) ), 'max' => max( 1, min( 50, (int) ( $in['max'] ?? 1 ) ) ), 'ship' => wlrs_lines( $in['ship'] ?? '', 1000 ) ) + ( is_array( $f ) ? array( 'fields' => wlrs_fields_clean( $f ) ) : array() ) );
	} elseif ( $in && ! isset( $own[ $tab ] ) ) {
		$bad = (string) apply_filters( 'wlrs_settings_save', '', $tab, $in );
		if ( $bad ) {
			$GLOBALS['wlrs_bad'] = $bad;
		}
	} elseif ( $in ) {
		$old = wlrs_opt( 'domain' );
		$dom = wlrs_clean_domain( $in['domain'] ?? '' );
		$was = wlrs_opt( 'sites' );
		$bad = '' === $dom && '' !== $str( 'domain' ) ? __( 'Write a domain like example.com, and not this website\'s own.', 'resellerfront' ) : '';
		$dom = $bad ? $old : $dom;
		$on  = '';
		if ( ! empty( $in['sites'] ) && ! $bad ) {
			$bad = wlrs_check_domain( $dom );
			$on  = $bad ? $was : '1'; // A passing fault never takes working websites down.
			$dom = $bad && $was ? $old : $dom;
		} elseif ( $bad ) {
			$on = $was;
		}
		wlrs_opt_set( array( 'domain' => $dom, 'sites' => $on, 'ip' => (string) filter_var( $str( 'ip' ), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ), 'from' => sanitize_email( $str( 'from' ) ), 'words' => wlrs_lines( $in['words'] ?? '' ) ) );
		$bad = $bad || '' === $str( 'ip' ) || wlrs_opt( 'ip' ) ? $bad : __( 'Write the server\'s IP address like 203.0.113.10.', 'resellerfront' );
		if ( $bad ) {
			$GLOBALS['wlrs_bad'] = $bad;
		}
	}
	if ( $in && empty( $GLOBALS['wlrs_bad'] ) ) {
		wlrs_go( wlrs_owner_url( 'settings' . ( $tab ? '/' . $tab : '' ), array( 'ok' => 'saved' ) ) );
	}
	$o = wlrs_h1( __( 'Settings', 'resellerfront' ) ) . '<nav class="tabs">';
	foreach ( $tabs as $k => $t ) {
		$o .= '<a href="' . esc_url( wlrs_owner_url( 'settings' . ( $k ? '/' . $k : '' ) ) ) . '"' . ( $k === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $t ) . '</a>';
	}
	$o .= '</nav><form method="post" class="box narrow"' . ( 'form' === $tab ? ' data-fields' : '' ) . '>' . wlrs_key( $me );
	if ( '' === $tab ) {
		$o .= wlrs_in( __( 'Your business name', 'resellerfront' ), 'name', wlrs_opt( 'name' ), 'text', __( 'Shown only in this portal.', 'resellerfront' ) ) . wlrs_in( __( 'Email for new requests', 'resellerfront' ), 'email', wlrs_opt( 'email' ), 'email' ) . wlrs_in( __( 'Who can use this portal', 'resellerfront' ), 'managers', implode( ', ', wlrs_managers() ), 'text', __( 'Email addresses, separated with a comma. They sign in with a link by email.', 'resellerfront' ) ) . '<fieldset class="f"><legend>' . esc_html__( 'What resellers may change themselves', 'resellerfront' ) . '</legend>';
		foreach ( array( 'pages' => __( 'Pages, words and pictures', 'resellerfront' ), 'design' => __( 'Logo, colors and lettering', 'resellerfront' ), 'catalog' => __( 'What the catalog shows, and their prices', 'resellerfront' ), 'details' => __( 'Contact details and payment page', 'resellerfront' ), 'address' => __( 'Their web address, also on a domain of their own', 'resellerfront' ) ) as $k => $t ) {
			$o .= '<div class="tick"><label><input type="checkbox" name="may[]" value="' . $k . '"' . checked( 'address' === $k ? 'no' !== wlrs_opt( 'addr' ) : in_array( $k, (array) wlrs_opt( 'may' ), true ), true, false ) . '> ' . esc_html( $t ) . '</label></div>';
		}
		$o .= '</fieldset>' . wlrs_in( __( 'Words on the request button', 'resellerfront' ), 'cta', wlrs_opt( 'cta' ) ) . wlrs_in( __( 'What you call one item', 'resellerfront' ), 'item', wlrs_opt( 'item' ), 'text', __( 'For example product, device or service.', 'resellerfront' ) ) . wlrs_in( __( 'Currency sign', 'resellerfront' ), 'money', wlrs_opt( 'money' ), 'text', __( 'Goes in front of a price that is typed as a plain number.', 'resellerfront' ), array(), 'maxlength="5"' );
	} elseif ( 'form' === $tab ) {
		$o .= '<p>' . esc_html__( 'Every form also asks for a name and an email address.', 'resellerfront' ) . '</p><input type="hidden" name="fields" value="' . esc_attr( wp_json_encode( (array) wlrs_opt( 'fields' ) ) ) . '"><div id="fields"></div><p><button type="button" class="b" id="addfield">' . esc_html__( 'Add a field', 'resellerfront' ) . '</button></p>';
		$o .= '<template id="field"><fieldset class="field"><legend></legend>' . wlrs_in( __( 'Question', 'resellerfront' ), 'label', '', 'text', '', array(), 'maxlength="200"' ) . '<div class="pair">' . wlrs_in( __( 'Kind of answer', 'resellerfront' ), 'type', '', 'pick', '', wlrs_field_types() ) . wlrs_in( __( 'Asked', 'resellerfront' ), 'per', '', 'pick', '', array( 'item' => __( 'For every item', 'resellerfront' ), 'once' => __( 'Once, with the customer\'s details', 'resellerfront' ) ) ) . '</div>' . wlrs_in( __( 'Choices, one per line', 'resellerfront' ), 'options', '', 'area' ) . wlrs_in( __( 'Hint below the field (optional)', 'resellerfront' ), 'hint', '' ) . '<div class="f tick"><label><input type="checkbox" name="req"> ' . esc_html__( 'Required', 'resellerfront' ) . '</label></div><div class="acts"><button type="button" class="b" data-up>' . esc_html__( 'Move up', 'resellerfront' ) . '</button><button type="button" class="b" data-down>' . esc_html__( 'Move down', 'resellerfront' ) . '</button><button type="button" class="b" data-drop>' . esc_html__( 'Remove', 'resellerfront' ) . '</button></div></fieldset></template>';
		$o .= wlrs_in( __( 'Most items in one request', 'resellerfront' ), 'max', wlrs_opt( 'max' ), 'number', '', array(), 'min="1" max="50"' ) . wlrs_in( __( 'Letters in front of the request number', 'resellerfront' ), 'prefix', wlrs_opt( 'prefix' ), 'text', '', array(), 'maxlength="10"' ) . wlrs_in( __( 'Progress steps', 'resellerfront' ), 'statuses', wlrs_opt( 'statuses' ), 'area', __( 'One per line, in order: the name, then | and what the customer reads. The last one is the end. "Cancelled" is always there.', 'resellerfront' ), array(), 'rows="7"' ) . wlrs_in( __( 'Where customers send things (optional)', 'resellerfront' ), 'ship', wlrs_opt( 'ship' ), 'area', __( 'Shown on the customer\'s page at the first step. {package} is the name on packages and {number} is the request number. Leave your own name out.', 'resellerfront' ), array(), 'rows="5"' );
	} elseif ( ! isset( $own[ $tab ] ) ) {
		$o .= apply_filters( 'wlrs_settings_form', '', $tab, $in );
	} else {
		$base = wlrs_opt( 'domain' ) ? wlrs_opt( 'domain' ) : 'example.com';
		$tip  = wlrs_opt( 'domain' ) ? sprintf( /* translators: 1: domain, 2: domain */ __( 'Set up once first: %1$s and *.%2$s point to this WordPress, with a certificate that covers both. Saving tests it and turns it on only if it works.', 'resellerfront' ), $base, $base ) : sprintf( /* translators: %s: this website's domain */ __( 'Set up once first: *.%s, or your neutral domain and every name in front of it, points to this WordPress, with a certificate that covers it. Saving tests it and turns it on only if it works.', 'resellerfront' ), wlrs_main() );
		$o   .= wlrs_in( __( 'Neutral domain for resellers\' websites', 'resellerfront' ), 'domain', wlrs_opt( 'domain' ) || empty( $in['domain'] ) ? wlrs_opt( 'domain' ) : $str( 'domain' ), 'text', __( 'A separate domain that doesn\'t name your business, with registration privacy. People who shorten an address land on its plain front page.', 'resellerfront' ) . ' ' . sprintf( /* translators: %s: this website's domain */ __( 'Leave it empty to put the names in front of %s. Customers then see whose website it is.', 'resellerfront' ), wlrs_main() ), array(), 'placeholder="example.com" autocapitalize="none" spellcheck="false"' ) . wlrs_in( sprintf( /* translators: %s: domain */ __( 'Give each website the address name.%s', 'resellerfront' ), wlrs_base() ), 'sites', wlrs_opt( 'sites' ), 'tick', $tip );
		$o   .= '<details><summary>' . esc_html__( 'If your hosting can\'t point the domain here', 'resellerfront' ) . '</summary><p>' . esc_html( sprintf( /* translators: 1: domain, 2: domain */ __( 'Put the domain on a free Cloudflare plan. Add proxied AAAA records for @ and * with the value 100::. Create a Worker with this code and give it the routes %1$s/* and *.%2$s/*. Keep the code private, because it holds a key.', 'resellerfront' ), $base, $base ) ) . '</p>' . wlrs_copy( __( 'Worker code', 'resellerfront' ), wlrs_worker(), 8 ) . '</details>';
		/* translators: %s: IP address */
		$o   .= wlrs_in( __( 'IP address for resellers\' own domains', 'resellerfront' ), 'ip', wlrs_opt( 'ip' ), 'text', ( wlrs_opt( 'ip' ) || ! wlrs_server_ip() ? '' : sprintf( __( 'Leave it empty to use %s.', 'resellerfront' ), wlrs_server_ip() ) . ' ' ) . ( wlrs_server_ip() ? '' : __( 'Without it, resellers can only forward a domain, not connect one.', 'resellerfront' ) . ' ' ) . __( 'The public address of this server. Resellers see it when they connect a domain. You then add the domain at your hosting, and get an email when it is time.', 'resellerfront' ), array(), 'placeholder="203.0.113.10" inputmode="decimal"' );
		$o   .= wlrs_in( __( 'Send customer emails from', 'resellerfront' ), 'from', wlrs_opt( 'from' ), 'email', __( 'An address at the neutral domain. Your mail service has to allow it. The reseller\'s name is shown with it.', 'resellerfront' ), array(), 'placeholder="requests@example.com"' ) . wlrs_in( __( 'Words that must never show on resellers\' websites', 'resellerfront' ), 'words', implode( "\n", wlrs_words() ), 'area', __( 'One per line: your business name, phone number, domain and email address. Each website is checked for them.', 'resellerfront' ), array(), 'rows="6"' );
	}
	wlrs_ui( $me, __( 'Settings', 'resellerfront' ), $o . '<p class="end">' . wlrs_save_btn() . '</p></form>' . apply_filters( 'wlrs_settings_end', '', $tab ), 'settings' );
}
