<?php
/**
 * Routes anime taxonomies to the full archive filter experience.
 *
 * @package NamevtAnime
 */

$term = get_queried_object();
if ( $term instanceof WP_Term && 0 === strpos( $term->taxonomy, 'nva_' ) ) {
	$visible = get_posts(
		array_merge(
			nva_archive_query_args( array( $term->taxonomy => $term->slug ), 1 ),
			array( 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true )
		)
	);
	if ( ! $visible ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		require get_query_template( '404' );
		return;
	}
	$_GET[ $term->taxonomy ] = $term->slug; // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	require get_template_directory() . '/archive-nva_anime.php';
	return;
}
require get_template_directory() . '/index.php';
