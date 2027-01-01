<?php
/** Looks for the owner's name on a reseller's website, and answers WordPress's personal data requests. */
defined( 'ABSPATH' ) || exit;

/** Words that must never show on a reseller's website. Until the owner writes a list, this website's own details. */
function wlrs_words() {
	$w = wlrs_opt( 'words' );
	if ( null === $w ) {
		$w = implode( "\n", array( wlrs_opt( 'name' ), get_bloginfo( 'name' ), preg_replace( '/:\d+$/', '', wlrs_main() ), wlrs_opt( 'email' ) ) );
	}
	return array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/\R/', html_entity_decode( (string) $w, ENT_QUOTES, 'UTF-8' ) ) ), function ( $x ) {
		return mb_strlen( $x ) > 2;
	} ) ) );
}
/** Page name => words found there. Reads every page as a visitor gets it. */
function wlrs_traces( $s ) {
	$re   = array();
	foreach ( wlrs_words() as $w ) {
		$re[ $w ] = '/(?<![\p{L}\p{N}])' . preg_quote( $w, '/' ) . '(?![\p{L}\p{N}])/iu';
	}
	$out  = array();
	$own  = wlrs_origin( $s );
	$look = function ( $name, $html ) use ( &$out, $re, $own ) {
		$html = $own ? wlrs_hide_files( $html, $own ) : preg_replace( '~https?:(?:\\\\?/){2}[^\s"\'<>]*~', '', $html ); // On a path of this website every address holds its name. The screen says so.
		$html = html_entity_decode( $html, ENT_QUOTES, 'UTF-8' );
		foreach ( $re as $w => $r ) {
			if ( preg_match( $r, $html ) ) {
				$out[ $name ][] = $w;
			}
		}
	};
	$was = $GLOBALS['wlrs_preview'] ?? null;
	$GLOBALS['wlrs_preview'] = true;
	foreach ( wlrs_pages( $s ) as $p ) {
		$look( $p->title, wlrs_html( $s, $p->title, wlrs_sections( $s, $p ), array( 'page' => $p ) ) );
	}
	$text = '';
	foreach ( wlrs_items( $s ) as $i ) {
		$text .= $i->name . "\n" . $i->text . "\n" . $i->links . "\n" . $i->price . "\n";
	}
	$look( __( 'Catalog', 'resellerfront' ), esc_html( $text ) );
	$look( __( 'Request page', 'resellerfront' ), esc_html( implode( "\n", wlrs_statuses() ) . "\n" . wlrs_ship_to( (object) array( 'number' => '' ), $s ) . apply_filters( 'wlrs_public_words', '', $s ) ) );
	$GLOBALS['wlrs_preview'] = $was;
	return $out;
}

/* ---------- Tools > Export and Erase Personal Data ---------- */

function wlrs_requests_of( $email ) {
	return array_filter( array_map( 'wlrs_request', get_posts( array( 'post_type' => 'wlrs_request', 'numberposts' => -1, 'fields' => 'ids', 's' => $email ) ) ), function ( $q ) use ( $email ) {
		return $q && strtolower( $q->email ) === strtolower( $email );
	} );
}
add_filter( 'wp_privacy_personal_data_exporters', function ( $l ) {
	$l['wlrs'] = array( 'exporter_friendly_name' => __( 'Reseller requests', 'resellerfront' ), 'callback' => function ( $email ) {
		$out = array();
		foreach ( wlrs_requests_of( $email ) as $q ) {
			$d = array();
			foreach ( array_merge( array( array( __( 'Name', 'resellerfront' ), $q->name ), array( __( 'Email', 'resellerfront' ), $q->email ) ), $q->once, ...$q->items ) as $p ) {
				$d[] = array( 'name' => $p[0], 'value' => $p[1] );
			}
			$out[] = array( 'group_id' => 'wlrs', 'group_label' => __( 'Requests', 'resellerfront' ), 'item_id' => 'wlrs-' . $q->id, 'data' => apply_filters( 'wlrs_privacy_request', $d, $q ) );
		}
		return array( 'data' => $out, 'done' => true );
	} );
	return $l;
} );
add_filter( 'wp_privacy_personal_data_erasers', function ( $l ) {
	$l['wlrs'] = array( 'eraser_friendly_name' => __( 'Reseller requests', 'resellerfront' ), 'callback' => function ( $email ) {
		$n = 0;
		foreach ( wlrs_requests_of( $email ) as $q ) {
			if ( apply_filters( 'wlrs_privacy_keep', metadata_exists( 'post', $q->id, '_wlrs_money' ), $q ) ) { // The accounts still need the amounts, but not the person. Also while the add-on that keeps them is off.
				wp_update_post( array( 'ID' => $q->id, 'post_content' => '' ) );
				update_post_meta( $q->id, '_wlrs', wp_slash( array( 'name' => __( 'Deleted', 'resellerfront' ), 'email' => '', 'names' => $q->names, 'site_name' => $q->site_name ) ) );
				foreach ( array( 'notes', 'public', 'view', 'approve' ) as $k ) {
					delete_post_meta( $q->id, '_wlrs_' . $k );
				}
				$n++;
				continue;
			}
			$n += wp_delete_post( $q->id, true ) ? 1 : 0;
		}
		return array( 'items_removed' => $n, 'items_retained' => false, 'messages' => array(), 'done' => true );
	} );
	return $l;
} );
