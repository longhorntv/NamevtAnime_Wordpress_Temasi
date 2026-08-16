<?php
/**
 * Anime archive with URL-shareable server and AJAX filters.
 *
 * @package NamevtAnime
 */

get_header();
$paged = max( 1, get_query_var( 'paged' ) );
$query = new WP_Query( nva_archive_query_args( $_GET, $paged ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_filters = array();
$visible_anime_ids = nva_archive_visible_anime_ids();
foreach ( array( 'nva_genre', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform' ) as $taxonomy ) {
	if ( ! empty( $_GET[ $taxonomy ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$term = get_term_by( 'slug', sanitize_title( wp_unslash( $_GET[ $taxonomy ] ) ), $taxonomy ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$visible_term_ids = $visible_anime_ids ? wp_get_object_terms( $visible_anime_ids, $taxonomy, array( 'fields' => 'ids' ) ) : array();
		if ( $term && ! is_wp_error( $visible_term_ids ) && in_array( absint( $term->term_id ), array_map( 'absint', $visible_term_ids ), true ) ) {
			$active_filters[ $taxonomy ] = $term->name;
		}
	}
}
?>
<main id="primary" class="nva-main nva-archive-page">
	<section class="nva-archive-hero">
		<div class="nva-container">
			<p class="nva-eyebrow"><?php esc_html_e( 'Kataloğu keşfet', 'namevt-anime' ); ?></p>
			<h1><?php post_type_archive_title(); ?></h1>
			<p><?php esc_html_e( 'Tür, yıl, durum, içerik türü, dil ve platforma göre filtrele; bağlantıyı dilediğin kişiyle paylaş.', 'namevt-anime' ); ?></p>
		</div>
	</section>

	<div class="nva-container nva-archive-layout">
		<button class="nva-button nva-button--secondary nva-filter-mobile-toggle" type="button" data-nva-filter-toggle aria-controls="nva-anime-filters" aria-expanded="false"><?php echo nva_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Filtreleri Göster', 'namevt-anime' ); ?></button>
		<aside id="nva-anime-filters" class="nva-filter-panel" data-nva-filter-panel>
			<div class="nva-filter-panel__head"><div><p class="nva-eyebrow"><?php esc_html_e( 'Hızlı seçim', 'namevt-anime' ); ?></p><h2><?php esc_html_e( 'Filtreler', 'namevt-anime' ); ?></h2></div><button class="nva-icon-button nva-filter-panel__close" type="button" data-nva-filter-close aria-label="<?php esc_attr_e( 'Filtreleri kapat', 'namevt-anime' ); ?>"><?php echo nva_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></div>
			<form id="nva-archive-filter-form" class="nva-filter-form" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>" data-nva-filter-form>
				<div class="nva-filter-field nva-filter-field--search"><label for="nva-filter-search"><?php esc_html_e( 'Anlık Arama', 'namevt-anime' ); ?></label><div><input id="nva-filter-search" type="search" name="s" value="<?php echo esc_attr( isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>" placeholder="<?php esc_attr_e( 'Anime ara…', 'namevt-anime' ); ?>" autocomplete="off"><?php echo nva_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></div>
				<?php nva_archive_filter_select( 'nva_genre', __( 'Tür', 'namevt-anime' ) ); ?>
				<?php nva_archive_filter_select( 'nva_year', __( 'Yıl', 'namevt-anime' ) ); ?>
				<?php nva_archive_filter_select( 'nva_status', __( 'Yayın Durumu', 'namevt-anime' ) ); ?>
				<?php nva_archive_filter_select( 'nva_format', __( 'İçerik Türü', 'namevt-anime' ) ); ?>
				<?php nva_archive_filter_select( 'nva_language', __( 'Dil', 'namevt-anime' ) ); ?>
				<?php nva_archive_filter_select( 'nva_audio', __( 'Dublaj / Altyazı', 'namevt-anime' ) ); ?>
				<?php nva_archive_filter_select( 'nva_platform', __( 'Platform', 'namevt-anime' ) ); ?>
				<div class="nva-filter-field"><label for="nva-filter-order"><?php esc_html_e( 'Sırala', 'namevt-anime' ); ?></label><select id="nva-filter-order" name="orderby"><option value="newest" <?php selected( $_GET['orderby'] ?? 'newest', 'newest' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>><?php esc_html_e( 'Yeni Eklenen', 'namevt-anime' ); ?></option><option value="popular" <?php selected( $_GET['orderby'] ?? '', 'popular' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>><?php esc_html_e( 'Popülerlik', 'namevt-anime' ); ?></option><option value="score" <?php selected( $_GET['orderby'] ?? '', 'score' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>><?php esc_html_e( 'Puana Göre', 'namevt-anime' ); ?></option><option value="title_asc" <?php selected( $_GET['orderby'] ?? '', 'title_asc' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>><?php esc_html_e( 'Alfabetik A–Z', 'namevt-anime' ); ?></option></select></div>
				<div class="nva-filter-form__actions"><button class="nva-button nva-button--primary" type="submit"><?php esc_html_e( 'Sonuçları Göster', 'namevt-anime' ); ?></button><a class="nva-button nva-button--ghost" href="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>" data-nva-clear-filters><?php esc_html_e( 'Filtreleri Temizle', 'namevt-anime' ); ?></a></div>
			</form>
		</aside>

		<section class="nva-archive-results" aria-labelledby="nva-results-title">
			<header class="nva-results-header">
				<div><p class="nva-eyebrow"><?php esc_html_e( 'Kütüphane', 'namevt-anime' ); ?></p><h2 id="nva-results-title"><?php esc_html_e( 'Anime Sonuçları', 'namevt-anime' ); ?></h2></div>
				<p class="nva-results-count" data-nva-results-count aria-live="polite"><?php printf( esc_html__( '%s anime bulundu', 'namevt-anime' ), '<strong>' . esc_html( number_format_i18n( $query->found_posts ) ) . '</strong>' ); ?></p>
			</header>

			<?php if ( $active_filters || ! empty( $_GET['s'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="nva-active-filters" data-nva-active-filters>
					<span><?php esc_html_e( 'Aktif:', 'namevt-anime' ); ?></span>
					<?php if ( ! empty( $_GET['s'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?><button type="button" data-nva-remove-filter="s"><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?> ×</button><?php endif; ?>
					<?php foreach ( $active_filters as $key => $label ) : ?><button type="button" data-nva-remove-filter="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?> ×</button><?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="nva-anime-grid" data-nva-results-grid aria-live="polite" aria-busy="false">
				<?php if ( $query->have_posts() ) : while ( $query->have_posts() ) : $query->the_post(); get_template_part( 'template-parts/anime', 'card' ); endwhile; wp_reset_postdata(); else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Eşleşen anime bulunamadı', 'namevt-anime' ), 'message' => __( 'Filtreleri azaltmayı veya farklı bir arama yapmayı deneyin.', 'namevt-anime' ) ) ); endif; ?>
			</div>
			<div data-nva-pagination><?php nva_render_archive_pagination( $query, $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></div>
		</section>
	</div>
</main>
<?php
get_footer();

/**
 * Renders a taxonomy filter select.
 *
 * @param string $taxonomy Taxonomy name.
 * @param string $label    Human label.
 * @return void
 */
function nva_archive_filter_select( $taxonomy, $label ) {
	$visible_anime_ids = nva_archive_visible_anime_ids();
	if ( ! $visible_anime_ids ) {
		return;
	}

	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'object_ids' => $visible_anime_ids, 'number' => 200 ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$current = isset( $_GET[ $taxonomy ] ) ? sanitize_title( wp_unslash( $_GET[ $taxonomy ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="nva-filter-field"><label for="nva-filter-<?php echo esc_attr( $taxonomy ); ?>"><?php echo esc_html( $label ); ?></label><select id="nva-filter-<?php echo esc_attr( $taxonomy ); ?>" name="<?php echo esc_attr( $taxonomy ); ?>"><option value=""><?php printf( esc_html__( 'Tüm %s', 'namevt-anime' ), esc_html( $label ) ); ?></option><?php foreach ( $terms as $term ) : ?><option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $current, $term->slug ); ?>><?php echo esc_html( $term->name ); ?></option><?php endforeach; ?></select></div>
	<?php
}

/**
 * Returns published anime IDs that may safely contribute public filter terms.
 *
 * @return int[]
 */
function nva_archive_visible_anime_ids() {
	static $visible_anime_ids = null;
	if ( null === $visible_anime_ids ) {
		$visible_anime_ids = array_map(
			'absint',
			get_posts(
				array(
					'post_type'      => 'nva_anime',
					'post_status'    => 'publish',
					'has_password'   => false,
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			)
		);
	}
	return $visible_anime_ids;
}
