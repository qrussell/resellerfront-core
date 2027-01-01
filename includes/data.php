<?php
/** Settings, websites, page templates and the catalog. */
defined( 'ABSPATH' ) || exit;

function wlrs_opt( $k ) {
	static $blank = null;
	$all = $blank ?? array(
		'setup' => '', 'cta' => '', 'catalog' => '', 'prefix' => 'R-', 'max' => 1, 'item' => '', 'statuses' => '', 'fields' => array(),
		'name' => '', 'blog' => '', 'blog_new' => 'all', 'managers' => array(), 'email' => '', 'from' => '', 'ship' => '', 'domain' => '', 'sites' => '', 'ip' => '', 'addr' => '', 'words' => null, 'may' => array( 'design', 'pages', 'catalog', 'details' ), 'wipe' => '',
		'money' => '$',
	);
	if ( null === $blank ) {
		$all   = (array) apply_filters( 'wlrs_setting_defaults', $all );
		$blank = did_action( 'wlrs_loaded' ) ? $all : null; // Add-ons may still come.
	}
	$o = (array) get_option( 'wlrs', array() );
	if ( 'email' === $k && empty( $o['email'] ) ) {
		return (string) get_option( 'admin_email' );
	}
	return $o[ $k ] ?? $all[ $k ] ?? '';
}
function wlrs_opt_set( $set ) {
	update_option( 'wlrs', array_merge( (array) get_option( 'wlrs', array() ), $set ) );
}
/** Typed values, tidied. */
function wlrs_line( $v, $max = 200 ) {
	return is_scalar( $v ) ? trim( mb_substr( sanitize_text_field( (string) $v ), 0, $max ) ) : '';
}
function wlrs_lines( $v, $max = 5000 ) {
	return is_scalar( $v ) ? trim( mb_substr( sanitize_textarea_field( str_replace( "\r", '', (string) $v ) ), 0, $max ) ) : '';
}
function wlrs_link( $v ) { // {number} has to survive esc_url_raw.
	return str_replace( 'WLRSNUMBER', '{number}', esc_url_raw( str_replace( '{number}', 'WLRSNUMBER', trim( is_scalar( $v ) ? (string) $v : '' ) ), array( 'http', 'https' ) ) );
}
function wlrs_emails( $v ) {
	return array_values( array_unique( array_filter( array_map( function ( $e ) {
		return strtolower( sanitize_email( $e ) );
	}, preg_split( '/[\s,;]+/', is_scalar( $v ) ? (string) $v : '' ) ) ) ) );
}
function wlrs_hex( $v, $else ) {
	$c = is_string( $v ) ? sanitize_hex_color( $v ) : '';
	return $c && 7 === strlen( $c ) ? strtolower( $c ) : $else;
}
/** For comparing names: "Acme TC-52" and "acme tc52" are the same thing. */
function wlrs_same( $v ) {
	return mb_strtolower( preg_replace( '/[^\p{L}\p{N}]+/u', '', (string) $v ) );
}
/** Saves one of our posts. Returns its id, or 0. */
function wlrs_put( $type, $id, $title, $meta, $more = array() ) {
	$id = wp_insert_post( wp_slash( $more + array( 'ID' => (int) $id, 'post_type' => $type, 'post_title' => $title, 'post_status' => 'publish' ) ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wlrs', wp_slash( $meta ) );
		return (int) $id;
	}
	return 0;
}
/** One of our posts, or null. */
function wlrs_get( $type, $id, $status = array( 'publish' ) ) {
	$p = (int) $id > 0 ? get_post( (int) $id ) : null;
	return $p && $type === $p->post_type && in_array( $p->post_status, $status, true ) ? $p : null;
}

/* ---------- Websites ---------- */

function wlrs_site_defaults() {
	return (array) apply_filters( 'wlrs_site_defaults', array(
		'look' => 'color', 'font' => 'modern', 'color' => '#1f5f5b', 'color2' => '#17211f', 'tone' => 'white', 'head' => 'simple', 'deco' => 'none', 'round' => 'soft', 'btns' => 'solid', 'boxes' => 'lines', 'rows' => 'line', 'air' => 'normal', 'logo' => 0, 'pages' => array(), 'blog' => '', 'blogs' => array(), 'hide' => array(), 'prices' => array(),
		'phone' => '', 'email' => '', 'hours' => '', 'site' => '', 'pay' => '', 'price' => '', 'login' => array(), 'approve' => '', 'need' => array(), 'ship' => '', 'index' => '', 'host' => '', 'olds' => array(), 'want' => array(),
	) );
}
function wlrs_site( $id ) {
	$p = wlrs_get( 'wlrs_site', $id, array( 'publish', 'draft' ) );
	if ( ! $p ) {
		return null;
	}
	$m = get_post_meta( $p->ID, '_wlrs', true );
	return (object) array_merge( wlrs_site_defaults(), is_array( $m ) ? $m : array(), array( 'id' => $p->ID, 'name' => $p->post_title, 'slug' => $p->post_name, 'live' => 'publish' === $p->post_status ) );
}
function wlrs_site_by_slug( $slug ) {
	$p = '' === (string) $slug ? array() : get_posts( array( 'post_type' => 'wlrs_site', 'name' => $slug, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 1 ) );
	return $p && $p[0]->post_name === $slug ? wlrs_site( $p[0]->ID ) : null;
}
function wlrs_sites() {
	return array_values( array_filter( array_map( 'wlrs_site', get_posts( array( 'post_type' => 'wlrs_site', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) ) ) ) );
}
/** Saves a website object. What an add-on that is off now has stored on the website stays as it is. */
function wlrs_site_save( $s ) {
	$had = $s->id ? get_post_meta( $s->id, '_wlrs', true ) : array();
	$id  = wlrs_put( 'wlrs_site', $s->id, $s->name, array_intersect_key( (array) $s, wlrs_site_defaults() ) + array_diff_key( is_array( $had ) ? $had : array(), wlrs_site_defaults() ), array( 'post_name' => $s->slug, 'post_status' => $s->live ? 'publish' : 'draft' ) );
	wlrs_hosts_build();
	return $id;
}
/** Every new website is made here. $tpls: ids of page templates, or null for the usual ones. */
function wlrs_site_make( $name, $slug, $login, $tpls = null, $preset = '', $set = array() ) {
	$s = (object) ( $set + array( 'id' => 0, 'name' => $name, 'slug' => $slug, 'live' => false, 'login' => $login ) + wlrs_site_defaults() );
	wlrs_design_set( $s, ( wlrs_presets()[ $preset ] ?? wlrs_presets()['clear'] )['set'] );
	foreach ( wlrs_tpls() as $t ) {
		if ( $t->home || ( null === $tpls ? $t->auto : in_array( (string) $t->id, $tpls, true ) ) ) {
			$s->pages[] = wlrs_page_new( $t, wlrs_page_slug( $t->slug, $s->pages ) );
		}
	}
	return wlrs_site_save( $s );
}
/**
 * Is an add-on still preparing this website, for example an application that isn't approved yet? Then this is the state it is in, otherwise an empty string.
 * Such a website isn't in the list with the others, and its reseller doesn't see requests yet.
 */
function wlrs_pending( $s ) {
	return $s->live ? '' : (string) apply_filters( 'wlrs_pending', '', $s );
}
/** Puts the reseller's own details into shared text. */
function wlrs_fill( $text, $s ) {
	return strtr( (string) $text, array( '{reseller}' => $s->name, '{phone}' => $s->phone, '{email}' => $s->email, '{website}' => $s->site, '{hours}' => $s->hours ) );
}
/** "Heading, then the text on the next lines, then an empty line" => pairs. */
function wlrs_pairs( $text ) {
	$out = array();
	foreach ( preg_split( '/\R[ \t]*\R\s*/', trim( (string) $text ) ) as $b ) {
		$x = preg_split( '/\R/', trim( $b ), 2 );
		if ( '' !== $x[0] ) {
			$out[] = array( trim( $x[0] ), trim( $x[1] ?? '' ) );
		}
	}
	return $out;
}
/** Plain text with a few marks (## heading, - list, **bold**, [words](address)) as safe HTML. */
function wlrs_md( $text ) {
	$in = function ( $t ) {
		$t = esc_html( $t );
		$t = preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t );
		$t = preg_replace_callback( '/\[([^\]\n]+)\]\(([^)\s]+)\)/', function ( $m ) {
			$u = preg_match( '~^\{(request|page/[a-z0-9-]+)\}(#[\w-]+)?$~', $m[2] ) ? $m[2] : esc_url( html_entity_decode( $m[2], ENT_QUOTES ), array( 'http', 'https', 'mailto', 'tel' ) ); // The first kind gets its address from wlrs_links().
			return $u ? '<a href="' . $u . '">' . $m[1] . '</a>' : $m[1];
		}, $t );
		return nl2br( $t );
	};
	$out = '';
	foreach ( preg_split( '/\n[ \t]*\n\s*/', trim( str_replace( "\r", '', (string) $text ) ) ) as $b ) {
		if ( preg_match( '/^(#{2,3}) (.+?)(?:\n(.*))?$/s', $b, $m ) ) {
			$h    = 2 === strlen( $m[1] ) ? 'h3' : 'h4';
			$out .= "<$h>" . $in( $m[2] ) . "</$h>";
			$b    = trim( $m[3] ?? '' );
		}
		if ( '' === $b ) {
			continue;
		}
		$l = explode( "\n", $b );
		foreach ( array( 'ul' => '/^[-*] /', 'ol' => '/^\d+[.)] /' ) as $tag => $re ) {
			if ( count( preg_grep( $re, $l ) ) === count( $l ) ) {
				$out .= "<$tag><li>" . implode( '</li><li>', array_map( function ( $x ) use ( $re, $in ) {
					return $in( preg_replace( $re, '', $x ) );
				}, $l ) ) . "</li></$tag>";
				continue 2;
			}
		}
		$out .= '<p>' . $in( $b ) . '</p>';
	}
	return $out;
}
/** HTML that the owner pasted: no scripts, forms or frames. Simple drawings, such as barcodes, may stay. */
function wlrs_kses( $html ) {
	$ok         = wp_kses_allowed_html( 'post' );
	$ok['svg']  = array_fill_keys( array( 'class', 'viewbox', 'preserveaspectratio', 'role', 'aria-label', 'shape-rendering' ), true );
	$ok['path'] = array( 'd' => true );
	return wp_kses( (string) $html, $ok );
}

