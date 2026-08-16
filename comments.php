<?php
/**
 * Native WordPress comments template. wpDiscuz replaces this through comments_template().
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="nva-comments" aria-labelledby="nva-comments-title">
	<header class="nva-section-heading nva-comments__heading">
		<div><p class="nva-eyebrow"><?php esc_html_e( 'Topluluk', 'namevt-anime' ); ?></p><h2 id="nva-comments-title"><?php printf( esc_html( _n( '%s Yorum', '%s Yorum', get_comments_number(), 'namevt-anime' ) ), number_format_i18n( get_comments_number() ) ); ?></h2></div>
	</header>
	<?php if ( have_comments() ) : ?>
		<ol class="nva-comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 48, 'callback' => 'nva_comment' ) ); ?></ol>
		<?php the_comments_navigation( array( 'prev_text' => __( 'Eski yorumlar', 'namevt-anime' ), 'next_text' => __( 'Yeni yorumlar', 'namevt-anime' ) ) ); ?>
	<?php endif; ?>
	<?php if ( ! comments_open() && get_comments_number() ) : ?><p class="nva-notice"><?php esc_html_e( 'Bu içerikte yorumlar kapalı.', 'namevt-anime' ); ?></p><?php endif; ?>
	<?php
	comment_form(
		array(
			'class_form'           => 'nva-comment-form',
			'class_submit'         => 'nva-button nva-button--primary',
			'title_reply'          => __( 'Yorumunu Paylaş', 'namevt-anime' ),
			'title_reply_before'   => '<h3 id="reply-title" class="comment-reply-title">',
			'title_reply_after'    => '</h3>',
			'label_submit'         => __( 'Yorumu Gönder', 'namevt-anime' ),
			'comment_notes_before' => '<p class="comment-notes">' . esc_html__( 'E-posta adresiniz yayımlanmaz. Lütfen spoiler içeren yorumları açıkça belirtin.', 'namevt-anime' ) . '</p>',
		)
	);
	?>
</section>

