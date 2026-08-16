<?php
/**
 * Fallback index template.
 *
 * @package NamevtAnime
 */

get_header();
?>
<main id="primary" class="nva-main nva-container nva-content-shell">
	<header class="nva-page-header"><p class="nva-eyebrow"><?php esc_html_e( 'Namevt', 'namevt-anime' ); ?></p><h1><?php single_post_title(); ?></h1></header>
	<?php if ( have_posts() ) : ?>
		<div class="nva-post-list">
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'nva-standard-post' ); ?>>
					<p class="nva-standard-post__date"><?php echo esc_html( get_the_date() ); ?></p>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div><?php the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : get_template_part( 'template-parts/content', 'empty' ); endif; ?>
</main>
<?php get_footer(); ?>

