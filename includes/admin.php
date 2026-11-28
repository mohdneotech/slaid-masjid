<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=' . PSL_CPT, 'Slaid Aluan', 'Slaid Aluan', PSL_CAP, 'psl-aluan', 'psl_page_aluan' );
	add_submenu_page( 'edit.php?post_type=' . PSL_CPT, 'Susunan & Tetapan Slaid', 'Susunan & Tetapan', PSL_CAP, 'psl-tetapan', 'psl_page_settings' );
} );

add_action( 'admin_enqueue_scripts', function () {
	$scr = get_current_screen();
	if ( ! $scr || PSL_CPT !== $scr->post_type ) { return; }
	if ( 'off' !== psl_settings()['fontawesome'] ) { wp_enqueue_style( 'psl-fontawesome', PSL_FA_URL, [], null ); }
	wp_enqueue_style( 'psl-admin', PSL_URL . 'assets/psl-admin.css', [], PSL_VER );
	if ( 'post' === $scr->base || false !== strpos( $scr->id, 'psl-aluan' ) ) { wp_enqueue_media(); }
	wp_enqueue_script( 'psl-admin', PSL_URL . 'assets/psl-admin.js', [ 'jquery', 'jquery-ui-sortable' ], PSL_VER, true );
	wp_localize_script( 'psl-admin', 'PSL_ADMIN', [ 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'psl_susun' ) ] );
} );

/* ================================================================= edit screen */

add_action( 'edit_form_after_title', function ( $post ) {
	if ( PSL_CPT !== $post->post_type ) { return; }
	echo '<p class="psl-title-help">Tajuk di atas dipaparkan sebagai tajuk besar pada slaid (kecuali jenis <em>Banner penuh</em>). Biarkan kosong jika poster sudah mengandungi tajuk.</p>';
} );

add_action( 'add_meta_boxes_' . PSL_CPT, function () {
	add_meta_box( 'psl_kandungan', 'Kandungan Slaid', 'psl_box_main', PSL_CPT, 'normal', 'high' );
	add_meta_box( 'psl_jadual', 'Jadual Paparan', 'psl_box_schedule', PSL_CPT, 'side', 'default' );
} );

function psl_media_field( $name, $att, $label, $help ) {
	$url = psl_img_ok( $att ) ? wp_get_attachment_image_url( (int) $att, 'medium_large' ) : '';
	echo '<div class="psl-media" data-field="' . esc_attr( $name ) . '"><label class="psl-label">' . esc_html( $label ) . '</label>'
		. '<input type="hidden" name="psl[' . esc_attr( $name ) . ']" value="' . (int) $att . '">'
		. '<div class="psl-media-prev">' . ( $url ? '<img src="' . esc_url( $url ) . '" alt="">' : '<span><i class="fa-regular fa-image"></i> Tiada gambar</span>' ) . '</div>'
		. '<p><button type="button" class="button psl-pick"><i class="fa-solid fa-upload"></i> ' . ( $url ? 'Tukar gambar' : 'Pilih / muat naik gambar' ) . '</button> '
		. '<button type="button" class="button-link psl-clear"' . ( $url ? '' : ' hidden' ) . '>Buang</button></p>'
		. '<p class="description">' . esc_html( $help ) . '</p></div>';
}

