<?php
/**
 * General WordPress search results.
 *
 * @package NamevtAnime
 */

get_header();
?>
<main id="primary" class="nva-main nva-container nva-content-shell">
	<header class="nva-page-header"><p class="nva-eyebrow"><?php esc_html_e( 'Arama', 'namevt-anime' ); ?></p><h1><?php printf( esc_html__( '“%s” için sonuçlar', 'namevt-anime' ), esc_html( get_search_query() ) ); ?></h1></header>
	<?php if ( have_posts() ) : ?><div class="nva-anime-grid"><?php while ( have_posts() ) : the_post(); if ( 'nva_anime' === get_post_type() ) { get_template_part( 'template-parts/anime', 'card' ); } elseif ( 'nva_episode' === get_post_type() ) { get_template_part( 'template-parts/episode', 'card' ); } else { ?><article class="nva-standard-post"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article><?php } endwhile; ?></div><?php the_posts_pagination(); else : get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Sonuç bulunamadı', 'namevt-anime' ), 'message' => __( 'Yazımı kontrol edin veya anime arşivindeki filtreleri kullanın.', 'namevt-anime' ) ) ); endif; ?>
</main>
<?php get_footer(); ?>

