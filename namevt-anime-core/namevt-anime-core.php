<?php
/**
 * Plugin Name:       Namevt Anime Core
 * Plugin URI:        https://namevt.com/
 * Description:       Namevt Anime teması için anime, sezon, bölüm, kullanıcı listeleri ve izleme ilerlemesi veri katmanı.
 * Version:           1.4.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Namevt
 * Copyright:         2026 Namevt
 * Text Domain:       namevt-anime-core
 * Domain Path:       /languages
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'NVA_CORE_VERSION', '1.4.2' );
define( 'NVA_CORE_FILE', __FILE__ );
define( 'NVA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'NVA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once NVA_CORE_DIR . 'includes/class-nva-core-content.php';
require_once NVA_CORE_DIR . 'includes/class-nva-core-permalinks.php';
require_once NVA_CORE_DIR . 'includes/class-nva-core-admin.php';
require_once NVA_CORE_DIR . 'includes/class-nva-core-user-library.php';
require_once NVA_CORE_DIR . 'includes/class-nva-core-demo.php';
require_once NVA_CORE_DIR . 'includes/class-nva-core-privacy.php';
require_once NVA_CORE_DIR . 'includes/class-nva-core-contact.php';

/**
 * Starts the plugin after all plugins are available.
 *
 * @return void
 */
function nva_core_load_textdomain() {
	load_plugin_textdomain( 'namevt-anime-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

/**
 * Starts the plugin after all plugins are available.
 *
 * @return void
 */
function nva_core_bootstrap() {
	nva_core_load_textdomain();

	NVA_Core_Content::init();
	NVA_Core_Permalinks::init();
	NVA_Core_Admin::init();
	NVA_Core_User_Library::init();
	NVA_Core_Demo::init();
	NVA_Core_Privacy::init();
	NVA_Core_Contact::init();
}
add_action( 'plugins_loaded', 'nva_core_bootstrap' );

/**
 * Registers rewrite rules on activation.
 *
 * @return void
 */
function nva_core_activate() {
	nva_core_load_textdomain();
	NVA_Core_Permalinks::init();
	NVA_Core_Content::register_content_types();
	NVA_Core_Permalinks::register_rewrite_rules();
	NVA_Core_Contact::register_post_type();
	NVA_Core_Privacy::ensure_page();
	flush_rewrite_rules();
	NVA_Core_Permalinks::mark_rewrite_rules_current();
}
register_activation_hook( __FILE__, 'nva_core_activate' );

/**
 * Flushes plugin rewrite rules on deactivation.
 *
 * @return void
 */
function nva_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'nva_core_deactivate' );
