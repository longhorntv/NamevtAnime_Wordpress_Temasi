<?php
/**
 * Not found template.
 *
 * @package NamevtAnime
 */

get_header();
?>
<main id="primary" class="nva-main nva-container nva-state-page">
	<div class="nva-empty-state nva-empty-state--large">
		<span class="nva-empty-state__code">404</span>
		<h1><?php esc_html_e( 'Bu sayfa başka bir evrene taşınmış', 'namevt-anime' ); ?></h1>
		<p><?php esc_html_e( 'Bağlantı değişmiş veya içerik kaldırılmış olabilir.', 'namevt-anime' ); ?></p>
		<div class="nva-button-group"><a class="nva-button nva-button--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ana Sayfaya Dön', 'namevt-anime' ); ?></a><?php if ( post_type_exists( 'nva_anime' ) ) : ?><a class="nva-button nva-button--secondary" href="<?php echo esc_url( get_post_type_archive_link( 'nva_anime' ) ); ?>"><?php esc_html_e( 'Animeleri Keşfet', 'namevt-anime' ); ?></a><?php endif; ?></div>
	</div>
</main>
<?php get_footer(); ?>

