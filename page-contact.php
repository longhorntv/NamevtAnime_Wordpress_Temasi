<?php
/**
 * Template Name: İletişim
 *
 * @package NamevtAnime
 */

$status       = isset( $_GET['nva_contact'] ) ? sanitize_key( wp_unslash( $_GET['nva_contact'] ) ) : '';
$current_user = wp_get_current_user();
$logged_in    = is_user_logged_in();
$hcaptcha     = nva_hcaptcha_is_available();
$messages     = array(
	'success' => array( 'success', __( 'Mesajınız güvenli biçimde alındı. Gerekli görülürse e-posta adresiniz üzerinden sizinle iletişime geçilecektir.', 'namevt-anime' ) ),
	'invalid' => array( 'error', __( 'Mesaj gönderilemedi. Lütfen zorunlu alanları ve e-posta adresini kontrol edip tekrar deneyin.', 'namevt-anime' ) ),
	'wait'    => array( 'error', __( 'Çok kısa sürede birden fazla gönderim yaptınız. Lütfen bir süre bekleyip tekrar deneyin.', 'namevt-anime' ) ),
	'captcha' => array( 'error', __( 'Mesajı göndermek için lütfen hCaptcha insan doğrulamasını tamamlayın.', 'namevt-anime' ) ),
	'error'   => array( 'error', __( 'Mesaj şu anda kaydedilemedi. Lütfen daha sonra tekrar deneyin.', 'namevt-anime' ) ),
);

get_header();
?>
<main id="primary" class="nva-main nva-container nva-content-shell nva-contact-page">
	<section class="nva-contact-card" aria-labelledby="nva-contact-title">
		<div class="nva-contact-intro">
			<span class="nva-contact-intro__icon" aria-hidden="true"><?php echo nva_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<p class="nva-eyebrow"><?php esc_html_e( 'Namevt destek', 'namevt-anime' ); ?></p>
			<h1 id="nva-contact-title"><?php esc_html_e( 'Bizimle İletişime Geçin', 'namevt-anime' ); ?></h1>
			<p><?php esc_html_e( 'Görüş, öneri, telif haklarınız veya siteyle ilgili bir sorun için formu doldurun. Mesajınız yalnız Namevt yöneticileri tarafından görülür.', 'namevt-anime' ); ?></p>
			<ul class="nva-contact-points">
				<li><?php echo nva_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'E-posta adresiniz herkese açık gösterilmez.', 'namevt-anime' ); ?></span></li>
				<li><?php echo nva_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Yanıt gerekiyorsa yönetici size e-posta üzerinden ulaşır.', 'namevt-anime' ); ?></span></li>
			</ul>
		</div>

		<div class="nva-contact-form-wrap" id="nva-contact-form">
			<header><p class="nva-eyebrow"><?php esc_html_e( 'Mesaj gönderin', 'namevt-anime' ); ?></p><h2><?php esc_html_e( 'Size nasıl yardımcı olabiliriz?', 'namevt-anime' ); ?></h2><p><?php esc_html_e( 'Yıldızlı alanların tamamı zorunludur.', 'namevt-anime' ); ?></p></header>
			<?php if ( isset( $messages[ $status ] ) ) : ?>
				<p class="nva-form-status is-<?php echo esc_attr( $messages[ $status ][0] ); ?>" role="status" aria-live="polite"><?php echo esc_html( $messages[ $status ][1] ); ?></p>
			<?php endif; ?>

			<?php if ( class_exists( 'NVA_Core_Contact' ) ) : ?>
				<form class="nva-contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="nva_contact_submit">
					<?php wp_nonce_field( 'nva_contact_submit', 'nva_contact_nonce' ); ?>
					<div class="nva-contact-form__grid">
						<label for="nva-contact-name"><span><?php esc_html_e( 'Ad Soyad *', 'namevt-anime' ); ?></span><input id="nva-contact-name" type="text" name="nva_contact_name" value="<?php echo $logged_in ? esc_attr( $current_user->display_name ) : ''; ?>" autocomplete="name" minlength="2" maxlength="100" required></label>
						<label for="nva-contact-email"><span><?php esc_html_e( 'E-posta Adresi *', 'namevt-anime' ); ?></span><input id="nva-contact-email" type="email" name="nva_contact_email" value="<?php echo $logged_in ? esc_attr( $current_user->user_email ) : ''; ?>" autocomplete="email" inputmode="email" maxlength="190" required></label>
					</div>
					<label for="nva-contact-subject"><span><?php esc_html_e( 'Konu *', 'namevt-anime' ); ?></span><input id="nva-contact-subject" type="text" name="nva_contact_subject" minlength="3" maxlength="160" required></label>
					<label for="nva-contact-message"><span><?php esc_html_e( 'Mesajınız *', 'namevt-anime' ); ?></span><textarea id="nva-contact-message" name="nva_contact_message" rows="8" minlength="10" maxlength="5000" required></textarea></label>
					<label class="nva-contact-consent" for="nva-contact-consent"><input id="nva-contact-consent" type="checkbox" name="nva_contact_consent" value="1" required><span><?php esc_html_e( 'Adımın, e-posta adresimin ve mesajımın iletişim amacıyla saklanmasını kabul ediyorum.', 'namevt-anime' ); ?></span></label>
					<label class="nva-contact-honeypot" aria-hidden="true" for="nva-contact-website"><span>Website</span><input id="nva-contact-website" type="text" name="nva_contact_website" value="" tabindex="-1" autocomplete="off"></label>
					<?php nva_render_contact_hcaptcha(); ?>
					<div class="nva-contact-form__actions"><button class="nva-button nva-button--primary" type="submit"><?php echo nva_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Mesajı Gönder', 'namevt-anime' ); ?></span></button></div>
				</form>
			<?php else : ?>
				<p class="nva-form-status is-error" role="alert"><?php esc_html_e( 'İletişim formunu kullanmak için Namevt Anime Core eklentisinin etkin olması gerekir.', 'namevt-anime' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php get_footer(); ?>
