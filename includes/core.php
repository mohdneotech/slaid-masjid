<?php
defined( 'ABSPATH' ) || exit;

const PSL_FA_URL = 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css';
const PSL_FA_SRI = 'sha384-PPIZEGYM1v8zp5Py7UjFb79S58UeqCL9pYVnVPURKEqvioPROaVAJKKLzvH2rDnI';

function psl_default_settings() {
	return [
		'aluan'       => 1,         // show the welcome (Aluan) slide: our editable one once saved, else the theme's own (theme mode)
		'borang'      => 'selepas', // slides from other plugins (Borang Program Masjid): sebelum | selepas my slides
		'selang'      => 7,         // seconds per slide
		'warna1'      => '#1d3314', // slider background gradient (stand-alone slider)
		'warna2'      => '#527c3a',
		'aksen'       => '#8dc642', // main button / badge icons
		'fontawesome' => 'auto',    // auto | cdn | off
		'padam_data'  => 0,         // delete slides + settings when the plugin is deleted
		'susunan'     => [],        // 1.1.0: full order of slide keys — 'aluan', 'slaid:ID', 'borang:ID'
	];
}
function psl_settings() { return wp_parse_args( (array) get_option( 'psl_settings', [] ), psl_default_settings() ); }

function psl_layouts() {
	return [
		'sisi'   => [ 'Teks + gambar di sisi', 'Sesuai untuk poster (menegak / segi empat). Gambar dipapar penuh di sebelah kanan, boleh diklik untuk dibesarkan.', 'fa-table-columns' ],
		'latar'  => [ 'Gambar sebagai latar', 'Gambar memenuhi kotak slaid dengan lapisan hijau gelap supaya teks mudah dibaca. Sesuai untuk foto melintang.', 'fa-image' ],
		'banner' => [ 'Banner penuh (gambar sahaja)', 'Untuk banner yang sudah siap direka (melintang, cth. 1600×600). Tiada teks ditambah. Boleh letak gambar khas untuk telefon.', 'fa-panorama' ],
	];
}

function psl_meta_defaults() {
	return [
		'jenis' => 'sisi', 'lencana' => '', 'teks' => '', 'gambar' => 0, 'gambar_hp' => 0,
		'b1_teks' => '', 'b1_url' => '', 'b2_teks' => '', 'b2_url' => '', 'pautan' => '', 'tab_baru' => 0,
		'mula' => '', 'tamat' => '',
	];
}
function psl_meta( $id ) { return wp_parse_args( (array) get_post_meta( $id, '_psl', true ), psl_meta_defaults() ); }

/** dipapar | dijadual | tamat | draf | tiada_gambar */
function psl_state( $id ) {
	$m   = psl_meta( $id );
	$now = current_time( 'timestamp' );
	if ( 'publish' !== get_post_status( $id ) ) { return 'draf'; }
	if ( in_array( $m['jenis'], [ 'latar', 'banner' ], true ) && ! psl_img_ok( $m['gambar'] ) ) { return 'tiada_gambar'; }
	if ( $m['mula'] && strtotime( $m['mula'] ) > $now ) { return 'dijadual'; }
	if ( $m['tamat'] && strtotime( $m['tamat'] ) < $now ) { return 'tamat'; }
	return 'dipapar';
}
function psl_state_label( $s ) {
	return [ 'dipapar' => 'Dipaparkan', 'dijadual' => 'Dijadualkan', 'tamat' => 'Tamat tempoh', 'draf' => 'Draf (tersembunyi)', 'tiada_gambar' => 'Perlu gambar' ][ $s ] ?? $s;
}
function psl_img_ok( $att ) { return $att && wp_attachment_is_image( (int) $att ); }

/** Accept only http(s) URLs or site-relative paths. */
function psl_clean_url( $u ) {
	$u = trim( (string) $u );
	if ( '' === $u ) { return ''; }
	if ( '/' === $u[0] && ( ! isset( $u[1] ) || '/' !== $u[1] ) ) { return esc_url_raw( home_url( $u ) ); }
	if ( '#' === $u[0] ) { return '#' . sanitize_title( substr( $u, 1 ) ); }
	// explicit scheme: only web, phone and e-mail links (never javascript:, data:, vbscript: …)
	if ( preg_match( '#^(tel|mailto):#i', $u ) ) { return esc_url_raw( $u, [ 'tel', 'mailto' ] ); }
	if ( preg_match( '#^([a-z][a-z0-9+.\-]*):(?!\d)#i', $u, $m ) && ! preg_match( '#^https?://#i', $u ) ) {
		return in_array( strtolower( $m[1] ), [ 'tel', 'mailto' ], true ) ? esc_url_raw( $u, [ 'tel', 'mailto' ] ) : '';
	}
	if ( ! preg_match( '#^https?://#i', $u ) ) { $u = 'https://' . $u; }
	return esc_url_raw( $u, [ 'http', 'https' ] );
}

/** Valid slide key ('aluan', 'slaid:12', 'borang:627') or ''. */
function psl_key( $k ) { $k = (string) $k; return preg_match( '/^(aluan|slaid:\d{1,10}|borang:\d{1,10})$/', $k ) ? $k : ''; }

/**
 * Put slide keys into the saved order. Keys not in the saved order get a sensible place:
 * Aluan first, a new own slide right after the last own slide, a form slide at the end.
 * @param string[] $keys available keys, in default order (aluan, own slides by menu_order, forms)
 */
function psl_apply_order( array $keys ) {
	$saved = array_values( array_intersect( array_map( 'strval', (array) psl_settings()['susunan'] ), $keys ) );
	if ( ! $saved ) { return $keys; }
	$out = $saved;
	foreach ( $keys as $k ) {
		if ( in_array( $k, $out, true ) ) { continue; }
		if ( 'aluan' === $k ) { array_unshift( $out, $k ); continue; }
		if ( 0 === strpos( $k, 'slaid:' ) ) {
			$last = -1;
			foreach ( $out as $i => $o ) { if ( 0 === strpos( $o, 'slaid:' ) || ( 'aluan' === $o && $last < 0 ) ) { $last = $i; } }
			array_splice( $out, $last + 1, 0, [ $k ] );
			continue;
		}
		$out[] = $k;
	}
	return $out;
}

/** Default (unsaved) order of keys: Aluan, own slides by menu_order, forms (before own slides if the 1.0 setting said so). */
function psl_default_keys( array $own, array $forms ) {
	$own   = array_map( fn( $id ) => 'slaid:' . $id, $own );
	$forms = array_map( fn( $id ) => 'borang:' . $id, $forms );
	return array_merge( [ 'aluan' ], 'sebelum' === psl_settings()['borang'] ? array_merge( $forms, $own ) : array_merge( $own, $forms ) );
}

/** Published slides in display order. */
function psl_slides( $only_visible = true ) {
	$ids = get_posts( [ 'post_type' => PSL_CPT, 'post_status' => $only_visible ? 'publish' : [ 'publish', 'draft', 'pending', 'future', 'private' ], 'numberposts' => 50, 'orderby' => [ 'menu_order' => 'ASC', 'date' => 'DESC' ], 'fields' => 'ids', 'suppress_filters' => false ] );
	return $only_visible ? array_values( array_filter( $ids, fn( $id ) => 'dipapar' === psl_state( $id ) ) ) : $ids;
}
