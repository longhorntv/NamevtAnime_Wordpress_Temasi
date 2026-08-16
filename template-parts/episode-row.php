<?php
/**
 * Episode row used on anime detail pages and watch sidebars.
 *
 * @package NamevtAnime
 */

$episode    = $args['episode'] ?? get_post();
$episode_id = $episode->ID;
if ( nva_password_protected_post_id( $episode_id ) ) {
	return;
}

$anime_id   = nva_linked_anime_id( $episode_id );
$number     = get_post_meta( $episode_id, '_nva_episode_number', true );
$duration   = get_post_meta( $episode_id, '_nva_duration', true );
$air_date   = get_post_meta( $episode_id, '_nva_air_date', true );
$image_id   = nva_anime_landscape_image_attachment_id( $anime_id, 'episode-row' );
?>
<article class="nva-episode-row" data-episode-id="<?php echo esc_attr( $episode_id ); ?>">
	<a class="nva-episode-row__link" href="<?php echo esc_url( get_permalink( $episode_id ) ); ?>">
		<div class="nva-episode-row__thumb">
			<?php if ( $image_id ) : echo wp_get_attachment_image( $image_id, 'nva-episode', false, array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 520px) 90px, (max-width: 760px) 112px, 160px' ) ); else : ?><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/placeholder-landscape.svg' ) ); ?>" alt="" loading="lazy" width="640" height="360"><?php endif; ?>
			<span><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="nva-card-progress" data-nva-progress-bar hidden><span></span></span>
		</div>
		<div class="nva-episode-row__content">
			<p class="nva-eyebrow"><?php printf( esc_html__( 'Bölüm %s', 'namevt-anime' ), esc_html( $number ) ); ?></p>
			<h3><?php echo esc_html( get_the_title( $episode_id ) ); ?></h3>
			<div class="nva-episode-row__meta">
				<?php if ( $duration ) : ?><span><?php echo nva_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( nva_duration( $duration ) ); ?></span><?php endif; ?>
				<?php if ( $air_date ) : ?><time datetime="<?php echo esc_attr( $air_date ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $air_date ) ) ); ?></time><?php endif; ?>
			</div>
		</div>
	</a>
	<button class="nva-icon-button nva-episode-row__watched" type="button" data-nva-library-action="watched" data-item-id="<?php echo esc_attr( $episode_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'İzlendi olarak işaretle', 'namevt-anime' ); ?>"><?php echo nva_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
</article>