function psl_box_main( $post ) {
	$m = psl_meta( $post->ID );
	wp_nonce_field( 'psl_simpan_' . $post->ID, 'psl_nonce' );
	echo '<div class="psl-layouts"><span class="psl-label">Jenis paparan</span><div class="psl-layout-grid">';
	foreach ( psl_layouts() as $k => $l ) {
		echo '<label class="psl-layout"><input type="radio" name="psl[jenis]" value="' . esc_attr( $k ) . '"' . checked( $m['jenis'], $k, false ) . '>'
			. '<span class="psl-layout-card"><span class="psl-mock psl-mock-' . esc_attr( $k ) . '" aria-hidden="true"><i></i><b></b><u></u></span><strong>' . esc_html( $l[0] ) . '</strong><small>' . esc_html( $l[1] ) . '</small></span></label>';
	}
	echo '</div></div>';

	echo '<div class="psl-grid"><div class="psl-col">';
	psl_media_field( 'gambar', $m['gambar'], 'Gambar utama', 'JPG / PNG / WebP. Poster: muat naik saiz asal. Banner: sekurang-kurangnya 1600 piksel lebar.' );
	echo '<div class="psl-only" data-for="latar banner">';
	psl_media_field( 'gambar_hp', $m['gambar_hp'], 'Gambar untuk telefon (pilihan)', 'Versi menegak untuk skrin telefon, cth. 1080×1350. Jika kosong, gambar utama digunakan.' );
	echo '</div></div><div class="psl-col">';

	$t = fn( $k, $label, $ph = '', $help = '' ) => '<p><label class="psl-label" for="psl-' . $k . '">' . $label . '</label><input type="text" class="widefat" id="psl-' . $k . '" name="psl[' . $k . ']" value="' . esc_attr( $m[ $k ] ) . '" placeholder="' . esc_attr( $ph ) . '">' . ( $help ? '<span class="description">' . $help . '</span>' : '' ) . '</p>';
	echo '<div class="psl-only" data-for="sisi latar">';
	echo $t( 'lencana', 'Label kecil (lencana)', 'Cth: Program Akan Datang / Makluman / Jemputan' );
	echo '<p><label class="psl-label" for="psl-teks">Teks ringkas</label><textarea class="widefat" rows="3" id="psl-teks" name="psl[teks]" maxlength="400" placeholder="Satu atau dua ayat.">' . esc_textarea( $m['teks'] ) . '</textarea></p>';
	echo '<div class="psl-btn-row">' . $t( 'b1_teks', 'Butang utama — teks', 'Cth: Daftar Sekarang' ) . $t( 'b1_url', 'Butang utama — pautan', 'Cth: /borang/khatan-perdana/' ) . '</div>';
	echo '<div class="psl-btn-row">' . $t( 'b2_teks', 'Butang kedua — teks (pilihan)', 'Cth: Maklumat Lanjut' ) . $t( 'b2_url', 'Butang kedua — pautan', '' ) . '</div>';
	echo '</div><div class="psl-only" data-for="banner">';
	echo $t( 'pautan', 'Pautan apabila banner diklik (pilihan)', 'Cth: /aktiviti/ atau https://…' );
	echo '</div>';
	echo '<p><label><input type="checkbox" name="psl[tab_baru]" value="1"' . checked( $m['tab_baru'], 1, false ) . '> Buka pautan dalam tab baharu</label></p>';
	echo '<p class="description">Pautan dalam laman ini boleh ditulis ringkas bermula dengan <code>/</code>, cth. <code>/sumbangan/</code>.</p>';
	echo '</div></div>';
}

function psl_box_schedule( $post ) {
	$m  = psl_meta( $post->ID );
	$dt = fn( $v ) => $v ? gmdate( 'Y-m-d\TH:i', strtotime( $v ) ) : '';
	$st = 'auto-draft' === $post->post_status ? 'draf' : psl_state( $post->ID );
	echo '<p><strong>Status:</strong> <span class="psl-state psl-state-' . esc_attr( $st ) . '">' . esc_html( psl_state_label( $st ) ) . '</span></p>'
		. '<p><label class="psl-label" for="psl-mula">Mula dipaparkan</label><input type="datetime-local" class="widefat" id="psl-mula" name="psl[mula]" value="' . esc_attr( $dt( $m['mula'] ) ) . '"><span class="description">Kosong = serta-merta.</span></p>'
		. '<p><label class="psl-label" for="psl-tamat">Berhenti dipaparkan</label><input type="datetime-local" class="widefat" id="psl-tamat" name="psl[tamat]" value="' . esc_attr( $dt( $m['tamat'] ) ) . '"><span class="description">Kosong = sentiasa. Sesuai untuk program: tetapkan selepas tarikh program.</span></p>';
	if ( 'auto-draft' !== $post->post_status ) {
		echo '<hr><p><a class="button" target="_blank" href="' . esc_url( add_query_arg( 'psl_pratonton', $post->ID, home_url( '/' ) ) ) . '"><i class="fa-solid fa-eye"></i> Pratonton di laman utama</a></p><p class="description">Simpan dahulu untuk melihat perubahan terkini. Pratonton hanya kelihatan kepada AJK yang log masuk.</p>';
	}
	echo '<p class="description">Untuk menyembunyikan slaid tanpa memadam: tukar status kepada <em>Draf</em> (Publish → Edit).</p>';
}

