<?php
/**
 * Anime detail template.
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
	$anime_id       = get_the_ID();
	if ( $nva_protected_post ) :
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
	$original_title = get_post_meta( $anime_id, '_nva_original_title', true );
	$alternatives   = get_post_meta( $anime_id, '_nva_alternative_titles', true );
	$score          = (float) get_post_meta( $anime_id, '_nva_site_score', true ) ?: (float) get_post_meta( $anime_id, '_nva_external_score', true );
	$views          = absint( get_post_meta( $anime_id, '_nva_views', true ) );
	$duration       = absint( get_post_meta( $anime_id, '_nva_duration', true ) );
	$genres         = wp_get_post_terms( $anime_id, 'nva_genre' );
	$seasons        = nva_get_seasons( $anime_id );
	$episodes       = nva_get_episodes( $anime_id );
	$watch_url      = $episodes ? get_permalink( $episodes[0]->ID ) : '';
	$trailer        = get_post_meta( $anime_id, '_nva_trailer_url', true );
	?>
	<main id="primary" class="nva-main nva-anime-detail" data-nva-view-post="<?php echo esc_attr( $anime_id ); ?>">
		<section class="nva-detail-hero" style="<?php echo esc_attr( '--nva-detail-image:' . nva_css_url_value( nva_image_url( $anime_id, 'nva-backdrop', true ) ) ); ?>">
			<div class="nva-detail-hero__backdrop" aria-hidden="true"></div>
			<div class="nva-container nva-detail-hero__content">
				<div class="nva-detail-poster">
					<?php nva_post_image( $anime_id, 'nva-poster', 'nva-detail-poster__image' ); ?>
					<?php if ( $trailer ) : ?><a class="nva-detail-poster__trailer" href="<?php echo esc_url( $trailer ); ?>" target="_blank" rel="noopener noreferrer"><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Fragmanı İzle', 'namevt-anime' ); ?></a><?php endif; ?>
				</div>
				<div class="nva-detail-copy">
					<p class="nva-eyebrow"><?php esc_html_e( 'Anime Detayı', 'namevt-anime' ); ?></p>
					<h1><?php the_title(); ?></h1>
					<?php if ( $original_title ) : ?><p class="nva-detail-copy__original"><?php echo esc_html( $original_title ); ?></p><?php endif; ?>
					<div class="nva-detail-meta">
						<?php if ( $score ) : ?><span class="nva-rating-chip nva-rating-chip--large"><?php echo nva_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><strong><?php echo esc_html( number_format_i18n( $score, 1 ) ); ?></strong><small>/ 10</small></span><?php endif; ?>
						<?php $age = get_post_meta( $anime_id, '_nva_age_rating', true ); if ( $age ) : ?><span class="nva-badge"><?php echo esc_html( $age ); ?></span><?php endif; ?>
						<?php if ( $duration ) : ?><span><?php echo nva_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( nva_duration( $duration ) ); ?></span><?php endif; ?>
						<?php if ( $views ) : ?><span><?php echo nva_icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php printf( esc_html__( '%s izlenme', 'namevt-anime' ), esc_html( number_format_i18n( $views ) ) ); ?></span><?php endif; ?>
					</div>
					<?php if ( ! is_wp_error( $genres ) && $genres ) : ?><div class="nva-chip-list nva-chip-list--links"><?php foreach ( $genres as $genre ) : ?><a href="<?php echo esc_url( get_term_link( $genre ) ); ?>"><?php echo esc_html( $genre->name ); ?></a><?php endforeach; ?></div><?php endif; ?>
					<div class="nva-detail-copy__description"><?php the_content(); ?></div>
					<div class="nva-button-group nva-detail-actions">
						<?php if ( $watch_url ) : ?><a class="nva-button nva-button--primary nva-button--large" href="<?php echo esc_url( $watch_url ); ?>"><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'İzlemeye Başla', 'namevt-anime' ); ?></a><?php endif; ?>
						<button class="nva-button nva-button--glass" type="button" data-nva-library-action="favorites" data-item-id="<?php echo esc_attr( $anime_id ); ?>" aria-pressed="false"><?php echo nva_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-nva-action-label><?php esc_html_e( 'Favorilere Ekle', 'namevt-anime' ); ?></span></button>
						<button class="nva-button nva-button--glass" type="button" data-nva-library-action="watchlist" data-item-id="<?php echo esc_attr( $anime_id ); ?>" aria-pressed="false"><?php echo nva_icon( 'bookmark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-nva-action-label><?php esc_html_e( 'Listeme Ekle', 'namevt-anime' ); ?></span></button>
					</div>
				</div>
			</div>
		</section>

		<div class="nva-container nva-detail-body">
			<section class="nva-detail-facts" aria-labelledby="nva-facts-title">
				<header class="nva-section-heading"><div><p class="nva-eyebrow"><?php esc_html_e( 'Yapım bilgileri', 'namevt-anime' ); ?></p><h2 id="nva-facts-title"><?php esc_html_e( 'Anime Hakkında', 'namevt-anime' ); ?></h2></div></header>
				<dl class="nva-facts-grid">
					<?php nva_anime_fact( __( 'Yayın Durumu', 'namevt-anime' ), nva_first_term_name( $anime_id, 'nva_status' ) ); ?>
					<?php nva_anime_fact( __( 'Stüdyo', 'namevt-anime' ), nva_first_term_name( $anime_id, 'nva_studio' ) ); ?>
					<?php nva_anime_fact( __( 'Yapım Yılı', 'namevt-anime' ), nva_first_term_name( $anime_id, 'nva_year' ) ); ?>
					<?php nva_anime_fact( __( 'İçerik Türü', 'namevt-anime' ), nva_first_term_name( $anime_id, 'nva_format' ) ); ?>
					<?php nva_anime_fact( __( 'Dil', 'namevt-anime' ), nva_first_term_name( $anime_id, 'nva_language' ) ); ?>
					<?php nva_anime_fact( __( 'Dublaj / Altyazı', 'namevt-anime' ), nva_first_term_name( $anime_id, 'nva_audio' ) ); ?>
					<?php nva_anime_fact( __( 'Kaynak', 'namevt-anime' ), get_post_meta( $anime_id, '_nva_source_type', true ) ); ?>
					<?php nva_anime_fact( __( 'Yapımcı', 'namevt-anime' ), get_post_meta( $anime_id, '_nva_producer', true ) ); ?>
					<?php nva_anime_fact( __( 'Başlangıç', 'namevt-anime' ), nva_format_date_meta( get_post_meta( $anime_id, '_nva_start_date', true ) ) ); ?>
					<?php nva_anime_fact( __( 'Bitiş', 'namevt-anime' ), nva_format_date_meta( get_post_meta( $anime_id, '_nva_end_date', true ) ) ); ?>
				</dl>
				<?php if ( $alternatives ) : ?><div class="nva-alternative-titles"><strong><?php esc_html_e( 'Alternatif İsimler', 'namevt-anime' ); ?></strong><p><?php echo esc_html( $alternatives ); ?></p></div><?php endif; ?>
			</section>

			<section class="nva-user-rating" aria-labelledby="nva-rating-title">
				<div><p class="nva-eyebrow"><?php esc_html_e( 'Topluluk puanı', 'namevt-anime' ); ?></p><h2 id="nva-rating-title"><?php esc_html_e( 'Bu Animeyi Puanla', 'namevt-anime' ); ?></h2><p><?php esc_html_e( 'Puanınız hesabınıza kaydedilir; giriş yapmadıysanız bu tarayıcıda tutulur.', 'namevt-anime' ); ?></p></div>
				<div class="nva-rating-control" data-nva-rating data-anime-id="<?php echo esc_attr( $anime_id ); ?>" role="group" aria-label="<?php esc_attr_e( '1 ile 10 arasında puan', 'namevt-anime' ); ?>"><?php for ( $rating = 1; $rating <= 10; $rating++ ) : ?><button type="button" data-score="<?php echo esc_attr( $rating ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%d puan', 'namevt-anime' ), $rating ) ); ?>"><?php echo esc_html( $rating ); ?></button><?php endfor; ?></div>
			</section>

			<section class="nva-episode-browser" aria-labelledby="nva-episodes-title">
				<header class="nva-section-heading"><div><p class="nva-eyebrow"><?php esc_html_e( 'Bölüm rehberi', 'namevt-anime' ); ?></p><h2 id="nva-episodes-title"><?php esc_html_e( 'Sezonlar ve Bölümler', 'namevt-anime' ); ?></h2></div><span><?php printf( esc_html__( 'Toplam %d bölüm', 'namevt-anime' ), count( $episodes ) ); ?></span></header>
				<?php if ( $seasons ) : ?>
					<div class="nva-season-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Sezon seçimi', 'namevt-anime' ); ?>"><?php foreach ( $seasons as $index => $season ) : ?><button id="nva-season-tab-<?php echo esc_attr( $season->ID ); ?>" type="button" role="tab" aria-controls="nva-season-panel-<?php echo esc_attr( $season->ID ); ?>" aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>" data-nva-season-tab="<?php echo esc_attr( $season->ID ); ?>" class="<?php echo 0 === $index ? 'is-active' : ''; ?>"><?php printf( esc_html__( '%s. Sezon', 'namevt-anime' ), esc_html( get_post_meta( $season->ID, '_nva_season_number', true ) ?: $index + 1 ) ); ?></button><?php endforeach; ?></div>
					<?php foreach ( $seasons as $index => $season ) : $season_episodes = nva_get_episodes( $anime_id, $season->ID ); ?>
						<div id="nva-season-panel-<?php echo esc_attr( $season->ID ); ?>" class="nva-season-panel<?php echo 0 === $index ? ' is-active' : ''; ?>" role="tabpanel" aria-labelledby="nva-season-tab-<?php echo esc_attr( $season->ID ); ?>" data-nva-season-panel="<?php echo esc_attr( $season->ID ); ?>" <?php echo 0 === $index ? '' : 'hidden'; ?>>
							<div class="nva-season-panel__heading"><div><h3><?php echo esc_html( get_post_meta( $season->ID, '_nva_season_name', true ) ?: get_the_title( $season ) ); ?></h3><p><?php printf( esc_html__( '%d bölüm', 'namevt-anime' ), count( $season_episodes ) ); ?></p></div></div>
							<div class="nva-episode-list"><?php if ( $season_episodes ) : foreach ( $season_episodes as $episode ) : get_template_part( 'template-parts/episode', 'row', array( 'episode' => $episode ) ); endforeach; else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Bu sezonda henüz bölüm yok', 'namevt-anime' ) ) ); endif; ?></div>
						</div>
					<?php endforeach; ?>
				<?php elseif ( $episodes ) : ?><div class="nva-episode-list"><?php foreach ( $episodes as $episode ) : get_template_part( 'template-parts/episode', 'row', array( 'episode' => $episode ) ); endforeach; ?></div><?php else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Henüz bölüm eklenmedi', 'namevt-anime' ) ) ); endif; ?>
			</section>

			<section class="nva-share-panel" aria-label="<?php esc_attr_e( 'Sosyal paylaşım', 'namevt-anime' ); ?>"><div><strong><?php esc_html_e( 'Arkadaşlarınla paylaş', 'namevt-anime' ); ?></strong><p><?php esc_html_e( 'Bu animeyi birlikte izlemek daha güzel.', 'namevt-anime' ); ?></p></div><div class="nva-share-links"><a href="https://twitter.com/intent/tweet?url=<?php echo rawurlencode( get_permalink() ); ?>&text=<?php echo rawurlencode( get_the_title() ); ?>" target="_blank" rel="noopener noreferrer">X</a><a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( get_permalink() ); ?>" target="_blank" rel="noopener noreferrer">f</a><button type="button" data-nva-copy-url="<?php echo esc_url( get_permalink() ); ?>"><?php echo nva_icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="screen-reader-text"><?php esc_html_e( 'Bağlantıyı kopyala', 'namevt-anime' ); ?></span></button></div></section>

			<?php
			$genre_ids = ! is_wp_error( $genres ) ? wp_list_pluck( $genres, 'term_id' ) : array();
			$similar   = new WP_Query( array( 'post_type' => 'nva_anime', 'post_status' => 'publish', 'posts_per_page' => 8, 'post__not_in' => array( $anime_id ), 'tax_query' => $genre_ids ? array( array( 'taxonomy' => 'nva_genre', 'field' => 'term_id', 'terms' => $genre_ids ) ) : array(), 'orderby' => 'rand', 'ignore_sticky_posts' => true ) );
			get_template_part( 'template-parts/home/section', 'anime-row', array( 'section' => 'similar', 'title' => __( 'Benzer Animeler', 'namevt-anime' ), 'query' => $similar ) );
			?>

			<?php if ( comments_open() || get_comments_number() ) : comments_template(); endif; ?>
		</div>
	</main>
	<?php
endwhile;
get_footer();

/** Outputs one non-empty fact item. */
function nva_anime_fact( $label, $value ) {
	if ( ! $value ) {
		return;
	}
	echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
}

/** Returns the first taxonomy term name. */
function nva_first_term_name( $post_id, $taxonomy ) {
	$terms = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
	return ! is_wp_error( $terms ) && $terms ? $terms[0] : '';
}

/** Formats a YYYY-MM-DD meta date. */
function nva_format_date_meta( $date ) {
	return $date ? wp_date( get_option( 'date_format' ), strtotime( $date ) ) : '';
}
