<?php
/**
 * Runs when the plugin is DELETED from wp-admin (not on deactivate).
 * Slides are only removed if "Padam semua slaid …" was ticked in Susunan & Tetapan. Media Library images are never deleted.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$s = get_option( 'psl_settings' );
delete_site_transient( 'psl_gh_release' );
if ( empty( $s['padam_data'] ) ) { return; }

foreach ( get_posts( [ 'post_type' => 'mp_slaid', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] ) as $id ) {
	wp_delete_post( $id, true );
}
delete_option( 'psl_settings' );
delete_option( 'psl_aluan' );
foreach ( wp_roles()->role_objects as $role ) { $role->remove_cap( 'psl_urus' ); }
