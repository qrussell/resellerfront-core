<?php
/** The look and small parts that both portals share. */
defined( 'ABSPATH' ) || exit;

function wlrs_portal_head( $title ) {
	status_header( 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( "Content-Security-Policy: frame-ancestors 'none'; form-action 'self'" . rtrim( ' ' . implode( ' ', array_filter( (array) apply_filters( 'wlrs_form_origins', array() ) ) ) ) . "; base-uri 'none'" );
	echo '<!DOCTYPE html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><link rel="icon" href="data:,"><title>' . esc_html( $title ) . '</title>';
	wlrs_print_files( 'portal', 'css' );
	echo '</head>';
}
/** A small page without a menu. */
function wlrs_bare( $title, $html, $class = '' ) {
	wlrs_portal_head( $title );
	echo '<body class="bare ' . esc_attr( $class ) . '"><main>' . $html . '</main></body></html>'; // phpcs:ignore -- escaped where it is made.
	exit;
}
function wlrs_said() {
	return (array) apply_filters( 'wlrs_messages', array(
		'saved'    => __( 'Saved.', 'resellerfront' ),
		'live'     => __( 'The website is live.', 'resellerfront' ),
		'draft'    => __( 'Saved. The website is offline until you publish it.', 'resellerfront' ),
		'added'    => __( 'Added.', 'resellerfront' ),
		'gone'     => __( 'Deleted.', 'resellerfront' ),
		'sent'     => __( 'Sent. You get an email when there is an answer.', 'resellerfront' ),
		'mailed'   => __( 'The email is on its way.', 'resellerfront' ),
		'answered' => __( 'Your answer was sent.', 'resellerfront' ),
		'approved' => __( 'Approved. The work can start.', 'resellerfront' ),
		'setup'    => __( 'Your setup is ready. Create the first reseller website next.', 'resellerfront' ),
	) );
}
/** The page in full. $tab names the menu entry to mark. */
function wlrs_ui( $me, $title, $html, $tab = '', $wide = false ) {
	$n = (array) apply_filters( 'wlrs_portal_counts', $me->owner ? array( 'catalog' => count( wlrs_asks( 0, 'wait' ) ) ) : array(), $me );
	if ( $me->owner ) {
		$menu = array( '' => __( 'Websites', 'resellerfront' ), 'requests' => __( 'Requests', 'resellerfront' ), 'catalog' => __( 'Catalog', 'resellerfront' ), 'pages' => __( 'Page templates', 'resellerfront' ), 'articles' => __( 'Articles', 'resellerfront' ), 'settings' => __( 'Settings', 'resellerfront' ) );
		$name = wlrs_opt( 'name' ) ? wlrs_opt( 'name' ) : __( 'Reseller websites', 'resellerfront' );
	} else {
		$menu = array_filter( array( '' => __( 'Requests', 'resellerfront' ), 'pages' => wlrs_may( $me, 'pages' ) ? __( 'Pages', 'resellerfront' ) : '', 'articles' => wlrs_may( $me, 'pages' ) ? __( 'Articles', 'resellerfront' ) : '', 'design' => wlrs_may( $me, 'design' ) ? __( 'Design', 'resellerfront' ) : '', 'catalog' => wlrs_may( $me, 'catalog' ) ? __( 'Catalog', 'resellerfront' ) : '', 'details' => wlrs_may( $me, 'details' ) ? __( 'Contact details', 'resellerfront' ) : '', 'address' => wlrs_may_address( $me ) ? __( 'Web address', 'resellerfront' ) : '' ) );
		$name = $me->site->name;
	}
	$menu = array_filter( (array) apply_filters( 'wlrs_portal_menu', $menu, $me ) ); // Path of the screen => its name.
	wlrs_portal_head( $title . ' | ' . $name );
	echo '<body data-key="' . esc_attr( $me->key ) . '"><header class="bar"><a class="who" href="' . esc_url( wlrs_to( $me ) ) . '">' . esc_html( $name ) . '</a><nav>';
	foreach ( $menu as $k => $t ) {
		echo '<a href="' . esc_url( wlrs_to( $me, $k ) ) . '"' . ( $k === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $t ) . ( empty( $n[ $k ] ) ? '' : ' <b class="n">' . (int) $n[ $k ] . '</b>' ) . '</a>';
	}
	echo '</nav>' . ( $me->wp ? '' : '<form method="post" action="' . esc_url( wlrs_to( $me ) ) . '">' . wlrs_key( $me, 'signout' ) . '<button class="lnk">' . esc_html__( 'Sign out', 'resellerfront' ) . '</button></form>' ) . '</header><main class="' . ( $wide ? 'wide' : '' ) . '">'; // phpcs:ignore
	$ok = isset( $_GET['ok'] ) && is_string( $_GET['ok'] ) ? wlrs_said()[ $_GET['ok'] ] ?? '' : ''; // phpcs:ignore
	if ( ! empty( $GLOBALS['wlrs_bad'] ) ) {
		echo '<p class="note bad" role="alert"><b>' . esc_html__( 'Not saved yet.', 'resellerfront' ) . '</b> ' . esc_html( $GLOBALS['wlrs_bad'] ) . '</p>';
	} elseif ( $ok ) {
		echo '<p class="note" role="status">' . esc_html( $ok ) . '</p>';
	}
	echo wp_kses_post( apply_filters( 'wlrs_portal_top', '', $me, $tab ) );
	echo $html . '</main>'; // phpcs:ignore -- escaped where it is made.
	wlrs_print_files( 'portal', 'js' );
	echo '</body></html>';
	exit;
}
function wlrs_key( $me, $do = '' ) {
	return '<input type="hidden" name="k" value="' . esc_attr( $me->key ) . '">' . ( $do ? '<input type="hidden" name="do" value="' . esc_attr( $do ) . '">' : '' );
}
function wlrs_h1( $title, $right = '', $back = array() ) {
	return ( $back ? '<p class="back"><a href="' . esc_url( $back[0] ) . '">' . esc_html( $back[1] ) . '</a></p>' : '' ) . '<div class="h"><h1>' . esc_html( $title ) . '</h1>' . ( $right ? '<div class="acts">' . $right . '</div>' : '' ) . '</div>';
}
function wlrs_a( $url, $text, $class = 'b', $attr = '' ) {
	return '<a class="' . $class . '" href="' . esc_url( $url ) . '"' . $attr . '>' . esc_html( $text ) . '</a>';
}
function wlrs_id( $name ) {
	return 'x-' . trim( preg_replace( '/[^a-z0-9]+/i', '-', $name ), '-' );
}
/** One field with its label. Kinds: text, email, url, color, area, tick, pick (choices in $list). */
function wlrs_in( $label, $name, $value, $kind = 'text', $hint = '', $list = array(), $attr = '' ) {
	$id = wlrs_id( $name );
	$h  = $hint ? '<small id="' . $id . '-h">' . esc_html( $hint ) . '</small>' : '';
	$at = ' id="' . $id . '" name="' . esc_attr( $name ) . '"' . ( $h ? ' aria-describedby="' . $id . '-h"' : '' ) . ' ' . $attr;
	if ( 'tick' === $kind ) {
		return '<div class="f tick"><label><input type="hidden" name="' . esc_attr( $name ) . '" value=""><input type="checkbox" value="1"' . $at . checked( ! empty( $value ), true, false ) . '> ' . esc_html( $label ) . '</label>' . $h . '</div>';
	}
	$o = '<div class="f"><label for="' . $id . '">' . esc_html( $label ) . '</label>';
	if ( 'pick' === $kind ) {
		$o .= '<select' . $at . '>';
		foreach ( $list as $k => $t ) {
			$o .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $t ) . '</option>';
		}
		$o .= '</select>';
	} elseif ( 'area' === $kind ) {
		$o .= '<textarea' . ( false === strpos( $attr, 'rows=' ) ? ' rows="4"' : '' ) . $at . '>' . esc_textarea( $value ) . '</textarea>';
	} else {
		$o .= '<input type="' . $kind . '"' . $at . ' value="' . esc_attr( $value ) . '">';
		if ( $list ) {
			$o .= '<datalist id="' . $id . '-l">';
			foreach ( $list as $t ) {
				$o .= '<option value="' . esc_attr( $t ) . '">';
			}
			$o .= '</datalist>';
		}
	}
	return $o . $h . '</div>';
}
function wlrs_pic( $label, $name, $id ) {
	$u = wlrs_pic_url( $id, 'medium' );
	return '<div class="f pic" data-pic><b>' . esc_html( $label ) . '</b><input type="hidden" name="' . esc_attr( $name ) . '" value="' . (int) $id . '"><img alt=""' . ( $u ? ' src="' . esc_url( $u ) . '"' : ' hidden' ) . '><div class="acts"><label class="b">' . esc_html__( 'Choose a picture', 'resellerfront' ) . '<input type="file" accept="image/jpeg,image/png,image/webp,image/gif"></label><button type="button" class="lnk"' . ( $u ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'resellerfront' ) . '</button></div><small role="status"></small></div>';
}
function wlrs_save_btn( $text = '' ) {
	return '<button class="b main" name="do" value="save">' . esc_html( $text ? $text : __( 'Save', 'resellerfront' ) ) . '</button>';
}
function wlrs_preview_box( $pages = array() ) {
	$pick = '';
	foreach ( $pages as $k => $t ) {
		$pick .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $t ) . '</option>';
	}
	return '<div class="view"><div class="viewbar">' . ( $pick ? '<select name="show" aria-label="' . esc_attr__( 'Page in the preview', 'resellerfront' ) . '">' . $pick . '</select>' : '<b>' . esc_html__( 'Preview', 'resellerfront' ) . '</b>' ) . '<span><button type="button" class="b" data-size="1200" aria-pressed="true">' . esc_html__( 'Computer', 'resellerfront' ) . '</button><button type="button" class="b" data-size="390" aria-pressed="false">' . esc_html__( 'Phone', 'resellerfront' ) . '</button></span></div><p class="note bad" role="status" data-stuck hidden>' . esc_html__( 'The preview can\'t update. Copy what you typed, then reload this page. You may have to sign in again.', 'resellerfront' ) . '</p><div class="stage"><iframe title="' . esc_attr__( 'Preview', 'resellerfront' ) . '" sandbox="allow-same-origin"></iframe></div></div>';
}

