<?php
/**
 * Slaid Aluan — an editable "Selamat Datang" (welcome) slide.
 * Shown only after it has been saved once, so updating the plugin never changes an existing site.
 * Markup follows the Perepat theme's welcome hero (mp-hero-photo) and is also styled by the stand-alone slider (.psl-hero).
 */
defined( 'ABSPATH' ) || exit;

function psl_aluan_defaults() {
	return [
		'jawi'    => '',
		'l1_teks' => 'Laman Web Rasmi',
		'l1_ikon' => 'fa-star-and-crescent',
		'l2_teks' => '',
		'l2_ikon' => 'fa-people-line',
		'tajuk'   => "Selamat Datang ke\n" . get_bloginfo( 'name' ),
		'teks'    => (string) get_bloginfo( 'description' ),
		'butang'  => [],
		'gambar'  => 0, // optional photo on the right (portrait works best)
		'logo'    => 1, // site logo / icon as a round badge on the photo
		'kapsyen' => '',
	];
}

/** True once AJK have saved the Aluan slide (until then nothing changes on existing sites). */
function psl_aluan_saved() { return is_array( get_option( 'psl_aluan' ) ); }

/** Site logo (Customizer) or site icon, for the badge on the photo. */
function psl_site_logo_url() {
	$id = (int) get_theme_mod( 'custom_logo' );
	if ( $id && wp_attachment_is_image( $id ) ) { return (string) wp_get_attachment_image_url( $id, 'medium' ); }
	return (string) get_site_icon_url( 192 );
}

function psl_aluan() {
	$d = psl_aluan_defaults();
	$v = get_option( 'psl_aluan' );
	if ( ! is_array( $v ) ) { return $d; }
	$v = wp_parse_args( $v, $d );
	$v['butang'] = array_values( array_filter( (array) $v['butang'], 'is_array' ) );
	return $v;
}

function psl_button_styles() {
	return [
		'utama'  => [ 'Hijau terang (utama)', 'btn btn-leaf btn-lg' ],
		'terang' => [ 'Putih', 'btn btn-light btn-lg mp-btn-portal' ],
		'garis'  => [ 'Garis putih', 'btn btn-outline-light btn-lg' ],
	];
}

/** "fa-clock", "clock" or "fa-solid fa-clock" → safe Font Awesome class list. */
function psl_icon_class( $s ) {
	$s = strtolower( trim( preg_replace( '/[^a-zA-Z0-9\- ]/', '', (string) $s ) ) );
	if ( '' === $s ) { return ''; }
	$parts = array_slice( preg_split( '/\s+/', $s ), 0, 3 );
	$style = array_intersect( $parts, [ 'fa-solid', 'fa-regular', 'fa-brands' ] );
	$icon  = array_values( array_diff( $parts, [ 'fa-solid', 'fa-regular', 'fa-brands', 'fa' ] ) );
	if ( ! $icon ) { return ''; }
	$name = 0 === strpos( $icon[0], 'fa-' ) ? $icon[0] : 'fa-' . $icon[0];
	return ( $style ? reset( $style ) : 'fa-solid' ) . ' ' . $name;
}

function psl_sanitize_aluan( $in ) {
	$d   = psl_aluan_defaults();
	$txt = fn( $k, $n = 120 ) => mb_substr( sanitize_text_field( (string) ( $in[ $k ] ?? '' ) ), 0, $n );
	$out = [
		'jawi'    => $txt( 'jawi', 80 ),
		'l1_teks' => $txt( 'l1_teks', 60 ), 'l1_ikon' => psl_icon_class( $in['l1_ikon'] ?? '' ),
		'l2_teks' => $txt( 'l2_teks', 60 ), 'l2_ikon' => psl_icon_class( $in['l2_ikon'] ?? '' ),
		'tajuk'   => mb_substr( sanitize_textarea_field( (string) ( $in['tajuk'] ?? '' ) ), 0, 160 ),
		'teks'    => mb_substr( sanitize_textarea_field( (string) ( $in['teks'] ?? '' ) ), 0, 600 ),
		'gambar'  => absint( $in['gambar'] ?? 0 ),
		'logo'    => empty( $in['logo'] ) ? 0 : 1,
		'kapsyen' => $txt( 'kapsyen', 120 ),
		'butang'  => [],
	];
	if ( $out['gambar'] && ! psl_img_ok( $out['gambar'] ) ) { $out['gambar'] = 0; }
	if ( '' === trim( $out['tajuk'] ) ) { $out['tajuk'] = $d['tajuk']; }
	$styles = psl_button_styles();
	foreach ( array_slice( (array) ( $in['butang'] ?? [] ), 0, 4 ) as $b ) {
		if ( ! is_array( $b ) ) { continue; }
		$t = mb_substr( sanitize_text_field( (string) ( $b['teks'] ?? '' ) ), 0, 40 );
		$u = psl_clean_url( (string) ( $b['url'] ?? '' ) );
		if ( '' === $t || '' === $u ) { continue; }
		// keep what AJK typed ("/sumbangan/" stays relative so it follows the site address); validated again on output
		$out['butang'][] = [ 'teks' => $t, 'url' => mb_substr( sanitize_text_field( (string) $b['url'] ), 0, 300 ), 'ikon' => psl_icon_class( $b['ikon'] ?? '' ), 'gaya' => isset( $styles[ $b['gaya'] ?? '' ] ) ? $b['gaya'] : 'garis' ];
	}
	return $out;
}

