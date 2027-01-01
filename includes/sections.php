<?php
/** The building blocks of a page: what can be filled in, how it is cleaned and how it looks to visitors. */
defined( 'ABSPATH' ) || exit;

/** Type => name, fields (key => label, kind, choices or hint) and whether resellers may add it. */
function wlrs_section_types() {
	$h = array( 'heading' => array( __( 'Heading', 'resellerfront' ), 'line' ) );
	$t = array( 'text' => array( __( 'Text', 'resellerfront' ), 'area' ) );
	$b = array( 'button' => array( __( 'Show the request button', 'resellerfront' ), 'tick' ) );
	static $memo;
	$memo = $memo ? $memo : apply_filters( 'wlrs_section_types', array(
		'hero'    => array( __( 'Banner', 'resellerfront' ), $h + $t + $b + array( 'pic' => array( __( 'Picture', 'resellerfront' ), 'pic' ), 'look' => array( __( 'Banner style', 'resellerfront' ), 'pick', array( '' => __( 'Same as the design', 'resellerfront' ) ) + wlrs_looks() ) ) ),
		'text'    => array( __( 'Text and picture', 'resellerfront' ), $h + array( 'body' => array( __( 'Text', 'resellerfront' ), 'long' ), 'pic' => array( __( 'Picture', 'resellerfront' ), 'pic' ), 'side' => array( __( 'Place of the picture', 'resellerfront' ), 'pick', array( 'right' => __( 'Right', 'resellerfront' ), 'left' => __( 'Left', 'resellerfront' ), 'none' => __( 'Above the text', 'resellerfront' ) ) ) ) ),
		'catalog' => array( __( 'Catalog', 'resellerfront' ), $h + $t + array( 'count' => array( __( 'How many to show', 'resellerfront' ), 'pick', array( '4' => '4', '8' => '8', '12' => '12', 'all' => __( 'All, with a search box', 'resellerfront' ) ) ), 'plain' => array( __( 'Names only, without pictures and prices', 'resellerfront' ), 'tick' ) ) ),
		'steps'   => array( __( 'Steps', 'resellerfront' ), $h + array( 'pairs' => array( __( 'Steps', 'resellerfront' ), 'pairs', __( 'Write the step on one line and the explanation below it. Leave an empty line between steps.', 'resellerfront' ) ) ) ),
		'faq'     => array( __( 'Questions and answers', 'resellerfront' ), $h + array( 'pairs' => array( __( 'Questions', 'resellerfront' ), 'pairs', __( 'Write the question on one line and the answer below it. Leave an empty line between questions.', 'resellerfront' ) ) ) ),
		'cards'   => array( __( 'Links to pages', 'resellerfront' ), $h + $t + array( 'style' => array( __( 'Show', 'resellerfront' ), 'pick', array( '' => __( 'Only the titles', 'resellerfront' ), 'full' => __( 'Pictures and first words', 'resellerfront' ), '3' => __( 'Pictures and first words, the first three', 'resellerfront' ) ) ) ) ),
		'contact' => array( __( 'Contact details', 'resellerfront' ), $h + $t ),
		'band'    => array( __( 'Call to action', 'resellerfront' ), $h + $t + $b ),
		'form'    => array( __( 'Request form', 'resellerfront' ), $h + $t ),
		'html'    => array( __( 'HTML', 'resellerfront' ), $h + array( 'html' => array( __( 'HTML', 'resellerfront' ), 'html', __( 'For the owner only. Scripts, forms and frames are removed. Use {request} as the address of the request form and {page/address} for another page template.', 'resellerfront' ) ), 'group' => array( __( 'Only for websites that offer this catalog group (optional)', 'resellerfront' ), 'line' ) ) ),
	) );
	return $memo;
}
/** Cleans one section's content. $site is 0 for the owner's templates. $had is what it held before. */
function wlrs_section_clean( $type, $in, $site, $had = array() ) {
	$out = array();
	foreach ( wlrs_section_types()[ $type ][1] as $k => $f ) {
		$v = $in[ $k ] ?? '';
		if ( 'pic' === $f[1] ) {
			$out[ $k ] = wlrs_pic_ok( is_scalar( $v ) ? $v : 0, $site, array( $had[ $k ] ?? 0 ) );
		} elseif ( 'tick' === $f[1] ) {
			$out[ $k ] = empty( $v ) ? '' : '1';
		} elseif ( 'pick' === $f[1] ) {
			$out[ $k ] = is_scalar( $v ) && isset( $f[2][ $v ] ) ? (string) $v : (string) key( $f[2] );
		} elseif ( 'html' === $f[1] ) {
			$out[ $k ] = $site ? ( $had[ $k ] ?? '' ) : trim( wlrs_kses( is_string( $v ) ? $v : '' ) );
		} elseif ( 'line' === $f[1] ) {
			$out[ $k ] = wlrs_line( $v );
		} else {
			$out[ $k ] = wlrs_lines( $v, 20000 );
		}
	}
	return $out;
}