add_action( 'save_post_' . PSL_CPT, function ( $id ) {
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) { return; }
	if ( ! isset( $_POST['psl_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['psl_nonce'] ) ), 'psl_simpan_' . $id ) || ! current_user_can( PSL_CAP ) ) { return; }
	$in  = isset( $_POST['psl'] ) && is_array( $_POST['psl'] ) ? wp_unslash( $_POST['psl'] ) : [];
	$s   = fn( $k, $max = 120 ) => mb_substr( sanitize_text_field( is_scalar( $in[ $k ] ?? '' ) ? (string) ( $in[ $k ] ?? '' ) : '' ), 0, $max );
	$img = fn( $k ) => ( $a = absint( $in[ $k ] ?? 0 ) ) && wp_attachment_is_image( $a ) ? $a : 0;
	$dt  = function ( $k ) use ( $in ) { $v = is_scalar( $in[ $k ] ?? '' ) ? trim( (string) ( $in[ $k ] ?? '' ) ) : ''; $t = $v ? strtotime( $v ) : false; return $t ? gmdate( 'Y-m-d H:i:s', $t ) : ''; };
	$m   = [
		'jenis'     => array_key_exists( $in['jenis'] ?? '', psl_layouts() ) ? $in['jenis'] : 'sisi',
		'lencana'   => $s( 'lencana', 60 ),
		'teks'      => mb_substr( sanitize_textarea_field( is_scalar( $in['teks'] ?? '' ) ? (string) ( $in['teks'] ?? '' ) : '' ), 0, 400 ),
		'gambar'    => $img( 'gambar' ),
		'gambar_hp' => $img( 'gambar_hp' ),
		'b1_teks'   => $s( 'b1_teks', 40 ), 'b1_url' => psl_clean_url( $s( 'b1_url', 500 ) ),
		'b2_teks'   => $s( 'b2_teks', 40 ), 'b2_url' => psl_clean_url( $s( 'b2_url', 500 ) ),
		'pautan'    => psl_clean_url( $s( 'pautan', 500 ) ),
		'tab_baru'  => empty( $in['tab_baru'] ) ? 0 : 1,
		'mula'      => $dt( 'mula' ),
		'tamat'     => $dt( 'tamat' ),
	];
	update_post_meta( $id, '_psl', $m );
} );

// New slides go to the end of the order
add_filter( 'wp_insert_post_data', function ( $data, $arr ) {
	if ( PSL_CPT === $data['post_type'] && empty( $arr['ID'] ) ) {
		global $wpdb;
		$data['menu_order'] = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(menu_order) FROM {$wpdb->posts} WHERE post_type=%s", PSL_CPT ) );
	}
	return $data;
}, 10, 2 );

add_action( 'admin_notices', function () {
	$scr = get_current_screen();
	if ( ! $scr || PSL_CPT !== $scr->post_type || 'post' !== $scr->base ) { return; }
	global $post;
	if ( $post && 'publish' === $post->post_status && 'tiada_gambar' === psl_state( $post->ID ) ) {
		echo '<div class="notice notice-warning"><p>Slaid ini <strong>tidak dipaparkan</strong> kerana jenis paparan ini memerlukan gambar. Pilih gambar utama dan simpan.</p></div>';
	}
} );

/* ================================================================= list table */

add_filter( 'manage_' . PSL_CPT . '_posts_columns', fn( $c ) => [ 'cb' => $c['cb'], 'psl_susun' => '', 'psl_img' => 'Gambar', 'title' => 'Tajuk', 'psl_jenis' => 'Jenis', 'psl_state' => 'Status', 'psl_tempoh' => 'Tempoh paparan' ] );
add_action( 'manage_' . PSL_CPT . '_posts_custom_column', function ( $col, $id ) {
	$m = psl_meta( $id );
	switch ( $col ) {
		case 'psl_susun': echo '<span class="psl-grip" title="Seret untuk susun" data-id="' . (int) $id . '"><i class="fa-solid fa-grip-vertical"></i></span>'; break;
		case 'psl_img':   echo psl_img_ok( $m['gambar'] ) ? wp_get_attachment_image( (int) $m['gambar'], 'thumbnail', false, [ 'class' => 'psl-thumb' ] ) : '<span class="psl-thumb psl-thumb-none"><i class="fa-regular fa-image"></i></span>'; break;
		case 'psl_jenis': echo esc_html( psl_layouts()[ $m['jenis'] ][0] ?? $m['jenis'] ); break;
		case 'psl_state': $st = psl_state( $id ); echo '<span class="psl-state psl-state-' . esc_attr( $st ) . '">' . esc_html( psl_state_label( $st ) ) . '</span>'; break;
		case 'psl_tempoh':
			$f = fn( $v ) => $v ? date_i18n( 'j M Y, g:i a', strtotime( $v ) ) : '';
			echo esc_html( ( $m['mula'] ? $f( $m['mula'] ) : 'Serta-merta' ) . ' → ' . ( $m['tamat'] ? $f( $m['tamat'] ) : 'tiada had' ) );
			break;
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && PSL_CPT === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) { $q->set( 'orderby', [ 'menu_order' => 'ASC', 'date' => 'DESC' ] ); }
} );
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( PSL_CPT !== $post->post_type ) { return $a; }
	unset( $a['inline hide-if-no-js'] );
	$a['psl_pv'] = '<a target="_blank" href="' . esc_url( add_query_arg( 'psl_pratonton', $post->ID, home_url( '/' ) ) ) . '">Pratonton</a>';
	return $a;
}, 10, 2 );
add_action( 'manage_posts_extra_tablenav', function ( $which ) {
	$scr = get_current_screen();
	if ( 'top' === $which && $scr && PSL_CPT === $scr->post_type ) {
		echo '<div class="alignleft actions psl-hint"><i class="fa-solid fa-grip-vertical"></i> Seret baris untuk menukar susunan slaid. <a href="' . esc_url( admin_url( 'edit.php?post_type=' . PSL_CPT . '&page=psl-tetapan' ) ) . '">Lihat susunan penuh &amp; tetapan →</a></div>';
	}
} );

