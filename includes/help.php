<?php
/** Sections that help customers by themselves: search, problems and fixes, checklists, manuals, cards and short texts. */
defined( 'ABSPATH' ) || exit;

add_filter( 'wlrs_section_types', function ( $t ) {
	$h = array( 'heading' => array( __( 'Heading', 'resellerfront' ), 'line' ) );
	$x = array( 'text' => array( __( 'Text', 'resellerfront' ), 'area' ) );
	return $t + array(
		'search' => array( __( 'Search box', 'resellerfront' ), $h + $x + array( 'hint' => array( __( 'Example in the box', 'resellerfront' ), 'line' ) ) ),
		'ways'   => array( __( 'Cards with links', 'resellerfront' ), $h + $x + array( 'pairs' => array( __( 'Cards', 'resellerfront' ), 'pairs', __( 'Write the title, then | and the address, and the text below it. Leave an empty line between cards. An address is {request}, {page/troubleshoot} or https://. A card for a page this website doesn\'t have stays away.', 'resellerfront' ) ) ) ),
		'blocks' => array( __( 'Short texts side by side', 'resellerfront' ), $h + $x + array( 'pairs' => array( __( 'Texts', 'resellerfront' ), 'pairs', __( 'Write a title on one line and the text below it. Start lines with - or 1. for a list. Leave an empty line between texts.', 'resellerfront' ) ) ) ),
		'fixes'  => array( __( 'Problems and fixes', 'resellerfront' ), $h + $x + array( 'pairs' => array( __( 'Problems', 'resellerfront' ), 'pairs', __( 'Write the problem, then | and its group, then | and extra words to search for. Put the steps below it as 1. 2. 3. Start a line with > to say when to ask for help. Leave an empty line between problems.', 'resellerfront' ) ) ) ),
		'checks' => array( __( 'Checklist to print', 'resellerfront' ), $h + $x + array( 'pairs' => array( __( 'Checklist', 'resellerfront' ), 'pairs', __( 'Start a group with # and its name. Below it, write how often on one line, with | and a source if there is one, and each task on its own line starting with -. Leave an empty line between parts.', 'resellerfront' ) ) ) ),
		'models' => array( __( 'Manuals and downloads', 'resellerfront' ), $h + $x ),
	);
} );

/** An id for a heading, so that links and the search can lead to it. An empty string when the page has it already. */
function wlrs_anchor( $text, $start = false ) {
	static $used = array();
	if ( $start ) {
		$used = array_fill_keys( array( 'main', 'menu', 'print', 'find', 'errors', 'req', 'rows', 'add' ), 1 );
		return '';
	}
	$id = substr( sanitize_title( $text ), 0, 60 );
	if ( '' === $id || isset( $used[ $id ] ) ) {
		return '';
	}
	$used[ $id ] = 1;
	return ' id="' . esc_attr( $id ) . '"';
}
/**
 * Puts real addresses where a text says {request} or {page/care}#part. Those lead to this website's copy of a page template.
 * A link to a page this website doesn't have keeps only its words.
 */
