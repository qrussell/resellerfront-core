<?php
/**
 * The screens for one website: pages, design, catalog and contact details. The owner and the reseller share them.
 * The website always comes from the caller: the reseller's own session, or the owner's address. Nothing here reads a website's id from a form.
 */
defined( 'ABSPATH' ) || exit;

function wlrs_places() {
	return array( 'menu' => __( 'In the menu', 'resellerfront' ), 'home' => __( 'As a link in "Links to pages"', 'resellerfront' ), 'footer' => __( 'At the bottom of every page', 'resellerfront' ), 'none' => __( 'Nowhere, only by its address', 'resellerfront' ) );
}
/** The address of a screen of this website, in whichever portal this is. */
function wlrs_at( $me, $s, $path = '', $args = array() ) {
	return wlrs_to( $me, $me->owner ? 'sites/' . $s->id . ( '' === $path ? '' : '/' . $path ) : ( '' === $path ? 'pages' : $path ), $args );
}

/* ---------- Sections: the form ---------- */

function wlrs_sec_form( $x, $me, $tpl ) {
	$types = wlrs_section_types();
	$def   = $types[ $x['type'] ];
	$n     = 'sec[' . $x['id'] . ']';
	$fixed = ! $tpl && $x['lock'];
	$title = $x['set']['heading'] ?? '';
	$o     = '<details class="sec"' . ( empty( $x['open'] ) ? '' : ' open' ) . '><summary><b>' . esc_html( $def[0] ) . '</b><span>' . esc_html( $title ) . '</span></summary><div class="secin"><input type="hidden" name="' . $n . '[type]" value="' . esc_attr( $x['type'] ) . '">';
	$o    .= '<div class="acts"><button type="button" class="b" data-up>' . esc_html__( 'Move up', 'resellerfront' ) . '</button><button type="button" class="b" data-down>' . esc_html__( 'Move down', 'resellerfront' ) . '</button>' . ( $tpl || $x['own'] ? '<button type="button" class="b" data-drop>' . esc_html__( 'Remove', 'resellerfront' ) . '</button>' : '' ) . '</div>';
	$o    .= wlrs_in( __( 'Show this section', 'resellerfront' ), $n . '[on]', $x['on'], 'tick' );
	if ( $fixed ) {
		return $o . '<p class="soft">' . esc_html__( 'The words in this section are the same on every website.', 'resellerfront' ) . '</p></div></details>';
	}
	foreach ( $def[1] as $k => $f ) {
		$v    = $x['set'][ $k ] ?? '';
		$name = $n . '[set][' . $k . ']';
		if ( 'pic' === $f[1] ) {
			$o .= wlrs_pic( $f[0], $name, (int) $v );
		} elseif ( 'pick' === $f[1] ) {
			$o .= wlrs_in( $f[0], $name, $v, 'pick', '', $f[2] );
		} elseif ( 'tick' === $f[1] ) {
			$o .= wlrs_in( $f[0], $name, $v, 'tick' );
		} elseif ( 'line' === $f[1] ) {
			$o .= wlrs_in( $f[0], $name, $v, 'text', '', array(), 'maxlength="200"' );
		} else {
			$o .= wlrs_in( $f[0], $name, $v, 'area', 'long' === $f[1] ? __( 'An empty line starts a new paragraph. Use ## for a heading, - for a list, **bold**, and [words](https://address) for a link.', 'resellerfront' ) : ( $f[2] ?? '' ), array(), 'rows="' . max( array( 'area' => 3, 'long' => 9, 'pairs' => 9, 'html' => 14 )[ $f[1] ], min( 26, substr_count( (string) $v, "\n" ) + 2 ) ) . '"' . ( 'html' === $f[1] ? ' spellcheck="false" class="code"' : '' ) );
		}
	}
	if ( $tpl ) {
		$o .= wlrs_in( __( 'Resellers can\'t change these words', 'resellerfront' ), $n . '[lock]', $x['lock'], 'tick' );
	} elseif ( ! $x['own'] ) {
		$o .= '<p><button class="lnk" name="reset" value="' . esc_attr( $x['id'] ) . '">' . esc_html__( 'Go back to the original text', 'resellerfront' ) . '</button></p>';
	}
	return $o . '</div></details>';
}
function wlrs_sec_list( $sections, $me, $tpl ) {
	$o = '<div class="secs">';
	foreach ( $sections as $x ) {
		$o .= isset( wlrs_section_types()[ $x['type'] ] ) ? wlrs_sec_form( $x + array( 'lock' => '', 'own' => $tpl ), $me, $tpl ) : '';
	}
	$o .= '</div><div class="addsec"><label for="addsec">' . esc_html__( 'Add a section', 'resellerfront' ) . '</label><div class="row"><select id="addsec">';
	$t  = '';
	foreach ( wlrs_section_types() as $k => $d ) {
		if ( 'html' === $k && ! $tpl ) {
			continue;
		}
		$o .= '<option value="' . $k . '">' . esc_html( $d[0] ) . '</option>';
		$t .= '<template data-sec="' . $k . '">' . wlrs_sec_form( array( 'id' => '__ID__', 'type' => $k, 'set' => array( 'button' => '1', 'count' => '8', 'side' => 'right' ), 'on' => '1', 'lock' => '', 'own' => true, 'open' => 1 ), $me, $tpl ) . '</template>';
	}
	return $o . '</select><button type="button" class="b" data-add>' . esc_html__( 'Add', 'resellerfront' ) . '</button></div></div>' . $t;
}
/** The posted sections in the order they stood on the screen, as id => array. */
function wlrs_sec_posted( $in ) {
	$out = array();
	foreach ( is_array( $in['sec'] ?? '' ) ? $in['sec'] : array() as $id => $x ) {
		if ( is_array( $x ) && preg_match( '/^[a-z0-9]{1,14}$/', (string) $id ) && is_string( $x['type'] ?? '' ) && isset( wlrs_section_types()[ $x['type'] ] ) && count( $out ) < 60 ) {
			$out[ (string) $id ] = array( 'type' => $x['type'], 'on' => empty( $x['on'] ) ? '' : '1', 'lock' => empty( $x['lock'] ) ? '' : '1', 'set' => is_array( $x['set'] ?? '' ) ? $x['set'] : array() );
		}
	}
	return $out;
}
/** Puts the posted sections into a website's page, keeping only what differs from the template. */
function wlrs_page_apply( $s, $pg, $in ) {
	$t     = wlrs_tpl_of( $pg );
	$mine  = array_column( $t->sections, null, 'id' );
	$added = array_column( $pg['add'], null, 'id' );
	$reset = is_string( $in['reset'] ?? '' ) ? $in['reset'] ?? '' : '';
	$pg    = array( 'order' => array(), 'hide' => array(), 'set' => array(), 'add' => array() ) + $pg;
	$pg['set'] = array();
	foreach ( wlrs_sec_posted( $in ) as $id => $x ) {
		$base = $mine[ $id ] ?? null;
		$pg['order'][] = $id;
		$x['on'] || $pg['hide'][] = $id;
		if ( ! $base ) {
			$type = $added[ $id ]['type'] ?? $x['type'];
			if ( 'html' !== $type ) {
				$pg['add'][] = array( 'id' => $id, 'type' => $type, 'set' => wlrs_section_clean( $type, $x['set'], $s->id, $added[ $id ]['set'] ?? array() ) );
			}
		} elseif ( empty( $base['lock'] ) && 'html' !== $base['type'] && $reset !== $id ) {
			$had  = array_merge( $base['set'], (array) ( $s->page_set[ $id ] ?? array() ) );
			$new  = wlrs_section_clean( $base['type'], $x['set'], $s->id, $had );
			$same = wlrs_section_clean( $base['type'], $base['set'], 0 );
			$diff = array_filter( $new, function ( $v, $k ) use ( $same ) {
				return (string) $v !== (string) ( $same[ $k ] ?? '' );
			}, ARRAY_FILTER_USE_BOTH );
			if ( $diff ) {
				$pg['set'][ $id ] = $diff;
			}
		}
	}
	if ( ! $t->home ) {
		$pg['title'] = wlrs_line( $in['title'] ?? '', 120 );
		$pg['title'] = $pg['title'] === $t->title ? '' : $pg['title'];
		if ( ! empty( $pg['own'] ) ) {
			$pg['title'] = '' === $pg['title'] ? __( 'New page', 'resellerfront' ) : $pg['title'];
			$pg['at']    = time();
		}
		$pg['place'] = is_string( $in['place'] ?? '' ) && isset( wlrs_places()[ $in['place'] ?? '' ] ) ? $in['place'] : $pg['place'];
		$pg['slug']  = wlrs_page_slug( isset( $in['slug'] ) && is_string( $in['slug'] ) && '' !== trim( $in['slug'] ) ? $in['slug'] : ( $pg['title'] ? $pg['title'] : $t->slug ), $s->pages, $pg['id'] );
	}
	return $pg;
}

