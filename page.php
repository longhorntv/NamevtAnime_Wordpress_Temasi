<?php
/**
 * Standard page template.
 *
 * @package NamevtAnime
 */

get_header();
?>
<main id="primary" class="nva-main nva-container nva-content-shell">
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class( 'nva-page-card' ); ?>>
			<header class="nva-page-header"><h1><?php the_title(); ?></h1></header>
			<div class="nva-entry-content"><?php the_content(); wp_link_pages(); ?></div>
		</article>
		<?php if ( comments_open() || get_comments_number() ) : comments_template(); endif; ?>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>

