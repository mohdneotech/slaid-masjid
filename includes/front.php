<?php
defined( 'ABSPATH' ) || exit;

/*
 * Two ways to show the slides:
 *  1. [slaid_masjid] shortcode (any theme) — the plugin's own lightweight slider.
 *  2. Theme integration — a theme that renders its own hero carousel and reads the `perepat_hero_slides`
 *     filter (e.g. the Perepat theme) gets our slides added to it; `perepat_hero_welcome` / `perepat_hero_interval` honoured.
 * Other plugins (e.g. Borang Program Masjid) add slides through the `masjid_hero_slides` filter.
 */

/** Slide being previewed by staff (?psl_pratonton=ID), any status. */
function psl_preview_id() {
	$id = isset( $_GET['psl_pratonton'] ) && is_scalar( $_GET['psl_pratonton'] ) ? absint( $_GET['psl_pratonton'] ) : 0;
	return ( $id && get_post_type( $id ) === PSL_CPT && current_user_can( PSL_CAP ) ) ? $id : 0;
}

/** Does the active theme render its own hero carousel from our filters? */
function psl_theme_mode() {
	return (bool) apply_filters( 'psl_theme_mode', 'perepat' === get_template() || current_theme_supports( 'masjid-hero-slides' ) );
}

/** Preview target for staff: 'aluan' or 'slaid:ID' (?psl_pratonton=aluan|ID), any status. */
function psl_preview_key() {
	if ( isset( $_GET['psl_pratonton'] ) && 'aluan' === $_GET['psl_pratonton'] && current_user_can( PSL_CAP ) ) { return 'aluan'; }
	$id = psl_preview_id();
	return $id ? 'slaid:' . $id : '';
}

/** Own visible slides keyed 'slaid:ID'. */
function psl_own_slides_keyed() {
	$out = [];
	foreach ( psl_slides() as $id ) { $out[ 'slaid:' . $id ] = psl_render( $id ); }
	return $out;
}

/**
 * Final slide list: keyed slides ('aluan', 'slaid:ID', 'borang:ID') in the saved sequence, staff preview first,
 * unkeyed slides from other plugins after. Our Aluan slide is added once it has been saved and "Papar" is ticked.
 */
function psl_order_map( array $slides ) {
	$keyed = [];
	$other = [];
	foreach ( $slides as $k => $html ) {
		if ( ! is_string( $html ) ) { continue; }
		if ( is_string( $k ) && psl_key( $k ) ) { $keyed[ $k ] = $html; } else { $other[] = $html; }
	}
	if ( psl_aluan_saved() && psl_settings()['aluan'] ) { $keyed['aluan'] = psl_render_aluan(); }
	$pv = psl_preview_key();
	if ( $pv && ! isset( $keyed[ $pv ] ) ) { $keyed[ $pv ] = 'aluan' === $pv ? psl_render_aluan() : psl_render( (int) substr( $pv, 6 ) ); }

	$own   = array_map( fn( $k ) => (int) substr( $k, 6 ), array_filter( array_keys( $keyed ), fn( $k ) => 0 === strpos( $k, 'slaid:' ) ) );
	$forms = array_map( fn( $k ) => (int) substr( $k, 7 ), array_filter( array_keys( $keyed ), fn( $k ) => 0 === strpos( $k, 'borang:' ) ) );
	$order = psl_apply_order( array_values( array_intersect( psl_default_keys( $own, $forms ), array_keys( $keyed ) ) ) );
	if ( $pv ) { $order = array_merge( [ $pv ], array_diff( $order, [ $pv ] ) ); }
	$out = [];
	foreach ( $order as $k ) { $out[ $k ] = $keyed[ $k ]; }
	return array_merge( $out, $other );
}

/** All slides for the stand-alone slider. Other plugins (Borang Program Masjid) add theirs via `masjid_hero_slides`. */
function psl_all_slides_html() {
	return array_values( psl_order_map( array_merge( psl_own_slides_keyed(), (array) apply_filters( 'masjid_hero_slides', [] ) ) ) );
}

// ---- theme integration (Perepat theme 1.5.8+): own slides at 5, Borang at 10, final order at 99.
add_filter( 'perepat_hero_slides', function ( $slides ) { return array_merge( (array) $slides, psl_own_slides_keyed() ); }, 5 );
add_filter( 'perepat_hero_slides', function ( $slides ) { return psl_order_map( (array) $slides ); }, 99 );
// Theme's own welcome slide: replaced by our Aluan once saved; before that the "Papar" setting decides (as in 1.0).
add_filter( 'perepat_hero_welcome', function () { return psl_preview_key() || psl_aluan_saved() ? false : (bool) psl_settings()['aluan']; } );
add_filter( 'perepat_hero_interval', function () { return psl_interval(); } );
function psl_interval() { return max( 3, min( 30, (int) psl_settings()['selang'] ) ) * 1000; }