/* ---------- Pictures ---------- */

function wlrs_pic_url( $id, $size = 'large' ) {
	return $id ? (string) wp_get_attachment_image_url( (int) $id, $size ) : '';
}
/** May this website (0 for the owner) use this picture? Their own uploads and what they were given already. */
function wlrs_pic_ok( $id, $site, $had = array() ) {
	$id = (int) $id;
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return 0;
	}
	return ! $site || in_array( $id, array_map( 'intval', $had ), true ) || (int) get_post_meta( $id, '_wlrs_site', true ) === (int) $site ? $id : 0;
}

/* ---------- Page templates ---------- */

function wlrs_tpl( $id ) {
	$p = wlrs_get( 'wlrs_tpl', $id );
	if ( ! $p ) {
		return null;
	}
	$m = get_post_meta( $p->ID, '_wlrs', true );
	return (object) array_merge( array( 'slug' => 'page', 'place' => 'menu', 'auto' => '', 'about' => '', 'home' => '', 'article' => '', 'from' => 0, 'ver' => '', 'held' => '', 'sections' => array() ), is_array( $m ) ? $m : array(), array( 'id' => $p->ID, 'title' => $p->post_title, 'rank' => $p->menu_order ) );
}
/** The page templates. Articles are kept apart: see wlrs_articles(). */
function wlrs_tpls() {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'wlrs_tpl', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ) as $p ) {
		$t = wlrs_tpl( $p->ID );
		if ( ! $t->article ) {
			$out[ $p->ID ] = $t;
		}
	}
	return $out;
}
function wlrs_tpl_save( $id, $title, $meta, $rank = 99 ) {
	return wlrs_put( 'wlrs_tpl', $id, $title, $meta, array( 'menu_order' => $rank ) );
}

