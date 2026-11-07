<?php
/**
 * Plugin Name:       Slaid Utama Masjid
 * Plugin URI:        https://github.com/mohdneotech/slaid-masjid
 * Description:       Slaid hero untuk laman utama masjid / surau — AJK muat naik poster, foto atau banner, tambah tajuk & butang, jadualkan tarikh paparan dan susun dengan seret. Paparkan dengan shortcode [slaid_masjid] pada mana-mana tema. Slaid pendaftaran daripada Borang Program Masjid ditambah secara automatik.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Mohd Nordin Hussain
 * Author URI:        https://mohdnordin.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       slaid-masjid
 */

defined( 'ABSPATH' ) || exit;

// Another copy (e.g. the older site-specific "Perepat Slaid" build) is already loaded — stand down instead of fataling.
if ( defined( 'PSL_VER' ) ) {
	register_activation_hook( __FILE__, function () {
		wp_die( 'Sila nyahaktifkan plugin lama (Perepat Slaid) dahulu, kemudian aktifkan plugin ini. Semua slaid akan dikekalkan.', 'Plugin lama masih aktif', [ 'back_link' => true ] );
	} );
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p><strong>Slaid Utama Masjid:</strong> satu lagi plugin slaid (fungsi <code>psl_*</code>) sedang aktif. Nyahaktifkan plugin lama dahulu — semua slaid akan dikekalkan.</p></div>';
	} );
	return;
}

define( 'PSL_VER', '1.1.0' );
define( 'PSL_FILE', __FILE__ );
define( 'PSL_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSL_URL', plugin_dir_url( __FILE__ ) );
define( 'PSL_CAP', 'psl_urus' );
define( 'PSL_CPT', 'mp_slaid' );
define( 'PSL_REPO', 'mohdneotech/slaid-masjid' );

require_once PSL_DIR . 'includes/core.php';
require_once PSL_DIR . 'includes/aluan.php';
require_once PSL_DIR . 'includes/front.php';
require_once PSL_DIR . 'includes/class-github-updater.php';
if ( is_admin() ) { require_once PSL_DIR . 'includes/admin.php'; }
if ( is_admin() || wp_doing_cron() ) { new PSL_GitHub_Updater( __FILE__, PSL_REPO, PSL_VER ); }

register_activation_hook( __FILE__, function () {
	foreach ( (array) apply_filters( 'psl_roles', [ 'administrator', 'editor', 'pk_ajk' ] ) as $r ) { if ( $role = get_role( $r ) ) { $role->add_cap( PSL_CAP ); } }
	if ( false === get_option( 'psl_settings' ) ) { add_option( 'psl_settings', psl_default_settings(), '', false ); }
	set_transient( 'psl_welcome', 1, HOUR_IN_SECONDS );
} );

add_action( 'init', function () {
	register_post_type( PSL_CPT, [
		'labels'          => [
			'name' => 'Slaid Utama', 'singular_name' => 'Slaid', 'menu_name' => 'Slaid Utama',
			'add_new' => '+ Tambah Slaid', 'add_new_item' => 'Tambah Slaid Baharu', 'edit_item' => 'Sunting Slaid',
			'all_items' => 'Semua Slaid', 'not_found' => 'Tiada slaid lagi. Klik "+ Tambah Slaid".', 'not_found_in_trash' => 'Tiada slaid dalam tong sampah.',
		],
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'show_in_rest'    => false,
		'menu_position'   => 25,
		'menu_icon'       => 'dashicons-images-alt2',
		'supports'        => [ 'title' ],
		'capability_type' => 'mp_slaid',
		'map_meta_cap'    => false,
		'capabilities'    => array_fill_keys( [ 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'edit_published_posts', 'create_posts', 'delete_private_posts', 'edit_private_posts' ], PSL_CAP ),
	] );
} );
