<?php
/** Articles: posts from the owner's blog and articles written in the portal, and which reseller websites show them. */
defined( 'ABSPATH' ) || exit;

/** Where an article goes: 'pick' to every website, 'all' to websites that want every article, 'off' to none. */
function wlrs_article_states() {
	return array( 'pick' => __( 'Every website', 'resellerfront' ), 'all' => __( 'Only websites that show every article', 'resellerfront' ), 'off' => __( 'Not for resellers', 'resellerfront' ) );
}
/** All articles, the newest first. One that follows a blog post is there only while the post is public. */
function wlrs_articles() {
	static $memo = array();
	$key = wp_cache_get_last_changed( 'posts' );
	if ( ! isset( $memo[ $key ] ) ) {
		$l = array();
		foreach ( get_posts( array( 'post_type' => 'wlrs_tpl', 'numberposts' => -1 ) ) as $p ) {
			$t   = wlrs_tpl( $p->ID );
			$src = $t->from ? get_post( $t->from ) : null;
			if ( ! $t->article || $t->from && ( ! $src || 'publish' !== $src->post_status || $src->post_password ) ) {
				continue;
			}
			$t->date       = $src ? $src->post_date : $p->post_date;
			$l[ $t->id ] = $t;
		}
		uasort( $l, function ( $a, $b ) {
			return strcmp( $b->date, $a->date ) ?: $b->id <=> $a->id;
		} );
		$memo = array( $key => $l );
	}
	return $memo[ $key ];
}
/** Has it text to show? A blog post is read when the owner first gives it to resellers. */
function wlrs_article_ready( $t ) {
	foreach ( $t->sections as $x ) {
		if ( ! $t->from || '' !== trim( $x['set']['html'] ?? '' ) ) {
			return true;
		}
	}
	return false;
}
/** What one website does with an article by itself, before the reseller's own choice for it. */
function wlrs_article_usual( $t, $mode ) {
	return 'none' !== $mode && ( 'pick' === $t->article || 'all' === $mode );
}
/** The articles a reseller can choose from, as id => object with ->on. */
function wlrs_site_articles( $s ) {
	$out = array();
	foreach ( wlrs_articles() as $t ) {
		if ( 'off' !== $t->article && wlrs_article_ready( $t ) ) {
			$x              = clone $t;
			$x->on          = 'none' !== $s->blog && (bool) ( $s->blogs[ $t->id ] ?? wlrs_article_usual( $t, $s->blog ) );
			$out[ $t->id ] = $x;
		}
	}
	return $out;
}
/** Saves a reseller's choice. An article keeps following the mode unless its own box was changed. */
function wlrs_site_articles_set( $s, $mode, $ticked ) {
	$mode = in_array( $mode, array( 'all', 'none' ), true ) ? $mode : '';
	foreach ( wlrs_site_articles( $s ) as $id => $t ) {
		$c = in_array( $id, $ticked, true );
		if ( $c !== $t->on && 'none' !== $s->blog ) {
			$s->blogs[ $id ] = $c ? 1 : 0;
		}
		if ( isset( $s->blogs[ $id ] ) && (bool) $s->blogs[ $id ] === wlrs_article_usual( $t, $mode ) ) {
			unset( $s->blogs[ $id ] );
		}
	}
	$s->blog = $mode;
}

/* ---------- Reading the blog ---------- */

/** Every way the owner's business is named, from the list for the privacy check. */
function wlrs_blog_names( $text ) {
	foreach ( wlrs_words() as $w ) {
		if ( preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $w, '/' ) . '(?![\p{L}\p{N}])/iu', $text ) ) {
			return true;
		}
	}
	return false;
}
/**
 * Takes sentences about the owner out of a paragraph, so that the article reads the same on any reseller's website.
 * Putting the reseller's name in instead would make promises that they never made.
 */