function wlrs_tpl_meta( $t ) {
	return array_intersect_key( (array) $t, array_flip( array( 'slug', 'place', 'auto', 'about', 'home', 'article', 'from', 'ver', 'held', 'sections' ) ) );
}
/** The template behind a page. A page that a reseller wrote has an empty one. */
function wlrs_tpl_of( $pg ) {
	return empty( $pg['own'] ) ? wlrs_tpl( $pg['tpl'] ) : (object) array( 'id' => 0, 'title' => '', 'slug' => '', 'place' => 'menu', 'auto' => '', 'about' => '', 'home' => '', 'article' => '', 'from' => 0, 'ver' => '', 'held' => '', 'sections' => array(), 'rank' => 0 );
}
/** A website's page made from a template: it stores only what was changed, so later changes to the template still arrive. */
function wlrs_page_new( $t, $slug = '' ) {
	return array( 'id' => 'p' . strtolower( wp_generate_password( 8, false ) ), 'tpl' => $t->id, 'title' => '', 'slug' => $t->home ? '' : ( $slug ? $slug : $t->slug ), 'place' => $t->place, 'order' => array(), 'hide' => array(), 'set' => array(), 'add' => array() );
}
const WLRS_KEPT = array( 'portal', 'peek', 'track', 'approve', 'files', 'item', 'embed', 'request-sent', 'search', 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'index-php', 'robots-txt' );
function wlrs_page_slug( $want, $pages, $not = '' ) {
	$base = substr( sanitize_title( $want ), 0, 60 );
	$base = '' === $base ? 'page' : $base;
	$used = WLRS_KEPT;
	foreach ( $pages as $p ) {
		$not === $p['id'] || $used[] = $p['slug'];
	}
	for ( $n = 1, $slug = $base; in_array( $slug, $used, true ); ) {
		$slug = $base . '-' . ( ++$n );
	}
	return $slug;
}
/** Adds a page template to every website that doesn't have it yet. Returns how many got it. */
function wlrs_tpl_to_all( $t ) {
	$n = 0;
	foreach ( $t->home ? array() : wlrs_sites() as $s ) {
		if ( ! in_array( $t->id, array_map( 'intval', array_column( $s->pages, 'tpl' ) ), true ) && count( $s->pages ) < 80 ) {
			$s->pages[] = wlrs_page_new( $t, wlrs_page_slug( $t->slug, $s->pages ) );
			wlrs_site_save( $s );
			$n++;
		}
	}
	return $n;
}
/** The page as visitors get it: the template with this website's changes on top. */
function wlrs_page( $s, $pg ) {
	$t = wlrs_tpl_of( $pg );
	if ( ! $t ) {
		return null;
	}
	$all = array();
	foreach ( $t->sections as $x ) {
		$lock = ! empty( $x['lock'] ) || 'html' === $x['type'];
		$all[ $x['id'] ] = array( 'id' => $x['id'], 'type' => $x['type'], 'set' => $lock ? $x['set'] : array_merge( $x['set'], (array) ( $pg['set'][ $x['id'] ] ?? array() ) ), 'on' => ! in_array( $x['id'], $pg['hide'], true ) && ( ! isset( $x['on'] ) || $x['on'] ), 'lock' => $lock, 'own' => false );
	}
	foreach ( $pg['add'] as $x ) {
		$all[ $x['id'] ] = array( 'id' => $x['id'], 'type' => $x['type'], 'set' => $x['set'], 'on' => ! in_array( $x['id'], $pg['hide'], true ), 'lock' => false, 'own' => true );
	}
	$out  = array();
	$ids  = array_values( array_intersect( $pg['order'], array_keys( $all ) ) );
	$last = null;
	foreach ( array_keys( $all ) as $id ) { // A section the template got later goes behind the one it follows there.
		if ( ! in_array( $id, $ids, true ) ) {
			array_splice( $ids, null === $last ? 0 : array_search( $last, $ids, true ) + 1, 0, array( $id ) );
		}
		$last = $id;
	}
	foreach ( $ids as $id ) {
		$out[] = $all[ $id ];
	}
	return (object) array( 'id' => $pg['id'], 'tpl' => $t, 'home' => (bool) $t->home, 'title' => '' !== $pg['title'] ? $pg['title'] : $t->title, 'slug' => $pg['slug'], 'place' => $pg['place'], 'sections' => $out, 'own' => ! empty( $pg['own'] ), 'block' => ! empty( $pg['block'] ) );
}
/** All pages of a website, the home page first and the articles it shows last. $all adds pages that the owner unpublished. */
function wlrs_pages( $s, $all = false ) {
	static $memo = array();
	$key = md5( wp_json_encode( array( $s->id, $s->pages, $s->blog, $s->blogs, $all ) ) . wp_cache_get_last_changed( 'posts' ) );
	if ( ! isset( $memo[ $key ] ) ) {
		$l = array_filter( array_map( function ( $pg ) use ( $s ) {
			return wlrs_page( $s, $pg );
		}, $s->pages ), function ( $p ) use ( $all ) {
			return $p && ! $p->tpl->article && ( $all || ! $p->block );
		} );
		$used = $s->pages;
		foreach ( wlrs_site_articles( $s ) as $t ) {
			if ( $t->on ) {
				$pg     = array( 'id' => 'b' . $t->id, 'slug' => wlrs_page_slug( $t->slug, $used ), 'place' => 'home' ) + wlrs_page_new( $t );
				$used[] = $pg;
				$l[]    = wlrs_page( $s, $pg );
			}
		}
		usort( $l, function ( $a, $b ) {
			return (int) $b->home - (int) $a->home; // Stable since PHP 8, and there is one home page, so only its place can change.
		} );
		$memo[ $key ] = $l;
	}
	return $memo[ $key ];
}
/** The first page with a section of this kind switched on, or null. */
function wlrs_page_with( $s, $type ) {
	foreach ( wlrs_pages( $s ) as $p ) {
		foreach ( $p->sections as $x ) {
			if ( $x['on'] && $x['type'] === $type ) {
				return $p;
			}
		}
	}
	return null;
}

