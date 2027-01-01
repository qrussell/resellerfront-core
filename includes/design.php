<?php
/**
 * The design of a website: ready-made designs, colors, lettering and styles. Every choice is a word from a fixed list or a color,
 * and the colors that carry text are worked out here, so that any combination stays readable.
 */
defined( 'ABSPATH' ) || exit;

/** Banner styles. */
function wlrs_looks() {
	return array(
		'color'  => __( 'Color', 'resellerfront' ),
		'light'  => __( 'Plain', 'resellerfront' ),
		'center' => __( 'Centered', 'resellerfront' ),
		'panel'  => __( 'Color panel', 'resellerfront' ),
		'split'  => __( 'Picture beside the text', 'resellerfront' ),
		'photo'  => __( 'Text on a picture', 'resellerfront' ),
	);
}
/** Lettering as key => name, heading font, text font, heading weight, heading letter spacing. The files are in assets/fonts, so no website asks another company's server for them. */
function wlrs_fonts() {
	return array(
		'modern'  => array( __( 'Modern', 'resellerfront' ), 'plus-jakarta-sans', 'plus-jakarta-sans', 700, '-.025em' ),
		'neutral' => array( __( 'Neutral', 'resellerfront' ), 'inter', 'inter', 650, '-.022em' ),
		'classic' => array( __( 'Traditional', 'resellerfront' ), 'source-serif-4', 'source-sans-3', 600, '-.012em' ),
		'elegant' => array( __( 'Elegant', 'resellerfront' ), 'newsreader', 'figtree', 500, '-.02em' ),
		'round'   => array( __( 'Rounded', 'resellerfront' ), 'nunito', 'nunito', 800, '-.012em' ),
		'narrow'  => array( __( 'Industrial', 'resellerfront' ), 'sofia-sans-condensed', 'sofia-sans', 800, '0' ),
		'tech'    => array( __( 'Technical', 'resellerfront' ), 'space-grotesk', 'inter', 600, '-.03em' ),
		'strong'  => array( __( 'Strong', 'resellerfront' ), 'archivo', 'archivo', 800, '-.025em' ),
	);
}
function wlrs_font_css( $font ) {
	return "'" . ucwords( str_replace( '-', ' ', $font ) ) . "'," . ( in_array( $font, array( 'source-serif-4', 'newsreader' ), true ) ? 'Georgia,serif' : 'system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif' );
}
/** Full addresses, because a style sheet on a reseller's own address could not find the files next to it. */
function wlrs_font_faces( $fonts ) {
	$o = '';
	foreach ( array_unique( $fonts ) as $f ) {
		foreach ( array( '-ext' => 'U+100-2BA,U+2BD-2C5,U+2C7-2CC,U+2CE-2D7,U+2DD-2FF,U+304,U+308,U+329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF', '' => 'U+0-FF,U+131,U+152-153,U+2BB-2BC,U+2C6,U+2DA,U+2DC,U+304,U+308,U+329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD' ) as $part => $range ) {
			$o .= "@font-face{font-family:'" . ucwords( str_replace( '-', ' ', $f ) ) . "';font-weight:200 900;font-display:swap;src:url(\"" . esc_url( wlrs_asset( 'fonts/' . $f . $part . '.woff2' ) ) . "\") format('woff2');unicode-range:$range}";
		}
	}
	return $o;
}
/** Pairs of colors that go well together: name, main color, color at the bottom. */
function wlrs_palettes() {
	return array(
		array( __( 'Evergreen', 'resellerfront' ), '#1f5f5b', '#17211f' ),
		array( __( 'Ocean', 'resellerfront' ), '#0b5c8a', '#0c2433' ),
		array( __( 'Sky', 'resellerfront' ), '#0a78d1', '#10243a' ),
		array( __( 'Indigo', 'resellerfront' ), '#3f3ccf', '#17163b' ),
		array( __( 'Plum', 'resellerfront' ), '#6f2b73', '#25122b' ),
		array( __( 'Cherry', 'resellerfront' ), '#c4122f', '#201e22' ),
		array( __( 'Brick', 'resellerfront' ), '#a8401f', '#2b1b17' ),
		array( __( 'Coral', 'resellerfront' ), '#f0644b', '#2b2540' ),
		array( __( 'Amber', 'resellerfront' ), '#f2b705', '#1d1d1b' ),
		array( __( 'Lime', 'resellerfront' ), '#b4dc2d', '#14201c' ),
		array( __( 'Moss', 'resellerfront' ), '#56731f', '#20271a' ),
		array( __( 'Graphite', 'resellerfront' ), '#2b3036', '#14171a' ),
	);
}
/** The other choices: key => label, choices. The first choice is the standard one. */
function wlrs_styles() {
	return array(
		'tone'  => array( __( 'Background', 'resellerfront' ), array( 'white' => __( 'White', 'resellerfront' ), 'tint' => __( 'Tinted', 'resellerfront' ), 'dark' => __( 'Dark', 'resellerfront' ) ) ),
		'head'  => array( __( 'Top of the page', 'resellerfront' ), array( 'simple' => __( 'Simple', 'resellerfront' ), 'center' => __( 'Centered', 'resellerfront' ), 'color' => __( 'Colored', 'resellerfront' ) ) ),
		'deco'  => array( __( 'Banner pattern', 'resellerfront' ), array( 'none' => __( 'None', 'resellerfront' ), 'circles' => __( 'Circles', 'resellerfront' ), 'dots' => __( 'Dots', 'resellerfront' ), 'stripes' => __( 'Stripes', 'resellerfront' ) ) ),
		'round' => array( __( 'Corners', 'resellerfront' ), array( 'soft' => __( 'Soft', 'resellerfront' ), 'square' => __( 'Square', 'resellerfront' ), 'round' => __( 'Round', 'resellerfront' ) ) ),
		'btns'  => array( __( 'Buttons', 'resellerfront' ), array( 'solid' => __( 'Filled', 'resellerfront' ), 'arrow' => __( 'With an arrow', 'resellerfront' ), 'outline' => __( 'Outlined', 'resellerfront' ), 'raised' => __( 'Raised', 'resellerfront' ) ) ),
		'boxes' => array( __( 'Steps, links and lists', 'resellerfront' ), array( 'lines' => __( 'Lines', 'resellerfront' ), 'boxes' => __( 'Boxes', 'resellerfront' ), 'filled' => __( 'Shaded', 'resellerfront' ) ) ),
		'rows'  => array( __( 'Between sections', 'resellerfront' ), array( 'line' => __( 'A line', 'resellerfront' ), 'bands' => __( 'Changing background', 'resellerfront' ), 'none' => __( 'Only space', 'resellerfront' ) ) ),
		'air'   => array( __( 'Spacing', 'resellerfront' ), array( 'normal' => __( 'Normal', 'resellerfront' ), 'tight' => __( 'Compact', 'resellerfront' ), 'wide' => __( 'Generous', 'resellerfront' ) ) ),
	);
}
/** Whole designs to start from. A picture banner falls back to color until there is a picture. */
function wlrs_presets() {
	$k   = array( 'color', 'color2', 'font', 'look', 'tone', 'head', 'deco', 'round', 'btns', 'boxes', 'rows', 'air' );
	$out = array();
	foreach ( array(
		'clear'    => array( __( 'Clear', 'resellerfront' ), '#1f5f5b', '#17211f', 'modern', 'color', 'white', 'simple', 'circles', 'soft', 'solid', 'boxes', 'bands', 'normal' ),
		'workshop' => array( __( 'Workshop', 'resellerfront' ), '#f2b705', '#1d1d1b', 'narrow', 'color', 'white', 'color', 'stripes', 'square', 'arrow', 'lines', 'bands', 'normal' ),
		'studio'   => array( __( 'Studio', 'resellerfront' ), '#3f3ccf', '#17163b', 'tech', 'panel', 'white', 'simple', 'dots', 'round', 'solid', 'filled', 'none', 'wide' ),
		'heritage' => array( __( 'Heritage', 'resellerfront' ), '#a8401f', '#2b1b17', 'classic', 'center', 'tint', 'center', 'none', 'square', 'outline', 'lines', 'line', 'wide' ),
		'friendly' => array( __( 'Friendly', 'resellerfront' ), '#f0644b', '#2b2540', 'round', 'panel', 'tint', 'simple', 'circles', 'round', 'raised', 'boxes', 'none', 'normal' ),
		'night'    => array( __( 'Night', 'resellerfront' ), '#b4dc2d', '#14201c', 'neutral', 'light', 'dark', 'simple', 'dots', 'soft', 'arrow', 'filled', 'none', 'normal' ),
		'boutique' => array( __( 'Boutique', 'resellerfront' ), '#6f2b73', '#25122b', 'elegant', 'center', 'white', 'center', 'circles', 'soft', 'outline', 'lines', 'none', 'wide' ),
		'direct'   => array( __( 'Direct', 'resellerfront' ), '#0a78d1', '#10243a', 'strong', 'light', 'white', 'color', 'stripes', 'soft', 'raised', 'boxes', 'bands', 'tight' ),
	) as $id => $v ) {
		$out[ $id ] = array( 'name' => array_shift( $v ), 'set' => array_combine( $k, $v ) );
	}
	return $out;
}
/** Takes the design's fields from a form. What isn't on the lists stays as it was. */
function wlrs_design_set( $s, $in ) {
	$lists = array( 'look' => wlrs_looks(), 'font' => wlrs_fonts() ) + array_map( function ( $x ) {
		return $x[1];
	}, wlrs_styles() );
	foreach ( $lists as $k => $list ) {
		$v = $in[ $k ] ?? '';
		if ( is_string( $v ) && isset( $list[ $v ] ) ) {
			$s->$k = $v;
		}
	}
	$s->color  = wlrs_hex( $in['color'] ?? '', $s->color );
	$s->color2 = wlrs_hex( $in['color2'] ?? '', $s->color2 );
	return $s;
}

