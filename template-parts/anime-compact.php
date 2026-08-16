<?php
/**
 * Compact anime item used in the watch-page rail.
 *
 * @package NamevtAnime
 */

$anime_id = absint( $args['anime_id'] ?? 0 );
if ( ! $anime_id || 'nva_anime' !== get_post_type( $anime_id ) || 'publish' !== get_post_status( $anime_id ) || nva_password_protected_post_id( $anime_id ) ) {
	return;
}

$year          = wp_get_post_terms( $anime_id, 'nva_year', array( 'fields' => 'names' ) );
$year          = ! is_wp_error( $year ) && $year ? $year[0] : '';
$episode_count = absint( get_post_meta( $anime_id, '_nva_episode_count', true ) );
?>
<article class="nva-compact-anime">
	<a class="nva-compact-anime__media" href="<?php echo esc_url( get_permalink( $anime_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php nva_post_image( $anime_id, 'nva-poster', 'nva-compact-anime__image' ); ?>
		<span aria-hidden="true"><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	</a>
	<div class="nva-compact-anime__body">
		<h3><a href="<?php echo esc_url( get_permalink( $anime_id ) ); ?>"><?php echo esc_html( get_the_title( $anime_id ) ); ?></a></h3>
		<div class="nva-compact-anime__meta">
			<?php if ( $year ) : ?><span><?php echo esc_html( $year ); ?></span><?php endif; ?>
			<?php if ( $episode_count ) : ?><span><?php printf( esc_html__( '%d Bölüm', 'namevt-anime' ), $episode_count ); ?></span><?php endif; ?>
		</div>
	</div>
</article>
