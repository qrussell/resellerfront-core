<?php
/**
 * Lists of requests, items and customers for another program, such as Microsoft Access or a spreadsheet.
 * Column names are plain English letters and stay the same in every language, because saved imports depend on them.
 */
defined( 'ABSPATH' ) || exit;

/** What can be downloaded: name and explanation. */
function wlrs_export_files() {
	return (array) apply_filters( 'wlrs_export_files', array(
		'requests'  => array( __( 'Requests', 'resellerfront' ), __( 'One row per request: customer, reseller, status and answers.', 'resellerfront' ) ),
		'items'     => array( __( 'Items', 'resellerfront' ), __( 'One row per item in a request, with a column for each question on your form.', 'resellerfront' ) ),
		'customers' => array( __( 'Customers', 'resellerfront' ), __( 'One row per customer of each reseller.', 'resellerfront' ) ),
	) );
}
/** A column name that Access takes: letters and numbers only, and not used twice. */
function wlrs_export_column( $label, $used ) {
	$n = substr( str_replace( ' ', '', ucwords( trim( preg_replace( '/[^A-Za-z0-9]+/', ' ', remove_accents( $label ) ) ) ) ), 0, 50 );
	$n = '' === $n ? 'Answer' : $n;
	$k = $n;
	for ( $i = 2; in_array( strtolower( $k ), array_map( 'strtolower', $used ), true ); $i++ ) {
		$k = $n . $i;
	}
	return $k;
}
/** One value: on one line, because Access starts a new record at a line break, and never run as a formula. */
function wlrs_export_value( $v ) {
	if ( ! is_string( $v ) ) {
		return $v;
	}
	$v = trim( preg_replace( '/\s*[\r\n]+\s*/', '; ', trim( $v ) ) );
	return preg_match( '/^[=+@\t-]/', $v ) && ! preg_match( '/^[+-]?[\d\s().\/-]+$/', $v ) ? "'" . $v : $v;
}
function wlrs_export_customer( $q ) {
	return 'C' . strtoupper( substr( md5( $q->site . '|' . strtolower( $q->email ) ), 0, 12 ) );
}
function wlrs_export_pairs( $list ) {
	return implode( '; ', array_map( function ( $a ) {
		return $a[0] . ': ' . $a[1];
	}, $list ) );
}
/** The rows of one file, the column names first. $since: a day like 2026-12-31, or empty for everything. */
function wlrs_export_rows( $what, $since = '' ) {
	$all   = array_filter( array_map( 'wlrs_request', get_posts( array( 'post_type' => 'wlrs_request', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids' ) ) ) );
	$day   = function ( $id ) {
		return get_the_date( 'Y-m-d', $id );
	};
	$new   = array_filter( $all, function ( $q ) use ( $since, $day ) {
		return '' === $since || $day( $q->id ) >= $since;
	} );
	$rows  = array();
	if ( 'requests' === $what ) {
		$cols   = (array) apply_filters( 'wlrs_export_request_columns', array( 'RequestNumber', 'ReceivedDate', 'Status', 'WaitingFor', 'CustomerID', 'CustomerName', 'CustomerEmail', 'ResellerID', 'Reseller', 'ItemCount', 'Items', 'OtherAnswers', 'MessageToCustomer', 'Notes' ) );
		$rows[] = $cols;
		foreach ( $new as $q ) {
			$r      = (array) apply_filters( 'wlrs_export_request', array( 'RequestNumber' => $q->number, 'ReceivedDate' => $day( $q->id ), 'Status' => wlrs_status_name( $q->status ), 'WaitingFor' => wlrs_hold_name( wlrs_hold( $q, wlrs_site( $q->site ) ) ), 'CustomerID' => wlrs_export_customer( $q ), 'CustomerName' => $q->name, 'CustomerEmail' => $q->email, 'ResellerID' => $q->site, 'Reseller' => $q->site_name, 'ItemCount' => count( $q->items ), 'Items' => implode( ', ', $q->names ), 'OtherAnswers' => wlrs_export_pairs( $q->once ), 'MessageToCustomer' => $q->public, 'Notes' => $q->notes ), $q );
			$rows[] = array_map( function ( $c ) use ( $r ) {
				return $r[ $c ] ?? '';
			}, $cols );
		}
	} elseif ( 'items' === $what ) {
		$cols = array( 'ItemID', 'RequestNumber', 'Position', 'Item' );
		$at   = array();
		foreach ( $all as $q ) { // From every request, so that a later start date gives the same columns.
			foreach ( $q->items as $i ) {
				foreach ( $i as $a ) {
					if ( ! isset( $at[ $a[0] ] ) ) {
						$at[ $a[0] ] = count( $cols );
						$cols[]      = wlrs_export_column( $a[0], $cols );
					}
				}
			}
		}
		$rows[] = $cols;
		foreach ( $new as $q ) {
			foreach ( array_values( $q->items ) as $n => $i ) {
				$r = array( $q->number . '-' . ( $n + 1 ), $q->number, $n + 1, $q->names[ $n ] ?? '' ) + array_fill( 0, count( $cols ), '' );
				foreach ( $i as $a ) {
					$r[ $at[ $a[0] ] ] = $a[1];
				}
				$rows[] = $r;
			}
		}
	} elseif ( 'customers' === $what ) {
		$rows[] = array( 'CustomerID', 'Name', 'Email', 'ResellerID', 'Reseller', 'OtherAnswers', 'FirstRequestDate', 'LastRequestDate', 'Requests' );
		$list   = array();
		foreach ( $all as $q ) { // The newest request has the newest name and address.
			$k          = wlrs_export_customer( $q );
			$list[ $k ] = array( $k, $q->name, $q->email, $q->site, $q->site_name, wlrs_export_pairs( $q->once ), $list[ $k ][6] ?? $day( $q->id ), $day( $q->id ), ( $list[ $k ][8] ?? 0 ) + 1 );
		}
		foreach ( $list as $r ) {
			if ( '' !== $r[2] && ( '' === $since || $r[7] >= $since ) ) {
				$rows[] = $r;
			}
		}
	} else {
		$rows = (array) apply_filters( 'wlrs_export_rows', array(), $what, $since );
	}
	return $rows;
}
/** The export page of the owner's portal, and its downloads. */
function wlrs_owner_export( $me, $id, $in ) {
	$g     = function ( $k ) {
		return isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? wlrs_line( wp_unslash( $_GET[ $k ] ) ) : ''; // phpcs:ignore
	};
	$files = wlrs_export_files();
	$since = preg_match( '/^\d{4}-\d\d-\d\d$/', $g( 'since' ) ) ? $g( 'since' ) : '';
	$what  = $g( 'file' );
	if ( '' !== $id || '' !== $what && ! isset( $files[ $what ] ) ) {
		wlrs_missing();
	}
	if ( '' !== $what ) {
		$rows = wlrs_export_rows( $what, $since );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Content-Disposition: attachment; filename="' . $what . '.csv"' );
		$f = fopen( 'php://output', 'w' ); // phpcs:ignore
		foreach ( $rows as $r ) {
			fputcsv( $f, array_map( 'wlrs_export_value', $r ), ',', '"', '' );
		}
		exit;
	}
	$o = wlrs_h1( __( 'Export', 'resellerfront' ), '', array( wlrs_owner_url( 'requests' ), __( 'All requests', 'resellerfront' ) ) ) . '<p>' . esc_html__( 'Download your data for Microsoft Access, a spreadsheet or your bookkeeping. The files contain your customers\' details, so keep them private.', 'resellerfront' ) . '</p><form class="box narrow" action="' . esc_url( wlrs_owner_url( 'export' ) ) . '">' . wlrs_in( __( 'Only since this day (optional)', 'resellerfront' ), 'since', $since, 'date', __( 'Empty gives you everything.', 'resellerfront' ) ) . '<ul class="list">';
	foreach ( $files as $k => $f ) {
		/* translators: %s: name of a list, such as Requests */
		$o .= '<li><div><b>' . esc_html( $f[0] ) . '</b><span>' . esc_html( $f[1] ) . '</span></div><button class="b" name="file" value="' . esc_attr( $k ) . '" aria-label="' . esc_attr( sprintf( __( 'Download: %s', 'resellerfront' ), $f[0] ) ) . '">' . esc_html__( 'Download', 'resellerfront' ) . '</button></li>';
	}
	$o .= '</ul></form><div class="box narrow"><h2>' . esc_html__( 'Bring it into Microsoft Access', 'resellerfront' ) . '</h2><ol>';
	foreach ( array(
		__( 'In Access, open External Data > New Data Source > From File > Text File, and choose the file.', 'resellerfront' ),
		__( 'The first time, import into a new table. Later, append to that table.', 'resellerfront' ),
		__( 'Choose Delimited, then Comma. Set the text qualifier to " and tick "First Row Contains Field Names".', 'resellerfront' ),
		__( 'If letters with accents look wrong, choose Advanced and set the code page to Unicode (UTF-8).', 'resellerfront' ),
		__( 'Choose the first column as the primary key, for example RequestNumber. Access then refuses a row that is already there.', 'resellerfront' ),
		__( 'Save the import steps at the end. Next time, run them from External Data > Saved Imports.', 'resellerfront' ),
	) as $t ) {
		$o .= '<li>' . esc_html( $t ) . '</li>';
	}
	$o .= '</ol><p class="soft">' . esc_html__( 'Appending adds new rows only. To take over changes to requests you already have, such as a new status, import everything into a new table. Items refer to their request by RequestNumber, and requests to their customer by CustomerID. A new question on your form adds a column to Items.', 'resellerfront' ) . '</p></div>';
	wlrs_ui( $me, __( 'Export', 'resellerfront' ), $o, 'requests' );
}
