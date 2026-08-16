<?php
/**
 * Responsive watch page.
 *
 * @package NamevtAnime
 */

$nva_password_owner = nva_password_owner_post_id( get_queried_object_id() );
$nva_protected_post  = nva_password_protected_post_id( get_queried_object_id() );
if ( $nva_password_owner ) {
	nocache_headers();
}
if ( $nva_protected_post ) {
	add_filter( 'pre_get_document_title', static function () { return __( 'Korumalı içerik', 'namevt-anime' ); } );
	$nva_queried_post_id = absint( get_queried_object_id() );
	add_filter(
		'the_title',
		static function ( $title, $post_id ) use ( $nva_queried_post_id ) {
			return absint( $post_id ) === $nva_queried_post_id ? __( 'Korumalı içerik', 'namevt-anime' ) : $title;
		},
		PHP_INT_MAX,
		2
	);
}
get_header();
while ( have_posts() ) :
	the_post();
	$episode_id = get_the_ID();
	$anime_id   = nva_linked_anime_id( $episode_id );
	$protected_post_id = $nva_protected_post;
	if ( $protected_post_id ) :
		?>
		<main id="primary" class="nva-main">
			<div class="nva-container nva-content-shell">
				<article class="nva-protected-content">
					<p class="nva-eyebrow"><?php esc_html_e( 'Korumalı içerik', 'namevt-anime' ); ?></p>
					<h1><?php esc_html_e( 'Korumalı içerik', 'namevt-anime' ); ?></h1>
					<?php echo nva_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</article>
			</div>
		</main>
		<?php
		continue;
	endif;
	$season_id  = absint( get_post_meta( $episode_id, '_nva_season_id', true ) );
	$number     = get_post_meta( $episode_id, '_nva_episode_number', true );
	$previous   = nva_neighbor_episode_id( $episode_id, 'prev' );
	$next       = nva_neighbor_episode_id( $episode_id, 'next' );
	$season_num = get_post_meta( $season_id, '_nva_season_number', true ) ?: 1;
	$watch_backdrop_url   = nva_image_url( $anime_id, 'nva-backdrop', true );
	$player_poster_url    = nva_player_poster_url( $anime_id );
	$player_poster_custom = (bool) nva_player_default_poster_attachment_id();
	$intro_end  = max( 0, (float) get_post_meta( $episode_id, '_nva_intro_end', true ) );
	$ending_at  = max( 0, (float) get_post_meta( $episode_id, '_nva_ending_start', true ) );
	$sources    = function_exists( 'nva_core_get_sources' ) ? nva_core_get_sources( $episode_id ) : array();
	$valid             = array();
	$has_native_source = false;
	foreach ( $sources as $source ) {
		$markup = function_exists( 'nva_core_get_source_markup' ) ? nva_core_get_source_markup( $source ) : '';
		if ( $markup ) {
			if ( false !== strpos( $markup, '<div class="nva-native-player" data-nva-native-player' ) ) {
				$has_native_source = true;
			}
			$source['markup'] = $markup;
			$source['label']  = nva_public_source_label( $source['label'] );
			$valid[]          = $source;
		}
	}
	$player_intro_url     = $has_native_source && function_exists( 'nva_core_sanitize_intro_url' ) ? nva_core_sanitize_intro_url( get_option( 'nva_core_intro_url', '' ) ) : '';
	$player_intro_enabled = '' !== $player_intro_url && (bool) get_option( 'nva_core_intro_enabled', false );
	$seasons      = nva_get_seasons( $anime_id );
	$season_items = array();
	foreach ( $seasons as $season ) {
		$season_items[ $season->ID ] = nva_get_episodes( $anime_id, $season->ID );
	}
	$recent_anime = function_exists( 'nva_get_recent_anime' ) ? nva_get_recent_anime( 5, array( $anime_id ) ) : array();
	?>
	<main id="primary" class="nva-main nva-watch" data-nva-player-page data-episode-id="<?php echo esc_attr( $episode_id ); ?>" data-anime-id="<?php echo esc_attr( $anime_id ); ?>" data-next-url="<?php echo esc_url( $next ? get_permalink( $next ) : '' ); ?>" data-auto-next="<?php echo get_theme_mod( 'nva_player_auto_next', true ) ? '1' : '0'; ?>" data-player-title="<?php echo esc_attr( get_the_title( $anime_id ) ); ?>" data-player-episode-label="<?php echo esc_attr( sprintf( 'S%s B%s', $season_num, $number ) ); ?>" data-player-poster="<?php echo esc_url( $player_poster_url ); ?>" data-player-poster-custom="<?php echo $player_poster_custom ? '1' : '0'; ?>" data-player-intro-enabled="<?php echo $player_intro_enabled ? '1' : '0'; ?>" data-player-intro-url="<?php echo esc_url( $player_intro_url ); ?>" data-intro-end="<?php echo esc_attr( $intro_end ); ?>" data-ending-start="<?php echo esc_attr( $ending_at ); ?>" data-nva-view-post="<?php echo esc_attr( $episode_id ); ?>">
		<div class="nva-watch-backdrop" style="<?php echo esc_attr( '--nva-watch-image:' . nva_css_url_value( $watch_backdrop_url ) ); ?>" aria-hidden="true"></div>
		<div class="nva-container nva-watch__shell">
			<nav class="nva-breadcrumbs" aria-label="<?php esc_attr_e( 'İçerik yolu', 'namevt-anime' ); ?>"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ana Sayfa', 'namevt-anime' ); ?></a><span>/</span><a href="<?php echo esc_url( get_permalink( $anime_id ) ); ?>"><?php echo esc_html( get_the_title( $anime_id ) ); ?></a><span>/</span><span><?php printf( esc_html__( '%s. Bölüm', 'namevt-anime' ), esc_html( $number ) ); ?></span></nav>

			<div class="nva-watch-grid">
				<div class="nva-watch-main">
					<section class="nva-player-section" aria-labelledby="nva-player-title">
						<div class="nva-player-stage" data-nva-player-stage style="<?php echo esc_attr( '--nva-player-poster:' . nva_css_url_value( $player_poster_url ) ); ?>">
							<div class="nva-player-frame" data-nva-player-frame>
								<?php if ( $valid ) : echo $valid[0]['markup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php else : ?>
									<div class="nva-player-empty"><span><?php echo nva_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h2><?php esc_html_e( 'Kullanılabilir video kaynağı yok', 'namevt-anime' ); ?></h2><p><?php esc_html_e( 'Yönetici bu bölüm için izin verilen bir video kaynağı eklemelidir.', 'namevt-anime' ); ?></p></div>
								<?php endif; ?>
							</div>
							<?php foreach ( $valid as $source_index => $source ) : ?><template data-nva-source-template="<?php echo esc_attr( $source_index ); ?>"><?php echo $source['markup']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></template><?php endforeach; ?>
							<aside class="nva-player-episodes" data-nva-player-episodes role="dialog" aria-modal="true" aria-labelledby="nva-player-episodes-title" hidden>
								<button type="button" class="nva-player-episodes__backdrop" data-nva-player-episodes-close tabindex="-1" aria-label="<?php esc_attr_e( 'Sezon ve bölüm panelini kapat', 'namevt-anime' ); ?>"></button>
								<div class="nva-player-episodes__panel">
									<header><h2 id="nva-player-episodes-title"><?php esc_html_e( 'Sezon ve Bölümler', 'namevt-anime' ); ?></h2><button type="button" data-nva-player-episodes-close aria-label="<?php esc_attr_e( 'Kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></header>
									<div class="nva-player-episodes__content">
										<?php foreach ( $seasons as $season ) : $drawer_open = $season_id === $season->ID; $drawer_season_num = get_post_meta( $season->ID, '_nva_season_number', true ); ?>
											<section class="nva-player-season<?php echo $drawer_open ? ' is-open' : ''; ?>">
												<button type="button" class="nva-player-season__toggle" data-nva-player-season-toggle aria-expanded="<?php echo $drawer_open ? 'true' : 'false'; ?>" aria-controls="nva-player-season-<?php echo esc_attr( $season->ID ); ?>"><span><?php printf( esc_html__( '%s. Sezon', 'namevt-anime' ), esc_html( $drawer_season_num ) ); ?></span><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
												<div id="nva-player-season-<?php echo esc_attr( $season->ID ); ?>" class="nva-player-season__episodes" data-nva-player-season-episodes <?php echo $drawer_open ? '' : 'hidden'; ?>>
													<?php foreach ( $season_items[ $season->ID ] as $drawer_episode ) : $drawer_number = get_post_meta( $drawer_episode->ID, '_nva_episode_number', true ); ?>
														<a class="nva-player-episode<?php echo $episode_id === $drawer_episode->ID ? ' is-current' : ''; ?>" href="<?php echo esc_url( get_permalink( $drawer_episode->ID ) ); ?>" <?php echo $episode_id === $drawer_episode->ID ? 'aria-current="page"' : ''; ?>><?php printf( esc_html__( '%s. Bölüm', 'namevt-anime' ), esc_html( $drawer_number ) ); ?></a>
													<?php endforeach; ?>
												</div>
											</section>
										<?php endforeach; ?>
									</div>
								</div>
							</aside>
						</div>

						<div class="nva-player-toolbar">
							<div class="nva-player-toolbar__sources" role="group" aria-label="<?php esc_attr_e( 'Video kaynağı seç', 'namevt-anime' ); ?>">
								<?php foreach ( $valid as $source_index => $source ) : ?><button type="button" class="nva-source-button<?php echo 0 === $source_index ? ' is-active' : ''; ?>" data-nva-source="<?php echo esc_attr( $source_index ); ?>" data-source-name="<?php echo esc_attr( $source['label'] ); ?>" data-source-kind="<?php echo esc_attr( $source['kind'] ); ?>" aria-pressed="<?php echo 0 === $source_index ? 'true' : 'false'; ?>"><strong><?php echo esc_html( $source['label'] ); ?></strong><?php if ( $source['language'] || $source['audio'] ) : ?><small><?php echo esc_html( trim( $source['language'] . ' · ' . $source['audio'], ' ·' ) ); ?></small><?php endif; ?></button><?php endforeach; ?>
							</div>
							<div class="nva-player-toolbar__tools">
								<?php if ( get_theme_mod( 'nva_player_lights_button', true ) ) : ?><button type="button" data-nva-lights aria-pressed="false"><?php echo nva_icon( 'lightbulb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Işıkları Kapat', 'namevt-anime' ); ?></span></button><?php endif; ?>
								<button type="button" data-nva-fullscreen><?php echo nva_icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Tam Ekran', 'namevt-anime' ); ?></span></button>
								<?php if ( get_theme_mod( 'nva_player_source_report', true ) ) : ?><button type="button" data-nva-report-open><?php echo nva_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php esc_html_e( 'Hata Bildir', 'namevt-anime' ); ?></span></button><?php endif; ?>
							</div>
						</div>

						<input type="checkbox" data-nva-auto-next <?php checked( get_theme_mod( 'nva_player_auto_next', true ) ); ?> hidden>
					</section>

					<aside class="nva-watch-rail" aria-label="<?php esc_attr_e( 'Bölüm ve yeni anime listeleri', 'namevt-anime' ); ?>">
						<section class="nva-watch-sidebar" aria-labelledby="nva-episode-list-title">
							<div class="nva-watch-sidebar__head"><div><p class="nva-eyebrow"><?php esc_html_e( 'Bölüm listesi', 'namevt-anime' ); ?></p><h2 id="nva-episode-list-title"><?php echo esc_html( get_the_title( $anime_id ) ); ?></h2></div><a href="<?php echo esc_url( get_permalink( $anime_id ) ); ?>"><?php esc_html_e( 'Detay', 'namevt-anime' ); ?></a></div>
							<label class="nva-watch-sidebar__select"><span><?php esc_html_e( 'Sezon', 'namevt-anime' ); ?></span><select data-nva-watch-season><?php foreach ( $seasons as $season ) : ?><option value="<?php echo esc_attr( $season->ID ); ?>" <?php selected( $season_id, $season->ID ); ?>><?php printf( esc_html__( '%s. Sezon', 'namevt-anime' ), esc_html( get_post_meta( $season->ID, '_nva_season_number', true ) ) ); ?></option><?php endforeach; ?></select></label>
							<div class="nva-watch-sidebar__episodes"><?php foreach ( $seasons as $season ) : ?><div data-nva-watch-season-panel="<?php echo esc_attr( $season->ID ); ?>" <?php echo $season_id === $season->ID ? '' : 'hidden'; ?>><?php foreach ( $season_items[ $season->ID ] as $side_episode ) : $side_number = get_post_meta( $side_episode->ID, '_nva_episode_number', true ); ?><a class="nva-sidebar-episode<?php echo $episode_id === $side_episode->ID ? ' is-current' : ''; ?>" href="<?php echo esc_url( get_permalink( $side_episode->ID ) ); ?>" data-episode-id="<?php echo esc_attr( $side_episode->ID ); ?>" <?php echo $episode_id === $side_episode->ID ? 'aria-current="page"' : ''; ?>><span><?php echo esc_html( $side_number ); ?></span><div><strong><?php echo esc_html( get_the_title( $side_episode ) ); ?></strong><small><?php echo esc_html( nva_duration( get_post_meta( $side_episode->ID, '_nva_duration', true ) ) ); ?></small></div><i data-nva-progress-label></i></a><?php endforeach; ?></div><?php endforeach; ?></div>
						</section>

						<?php if ( $recent_anime ) : ?>
							<section class="nva-watch-latest" aria-labelledby="nva-watch-latest-title">
								<header class="nva-watch-latest__head"><h2 id="nva-watch-latest-title"><?php esc_html_e( 'Yeni Animeler', 'namevt-anime' ); ?></h2><a href="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>"><?php esc_html_e( 'Tümü', 'namevt-anime' ); ?></a></header>
								<div class="nva-watch-latest__list"><?php foreach ( $recent_anime as $recent ) : get_template_part( 'template-parts/anime', 'compact', array( 'anime_id' => $recent->ID ) ); endforeach; ?></div>
							</section>
						<?php endif; ?>
					</aside>

					<div class="nva-watch-lower">
					<div class="nva-episode-navigation" aria-label="<?php esc_attr_e( 'Bölüm geçişi', 'namevt-anime' ); ?>">
						<?php if ( $previous ) : ?><a class="nva-button nva-button--secondary" href="<?php echo esc_url( get_permalink( $previous ) ); ?>"><?php echo nva_icon( 'chevron-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><small><?php esc_html_e( 'Önceki', 'namevt-anime' ); ?></small><?php echo esc_html( get_the_title( $previous ) ); ?></span></a><?php else : ?><span></span><?php endif; ?>
						<?php if ( $next ) : ?><a class="nva-button nva-button--primary" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><span><small><?php esc_html_e( 'Sonraki', 'namevt-anime' ); ?></small><?php echo esc_html( get_the_title( $next ) ); ?></span><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a><?php endif; ?>
					</div>

					<article class="nva-watch-info">
						<div class="nva-watch-info__heading"><div><p class="nva-eyebrow"><?php printf( esc_html__( 'Sezon %1$s · Bölüm %2$s', 'namevt-anime' ), esc_html( $season_num ), esc_html( $number ) ); ?></p><h1 id="nva-player-title"><?php the_title(); ?></h1></div><div class="nva-watch-info__actions"><button class="nva-icon-button" type="button" data-nva-library-action="favorites" data-item-id="<?php echo esc_attr( $anime_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Animeyi favorilere ekle', 'namevt-anime' ); ?>"><?php echo nva_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><button class="nva-icon-button" type="button" data-nva-library-action="watchlist" data-item-id="<?php echo esc_attr( $anime_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Animeyi izleme listesine ekle', 'namevt-anime' ); ?>"><?php echo nva_icon( 'bookmark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></div></div>
						<div class="nva-watch-info__meta"><a href="<?php echo esc_url( get_permalink( $anime_id ) ); ?>"><?php echo esc_html( get_the_title( $anime_id ) ); ?></a><?php $duration = get_post_meta( $episode_id, '_nva_duration', true ); if ( $duration ) : ?><span><?php echo nva_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( nva_duration( $duration ) ); ?></span><?php endif; ?><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></div>
						<div class="nva-entry-content"><?php the_content(); ?></div>
						<?php if ( get_theme_mod( 'nva_player_mark_watched', true ) ) : ?><button class="nva-button nva-button--secondary" type="button" data-nva-library-action="watched" data-item-id="<?php echo esc_attr( $episode_id ); ?>" aria-pressed="false"><?php echo nva_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-nva-action-label><?php esc_html_e( 'İzlendi Olarak İşaretle', 'namevt-anime' ); ?></span></button><?php endif; ?>
					</article>

					<?php if ( $next ) : ?>
						<section class="nva-next-up" aria-labelledby="nva-next-title"><div><p class="nva-eyebrow"><?php esc_html_e( 'Sıradaki bölüm', 'namevt-anime' ); ?></p><h2 id="nva-next-title"><?php echo esc_html( get_the_title( $next ) ); ?></h2><p><?php esc_html_e( 'Otomatik geçiş açıksa video tamamlandığında bu bölüm açılır.', 'namevt-anime' ); ?></p><a class="nva-button nva-button--primary" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><?php esc_html_e( 'Şimdi İzle', 'namevt-anime' ); ?><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></div><div class="nva-next-up__image"><?php if ( has_post_thumbnail( $next ) ) : echo get_the_post_thumbnail( $next, 'nva-episode', array( 'loading' => 'lazy' ) ); else : ?><img src="<?php echo esc_url( NVA_THEME_URI . '/assets/images/placeholder-landscape.svg' ); ?>" alt="" loading="lazy" width="640" height="360"><?php endif; ?></div></section>
					<?php endif; ?>

					<?php if ( comments_open() || get_comments_number() ) : comments_template(); endif; ?>
					</div>
				</div>
			</div>
		</div>

		<?php if ( get_theme_mod( 'nva_player_source_report', true ) ) : ?>
			<div class="nva-modal" data-nva-report-modal hidden><div class="nva-modal__backdrop" data-nva-report-close></div><div class="nva-modal__panel" role="dialog" aria-modal="true" aria-labelledby="nva-report-title"><header><div><p class="nva-eyebrow"><?php esc_html_e( 'Bize bildir', 'namevt-anime' ); ?></p><h2 id="nva-report-title"><?php esc_html_e( 'Video Kaynağı Hatası', 'namevt-anime' ); ?></h2></div><button class="nva-icon-button" type="button" data-nva-report-close aria-label="<?php esc_attr_e( 'Kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></header><form data-nva-report-form><input type="hidden" name="episode_id" value="<?php echo esc_attr( $episode_id ); ?>"><label><?php esc_html_e( 'Kaynak', 'namevt-anime' ); ?><select name="source" required><?php foreach ( $valid as $source ) : ?><option value="<?php echo esc_attr( $source['label'] ); ?>"><?php echo esc_html( $source['label'] ); ?></option><?php endforeach; ?></select></label><label><?php esc_html_e( 'Sorunu kısaca açıklayın', 'namevt-anime' ); ?><textarea name="message" rows="5" minlength="5" maxlength="1000" required placeholder="<?php esc_attr_e( 'Video açılmıyor, ses yok, altyazı hatalı…', 'namevt-anime' ); ?>"></textarea></label><button class="nva-button nva-button--primary" type="submit"><?php esc_html_e( 'Bildirimi Gönder', 'namevt-anime' ); ?></button></form></div></div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