add_action( 'wp_ajax_psl_susun', function () {
	check_ajax_referer( 'psl_susun' );
	if ( ! current_user_can( PSL_CAP ) ) { wp_send_json_error( 'Tiada kebenaran.', 403 ); }
	$ids = array_values( array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) ) );
	foreach ( $ids as $i => $id ) {
		if ( get_post_type( $id ) === PSL_CPT ) { wp_update_post( [ 'ID' => $id, 'menu_order' => $i + 1 ] ); }
	}
	// keep the full sequence (Susunan & Tetapan) in step: own slides take their saved positions in the new order
	$s = psl_settings();
	if ( $s['susunan'] ) {
		$queue = array_map( fn( $id ) => 'slaid:' . $id, $ids );
		$moved = array_values( array_intersect( $s['susunan'], $queue ) );
		$queue = array_values( array_intersect( $queue, $moved ) );
		foreach ( $s['susunan'] as $i => $k ) { if ( in_array( $k, $moved, true ) ) { $s['susunan'][ $i ] = array_shift( $queue ); } }
		update_option( 'psl_settings', $s, false );
	}
	wp_send_json_success( count( $ids ) );
} );

/* ================================================================= settings + full order */

/** Everything that can appear in the hero, for the sequence editor. */
function psl_all_items() {
	$s     = psl_settings();
	$items = [];
	$saved = psl_aluan_saved();
	$astate = ! $s['aluan'] ? 'Disembunyikan' : ( $saved ? 'Dipaparkan' : ( psl_theme_mode() ? 'Slaid aluan tema dipaparkan (sentiasa pertama) — klik Sunting untuk menyesuaikan dan menyusunnya' : 'Belum disediakan — klik Sunting' ) );
	$items['aluan'] = [ 'tag' => 'Aluan', 'title' => wp_strip_all_tags( str_replace( "\n", ' ', psl_aluan()['tajuk'] ) ), 'on' => $s['aluan'] && ( $saved || psl_theme_mode() ), 'state' => $astate, 'edit' => admin_url( 'edit.php?post_type=' . PSL_CPT . '&page=psl-aluan' ), 'pv' => add_query_arg( 'psl_pratonton', 'aluan', home_url( '/' ) ), 'img' => '' ];
	$own = psl_slides( false );
	foreach ( $own as $id ) {
		$st = psl_state( $id );
		$m  = psl_meta( $id );
		$items[ 'slaid:' . $id ] = [ 'tag' => 'Slaid', 'title' => get_the_title( $id ) ?: '(tanpa tajuk)', 'on' => 'dipapar' === $st, 'state' => psl_state_label( $st ), 'edit' => get_edit_post_link( $id, 'raw' ), 'pv' => add_query_arg( 'psl_pratonton', $id, home_url( '/' ) ), 'img' => psl_img_ok( $m['gambar'] ) ? wp_get_attachment_image_url( (int) $m['gambar'], 'thumbnail' ) : '' ];
	}
	$forms = [];
	if ( function_exists( 'pb_settings' ) && defined( 'PB_CPT' ) ) {
		$shown = function_exists( 'pb_hero_forms' ) ? pb_hero_forms() : [];
		foreach ( get_posts( [ 'post_type' => PB_CPT, 'post_status' => 'publish', 'numberposts' => 30, 'fields' => 'ids' ] ) as $fid ) {
			if ( empty( pb_settings( $fid )['slaid'] ) ) { continue; }
			$forms[] = $fid;
			$on = in_array( $fid, $shown, true );
			$items[ 'borang:' . $fid ] = [ 'tag' => 'Borang', 'title' => get_the_title( $fid ), 'on' => $on, 'state' => $on ? 'Dipaparkan' : 'Tidak dipaparkan (pendaftaran ditutup / penuh / tiada halaman)', 'edit' => get_edit_post_link( $fid, 'raw' ), 'pv' => '', 'img' => '' ];
		}
	}
	$order = psl_apply_order( array_values( array_intersect( psl_default_keys( $own, $forms ), array_keys( $items ) ) ) );
	$out   = [];
	foreach ( $order as $k ) { $out[ $k ] = $items[ $k ]; }
	return $out;
}

