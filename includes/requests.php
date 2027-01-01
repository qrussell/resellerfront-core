<?php
/** The request form, saved requests and email. */
defined( 'ABSPATH' ) || exit;

/** A saved request, or null. */
function wlrs_request( $id ) {
	$p = wlrs_get( 'wlrs_request', $id );
	$m = $p ? get_post_meta( $p->ID, '_wlrs', true ) : null;
	if ( ! is_array( $m ) ) {
		return null;
	}
	$g = function ( $k ) use ( $p ) {
		return (string) get_post_meta( $p->ID, '_wlrs_' . $k, true );
	};
	return (object) ( $m + array( 'items' => array(), 'once' => array(), 'names' => array(), 'other' => array(), 'site_name' => '' ) + array( 'id' => $p->ID, 'number' => $p->post_title, 'date' => get_the_date( '', $p ), 'site' => (int) $g( 'site' ), 'status' => $g( 'status' ), 'ok' => $g( 'ok' ), 'ok_by' => $g( 'ok_by' ), 'public' => $g( 'public' ), 'notes' => $g( 'notes' ), 'view' => $g( 'view' ), 'approve' => $g( 'approve' ) ) );
}
/** Requests, newest first. $site 0 means all. Returns the requests and how many there are. */
function wlrs_requests( $site, $q = '', $status = '', $page = 1, $per = 30 ) {
	$m = array();
	$site && $m[] = array( 'key' => '_wlrs_site', 'value' => (int) $site );
	if ( 'open' === $status ) {
		$m[] = array( 'key' => '_wlrs_status', 'value' => wlrs_ended(), 'compare' => 'NOT IN' );
	} elseif ( '' !== $status ) {
		$m[] = array( 'key' => '_wlrs_status', 'value' => $status );
	}
	$w = new WP_Query( array( 'post_type' => 'wlrs_request', 'post_status' => 'publish', 'posts_per_page' => $per, 'paged' => max( 1, (int) $page ), 'orderby' => 'ID', 'order' => 'DESC', 's' => $q, 'fields' => 'ids', 'meta_query' => $m, 'suppress_filters' => true ) ); // phpcs:ignore
	return array( array_values( array_filter( array_map( 'wlrs_request', $w->posts ) ) ), (int) $w->found_posts );
}
/** Finds a request by its private link, and only on the website it was made on. */
function wlrs_by_token( $kind, $token, $site ) {
	if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ) {
		return null;
	}
	foreach ( get_posts( array( 'post_type' => 'wlrs_request', 'numberposts' => 5, 'fields' => 'ids', 'meta_key' => '_wlrs_' . $kind, 'meta_value' => $token ) ) as $id ) { // phpcs:ignore
		$q = wlrs_request( $id );
		if ( $q && hash_equals( $q->$kind, $token ) && $q->site === (int) $site ) { // The database ignores upper and lower case.
			return $q;
		}
	}
	return null;
}
/** Why this request can't be approved now, in words, or an empty string when it can. */
function wlrs_approve_why( $q, $s ) {
	if ( $q->ok ) {
		return __( 'This request is approved already.', 'resellerfront' );
	}
	if ( WLRS_CANCELLED === $q->status ) {
		return __( 'This request was cancelled, so there is nothing to approve.', 'resellerfront' );
	}
	return (string) apply_filters( 'wlrs_approve_why', '', $q, $s );
}
/** Why the work has to wait, or an empty string. Here only 'ok': the reseller hasn't approved the request. Add-ons have their own reasons, with their names in wlrs_hold_names. */
function wlrs_hold( $q, $s ) {
	if ( in_array( $q->status, wlrs_ended(), true ) ) {
		return '';
	}
	return (string) apply_filters( 'wlrs_hold', $s && $s->approve && ! $q->ok ? 'ok' : '', $q, $s );
}
function wlrs_hold_name( $why ) {
	return (string) ( apply_filters( 'wlrs_hold_names', array( 'ok' => __( 'Not approved yet', 'resellerfront' ) ) )[ $why ] ?? '' );
}
function wlrs_approve( $q, $by ) {
	$s = wlrs_site( $q->site );
	if ( '' !== wlrs_approve_why( $q, $s ) || ! add_post_meta( $q->id, '_wlrs_ok', current_time( 'mysql' ), true ) ) {
		return false;
	}
	update_post_meta( $q->id, '_wlrs_ok_by', wp_slash( $by ) );
	$q = wlrs_request( $q->id );
	do_action( 'wlrs_request_changed', $q );
	$wait = wlrs_hold_name( wlrs_hold( $q, $s ) );
	/* translators: 1: request number, 2: what the work waits for */
	wlrs_mail( wlrs_opt( 'email' ), sprintf( $wait ? __( '%1$s: approved. %2$s', 'resellerfront' ) : /* translators: %1$s: request number */ __( '%1$s: approved, OK to start', 'resellerfront' ), $q->number, $wait ), $q->site_name . "\n\n" . wlrs_owner_url( 'requests/' . $q->id ) );
	return true;
}