/* ---------- Catalog ---------- */

function wlrs_item( $id ) {
	$p = wlrs_get( 'wlrs_item', $id );
	if ( ! $p ) {
		return null;
	}
	$m = get_post_meta( $p->ID, '_wlrs', true );
	$m = array_merge( array( 'brand' => '', 'price' => '', 'code' => '', 'links' => '', 'pic' => 0, 'all' => '1', 'for' => array() ), is_array( $m ) ? $m : array() );
	$g = get_the_terms( $p->ID, 'wlrs_group' );
	return (object) ( $m + array( 'id' => $p->ID, 'model' => $p->post_title, 'name' => trim( $m['brand'] . ' ' . $p->post_title ), 'slug' => $p->post_name, 'text' => $p->post_content, 'rank' => $p->menu_order, 'group' => $g && ! is_wp_error( $g ) ? html_entity_decode( $g[0]->name, ENT_QUOTES, 'UTF-8' ) : '' ) );
}
/** Everything in the catalog, or what one website shows, with that reseller's own prices. */
function wlrs_items( $s = null ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'wlrs_item', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ) as $p ) {
		$i = wlrs_item( $p->ID );
		if ( $s && ( ! wlrs_item_for( $i, $s->id ) || in_array( $i->id, array_map( 'intval', $s->hide ), true ) ) ) {
			continue;
		}
		if ( $s && isset( $s->prices[ $i->id ] ) ) {
			$i->price = $s->prices[ $i->id ];
		} elseif ( $s && '' !== $s->price ) {
			$i->price = $s->price;
		}
		$out[ $i->id ] = $s ? apply_filters( 'wlrs_offered_item', $i, $s ) : $i;
	}
	uasort( $out, function ( $a, $b ) {
		return $a->rank <=> $b->rank ?: strnatcasecmp( $a->name, $b->name );
	} );
	return $out;
}
/** Is this item offered to this reseller at all? */
function wlrs_item_for( $i, $site ) {
	return $i->all || in_array( (int) $site, array_map( 'intval', $i->for ), true );
}
function wlrs_grouped( $items ) {
	$out = array();
	foreach ( $items as $i ) {
		$out[ $i->group ][] = $i;
	}
	if ( isset( $out[''] ) ) { // Items without a group come last.
		$x = $out[''];
		unset( $out[''] );
		$out[''] = $x;
	}
	return $out;
}
function wlrs_groups() {
	$t = get_terms( array( 'taxonomy' => 'wlrs_group', 'hide_empty' => false, 'fields' => 'names' ) );
	return is_wp_error( $t ) ? array() : array_map( function ( $n ) {
		return html_entity_decode( $n, ENT_QUOTES, 'UTF-8' );
	}, $t );
}
/** An item with the same brand and name, or null. */
function wlrs_item_find( $name, $not = 0 ) {
	foreach ( wlrs_items() as $i ) {
		if ( $i->id !== (int) $not && wlrs_same( $i->name ) === wlrs_same( $name ) ) {
			return $i;
		}
	}
	return null;
}
function wlrs_item_save( $id, $in ) {
	$had   = $id ? (array) wlrs_item( $id ) : array();
	$v     = array_merge( array( 'brand' => '', 'price' => '', 'code' => '', 'links' => '', 'pic' => 0, 'all' => '1', 'for' => array(), 'text' => '', 'rank' => 0, 'group' => '' ), $had, $in );
	$brand = wlrs_line( $v['brand'], 80 );
	foreach ( '' === $brand ? array() : wlrs_items() as $i ) { // A known brand keeps its usual spelling.
		if ( wlrs_same( $i->brand ) === wlrs_same( $brand ) && $i->id !== (int) $id ) {
			$brand = $i->brand;
			break;
		}
	}
	$name = wlrs_line( $in['name'] ?? ( $had['model'] ?? '' ), 150 );
	if ( '' !== $brand && 0 === stripos( $name, $brand . ' ' ) ) {
		$name = trim( substr( $name, strlen( $brand ) ) );
	}
	$for = array_values( array_unique( array_filter( array_map( 'intval', (array) $v['for'] ) ) ) );
	$new = wlrs_put( 'wlrs_item', $id, $name, array( 'brand' => $brand, 'price' => wlrs_line( $v['price'], 60 ), 'code' => wlrs_line( $v['code'], 80 ), 'links' => wlrs_lines( $v['links'], 3000 ), 'pic' => (int) $v['pic'], 'all' => $v['all'] ? '1' : '', 'for' => $for ), array( 'post_content' => wlrs_lines( $v['text'], 20000 ), 'menu_order' => (int) $v['rank'] ) + ( $had ? array( 'post_name' => $had['slug'] ) : array() ) ); // Its address stays when the name changes.
	if ( $new ) {
		$group = wlrs_line( $v['group'], 80 );
		wp_set_object_terms( $new, '' === $group ? array() : array( $group ), 'wlrs_group' );
	}
	return $new;
}