// ---- assets
function psl_register_assets() {
	if ( wp_style_is( 'psl-front', 'registered' ) ) { return; }
	wp_register_style( 'psl-front', PSL_URL . 'assets/psl-front.css', [], PSL_VER );
	wp_add_inline_style( 'psl-front', psl_color_css() );
	wp_register_script( 'psl-front', PSL_URL . 'assets/psl-front.js', [], PSL_VER, true );
	wp_register_style( 'psl-fontawesome', PSL_FA_URL, [], null );
}
add_action( 'wp_enqueue_scripts', function () {
	psl_register_assets();
	if ( is_front_page() && psl_theme_mode() ) { wp_enqueue_style( 'psl-front' ); }
}, 20 );
function psl_color_css() {
	$s = psl_settings();
	$a = sanitize_hex_color( $s['warna1'] ) ?: '#1d3314';
	$b = sanitize_hex_color( $s['warna2'] ) ?: '#527c3a';
	$c = sanitize_hex_color( $s['aksen'] ) ?: '#8dc642';
	return '.psl-hero{--psl-a:' . $a . ';--psl-b:' . $b . ';--psl-leaf:' . $c . ';}.pb-slide{--pb-leaf:' . $c . ';}';
}
function psl_maybe_fa() {
	$fa = psl_settings()['fontawesome'];
	if ( 'off' === $fa ) { return; }
	if ( 'cdn' === $fa ) { wp_enqueue_style( 'psl-fontawesome' ); return; }
	$st = wp_styles();
	foreach ( array_merge( $st->queue, $st->done ) as $h ) {
		if ( 'psl-fontawesome' !== $h && ! empty( $st->registered[ $h ] ) && preg_match( '/font-?awesome/i', $h . ' ' . (string) $st->registered[ $h ]->src ) ) { return; }
	}
	wp_enqueue_style( 'psl-fontawesome' );
}
add_filter( 'style_loader_tag', function ( $tag, $handle ) {
	return 'psl-fontawesome' === $handle ? str_replace( ' href=', ' integrity="' . PSL_FA_SRI . '" crossorigin="anonymous" href=', $tag ) : $tag;
}, 10, 2 );

// Staff preview must never be cached
add_action( 'template_redirect', function () { if ( psl_preview_key() ) { nocache_headers(); } } );

