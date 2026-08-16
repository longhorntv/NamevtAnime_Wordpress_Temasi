<?php
/**
 * Native WordPress comment presentation helpers.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

/**
 * Accessible comment callback used only by the built-in comments template.
 * wpDiscuz can replace comments_template() through its normal integration.
 *
 * @param WP_Comment $comment Comment object.
 * @param array      $args    List arguments.
 * @param int        $depth   Nesting depth.
 * @return void
 */
function nva_comment( $comment, $args, $depth ) {
	$GLOBALS['comment'] = $comment; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	?>
	<li <?php comment_class( 'nva-comment' ); ?> id="comment-<?php comment_ID(); ?>">
		<article class="nva-comment__body">
			<header class="nva-comment__header">
				<div class="nva-comment__avatar"><?php echo get_avatar( $comment, 48, '', '', array( 'loading' => 'lazy' ) ); ?></div>
				<div>
					<strong class="nva-comment__author"><?php comment_author_link(); ?></strong>
					<a class="nva-comment__date" href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>"><time datetime="<?php comment_time( 'c' ); ?>"><?php printf( esc_html__( '%1$s, %2$s', 'namevt-anime' ), esc_html( get_comment_date() ), esc_html( get_comment_time() ) ); ?></time></a>
				</div>
			</header>
			<?php if ( '0' === $comment->comment_approved ) : ?><p class="nva-notice nva-notice--pending"><?php esc_html_e( 'Yorumunuz onay bekliyor.', 'namevt-anime' ); ?></p><?php endif; ?>
			<div class="nva-comment__content"><?php comment_text(); ?></div>
			<footer class="nva-comment__actions">
				<?php comment_reply_link( array_merge( $args, array( 'reply_text' => __( 'Yanıtla', 'namevt-anime' ), 'depth' => $depth, 'max_depth' => $args['max_depth'] ) ) ); ?>
				<?php edit_comment_link( __( 'Düzenle', 'namevt-anime' ) ); ?>
			</footer>
		</article>
	<?php
}