/* ---------- Prices ---------- */

/** Reads a plain amount such as 85, $85.50 or 1,250.00. Null for anything else, such as "From $12". */
function wlrs_cents( $v ) {
	$v = is_scalar( $v ) ? trim( str_replace( array( (string) wlrs_opt( 'money' ), '$', '€', '£', ' ', "\xc2\xa0" ), '', (string) $v ) ) : '';
	if ( ! preg_match( '/^(\d{1,3}(?:[.,]\d{3})+|\d{1,8})(?:[.,](\d{1,2}))?$/', $v, $m ) ) {
		return null;
	}
	return min( 100 * (int) preg_replace( '/\D/', '', $m[1] ) + (int) str_pad( $m[2] ?? '', 2, '0' ), 9999999999 );
}
/** A typed price. A bare number gets the currency sign; words stay as they are. */
function wlrs_price_text( $v ) {
	$v = wlrs_line( $v, 60 );
	return preg_match( '/^\d[\d.,]*$/', $v ) && null !== wlrs_cents( $v ) ? wlrs_opt( 'money' ) . $v : $v;
}
/** A catalog price as visitors see it. */
function wlrs_price_shown( $text, $s ) {
	return (string) apply_filters( 'wlrs_price_shown', $text, $s );
}
/** {number} and {amount} have to survive the cleaning. */
function wlrs_pay_url( $v ) {
	return str_replace( 'WLRSAMOUNT', '{amount}', wlrs_link( str_replace( '{amount}', 'WLRSAMOUNT', is_scalar( $v ) ? (string) $v : '' ) ) );
}
/** The one way of paying that ResellerFront itself knows: a link to the reseller's own payment page. Reads it into $s. Returns what is wrong, or an empty string. */
function wlrs_pay_in_post( $s, $in ) {
	$bad = '';
	if ( isset( $in['pay'] ) ) {
		$s->pay = wlrs_pay_url( $in['pay'] );
		$bad    = '' !== trim( wlrs_line( $in['pay'] ) ) && '' === $s->pay ? __( 'Write the payment page as a full address, like https://example.com/pay.', 'resellerfront' ) : '';
	}
	return (string) apply_filters( 'wlrs_pay_save', $bad, $s, $in );
}
/** The field for it. An add-on can add its own, or return an empty string where the reseller doesn't take payments. */
function wlrs_pay_fields( $s, $in = array() ) {
	return (string) apply_filters( 'wlrs_pay_fields', wlrs_in( __( 'Page where customers pay you by card', 'resellerfront' ), 'pay', isset( $in['pay'] ) && is_string( $in['pay'] ) ? $in['pay'] : $s->pay, 'text', __( 'For example a payment link from your bank, PayPal, Square or Stripe. Write {number} in the address to pass on the request number.', 'resellerfront' ), array(), 'placeholder="https://"' ), $s, $in );
}

