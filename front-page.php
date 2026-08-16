<?php
/**
 * Anime streaming home page.
 *
 * @package NamevtAnime
 */

get_header();

if ( ! post_type_exists( 'nva_anime' ) ) :
	?>
	<main id="primary" class="nva-main nva-container nva-state-page">
		<div class="nva-empty-state nva-empty-state--large"><span class="nva-empty-state__icon"><?php echo nva_icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><h1><?php esc_html_e( 'Anime veri katmanı bekleniyor', 'namevt-anime' ); ?></h1><p><?php esc_html_e( 'Namevt Anime Core eklentisini etkinleştirdiğinizde ana sayfa otomatik olarak içeriklerle dolacak.', 'namevt-anime' ); ?></p></div>
	</main>
	<?php
	get_footer();
	return;
endif;

$hero_mode  = get_theme_mod( 'nva_hero_mode', 'featured' );
$hero_count = absint( get_theme_mod( 'nva_hero_count', 5 ) ) ?: 5;
$hero_args  = array( 'post_type' => 'nva_anime', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $hero_count, 'ignore_sticky_posts' => true );
if ( 'manual' === $hero_mode ) {
	$hero_ids              = array_values( array_filter( array_map( 'absint', explode( ',', get_theme_mod( 'nva_hero_manual', '' ) ) ) ) );
	$hero_args['post__in'] = $hero_ids ?: array( 0 );
	$hero_args['orderby']  = 'post__in';
} elseif ( 'popular' === $hero_mode ) {
	$hero_args['meta_key'] = '_nva_views';
	$hero_args['orderby']  = 'meta_value_num';
	$hero_args['order']    = 'DESC';
} elseif ( 'latest' === $hero_mode ) {
	$hero_args['orderby'] = 'date';
	$hero_args['order']   = 'DESC';
} else {
	$hero_args['meta_query'] = array( array( 'key' => '_nva_featured', 'value' => 1, 'compare' => '=', 'type' => 'NUMERIC' ) );
	$hero_args['orderby']    = 'date';
	$hero_args['order']      = 'DESC';
}
$hero_query = new WP_Query( $hero_args );
if ( ! $hero_query->have_posts() && 'featured' === $hero_mode ) {
	unset( $hero_args['meta_query'] );
	$hero_args['orderby'] = 'date';
	$hero_query = new WP_Query( $hero_args );
}
?>
<main id="primary" class="nva-main nva-home">
	<?php if ( $hero_query->have_posts() ) : ?>
		<section class="nva-hero" data-nva-hero aria-roledescription="<?php esc_attr_e( 'slayt gösterisi', 'namevt-anime' ); ?>" aria-label="<?php esc_attr_e( 'Öne çıkan animeler', 'namevt-anime' ); ?>">
			<div class="nva-hero__slides">
				<?php $slide_index = 0; while ( $hero_query->have_posts() ) : $hero_query->the_post(); $anime_id = get_the_ID(); $episodes = nva_get_episodes( $anime_id, 0, 1 ); $watch_url = $episodes ? get_permalink( $episodes[0]->ID ) : get_permalink(); $genres = wp_get_post_terms( $anime_id, 'nva_genre', array( 'fields' => 'names' ) ); $score = (float) get_post_meta( $anime_id, '_nva_site_score', true ) ?: (float) get_post_meta( $anime_id, '_nva_external_score', true ); ?>
					<article class="nva-hero__slide<?php echo 0 === $slide_index ? ' is-active' : ''; ?>" data-nva-hero-slide aria-hidden="<?php echo 0 === $slide_index ? 'false' : 'true'; ?>" style="<?php echo esc_attr( '--nva-hero-image:' . nva_css_url_value( nva_image_url( $anime_id, 'nva-backdrop', true ) ) ); ?>">
						<div class="nva-hero__backdrop" aria-hidden="true"></div>
						<div class="nva-container nva-hero__content">
							<div class="nva-hero__copy">
								<h1><?php the_title(); ?></h1>
								<div class="nva-hero__meta">
									<?php if ( $score ) : ?><span class="nva-rating-chip"><?php echo nva_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( number_format_i18n( $score, 1 ) ); ?></span><?php endif; ?>
									<?php $age = get_post_meta( $anime_id, '_nva_age_rating', true ); if ( $age ) : ?><span class="nva-badge"><?php echo esc_html( $age ); ?></span><?php endif; ?>
									<?php $year = wp_get_post_terms( $anime_id, 'nva_year', array( 'fields' => 'names' ) ); if ( ! is_wp_error( $year ) && $year ) : ?><span><?php echo esc_html( $year[0] ); ?></span><?php endif; ?>
									<?php $duration = get_post_meta( $anime_id, '_nva_duration', true ); if ( $duration ) : ?><span><?php echo esc_html( nva_duration( $duration ) ); ?></span><?php endif; ?>
								</div>
								<p class="nva-hero__description"><?php echo esc_html( wp_trim_words( get_the_excerpt() ?: get_the_content(), 34 ) ); ?></p>
								<?php if ( ! is_wp_error( $genres ) && $genres ) : ?><div class="nva-chip-list"><?php foreach ( array_slice( $genres, 0, 4 ) as $genre ) : ?><span><?php echo esc_html( $genre ); ?></span><?php endforeach; ?></div><?php endif; ?>
								<div class="nva-button-group">
									<a class="nva-button nva-button--primary nva-button--large" href="<?php echo esc_url( $watch_url ); ?>"><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'İzlemeye Başla', 'namevt-anime' ); ?></a>
									<a class="nva-button nva-button--glass nva-button--large" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Detayları Gör', 'namevt-anime' ); ?></a>
								</div>
							</div>
						</div>
					</article>
				<?php ++$slide_index; endwhile; wp_reset_postdata(); ?>
			</div>
			<?php if ( $slide_index > 1 ) : ?>
				<div class="nva-container nva-hero__controls">
					<button class="nva-carousel-button" type="button" data-nva-hero-prev aria-label="<?php esc_attr_e( 'Önceki slayt', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<div class="nva-hero__dots" role="group" aria-label="<?php esc_attr_e( 'Slayt seçimi', 'namevt-anime' ); ?>"><?php for ( $dot = 0; $dot < $slide_index; $dot++ ) : ?><button type="button" data-nva-hero-dot="<?php echo esc_attr( $dot ); ?>" class="<?php echo 0 === $dot ? 'is-active' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( __( '%d. slayta git', 'namevt-anime' ), $dot + 1 ) ); ?>" aria-pressed="<?php echo 0 === $dot ? 'true' : 'false'; ?>"></button><?php endfor; ?></div>
					<button class="nva-carousel-button" type="button" data-nva-hero-next aria-label="<?php esc_attr_e( 'Sonraki slayt', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php
	$section_labels = nva_home_section_labels();
	$order          = explode( ',', nva_sanitize_section_order( get_theme_mod( 'nva_home_section_order', implode( ',', array_keys( $section_labels ) ) ) ) );
	$card_count     = absint( get_theme_mod( 'nva_home_card_count', 12 ) ) ?: 12;
	foreach ( $order as $section ) {
		if ( ! isset( $section_labels[ $section ] ) || ! get_theme_mod( 'nva_section_' . $section, true ) ) {
			continue;
		}

		if ( 'continue' === $section ) {
			$progress = function_exists( 'nva_core_get_current_user_library' ) ? nva_core_get_current_user_library( 'progress' ) : array();
			$progress = is_array( $progress ) ? $progress : array();
			uasort( $progress, static function ( $a, $b ) { return absint( $b['updated'] ?? 0 ) <=> absint( $a['updated'] ?? 0 ); } );
			$episode_ids = array_slice( array_map( 'absint', array_keys( $progress ) ), 0, $card_count );
			?>
			<section class="nva-home-section nva-continue-section" data-nva-local-section="continue" aria-labelledby="nva-continue-title">
				<div class="nva-container"><header class="nva-section-heading"><div><h2 id="nva-continue-title"><?php echo esc_html( $section_labels[ $section ] ); ?></h2></div><div class="nva-section-heading__actions"><a class="nva-text-link" href="<?php echo esc_url( nva_get_profile_url() ); ?>"><?php esc_html_e( 'Geçmişi Gör', 'namevt-anime' ); ?></a><button class="nva-carousel-button" type="button" data-nva-scroll-prev="nva-continue-cards" aria-controls="nva-continue-cards" aria-label="<?php esc_attr_e( 'Önceki izleme kartları', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><button class="nva-carousel-button" type="button" data-nva-scroll-next="nva-continue-cards" aria-controls="nva-continue-cards" aria-label="<?php esc_attr_e( 'Sonraki izleme kartları', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></div></header>
					<div id="nva-continue-cards" class="nva-horizontal-cards nva-horizontal-cards--episodes" data-nva-local-cards data-nva-horizontal>
						<?php if ( $episode_ids ) : $continue_query = new WP_Query( array( 'post_type' => 'nva_episode', 'post_status' => 'publish', 'post__in' => $episode_ids, 'orderby' => 'post__in', 'posts_per_page' => $card_count ) ); while ( $continue_query->have_posts() ) : $continue_query->the_post(); get_template_part( 'template-parts/episode', 'card', array( 'continue' => true, 'use_wide_image' => true ) ); endwhile; wp_reset_postdata(); else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'İzlemeye hazır olduğunda buradayız', 'namevt-anime' ), 'message' => __( 'Bir bölüm açtığınızda ilerlemeniz otomatik olarak burada görünür.', 'namevt-anime' ) ) ); endif; ?>
					</div>
				</div>
			</section>
			<?php
			continue;
		}

		if ( 'new_episodes' === $section ) {
			$episodes_query = new WP_Query( array( 'post_type' => 'nva_episode', 'post_status' => 'publish', 'posts_per_page' => $card_count, 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true ) );
			if ( $episodes_query->have_posts() ) {
				?>
				<section class="nva-home-section" aria-labelledby="nva-new-episodes-title"><div class="nva-container"><header class="nva-section-heading"><div><h2 id="nva-new-episodes-title"><?php echo esc_html( $section_labels[ $section ] ); ?></h2></div><div class="nva-section-heading__actions"><button class="nva-carousel-button" type="button" data-nva-scroll-prev="nva-new-episodes" aria-controls="nva-new-episodes" aria-label="<?php esc_attr_e( 'Önceki bölüm kartları', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button><button class="nva-carousel-button" type="button" data-nva-scroll-next="nva-new-episodes" aria-controls="nva-new-episodes" aria-label="<?php esc_attr_e( 'Sonraki bölüm kartları', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></div></header><div id="nva-new-episodes" class="nva-horizontal-cards nva-horizontal-cards--episodes" data-nva-horizontal><?php while ( $episodes_query->have_posts() ) : $episodes_query->the_post(); get_template_part( 'template-parts/episode', 'card', array( 'use_wide_image' => true ) ); endwhile; wp_reset_postdata(); ?></div></div></section>
				<?php
			}
			continue;
		}

		if ( 'recommendations' === $section ) {
			$section_query = nva_home_anime_query( 'popular', $card_count );
		} else {
			$section_query = nva_home_anime_query( $section, $card_count );
		}
		get_template_part( 'template-parts/home/section', 'anime-row', array( 'section' => $section, 'title' => $section_labels[ $section ], 'query' => $section_query ) );
	}
	?>
</main>
<?php get_footer(); ?>