/* ---------- The form ---------- */

function wlrs_other() {
	return __( 'Something else', 'resellerfront' );
}
/** Reads what was typed. Nothing is trusted: choices have to be on the list. */
function wlrs_form_clean( $in, $s ) {
	$items = null;
	$read  = function ( $f, $v, $x ) use ( $s, &$items ) {
		if ( 'item' === $f['type'] ) {
			$items = null === $items ? wlrs_items( $s ) : $items;
			$x     = wlrs_line( $x );
			return isset( $items[ is_scalar( $v ) ? (int) $v : 0 ] ) ? array( (string) (int) $v, '' ) : array( 'other' === $v || '' !== $x || ! $items ? 'other' : '', $x );
		}
		if ( 'checks' === $f['type'] ) {
			return array_values( array_intersect( $f['options'], array_filter( (array) $v, 'is_string' ) ) );
		}
		if ( in_array( $f['type'], array( 'select', 'radio' ), true ) ) {
			return in_array( $v, $f['options'], true ) ? $v : '';
		}
		return in_array( $f['type'], array( 'area', 'address' ), true ) ? wlrs_lines( $v, 3000 ) : wlrs_line( $v );
	};
	$get = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array();
	};
	$out = array( 'name' => wlrs_line( $in['name'] ?? '' ), 'email' => wlrs_line( $in['email'] ?? '' ), 'once' => array(), 'items' => array() );
	foreach ( wlrs_fields( 'once', $s ) as $f ) {
		$out['once'][ $f['id'] ] = $read( $f, $get( 'd' )[ $f['id'] ] ?? '', $get( 'd' )[ $f['id'] . 'x' ] ?? '' );
	}
	$rows = array_slice( array_values( array_filter( $get( 'i' ), 'is_array' ) ), 0, max( 1, (int) wlrs_opt( 'max' ) ) );
	foreach ( $rows ? $rows : array( array() ) as $n => $r ) {
		foreach ( wlrs_fields( 'item', $s ) as $f ) {
			$v = $r[ $f['id'] ] ?? ( ! $rows && 'item' === $f['type'] && isset( $in['item'] ) ? $in['item'] : '' ); // A link from the catalog chooses the item.
			$out['items'][ $n ][ $f['id'] ] = $read( $f, $v, $r[ $f['id'] . 'x' ] ?? '' );
		}
	}
	return $out;
}
function wlrs_blank( $f, $v ) {
	return 'item' === $f['type'] ? '' === $v[0] || 'other' === $v[0] && '' === $v[1] : ( is_array( $v ) ? ! $v : '' === $v );
}
/** Field id => message. */
function wlrs_form_errors( $f, $s ) {
	$e    = array();
	$noun = wlrs_opt( 'item' ) ? wlrs_opt( 'item' ) : __( 'Item', 'resellerfront' );
	foreach ( $f['items'] as $n => $row ) {
		foreach ( wlrs_fields( 'item', $s ) as $d ) {
			if ( $d['req'] && wlrs_blank( $d, $row[ $d['id'] ] ) ) {
				/* translators: %s: name of the form field */
				$e[ "i$n-{$d['id']}" ] = ( count( $f['items'] ) > 1 ? $noun . ' ' . ( $n + 1 ) . ': ' : '' ) . sprintf( __( 'fill in "%s".', 'resellerfront' ), $d['label'] );
			}
		}
	}
	'' === $f['name'] && $e['name'] = __( 'add your name.', 'resellerfront' );
	is_email( $f['email'] ) || $e['email'] = __( 'add a valid email address.', 'resellerfront' );
	foreach ( wlrs_fields( 'once', $s ) as $d ) {
		if ( $d['req'] && wlrs_blank( $d, $f['once'][ $d['id'] ] ) ) {
			/* translators: %s: name of the form field */
			$e[ 'd-' . $d['id'] ] = sprintf( __( 'fill in "%s".', 'resellerfront' ), $d['label'] );
		}
	}
	return array_map( function ( $m ) {
		return mb_strtoupper( mb_substr( $m, 0, 1 ) ) . mb_substr( $m, 1 );
	}, $e );
}
/** One field. $n is the row for fields asked per item, or null. */
function wlrs_field_html( $f, $n, $v, $e, $s ) {
	$id   = null === $n ? 'd-' . $f['id'] : "i$n-{$f['id']}";
	$name = null === $n ? "d[{$f['id']}]" : "i[$n][{$f['id']}]";
	$many = in_array( $f['type'], array( 'radio', 'checks' ), true );
	$opt  = $f['req'] ? '' : ' <span>' . esc_html__( '(optional)', 'resellerfront' ) . '</span>';
	$hint = '' !== $f['hint'] ? '<small id="' . $id . '-h">' . esc_html( $f['hint'] ) . '</small>' : '';
	$at   = ( $hint ? ' aria-describedby="' . $id . '-h"' : '' ) . ( isset( $e[ $id ] ) ? ' aria-invalid="true"' : '' );
	if ( $many ) {
		$o = '<fieldset class="f pick" id="' . $id . '" tabindex="-1"' . $at . '><legend>' . esc_html( $f['label'] ) . $opt . '</legend>';
		foreach ( $f['options'] as $c ) {
			$o .= '<label><input type="' . ( 'radio' === $f['type'] ? 'radio' : 'checkbox' ) . '" name="' . $name . ( 'checks' === $f['type'] ? '[]' : '' ) . '" value="' . esc_attr( $c ) . '"' . checked( in_array( $c, (array) $v, true ), true, false ) . ( 'radio' === $f['type'] && $f['req'] ? ' required' : '' ) . '> ' . esc_html( $c ) . '</label>';
		}
		return $o . $hint . '</fieldset>';
	}
	$at .= ' id="' . $id . '" name="' . $name . '"' . ( $f['req'] ? ' required' : '' );
	$o   = '<div class="f' . ( in_array( $f['type'], array( 'area', 'address' ), true ) ? ' full' : '' ) . '"><label for="' . $id . '">' . esc_html( $f['label'] ) . $opt . '</label>';
	if ( 'item' === $f['type'] && wlrs_items( $s ) ) {
		$o .= '<select class="other"' . $at . '><option value="">' . esc_html__( 'Choose one', 'resellerfront' ) . '</option>';
		foreach ( wlrs_grouped( wlrs_items( $s ) ) as $g => $list ) {
			$o .= '' !== (string) $g ? '<optgroup label="' . esc_attr( $g ) . '">' : '';
			foreach ( $list as $i ) {
				$o .= '<option value="' . $i->id . '"' . selected( $v[0], (string) $i->id, false ) . '>' . esc_html( $i->name ) . '</option>';
			}
			$o .= '' !== (string) $g ? '</optgroup>' : '';
		}
		$o .= '<option value="other"' . selected( $v[0], 'other', false ) . '>' . esc_html( wlrs_other() ) . '</option></select><input class="otherx" maxlength="200" name="' . substr( $name, 0, -1 ) . 'x]" value="' . esc_attr( $v[1] ) . '" aria-label="' . esc_attr__( 'Not on the list? Write what it is', 'resellerfront' ) . '" placeholder="' . esc_attr__( 'Not on the list? Write what it is', 'resellerfront' ) . '">';
	} elseif ( 'item' === $f['type'] ) {
		$o .= '<input maxlength="200"' . str_replace( 'name="' . $name, 'name="' . substr( $name, 0, -1 ) . 'x]', $at ) . ' value="' . esc_attr( $v[1] ) . '">';
	} elseif ( 'select' === $f['type'] ) {
		$o .= '<select' . $at . '><option value="">' . esc_html__( 'Choose one', 'resellerfront' ) . '</option>';
		foreach ( $f['options'] as $c ) {
			$o .= '<option' . selected( $v, $c, false ) . '>' . esc_html( $c ) . '</option>';
		}
		$o .= '</select>';
	} elseif ( in_array( $f['type'], array( 'area', 'address' ), true ) ) {
		$o .= '<textarea rows="' . ( 'area' === $f['type'] ? 4 : 3 ) . '" maxlength="3000"' . ( 'address' === $f['type'] ? ' autocomplete="street-address"' : '' ) . $at . '>' . esc_textarea( $v ) . '</textarea>';
	} else {
		$o .= '<input maxlength="200" type="' . $f['type'] . '"' . ( array( 'tel' => ' autocomplete="tel"', 'number' => ' min="0" step="any" inputmode="decimal"' )[ $f['type'] ] ?? '' ) . $at . ' value="' . esc_attr( $v ) . '">';
	}
	return $o . $hint . '</div>';
}
function wlrs_form( $s, $page, $f, $e ) {
	$noun = wlrs_opt( 'item' ) ? wlrs_opt( 'item' ) : __( 'Item', 'resellerfront' );
	$max  = max( 1, (int) wlrs_opt( 'max' ) );
	$o    = '<form id="req" class="req" method="post" action="' . esc_url( wlrs_url( $s, $page->slug ) ) . '" data-noun="' . esc_attr( $noun ) . '" data-wait="' . esc_attr__( 'Sending…', 'resellerfront' ) . '">';
	if ( $e ) {
		$o .= '<div class="errors" id="errors" role="alert" tabindex="-1"><h2>' . esc_html__( "Your request hasn't been sent yet", 'resellerfront' ) . '</h2><ul>';
		foreach ( $e as $id => $m ) {
			$o .= '<li>' . ( 'form' === $id ? esc_html( $m ) : '<a href="#' . esc_attr( $id ) . '">' . esc_html( $m ) . '</a>' ) . '</li>';
		}
		$o .= '</ul></div>';
	}
	$fields = wlrs_fields( 'item', $s );
	if ( $fields ) {
		$o .= '<div id="rows">';
		foreach ( $f['items'] as $n => $row ) {
			$o .= '<fieldset class="row"><legend>' . esc_html( $max > 1 ? $noun . ' ' . ( $n + 1 ) : __( 'What you need', 'resellerfront' ) ) . '</legend><div class="g">';
			foreach ( $fields as $d ) {
				$o .= wlrs_field_html( $d, $n, $row[ $d['id'] ], $e, $s );
			}
			$o .= '</div>' . ( $max > 1 ? '<p class="noprint"><button type="button" class="lnk drop" hidden>' . esc_html__( 'Remove', 'resellerfront' ) . '</button></p>' : '' ) . '</fieldset>';
		}
		/* translators: %s: what the business calls one item */
		$o .= '</div>' . ( $max > 1 ? '<p><button type="button" class="btn plain" id="add" data-max="' . $max . '" hidden>' . esc_html( sprintf( __( 'Add another: %s', 'resellerfront' ), mb_strtolower( $noun ) ) ) . '</button></p>' : '' );
	}
	$o .= '<fieldset class="row"><legend>' . esc_html__( 'Your details', 'resellerfront' ) . '</legend><div class="g">';
	foreach ( array( 'name' => array( __( 'Your name', 'resellerfront' ), 'text' ), 'email' => array( __( 'Email', 'resellerfront' ), 'email' ) ) as $k => $l ) {
		$o .= '<div class="f"><label for="' . $k . '">' . esc_html( $l[0] ) . '</label><input id="' . $k . '" name="' . $k . '" type="' . $l[1] . '" autocomplete="' . $k . '" maxlength="200" required' . ( isset( $e[ $k ] ) ? ' aria-invalid="true"' : '' ) . ' value="' . esc_attr( $f[ $k ] ) . '"></div>';
	}
	foreach ( wlrs_fields( 'once', $s ) as $d ) {
		$o .= wlrs_field_html( $d, null, $f['once'][ $d['id'] ], $e, $s );
	}
	$note = (string) apply_filters( 'wlrs_form_note', '', $s );
	return $o . '</div></fieldset><p class="trap" aria-hidden="true"><label for="website">' . esc_html__( 'Leave this empty', 'resellerfront' ) . '</label><input id="website" name="website" tabindex="-1" autocomplete="off"></p>' . ( $note ? '<p class="note">' . esc_html( $note ) . '</p>' : '' ) . '<p class="send"><button class="btn">' . esc_html__( 'Send my request', 'resellerfront' ) . '</button></p><p class="note">' . esc_html__( 'We use these details to handle your request, and share them with the people who do the work.', 'resellerfront' ) . '</p></form>';
}
/** Counts tries from one address. True while there are some left. */
function wlrs_limit( $what, $max ) {
	$k = 'wlrs_n_' . md5( wp_salt() . $what );
	$n = (int) get_transient( $k );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return true;
}
/** Handles a sent form. Comes back only when something has to be corrected. */
function wlrs_form_post( $s, $page ) {
	$in = wp_unslash( $_POST ); // phpcs:ignore -- a public form.
	$f  = wlrs_form_clean( $in, $s );
	$e  = wlrs_form_errors( $f, $s );
	if ( ! empty( $in['website'] ) ) { // Only a bot fills in the hidden field.
		$e = array( 'form' => __( 'Your request was not sent. Please contact us instead.', 'resellerfront' ) );
	} elseif ( ! $e && ! wlrs_limit( 'form' . wlrs_ip(), 20 ) ) {
		$e = array( 'form' => __( 'Too many requests from your network in the last hour. Please try again later.', 'resellerfront' ) );
	}
	if ( ! $e ) {
		$q = wlrs_request_new( $s, $f );
		if ( $q ) {
			wlrs_request_mails( $s, $q );
			wlrs_go( wlrs_url( $s, 'track/' . $q->view ) );
		}
		$e = array( 'form' => __( 'Your request could not be saved. Please try again.', 'resellerfront' ) );
	}
	return array( 'f' => $f, 'e' => $e );
}
/** The typed values with their labels, so that a later change to the form can't change an old request. */
function wlrs_request_new( $s, $f ) {
	$items = wlrs_items( $s );
	$names = array();
	$other = array();
	$ids   = array();
	$say   = function ( $d, $v ) use ( $items, &$names, &$other, &$ids ) {
		if ( 'item' === $d['type'] ) {
			$ids[] = 'other' === $v[0] ? 0 : (int) $v[0];
			if ( 'other' === $v[0] && '' !== $v[1] ) {
				$other[] = $v[1];
			}
			$names[] = 'other' === $v[0] ? ( '' !== $v[1] ? $v[1] : wlrs_other() ) : ( isset( $items[ (int) $v[0] ] ) ? $items[ (int) $v[0] ]->name : '' );
			return end( $names );
		}
		return is_array( $v ) ? implode( ', ', $v ) : $v;
	};
	$list = function ( $fields, $row ) use ( $say ) {
		$out = array();
		foreach ( $fields as $d ) {
			$x = $say( $d, $row[ $d['id'] ] );
			'' === $x || $out[] = array( $d['label'], $x );
		}
		return $out;
	};
	$m = array( 'name' => $f['name'], 'email' => $f['email'], 'items' => array(), 'once' => $list( wlrs_fields( 'once', $s ), $f['once'] ), 'site_name' => $s->name );
	foreach ( $f['items'] as $row ) {
		$x = $list( wlrs_fields( 'item', $s ), $row );
		$x && $m['items'][] = $x;
	}
	$m['names'] = array_values( array_filter( $names ) );
	$m['other'] = $other;
	$q          = wlrs_request_store( $s, $m );
	if ( $q ) { // For add-ons: which catalog items, and how many of each.
		$many = '';
		foreach ( wlrs_fields( 'item', $s ) as $d ) {
			$many = '' === $many && 'number' === $d['type'] && $d['req'] ? $d['id'] : $many;
		}
		$rows = array();
		foreach ( $f['items'] as $n => $row ) {
			$rows[] = array( count( $ids ) === count( $f['items'] ) ? $ids[ $n ] : 0, '' === $many ? 1 : max( 1, min( 100000, (int) $row[ $many ] ) ) );
		}
		do_action( 'wlrs_request_new', $s, $q->id, $rows );
	}
	return $q;
}
function wlrs_request_store( $s, $m, $set = array() ) {
	$find = array( $m['name'], $m['email'], $s->name );
	foreach ( array_merge( array( $m['once'] ), $m['items'] ) as $l ) {
		$find = array_merge( $find, wp_list_pluck( $l, 1 ) );
	}
	// The content is only there so that a search finds names, serial numbers and the like.
	$id = wlrs_put( 'wlrs_request', 0, 'New', $m, array( 'post_content' => implode( "\n", $find ) ) + array_intersect_key( $set, array( 'post_date' => 1 ) ) );
	if ( ! $id ) {
		return null;
	}
	$number = $set['number'] ?? wlrs_opt( 'prefix' ) . ( 10000 + $id );
	wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $number, 'post_content' => $number . "\n" . implode( "\n", $find ) ) ) );
	$first = (string) array_keys( wlrs_statuses() )[0];
	foreach ( array( 'site' => $s->id, 'status' => $set['status'] ?? $first, 'view' => $set['view'] ?? wp_generate_password( 32, false ), 'approve' => $set['approve'] ?? wp_generate_password( 32, false ) ) + array_diff_key( $set, array( 'number' => 1, 'post_date' => 1 ) ) as $k => $v ) {
		update_post_meta( $id, '_wlrs_' . $k, wp_slash( (string) $v ) );
	}
	return wlrs_request( $id );
}