/* ---------- Progress steps and form fields ---------- */

/** Status name => what the customer reads. The first is where a request starts and the last is the end. */
function wlrs_statuses() {
	$out = array();
	foreach ( preg_split( '/\R/', (string) wlrs_opt( 'statuses' ) ) as $l ) {
		$x = array_map( 'trim', explode( '|', $l, 2 ) );
		if ( '' !== $x[0] ) {
			$out[ $x[0] ] = $x[1] ?? '';
		}
	}
	return $out ? $out : array( __( 'New', 'resellerfront' ) => '', __( 'Done', 'resellerfront' ) => '' );
}
const WLRS_CANCELLED = 'cancelled'; // Always there, next to the owner's own steps.
function wlrs_status_name( $s ) {
	return WLRS_CANCELLED === $s ? __( 'Cancelled', 'resellerfront' ) : $s;
}
function wlrs_ended() {
	$k = array_map( 'strval', array_keys( wlrs_statuses() ) );
	return array( WLRS_CANCELLED, end( $k ) );
}
function wlrs_field_types() {
	return array( 'text' => __( 'Short text', 'resellerfront' ), 'area' => __( 'Long text', 'resellerfront' ), 'item' => __( 'Choice from the catalog', 'resellerfront' ), 'select' => __( 'Dropdown', 'resellerfront' ), 'radio' => __( 'One choice', 'resellerfront' ), 'checks' => __( 'Several choices', 'resellerfront' ), 'number' => __( 'Number', 'resellerfront' ), 'date' => __( 'Date', 'resellerfront' ), 'tel' => __( 'Phone', 'resellerfront' ), 'address' => __( 'Address', 'resellerfront' ) );
}
function wlrs_fields_clean( $list ) {
	$out  = array();
	$seen = array();
	foreach ( array_slice( is_array( $list ) ? $list : array(), 0, 60 ) as $f ) {
		$label = is_array( $f ) ? wlrs_line( $f['label'] ?? '' ) : '';
		if ( '' === $label ) {
			continue;
		}
		$id = is_string( $f['id'] ?? '' ) && preg_match( '/^f[a-z0-9]{3,12}$/', $f['id'] ?? '' ) && ! isset( $seen[ $f['id'] ] ) ? $f['id'] : 'f' . strtolower( wp_generate_password( 8, false ) );
		$seen[ $id ] = 1;
		$type = is_string( $f['type'] ?? '' ) && isset( wlrs_field_types()[ $f['type'] ?? '' ] ) ? $f['type'] : 'text';
		$opts = is_array( $f['options'] ?? '' ) ? $f['options'] : preg_split( '/\R/', is_string( $f['options'] ?? '' ) ? $f['options'] ?? '' : '' );
		$opts = array_values( array_unique( array_filter( array_map( 'wlrs_line', $opts ), 'strlen' ) ) );
		if ( in_array( $type, array( 'select', 'radio', 'checks' ), true ) && ! $opts ) {
			$type = 'text'; // Nothing to choose from.
		}
		$out[] = array( 'id' => $id, 'label' => $label, 'type' => $type, 'per' => 'once' === ( $f['per'] ?? '' ) ? 'once' : 'item', 'req' => empty( $f['req'] ) ? '' : '1', 'hint' => wlrs_line( $f['hint'] ?? '' ), 'options' => $opts );
	}
	return $out;
}
/** Form fields of one part, with what this website also requires. */
function wlrs_fields( $per, $s = null ) {
	$out = array();
	foreach ( (array) wlrs_opt( 'fields' ) as $f ) {
		if ( $f['per'] === $per ) {
			$f['req'] = $f['req'] || $s && in_array( $f['id'], $s->need, true ) ? '1' : '';
			$out[]    = $f;
		}
	}
	return $out;
}