/* ---------- Changing a website ---------- */

function wlrs_page_at( $s, $id ) {
	foreach ( $s->pages as $n => $p ) {
		if ( $p['id'] === $id ) {
			return $n;
		}
	}
	return null;
}
/** Everything that can be posted from these screens. Saves and moves on, or leaves a message in wlrs_bad. */
function wlrs_site_do( $me, $s, $path, $in ) {
	$do  = is_string( $in['do'] ?? '' ) ? $in['do'] ?? '' : '';
	$x   = explode( '/', $path );
	$tab = $x[0];
	$of  = array( 'pages' => 'pages', 'page' => 'pages', '' => 'pages', 'articles' => 'pages', 'design' => 'design', 'catalog' => 'catalog', 'details' => 'details' )[ $tab ] ?? '';
	if ( ! $of || ! wlrs_may( $me, $of ) ) {
		wlrs_missing();
	}
	if ( 'upload' === $do ) {
		wlrs_upload( (object) ( array( 'site' => $s ) + (array) $me ) );
	}
	$back = wlrs_at( $me, $s, $path, array( 'ok' => 'saved' ) );
	if ( ! $me->owner && 'preview' !== $do ) {
		do_action( 'wlrs_reseller_did', $s, $of );
	}
	if ( 'page' === $tab ) {
		$n = wlrs_page_at( $s, $x[1] ?? '' );
		if ( null === $n || ! wlrs_tpl_of( $s->pages[ $n ] ) ) {
			wlrs_missing();
		}
		$s->page_set    = $s->pages[ $n ]['set'];
		$s->pages[ $n ] = wlrs_page_apply( $s, $s->pages[ $n ], $in );
		if ( 'preview' === $do ) {
			wlrs_preview( $s, wlrs_page( $s, $s->pages[ $n ] ) );
		}
		wlrs_site_save( $s );
		wlrs_go( $back );
	}
	if ( 'articles' === $tab ) {
		wlrs_site_articles_set( $s, $in['blog'] ?? '', array_map( 'intval', array_filter( is_array( $in['art'] ?? '' ) ? $in['art'] : array(), 'is_string' ) ) );
		wlrs_site_save( $s );
		wlrs_go( $back );
	}
	if ( 'pages' === $of ) {
		if ( 'own' === $do && count( $s->pages ) < 80 ) {
			$art        = 'home' === ( $in['place'] ?? '' );
			$new        = array( 'id' => 'p' . strtolower( wp_generate_password( 8, false ) ), 'tpl' => 0, 'own' => 1, 'at' => time(), 'title' => $art ? __( 'New article', 'resellerfront' ) : __( 'New page', 'resellerfront' ), 'slug' => wlrs_page_slug( $art ? __( 'New article', 'resellerfront' ) : __( 'New page', 'resellerfront' ), $s->pages ), 'place' => $art ? 'home' : 'none', 'order' => array(), 'hide' => array(), 'set' => array(), 'add' => array( array( 'id' => 'a1', 'type' => 'text', 'set' => array( 'heading' => $art ? __( 'New article', 'resellerfront' ) : __( 'New page', 'resellerfront' ), 'body' => '', 'pic' => 0, 'side' => 'none' ) ) ) );
			$s->pages[] = $new;
			wlrs_site_save( $s );
			wlrs_go( wlrs_at( $me, $s, 'page/' . $new['id'], array( 'ok' => 'added' ) ) );
		}
		$n = wlrs_page_at( $s, is_string( $in['page'] ?? '' ) ? $in['page'] ?? '' : '' );
		if ( 'add' === $do ) {
			$t = wlrs_tpl( (int) ( $in['tpl'] ?? 0 ) );
			if ( ! $t || $t->home || $t->article || count( $s->pages ) >= 80 ) {
				$GLOBALS['wlrs_bad'] = __( 'This page can\'t be added.', 'resellerfront' );
				return;
			}
			$new        = wlrs_page_new( $t, wlrs_page_slug( $t->slug, $s->pages ) );
			$s->pages[] = $new;
			wlrs_site_save( $s );
			wlrs_go( wlrs_at( $me, $s, 'page/' . $new['id'], array( 'ok' => 'added' ) ) );
		}
		$home = null !== $n && '' === $s->pages[ $n ]['slug'];
		if ( null !== $n && ! $home && 'drop' === $do ) {
			array_splice( $s->pages, $n, 1 );
			wlrs_site_save( $s );
			wlrs_go( wlrs_at( $me, $s, 'pages', array( 'ok' => 'gone' ) ) );
		}
		$to = 'up' === $do ? $n - 1 : $n + 1;
		if ( null !== $n && ! $home && in_array( $do, array( 'up', 'down' ), true ) && isset( $s->pages[ $to ] ) && '' !== $s->pages[ $to ]['slug'] ) {
			list( $s->pages[ $n ], $s->pages[ $to ] ) = array( $s->pages[ $to ], $s->pages[ $n ] );
			wlrs_site_save( $s );
		}
		wlrs_go( wlrs_at( $me, $s, 'pages' ) );
	}
	if ( 'design' === $tab ) {
		wlrs_design_set( $s, $in );
		$s->logo   = wlrs_pic_ok( is_scalar( $in['logo'] ?? 0 ) ? $in['logo'] ?? 0 : 0, $s->id, array( $s->logo ) );
		if ( 'preview' === $do ) {
			$all = wlrs_pages( $s );
			foreach ( $all as $p ) {
				if ( $p->id === ( $in['show'] ?? '' ) ) {
					wlrs_preview( $s, $p );
				}
			}
			wlrs_preview( $s, $all[0] ?? null );
		}
	} elseif ( 'details' === $tab ) {
		foreach ( array( 'phone', 'hours' ) as $k ) {
			$s->$k = wlrs_line( $in[ $k ] ?? '' );
		}
		$s->email = sanitize_email( wlrs_line( $in['email'] ?? '' ) );
		$s->site  = wlrs_link( $in['site'] ?? '' );
		$bad      = wlrs_pay_in_post( $s, $in );
		if ( $bad ) {
			$GLOBALS['wlrs_bad'] = $bad;
			return;
		}
	} elseif ( 'catalog' === $tab && 'ask' === $do ) {
		wlrs_ask_post( $me, $s, $in );
		return;
	} elseif ( 'catalog' === $tab ) { // One field of JSON, because PHP drops form fields past the first thousand and a catalog can be long.
		$map  = is_string( $in['items'] ?? '' ) ? json_decode( $in['items'] ?? '', true ) : null;
		$hide = array_flip( array_map( 'intval', $s->hide ) );
		foreach ( is_array( $map ) ? $map : array() as $id => $v ) {
			$i = is_array( $v ) ? wlrs_item( (int) $id ) : null;
			if ( ! $i || ! wlrs_item_for( $i, $s->id ) ) {
				continue;
			}
			unset( $hide[ $i->id ], $s->prices[ $i->id ] );
			if ( empty( $v[0] ) ) {
				$hide[ $i->id ] = 1;
			}
			$price = wlrs_price_text( $v[1] ?? '' );
			if ( '' !== $price && $price !== ( '' !== $s->price ? '' : $i->price ) ) {
				$s->prices[ $i->id ] = $price;
			}
		}
		$s->hide  = array_keys( $hide );
		$s->price = isset( $in['usual'] ) ? wlrs_price_text( $in['usual'] ) : $s->price;
		$bad      = (string) apply_filters( 'wlrs_offer_save', '', $s, $in );
		if ( $bad ) {
			$GLOBALS['wlrs_bad']    = $bad;
			$GLOBALS['wlrs_prices'] = $s;
			return;
		}
	}
	wlrs_site_save( $s );
	wlrs_go( $back );
}
/** The real page, built from what is typed. Scripts and links are off in the frame that shows it. */
function wlrs_preview( $s, $page ) {
	$GLOBALS['wlrs_preview'] = true;
	header( 'Content-Type: text/html; charset=utf-8' );
	echo $page ? wlrs_html( $s, $page->title, wlrs_sections( $s, $page ), array( 'page' => $page, 'private' => true ) ) : ''; // phpcs:ignore
	exit;
}

