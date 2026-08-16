<?php
/**
 * Loading skeleton announced accessibly.
 *
 * @package NamevtAnime
 */
?>
<div class="nva-skeleton-grid" role="status" aria-live="polite">
	<span class="screen-reader-text"><?php esc_html_e( 'İçerik yükleniyor…', 'namevt-anime' ); ?></span>
	<?php for ( $index = 0; $index < 6; $index++ ) : ?><span class="nva-skeleton-card" aria-hidden="true"><span></span><span></span><span></span></span><?php endfor; ?>
</div>