function psl_page_settings() {
	if ( ! current_user_can( PSL_CAP ) ) { wp_die( 'Tiada kebenaran.' ); }
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && check_admin_referer( 'psl_tetapan' ) ) {
		$in    = isset( $_POST['psl'] ) && is_array( $_POST['psl'] ) ? wp_unslash( $_POST['psl'] ) : [];
		$order = array_values( array_unique( array_filter( array_map( 'psl_key', array_filter( (array) ( $_POST['psl_susunan'] ?? [] ), 'is_scalar' ) ) ) ) );
		$old   = psl_settings();
		$new   = [
			'aluan'       => empty( $in['aluan'] ) ? 0 : 1,
			'borang'      => $old['borang'],
			'selang'      => max( 3, min( 30, (int) ( $in['selang'] ?? 7 ) ) ),
			'warna1'      => sanitize_hex_color( (string) ( $in['warna1'] ?? '' ) ) ?: $old['warna1'],
			'warna2'      => sanitize_hex_color( (string) ( $in['warna2'] ?? '' ) ) ?: $old['warna2'],
			'aksen'       => sanitize_hex_color( (string) ( $in['aksen'] ?? '' ) ) ?: $old['aksen'],
			'fontawesome' => in_array( $in['fontawesome'] ?? '', [ 'auto', 'cdn', 'off' ], true ) ? $in['fontawesome'] : 'auto',
			'padam_data'  => $old['padam_data'],
			'susunan'     => $order,
		];
		if ( current_user_can( 'manage_options' ) ) { $new['padam_data'] = empty( $in['padam_data'] ) ? 0 : 1; }
		update_option( 'psl_settings', $new, false );
		$n = 0;
		foreach ( $order as $k ) {
			if ( 0 === strpos( $k, 'slaid:' ) && get_post_type( (int) substr( $k, 6 ) ) === PSL_CPT ) { wp_update_post( [ 'ID' => (int) substr( $k, 6 ), 'menu_order' => ++$n ] ); }
		}
		echo '<div class="notice notice-success is-dismissible"><p>Susunan dan tetapan disimpan.</p></div>';
	}
	$s     = psl_settings();
	$theme = psl_theme_mode();
	$items = psl_all_items();

	echo '<div class="wrap psl-wrap"><h1><i class="fa-solid fa-images"></i> Susunan &amp; Tetapan Slaid</h1>';
	echo '<div class="psl-howto"><h2><i class="fa-solid fa-circle-info"></i> Cara memaparkan slaid</h2>';
	if ( $theme ) {
		echo '<p>Tema anda (<strong>' . esc_html( wp_get_theme()->get( 'Name' ) ) . '</strong>) memaparkan slaid ini terus dalam hero laman utama. Tiada langkah tambahan diperlukan.</p>';
	} else {
		echo '<p>Tampal shortcode ini di bahagian atas halaman utama (blok <em>Shortcode</em> dalam editor blok, atau terus dalam editor klasik):</p><p><code class="psl-code">[slaid_masjid]</code> <button type="button" class="button psl-copy" data-copy="[slaid_masjid]"><i class="fa-regular fa-copy"></i> Salin</button></p><p class="description">Untuk tema blok, letak dalam templat <em>Halaman Utama</em> (Penampilan → Editor) supaya slaid berada di atas kandungan. Shortcode boleh juga digunakan di halaman lain.</p>';
	}
	echo '</div><form method="post">' . wp_nonce_field( 'psl_tetapan', '_wpnonce', true, false ) . '<div class="psl-set-grid"><div>';
	echo '<h2>Susunan slaid</h2><p class="description psl-mb">Seret <i class="fa-solid fa-grip-vertical"></i> untuk menyusun <strong>semua</strong> slaid — aluan, slaid anda dan slaid pendaftaran borang. Slaid yang tidak dipaparkan (draf, dijadualkan, borang ditutup) kekal dalam susunan dan akan muncul di kedudukan ini apabila dipaparkan. Klik <strong>Simpan</strong>.</p>';
	echo '<ol class="psl-order psl-sortable" id="psl-order">';
	foreach ( $items as $k => $it ) {
		$tag = strtolower( $it['tag'] );
		echo '<li class="psl-oi' . ( $it['on'] ? '' : ' psl-off' ) . '"><input type="hidden" name="psl_susunan[]" value="' . esc_attr( $k ) . '">'
			. '<span class="psl-grip" title="Seret untuk susun"><i class="fa-solid fa-grip-vertical"></i></span>'
			. '<span class="psl-oi-num"></span>'
			. ( $it['img'] ? '<img class="psl-oi-img" src="' . esc_url( $it['img'] ) . '" alt="">' : '<span class="psl-oi-img psl-oi-ico"><i class="fa-solid ' . ( 'aluan' === $tag ? 'fa-mosque' : ( 'borang' === $tag ? 'fa-clipboard-list' : 'fa-image' ) ) . '"></i></span>' )
			. '<span class="psl-oi-main"><span class="psl-tag psl-tag-' . esc_attr( $tag ) . '">' . esc_html( $it['tag'] ) . '</span> <strong>' . esc_html( $it['title'] ) . '</strong><br><small class="' . ( $it['on'] ? 'psl-on' : 'psl-offtxt' ) . '">' . esc_html( $it['state'] ) . '</small></span>'
			. '<span class="psl-oi-act">';
		if ( 'aluan' === $k ) { echo '<label class="psl-sw"><input type="checkbox" name="psl[aluan]" value="1"' . checked( $s['aluan'], 1, false ) . '> Papar</label> '; }
		echo '<a class="button button-small" href="' . esc_url( $it['edit'] ) . '"><i class="fa-solid fa-pen"></i> Sunting</a>';
		if ( $it['pv'] ) { echo ' <a class="button button-small" target="_blank" href="' . esc_url( $it['pv'] ) . '"><i class="fa-solid fa-eye"></i> Pratonton</a>'; }
		echo '</span></li>';
	}
	echo '</ol><p class="description">Slaid <span class="psl-tag psl-tag-borang">Borang</span> datang daripada plugin <em>Borang Program Masjid</em> (borang yang ditanda "Papar sebagai slaid") — teks slaid dan papar / sembunyi ditetapkan dalam borang itu.</p>';
	echo '<p><button class="button button-primary button-hero"><i class="fa-solid fa-floppy-disk"></i> Simpan susunan &amp; tetapan</button> <a class="button button-hero" target="_blank" href="' . esc_url( home_url( '/' ) ) . '"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka laman utama</a></p></div>';

	echo '<div><h2>Tetapan</h2><table class="form-table" role="presentation">'
		. '<tr><th>Masa setiap slaid</th><td><input type="number" min="3" max="30" class="small-text" name="psl[selang]" value="' . (int) $s['selang'] . '"> saat</td></tr>'
		. '<tr><th>Slaid aluan</th><td><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . PSL_CPT . '&page=psl-aluan' ) ) . '"><i class="fa-solid fa-pen"></i> Sunting slaid aluan</a><p class="description">Slaid "Selamat Datang": tajuk, lencana, butang dan gambar.</p></td></tr>';
	if ( ! $theme ) {
		echo '<tr><th>Warna latar slaid</th><td><label>Gelap <input type="color" name="psl[warna1]" value="' . esc_attr( $s['warna1'] ) . '"></label> &nbsp; <label>Terang <input type="color" name="psl[warna2]" value="' . esc_attr( $s['warna2'] ) . '"></label><p class="description">Kecerunan latar di belakang slaid.</p></td></tr>'
			. '<tr><th>Warna aksen</th><td><input type="color" name="psl[aksen]" value="' . esc_attr( $s['aksen'] ) . '"><p class="description">Butang utama dan ikon.</p></td></tr>';
	}
	echo '<tr><th>Ikon Font Awesome</th><td><select name="psl[fontawesome]">';
	foreach ( [ 'auto' => 'Automatik (muat jika tema belum ada)', 'cdn' => 'Sentiasa muat dari jsDelivr', 'off' => 'Jangan muat' ] as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['fontawesome'], $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select></td></tr>';
	if ( current_user_can( 'manage_options' ) ) {
		echo '<tr><th>Nyahpasang</th><td><label><input type="checkbox" name="psl[padam_data]" value="1"' . checked( $s['padam_data'], 1, false ) . '> Padam semua slaid dan tetapan apabila plugin <strong>dipadam</strong></label><p class="description">Gambar dalam Media Library tidak dipadam.</p></td></tr>';
	}
	echo '</table></div></div></form></div>';
}