/* ---------- What visitors see ---------- */

function wlrs_btn( $s, $class = 'btn', $args = array() ) {
	$p = wlrs_page_with( $s, 'form' );
	return $p ? '<a class="' . $class . '" href="' . esc_url( wlrs_url( $s, $p->slug, $args ) ) . '">' . esc_html( wlrs_opt( 'cta' ) ? wlrs_opt( 'cta' ) : $p->title ) . '</a>' : '';
}
function wlrs_img( $id, $size = 'large', $attr = '' ) {
	$u = wlrs_pic_url( $id, $size );
	return $u ? '<img src="' . esc_url( $u ) . '" alt="' . esc_attr( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) . '" ' . $attr . '>' : '';
}
/** All sections of a page as HTML. $ctx carries the form's typed values and errors. */
function wlrs_sections( $s, $page, $ctx = array() ) {
	$out = '';
	$n   = 0;
	wlrs_anchor( '', true );
	foreach ( $page->sections as $x ) {
		if ( ! $x['on'] || ! isset( wlrs_section_types()[ $x['type'] ] ) ) {
			continue;
		}
		$v = array_merge( array_fill_keys( array_keys( wlrs_section_types()[ $x['type'] ][1] ), '' ), $x['set'] );
		foreach ( array( 'heading', 'text' ) as $k ) {
			isset( $v[ $k ] ) && $v[ $k ] = wlrs_fill( $v[ $k ], $s );
		}
		$html = call_user_func( 'wlrs_show_' . $x['type'], $s, $v, $n ? 'h2' : 'h1', $page, $ctx );
		if ( '' === $html ) {
			continue;
		}
		$n++;
		$from = strlen( $out );
		$out .= 'hero' === $x['type'] || 'band' === $x['type'] ? $html : '<section class="part p-' . $x['type'] . '"' . wlrs_anchor( $v['heading'] ) . '><div class="w">' . $html . '</div></section>';
		if ( ! empty( $GLOBALS['wlrs_preview'] ) ) { // So that the preview can go to the section someone is editing.
			$out = substr( $out, 0, $from ) . preg_replace( '/<\w+/', '$0 data-at="' . esc_attr( $x['id'] ) . '"', substr( $out, $from ), 1 );
		}
	}
	if ( $page->tpl->article ) {
		$btn  = wlrs_btn( $s );
		$more = wlrs_show_cards( $s, array( 'heading' => __( 'More articles', 'resellerfront' ), 'text' => '', 'style' => '3' ), 'h2', $page );
		$out .= ( $btn ? '<section class="band"><div class="w"><div><h2>' . esc_html__( 'Need a hand?', 'resellerfront' ) . '</h2><p>' . esc_html__( 'Tell us what you have and what you need.', 'resellerfront' ) . '</p></div><p>' . $btn . '</p></div></section>' : '' ) . ( $more ? '<section class="part"><div class="w">' . $more . '</div></section>' : '' );
	}
	return wlrs_links( $out, $s, $page );
}
function wlrs_head( $v, $h ) {
	return ( '' !== $v['heading'] ? "<$h>" . esc_html( $v['heading'] ) . "</$h>" : '' ) . ( '' !== ( $v['text'] ?? '' ) ? '<div class="lede">' . wlrs_md( $v['text'] ) . '</div>' : '' );
}
function wlrs_show_hero( $s, $v, $h ) {
	$look = $v['look'] ? $v['look'] : $s->look;
	$pic  = wlrs_pic_url( $v['pic'] );
	$look = in_array( $look, array( 'photo', 'split' ), true ) && ! $pic ? 'color' : $look; // Nothing to show beside the text yet.
	$look = $pic && in_array( $look, array( 'color', 'light', 'panel' ), true ) ? $look . ' split' : $look;
	return '<section class="hero h-' . esc_attr( $look ) . '"><div class="fill">' . ( 'photo' === $look ? '<img class="back" src="' . esc_url( $pic ) . '" alt="">' : '' ) . '<div class="w"><div class="say">' . wlrs_head( $v, $h ) . ( $v['button'] ? '<p>' . wlrs_btn( $s ) . '</p>' : '' ) . '</div>' . ( 'photo' !== $look ? wlrs_img( $v['pic'] ) : '' ) . '</div></div></section>';
}
function wlrs_show_band( $s, $v, $h ) {
	return '<section class="band"><div class="w"><div>' . wlrs_head( $v, $h ) . '</div>' . ( $v['button'] ? '<p>' . wlrs_btn( $s ) . '</p>' : '' ) . '</div></section>';
}
function wlrs_show_text( $s, $v, $h ) {
	$pic  = wlrs_img( $v['pic'], 'large', 'loading="lazy"' );
	$body = '<div class="prose">' . wlrs_head( $v, $h ) . wlrs_md( wlrs_fill( $v['body'], $s ) ) . '</div>';
	return $pic ? '<div class="duo ' . esc_attr( $v['side'] ) . '">' . $pic . $body . '</div>' : $body;
}
function wlrs_show_html( $s, $v, $h, $page ) {
	if ( '' !== $v['group'] && ! wlrs_group_on( $s, $v['group'] ) ) {
		return '';
	}
	$x = clone $s;
	foreach ( array( 'name', 'phone', 'email', 'site', 'hours' ) as $k ) {
		$x->$k = esc_html( $x->$k );
	}
	$html = wlrs_fill( wlrs_kses( $v['html'] ), $x );
	return '<div class="prose">' . wlrs_head( $v, $h ) . $html . '</div>';
}
function wlrs_show_steps( $s, $v, $h ) {
	$li = '';
	foreach ( wlrs_pairs( wlrs_fill( $v['pairs'], $s ) ) as $p ) {
		$li .= '<li><b>' . esc_html( $p[0] ) . '</b>' . wlrs_md( $p[1] ) . '</li>';
	}
	return $li ? wlrs_head( $v, $h ) . '<ol class="steps">' . $li . '</ol>' : '';
}
function wlrs_show_faq( $s, $v, $h ) {
	$o = '';
	foreach ( wlrs_pairs( wlrs_fill( $v['pairs'], $s ) ) as $p ) {
		$o .= '<details' . wlrs_anchor( $p[0] ) . '><summary>' . esc_html( $p[0] ) . '</summary>' . wlrs_md( $p[1] ) . '</details>';
	}
	return $o ? wlrs_head( $v, $h ) . '<div class="faq">' . $o . '</div>' : '';
}
/** The first picture and the first words of a page, for a list of articles. */
function wlrs_teaser( $s, $p ) {
	$pic  = '';
	$text = '';
	foreach ( $p->sections as $x ) {
		if ( ! $x['on'] || 'cards' === $x['type'] ) {
			continue;
		}
		$v = $x['set'];
		if ( ! $pic && ! empty( $v['pic'] ) ) {
			$pic = wlrs_img( $v['pic'], 'medium_large', 'loading="lazy"' );
		} elseif ( ! $pic && 'html' === $x['type'] && preg_match( '~<img[^>]*\ssrc="([^"]+)"~i', $v['html'] ?? '', $m ) ) {
			$pic = '<img src="' . esc_url( $m[1] ) . '" alt="" loading="lazy">';
		}
		if ( '' === $text && 'html' === $x['type'] ) {
			$text = preg_match( '~<p[^>]*>(.{40,}?)</p>~s', $v['html'] ?? '', $m ) ? $m[1] : '';
		} elseif ( '' === $text ) {
			$text = wlrs_md( $v['body'] ?? ( $v['text'] ?? '' ) );
		}
	}
	$text = trim( preg_replace( '/\s+/u', ' ', wlrs_fill( html_entity_decode( wp_strip_all_tags( preg_replace( '~</(p|li|h\d)>~', ' ', $text ) ), ENT_QUOTES, 'UTF-8' ), $s ) ) );
	if ( mb_strlen( $text ) > 130 ) { // Whole words only.
		$text = preg_replace( '/[\s,.;:!?]+\S*$/u', '', mb_substr( $text, 0, 130 ) ) . '…';
	}
	return array( $pic, $text );
}
function wlrs_show_cards( $s, $v, $h, $page ) {
	$o = '';
	$n = 0;
	foreach ( wlrs_pages( $s ) as $p ) {
		if ( 'home' !== $p->place || $p->id === $page->id || $p->home || '3' === $v['style'] && $n > 2 ) {
			continue;
		}
		$n++;
		$a = '<a href="' . esc_url( wlrs_url( $s, $p->slug ) ) . '">' . esc_html( wlrs_fill( $p->title, $s ) ) . '</a>';
		if ( $v['style'] ) {
			$t = wlrs_teaser( $s, $p );
			$a = $t[0] . '<h3>' . $a . '</h3>' . ( $t[1] ? '<p>' . esc_html( $t[1] ) . '</p>' : '' );
		}
		$o .= '<li>' . $a . '</li>';
	}
	return $o ? wlrs_head( $v, $h ) . '<ul class="' . ( $v['style'] ? 'tiles go arts' : 'links' ) . '">' . $o . '</ul>' : '';
}
function wlrs_show_contact( $s, $v, $h ) {
	$o = '';
	foreach ( array( __( 'Phone', 'resellerfront' ) => $s->phone, __( 'Email', 'resellerfront' ) => $s->email, __( 'Hours', 'resellerfront' ) => $s->hours, __( 'Website', 'resellerfront' ) => $s->site ) as $k => $x ) {
		$o .= '' === $x ? '' : '<dt>' . esc_html( $k ) . '</dt><dd>' . wlrs_contact( $x ) . '</dd>';
	}
	return wlrs_head( $v, $h ) . ( $o ? '<dl class="sum">' . $o . '</dl>' : '' );
}
function wlrs_contact( $x ) {
	if ( is_email( $x ) ) {
		return '<a href="mailto:' . esc_attr( $x ) . '">' . esc_html( $x ) . '</a>';
	}
	if ( preg_match( '~^https?://~', $x ) ) {
		return '<a href="' . esc_url( $x ) . '">' . esc_html( preg_replace( '~^https?://(www\.)?|/$~', '', $x ) ) . '</a>';
	}
	return preg_match( '/^[\d\s()+.\/-]{7,}$/', $x ) ? '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $x ) ) . '">' . esc_html( $x ) . '</a>' : esc_html( $x );
}
function wlrs_show_catalog( $s, $v, $h, $page ) {
	$items = wlrs_items( $s );
	if ( ! $items ) {
		return '';
	}
	$all  = 'all' === $v['count'];
	$more = null;
	if ( ! $all && count( $items ) > (int) $v['count'] ) {
		$items = array_slice( $items, 0, (int) $v['count'], true );
		foreach ( wlrs_pages( $s ) as $p ) {
			foreach ( $p->sections as $x ) {
				if ( ! $more && $x['on'] && 'catalog' === $x['type'] && 'all' === ( $x['set']['count'] ?? '' ) ) {
					$more = $p;
				}
			}
		}
	}
	$o = wlrs_head( $v, $h );
	if ( $all && count( $items ) > 8 ) {
		$o .= '<p class="find" hidden><label for="find">' . esc_html__( 'Search', 'resellerfront' ) . '</label><input id="find" type="search" autocomplete="off"><span role="status"></span></p>';
	}
	$groups = $all || $v['plain'] ? wlrs_grouped( $items ) : array( '' => $items );
	$o     .= $v['plain'] ? '<div class="plain">' : '';
	foreach ( $groups as $g => $list ) {
		$o .= '<div class="grp">' . ( '' !== (string) $g || count( $groups ) > 1 ? '<h3>' . esc_html( '' !== (string) $g ? $g : __( 'More', 'resellerfront' ) ) . '</h3>' : '' ) . '<ul class="' . ( $v['plain'] ? 'names' : 'items' ) . '">';
		foreach ( $list as $i ) {
			$o .= '<li>' . ( $v['plain'] ? '' : ( $i->pic ? wlrs_img( $i->pic, 'medium_large', 'loading="lazy"' ) : '<span class="nopic" aria-hidden="true">' . esc_html( mb_substr( $i->name, 0, 1 ) ) . '</span>' ) )
				. '<a href="' . esc_url( wlrs_url( $s, 'item/' . $i->slug ) ) . '">' . esc_html( $i->name ) . '</a>' . ( ! $v['plain'] && '' !== $i->price ? '<span class="price">' . esc_html( wlrs_price_shown( $i->price, $s ) ) . '</span>' : '' ) . '</li>';
		}
		$o .= '</ul></div>';
	}
	return $o . ( $v['plain'] ? '</div>' : '' ) . ( $more ? '<p><a class="btn plain" href="' . esc_url( wlrs_url( $s, $more->slug ) ) . '">' . esc_html__( 'See everything', 'resellerfront' ) . '</a></p>' : '' );
}
function wlrs_show_form( $s, $v, $h, $page, $ctx ) {
	return wlrs_head( $v, $h ) . wlrs_form( $s, $page, $ctx['f'] ?? wlrs_form_clean( $ctx['get'] ?? array(), $s ), $ctx['e'] ?? array() );
}