/** Same markup as the theme's welcome slide (front-page.php), filled from the saved content. */
function psl_render_aluan() {
	$a   = psl_aluan();
	$ic  = fn( $c ) => $c ? '<i class="' . esc_attr( psl_icon_class( $c ) ) . ' me-1 text-leaf"></i> ' : '';
	$styles = psl_button_styles();

	$h  = '<div class="row align-items-center g-5 pb-5 psl-aluan"><div class="col-lg-7">';
	if ( $a['jawi'] ) { $h .= '<div class="jawi font-jawi mb-2" lang="ms-Arab" dir="rtl" style="text-align:left">' . esc_html( $a['jawi'] ) . '</div>'; }
	foreach ( [ 1, 2 ] as $n ) {
		if ( $a[ "l{$n}_teks" ] ) { $h .= '<span class="badge-soft d-inline-block mb-3' . ( 1 === $n ? ' me-1' : '' ) . '">' . $ic( $a[ "l{$n}_ikon" ] ) . esc_html( $a[ "l{$n}_teks" ] ) . '</span>'; }
	}
	$br  = fn( $t ) => str_replace( [ "\r\n", "\r", "\n" ], '<br>', esc_html( $t ) );
	$h .= '<h1 class="mb-3">' . $br( $a['tajuk'] ) . '</h1>';
	if ( $a['teks'] ) { $h .= '<p class="lead mb-4">' . $br( $a['teks'] ) . '</p>'; }
	if ( $a['butang'] ) {
		$h .= '<div class="d-flex flex-wrap gap-2">';
		foreach ( $a['butang'] as $b ) {
			$url = psl_clean_url( $b['url'] );
			if ( ! $url ) { continue; }
			$cls = $styles[ $b['gaya'] ][1] ?? $styles['garis'][1];
			$h  .= '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '">' . ( $b['ikon'] ? '<i class="' . esc_attr( psl_icon_class( $b['ikon'] ) ) . '"></i> ' : '' ) . esc_html( $b['teks'] ) . '</a>';
		}
		$h .= '</div>';
	}
	$logo  = $a['logo'] ? psl_site_logo_url() : '';
	$photo = psl_img_ok( $a['gambar'] );
	if ( ! $photo ) { return str_replace( '<div class="col-lg-7">', '<div class="col-lg-9">', $h ) . '</div></div>'; } // text only
	$h .= '</div><div class="col-lg-5"><div class="mp-hero-photo psl-aluan-photo mx-auto">';
	$h .= wp_get_attachment_image( (int) $a['gambar'], 'large', false, [ 'class' => 'photo', 'alt' => get_post_meta( (int) $a['gambar'], '_wp_attachment_image_alt', true ) ?: get_bloginfo( 'name' ) ] );
	if ( $logo ) { $h .= '<img class="badge-logo" src="' . esc_url( $logo ) . '" alt="" width="120" height="120">'; }
	if ( $a['kapsyen'] ) { $h .= '<div class="caption"><i class="fa-solid fa-location-dot"></i> ' . esc_html( $a['kapsyen'] ) . '</div>'; }
	$h .= '</div></div></div>';
	return $h;
}
