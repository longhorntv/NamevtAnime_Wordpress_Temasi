<?php
/**
 * Lightweight Open Graph and Schema.org output.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detects common SEO plugins to avoid duplicate metadata.
 *
 * @return bool
 */
function nva_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'The_SEO_Framework\Load' );
}

/**
 * Adds basic social metadata when no dedicated SEO plugin is active.
 *
 * @return void
 */
function nva_open_graph_meta() {
	if ( nva_has_seo_plugin() || ! is_singular() ) {
		return;
	}
	$post_id     = get_queried_object_id();
	if ( nva_password_protected_post_id( $post_id ) ) {
		return;
	}
	$title       = wp_strip_all_tags( get_the_title( $post_id ) );
	$description = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ), 32 );
	$image       = nva_image_url( 'nva_episode' === get_post_type( $post_id ) ? nva_linked_anime_id( $post_id ) : $post_id, 'nva-backdrop', true );
	?>
	<meta property="og:type" content="video.tv_show">
	<meta property="og:locale" content="tr_TR">
	<meta property="og:site_name" content="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
	<meta property="og:url" content="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
	<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
	<meta name="twitter:card" content="summary_large_image">
	<?php
}
add_action( 'wp_head', 'nva_open_graph_meta', 5 );

/**
 * Adds TVSeries or TVEpisode JSON-LD.
 *
 * @return void
 */
function nva_schema_markup() {
	if ( ! is_singular( array( 'nva_anime', 'nva_episode' ) ) ) {
		return;
	}

	$post_id  = get_queried_object_id();
	if ( nva_password_protected_post_id( $post_id ) ) {
		return;
	}
	$post_type = get_post_type( $post_id );
	$anime_id = 'nva_episode' === $post_type ? nva_linked_anime_id( $post_id ) : $post_id;
	$schema   = array(
		'@context'      => 'https://schema.org',
		'@type'         => 'nva_episode' === $post_type ? 'TVEpisode' : 'TVSeries',
		'name'          => get_the_title( $post_id ),
		'url'           => get_permalink( $post_id ),
		'description'   => has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ), 48 ),
		'image'         => nva_image_url( $anime_id, 'nva-backdrop', true ),
		'datePublished' => get_the_date( DATE_W3C, $post_id ),
		'dateModified'  => get_the_modified_date( DATE_W3C, $post_id ),
		'inLanguage'    => 'tr-TR',
	);
	if ( 'nva_episode' === $post_type ) {
		$schema['episodeNumber'] = get_post_meta( $post_id, '_nva_episode_number', true );
		$schema['partOfSeries']   = array( '@type' => 'TVSeries', 'name' => get_the_title( $anime_id ), 'url' => get_permalink( $anime_id ) );
		$season_id                = absint( get_post_meta( $post_id, '_nva_season_id', true ) );
		if ( $season_id ) {
			$schema['partOfSeason'] = array( '@type' => 'TVSeason', 'name' => get_the_title( $season_id ), 'seasonNumber' => get_post_meta( $season_id, '_nva_season_number', true ) );
		}
	} else {
		$schema['alternateName']   = get_post_meta( $post_id, '_nva_original_title', true );
		$schema['numberOfEpisodes'] = absint( get_post_meta( $post_id, '_nva_episode_count', true ) );
		$genres                    = wp_get_post_terms( $post_id, 'nva_genre', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $genres ) ) {
			$schema['genre'] = $genres;
		}
		$score = (float) get_post_meta( $post_id, '_nva_site_score', true );
		$count = absint( get_post_meta( $post_id, '_nva_rating_count', true ) );
		if ( $score > 0 && $count > 0 ) {
			$schema['aggregateRating'] = array( '@type' => 'AggregateRating', 'ratingValue' => $score, 'ratingCount' => $count, 'bestRating' => 10, 'worstRating' => 1 );
		}
	}
	?>
	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
	<?php
}
add_action( 'wp_head', 'nva_schema_markup', 20 );
