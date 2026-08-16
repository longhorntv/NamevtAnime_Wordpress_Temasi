<?php
/**
 * Template Name: Namevt Profil ve Listeler
 *
 * @package NamevtAnime
 */

get_header();
$logged_in = is_user_logged_in();
$user      = $logged_in ? wp_get_current_user() : null;
$state     = $logged_in && class_exists( 'NVA_Core_User_Library' ) ? NVA_Core_User_Library::get_state( get_current_user_id() ) : array();
$tabs      = array(
	'favorites' => array( __( 'Favorilerim', 'namevt-anime' ), 'heart', 'nva_anime' ),
	'watchlist' => array( __( 'Daha Sonra İzle', 'namevt-anime' ), 'bookmark', 'nva_anime' ),
	'watched'   => array( __( 'İzlenenler', 'namevt-anime' ), 'check', 'nva_episode' ),
	'history'   => array( __( 'İzleme Geçmişi', 'namevt-anime' ), 'clock', 'nva_episode' ),
);
?>
<main id="primary" class="nva-main nva-profile-page" data-nva-profile-page>
	<section class="nva-profile-hero">
		<div class="nva-container nva-profile-hero__inner">
			<div class="nva-profile-avatar"><?php echo get_avatar( $logged_in ? $user->ID : 0, 112, '', '', array( 'loading' => 'eager' ) ); ?></div>
			<div><p class="nva-eyebrow"><?php echo $logged_in ? esc_html__( 'Namevt hesabı', 'namevt-anime' ) : esc_html__( 'Yerel profil', 'namevt-anime' ); ?></p><h1 data-nva-profile-name><?php echo $logged_in ? esc_html( $user->display_name ) : esc_html__( 'Misafir İzleyici', 'namevt-anime' ); ?></h1><p><?php echo $logged_in ? esc_html__( 'Listeleriniz ve izleme ilerlemeniz bu hesaba güvenli biçimde kaydediliyor.', 'namevt-anime' ) : esc_html__( 'Listeleriniz bu tarayıcıda tutulur. Giriş yaptığınızda hesabınızla birleştirilir.', 'namevt-anime' ); ?></p></div>
			<div class="nva-profile-hero__actions">
				<?php if ( $logged_in ) : ?><a class="nva-button nva-button--secondary" href="<?php echo esc_url( nva_get_profile_url( 'settings' ) ); ?>"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Hesap Ayarları', 'namevt-anime' ); ?></a><a class="nva-text-link" href="<?php echo esc_url( wp_logout_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Çıkış Yap', 'namevt-anime' ); ?></a><?php else : ?><a class="nva-button nva-button--primary" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" data-nva-login-open><?php esc_html_e( 'Giriş Yap', 'namevt-anime' ); ?></a><?php if ( get_option( 'users_can_register' ) ) : ?><a class="nva-button nva-button--secondary" href="<?php echo esc_url( nva_get_registration_url() ); ?>" <?php echo nva_can_inline_register() ? 'data-nva-register-open' : ''; ?>><?php esc_html_e( 'Kayıt Ol', 'namevt-anime' ); ?></a><?php endif; ?><?php endif; ?>
			</div>
		</div>
	</section>

	<div class="nva-container nva-profile-layout">
		<nav class="nva-profile-tabs" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e( 'Profil bölümleri', 'namevt-anime' ); ?>">
			<?php foreach ( $tabs as $key => $tab ) : ?><button id="nva-profile-tab-<?php echo esc_attr( $key ); ?>" type="button" role="tab" aria-controls="nva-profile-panel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo 'favorites' === $key ? 'true' : 'false'; ?>" data-nva-profile-tab="<?php echo esc_attr( $key ); ?>" class="<?php echo 'favorites' === $key ? 'is-active' : ''; ?>"><?php echo nva_icon( $tab[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $tab[0] ); ?></span><i data-nva-profile-count="<?php echo esc_attr( $key ); ?>">0</i></button><?php endforeach; ?>
			<button id="nva-profile-tab-comments" type="button" role="tab" aria-controls="nva-profile-panel-comments" aria-selected="false" data-nva-profile-tab="comments"><?php echo nva_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Yorumlarım', 'namevt-anime' ); ?></span></button>
			<button id="nva-profile-tab-privacy" type="button" role="tab" aria-controls="nva-profile-panel-privacy" aria-selected="false" data-nva-profile-tab="privacy"><?php echo nva_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Gizlilik', 'namevt-anime' ); ?></span></button>
			<button id="nva-profile-tab-settings" type="button" role="tab" aria-controls="nva-profile-panel-settings" aria-selected="false" data-nva-profile-tab="settings"><?php echo nva_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Hesap Ayarları', 'namevt-anime' ); ?></span></button>
		</nav>

		<div class="nva-profile-content">
			<?php foreach ( $tabs as $key => $tab ) : ?>
				<section id="nva-profile-panel-<?php echo esc_attr( $key ); ?>" class="nva-profile-panel<?php echo 'favorites' === $key ? ' is-active' : ''; ?>" role="tabpanel" aria-labelledby="nva-profile-tab-<?php echo esc_attr( $key ); ?>" data-nva-profile-panel="<?php echo esc_attr( $key ); ?>" <?php echo 'favorites' === $key ? '' : 'hidden'; ?>>
					<header class="nva-section-heading"><div><p class="nva-eyebrow"><?php esc_html_e( 'Kişisel kütüphane', 'namevt-anime' ); ?></p><h2><?php echo esc_html( $tab[0] ); ?></h2></div><button class="nva-button nva-button--ghost nva-button--small" type="button" data-nva-clear-list="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Listeyi Temizle', 'namevt-anime' ); ?></button></header>
					<div class="nva-profile-grid <?php echo in_array( $key, array( 'watched', 'history' ), true ) ? 'nva-profile-grid--episodes' : ''; ?>" data-nva-profile-cards="<?php echo esc_attr( $key ); ?>">
						<?php
						$ids = array();
						$history_times = array();
						if ( $logged_in ) {
							if ( 'history' === $key ) {
								foreach ( $state['history'] ?? array() as $entry ) {
									$episode_id = absint( is_array( $entry ) ? ( $entry['episode_id'] ?? 0 ) : 0 );
									if ( $episode_id ) {
										$ids[]                        = $episode_id;
										$history_times[ $episode_id ] = absint( $entry['viewed_at'] ?? 0 );
									}
								}
							} else {
								$ids = array_values( array_filter( array_map( 'absint', $state[ $key ] ?? array() ) ) );
							}
						}
						if ( $ids ) {
							$list_query = new WP_Query( array( 'post_type' => $tab[2], 'post_status' => 'publish', 'post__in' => $ids, 'orderby' => 'post__in', 'posts_per_page' => 100 ) );
							while ( $list_query->have_posts() ) {
								$list_query->the_post();
								get_template_part(
									'template-parts/' . ( 'nva_episode' === $tab[2] ? 'episode' : 'anime' ),
									'card',
									array( 'timestamp' => $history_times[ get_the_ID() ] ?? 0 )
								);
							}
							wp_reset_postdata();
						} else {
							get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Bu liste henüz boş', 'namevt-anime' ), 'message' => __( 'İçerik kartlarındaki liste düğmelerini kullandığınızda burada görünür.', 'namevt-anime' ) ) );
						}
						?>
					</div>
				</section>
			<?php endforeach; ?>

			<section id="nva-profile-panel-comments" class="nva-profile-panel" role="tabpanel" aria-labelledby="nva-profile-tab-comments" data-nva-profile-panel="comments" hidden>
				<header class="nva-section-heading"><div><p class="nva-eyebrow"><?php esc_html_e( 'Topluluk', 'namevt-anime' ); ?></p><h2><?php esc_html_e( 'Yorumlarım', 'namevt-anime' ); ?></h2></div></header>
				<?php if ( $logged_in ) : $comments = get_comments( array( 'user_id' => $user->ID, 'number' => 30, 'status' => 'approve' ) ); ?>
					<?php if ( $comments ) : ?><div class="nva-user-comments"><?php foreach ( $comments as $comment ) : ?><article><div><a href="<?php echo esc_url( get_comment_link( $comment ) ); ?>"><?php echo esc_html( get_the_title( $comment->comment_post_ID ) ); ?></a><time datetime="<?php echo esc_attr( get_comment_date( DATE_W3C, $comment ) ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time></div><p><?php echo esc_html( wp_trim_words( $comment->comment_content, 35 ) ); ?></p></article><?php endforeach; ?></div><?php else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Henüz yorumunuz yok', 'namevt-anime' ) ) ); endif; ?>
				<?php else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Yorumlarınızı görmek için giriş yapın', 'namevt-anime' ) ) ); endif; ?>
			</section>

			<section id="nva-profile-panel-privacy" class="nva-profile-panel" role="tabpanel" aria-labelledby="nva-profile-tab-privacy" data-nva-profile-panel="privacy" hidden>
				<header class="nva-section-heading"><div><p class="nva-eyebrow"><?php esc_html_e( 'Hesap ve veri', 'namevt-anime' ); ?></p><h2><?php esc_html_e( 'Gizlilik Ayarları', 'namevt-anime' ); ?></h2></div></header>
				<div class="nva-privacy-grid"><article><h3><?php esc_html_e( 'Yerel İzleme Verisi', 'namevt-anime' ); ?></h3><p><?php esc_html_e( 'Giriş yapmadığınızda listeler ve ilerleme yalnızca bu tarayıcıdaki localStorage alanında tutulur.', 'namevt-anime' ); ?></p><button class="nva-button nva-button--secondary" type="button" data-nva-clear-local><?php esc_html_e( 'Bu Tarayıcıdaki Veriyi Temizle', 'namevt-anime' ); ?></button></article><article><h3><?php esc_html_e( 'Hesap Verileri', 'namevt-anime' ); ?></h3><p><?php esc_html_e( 'Giriş yaptığınızda listeleriniz hesabınıza kaydedilir. Görünen adınızı, e-postanızı ve parolanızı bu sayfadan yönetebilirsiniz.', 'namevt-anime' ); ?></p><?php if ( $logged_in ) : ?><a class="nva-button nva-button--secondary" href="<?php echo esc_url( nva_get_profile_url( 'settings' ) ); ?>"><?php esc_html_e( 'Hesap Ayarlarını Aç', 'namevt-anime' ); ?></a><?php else : ?><a class="nva-button nva-button--secondary" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" data-nva-login-open><?php esc_html_e( 'Giriş Yap', 'namevt-anime' ); ?></a><?php endif; ?></article><article><h3><?php esc_html_e( 'Gizlilik Politikası', 'namevt-anime' ); ?></h3><p><?php esc_html_e( 'Site hesabı, yerel izleme, iletişim formu ve NamevtAnime tarayıcı eklentisinin veri işleme ayrıntılarını inceleyin.', 'namevt-anime' ); ?></p><a class="nva-text-link" href="<?php echo esc_url( nva_get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Gizlilik Politikası', 'namevt-anime' ); ?></a></article></div>
			</section>

			<section id="nva-profile-panel-settings" class="nva-profile-panel" role="tabpanel" aria-labelledby="nva-profile-tab-settings" data-nva-profile-panel="settings" hidden>
				<header class="nva-section-heading"><div><p class="nva-eyebrow"><?php esc_html_e( 'Profil ve güvenlik', 'namevt-anime' ); ?></p><h2><?php esc_html_e( 'Hesap Ayarları', 'namevt-anime' ); ?></h2></div></header>
				<?php if ( $logged_in ) : ?>
					<div class="nva-account-settings">
						<aside class="nva-account-summary"><div class="nva-account-summary__avatar"><?php echo get_avatar( $user->ID, 96, '', '', array( 'loading' => 'lazy' ) ); ?></div><strong data-nva-account-name><?php echo esc_html( $user->display_name ); ?></strong><span>@<?php echo esc_html( $user->user_login ); ?></span><p><?php esc_html_e( 'Kullanıcı adınız değiştirilemez. Profilinizde görünen adı ve güvenlik bilgilerinizi yan taraftan güncelleyebilirsiniz.', 'namevt-anime' ); ?></p></aside>
						<form class="nva-account-form" data-nva-account-form novalidate>
							<div class="nva-account-form__grid"><label><span><?php esc_html_e( 'Görünen ad', 'namevt-anime' ); ?></span><input type="text" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="name" maxlength="100" required></label><label><span><?php esc_html_e( 'E-posta adresi', 'namevt-anime' ); ?></span><input type="email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email" required></label></div>
							<label><span><?php esc_html_e( 'Hakkımda', 'namevt-anime' ); ?></span><textarea name="description" rows="5" maxlength="2000" placeholder="<?php esc_attr_e( 'Anime zevkiniz veya profiliniz hakkında kısa bir not…', 'namevt-anime' ); ?>"><?php echo esc_textarea( $user->description ); ?></textarea></label>
							<div class="nva-account-form__security"><div><span><?php echo nva_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><div><strong><?php esc_html_e( 'Güvenlik', 'namevt-anime' ); ?></strong><p><?php esc_html_e( 'E-posta veya parola değiştiriyorsanız mevcut parolanızı girmeniz gerekir.', 'namevt-anime' ); ?></p></div></div><label><span><?php esc_html_e( 'Mevcut parola', 'namevt-anime' ); ?></span><input type="password" name="current_password" autocomplete="current-password" maxlength="4096"></label><div class="nva-account-form__grid"><label><span><?php esc_html_e( 'Yeni parola', 'namevt-anime' ); ?></span><input type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="4096" placeholder="<?php esc_attr_e( 'Değiştirmeyecekseniz boş bırakın', 'namevt-anime' ); ?>"></label><label><span><?php esc_html_e( 'Yeni parola tekrar', 'namevt-anime' ); ?></span><input type="password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="4096"></label></div></div>
							<p class="nva-form-status" data-nva-account-status role="status" aria-live="polite" hidden></p>
							<div class="nva-account-form__actions"><button class="nva-button nva-button--primary" type="submit" data-nva-account-submit><?php echo nva_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Değişiklikleri Kaydet', 'namevt-anime' ); ?></span></button></div>
						</form>
					</div>
				<?php else : ?>
					<div class="nva-account-guest"><span><?php echo nva_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h3><?php esc_html_e( 'Hesap ayarlarını açmak için giriş yapın', 'namevt-anime' ); ?></h3><p><?php esc_html_e( 'Giriş yaptıktan sonra profil ve güvenlik bilgilerinizi bu sayfadan yönetebilirsiniz.', 'namevt-anime' ); ?></p><a class="nva-button nva-button--primary" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" data-nva-login-open><?php esc_html_e( 'Giriş Yap', 'namevt-anime' ); ?></a></div>
				<?php endif; ?>
			</section>
		</div>
	</div>
</main>
<?php get_footer(); ?>
