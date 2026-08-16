<?php
/**
 * Horizontal anime carousel section.
 *
 * @package NamevtAnime
 */

$section = $args['section'] ?? 'new_anime';
$title   = $args['title'] ?? '';
$query   = $args['query'] ?? null;
if ( ! $query instanceof WP_Query || ! $query->have_posts() ) {
	return;
}
$section_id = 'nva-section-' . sanitize_html_class( $section );
?>
<section class="nva-home-section" aria-labelledby="<?php echo esc_attr( $section_id ); ?>-title">
	<div class="nva-container">
		<header class="nva-section-heading">
			<div><h2 id="<?php echo esc_attr( $section_id ); ?>-title"><?php echo esc_html( $title ); ?></h2></div>
			<div class="nva-section-heading__actions">
				<a class="nva-text-link" href="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>"><?php esc_html_e( 'Tümünü Gör', 'namevt-anime' ); ?></a>
				<button class="nva-carousel-button" type="button" data-nva-scroll-prev="<?php echo esc_attr( $section_id ); ?>" aria-controls="<?php echo esc_attr( $section_id ); ?>" aria-label="<?php esc_attr_e( 'Önceki kartlar', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button class="nva-carousel-button" type="button" data-nva-scroll-next="<?php echo esc_attr( $section_id ); ?>" aria-controls="<?php echo esc_attr( $section_id ); ?>" aria-label="<?php esc_attr_e( 'Sonraki kartlar', 'namevt-anime' ); ?>"><?php echo nva_icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		</header>
		<div id="<?php echo esc_attr( $section_id ); ?>" class="nva-horizontal-cards" data-nva-horizontal>
			<?php while ( $query->have_posts() ) : $query->the_post(); get_template_part( 'template-parts/anime', 'card' ); endwhile; wp_reset_postdata(); ?>
		</div>
	</div>
</section>
