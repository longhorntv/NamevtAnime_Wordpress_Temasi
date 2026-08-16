<?php
/**
 * Site footer.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;
?>
<footer class="nva-footer">
	<div class="nva-container nva-footer__grid">
		<div class="nva-footer__brand">
			<a class="nva-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<span class="nva-brand__mark" aria-hidden="true">N</span>
				<span class="nva-brand__type"><strong>NAMEVT</strong><small>ANIME</small></span>
			</a>
			<p><?php echo esc_html( get_theme_mod( 'nva_footer_text', __( 'Anime dünyasını hızlı, erişilebilir ve kişiselleştirilmiş bir izleme deneyimiyle keşfedin.', 'namevt-anime' ) ) ); ?></p>
			<div class="nva-socials" aria-label="<?php esc_attr_e( 'Sosyal medya', 'namevt-anime' ); ?>">
				<?php foreach ( array( 'instagram', 'youtube', 'discord', 'x' ) as $network ) : $url = get_theme_mod( 'nva_social_' . $network, '' ); ?>
					<?php if ( $url ) : ?><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><span class="screen-reader-text"><?php echo esc_html( ucfirst( $network ) ); ?></span><?php echo esc_html( strtoupper( substr( $network, 0, 1 ) ) ); ?></a><?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php for ( $index = 1; $index <= 3; $index++ ) : ?>
			<div class="nva-footer__column">
				<?php if ( is_active_sidebar( 'footer-' . $index ) ) : dynamic_sidebar( 'footer-' . $index ); elseif ( 1 === $index ) : ?>
					<h2 class="nva-footer-widget__title"><?php esc_html_e( 'Keşfet', 'namevt-anime' ); ?></h2>
					<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'nva-footer-menu', 'fallback_cb' => false, 'depth' => 1 ) ); ?>
				<?php elseif ( 2 === $index ) : ?>
					<h2 class="nva-footer-widget__title"><?php esc_html_e( 'Hesabım', 'namevt-anime' ); ?></h2>
					<ul class="nva-footer-menu"><li><a href="<?php echo esc_url( nva_get_profile_url() ); ?>"><?php esc_html_e( 'Favoriler ve Listeler', 'namevt-anime' ); ?></a></li><li><?php if ( is_user_logged_in() ) : ?><a href="<?php echo esc_url( nva_get_profile_url( 'settings' ) ); ?>"><?php esc_html_e( 'Hesap Ayarları', 'namevt-anime' ); ?></a><?php else : ?><a href="<?php echo esc_url( wp_login_url( nva_get_profile_url( 'settings' ) ) ); ?>" data-nva-login-open><?php esc_html_e( 'Hesap Ayarları', 'namevt-anime' ); ?></a><?php endif; ?></li></ul>
				<?php else : ?>
					<h2 class="nva-footer-widget__title"><?php esc_html_e( 'Bilgi', 'namevt-anime' ); ?></h2>
					<ul class="nva-footer-menu"><li><a href="<?php echo esc_url( get_privacy_policy_url() ?: nva_get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Gizlilik', 'namevt-anime' ); ?></a></li><li><a href="<?php echo esc_url( nva_get_contact_url() ); ?>"><?php esc_html_e( 'İletişim', 'namevt-anime' ); ?></a></li></ul>
				<?php endif; ?>
			</div>
		<?php endfor; ?>
	</div>
	<div class="nva-container nva-footer__bottom">
		<p><?php echo esc_html( str_replace( '{year}', gmdate( 'Y' ), get_theme_mod( 'nva_footer_copyright', '© {year} Namevt. ' . __( 'Tüm hakları saklıdır.', 'namevt-anime' ) ) ) ); ?></p>
	</div>
</footer>

<nav class="nva-bottom-nav" aria-label="<?php esc_attr_e( 'Mobil hızlı menü', 'namevt-anime' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo nva_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Ana Sayfa', 'namevt-anime' ); ?></span></a>
	<?php if ( post_type_exists( 'nva_anime' ) ) : ?><a href="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>"><?php echo nva_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Animeler', 'namevt-anime' ); ?></span></a><?php endif; ?>
	<button type="button" data-nva-search-open><?php echo nva_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Ara', 'namevt-anime' ); ?></span></button>
	<a href="<?php echo esc_url( nva_get_profile_url() ); ?>"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Profil', 'namevt-anime' ); ?></span></a>
</nav>

<div class="nva-toast-region" data-nva-toasts aria-live="polite" aria-atomic="true"></div>
<div class="nva-lightbox" data-nva-lightbox hidden><button type="button" data-nva-lightbox-close aria-label="<?php esc_attr_e( 'Kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><div class="nva-lightbox__content" data-nva-lightbox-content></div></div>

<?php if ( ! is_user_logged_in() ) : ?>
	<div class="nva-modal nva-login-modal" data-nva-login-modal hidden>
		<div class="nva-modal__backdrop" data-nva-login-close></div>
		<div class="nva-login-modal__panel" role="dialog" aria-modal="true" aria-labelledby="nva-login-title" aria-describedby="nva-login-description">
			<div class="nva-login-modal__art" aria-hidden="true">
				<span class="nva-login-modal__orb nva-login-modal__orb--one"></span><span class="nva-login-modal__orb nva-login-modal__orb--two"></span>
				<div class="nva-login-modal__brand"><span class="nva-brand__mark">N</span><strong>NAMEVT <small>ANIME</small></strong></div>
				<div><span class="nva-login-modal__tag"><?php esc_html_e( 'Kişisel izleme alanın', 'namevt-anime' ); ?></span><h2><?php esc_html_e( 'Hikâyene kaldığın yerden devam et.', 'namevt-anime' ); ?></h2><p><?php esc_html_e( 'Listelerin, favorilerin ve izleme ilerlemen hesabınla birlikte güvende kalsın.', 'namevt-anime' ); ?></p></div>
			</div>
			<div class="nva-login-modal__form-wrap">
				<header><div><p class="nva-eyebrow"><?php esc_html_e( 'Tekrar hoş geldin', 'namevt-anime' ); ?></p><h2 id="nva-login-title"><?php esc_html_e( 'Hesabına Giriş Yap', 'namevt-anime' ); ?></h2><p id="nva-login-description"><?php esc_html_e( 'Sayfadan ayrılmadan güvenli biçimde giriş yapabilirsin.', 'namevt-anime' ); ?></p></div><button class="nva-icon-button" type="button" data-nva-login-close aria-label="<?php esc_attr_e( 'Giriş penceresini kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></header>
				<form data-nva-login-form novalidate>
					<label><span><?php esc_html_e( 'Kullanıcı adı veya e-posta', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="text" name="login" autocomplete="username" maxlength="100" required></span></label>
					<label><span><?php esc_html_e( 'Parola', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="password" name="password" autocomplete="current-password" required><button type="button" data-nva-password-toggle aria-label="<?php esc_attr_e( 'Parolayı göster', 'namevt-anime' ); ?>"><?php echo nva_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></span></label>
					<div class="nva-login-modal__options"><label class="nva-login-remember"><input type="checkbox" name="remember" value="1"><span><?php esc_html_e( 'Beni hatırla', 'namevt-anime' ); ?></span></label><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Parolamı unuttum', 'namevt-anime' ); ?></a></div>
					<?php nva_render_auth_hcaptcha( 'login' ); ?>
					<p class="nva-form-status" data-nva-login-status role="status" aria-live="polite" hidden></p>
					<button class="nva-button nva-button--primary nva-button--large" type="submit" data-nva-login-submit><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Giriş Yap', 'namevt-anime' ); ?></span></button>
				</form>
				<?php if ( get_option( 'users_can_register' ) ) : ?>
					<div class="nva-login-modal__register-cta" data-nva-register-cta>
						<div>
							<strong><?php esc_html_e( 'Henüz hesabın yok mu?', 'namevt-anime' ); ?></strong>
							<span><?php esc_html_e( 'Favorilerini ve izleme geçmişini hesabında sakla.', 'namevt-anime' ); ?></span>
						</div>
						<a class="nva-button nva-button--secondary" href="<?php echo esc_url( nva_get_registration_url() ); ?>" <?php echo nva_can_inline_register() ? 'data-nva-register-open' : ''; ?>><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Kayıt Ol', 'namevt-anime' ); ?></span></a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php if ( nva_can_inline_register() ) : get_template_part( 'template-parts/auth', 'register-modal' ); endif; ?>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
