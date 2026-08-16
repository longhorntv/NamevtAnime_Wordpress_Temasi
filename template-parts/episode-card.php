<?php
/**
 * Episode landscape card.
 *
 * @package NamevtAnime
 */

$episode_id     = get_the_ID();
if ( nva_password_protected_post_id( $episode_id ) ) {
	return;
}

$anime_id       = nva_linked_anime_id( $episode_id );
$number         = get_post_meta( $episode_id, '_nva_episode_number', true );
$duration       = get_post_meta( $episode_id, '_nva_duration', true );
$use_wide_image = ! empty( $args['use_wide_image'] );
$image_id       = nva_episode_card_image_attachment_id( $episode_id, $anime_id, $use_wide_image );
$timestamp      = ! empty( $args['timestamp'] ) ? absint( $args['timestamp'] ) : 0;
$is_continue    = ! empty( $args['continue'] );
?>
<article <?php post_class( 'nva-episode-card' ); ?> data-episode-id="<?php echo esc_attr( $episode_id ); ?>" data-anime-id="<?php echo esc_attr( $anime_id ); ?>">
	<?php if ( $is_continue ) : ?>
		<button class="nva-continue-remove" type="button" data-nva-remove-progress="<?php echo esc_attr( $episode_id ); ?>" aria-label="<?php esc_attr_e( 'Devam listesinden kaldır', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	<?php endif; ?>
	<a class="nva-episode-card__media" href="<?php the_permalink(); ?>">
		<?php if ( $image_id ) : echo wp_get_attachment_image( $image_id, 'nva-episode', false, array( 'class' => 'nva-episode-card__image', 'alt' => get_the_title( $anime_id ), 'loading' => 'lazy' ) ); else : ?><img class="nva-episode-card__image" src="<?php echo esc_url( NVA_THEME_URI . '/assets/images/placeholder-landscape.svg' ); ?>" alt="<?php echo esc_attr( get_the_title( $anime_id ) ); ?>" loading="lazy" width="640" height="360"><?php endif; ?>
		<span class="nva-anime-card__shade"></span>
		<span class="nva-episode-card__play"><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<span class="nva-card-progress" data-nva-progress-bar hidden><span></span></span>
		<?php if ( $is_continue ) : ?><span class="nva-continue-progress" data-nva-progress-label><?php esc_html_e( '0%', 'namevt-anime' ); ?></span><?php endif; ?>
		<?php if ( $duration ) : ?><span class="nva-episode-card__duration"><?php echo esc_html( nva_duration( $duration ) ); ?></span><?php endif; ?>
	</a>
	<div class="nva-episode-card__body">
		<p class="nva-episode-card__anime"><a href="<?php echo esc_url( get_permalink( $anime_id ) ); ?>"><?php echo esc_html( get_the_title( $anime_id ) ); ?></a></p>
		<h3><a href="<?php the_permalink(); ?>"><?php printf( esc_html__( 'Sezon %1$s · Bölüm %2$s', 'namevt-anime' ), esc_html( get_post_meta( get_post_meta( $episode_id, '_nva_season_id', true ), '_nva_season_number', true ) ?: 1 ), esc_html( $number ) ); ?></a></h3>
		<time datetime="<?php echo esc_attr( $timestamp ? wp_date( DATE_W3C, $timestamp ) : get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( human_time_diff( $timestamp ?: get_the_time( 'U' ), $timestamp ? time() : current_time( 'timestamp' ) ) . ' ' . __( 'önce', 'namevt-anime' ) ); ?></time>
	</div>
</article>
