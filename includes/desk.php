<?php
/** The reseller's portal, at their own website's address, and what they ask the owner to add to the catalog. */
defined( 'ABSPATH' ) || exit;

/** Every screen here works on $s, the website of this address, for which wlrs_me() just checked the sign-in. */
function wlrs_desk_route( $s, $path ) {
	$me = wlrs_me( $s );
	if ( ! $me ) {
		wlrs_signin( $s, $path );
	}
	$post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$in   = $post ? wp_unslash( $_POST ) : array(); // phpcs:ignore -- checked with wlrs_key_ok().
	if ( $post && ! wlrs_key_ok( $me ) ) {
		wlrs_plain( __( 'Please try again', 'resellerfront' ), __( 'Go back, open the page again and repeat what you did.', 'resellerfront' ), 403 );
	}
	if ( 'signout' === ( $in['do'] ?? '' ) ) {
		wlrs_signout( $me );
	}
	$x = explode( '/', $path );
	do_action( 'wlrs_reseller_route', $me, $s, $x, $in ); // Screens of add-ons, which end the request.
	if ( '' === $path || 'in' === $x[0] ) {
		wlrs_ui( $me, __( 'Requests', 'resellerfront' ), wlrs_desk_home( $me, $s ), '' );
	}
	if ( 'requests' === $x[0] ) {
		$q = wlrs_request( (int) ( $x[1] ?? 0 ) );
		if ( ! $q || $q->site !== $s->id ) { // Someone else's request looks the same as one that doesn't exist.
			wlrs_missing( $s );
		}
		$post && do_action( 'wlrs_reseller_request_post', $me, $s, $q, $in );
		if ( $post && 'approve' === ( $in['do'] ?? '' ) && $s->approve ) {
			wlrs_approve( $q, $me->email );
			wlrs_go( wlrs_to( $me, 'requests/' . $q->id, array( 'ok' => 'approved' ) ) );
		}
		wlrs_ui( $me, $q->number, wlrs_desk_request( $me, $s, $q ), '' );
	}
	if ( 'address' === $path ) {
		wlrs_address_route( $me, $s, $in );
	}
	$post && wlrs_site_do( $me, $s, $path, $in );
	wlrs_site_screen( $me, $s, $path );
}
function wlrs_request_state( $q, $s = null ) {
	$wait = wlrs_hold_name( wlrs_hold( $q, $s ) );
	return '<span class="tag' . ( in_array( $q->status, wlrs_ended(), true ) ? ' off' : '' ) . '">' . esc_html( wlrs_status_name( $q->status ) ) . '</span>' . ( $wait ? ' <span class="tag wait">' . esc_html( $wait ) . '</span>' : '' );
}
/** The list of requests with search, filter and pages. */
function wlrs_request_table( $me, $site, $url ) {
	$g    = function ( $k ) {
		return isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? wlrs_line( wp_unslash( $_GET[ $k ] ) ) : ''; // phpcs:ignore
	};
	$page = max( 1, (int) $g( 'n' ) );
	list( $list, $total ) = wlrs_requests( $site, $g( 'q' ), $g( 'status' ), $page );
	$pick = array( '' => __( 'Every status', 'resellerfront' ), 'open' => __( 'Open', 'resellerfront' ) );
	foreach ( array_merge( array_keys( wlrs_statuses() ), array( WLRS_CANCELLED ) ) as $k ) {
		$pick[ (string) $k ] = wlrs_status_name( (string) $k );
	}
	$o = '<form class="filter" action="' . esc_url( $url ) . '">' . wlrs_in( __( 'Search', 'resellerfront' ), 'q', $g( 'q' ), 'search' ) . wlrs_in( __( 'Status', 'resellerfront' ), 'status', $g( 'status' ), 'pick', '', $pick );
	if ( $me->owner ) {
		$o .= wlrs_in( __( 'Reseller', 'resellerfront' ), 'site', $site ? $site : '', 'pick', '', array( '' => __( 'All resellers', 'resellerfront' ) ) + array_column( wlrs_sites(), 'name', 'id' ) );
	}
	$o .= '<button class="b">' . esc_html__( 'Show', 'resellerfront' ) . '</button></form>';
	if ( ! $list ) {
		return $o . '<p class="soft">' . esc_html( $g( 'q' ) || $g( 'status' ) ? __( 'Nothing matches.', 'resellerfront' ) : __( 'No requests yet. They show up here when a customer sends the form.', 'resellerfront' ) ) . '</p>';
	}
	$o .= '<ul class="list">';
	foreach ( $list as $q ) {
		$o .= '<li><div><b><a href="' . esc_url( wlrs_to( $me, 'requests/' . $q->id ) ) . '">' . esc_html( $q->number ) . '</a></b><span>' . esc_html( implode( ' · ', array_filter( array( $q->name, implode( ', ', $q->names ), $me->owner ? $q->site_name : '', $q->date ) ) ) ) . '</span></div><div>' . wlrs_request_state( $q, wlrs_site( $q->site ) ) . '</div></li>';
	}
	$o   .= '</ul>';
	$more = function ( $n, $t ) use ( $g, $site, $url, $me ) {
		return wlrs_a( add_query_arg( array_map( 'rawurlencode', array_filter( array( 'q' => $g( 'q' ), 'status' => $g( 'status' ), 'site' => $me->owner && $site ? (string) $site : '', 'n' => (string) $n ) ) ), $url ), $t );
	};
	return $o . ( $total > 30 ? '<p class="acts">' . ( $page > 1 ? $more( $page - 1, __( 'Newer', 'resellerfront' ) ) : '' ) . ( $page * 30 < $total ? $more( $page + 1, __( 'Older', 'resellerfront' ) ) : '' ) . '</p>' : '' );
}
function wlrs_copy( $label, $text, $rows = 1 ) {
	$id = 'c' . substr( md5( $label . $text ), 0, 8 );
	return '<div class="f copy"><label for="' . $id . '">' . esc_html( $label ) . '</label><textarea readonly rows="' . $rows . '" id="' . $id . '" class="code">' . esc_textarea( $text ) . '</textarea><button type="button" class="b" data-copy="' . $id . '">' . esc_html__( 'Copy', 'resellerfront' ) . '</button></div>';
}
function wlrs_button_code( $s, $form ) {
	return '<a href="' . wlrs_url( $s, $form->slug ) . '" style="display:inline-block;padding:14px 22px;border-radius:6px;background:' . $s->color . ';color:' . wlrs_ink( $s->color ) . ';font-weight:600;text-decoration:none">' . esc_html( wlrs_opt( 'cta' ) ? wlrs_opt( 'cta' ) : $form->title ) . '</a>';
}
function wlrs_desk_home( $me, $s ) {
	$o = wlrs_h1( __( 'Requests', 'resellerfront' ), wlrs_open_btn( $s ) ) . wlrs_request_table( $me, $s->id, wlrs_to( $me ) );
	if ( ! $s->live ) {
		return $o;
	}
	$form = wlrs_page_with( $s, 'form' );
	$o   .= '<h2>' . esc_html__( 'Share your website', 'resellerfront' ) . '</h2><div class="box">' . wlrs_copy( __( 'Address', 'resellerfront' ), wlrs_url( $s ) );
	if ( $form ) {
		$o .= wlrs_copy( __( 'A button for a website you already have', 'resellerfront' ), wlrs_button_code( $s, $form ), 3 );
	}
	foreach ( wlrs_pages( $s ) as $p ) {
		if ( 'home' === $p->place && ! wlrs_has( $p, 'form' ) ) {
			/* translators: %s: page title */
			$o .= wlrs_copy( sprintf( __( '"%s" inside a page of your other website', 'resellerfront' ), $p->title ), '<iframe src="' . wlrs_url( $s, $p->slug, array( 'embed' => '1' ) ) . '" title="' . esc_attr( $p->title ) . '" style="width:100%;height:700px;border:0" loading="lazy"></iframe>', 2 );
		}
	}
	return $o . '</div>';
}
function wlrs_desk_request( $me, $s, $q ) {
	$o = wlrs_h1( $q->number, wlrs_request_state( $q, $s ), array( wlrs_to( $me ), __( 'All requests', 'resellerfront' ) ) );
	if ( $s->approve && '' === wlrs_approve_why( $q, $s ) ) {
		$o .= '<form method="post" class="box"><p>' . esc_html__( 'Work starts once you approve this request.', 'resellerfront' ) . '</p>' . wlrs_key( $me, 'approve' ) . '<button class="b main">' . esc_html__( 'Approve this request', 'resellerfront' ) . '</button></form>';
	}
	return $o . apply_filters( 'wlrs_request_boxes', '', 'reseller', $me, $q, $s ) . '<div class="box">' . wlrs_details( $q ) . '</div><div class="box"><h2>' . esc_html__( 'Customer', 'resellerfront' ) . '</h2>' . wlrs_details_once( $q ) . '<p>' . esc_html( $q->date ) . '</p><p>' . wlrs_a( wlrs_url( $s, 'track/' . $q->view ), __( 'See the customer\'s page', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) . '</p></div>';
}

/* ---------- Asking for something new in the catalog ---------- */

function wlrs_ask( $id ) {
	$p = wlrs_get( 'wlrs_ask', $id );
	$m = $p ? get_post_meta( $p->ID, '_wlrs', true ) : null;
	return is_array( $m ) ? (object) ( $m + array( 'group' => '', 'brand' => '', 'name' => '', 'note' => '', 'email' => '', 'reply' => '', 'site_name' => '', 'id' => $p->ID, 'date' => get_the_date( '', $p ), 'site' => (int) get_post_meta( $p->ID, '_wlrs_site', true ), 'state' => (string) get_post_meta( $p->ID, '_wlrs_state', true ) ) ) : null;
}
/** Newest first. States: wait, all, one, no. */
function wlrs_asks( $site, $state = '' ) {
	$m = array();
	$site && $m[] = array( 'key' => '_wlrs_site', 'value' => (int) $site );
	$state && $m[] = array( 'key' => '_wlrs_state', 'value' => $state );
	return array_values( array_filter( array_map( 'wlrs_ask', get_posts( array( 'post_type' => 'wlrs_ask', 'numberposts' => $site ? 50 : 300, 'orderby' => 'ID', 'fields' => 'ids', 'meta_query' => $m ) ) ) ) ); // phpcs:ignore
}
function wlrs_ask_name( $a ) {
	return trim( $a->brand . ' ' . $a->name );
}
function wlrs_ask_post( $me, $s, $in ) {
	$d    = array( 'group' => wlrs_line( $in['group'] ?? '', 80 ), 'brand' => wlrs_line( $in['brand'] ?? '', 80 ), 'name' => wlrs_line( $in['name'] ?? '', 150 ), 'note' => wlrs_lines( $in['note'] ?? '', 1000 ) );
	$name = trim( $d['brand'] . ' ' . $d['name'] );
	$wait = array_filter( wlrs_asks( $s->id, 'wait' ) );
	$bad  = '';
	if ( '' === $d['name'] ) {
		$bad = __( 'Write what should be added.', 'resellerfront' );
	}
	foreach ( $bad ? array() : wlrs_items() as $i ) {
		if ( wlrs_item_for( $i, $s->id ) && wlrs_same( $i->name ) === wlrs_same( $name ) ) {
			/* translators: %s: item name */
			$bad = sprintf( in_array( $i->id, array_map( 'intval', $s->hide ), true ) ? __( '%s is in the catalog already. Switch it on in the list above.', 'resellerfront' ) : __( '%s is on your website already.', 'resellerfront' ), $i->name );
		}
	}
	foreach ( $wait as $a ) {
		if ( wlrs_same( wlrs_ask_name( $a ) ) === wlrs_same( $name ) ) {
			/* translators: %s: item name */
			$bad = $bad ? $bad : sprintf( __( 'You already asked for %s.', 'resellerfront' ), $name );
		}
	}
	if ( count( $wait ) >= 30 ) {
		$bad = __( 'Please wait for the answers to your earlier requests first.', 'resellerfront' );
	}
	if ( $bad ) {
		$GLOBALS['wlrs_bad'] = $bad;
		return;
	}
	$id = wlrs_put( 'wlrs_ask', 0, $name, $d + array( 'email' => $me->email, 'site_name' => $s->name ) );
	update_post_meta( $id, '_wlrs_site', $s->id );
	update_post_meta( $id, '_wlrs_state', 'wait' );
	/* translators: 1: reseller name, 2: item name */
	wlrs_mail( wlrs_opt( 'email' ), sprintf( __( '%1$s asks to add %2$s', 'resellerfront' ), $s->name, $name ), implode( "\n\n", array_filter( array( $name . ( $d['group'] ? ' (' . $d['group'] . ')' : '' ), $d['note'], __( 'Answer here:', 'resellerfront' ) . "\n" . wlrs_owner_url( 'catalog' ) ) ) ), $me->email );
	wlrs_go( wlrs_to( $me, 'catalog', array( 'ok' => 'sent' ) ) );
}
function wlrs_ask_box( $me, $s ) {
	$v     = function ( $k ) {
		return ! empty( $GLOBALS['wlrs_bad'] ) ? wlrs_lines( wp_unslash( $_POST[ $k ] ?? '' ) ) : ''; // phpcs:ignore -- shown again, escaped.
	};
	$items = array_filter( wlrs_items(), function ( $i ) {
		return $i->all; // Another reseller's private items must not show up as suggestions.
	} );
	$group = array_values( array_unique( array_filter( wp_list_pluck( $items, 'group' ) ) ) );
	$brand = array_values( array_unique( array_filter( wp_list_pluck( $items, 'brand' ) ) ) );
	$o     = '<h2>' . esc_html__( 'Ask for something new', 'resellerfront' ) . '</h2><form method="post" class="box">' . wlrs_key( $me, 'ask' ) . '<p>' . esc_html__( 'Tell us what your customers need. If we can offer it, it goes on your website and in your request form.', 'resellerfront' ) . '</p><div class="pair">' . wlrs_in( __( 'Group', 'resellerfront' ), 'group', $v( 'group' ), 'text', '', $group, 'list="x-group-l" maxlength="80"' ) . wlrs_in( __( 'Brand (optional)', 'resellerfront' ), 'brand', $v( 'brand' ), 'text', '', $brand, 'list="x-brand-l" maxlength="80"' ) . '</div>' . wlrs_in( __( 'Name or model', 'resellerfront' ), 'name', $v( 'name' ), 'text', '', array(), 'maxlength="150" required' ) . wlrs_in( __( 'Anything else? (optional)', 'resellerfront' ), 'note', $v( 'note' ), 'area', __( 'For example, how many of your customers want it.', 'resellerfront' ), array(), 'rows="3" maxlength="1000"' ) . '<p class="end"><button class="b main">' . esc_html__( 'Send', 'resellerfront' ) . '</button></p></form>';
	$asks  = wlrs_asks( $s->id );
	if ( $asks ) {
		$say = array( 'wait' => __( 'Waiting for an answer', 'resellerfront' ), 'all' => __( 'Added', 'resellerfront' ), 'one' => __( 'Added', 'resellerfront' ), 'no' => __( 'Not added', 'resellerfront' ) );
		$o  .= '<h2>' . esc_html__( 'What you asked for', 'resellerfront' ) . '</h2><ul class="list">';
		foreach ( $asks as $a ) {
			$o .= '<li><div><b>' . esc_html( wlrs_ask_name( $a ) ) . '</b><span>' . esc_html( $a->date . ( $a->reply ? ' · ' . $a->reply : '' ) ) . '</span></div><span class="tag' . ( 'wait' === $a->state ? ' wait' : ( 'no' === $a->state ? ' off' : '' ) ) . '">' . esc_html( $say[ $a->state ] ?? '' ) . '</span></li>';
		}
		$o .= '</ul>';
	}
	return $o;
}
/** The owner's answer: 'all' adds it for everyone, 'one' only for that reseller, 'no' declines. $d can correct the spelling. */
function wlrs_ask_answer( $id, $what, $d, $reply ) {
	$a = wlrs_ask( $id );
	if ( ! $a || ! in_array( $what, array( 'all', 'one', 'no' ), true ) || ! update_post_meta( $a->id, '_wlrs_state', $what, 'wait' ) ) {
		return; // Unknown, or answered already.
	}
	$name = wlrs_ask_name( $a );
	if ( 'no' !== $what ) {
		$d    = array( 'group' => wlrs_line( $d['group'] ?? '', 80 ), 'brand' => wlrs_line( $d['brand'] ?? '', 80 ), 'name' => wlrs_line( $d['name'] ?? '', 150 ) );
		$d    = '' === $d['name'] ? array( 'group' => $a->group, 'brand' => $a->brand, 'name' => $a->name ) : $d;
		$had  = wlrs_item_find( trim( $d['brand'] . ' ' . $d['name'] ) );
		$for  = $had ? $had->for : array();
		$for[] = $a->site;
		$new  = $had ? wlrs_item_save( $had->id, array( 'all' => $had->all || 'all' === $what ? '1' : '', 'for' => $for ) ) : wlrs_item_save( 0, $d + array( 'all' => 'all' === $what ? '1' : '', 'for' => 'one' === $what ? $for : array() ) );
		$i    = wlrs_item( $new );
		$name = $i ? $i->name : $name;
	}
	$m = array_intersect_key( (array) $a, array_flip( array( 'group', 'brand', 'name', 'note', 'email', 'site_name' ) ) );
	update_post_meta( $a->id, '_wlrs', wp_slash( $m + array( 'reply' => $reply ) ) );
	$s = wlrs_site( $a->site );
	if ( $s && in_array( $a->email, $s->login, true ) ) {
		/* translators: %s: item name */
		wlrs_mail( $a->email, sprintf( 'no' === $what ? __( 'Your request to add %s', 'resellerfront' ) : __( '%s is on your website now', 'resellerfront' ), $name ), ( 'no' === $what ? __( "We can't add this to your website right now.", 'resellerfront' ) : __( 'Your customers can choose it from now on.', 'resellerfront' ) . "\n" . wlrs_url( $s ) ) . ( $reply ? "\n\n" . $reply : '' ), '', $s->name );
	}
}
