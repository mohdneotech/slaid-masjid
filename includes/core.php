<?php
defined( 'ABSPATH' ) || exit;

const PSL_FA_URL = 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css';
const PSL_FA_SRI = 'sha384-PPIZEGYM1v8zp5Py7UjFb79S58UeqCL9pYVnVPURKEqvioPROaVAJKKLzvH2rDnI';

function psl_default_settings() {
	return [
		'aluan'       => 1,         // theme mode only: show the theme's own welcome slide
		'borang'      => 'selepas', // slides from other plugins (Borang Program Masjid): sebelum | selepas my slides
		'selang'      => 7,         // seconds per slide
		'warna1'      => '#1d3314', // slider background gradient (stand-alone slider)
		'warna2'      => '#527c3a',
		'aksen'       => '#8dc642', // main button / badge icons
		'fontawesome' => 'auto',    // auto | cdn | off
		'padam_data'  => 0,         // delete slides + settings when the plugin is deleted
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
	if ( ! preg_match( '#^https?://#i', $u ) ) { $u = 'https://' . $u; }
	return esc_url_raw( $u, [ 'http', 'https' ] );
}

/** Published slides in display order. */
function psl_slides( $only_visible = true ) {
	$ids = get_posts( [ 'post_type' => PSL_CPT, 'post_status' => $only_visible ? 'publish' : [ 'publish', 'draft', 'pending', 'future', 'private' ], 'numberposts' => 50, 'orderby' => [ 'menu_order' => 'ASC', 'date' => 'DESC' ], 'fields' => 'ids', 'suppress_filters' => false ] );
	return $only_visible ? array_values( array_filter( $ids, fn( $id ) => 'dipapar' === psl_state( $id ) ) ) : $ids;
}