function wlrs_links( $html, $s, $page = null ) {
	return preg_replace_callback( '~<a ([^>]*)href="(?:https?://)?(?:\{|%7B)(request|page/[a-z0-9-]+)(?:\}|%7D)(#[\w-]+)?"([^>]*)>(.*?)</a>~s', function ( $m ) use ( $s, $page ) {
		$to = null;
		if ( 'request' === $m[2] ) {
			$to = wlrs_page_with( $s, 'form' );
		} else {
			foreach ( wlrs_pages( $s ) as $p ) {
				$to = $to ? $to : ( 'page/' . ( $p->own ? $p->slug : $p->tpl->slug ) === $m[2] ? $p : null );
			}
		}
		$at = $m[3] ?? '';
		return $to ? '<a ' . $m[1] . 'href="' . esc_url( ( $page && $to->id === $page->id && $at ? '' : wlrs_url( $s, $to->slug ) ) . $at ) . '"' . $m[4] . '>' . $m[5] . '</a>' : $m[5];
	}, $html );
}
/** Does this website have the page behind {page/...} or {request}? */
function wlrs_leads( $s, $to ) {
	return false !== strpos( wlrs_links( '<a href="' . $to . '">x</a>', $s ), '<a' );
}
/** A group that is also a catalog group shows only when this website offers something from it. */
function wlrs_group_on( $s, $group ) {
	static $memo = array();
	$key = $s->id . md5( wp_json_encode( $s->hide ) ) . wp_cache_get_last_changed( 'posts' );
	if ( ! isset( $memo[ $key ] ) ) {
		$memo[ $key ] = array_diff( wlrs_groups(), wp_list_pluck( wlrs_items( $s ), 'group' ) );
	}
	return ! in_array( $group, $memo[ $key ], true );
}
/** The problems in a section, as objects. */
function wlrs_fixes( $s, $text ) {
	$out = array();
	foreach ( wlrs_pairs( wlrs_fill( $text, $s ) ) as $p ) {
		$x = array_map( 'trim', explode( '|', $p[0] ) ) + array( '', '', '' );
		if ( wlrs_group_on( $s, $x[1] ) ) {
			$l     = preg_split( '/\R/', $p[1] );
			$out[] = (object) array( 'title' => $x[0], 'group' => $x[1], 'words' => $x[2], 'steps' => implode( "\n", preg_grep( '/^>/', $l, PREG_GREP_INVERT ) ), 'when' => trim( preg_replace( '/^>\s*/m', '', implode( "\n", preg_grep( '/^>/', $l ) ) ) ) );
		}
	}
	return $out;
}
function wlrs_chips( $groups, $all = true ) {
	if ( count( $groups ) < 2 ) {
		return '';
	}
	$o = $all ? '<button type="button" data-g="" aria-pressed="true">' . esc_html__( 'All', 'resellerfront' ) . '</button>' : '';
	foreach ( $groups as $n => $g ) {
		$o .= '<button type="button" data-g="' . esc_attr( $g ) . '" aria-pressed="' . ( $all || $n ? 'false' : 'true' ) . '">' . esc_html( $g ) . '</button>';
	}
	return '<div class="chips noprint" role="group" aria-label="' . esc_attr__( 'Show only', 'resellerfront' ) . '" hidden>' . $o . '</div>';
}

/* ---------- What visitors see ---------- */

