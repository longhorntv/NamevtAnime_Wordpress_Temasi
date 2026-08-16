<?php
/**
 * Theme setup, assets and WordPress integrations.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers theme supports and menus.
 *
 * @return void
 */
function nva_theme_setup() {
	load_theme_textdomain( 'namevt-anime', NVA_THEME_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 260,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'custom-background',
		array(
			'default-color' => '16151d',
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Ana Menü', 'namevt-anime' ),
			'footer'  => __( 'Footer Menü', 'namevt-anime' ),
			'mobile'  => __( 'Mobil Alt Menü', 'namevt-anime' ),
		)
	);

	add_image_size( 'nva-poster', 480, 680, true );
	add_image_size( 'nva-card', 420, 236, true );
	add_image_size( 'nva-episode', 640, 360, true );
	add_image_size( 'nva-backdrop', 1920, 900, true );
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'after_setup_theme', 'nva_theme_setup' );

/**
 * Registers footer widget columns.
 *
 * @return void
 */
function nva_register_sidebars() {
	for ( $index = 1; $index <= 3; $index++ ) {
		register_sidebar(
			array(
				'name'          => sprintf( __( 'Footer Sütun %d', 'namevt-anime' ), $index ),
				'id'            => 'footer-' . $index,
				'before_widget' => '<section id="%1$s" class="nva-footer-widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="nva-footer-widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'nva_register_sidebars' );

/**
 * Determines whether an episode needs the bundled HLS runtime.
 *
 * Premium Dailymotion rows are stored as editorial media URLs and become HLS
 * only after the browser extension resolves them, so they must be considered
 * here as well as explicit .m3u8 rows.
 *
 * @param int $episode_id Episode post ID.
 * @return bool
 */
function nva_episode_needs_hls( $episode_id ) {
	if ( ! function_exists( 'nva_core_get_sources' ) ) {
		return false;
	}

	foreach ( nva_core_get_sources( $episode_id ) as $source ) {
		if ( isset( $source['kind'] ) && 'hls' === $source['kind'] ) {
			return true;
		}
		if (
			get_option( 'nva_core_premium_servers', false )
			&& function_exists( 'nva_core_get_premium_provider' )
			&& isset( $source['url'] )
			&& 'dailymotion' === nva_core_get_premium_provider( $source['url'] )
		) {
			return true;
		}
	}

	return false;
}

/**
 * Enqueues lean page-specific assets.
 *
 * @return void
 */
function nva_enqueue_assets() {
	$main_css_path  = NVA_THEME_DIR . '/assets/css/main.css';
	$theme_js_path  = NVA_THEME_DIR . '/assets/js/theme.js';
	$main_css_ver   = file_exists( $main_css_path ) ? NVA_THEME_VERSION . '.' . filemtime( $main_css_path ) : NVA_THEME_VERSION;
	$theme_js_ver   = file_exists( $theme_js_path ) ? NVA_THEME_VERSION . '.' . filemtime( $theme_js_path ) : NVA_THEME_VERSION;

	wp_enqueue_style( 'namevt-anime-style', get_stylesheet_uri(), array(), NVA_THEME_VERSION );
	wp_enqueue_style( 'namevt-anime-main', NVA_THEME_URI . '/assets/css/main.css', array( 'namevt-anime-style' ), $main_css_ver );

	wp_enqueue_script( 'namevt-anime-theme', NVA_THEME_URI . '/assets/js/theme.js', array(), $theme_js_ver, true );
	wp_script_add_data( 'namevt-anime-theme', 'strategy', 'defer' );

	$state = array();
	if ( is_user_logged_in() && class_exists( 'NVA_Core_User_Library' ) ) {
		$state = NVA_Core_User_Library::get_state( get_current_user_id() );
	}

	wp_localize_script(
		'namevt-anime-theme',
		'NVATheme',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'nva_frontend' ),
			'loginNonce'   => wp_create_nonce( 'nva_auth_login' ),
			'registerNonce' => wp_create_nonce( 'nva_auth_register' ),
			'accountNonce' => is_user_logged_in() ? wp_create_nonce( 'nva_account_update_' . get_current_user_id() ) : '',
			'loggedIn'     => is_user_logged_in(),
			'userState'    => $state,
			'defaultTheme' => get_theme_mod( 'nva_default_theme', 'dark' ),
			'profileUrl'   => nva_get_profile_url(),
			'placeholder'  => nva_placeholder_url(),
			'premiumExtChrome'  => get_option( 'nva_core_premium_ext_chrome', '' ),
			'premiumExtFirefox' => get_option( 'nva_core_premium_ext_firefox', '' ),
			'premiumExtOpera'   => get_option( 'nva_core_premium_ext_opera', '' ),
			'strings'      => array(
				'added'          => __( 'Listeye eklendi.', 'namevt-anime' ),
				'removed'        => __( 'Listeden kaldırıldı.', 'namevt-anime' ),
				'error'          => __( 'İşlem tamamlanamadı. Lütfen tekrar deneyin.', 'namevt-anime' ),
				'empty'          => __( 'Henüz burada içerik yok.', 'namevt-anime' ),
				'loading'        => __( 'Yükleniyor…', 'namevt-anime' ),
				'merged'         => __( 'Yerel listeniz hesabınızla birleştirildi.', 'namevt-anime' ),
				'continueWatch'  => __( 'İzlemeye devam et', 'namevt-anime' ),
				'darkTheme'      => __( 'Koyu temaya geç', 'namevt-anime' ),
				'lightTheme'     => __( 'Açık temaya geç', 'namevt-anime' ),
				'play'           => __( 'Oynat', 'namevt-anime' ),
				'pause'          => __( 'Duraklat', 'namevt-anime' ),
				'mute'           => __( 'Sesi kapat', 'namevt-anime' ),
				'unmute'         => __( 'Sesi aç', 'namevt-anime' ),
				'playerLoading'  => __( 'Video hazırlanıyor…', 'namevt-anime' ),
				'playerError'    => __( 'Video kaynağı yüklenemedi. Bağlantı, CORS veya kaynak izinlerini kontrol edin.', 'namevt-anime' ),
				'playerPremiumError' => __( 'Video servisine bağlanılamadı. Lütfen daha sonra tekrar deneyin.', 'namevt-anime' ),
				'playerConnectingPremium' => __( 'Premium sunuculara bağlanılıyor...', 'namevt-anime' ),
				'playerExtRequired' => __( 'Premium bağlantı kurulamadı. Video oynatıcı eklentisi eksik.', 'namevt-anime' ),
				'hlsUnsupported' => __( 'Bu tarayıcı HLS oynatmayı desteklemiyor.', 'namevt-anime' ),
				'captionsOff'    => __( 'Altyazı Kapalı', 'namevt-anime' ),
				'qualityAuto'    => __( 'Otomatik', 'namevt-anime' ),
				'signIn'         => __( 'Giriş Yap', 'namevt-anime' ),
				'signingIn'      => __( 'Giriş yapılıyor…', 'namevt-anime' ),
				'register'       => __( 'Kayıt Ol', 'namevt-anime' ),
				'registering'    => __( 'Hesap oluşturuluyor…', 'namevt-anime' ),
				'passwordMismatch' => __( 'Parola alanları eşleşmiyor.', 'namevt-anime' ),
				'showPassword'   => __( 'Parolayı göster', 'namevt-anime' ),
				'hidePassword'   => __( 'Parolayı gizle', 'namevt-anime' ),
			),
		)
	);

	if ( is_post_type_archive( 'nva_anime' ) || is_tax( array( 'nva_genre', 'nva_studio', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform' ) ) ) {
		$archive_path = NVA_THEME_DIR . '/assets/js/archive.js';
		$archive_ver  = file_exists( $archive_path ) ? NVA_THEME_VERSION . '.' . filemtime( $archive_path ) : NVA_THEME_VERSION;
		wp_enqueue_script( 'namevt-anime-archive', NVA_THEME_URI . '/assets/js/archive.js', array( 'namevt-anime-theme' ), $archive_ver, true );
		wp_script_add_data( 'namevt-anime-archive', 'strategy', 'defer' );
	}

	if ( is_singular( 'nva_episode' ) && ! nva_password_protected_post_id( get_queried_object_id() ) ) {
		$player_path         = NVA_THEME_DIR . '/assets/js/player.js';
		$player_ver          = file_exists( $player_path ) ? NVA_THEME_VERSION . '.' . filemtime( $player_path ) : NVA_THEME_VERSION;
		$player_dependencies = array( 'namevt-anime-theme' );
		$needs_hls = nva_episode_needs_hls( get_queried_object_id() );
		if ( $needs_hls ) {
			wp_enqueue_script( 'namevt-anime-hls', NVA_THEME_URI . '/assets/vendor/hls/hls.min.js', array(), '1.6.16', true );
			wp_script_add_data( 'namevt-anime-hls', 'strategy', 'defer' );
			$player_dependencies[] = 'namevt-anime-hls';
		}
		wp_enqueue_script( 'namevt-anime-player', NVA_THEME_URI . '/assets/js/player.js', $player_dependencies, $player_ver, true );
		wp_script_add_data( 'namevt-anime-player', 'strategy', 'defer' );
	}

	if ( is_page_template( 'page-profile.php' ) ) {
		$profile_path = NVA_THEME_DIR . '/assets/js/profile.js';
		$profile_ver  = file_exists( $profile_path ) ? NVA_THEME_VERSION . '.' . filemtime( $profile_path ) : NVA_THEME_VERSION;
		wp_enqueue_script( 'namevt-anime-profile', NVA_THEME_URI . '/assets/js/profile.js', array( 'namevt-anime-theme' ), $profile_ver, true );
		wp_script_add_data( 'namevt-anime-profile', 'strategy', 'defer' );
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'nva_enqueue_assets' );

/**
 * Adds useful body classes without exposing user data.
 *
 * @param array $classes Existing classes.
 * @return array
 */
function nva_body_classes( $classes ) {
	$classes[] = 'nva-site';
	$classes[] = 'nva-default-' . sanitize_html_class( get_theme_mod( 'nva_default_theme', 'dark' ) );
	if ( is_singular( 'nva_episode' ) ) {
		$classes[] = 'nva-watch-page';
	}
	return $classes;
}
add_filter( 'body_class', 'nva_body_classes' );

/**
 * Uses descriptive archive titles for the anime content type.
 *
 * @param string $title Archive title.
 * @return string
 */
function nva_archive_title( $title ) {
	if ( is_post_type_archive( 'nva_anime' ) ) {
		return __( 'Tüm Animeler', 'namevt-anime' );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'nva_archive_title' );

/**
 * Flushes theme rewrite-dependent URLs after activation.
 *
 * @return void
 */
function nva_after_switch_theme() {
	nva_ensure_profile_page();
	nva_ensure_contact_page();
	if ( class_exists( 'NVA_Core_Privacy' ) ) {
		NVA_Core_Privacy::ensure_page();
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'nva_after_switch_theme' );

/**
 * Creates the theme-owned profile page when it does not exist.
 *
 * @return int Profile page ID, or zero when creation failed.
 */
function nva_ensure_profile_page() {
	$profile_id = function_exists( 'nva_get_profile_page_id' ) ? nva_get_profile_page_id() : 0;
	if ( $profile_id ) {
		return $profile_id;
	}
	$candidate = get_page_by_path( 'profil', OBJECT, 'page' );
	if ( $candidate && 'trash' !== get_post_status( $candidate ) && 'page-profile.php' === get_page_template_slug( $candidate->ID ) ) {
		$updated = wp_update_post( array( 'ID' => $candidate->ID, 'post_status' => 'publish' ), true );
		if ( ! is_wp_error( $updated ) ) {
			return absint( $candidate->ID );
		}
	}

	$profile_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Profilim', 'namevt-anime' ),
			'post_name'    => 'profil',
			'post_content' => '',
		),
		true
	);
	if ( is_wp_error( $profile_id ) ) {
		return 0;
	}

	update_post_meta( $profile_id, '_wp_page_template', 'page-profile.php' );
	return absint( $profile_id );
}

/**
 * Repairs a missing profile page once after upgrades and whenever it is removed.
 *
 * @return void
 */
function nva_maybe_ensure_profile_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( NVA_THEME_VERSION === get_option( 'nva_profile_page_schema' ) && nva_get_profile_page_id() ) {
		return;
	}
	if ( nva_ensure_profile_page() ) {
		update_option( 'nva_profile_page_schema', NVA_THEME_VERSION, false );
	}
}
add_action( 'admin_init', 'nva_maybe_ensure_profile_page' );

/**
 * Creates the theme-owned contact page without overwriting existing content.
 *
 * @return int Contact page ID, or zero when creation failed.
 */
function nva_ensure_contact_page() {
	$contact_id = function_exists( 'nva_get_contact_page_id' ) ? nva_get_contact_page_id() : 0;
	if ( $contact_id ) {
		return $contact_id;
	}

	$candidate = get_page_by_path( 'iletisim', OBJECT, 'page' );
	if ( $candidate ) {
		if ( 'trash' !== get_post_status( $candidate->ID ) ) {
			update_post_meta( $candidate->ID, '_wp_page_template', 'page-contact.php' );
		}
		return absint( $candidate->ID );
	}

	$contact_id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => __( 'İletişim', 'namevt-anime' ),
			'post_name'      => 'iletisim',
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $contact_id ) ) {
		return 0;
	}

	update_post_meta( $contact_id, '_wp_page_template', 'page-contact.php' );
	return absint( $contact_id );
}

/**
 * Adds the contact page once when this capability first reaches an installation.
 *
 * @return void
 */
function nva_maybe_ensure_contact_page() {
	if ( ! current_user_can( 'manage_options' ) || NVA_THEME_VERSION === get_option( 'nva_contact_page_schema' ) ) {
		return;
	}
	if ( nva_ensure_contact_page() ) {
		update_option( 'nva_contact_page_schema', NVA_THEME_VERSION, false );
	}
}
add_action( 'admin_init', 'nva_maybe_ensure_contact_page' );

/**
 * Keeps regular viewers inside the theme-owned account experience.
 *
 * Authors and administrators retain the WordPress toolbar because they use it
 * for content management; subscriber-level accounts do not need wp-admin
 * profile shortcuts on the public site.
 *
 * @param bool $show Whether WordPress would show the toolbar.
 * @return bool
 */
function nva_frontend_admin_bar_visibility( $show ) {
	if ( ! is_admin() && is_user_logged_in() && ! current_user_can( 'edit_posts' ) ) {
		return false;
	}
	return $show;
}
add_filter( 'show_admin_bar', 'nva_frontend_admin_bar_visibility' );

/**
 * Shows an admin notice when the portable data plugin is missing.
 *
 * @return void
 */
function nva_core_dependency_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$core_missing  = ! post_type_exists( 'nva_anime' );
	$core_outdated = defined( 'NVA_CORE_VERSION' ) && version_compare( NVA_CORE_VERSION, NVA_THEME_VERSION, '<' );
	if ( ! $core_missing && ! $core_outdated ) {
		return;
	}
	?>
	<div class="notice notice-warning"><p><strong><?php esc_html_e( 'Namevt Anime:', 'namevt-anime' ); ?></strong>
		<?php if ( $core_outdated ) : ?>
			<?php printf( esc_html__( 'Tema ve Core sürümleri eşleşmiyor. Premium oynatıcı için Namevt Anime Core %s veya daha yeni bir sürüme güncelleyin.', 'namevt-anime' ), esc_html( NVA_THEME_VERSION ) ); ?>
		<?php else : ?>
			<?php esc_html_e( 'Anime, sezon, bölüm ve kullanıcı listeleri için Namevt Anime Core eklentisini kurup etkinleştirin.', 'namevt-anime' ); ?>
		<?php endif; ?>
	</p></div>
	<?php
}
add_action( 'admin_notices', 'nva_core_dependency_notice' );