/* ---------- Email ---------- */

/** Sends one email. With $as, it comes from that reseller's name and the neutral address in Settings. */
function wlrs_mail( $to, $subject, $body, $reply = '', $as = '' ) {
	if ( ! is_email( $to ) ) {
		return false;
	}
	$addr = $as ? wlrs_opt( 'from' ) : '';
	$from = function ( $a ) use ( $addr ) {
		return $addr ? $addr : $a;
	};
	$name = function ( $n ) use ( $as ) {
		return $as ? $as : ( 'WordPress' === $n && wlrs_opt( 'name' ) ? wlrs_opt( 'name' ) : $n );
	};
	$hide = function ( $m ) use ( $addr ) {
		if ( $addr ) {
			$m->Sender   = $addr; // phpcs:ignore
			$m->Hostname = substr( strrchr( $addr, '@' ), 1 ); // phpcs:ignore -- part of the Message-ID.
			$m->XMailer  = ' '; // phpcs:ignore
		}
	};
	add_filter( 'wp_mail_from', $from, 999 );
	add_filter( 'wp_mail_from_name', $name, 999 );
	add_action( 'phpmailer_init', $hide, 999 );
	$sent = wp_mail( $to, $subject, $body, is_email( $reply ) ? array( 'Reply-To: ' . $reply ) : array() );
	remove_filter( 'wp_mail_from', $from, 999 );
	remove_filter( 'wp_mail_from_name', $name, 999 );
	remove_action( 'phpmailer_init', $hide, 999 );
	return $sent;
}
/** The email a customer gets. Only fixed wording and the number, so the form can't be used to send someone else's message. */
function wlrs_mail_text( $s, $q, $status = '' ) {
	/* translators: 1: request number, 2: status */
	return ( $status ? sprintf( __( '%1$s is now: %2$s.', 'resellerfront' ), $q->number, wlrs_status_name( $status ) ) . ( '' !== $q->public ? "\n\n" . $q->public : '' )
		/* translators: %s: request number */
		: sprintf( __( 'We have your request. Its number is %s.', 'resellerfront' ), $q->number ) ) . "\n\n" . __( 'Follow it here:', 'resellerfront' ) . "\n" . wlrs_url( $s, 'track/' . $q->view ) . "\n\n" . implode( "\n", array_filter( array( $s->name, $s->phone, $s->email ) ) );
}
function wlrs_request_text( $q ) {
	$o = '';
	foreach ( array_merge( $q->items, array( array_merge( array( array( __( 'Name', 'resellerfront' ), $q->name ), array( __( 'Email', 'resellerfront' ), $q->email ) ), $q->once ) ) ) as $l ) {
		foreach ( $l as $p ) {
			$o .= $p[0] . ': ' . $p[1] . "\n";
		}
		$o .= "\n";
	}
	return $o;
}
function wlrs_request_mails( $s, $q ) {
	$wait = wlrs_hold( $q, $s );
	$ask  = 'ok' === $wait;
	/* translators: 1: request number, 2: reseller name */
	wlrs_mail( wlrs_opt( 'email' ), sprintf( __( '%1$s: new request from a customer of %2$s', 'resellerfront' ), $q->number, $s->name ), wlrs_request_text( $q ) . ( $ask ? __( 'The reseller has to approve this request before you start.', 'resellerfront' ) . "\n\n" : ( $wait ? wlrs_hold_name( $wait ) . ".\n\n" : '' ) ) . wlrs_owner_url( 'requests/' . $q->id ), $q->email );
	/* translators: %s: request number */
	wlrs_mail( $q->email, sprintf( __( 'Your request %s', 'resellerfront' ), $q->number ), wlrs_mail_text( $s, $q ), $s->email, $s->name );
	foreach ( $s->login as $to ) {
		wlrs_mail( $to, sprintf( $ask ? /* translators: %s: request number */ __( '%s: please approve this request', 'resellerfront' ) : /* translators: %s: request number */ __( '%s: new request on your website', 'resellerfront' ), $q->number ), wlrs_request_text( $q ) . ( $ask ? __( 'Work starts once you approve it here:', 'resellerfront' ) . "\n" . wlrs_url( $s, 'approve/' . $q->approve ) : __( 'See it in your portal:', 'resellerfront' ) . "\n" . wlrs_url( $s, 'portal' ) ), '', $s->name );
	}
}