function wlrs_blog_neutral( $h ) {
	$text = html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' );
	if ( ! wlrs_blog_names( $text ) ) {
		return $h;
	}
	$gone = false;
	return esc_html( implode( ' ', array_filter( preg_split( '/(?<=[.!?])\s+/u', trim( $text ) ), function ( $s ) use ( &$gone ) {
		$gone = wlrs_blog_names( $s ) || preg_match( '/\b(?:we|our|ours|us)\b/iu', $s ) || $gone && preg_match( '/^(?:they|their|its)\b/iu', $s ); // "Their team ..." belonged to the sentence before it.
		return ! $gone;
	} ) ) );
}
/**
 * Whole page in, article text and pictures out, without the website's design, menu and buttons.
 * It reads the public page, because some page builders only put their text together there.
 */
function wlrs_blog_plain( $page ) {
	if ( ! class_exists( 'DOMDocument' ) || '' === trim( $page ) ) {
		return '';
	}
	$d   = new DOMDocument();
	$old = libxml_use_internal_errors( true );
	$d->loadHTML( '<?xml encoding="utf-8"?>' . $page );
	libxml_clear_errors();
	libxml_use_internal_errors( $old );
	$x    = new DOMXPath( $d );
	$root = null;
	foreach ( array( 'et-l--post', 'et_pb_post_content', 'entry-content', 'wp-block-post-content', 'elementor-widget-theme-post-content', 'post-content', 'article-content' ) as $c ) {
		$root = $x->query( "//body//*[contains(concat(' ',normalize-space(@class),' '),' $c ')]" )->item( 0 );
		if ( $root ) {
			break;
		}
	}
	$root = $root ? $root : $x->query( '//body//article' )->item( 0 );
	if ( ! $root ) {
		return '';
	}
	$cut = './/script|.//style|.//noscript|.//form|.//iframe|.//button|.//video|.//input|.//svg|.//nav|.//comment()';
	foreach ( array( 'et_pb_button', 'wp-block-button', 'et_pb_social_media_follow', 'sharedaddy', 'et_pb_contact', 'post-navigation', 'comments-area' ) as $c ) {
		$cut .= "|.//*[contains(concat(' ',normalize-space(@class),' '),' $c ')]";
	}
	foreach ( iterator_to_array( $x->query( $cut, $root ) ) as $n ) {
		$n->parentNode && $n->parentNode->removeChild( $n );
	}
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$full = function ( $u ) {
		$u = trim( $u );
		if ( 0 === strpos( $u, '//' ) ) {
			return 'https:' . $u;
		}
		return 0 === strpos( $u, '/' ) ? preg_replace( '~^(https?://[^/]+).*~', '$1', home_url( '/' ) ) . $u : $u;
	};
	$blocks = array( 'p', 'ul', 'ol', 'dl', 'blockquote', 'table', 'figure', 'pre' );
	$out    = array(); // Each entry is array( tag, html, id ).
	$anchor = '';      // The id of the section being read, for its first heading.
	$deeper = 0;
	$inline = function ( $n ) use ( &$inline, $host, $full ) {
		if ( XML_TEXT_NODE === $n->nodeType ) {
			return esc_html( preg_replace( '/\s+/u', ' ', $n->nodeValue ) );
		}
		if ( XML_ELEMENT_NODE !== $n->nodeType ) {
			return '';
		}
		$in = '';
		foreach ( $n->childNodes as $c ) {
			$in .= $inline( $c );
		}
		$t = strtolower( $n->nodeName );
		if ( 'img' === $t ) {
			$src = $full( $n->getAttribute( 'data-src' ) ? $n->getAttribute( 'data-src' ) : $n->getAttribute( 'src' ) );
			return preg_match( '~^https?://~', $src ) ? '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( wlrs_blog_names( $n->getAttribute( 'alt' ) ) ? '' : $n->getAttribute( 'alt' ) ) . '" loading="lazy">' : '';
		}
		if ( 'br' === $t ) {
			return '<br>';
		}
		if ( 'a' === $t ) { // A link to another post becomes a link to that article, one to the contact page leads to the request form, and others back here go.
			$u  = $full( $n->getAttribute( 'href' ) );
			$h  = preg_replace( '/^www\./', '', (string) wp_parse_url( $u, PHP_URL_HOST ) );
			$at = (string) wp_parse_url( $u, PHP_URL_PATH );
			if ( $h !== $host ) {
				return preg_match( '~^https?://~', $u ) ? '<a href="' . esc_url( $u ) . '" rel="noopener">' . $in . '</a>' : $in;
			}
			if ( preg_match( '~/contact(-us)?/?$~', $at ) ) {
				return '<a href="{request}">' . $in . '</a>';
			}
			$to = get_post( url_to_postid( $u ) );
			return $to && '' !== $at && '/' !== $at ? '<a href="{page/' . $to->post_name . '}">' . $in . '</a>' : $in;
		}
		$keep = array( 'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'li' => 'li', 'ul' => 'ul', 'ol' => 'ol', 'tr' => 'tr', 'td' => 'td', 'th' => 'th', 'thead' => 'thead', 'tbody' => 'tbody', 'table' => 'table', 'blockquote' => 'blockquote', 'figure' => 'figure', 'figcaption' => 'figcaption', 'pre' => 'pre', 'code' => 'code', 'dt' => 'dt', 'dd' => 'dd', 'small' => 'small' );
		return isset( $keep[ $t ] ) && '' !== trim( $in ) ? "<$keep[$t]>$in</$keep[$t]>" : $in;
	};
	$loose = '';
	$flush = function () use ( &$loose, &$out ) {
		if ( '' !== trim( wp_strip_all_tags( $loose ) ) ) {
			$out[] = array( 'p', '<p>' . trim( $loose ) . '</p>' );
		}
		$loose = '';
	};
	$walk = function ( $n ) use ( &$walk, &$out, &$loose, &$anchor, &$deeper, $flush, $inline, $blocks ) {
		$cls    = ' ' . $n->getAttribute( 'class' ) . ' ';
		$id     = preg_replace( '/[^\w-]/', '', $n->getAttribute( 'id' ) );
		$anchor = $id && 'main' !== $id ? $id : $anchor;
		$step   = false !== strpos( $cls, ' when ' ) ? 1 : 0; // Checklist columns sit under the name of the equipment.
		$deeper += $step;
		foreach ( $n->childNodes as $c ) {
			$t = strtolower( $c->nodeName );
			if ( preg_match( '/^h[1-6]$/', $t ) ) {
				$flush();
				$h = trim( wp_strip_all_tags( $inline( $c ) ) );
				if ( '' !== $h ) {
					$out[]  = array( 'h' . min( 6, (int) $t[1] + $deeper ), $h, $anchor );
					$anchor = '';
				}
			} elseif ( 'details' === $t ) {
				$flush();
				$before = $out;
				$out    = array();
				$sum    = '';
				foreach ( iterator_to_array( $c->childNodes ) as $k ) {
					if ( 'summary' === strtolower( $k->nodeName ) ) {
						$sum = trim( str_replace( '<small>', ' <small>', $inline( $k ) ) );
						$c->removeChild( $k );
					}
				}
				$keep   = $anchor;
				$walk( $c );
				$flush();
				$anchor = $keep;
				$in     = '';
				foreach ( $out as $b ) {
					$in .= preg_match( '/^h[1-6]$/', $b[0] ) ? "<p><strong>$b[1]</strong></p>" : $b[1];
				}
				$out    = $before;
				$did    = preg_replace( '/[^\w-]/', '', $c->getAttribute( 'id' ) );
				$out[]  = array( 'details', '<details' . ( $did ? ' id="' . $did . '"' : '' ) . '><summary>' . $sum . '</summary>' . $in . '</details>' );
			} elseif ( in_array( $t, $blocks, true ) ) {
				$flush();
				$in = '';
				foreach ( $c->childNodes as $k ) {
					$in .= $inline( $k );
				}
				$in = str_replace( '</a><a ', '</a><br><a ', $in );
				if ( '' !== trim( wp_strip_all_tags( $in, true ) ) || false !== strpos( $in, '<img' ) ) {
					$out[] = array( $t, "<$t>" . trim( $in ) . "</$t>" );
				}
			} elseif ( 'img' === $t ) {
				$flush();
				$i = $inline( $c );
				if ( $i ) {
					$out[] = array( 'img', $i );
				}
			} elseif ( in_array( $t, array( 'div', 'section', 'article', 'header', 'main', 'aside', 'span', 'a' ), true ) && $c->getElementsByTagName( '*' )->length ) {
				if ( in_array( $t, array( 'span', 'a' ), true ) && ! $c->getElementsByTagName( 'img' )->length ) {
					$loose .= $inline( $c );
				} else {
					$walk( $c );
				}
			} else {
				$loose .= $inline( $c );
				if ( 'div' === $t ) {
					$flush();
				}
			}
		}
		if ( 'div' === strtolower( $n->nodeName ) ) {
			$flush();
		}
		$deeper -= $step;
	};
	$walk( $root );
	$flush();
	$text = '';
	foreach ( $out as $b ) {
		$text .= $b[1];
	}
	if ( strlen( wp_strip_all_tags( $text ) ) < 200 || false !== strpos( $text, '[et_pb_' ) ) {
		return ''; // Not a readable article. Keep the last good copy instead.
	}
	$before = mb_strlen( wp_strip_all_tags( $text ) );
	$isH    = function ( $b ) {
		return preg_match( '/^h[1-6]$/', $b[0] );
	};
	$out  = array_values( array_filter( array_map( function ( $b ) use ( $isH ) {
		if ( $isH( $b ) ) {
			return array( $b[0], wlrs_blog_neutral( $b[1] ), $b[2] );
		}
		if ( 'figure' === $b[0] && wlrs_blog_names( wp_strip_all_tags( $b[1] ) ) ) {
			return array( 'p', '' );
		}
		$b[1] = preg_replace_callback( '~<(p|li)>((?:(?!<(?:p|li|ul|ol|img)>|<img).)*?)</\\1>~su', function ( $m ) {
			$t = wlrs_blog_neutral( $m[2] );
			return '' === trim( $t ) ? '' : "<$m[1]>$t</$m[1]>";
		}, $b[1] );
		return $b;
	}, $out ), function ( $b ) {
		return '' !== trim( wp_strip_all_tags( $b[1] ) ) || false !== strpos( $b[1], '<img' );
	} ) );
	$after = 0;
	foreach ( $out as $b ) {
		$after += mb_strlen( wp_strip_all_tags( $b[1] ) );
	}
	$GLOBALS['wlrs_blog_left'] = $after / max( 1, $before );
	$html = '';
	$n    = count( $out );
	// Headings and pictures at the very end only introduced a button or contact line that is no longer there.
	while ( $n && ( $isH( $out[ $n - 1 ] ) || 'img' === $out[ $n - 1 ][0] ) ) {
		--$n;
	}
	for ( $i = 0; $i < $n; $i++ ) {
		list( $t, $h ) = $out[ $i ];
		$id            = empty( $out[ $i ][2] ) ? '' : ' id="' . $out[ $i ][2] . '"';
		if ( $isH( $out[ $i ] ) ) {
			if ( 'h1' === $t || ( $i + 1 < $n && $isH( $out[ $i + 1 ] ) && $out[ $i + 1 ][0] < $t ) ) {
				continue; // The title is shown separately, and small lines above a bigger heading are decoration.
			}
			$t     = 'h' . min( 4, max( 2, (int) $t[1] ) );
			$html .= "<$t$id>$h</$t>\n";
		} else {
			$html .= $h . "\n";
		}
	}
	return $html;
}
/** Finds or makes the article that follows a blog post. */
function wlrs_blog_article( $post, $state = 'off' ) {
	$have = get_posts( array( 'post_type' => 'wlrs_tpl', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wlrs_from', 'meta_value' => $post->ID ) ); // phpcs:ignore
	if ( $have ) {
		return (int) $have[0];
	}
	$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
	$id    = wlrs_tpl_save( 0, $title, array( 'slug' => $post->post_name, 'place' => 'home', 'auto' => '', 'about' => '', 'home' => '', 'article' => $state, 'from' => $post->ID, 'ver' => '', 'held' => '', 'sections' => array( array( 'id' => 's1', 'type' => 'html', 'set' => array( 'heading' => $title, 'html' => '' ), 'on' => '1', 'lock' => '1' ) ) ) );
	update_post_meta( $id, '_wlrs_from', $post->ID );
	return $id;
}
/** Reads the post again when it changed. Keeps the last good text if that fails. Returns false then. */
function wlrs_blog_read( $id, $new = false ) {
	$t    = wlrs_tpl( $id );
	$post = $t && $t->from ? get_post( $t->from ) : null;
	if ( ! $post || 'publish' !== $post->post_status || 'own' === $t->ver ) {
		return true;
	}
	$ver = WLRS_VER . '|' . $post->post_modified_gmt . '|' . md5( implode( '|', wlrs_words() ) );
	if ( $ver === $t->ver ) {
		return true;
	}
	$res  = wp_remote_get( add_query_arg( 'wlrs_copy', time(), get_permalink( $post ) ), array( 'timeout' => 15 ) );
	$html = 200 === wp_remote_retrieve_response_code( $res ) ? trim( wlrs_kses( wlrs_blog_plain( wp_remote_retrieve_body( $res ) ) ) ) : '';
	if ( '' === $html ) {
		return false;
	}
	$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
	$held  = wlrs_blog_names( $title ) || wlrs_blog_names( wp_strip_all_tags( $html ) ) || $GLOBALS['wlrs_blog_left'] < 0.7;
	$t->sections[0]['set'] = array( 'heading' => $title, 'html' => $html );
	$t->ver                = $ver;
	$t->held               = $held ? '1' : '';
	if ( $held && $new ) { // A new post that is largely about the owner waits for a decision.
		$t->article = 'off';
	}
	wlrs_tpl_save( $t->id, $title, wlrs_tpl_meta( $t ), $t->rank );
	return true;
}
function wlrs_blog_posts() {
	return get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 300 ) );
}
/** Lists every post, and reads those that resellers get. $max keeps one page load short. */
function wlrs_blog_sync( $max = 5 ) {
	foreach ( wlrs_opt( 'blog' ) ? wlrs_blog_posts() : array() as $p ) {
		wlrs_blog_article( $p );
	}
	$bad = 0;
	foreach ( wlrs_articles() as $t ) {
		if ( $t->from && 'off' !== $t->article && $max > 0 ) {
			$was  = $t->ver;
			$bad += wlrs_blog_read( $t->id ) ? 0 : 1;
			$max -= wlrs_tpl( $t->id )->ver !== $was ? 1 : 0;
		}
	}
	return $bad;
}
/** A post was published or changed: read it a moment later, once it is public. */
add_action( 'wp_after_insert_post', function ( $id, $post, $update, $before ) {
	if ( 'post' !== $post->post_type || 'publish' !== $post->post_status || ! wlrs_opt( 'blog' ) ) {
		return;
	}
	$new = ! $before || 'publish' !== $before->post_status;
	$to  = wlrs_blog_article( $post, $new ? wlrs_opt( 'blog_new' ) : 'off' );
	if ( 'off' !== wlrs_tpl( $to )->article ) {
		wp_schedule_single_event( time() + 5, 'wlrs_blog_read', array( $to, $new ) );
	}
}, 10, 4 );
add_action( 'wlrs_blog_read', 'wlrs_blog_read', 10, 2 );

/* ---------- The owner's screen ---------- */

function wlrs_owner_articles( $me, $id, $in ) {
	if ( '' !== $id ) {
		wlrs_owner_tpls( $me, $id, $in, true );
	}
	if ( $in ) {
		$on = empty( $in['blog'] ) ? '' : '1';
		wlrs_opt_set( array( 'blog' => $on, 'blog_new' => 'off' === ( $in['blog_new'] ?? '' ) ? 'off' : ( 'pick' === ( $in['blog_new'] ?? '' ) ? 'pick' : 'all' ) ) );
		foreach ( is_array( $in['st'] ?? '' ) ? $in['st'] : array() as $k => $to ) {
			$t = wlrs_tpl( (int) $k );
			if ( $t && $t->article && is_string( $to ) && isset( wlrs_article_states()[ $to ] ) && $to !== $t->article ) {
				$t->article = $to;
				wlrs_tpl_save( $t->id, $t->title, wlrs_tpl_meta( $t ), $t->rank );
			}
		}
		if ( ! wlrs_blog_sync() ) {
			wlrs_go( wlrs_owner_url( 'articles', array( 'ok' => 'saved' ) ) );
		}
		$GLOBALS['wlrs_bad'] = __( 'One or more posts could not be read, so resellers don\'t get them yet. Open the post to check that everyone can see it, then save again.', 'resellerfront' );
	}
	$o = wlrs_h1( __( 'Articles', 'resellerfront' ), wlrs_a( wlrs_owner_url( 'articles/new' ), __( 'Write an article', 'resellerfront' ), 'b main' ) ) . '<p>' . esc_html__( 'Choose where each article goes. A reseller starts with the ones for every website, and can switch to all articles or leave some out.', 'resellerfront' ) . '</p><form method="post" class="box">' . wlrs_key( $me ) . '<ul class="list artlist">';
	foreach ( wlrs_articles() as $t ) {
		$note = $t->from ? ( 'own' === $t->ver ? __( 'From the blog, changed here', 'resellerfront' ) : __( 'From the blog', 'resellerfront' ) ) : __( 'Written here', 'resellerfront' );
		$note = 'off' !== $t->article && ! wlrs_article_ready( $t ) ? __( 'Could not be read yet', 'resellerfront' ) : $note;
		$o   .= '<li><div><b>' . ( wlrs_article_ready( $t ) ? '<a href="' . esc_url( wlrs_owner_url( 'articles/' . $t->id ) ) . '">' . esc_html( $t->title ) . '</a>' : esc_html( $t->title ) ) . '</b><span>' . esc_html( mysql2date( get_option( 'date_format' ), $t->date ) . ' · ' . $note ) . '</span>' . ( $t->held ? '<span class="tag wait">' . esc_html__( 'Much of it was about your business. Read it before you share it.', 'resellerfront' ) . '</span>' : '' ) . '</div><select name="st[' . $t->id . ']" aria-label="' . esc_attr( sprintf( /* translators: %s: article title */ __( 'Where "%s" goes', 'resellerfront' ), $t->title ) ) . '">';
		foreach ( wlrs_article_states() as $k => $l ) {
			$o .= '<option value="' . $k . '"' . selected( $t->article, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$o .= '</select></li>';
	}
	$o .= '</ul><h2>' . esc_html__( 'Your blog', 'resellerfront' ) . '</h2>' . wlrs_in( __( 'Offer the posts of this website\'s blog', 'resellerfront' ), 'blog', wlrs_opt( 'blog' ), 'tick', __( 'Resellers get the text and pictures without your design. Sentences that name your business are left out, and later changes to a post follow by themselves.', 'resellerfront' ) ) . wlrs_in( __( 'New posts go to', 'resellerfront' ), 'blog_new', wlrs_opt( 'blog_new' ), 'pick', __( 'A new post that is largely about your business waits for you either way.', 'resellerfront' ), array( 'all' => wlrs_article_states()['all'], 'pick' => wlrs_article_states()['pick'], 'off' => __( 'Nowhere until I choose', 'resellerfront' ) ) );
	wlrs_ui( $me, __( 'Articles', 'resellerfront' ), $o . '<p class="end">' . wlrs_save_btn() . '</p></form>', 'articles' );
}

/* ---------- The reseller's screen, which the owner also has for each website ---------- */

function wlrs_screen_articles( $me, $s ) {
	$list = wlrs_site_articles( $s );
	$o    = $me->owner ? '' : wlrs_h1( __( 'Articles', 'resellerfront' ), wlrs_open_btn( $s ) );
	$o   .= '<form method="post" class="box">' . wlrs_key( $me ) . '<fieldset class="choices"><legend>' . esc_html__( 'Which articles does the website show?', 'resellerfront' ) . '</legend>';
	foreach ( array( '' => array( __( 'The selection', 'resellerfront' ), __( 'Chosen for every reseller. Changes to the selection follow by themselves.', 'resellerfront' ) ), 'all' => array( __( 'All articles', 'resellerfront' ), __( 'Everything on offer, and each new article as soon as it is published.', 'resellerfront' ) ), 'none' => array( __( 'None', 'resellerfront' ), __( 'Only pages and articles that are written for this website.', 'resellerfront' ) ) ) as $k => $t ) {
		$o .= '<label><input type="radio" name="blog" value="' . $k . '"' . checked( $s->blog, $k, false ) . '><b>' . esc_html( $t[0] ) . '</b><span>' . esc_html( $t[1] ) . '</span></label>';
	}
	$o .= '</fieldset>';
	if ( $list && 'none' !== $s->blog ) {
		$o .= '<fieldset class="f"><legend>' . esc_html__( 'Add one or leave one out', 'resellerfront' ) . '</legend>';
		foreach ( $list as $t ) {
			$o .= '<div class="tick"><label><input type="checkbox" name="art[]" value="' . $t->id . '"' . checked( $t->on, true, false ) . '> ' . esc_html( $t->title ) . '</label></div>';
		}
		$o .= '</fieldset>';
	}
	return $o . '<p class="end">' . wlrs_save_btn() . '</p></form><form method="post" class="box" action="' . esc_url( wlrs_at( $me, $s, 'pages' ) ) . '">' . wlrs_key( $me, 'own' ) . '<h2>' . esc_html__( 'Your own articles', 'resellerfront' ) . '</h2><p>' . esc_html__( 'Write one, and it shows in the same list on the website. You find it later under Pages.', 'resellerfront' ) . '</p><p><button class="b" name="place" value="home">' . esc_html__( 'Write an article', 'resellerfront' ) . '</button></p></form>';
}

/* ---------- Pages that resellers write themselves ---------- */

/** All of them, for the owner: website, page. The last changed first. */
function wlrs_own_pages() {
	$out = array();
	foreach ( wlrs_sites() as $s ) {
		foreach ( $s->pages as $pg ) {
			empty( $pg['own'] ) || $out[] = array( $s, $pg );
		}
	}
	usort( $out, function ( $a, $b ) {
		return ( $b[1]['at'] ?? 0 ) <=> ( $a[1]['at'] ?? 0 );
	} );
	return $out;
}
function wlrs_own_box( $me ) {
	$o = '';
	foreach ( wlrs_own_pages() as $x ) {
		list( $s, $pg ) = $x;
		$name = $pg['title'];
		$by   = array_filter( array( $s->name, empty( $pg['at'] ) ? '' : wp_date( get_option( 'date_format' ), $pg['at'] ) ) );
		$o   .= '<li><div><b><a href="' . esc_url( wlrs_owner_url( 'sites/' . $s->id . '/page/' . $pg['id'] ) ) . '">' . esc_html( $name ) . '</a></b><span>' . esc_html( implode( ' · ', $by ) ) . '</span></div><form method="post" class="acts" action="' . esc_url( wlrs_owner_url( 'pages' ) ) . '">' . wlrs_key( $me ) . '<input type="hidden" name="own" value="' . $s->id . '-' . esc_attr( $pg['id'] ) . '">' . ( empty( $pg['block'] ) ? ( $s->live ? wlrs_a( wlrs_url( $s, $pg['slug'] ), __( 'Open', 'resellerfront' ), 'b', ' target="_blank" rel="noopener"' ) : '' ) . '<button class="b" name="do" value="block" aria-label="' . esc_attr( sprintf( /* translators: %s: page title */ __( 'Unpublish %s', 'resellerfront' ), $name ) ) . '">' . esc_html__( 'Unpublish', 'resellerfront' ) . '</button>' : '<span class="tag off">' . esc_html__( 'Unpublished', 'resellerfront' ) . '</span><button class="b" name="do" value="unblock">' . esc_html__( 'Publish again', 'resellerfront' ) . '</button>' ) . '</form></li>';
	}
	return $o ? '<h2>' . esc_html__( 'Written by resellers', 'resellerfront' ) . '</h2><p>' . esc_html__( 'Pages and articles that resellers wrote themselves. After you unpublish one, only you can publish it again.', 'resellerfront' ) . '</p><ul class="list">' . $o . '</ul>' : '';
}
function wlrs_own_block( $what, $off ) {
	$x = explode( '-', $what, 2 );
	$s = wlrs_site( (int) $x[0] );
	$n = $s ? wlrs_page_at( $s, $x[1] ?? '' ) : null;
	if ( null !== $n && ! empty( $s->pages[ $n ]['own'] ) ) {
		$s->pages[ $n ]['block'] = $off ? 1 : 0;
		wlrs_site_save( $s );
	}
}