add_action( 'admin_notices', function () {
	if ( ! get_transient( 'psl_welcome' ) || ! current_user_can( PSL_CAP ) ) { return; }
	delete_transient( 'psl_welcome' );
	echo '<div class="notice notice-success is-dismissible"><p><strong>Slaid Utama Masjid diaktifkan.</strong> <a href="' . esc_url( admin_url( 'post-new.php?post_type=' . PSL_CPT ) ) . '">Tambah slaid pertama</a>, kemudian lihat <a href="' . esc_url( admin_url( 'edit.php?post_type=' . PSL_CPT . '&page=psl-tetapan' ) ) . '">cara memaparkannya</a>.</p></div>';
} );
add_filter( 'plugin_action_links_' . plugin_basename( PSL_FILE ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . PSL_CPT . '&page=psl-tetapan' ) ) . '">Tetapan</a>' );
	return $l;
} );

/* ================================================================= Slaid Aluan editor */

function psl_page_aluan() {
	if ( ! current_user_can( PSL_CAP ) ) { wp_die( 'Tiada kebenaran.' ); }
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && check_admin_referer( 'psl_aluan' ) ) {
		if ( ! empty( $_POST['psl_asal'] ) ) {
			delete_option( 'psl_aluan' );
			echo '<div class="notice notice-success is-dismissible"><p>Slaid aluan dikembalikan kepada asal dan tidak lagi dipaparkan sehingga disimpan semula.</p></div>';
		} else {
			$in = isset( $_POST['psl'] ) && is_array( $_POST['psl'] ) ? wp_unslash( $_POST['psl'] ) : [];
			update_option( 'psl_aluan', psl_sanitize_aluan( $in ), false );
			echo '<div class="notice notice-success is-dismissible"><p>Slaid aluan disimpan. <a target="_blank" href="' . esc_url( add_query_arg( 'psl_pratonton', 'aluan', home_url( '/' ) ) ) . '">Pratonton</a></p></div>';
		}
	}
	$a   = psl_aluan();
	$f   = fn( $k ) => esc_attr( (string) $a[ $k ] );
	$sty = psl_button_styles();
	echo '<div class="wrap psl-wrap"><h1><i class="fa-solid fa-mosque"></i> Slaid Aluan</h1><p class="description psl-mb">Slaid "Selamat Datang" di laman utama. Slaid ini mula dipaparkan selepas anda klik <strong>Simpan</strong> (dan "Papar" ditanda di Susunan &amp; Tetapan). Kosongkan medan untuk tidak memaparkannya. Kedudukan slaid ini diatur di <a href="' . esc_url( admin_url( 'edit.php?post_type=' . PSL_CPT . '&page=psl-tetapan' ) ) . '">Susunan &amp; Tetapan</a>.</p>';
	echo '<form method="post" class="psl-aluan-form">' . wp_nonce_field( 'psl_aluan', '_wpnonce', true, false ) . '<div class="psl-grid psl-grid-aluan"><div>';
	echo '<p><label class="psl-label" for="psl-jawi">Tulisan Jawi (atas tajuk)</label><input id="psl-jawi" class="widefat" dir="rtl" name="psl[jawi]" value="' . $f( 'jawi' ) . '"></p>';
	foreach ( [ 1, 2 ] as $n ) {
		echo '<div class="psl-btn-row"><p><label class="psl-label">Lencana ' . $n . '</label><input class="widefat" name="psl[l' . $n . '_teks]" value="' . $f( "l{$n}_teks" ) . '" placeholder="cth. Laman Web Rasmi"></p>'
			. '<p><label class="psl-label">Ikon <span class="psl-ico-prev"><i class="' . esc_attr( psl_icon_class( $a[ "l{$n}_ikon" ] ) ) . '"></i></span></label><input class="widefat psl-ico" name="psl[l' . $n . '_ikon]" value="' . esc_attr( str_replace( 'fa-solid ', '', $a[ "l{$n}_ikon" ] ) ) . '" placeholder="cth. fa-star-and-crescent"></p></div>';
	}
	echo '<p><label class="psl-label" for="psl-tajuk">Tajuk besar</label><textarea id="psl-tajuk" class="widefat" rows="2" name="psl[tajuk]">' . esc_textarea( $a['tajuk'] ) . '</textarea><span class="description">Tekan Enter untuk baris baharu.</span></p>';
	echo '<p><label class="psl-label" for="psl-teks">Teks ringkas</label><textarea id="psl-teks" class="widefat" rows="3" name="psl[teks]">' . esc_textarea( $a['teks'] ) . '</textarea></p>';
	echo '<h2>Butang (hingga 4)</h2><p class="description">Pautan boleh ditulis sebagai <code>/sumbangan/</code> (halaman dalam laman ini) atau alamat penuh. Ikon dari <a href="https://fontawesome.com/search?ic=free" target="_blank" rel="noopener">Font Awesome</a>, cth. <code>fa-clock</code>. Kosongkan teks untuk membuang butang.</p>';
	echo '<table class="widefat striped psl-btn-table"><thead><tr><th class="c-t">Teks</th><th class="c-u">Pautan</th><th class="c-i">Ikon</th><th class="c-g">Gaya</th></tr></thead><tbody>';
	for ( $i = 0; $i < 4; $i++ ) {
		$b = $a['butang'][ $i ] ?? [ 'teks' => '', 'url' => '', 'ikon' => '', 'gaya' => 'garis' ];
		echo '<tr><td><input class="widefat" name="psl[butang][' . $i . '][teks]" value="' . esc_attr( $b['teks'] ) . '"></td>'
			. '<td><input class="widefat" name="psl[butang][' . $i . '][url]" value="' . esc_attr( $b['url'] ) . '" placeholder="/halaman/"></td>'
			. '<td><span class="psl-ico-prev"><i class="' . esc_attr( psl_icon_class( $b['ikon'] ) ) . '"></i></span><input class="psl-ico" name="psl[butang][' . $i . '][ikon]" value="' . esc_attr( str_replace( 'fa-solid ', '', $b['ikon'] ) ) . '"></td><td><select class="widefat" name="psl[butang][' . $i . '][gaya]">';
		foreach ( $sty as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $b['gaya'], $k, false ) . '>' . esc_html( $v[0] ) . '</option>'; }
		echo '</select></td></tr>';
	}
	echo '</tbody></table></div><div>';
	psl_media_field( 'gambar', $a['gambar'], 'Gambar di sebelah kanan (pilihan)', 'Gambar menegak paling sesuai (cth. 432×800), contohnya foto bangunan masjid. Tanpa gambar, slaid hanya memaparkan teks.' );
	echo '<p><label><input type="checkbox" name="psl[logo]" value="1"' . checked( $a['logo'], 1, false ) . '> Papar logo laman di atas gambar</label><br><span class="description">Logo dari <em>Penampilan → Sesuaikan → Identiti Laman</em> (logo atau ikon laman).</span></p>';
	echo '<p><label class="psl-label" for="psl-kap">Kapsyen di bawah gambar</label><input id="psl-kap" class="widefat" name="psl[kapsyen]" value="' . $f( 'kapsyen' ) . '"></p>';
	echo '<p class="psl-actions"><button class="button button-primary button-hero"><i class="fa-solid fa-floppy-disk"></i> Simpan</button> <a class="button button-hero" target="_blank" href="' . esc_url( add_query_arg( 'psl_pratonton', 'aluan', home_url( '/' ) ) ) . '"><i class="fa-solid fa-eye"></i> Pratonton</a></p>';
	echo '<p><button class="button-link psl-reset" name="psl_asal" value="1" onclick="return confirm(\'Kembalikan slaid aluan kepada kandungan asal?\')"><i class="fa-solid fa-rotate-left"></i> Kembalikan kepada asal</button></p>';
	echo '</div></div></form></div>';
}
