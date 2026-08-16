<?php
/**
 * Site header.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;
$default_mode = get_theme_mod( 'nva_default_theme', 'dark' );
$html_mode    = in_array( $default_mode, array( 'dark', 'light' ), true ) ? $default_mode : 'dark';
?>
<!doctype html>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr( $html_mode ); ?>" data-theme-default="<?php echo esc_attr( $default_mode ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="<?php echo esc_attr( get_theme_mod( 'nva_color_primary', '#dd9218' ) ); ?>">
	<script>(function(){try{var t=localStorage.getItem('nva-theme');if(!t&&document.documentElement.dataset.themeDefault==='system'){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';}if(t==='light'||t==='dark'){document.documentElement.dataset.theme=t;}}catch(e){}}());</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text nva-skip-link" href="#primary"><?php esc_html_e( 'Ana içeriğe geç', 'namevt-anime' ); ?></a>

<header class="nva-header" data-nva-header>
	<div class="nva-container nva-header__inner">
		<a class="nva-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php if ( has_custom_logo() ) : ?>
				<span class="nva-brand__custom"><?php the_custom_logo(); ?></span>
			<?php else : ?>
				<span class="nva-brand__mark" aria-hidden="true"><img class="nva-brand__mark-image" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/namevtanime-logo.png' ) ); ?>" alt="" width="256" height="256" decoding="async"></span>
				<span class="nva-brand__type"><strong>NAMEVT</strong><small>ANIME</small></span>
			<?php endif; ?>
		</a>

		<nav class="nva-desktop-nav" aria-label="<?php esc_attr_e( 'Ana menü', 'namevt-anime' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'nva-menu', 'fallback_cb' => 'nva_menu_fallback', 'depth' => 2 ) ); ?>
		</nav>

		<div class="nva-header__actions">
			<button class="nva-icon-button" type="button" data-nva-search-open aria-label="<?php esc_attr_e( 'Aramayı aç', 'namevt-anime' ); ?>"><?php echo nva_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<button class="nva-icon-button" type="button" data-nva-theme-toggle aria-label="<?php esc_attr_e( 'Görünümü değiştir', 'namevt-anime' ); ?>"><span data-nva-theme-icon><?php echo nva_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></button>
			<?php if ( is_user_logged_in() ) : ?>
				<a class="nva-icon-button nva-account-link" href="<?php echo esc_url( nva_get_profile_url() ); ?>" aria-label="<?php esc_attr_e( 'Profilim', 'namevt-anime' ); ?>"><?php echo get_avatar( get_current_user_id(), 36, '', '', array( 'class' => 'nva-account-link__avatar', 'loading' => 'lazy' ) ); ?></a>
			<?php else : ?>
				<a class="nva-icon-button nva-account-link" href="<?php echo esc_url( wp_login_url( nva_get_profile_url() ) ); ?>" data-nva-login-open aria-label="<?php esc_attr_e( 'Giriş yap', 'namevt-anime' ); ?>"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
			<?php endif; ?>
			<button class="nva-icon-button nva-mobile-menu-button" type="button" data-nva-menu-open aria-controls="nva-mobile-drawer" aria-expanded="false" aria-label="<?php esc_attr_e( 'Menüyü aç', 'namevt-anime' ); ?>"><?php echo nva_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
	</div>
</header>

<div class="nva-search-overlay" data-nva-search-overlay hidden>
	<div class="nva-search-overlay__backdrop" data-nva-search-close></div>
	<div class="nva-search-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="nva-search-title">
		<div class="nva-search-overlay__head">
			<h2 id="nva-search-title"><?php esc_html_e( 'Anime Ara', 'namevt-anime' ); ?></h2>
			<button class="nva-icon-button" type="button" data-nva-search-close aria-label="<?php esc_attr_e( 'Aramayı kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
		<form class="nva-global-search" role="search" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ?: home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="nva-global-search-input"><?php esc_html_e( 'Anime adı', 'namevt-anime' ); ?></label>
			<?php echo nva_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input id="nva-global-search-input" type="search" name="s" value="" placeholder="<?php esc_attr_e( 'Anime adı, alternatif isim veya anahtar kelime…', 'namevt-anime' ); ?>" autocomplete="off">
			<button class="nva-button nva-button--primary" type="submit"><?php esc_html_e( 'Ara', 'namevt-anime' ); ?></button>
		</form>
		<p class="nva-search-overlay__hint"><?php esc_html_e( 'Tür, yıl, durum ve dil filtrelerine arşiv ekranından ulaşabilirsiniz.', 'namevt-anime' ); ?></p>
	</div>
</div>

<aside id="nva-mobile-drawer" class="nva-mobile-drawer" data-nva-menu hidden>
	<div class="nva-mobile-drawer__backdrop" data-nva-menu-close></div>
	<div class="nva-mobile-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="nva-mobile-menu-title">
		<div class="nva-mobile-drawer__head">
			<strong id="nva-mobile-menu-title"><?php esc_html_e( 'Menü', 'namevt-anime' ); ?></strong>
			<button class="nva-icon-button" type="button" data-nva-menu-close aria-label="<?php esc_attr_e( 'Menüyü kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
		</div>
		<nav aria-label="<?php esc_attr_e( 'Mobil menü', 'namevt-anime' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'nva-mobile-menu', 'fallback_cb' => 'nva_menu_fallback', 'depth' => 2 ) ); ?>
		</nav>
		<div class="nva-mobile-drawer__account">
			<?php if ( is_user_logged_in() ) : ?>
				<a class="nva-button nva-button--secondary" href="<?php echo esc_url( nva_get_profile_url() ); ?>"><?php esc_html_e( 'Profil ve Listelerim', 'namevt-anime' ); ?></a>
				<a class="nva-text-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Çıkış yap', 'namevt-anime' ); ?></a>
			<?php else : ?>
				<a class="nva-button nva-button--primary" href="<?php echo esc_url( wp_login_url( nva_get_profile_url() ) ); ?>" data-nva-login-open><?php esc_html_e( 'Giriş Yap', 'namevt-anime' ); ?></a>
				<?php if ( get_option( 'users_can_register' ) ) : ?><a class="nva-text-link" href="<?php echo esc_url( nva_get_registration_url() ); ?>" <?php echo nva_can_inline_register() ? 'data-nva-register-open' : ''; ?>><?php esc_html_e( 'Kayıt Ol', 'namevt-anime' ); ?></a><?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</aside>

<?php
/**
 * Default menu when the administrator has not assigned one.
 *
 * @return void
 */
function nva_menu_fallback() {
	?>
	<ul class="nva-menu">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ana Sayfa', 'namevt-anime' ); ?></a></li>
		<?php if ( post_type_exists( 'nva_anime' ) ) : ?><li><a href="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>"><?php esc_html_e( 'Animeler', 'namevt-anime' ); ?></a></li><?php endif; ?>
		<li><a href="<?php echo esc_url( nva_get_profile_url() ); ?>"><?php esc_html_e( 'Listelerim', 'namevt-anime' ); ?></a></li>
	</ul>
	<?php
}