/* ---------- Colors that can be read ---------- */

/** How light a color is, from 0 to 1. */
function wlrs_light( $hex ) {
	$l = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
		$c  = hexdec( substr( $hex, 1 + 2 * $i, 2 ) ) / 255;
		$l += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
	}
	return $l;
}
/** Contrast between two colors, from 1 to 21. Text needs 4.5. */
function wlrs_ratio( $a, $b ) {
	$a = wlrs_light( $a );
	$b = wlrs_light( $b );
	return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
}
/** Black, near black or white, whichever is easier to read on this color. */
function wlrs_ink( $hex ) {
	$dark = wlrs_ratio( $hex, '#111111' );
	$w    = wlrs_ratio( $hex, '#ffffff' );
	return max( $dark, $w ) < 4.6 ? ( $w > 4.5 ? '#ffffff' : '#000000' ) : ( $dark >= $w ? '#111111' : '#ffffff' );
}
/** $part of the first color in the second. */
function wlrs_mix( $a, $b, $part ) {
	$o = '#';
	for ( $i = 1; $i < 7; $i += 2 ) {
		$o .= sprintf( '%02x', (int) round( hexdec( substr( $a, $i, 2 ) ) * $part + hexdec( substr( $b, $i, 2 ) ) * ( 1 - $part ) ) );
	}
	return $o;
}
/** Moves a color toward black or white until it stands out enough on every one of the backgrounds. */
function wlrs_against( $hex, $grounds, $min ) {
	$to = wlrs_light( $grounds[0] ) > 0.18 ? '#000000' : '#ffffff';
	for ( $n = 0; $n <= 25; $n++ ) {
		$try = wlrs_mix( $to, $hex, $n / 25 );
		$low = min( array_map( function ( $g ) use ( $try ) {
			return wlrs_ratio( $try, $g );
		}, $grounds ) );
		if ( $low >= $min ) {
			return $try;
		}
	}
	return $to;
}
/** Every color of the page by its name in site.css. */
function wlrs_colors( $s ) {
	$b = $s->color;
	$d = $s->color2;
	if ( 'dark' === $s->tone ) {
		$deep = $d;
		for ( $n = 0; wlrs_light( $deep ) > 0.012 && $n < 40; $n++ ) { // A light second color still has to give a dark page.
			$deep = wlrs_mix( '#000000', $deep, 0.12 );
		}
		$c = array( 'bg' => $deep, 'panel' => wlrs_mix( '#ffffff', $deep, 0.05 ), 'card' => wlrs_mix( '#ffffff', $deep, 0.09 ), 'field' => wlrs_mix( '#000000', $deep, 0.25 ), 'ink' => '#f4f6f6', 'line' => wlrs_mix( '#ffffff', $deep, 0.2 ), 'red' => '#ff9d92', 'redbg' => wlrs_mix( '#ff5a4a', $deep, 0.16 ) );
	} else {
		$tint = 'tint' === $s->tone;
		$c    = array( 'bg' => $tint ? wlrs_mix( $b, '#fffefb', 0.07 ) : '#ffffff', 'panel' => $tint ? wlrs_mix( $b, '#fffefb', 0.14 ) : wlrs_mix( $b, '#f7f8f8', 0.045 ), 'card' => '#ffffff', 'field' => '#ffffff', 'ink' => wlrs_mix( $d, '#15181a', 0.25 ), 'line' => wlrs_mix( $d, '#ffffff', 0.17 ), 'red' => '#a3261b', 'redbg' => '#fdf3f2' );
		$c['ink'] = wlrs_against( $c['ink'], array( $c['panel'], $c['bg'] ), 11 );
	}
	$on    = array( $c['bg'], $c['panel'], $c['card'], $c['field'] );
	$first = 'dark' === $s->tone ? $c['card'] : $c['panel'];
	usort( $on, function ( $x, $y ) use ( $first ) {
		return ( $y === $first ) <=> ( $x === $first );
	} );
	$c['soft'] = wlrs_against( wlrs_mix( $c['ink'], $c['bg'], 0.66 ), $on, 4.6 );
	$c['mark'] = wlrs_against( $b, $on, 4.6 );
	$c['edge'] = wlrs_against( wlrs_mix( $c['ink'], $c['bg'], 0.45 ), $on, 3.05 );
	// A main color that nearly equals the background gets a shade that can be seen.
	$c['brand'] = wlrs_against( $b, $on, 1.45 );
	$c['on']    = wlrs_ink( $c['brand'] );
	$c['away']  = '#ffffff' === $c['on'] ? '0 0 0' : '255 255 255'; // For patterns under text: away from the text's color.
	$c['foot']  = 'dark' === $s->tone ? wlrs_mix( '#000000', $c['bg'], 0.35 ) : $d;
	$c['onfoot'] = wlrs_ink( $c['foot'] );
	$c['bar']    = $d;
	$c['onbar']  = wlrs_ink( $d );
	$c['barbtn'] = wlrs_against( $b, array( $d ), 1.6 );
	$c['onbarbtn'] = wlrs_ink( $c['barbtn'] );
	return $c;
}
/** What the page's head needs for this design. */
function wlrs_design_css( $s ) {
	$f = wlrs_fonts()[ $s->font ] ?? wlrs_fonts()['modern'];
	$o = wlrs_font_faces( array( $f[1], $f[2] ) ) . ':root{color-scheme:' . ( 'dark' === $s->tone ? 'dark' : 'light' );
	foreach ( wlrs_colors( $s ) as $k => $v ) {
		$o .= ";--$k:$v";
	}
	return $o . ';--fh:' . wlrs_font_css( $f[1] ) . ';--ft:' . wlrs_font_css( $f[2] ) . ';--wh:' . $f[3] . ';--sh:' . $f[4] . '}';
}
function wlrs_design_class( $s ) {
	$o = 'f-' . $s->font;
	foreach ( wlrs_styles() as $k => $x ) {
		$o .= " $k-" . ( isset( $x[1][ $s->$k ] ) ? $s->$k : key( $x[1] ) );
	}
	$d = wlrs_light( 'color' === $s->head ? $s->color2 : ( 'dark' === $s->tone ? '#000000' : '#ffffff' ) ) < 0.18;
	if ( $d ) {
		return $o . ' logoplate'; // Most logos are made for white.
	}
	$c = wlrs_colors( $s );
	$t = 'color' === $s->head ? $c['bar'] : $c['bg'];
	return $o . ( '#ffffff' !== $t && wlrs_light( $t ) > 0.6 ? ' logoblend' : '' ); // On a pale color, the white behind a logo takes that color.
}