function wlrs_show_ways( $s, $v, $h ) {
	$o = '';
	foreach ( wlrs_pairs( wlrs_fill( $v['pairs'], $s ) ) as $p ) {
		$x  = array_map( 'trim', explode( '|', $p[0], 2 ) ) + array( '', '' );
		$in = preg_match( '~^\{(request|page/[a-z0-9-]+)\}(#[\w-]+)?$~', $x[1] );
		$to = $in ? $x[1] : esc_url( $x[1], array( 'http', 'https' ) );
		if ( '' === $to || $in && ! wlrs_leads( $s, $to ) ) {
			continue;
		}
		$o .= '<li><h3><a href="' . $to . '">' . esc_html( $x[0] ) . '</a></h3>' . wlrs_md( $p[1] ) . '</li>';
	}
	return $o ? wlrs_head( $v, $h ) . '<ul class="tiles go">' . $o . '</ul>' : '';
}
function wlrs_show_blocks( $s, $v, $h ) {
	$o = '';
	foreach ( wlrs_pairs( wlrs_fill( $v['pairs'], $s ) ) as $p ) {
		$o .= '<li' . wlrs_anchor( $p[0] ) . '><h3>' . esc_html( $p[0] ) . '</h3>' . wlrs_md( $p[1] ) . '</li>';
	}
	return $o ? wlrs_head( $v, $h ) . '<ul class="tiles">' . $o . '</ul>' : '';
}
function wlrs_show_fixes( $s, $v, $h ) {
	$o   = '';
	$all = wlrs_fixes( $s, $v['pairs'] );
	foreach ( $all as $f ) {
		$o .= '<details' . wlrs_anchor( $f->title ) . ' data-g="' . esc_attr( $f->group ) . '" data-w="' . esc_attr( $f->words ) . '"><summary><span>' . esc_html( $f->title ) . ( $f->group ? ' <small>' . esc_html( $f->group ) . '</small>' : '' ) . '</span></summary><div>' . wlrs_md( $f->steps ) . ( $f->when ? '<div class="when">' . wlrs_md( $f->when ) . ( wlrs_page_with( $s, 'form' ) ? '<p>' . wlrs_btn( $s, 'more' ) . '</p>' : '' ) . '</div>' : '' ) . '</div></details>';
	}
	return $o ? wlrs_head( $v, $h ) . '<div class="filter"><p class="find noprint" hidden><label for="fixfind">' . esc_html__( 'Search the problems', 'resellerfront' ) . '</label><input id="fixfind" type="search" autocomplete="off"></p>' . wlrs_chips( array_values( array_filter( array_unique( wp_list_pluck( $all, 'group' ) ) ) ) ) . '<div class="faq fixes">' . $o . '</div><p class="none" role="status" hidden>' . esc_html__( 'Nothing matches that. Try one word, or contact us and describe what you see.', 'resellerfront' ) . '</p></div>' : '';
}
function wlrs_show_checks( $s, $v, $h ) {
	$out = array();
	$g   = '';
	$n   = 0;
	foreach ( preg_split( '/\R[ \t]*\R\s*/', trim( wlrs_fill( $v['pairs'], $s ) ) ) as $b ) {
		$l = array_map( 'trim', preg_split( '/\R/', trim( $b ) ) );
		if ( preg_match( '/^#+\s*(.+)$/', $l[0], $m ) ) {
			$g = $m[1];
			array_shift( $l );
		}
		if ( ! $l || ! wlrs_group_on( $s, $g ) ) {
			continue;
		}
		$x = array_map( 'trim', explode( '|', array_shift( $l ), 2 ) ) + array( '', '' );
		$o = '<li><h4>' . esc_html( $x[0] ) . '</h4>' . ( $x[1] ? '<small>' . esc_html( $x[1] ) . '</small>' : '' );
		foreach ( $l as $t ) {
			$n++;
			$o .= '<label class="chk"><input type="checkbox" data-k="' . substr( md5( $g . $x[0] . $t ), 0, 10 ) . '"><span>' . preg_replace( '~^<p>|</p>$~', '', trim( wlrs_md( preg_replace( '/^[-*]\s*/', '', $t ) ) ) ) . '</span></label>';
		}
		$out[ $g ] = ( $out[ $g ] ?? '' ) . $o . '</li>';
	}
	$o = '';
	foreach ( $out as $g => $li ) {
		$o .= '<div class="cl" data-g="' . esc_attr( $g ) . '">' . ( '' !== (string) $g ? '<h3>' . esc_html( $g ) . '</h3>' : '' ) . '<ul class="tiles">' . $li . '</ul></div>';
	}
	return $n ? wlrs_head( $v, $h ) . '<div class="checks">' . wlrs_chips( array_map( 'strval', array_keys( $out ) ), false ) . $o . '<p class="acts noprint" hidden><button type="button" class="btn" data-print>' . esc_html__( 'Print this checklist', 'resellerfront' ) . '</button><button type="button" class="lnk" data-clear>' . esc_html__( 'Clear the checkmarks', 'resellerfront' ) . '</button></p></div>' : '';
}
/** An item's downloads: "Name | https://address" per line => links. */
function wlrs_downloads( $i ) {
	$o = '';
	foreach ( preg_split( '/\R/', $i->links ) as $l ) {
		$x = array_map( 'trim', explode( '|', $l, 2 ) );
		$u = esc_url( $x[1] ?? '', array( 'http', 'https' ) );
		$o .= $u && '' !== $x[0] ? '<li><a href="' . $u . '" rel="noopener">' . esc_html( $x[0] ) . '</a></li>' : '';
	}
	return $o ? '<h3>' . esc_html__( 'Downloads', 'resellerfront' ) . '</h3><ul class="names">' . $o . '</ul>' : '';
}
function wlrs_show_models( $s, $v, $h ) {
	$o      = '';
	$groups = array();
	foreach ( wlrs_grouped( wlrs_items( $s ) ) as $g => $list ) {
		foreach ( $list as $i ) {
			if ( '' === $i->links && '' === $i->text ) {
				continue;
			}
			$groups[ $g ] = 1;
			$o           .= '<li data-g="' . esc_attr( $g ) . '"' . wlrs_anchor( $i->name ) . '>' . wlrs_img( $i->pic, 'medium_large', 'loading="lazy"' ) . '<h3><a href="' . esc_url( wlrs_url( $s, 'item/' . $i->slug ) ) . '">' . esc_html( $i->name ) . '</a></h3>' . wlrs_md( wlrs_fill( $i->text, $s ) ) . wlrs_downloads( $i ) . '</li>';
		}
	}
	return $o ? wlrs_head( $v, $h ) . '<div class="filter">' . wlrs_chips( array_values( array_filter( array_map( 'strval', array_keys( $groups ) ) ) ) ) . '<ul class="tiles models">' . $o . '</ul></div>' : '';
}
/** Problems that belong with an item: first those that name the model, then the rest of its group. */
function wlrs_item_fixes( $s, $i ) {
	$a = array();
	$b = array();
	$m = wlrs_same( $i->model );
	foreach ( wlrs_pages( $s ) as $p ) {
		foreach ( $p->sections as $x ) {
			foreach ( $x['on'] && 'fixes' === $x['type'] ? wlrs_fixes( $s, $x['set']['pairs'] ?? '' ) : array() as $f ) {
				$li = '<li><a href="' . esc_url( wlrs_url( $s, $p->slug ) . '#' . substr( sanitize_title( $f->title ), 0, 60 ) ) . '">' . esc_html( $f->title ) . '</a></li>';
				if ( strlen( $m ) > 2 && false !== strpos( wlrs_same( $f->title . $f->words . $f->steps ), $m ) ) {
					$a[] = $li;
				} elseif ( '' !== $i->group && $f->group === $i->group ) {
					$b[] = $li;
				}
			}
		}
	}
	return implode( '', array_slice( array_merge( $a, $b ), 0, 6 ) );
}

