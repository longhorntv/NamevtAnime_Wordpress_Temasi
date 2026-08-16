<?php
/**
 * Inline account registration dialog.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="nva-modal nva-login-modal nva-register-modal" data-nva-register-modal hidden>
	<div class="nva-modal__backdrop" data-nva-register-close></div>
	<div class="nva-login-modal__panel nva-register-modal__panel" role="dialog" aria-modal="true" aria-labelledby="nva-register-title" aria-describedby="nva-register-description">
		<div class="nva-login-modal__art" aria-hidden="true">
			<span class="nva-login-modal__orb nva-login-modal__orb--one"></span><span class="nva-login-modal__orb nva-login-modal__orb--two"></span>
			<div class="nva-login-modal__brand"><span class="nva-brand__mark">N</span><strong>NAMEVT <small>ANIME</small></strong></div>
			<div><span class="nva-login-modal__tag"><?php esc_html_e( 'Yeni bir başlangıç', 'namevt-anime' ); ?></span><h2><?php esc_html_e( 'Anime yolculuğunu hesabınla sakla.', 'namevt-anime' ); ?></h2><p><?php esc_html_e( 'Favorilerin, listelerin ve izleme ilerlemen tüm cihazlarında seninle kalsın.', 'namevt-anime' ); ?></p></div>
		</div>
		<div class="nva-login-modal__form-wrap">
			<header><div><p class="nva-eyebrow"><?php esc_html_e( 'Namevt hesabı', 'namevt-anime' ); ?></p><h2 id="nva-register-title"><?php esc_html_e( 'Hesabını Oluştur', 'namevt-anime' ); ?></h2><p id="nva-register-description"><?php esc_html_e( 'Bilgilerini doldur; hesabın bu sayfadan ayrılmadan hazırlansın.', 'namevt-anime' ); ?></p></div><button class="nva-icon-button" type="button" data-nva-register-close aria-label="<?php esc_attr_e( 'Kayıt penceresini kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></header>
			<form class="nva-register-form" data-nva-register-form novalidate>
				<div class="nva-register-form__grid">
					<label><span><?php esc_html_e( 'Görünen ad', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="text" name="display_name" autocomplete="name" maxlength="100" required></span></label>
					<label><span><?php esc_html_e( 'Kullanıcı adı', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="text" name="username" autocomplete="username" minlength="3" maxlength="60" required></span></label>
				</div>
				<label><span><?php esc_html_e( 'E-posta adresi', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="email" name="email" autocomplete="email" maxlength="100" required></span></label>
				<div class="nva-register-form__grid">
					<label><span><?php esc_html_e( 'Parola', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="4096" required><button type="button" data-nva-password-toggle aria-label="<?php esc_attr_e( 'Parolayı göster', 'namevt-anime' ); ?>"><?php echo nva_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></span></label>
					<label><span><?php esc_html_e( 'Parola tekrar', 'namevt-anime' ); ?></span><span class="nva-login-field"><?php echo nva_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><input type="password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="4096" required></span></label>
				</div>
				<label class="nva-auth-honeypot" aria-hidden="true" tabindex="-1"><span>Website</span><input type="text" name="website" tabindex="-1" autocomplete="off"></label>
				<?php nva_render_auth_hcaptcha( 'register' ); ?>
				<p class="nva-form-status" data-nva-register-status role="status" aria-live="polite" hidden></p>
				<button class="nva-button nva-button--primary nva-button--large" type="submit" data-nva-register-submit><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Kayıt Ol', 'namevt-anime' ); ?></span></button>
			</form>
			<p class="nva-login-modal__register"><?php esc_html_e( 'Zaten hesabın var mı?', 'namevt-anime' ); ?> <a href="<?php echo esc_url( wp_login_url( nva_get_profile_url() ) ); ?>" data-nva-login-open><?php esc_html_e( 'Giriş yap', 'namevt-anime' ); ?></a></p>
		</div>
	</div>
</div>
