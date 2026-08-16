<?php
/**
 * Reusable empty state.
 *
 * @package NamevtAnime
 */

$title   = $args['title'] ?? __( 'Henüz içerik yok', 'namevt-anime' );
$message = $args['message'] ?? __( 'Yeni içerikler eklendiğinde burada görünecek.', 'namevt-anime' );
?>
<div class="nva-empty-state">
	<span class="nva-empty-state__icon"><?php echo nva_icon( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<h3><?php echo esc_html( $title ); ?></h3>
	<p><?php echo esc_html( $message ); ?></p>
</div>