/* ---------- The screens ---------- */

function wlrs_site_screen( $me, $s, $path ) {
	$x    = explode( '/', $path );
	$tab  = '' === $x[0] ? 'pages' : $x[0];
	$of   = in_array( $tab, array( 'page', 'articles' ), true ) ? 'pages' : $tab;
	$call = 'wlrs_screen_' . $tab;
	if ( ! in_array( $tab, array( 'pages', 'page', 'articles', 'design', 'catalog', 'details' ), true ) || ! wlrs_may( $me, $of ) ) {
		wlrs_missing();
	}
	$html = $call( $me, $s, $x[1] ?? '' );
	wlrs_ui( $me, $s->name, ( $me->owner && 'page' !== $tab ? wlrs_site_head( $s, $tab ) : '' ) . $html, $me->owner ? '' : ( 'articles' === $tab ? $tab : $of ), in_array( $tab, array( 'page', 'design' ), true ) );
}
function wlrs_screen_pages( $me, $s ) {
	$o = '<h2>' . esc_html__( 'Pages on this website', 'resellerfront' ) . '</h2><ul class="list">';
	foreach ( wlrs_pages( $s, true ) as $p ) {
		if ( $p->tpl->article ) {
			continue;
		}
		$o .= '<li><div><b><a href="' . esc_url( wlrs_at( $me, $s, 'page/' . $p->id ) ) . '">' . esc_html( wlrs_fill( $p->title, $s ) ) . '</a></b><span>' . esc_html( $p->home ? __( 'The first page', 'resellerfront' ) : wlrs_places()[ $p->place ] ) . '</span>' . ( $p->block ? '<span class="tag off">' . esc_html__( 'Unpublished by the owner', 'resellerfront' ) . '</span>' : '' ) . '</div><form method="post" class="acts" action="' . esc_url( wlrs_at( $me, $s, 'pages' ) ) . '">' . wlrs_key( $me ) . '<input type="hidden" name="page" value="' . esc_attr( $p->id ) . '">' . wlrs_a( wlrs_at( $me, $s, 'page/' . $p->id ), __( 'Edit', 'resellerfront' ) );
		if ( ! $p->home ) {
			/* translators: %s: page title */
			$o .= '<button class="b" name="do" value="up" aria-label="' . esc_attr( sprintf( __( 'Move %s up', 'resellerfront' ), $p->title ) ) . '">↑</button><button class="b" name="do" value="down" aria-label="' . esc_attr( sprintf( /* translators: %s: page title */ __( 'Move %s down', 'resellerfront' ), $p->title ) ) . '">↓</button><button class="b" name="do" value="drop" data-ask="' . esc_attr__( 'Remove this page from the website? What you changed on it is lost.', 'resellerfront' ) . '">' . esc_html__( 'Remove', 'resellerfront' ) . '</button>';
		}
		$o .= '</form></li>';
	}
	$o .= '</ul><h2>' . esc_html__( 'Add a page', 'resellerfront' ) . '</h2><ul class="cards"><li><b>' . esc_html__( 'Your own page', 'resellerfront' ) . '</b><p>' . esc_html__( 'Write it from scratch, with your own title, text and pictures, and choose where people find it.', 'resellerfront' ) . '</p><form method="post" action="' . esc_url( wlrs_at( $me, $s, 'pages' ) ) . '">' . wlrs_key( $me, 'own' ) . '<button class="b main">' . esc_html__( 'Write a page', 'resellerfront' ) . '</button></form></li>';
	$has = array_column( $s->pages, 'tpl' );
	foreach ( wlrs_tpls() as $t ) {
		if ( ! $t->home ) {
			$o .= '<li><b>' . esc_html( wlrs_fill( $t->title, $s ) ) . '</b><p>' . esc_html( $t->about ) . '</p><form method="post" action="' . esc_url( wlrs_at( $me, $s, 'pages' ) ) . '">' . wlrs_key( $me, 'add' ) . '<button class="b" name="tpl" value="' . $t->id . '">' . esc_html( in_array( $t->id, $has, true ) ? __( 'Add another', 'resellerfront' ) : __( 'Add', 'resellerfront' ) ) . '</button></form></li>';
		}
	}
	return ( $me->owner ? '' : wlrs_h1( __( 'Pages', 'resellerfront' ), wlrs_open_btn( $s ) ) ) . $o . '</ul>';
}
function wlrs_open_btn( $s ) {
	return $s->live ? wlrs_a( wlrs_url( $s ), __( 'Open the website', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) : wlrs_a( wlrs_url( $s ), __( 'See my website', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) . '<span class="tag">' . esc_html__( 'Not live yet', 'resellerfront' ) . '</span>';
}
function wlrs_screen_page( $me, $s, $id ) {
	$n = wlrs_page_at( $s, $id );
	$p = null === $n ? null : wlrs_page( $s, $s->pages[ $n ] );
	if ( ! $p ) {
		wlrs_missing();
	}
	$o = '<form method="post" class="cols" data-live>' . wlrs_key( $me ) . '<div>' . wlrs_h1( wlrs_fill( $p->title, $s ), wlrs_save_btn(), array( wlrs_at( $me, $s, 'pages' ), __( 'All pages', 'resellerfront' ) ) );
	if ( ! $p->home ) {
		$o .= '<div class="box">' . wlrs_in( __( 'Name of the page', 'resellerfront' ), 'title', $p->title, 'text', '', array(), 'maxlength="120" required' ) . wlrs_in( __( 'Where people find it', 'resellerfront' ), 'place', $p->place, 'pick', '', wlrs_places() ) . wlrs_in( __( 'Address', 'resellerfront' ), 'slug', $p->slug, 'text', wlrs_address( $s ) . '/' . $p->slug, array(), 'maxlength="60" autocapitalize="none" spellcheck="false"' ) . '</div>';
	}
	if ( $p->own && 1 === count( $p->sections ) ) {
		$p->sections[0]['open'] = 1;
	}
	return $o . '<h2>' . esc_html__( 'Sections', 'resellerfront' ) . '</h2>' . wlrs_sec_list( $p->sections, $me, false ) . '<p class="end">' . wlrs_save_btn() . '</p></div>' . wlrs_preview_box() . '</form>';
}
function wlrs_screen_details( $me, $s ) {
	$pay = wlrs_pay_fields( $s, wp_unslash( $_POST ) ); // phpcs:ignore -- shown again, escaped.
	return ( $me->owner ? '' : wlrs_h1( __( 'Contact details', 'resellerfront' ) ) ) . '<form method="post" class="box narrow">' . wlrs_key( $me ) . wlrs_in( __( 'Phone for customers', 'resellerfront' ), 'phone', $s->phone ) . wlrs_in( __( 'Email for customers', 'resellerfront' ), 'email', $s->email, 'email' ) . wlrs_in( __( 'Opening hours', 'resellerfront' ), 'hours', $s->hours, 'text', '', array(), 'placeholder="' . esc_attr__( 'Monday to Friday, 9 to 5', 'resellerfront' ) . '"' ) . wlrs_in( __( 'Main website', 'resellerfront' ), 'site', $s->site, 'url', __( 'Linked from the menu.', 'resellerfront' ), array(), 'placeholder="https://"' ) . ( '' === $pay ? '' : '<h2>' . esc_html__( 'How your customers pay you', 'resellerfront' ) . '</h2>' . $pay ) . '<p class="end">' . wlrs_save_btn() . '</p></form>';
}
function wlrs_screen_catalog( $me, $s ) {
	$s    = $GLOBALS['wlrs_prices'] ?? $s; // What was typed, when it couldn't be saved.
	$all = array_filter( wlrs_items(), function ( $i ) use ( $s ) {
		return wlrs_item_for( $i, $s->id );
	} );
	$o   = $me->owner ? '' : wlrs_h1( __( 'Catalog', 'resellerfront' ) );
	if ( $all ) {
		$o .= '<form method="post" class="box" data-items>' . wlrs_key( $me ) . '<input type="hidden" name="items"><p>' . esc_html__( 'Choose what this website shows. Leave a price empty to use the standard one. Anything new in the catalog shows by itself.', 'resellerfront' ) . '</p>' . apply_filters( 'wlrs_offer_top', '', $me, $s ) . wlrs_in( __( 'Usual price', 'resellerfront' ), 'usual', $s->price, 'text', __( 'For everything without a price of its own below. Leave it empty to show no price.', 'resellerfront' ), array(), 'maxlength="60"' ) . apply_filters( 'wlrs_offer_fields', '', $me, $s );
		foreach ( wlrs_grouped( $all ) as $g => $list ) {
			$o .= '<fieldset class="pickitems"><legend>' . esc_html( '' !== (string) $g ? $g : __( 'Not in a group', 'resellerfront' ) ) . '</legend><button type="button" class="lnk" data-all>' . esc_html__( 'Switch all on or off', 'resellerfront' ) . '</button>';
			foreach ( $list as $i ) {
				$more = (string) apply_filters( 'wlrs_offer_item_note', '', $i, $me, $s ); // Plain text.
				$o  .= '<div class="it" data-id="' . $i->id . '"><label><input type="checkbox"' . checked( in_array( $i->id, array_map( 'intval', $s->hide ), true ), false, false ) . '> ' . esc_html( $i->name ) . ( '' === $more ? '' : ' <small>' . esc_html( $more ) . '</small>' ) . '</label><input maxlength="60" value="' . esc_attr( $s->prices[ $i->id ] ?? '' ) . '" placeholder="' . esc_attr( '' !== $s->price ? $s->price : ( '' !== $i->price ? $i->price : __( 'Price', 'resellerfront' ) ) ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: item name */ __( 'Your price for %s', 'resellerfront' ), $i->name ) ) . '"></div>';
			}
			$o .= '</fieldset>';
		}
		$o .= '<p class="end">' . wlrs_save_btn() . '</p></form>';
	} else {
		$o .= '<p>' . esc_html__( 'The catalog is empty.', 'resellerfront' ) . '</p>';
	}
	return $o . ( $me->owner ? '' : wlrs_ask_box( $me, $s ) );
}