/* ---------- Uploading a picture ---------- */

/** Answers the upload with the new picture's id. $me decides whose it is. */
function wlrs_upload( $me ) {
	$say = function ( $msg ) {
		wp_send_json( array( 'error' => $msg ), 422 );
	};
	$file = $_FILES['file'] ?? null; // phpcs:ignore -- checked below.
	if ( ! is_array( $file ) || ! is_string( $file['tmp_name'] ) || UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		$say( __( 'The picture did not arrive. It may be too large.', 'resellerfront' ) );
	}
	$size = @getimagesize( $file['tmp_name'] ); // phpcs:ignore -- also the test that it is a picture.
	$ext  = array( IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif' )[ $size[2] ?? 0 ] ?? '';
	if ( ! $ext || $file['size'] > 12 * MB_IN_BYTES || $size[0] * $size[1] > 40000000 ) {
		$say( __( 'Choose a JPG, PNG, WebP or GIF picture of up to 12 MB.', 'resellerfront' ) );
	}
	if ( $me->site && ! wlrs_limit( 'pic' . $me->site->id, 60 ) ) {
		$say( __( 'Too many pictures in the last hour. Please try again later.', 'resellerfront' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	// The picture is drawn again. That drops hidden details, such as the owner's name or a location, and anything that isn't a picture.
	$gd = function () {
		return array( 'WP_Image_Editor_GD', 'WP_Image_Editor_Imagick' );
	};
	add_filter( 'wp_image_editors', $gd );
	$dir = wp_upload_dir();
	$tmp = $file['tmp_name'] . '.' . $ext;
	copy( $file['tmp_name'], $tmp );
	$img = wp_get_image_editor( $tmp );
	if ( ! is_wp_error( $img ) ) {
		method_exists( $img, 'maybe_exif_rotate' ) && $img->maybe_exif_rotate();
		max( $size[0], $size[1] ) > 2000 && $img->resize( 2000, 2000 );
		$out = $img->save( trailingslashit( $dir['path'] ) . strtolower( wp_generate_password( 20, false ) ) . '.' . $ext );
	}
	wp_delete_file( $tmp );
	if ( is_wp_error( $img ) || is_wp_error( $out ) ) {
		$say( __( 'This picture could not be read. Try another one.', 'resellerfront' ) );
	}
	$name = wlrs_line( pathinfo( (string) $file['name'], PATHINFO_FILENAME ), 80 );
	$id   = wp_insert_attachment( wp_slash( array( 'post_title' => $name, 'post_mime_type' => $out['mime-type'], 'post_status' => 'inherit' ) ), $out['path'] );
	if ( ! $id ) {
		$say( __( 'The picture could not be saved. Please try again.', 'resellerfront' ) );
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $out['path'] ) );
	update_post_meta( $id, '_wlrs_site', $me->site ? $me->site->id : 0 );
	wp_send_json( array( 'id' => $id, 'url' => wlrs_pic_url( $id, 'medium' ) ) );
}