/* ---------- Search ---------- */

/** Everything a visitor can look for: title, extra words, address and kind. */
function wlrs_index( $s ) {
	$out = array();
	$add = function ( $title, $words, $path, $kind, $at = '' ) use ( &$out, $s ) {
		$out[] = array( 't' => $title, 'w' => $words, 'u' => wlrs_url( $s, $path ) . ( '' === $at ? '' : '#' . substr( sanitize_title( $at ), 0, 60 ) ), 'k' => $kind );
	};
	if ( wlrs_page_with( $s, 'catalog' ) || wlrs_page_with( $s, 'models' ) ) {
		foreach ( wlrs_items( $s ) as $i ) {
			$add( $i->name, $i->group . ' ' . $i->code . ( $i->links ? ' ' . __( 'manual download', 'resellerfront' ) : '' ), 'item/' . $i->slug, $i->group );
		}
	}
	foreach ( wlrs_pages( $s ) as $p ) {
		$title = wlrs_fill( $p->title, $s );
		$words = '';
		foreach ( $p->sections as $x ) {
			$x['on'] = $x['on'] && ( empty( $x['set']['group'] ) || wlrs_group_on( $s, $x['set']['group'] ) );
			$text = $x['on'] ? $x['set']['pairs'] ?? '' : '';
			if ( $x['on'] && 'fixes' === $x['type'] ) {
				foreach ( wlrs_fixes( $s, $text ) as $f ) {
					$add( $f->title, $f->group . ' ' . $f->words, $p->slug, $title, $f->title );
				}
			} elseif ( $x['on'] && in_array( $x['type'], array( 'faq', 'blocks' ), true ) ) {
				foreach ( wlrs_pairs( wlrs_fill( $text, $s ) ) as $q ) {
					$add( $q[0], 'blocks' === $x['type'] ? wlrs_fill( $x['set']['heading'] ?? '', $s ) : '', $p->slug, $p->home ? __( 'Question', 'resellerfront' ) : $title, $q[0] );
				}
			}
			$words .= ' ' . ( $x['on'] ? wlrs_fill( $x['set']['heading'] ?? '', $s ) : '' );
		}
		$p->home || $add( $title, $words, $p->slug, __( 'Page', 'resellerfront' ) );
	}
	return $out;
}
/** The same rule as in site.js: every word has to be in the title or the extra words. Small words don't count. */
function wlrs_find( $s, $q ) {
	$words = function ( $t ) {
		return array_values( array_diff( preg_split( '/[^\p{L}\p{N}]+/u', str_replace( array( "'", '’' ), '', mb_strtolower( $t ) ), -1, PREG_SPLIT_NO_EMPTY ), array( 'the', 'a', 'an', 'is', 'my', 'it', 'to', 'and', 'or', 'on', 'in', 'not', 'of' ) ) );
	};
	$need  = $words( $q );
	return $need ? array_values( array_filter( wlrs_index( $s ), function ( $i ) use ( $need, $words ) {
		$t = implode( ' ', $words( $i['t'] . ' ' . $i['w'] ) );
		foreach ( $need as $w ) {
			if ( false === strpos( $t, $w ) && ( strlen( $w ) < 5 || false === strpos( $t, preg_replace( '/(ing|ed|es|s)$/', '', $w ) ) ) ) {
				return false;
			}
		}
		return true;
	} ) ) : array();
}
function wlrs_search_form( $s, $q = '', $hint = '', $label = '' ) {
	return '<form class="look" role="search" action="' . esc_url( wlrs_url( $s, 'search' ) ) . '"><label for="look">' . esc_html( $label ? $label : __( 'Search this website', 'resellerfront' ) ) . '</label><div><input id="look" name="q" type="search" autocomplete="off" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr( $hint ) . '"><button class="btn">' . esc_html__( 'Search', 'resellerfront' ) . '</button></div><div class="hits" role="status" data-none="' . esc_attr__( 'Nothing found yet. Try one word.', 'resellerfront' ) . '"></div><script type="application/json">' . wp_json_encode( wlrs_index( $s ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . '</script></form>';
}
function wlrs_show_search( $s, $v, $h ) {
	$t = '' !== $v['heading'] ? "<$h>" . esc_html( $v['heading'] ) . "</$h>" : '';
	return $t . wlrs_search_form( $s, '', $v['hint'], $v['text'] );
}
function wlrs_view_search( $s, $q ) {
	$o = '';
	foreach ( array_slice( wlrs_find( $s, $q ), 0, 30 ) as $i ) {
		$o .= '<li><a href="' . esc_url( $i['u'] ) . '"><span>' . esc_html( $i['t'] ) . ' <small>' . esc_html( $i['k'] ) . '</small></span></a></li>';
	}
	return '<section class="part"><div class="w"><h1>' . esc_html__( 'Search', 'resellerfront' ) . '</h1>' . wlrs_search_form( $s, $q ) . ( $o ? '<ul class="links">' . $o . '</ul>' : ( '' === $q ? '' : '<p>' . esc_html__( 'Nothing found. Try one word, or contact us.', 'resellerfront' ) . '</p>' ) ) . '</div></section>';
}
