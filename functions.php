<?php
/**
 * Namevt Anime theme bootstrap.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

define( 'NVA_THEME_VERSION', '1.4.2' );
define( 'NVA_THEME_DIR', get_template_directory() );
define( 'NVA_THEME_URI', get_template_directory_uri() );

require_once NVA_THEME_DIR . '/inc/setup.php';
require_once NVA_THEME_DIR . '/inc/helpers.php';
require_once NVA_THEME_DIR . '/inc/customizer.php';
require_once NVA_THEME_DIR . '/inc/ajax.php';
require_once NVA_THEME_DIR . '/inc/seo.php';
require_once NVA_THEME_DIR . '/inc/comments.php';
