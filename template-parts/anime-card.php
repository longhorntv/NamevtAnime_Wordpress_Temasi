<?php
/**
 * Anime poster card.
 *
 * @package NamevtAnime
 */

$anime_id = get_the_ID();
if ( nva_password_protected_post_id( $anime_id ) ) {
	return;
}

$score    = (float) get_post_meta( $anime_id, '_nva_site_score', true );
if ( ! $score ) {
	$score = (float) get_post_meta( $anime_id, '_nva_external_score', true );
}
$status = wp_get_post_terms( $anime_id, 'nva_status', array( 'fields' => 'names' ) );
$audio  = wp_get_post_terms( $anime_id, 'nva_audio', array( 'fields' => 'names' ) );
$genres = wp_get_post_terms( $anime_id, 'nva_genre', array( 'fields' => 'names' ) );
$status = ! is_wp_error( $status ) && $status ? $status[0] : '';
$audio  = ! is_wp_error( $audio ) && $audio ? $audio[0] : '';
$genres = ! is_wp_error( $genres ) ? array_slice( $genres, 0, 2 ) : array();
?>
<article <?php post_class( 'nva-anime-card' ); ?> data-nva-card data-anime-id="<?php echo esc_attr( $anime_id ); ?>">
	<a class="nva-anime-card__media" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%s detayını görüntüle', 'namevt-anime' ), get_the_title() ) ); ?>">
		<?php nva_post_image( $anime_id, 'nva-poster', 'nva-anime-card__image' ); ?>
		<span class="nva-anime-card__shade"></span>
		<span class="nva-anime-card__play" aria-hidden="true"><?php echo nva_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<div class="nva-anime-card__badges">
			<?php if ( $audio ) : ?><span class="nva-badge nva-badge--accent"><?php echo esc_html( $audio ); ?></span><?php endif; ?>
			<?php if ( $status ) : ?><span class="nva-badge"><?php echo esc_html( $status ); ?></span><?php endif; ?>
		</div>
		<?php if ( $score ) : ?><span class="nva-score-badge"><?php echo nva_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo esc_html( number_format_i18n( $score, 1 ) ); ?></span><?php endif; ?>
		<span class="nva-card-progress" data-nva-progress-bar hidden><span></span></span>
	</a>
	<div class="nva-anime-card__body">
		<h3 class="nva-anime-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<div class="nva-anime-card__meta">
			<?php if ( $genres ) : ?><span><?php echo esc_html( implode( ', ', $genres ) ); ?></span><?php endif; ?>
			<?php $episode_count = absint( get_post_meta( $anime_id, '_nva_episode_count', true ) ); if ( $episode_count ) : ?><span><?php printf( esc_html__( '%d Bölüm', 'namevt-anime' ), $episode_count ); ?></span><?php endif; ?>
		</div>
	</div>
	<button class="nva-card-action" type="button" data-nva-library-action="favorites" data-item-id="<?php echo esc_attr( $anime_id ); ?>" aria-pressed="false" aria-label="<?php esc_attr_e( 'Favorilere ekle', 'namevt-anime' ); ?>"><?php echo nva_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
</article>