/* ---------- The screen in both portals ---------- */

/** Choices side by side, each with a small drawing. */
function wlrs_tiles( $label, $name, $value, $list, $draw ) {
	$o = '<fieldset class="tiles t-' . esc_attr( $name ) . '"><legend>' . esc_html( $label ) . '</legend>';
	foreach ( $list as $k => $t ) {
		$o .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $value, (string) $k, false ) . '>' . $draw( $k ) . '<span>' . esc_html( $t ) . '</span></label>';
	}
	return $o . '</fieldset>';
}
function wlrs_screen_design( $me, $s ) {
	$fonts = wlrs_fonts();
	$draw  = function ( $name ) {
		return function ( $k ) use ( $name ) {
			return '<i class="d d-' . esc_attr( $name . ' ' . $name . '-' . $k ) . '" aria-hidden="true"><i></i><i></i><i></i></i>';
		};
	};
	$o = '<style>' . wlrs_font_faces( array_column( $fonts, 1 ) ) . '</style><form method="post" class="cols" data-live>' . wlrs_key( $me ) . '<div>' . ( $me->owner ? '' : wlrs_h1( __( 'Design', 'resellerfront' ), wlrs_open_btn( $s ) . wlrs_save_btn() ) );
	$o .= '<div class="box"><h2>' . esc_html__( 'Start from a ready-made design', 'resellerfront' ) . '</h2><p class="soft">' . esc_html__( 'This changes the look, never your words or pictures. Nothing changes on your website until you save.', 'resellerfront' ) . '</p><div class="presets">';
	foreach ( wlrs_presets() as $p ) {
		$x  = (object) ( $p['set'] + (array) $s );
		$c  = wlrs_colors( $x );
		$f  = $fonts[ $x->font ];
		$h  = in_array( $x->look, array( 'color', 'panel' ), true );
		$r  = array( 'soft' => '4px', 'square' => '0', 'round' => '12px' )[ $x->round ];
		$o .= '<button type="button" data-set="' . esc_attr( wp_json_encode( $p['set'] ) ) . '"><span class="mini" aria-hidden="true" style="' . esc_attr( "background:{$c['bg']};color:{$c['ink']};font-family:" . wlrs_font_css( $f[1] ) . ";font-weight:{$f[3]}" ) . '"><i style="' . esc_attr( 'color' === $x->head ? "background:{$c['bar']}" : "border-bottom:1px solid {$c['line']}" ) . '"></i><b style="' . esc_attr( ( $h ? "background:{$c['brand']};color:{$c['on']};" : '' ) . ( 'panel' === $x->look ? "margin:6px;border-radius:$r;" : '' ) . ( 'center' === $x->look ? 'text-align:center;' : '' ) ) . '">Aa<em style="' . esc_attr( ( $h ? "background:{$c['on']};" : ( 'outline' === $x->btns ? "border:1.5px solid {$c['mark']};" : "background:{$c['brand']};" ) ) . "border-radius:$r" ) . '"></em></b><s><u style="' . esc_attr( "background:{$c['panel']};border-top:2px solid {$c['brand']}" ) . '"></u><u style="' . esc_attr( "background:{$c['panel']};border-top:2px solid {$c['brand']}" ) . '"></u><u style="' . esc_attr( "background:{$c['panel']};border-top:2px solid {$c['brand']}" ) . '"></u></s></span>' . esc_html( $p['name'] ) . '</button>';
	}
	$o .= '</div></div><div class="box"><h2>' . esc_html__( 'Logo and colors', 'resellerfront' ) . '</h2>' . wlrs_pic( __( 'Logo', 'resellerfront' ), 'logo', $s->logo ) . '<div class="f"><b>' . esc_html__( 'Color sets', 'resellerfront' ) . '</b><div class="pals">';
	foreach ( wlrs_palettes() as $p ) {
		$o .= '<button type="button" data-set="' . esc_attr( wp_json_encode( array( 'color' => $p[1], 'color2' => $p[2] ) ) ) . '"><i style="background:linear-gradient(90deg,' . $p[1] . ' 64%,' . $p[2] . ' 64%)"></i>' . esc_html( $p[0] ) . '</button>';
	}
	$o .= '</div></div><div class="pair">' . wlrs_in( __( 'Main color', 'resellerfront' ), 'color', $s->color, 'color' ) . wlrs_in( __( 'Second color', 'resellerfront' ), 'color2', $s->color2, 'color', __( 'Used at the bottom and in a colored top.', 'resellerfront' ) ) . '</div>';
	$styles = wlrs_styles();
	$tiles  = function ( $k ) use ( $styles, $s, $draw ) {
		return wlrs_tiles( $styles[ $k ][0], $k, $s->$k, $styles[ $k ][1], $draw( $k ) );
	};
	$o .= $tiles( 'tone' ) . '<p class="soft">' . esc_html__( 'Text always gets a color that can be read on what is behind it, whatever you choose.', 'resellerfront' ) . '</p></div>';
	$o .= '<div class="box"><h2>' . esc_html__( 'Lettering', 'resellerfront' ) . '</h2>' . wlrs_tiles( __( 'Font', 'resellerfront' ), 'font', isset( $fonts[ $s->font ] ) ? $s->font : 'modern', wp_list_pluck( $fonts, 0 ), function ( $k ) use ( $fonts ) {
		return '<b aria-hidden="true" style="' . esc_attr( 'font-family:' . wlrs_font_css( $fonts[ $k ][1] ) . ';font-weight:' . $fonts[ $k ][3] . ';letter-spacing:' . $fonts[ $k ][4] ) . '">Ag 123</b>';
	} ) . '</div>';
	$o .= '<div class="box"><h2>' . esc_html__( 'Top and banner', 'resellerfront' ) . '</h2>' . $tiles( 'head' ) . wlrs_tiles( __( 'Banner', 'resellerfront' ), 'look', $s->look, wlrs_looks(), $draw( 'look' ) ) . '<p class="soft">' . esc_html__( 'The last two need a picture, which you add in the banner section of the home page. Without one, the banner is a plain color.', 'resellerfront' ) . '</p>' . $tiles( 'deco' ) . '</div>';
	$o .= '<div class="box"><h2>' . esc_html__( 'Details', 'resellerfront' ) . '</h2>' . $tiles( 'round' ) . $tiles( 'btns' ) . $tiles( 'boxes' ) . $tiles( 'rows' ) . $tiles( 'air' ) . '</div><p class="end stick">' . wlrs_save_btn() . '</p></div>';
	$pages = array();
	foreach ( wlrs_pages( $s ) as $p ) {
		$pages[ $p->id ] = wlrs_fill( $p->title, $s );
	}
	return $o . wlrs_preview_box( $pages ) . '</form>';
}