// ---- stand-alone slider
add_shortcode( 'slaid_masjid', 'psl_shortcode' );
function psl_shortcode( $atts = [] ) {
	$slides = psl_all_slides_html();
	if ( ! $slides ) { return current_user_can( PSL_CAP ) ? '<p class="psl-empty">Tiada slaid dipaparkan. <a href="' . esc_url( admin_url( 'edit.php?post_type=' . PSL_CPT ) ) . '">Tambah slaid</a></p>' : ''; }
	psl_register_assets();
	wp_enqueue_style( 'psl-front' );
	wp_enqueue_script( 'psl-front' );
	if ( did_action( 'wp_enqueue_scripts' ) ) { psl_maybe_fa(); }
	elseif ( ! has_action( 'wp_enqueue_scripts', 'psl_maybe_fa' ) ) { add_action( 'wp_enqueue_scripts', 'psl_maybe_fa', 100 ); }

	$n   = count( $slides );
	$out = '<section class="psl-hero' . ( 1 === $n ? ' psl-single' : '' ) . '" data-psl-interval="' . (int) psl_interval() . '" aria-roledescription="carousel" aria-label="Makluman utama"><div class="psl-hero-in"><div class="psl-track">';
	foreach ( $slides as $i => $html ) {
		$out .= '<div class="psl-item' . ( 0 === $i ? ' is-active' : '' ) . '" role="group" aria-roledescription="slaid" aria-label="' . esc_attr( ( $i + 1 ) . ' daripada ' . $n ) . '"' . ( $i ? ' aria-hidden="true"' : '' ) . '>' . $html . '</div>';
	}
	$out .= '</div>';
	if ( $n > 1 ) {
		$out .= '<div class="psl-nav"><button type="button" class="psl-arrow psl-prev" aria-label="Slaid sebelum"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button><div class="psl-dots">';
		for ( $i = 0; $i < $n; $i++ ) { $out .= '<button type="button" class="psl-dot' . ( 0 === $i ? ' is-active' : '' ) . '" data-psl-to="' . $i . '" aria-label="Slaid ' . ( $i + 1 ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '></button>'; }
		$out .= '</div><button type="button" class="psl-arrow psl-next" aria-label="Slaid seterusnya"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button><button type="button" class="psl-arrow psl-pause" aria-label="Jeda slaid" aria-pressed="false"><i class="fa-solid fa-pause" aria-hidden="true"></i></button></div>';
	}
	return $out . '</div></section>';
}

// ---- slide renderers
function psl_img_tag( $att, $size, $class, $attrs = [] ) {
	return wp_get_attachment_image( (int) $att, $size, false, array_merge( [ 'class' => $class, 'loading' => 'lazy', 'decoding' => 'async' ], $attrs ) );
}

function psl_buttons( $m ) {
	$out = '';
	$tb  = $m['tab_baru'] ? ' target="_blank" rel="noopener"' : '';
	if ( $m['b1_teks'] && $m['b1_url'] ) { $out .= '<a class="btn btn-leaf btn-lg" href="' . esc_url( $m['b1_url'] ) . '"' . $tb . '>' . esc_html( $m['b1_teks'] ) . ' <i class="fa-solid fa-arrow-right ms-1"></i></a>'; }
	if ( $m['b2_teks'] && $m['b2_url'] ) { $out .= '<a class="btn btn-outline-light btn-lg" href="' . esc_url( $m['b2_url'] ) . '"' . $tb . '>' . esc_html( $m['b2_teks'] ) . '</a>'; }
	return $out ? '<div class="d-flex flex-wrap gap-2">' . $out . '</div>' : '';
}

function psl_render( $id ) {
	$m     = psl_meta( $id );
	$title = get_the_title( $id );
	$badge = $m['lencana'] ? '<span class="badge-soft d-inline-block mb-3"><i class="fa-solid fa-bullhorn me-1 text-leaf"></i> ' . esc_html( $m['lencana'] ) . '</span>' : '';
	$text  = '<div class="psl-text">' . $badge
		. ( $title ? '<h2 class="psl-title mb-3">' . esc_html( $title ) . '</h2>' : '' )
		. ( $m['teks'] ? '<p class="lead mb-4">' . nl2br( esc_html( $m['teks'] ) ) . '</p>' : '' )
		. psl_buttons( $m ) . '</div>';
	$alt   = $title ?: 'Slaid';
	$ialt  = fn( $att ) => get_post_meta( (int) $att, '_wp_attachment_image_alt', true ) ?: $alt;

	switch ( $m['jenis'] ) {
		case 'banner':
			$img = psl_img_tag( $m['gambar'], 'full', 'psl-banner-img', [ 'alt' => $ialt( $m['gambar'] ), 'sizes' => '(max-width: 1400px) 100vw, 1320px' ] );
			if ( psl_img_ok( $m['gambar_hp'] ) ) {
				$img = '<picture><source media="(max-width: 767.98px)" srcset="' . esc_url( wp_get_attachment_image_url( (int) $m['gambar_hp'], 'large' ) ) . '">' . $img . '</picture>';
			}
			$tb  = $m['tab_baru'] ? ' target="_blank" rel="noopener"' : '';
			$img = $m['pautan'] ? '<a class="psl-banner-link" href="' . esc_url( $m['pautan'] ) . '"' . $tb . ' aria-label="' . esc_attr( $alt ) . '">' . $img . '</a>' : $img;
			return '<div class="psl-slide psl-banner pb-5">' . $img . '</div>';

		case 'latar':
			$full = wp_get_attachment_image_url( (int) $m['gambar'], 'full' );
			$hp   = wp_get_attachment_image_url( (int) ( psl_img_ok( $m['gambar_hp'] ) ? $m['gambar_hp'] : $m['gambar'] ), 'large' );
			$css  = '--psl-bg:url(' . esc_url( $full ) . ');--psl-bg-hp:url(' . esc_url( $hp ) . ')';
			return '<div class="psl-slide psl-latar pb-5"><div class="psl-latar-box" style="' . esc_attr( $css ) . '" role="img" aria-label="' . esc_attr( $ialt( $m['gambar'] ) ) . '"><div class="psl-latar-inner">' . $text . '</div></div></div>';

		default: // sisi
			$side = '';
			if ( psl_img_ok( $m['gambar'] ) ) {
				$big  = wp_get_attachment_image_url( (int) $m['gambar'], 'full' );
				$img  = psl_img_tag( $m['gambar'], 'large', 'psl-side-img', [ 'alt' => $ialt( $m['gambar'] ) ] );
				// .mp-gallery = Perepat theme lightbox; elsewhere the full image opens in a new tab.
				$side = '<div class="col-lg-5"><div class="psl-side mp-gallery mx-auto"><a href="' . esc_url( $big ) . '" target="_blank" rel="noopener" data-title="' . esc_attr( $alt ) . '">' . $img . '<span class="psl-zoom"><i class="fa-solid fa-magnifying-glass-plus"></i></span></a></div></div>';
			}
			return '<div class="row align-items-center g-5 pb-5 psl-slide psl-sisi"><div class="' . ( $side ? 'col-lg-7' : 'col-lg-9' ) . '">' . $text . '</div>' . $side . '</div>';
	}
}
