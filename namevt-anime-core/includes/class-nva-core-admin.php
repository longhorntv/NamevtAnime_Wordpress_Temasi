<?php
/**
 * Secure editorial screens for anime content.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds native WordPress admin fields without a page builder dependency.
 */
final class NVA_Core_Admin {

	/**
	 * Hooks admin features.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_nva_anime', array( __CLASS__, 'save_anime' ) );
		add_action( 'save_post_nva_season', array( __CLASS__, 'save_season' ) );
		add_action( 'save_post_nva_episode', array( __CLASS__, 'save_episode' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'manage_nva_season_posts_columns', array( __CLASS__, 'season_columns' ) );
		add_action( 'manage_nva_season_posts_custom_column', array( __CLASS__, 'render_season_column' ), 10, 2 );
		add_filter( 'manage_nva_episode_posts_columns', array( __CLASS__, 'episode_columns' ) );
		add_action( 'manage_nva_episode_posts_custom_column', array( __CLASS__, 'render_episode_column' ), 10, 2 );
		add_filter( 'upload_mimes', array( __CLASS__, 'allow_webvtt_uploads' ) );
		add_filter( 'wp_check_filetype_and_ext', array( __CLASS__, 'validate_webvtt_upload' ), 10, 5 );
	}

	/**
	 * Allows administrators to add WebVTT files through the Media Library.
	 *
	 * WordPress capability checks still decide who may upload files. This filter
	 * only adds the expected extension and MIME mapping for those users.
	 *
	 * @param array $mimes Allowed upload MIME types.
	 * @return array
	 */
	public static function allow_webvtt_uploads( $mimes ) {
		$mimes['vtt'] = 'text/vtt';
		return $mimes;
	}

	/**
	 * Confirms that a .vtt upload contains a valid WebVTT signature.
	 *
	 * Some servers identify WebVTT as text/plain. Once the extension and file
	 * contents have both been verified, normalize the attachment MIME to the
	 * deterministic text/vtt value used by the selector and storage sanitizer.
	 *
	 * @param array  $types     File type result.
	 * @param string $file      Temporary uploaded file path.
	 * @param string $filename  Original file name.
	 * @param array|null $mimes Allowed MIME map, or null for the site defaults.
	 * @param string $real_mime MIME detected by WordPress.
	 * @return array
	 */
	public static function validate_webvtt_upload( $types, $file, $filename, $mimes, $real_mime ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( 'vtt' !== strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
			return $types;
		}

		$allowed_mimes = is_array( $mimes ) ? $mimes : get_allowed_mime_types();
		$allowed_type  = $allowed_mimes ? wp_check_filetype( $filename, $allowed_mimes ) : array();
		if ( 'vtt' !== ( isset( $allowed_type['ext'] ) ? strtolower( (string) $allowed_type['ext'] ) : '' ) || 'text/vtt' !== ( isset( $allowed_type['type'] ) ? strtolower( (string) $allowed_type['type'] ) : '' ) || ! NVA_Core_Content::is_valid_webvtt_file( $file ) ) {
			return array(
				'ext'             => false,
				'type'            => false,
				'proper_filename' => false,
			);
		}

		$types['ext']             = 'vtt';
		$types['type']            = 'text/vtt';
		$types['proper_filename'] = false;
		return $types;
	}

	/**
	 * Registers meta boxes.
	 *
	 * @return void
	 */
	public static function add_meta_boxes() {
		add_meta_box( 'nva-anime-details', __( 'Anime Bilgileri', 'namevt-anime-core' ), array( __CLASS__, 'render_anime_box' ), 'nva_anime', 'normal', 'high' );
		add_meta_box( 'nva-season-details', __( 'Sezon Bağlantısı', 'namevt-anime-core' ), array( __CLASS__, 'render_season_box' ), 'nva_season', 'normal', 'high' );
		add_meta_box( 'nva-episode-details', __( 'Bölüm Bağlantısı', 'namevt-anime-core' ), array( __CLASS__, 'render_episode_box' ), 'nva_episode', 'normal', 'high' );
		add_meta_box( 'nva-episode-sources', __( 'Video Kaynakları', 'namevt-anime-core' ), array( __CLASS__, 'render_sources_box' ), 'nva_episode', 'normal', 'default' );
	}

	/**
	 * Loads the small native admin helper only where needed.
	 *
	 * @param string $hook Current screen hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'nva_anime', 'nva_season', 'nva_episode' ), true ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'nva-core-admin', NVA_CORE_URL . 'assets/admin.js', array( 'jquery' ), NVA_CORE_VERSION, true );
		wp_enqueue_style( 'nva-core-admin', NVA_CORE_URL . 'assets/admin.css', array(), NVA_CORE_VERSION );
		wp_localize_script(
			'nva-core-admin',
			'NVACoreAdmin',
			array(
				'chooseImage'     => __( 'Görsel seç', 'namevt-anime-core' ),
				'useImage'        => __( 'Bu görseli kullan', 'namevt-anime-core' ),
				'chooseSubtitle'  => __( 'WebVTT altyazısı seç', 'namevt-anime-core' ),
				'useSubtitle'     => __( 'Bu WebVTT dosyasını kullan', 'namevt-anime-core' ),
				'invalidSubtitle' => __( 'Yalnızca geçerli .vtt dosyaları seçilebilir.', 'namevt-anime-core' ),
				'noSubtitle'      => __( 'Dosya seçilmedi', 'namevt-anime-core' ),
				'sourceLabel'     => __( 'Yeni Kaynak', 'namevt-anime-core' ),
			)
		);
	}

	/**
	 * Anime fields.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_anime_box( $post ) {
		wp_nonce_field( 'nva_core_save_meta', 'nva_core_meta_nonce' );
		$backdrop_id          = absint( get_post_meta( $post->ID, '_nva_backdrop_id', true ) );
		$backdrop             = $backdrop_id ? wp_get_attachment_image_url( $backdrop_id, 'medium' ) : '';
		$episode_card_image_id = absint( get_post_meta( $post->ID, '_nva_episode_card_image_id', true ) );
		$episode_card_image    = $episode_card_image_id ? wp_get_attachment_image_url( $episode_card_image_id, 'medium' ) : '';
		?>
		<div class="nva-admin-grid">
			<?php self::text_field( $post->ID, '_nva_original_title', __( 'Orijinal Başlık', 'namevt-anime-core' ) ); ?>
			<?php self::text_field( $post->ID, '_nva_alternative_titles', __( 'Alternatif İsimler', 'namevt-anime-core' ), 'text', __( 'Virgülle ayırabilirsiniz.', 'namevt-anime-core' ), 'wide' ); ?>
			<?php self::text_field( $post->ID, '_nva_trailer_url', __( 'Fragman Bağlantısı', 'namevt-anime-core' ), 'url', 'https://', 'wide' ); ?>
			<?php self::text_field( $post->ID, '_nva_start_date', __( 'Başlangıç Tarihi', 'namevt-anime-core' ), 'date' ); ?>
			<?php self::text_field( $post->ID, '_nva_end_date', __( 'Bitiş Tarihi', 'namevt-anime-core' ), 'date' ); ?>
			<?php self::text_field( $post->ID, '_nva_episode_count', __( 'Toplam Bölüm', 'namevt-anime-core' ), 'number', '', '', '1', '0' ); ?>
			<?php self::text_field( $post->ID, '_nva_duration', __( 'Bölüm Süresi (dk)', 'namevt-anime-core' ), 'number', '', '', '1', '0' ); ?>
			<?php self::text_field( $post->ID, '_nva_producer', __( 'Yapımcı', 'namevt-anime-core' ) ); ?>
			<?php self::text_field( $post->ID, '_nva_source_type', __( 'Kaynak Türü', 'namevt-anime-core' ), 'text', __( 'Örn. Manga, Light Novel', 'namevt-anime-core' ) ); ?>
			<?php self::text_field( $post->ID, '_nva_age_rating', __( 'Yaş Sınırı', 'namevt-anime-core' ), 'text', __( 'Örn. +13', 'namevt-anime-core' ) ); ?>
			<?php self::text_field( $post->ID, '_nva_external_score', __( 'Harici Puan', 'namevt-anime-core' ), 'number', '', '', '0.1', '0', '10' ); ?>
			<?php self::text_field( $post->ID, '_nva_views', __( 'Görüntülenme', 'namevt-anime-core' ), 'number', '', '', '1', '0' ); ?>
			<div class="nva-admin-field nva-admin-field--wide" data-nva-media-field>
				<label for="nva-backdrop-id"><strong><?php esc_html_e( 'Arka Plan Görseli', 'namevt-anime-core' ); ?></strong></label>
				<input type="hidden" id="nva-backdrop-id" name="_nva_backdrop_id" value="<?php echo esc_attr( $backdrop_id ); ?>" data-nva-media-input>
				<div class="nva-media-preview" data-nva-media-preview>
					<?php if ( $backdrop ) : ?>
						<img src="<?php echo esc_url( $backdrop ); ?>" alt="">
					<?php endif; ?>
				</div>
				<p>
					<button type="button" class="button" data-nva-media-select><?php esc_html_e( 'Görsel Seç', 'namevt-anime-core' ); ?></button>
					<button type="button" class="button-link-delete" data-nva-media-remove><?php esc_html_e( 'Kaldır', 'namevt-anime-core' ); ?></button>
				</p>
			</div>
			<div class="nva-admin-field nva-admin-field--wide" data-nva-media-field>
				<label for="nva-episode-card-image-id"><strong><?php esc_html_e( 'Geniş Bölüm Kartı Görseli', 'namevt-anime-core' ); ?></strong></label>
				<input type="hidden" id="nva-episode-card-image-id" name="_nva_episode_card_image_id" value="<?php echo esc_attr( $episode_card_image_id ); ?>" data-nva-media-input>
				<div class="nva-media-preview" data-nva-media-preview>
					<?php if ( $episode_card_image ) : ?>
						<img src="<?php echo esc_url( $episode_card_image ); ?>" alt="">
					<?php endif; ?>
				</div>
				<p>
					<button type="button" class="button" data-nva-media-select><?php esc_html_e( 'Görsel Seç', 'namevt-anime-core' ); ?></button>
					<button type="button" class="button-link-delete" data-nva-media-remove><?php esc_html_e( 'Kaldır', 'namevt-anime-core' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Kaldığın Yerden Devam Et ve Son Eklenen Bölümler kartlarında kullanılır. Boş bırakırsanız mevcut bölüm görseli veya anime kapağı gösterilir.', 'namevt-anime-core' ); ?></p>
			</div>
			<div class="nva-admin-field nva-admin-field--wide">
				<label class="nva-admin-checkbox">
					<input type="checkbox" name="_nva_featured" value="1" <?php checked( get_post_meta( $post->ID, '_nva_featured', true ) ); ?>>
					<strong><?php esc_html_e( 'Ana sayfa hero ve editör seçkilerinde öne çıkar', 'namevt-anime-core' ); ?></strong>
				</label>
			</div>
		</div>
		<p class="description"><?php esc_html_e( 'Tür, stüdyo, yapım yılı, durum, içerik türü, dil, dublaj/altyazı ve platform bilgilerini sağdaki sınıflandırma kutularından seçin.', 'namevt-anime-core' ); ?></p>
		<?php
	}

	/**
	 * Season fields.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_season_box( $post ) {
		wp_nonce_field( 'nva_core_save_meta', 'nva_core_meta_nonce' );
		?>
		<div class="nva-admin-grid">
			<?php self::post_select( '_nva_anime_id', __( 'Bağlı Anime', 'namevt-anime-core' ), 'nva_anime', absint( get_post_meta( $post->ID, '_nva_anime_id', true ) ) ); ?>
			<?php self::text_field( $post->ID, '_nva_season_number', __( 'Sezon Numarası', 'namevt-anime-core' ), 'number', '', '', '1', '1' ); ?>
			<?php self::text_field( $post->ID, '_nva_season_name', __( 'Sezon Adı', 'namevt-anime-core' ) ); ?>
			<?php self::text_field( $post->ID, '_nva_sort_order', __( 'Sıralama', 'namevt-anime-core' ), 'number', '', '', '1', '0' ); ?>
			<?php self::text_field( $post->ID, '_nva_air_status', __( 'Yayın Durumu', 'namevt-anime-core' ), 'text', __( 'Örn. Devam Ediyor', 'namevt-anime-core' ) ); ?>
		</div>
		<?php
	}

	/**
	 * Episode fields.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_episode_box( $post ) {
		wp_nonce_field( 'nva_core_save_meta', 'nva_core_meta_nonce' );
		?>
		<div class="nva-admin-grid">
			<?php self::post_select( '_nva_anime_id', __( 'Bağlı Anime', 'namevt-anime-core' ), 'nva_anime', absint( get_post_meta( $post->ID, '_nva_anime_id', true ) ) ); ?>
			<?php self::post_select( '_nva_season_id', __( 'Bağlı Sezon', 'namevt-anime-core' ), 'nva_season', absint( get_post_meta( $post->ID, '_nva_season_id', true ) ) ); ?>
			<?php self::text_field( $post->ID, '_nva_episode_number', __( 'Bölüm Numarası', 'namevt-anime-core' ), 'text', __( 'Örn. 4 veya 4.5', 'namevt-anime-core' ) ); ?>
			<?php self::text_field( $post->ID, '_nva_air_date', __( 'Yayın Tarihi', 'namevt-anime-core' ), 'date' ); ?>
			<?php self::text_field( $post->ID, '_nva_duration', __( 'Süre (dk)', 'namevt-anime-core' ), 'number', '', '', '1', '0' ); ?>
			<?php self::text_field( $post->ID, '_nva_intro_end', __( 'Intro Bitişi (sn)', 'namevt-anime-core' ), 'number', __( 'Örn. 90', 'namevt-anime-core' ), '', '0.1', '0' ); ?>
			<?php self::text_field( $post->ID, '_nva_ending_start', __( 'Ending Başlangıcı (sn)', 'namevt-anime-core' ), 'number', __( 'Örn. 1320', 'namevt-anime-core' ), '', '0.1', '0' ); ?>
			<?php self::post_select( '_nva_prev_episode', __( 'Önceki Bölüm (isteğe bağlı)', 'namevt-anime-core' ), 'nva_episode', absint( get_post_meta( $post->ID, '_nva_prev_episode', true ) ), $post->ID ); ?>
			<?php self::post_select( '_nva_next_episode', __( 'Sonraki Bölüm (isteğe bağlı)', 'namevt-anime-core' ), 'nva_episode', absint( get_post_meta( $post->ID, '_nva_next_episode', true ) ), $post->ID ); ?>
			<?php self::text_field( $post->ID, '_nva_views', __( 'İzlenme Sayısı', 'namevt-anime-core' ), 'number', '', '', '1', '0' ); ?>
		</div>
		<p class="description"><?php esc_html_e( 'Önceki/sonraki alanları boş bırakılırsa tema anime, sezon ve bölüm numarasına göre ilişkiyi otomatik hesaplar.', 'namevt-anime-core' ); ?></p>
		<?php
	}

	/**
	 * Video source repeater.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_sources_box( $post ) {
		$sources = nva_core_get_sources( $post->ID );
		if ( empty( $sources ) ) {
			$sources = array( array( 'label' => __( 'Ana Kaynak', 'namevt-anime-core' ), 'url' => '', 'kind' => 'embed', 'language' => 'Türkçe', 'audio' => 'Altyazı', 'subtitles' => array() ) );
		}
		?>
		<p><?php esc_html_e( 'Namevt oynatıcısı için yayınlama hakkınız olan doğrudan MP4/WebM veya HLS (.m3u8) URL’si kullanın. Premium Sunucular açıksa Dailymotion/DoodStream sayfa URL’leri tarayıcı eklentisine aktarılır; kapalıysa Dailymotion güvenli iframe oynatıcısına döner. Harici alan adı ayrıca ayarlardaki izin listesinde bulunmalıdır.', 'namevt-anime-core' ); ?></p>
		<div class="nva-source-rows" data-nva-source-rows>
			<?php foreach ( $sources as $index => $source ) : ?>
				<?php self::source_row( $index, $source ); ?>
			<?php endforeach; ?>
		</div>
		<p><button type="button" class="button button-secondary" data-nva-add-source><?php esc_html_e( 'Kaynak Ekle', 'namevt-anime-core' ); ?></button></p>
		<script type="text/html" id="tmpl-nva-source-row"><?php self::source_row( '{{INDEX}}', array( 'label' => '', 'url' => '', 'kind' => 'media', 'language' => '', 'audio' => '', 'subtitles' => array() ) ); ?></script>
		<script type="text/html" id="tmpl-nva-subtitle-row"><?php self::subtitle_row( '{{SOURCE}}', '{{TRACK}}', array( 'label' => '', 'language' => 'tr', 'attachment_id' => 0, 'default' => 0 ) ); ?></script>
		<?php
	}

	/**
	 * Renders one source row.
	 *
	 * @param int|string $index  Row index.
	 * @param array      $source Source values.
	 * @return void
	 */
	private static function source_row( $index, $source ) {
		$name      = 'nva_video_sources[' . $index . ']';
		$subtitles = isset( $source['subtitles'] ) && is_array( $source['subtitles'] ) ? $source['subtitles'] : array();
		?>
		<div class="nva-source-row" data-nva-source-row data-source-key="<?php echo esc_attr( $index ); ?>">
			<div class="nva-source-row__fields">
			<p><label><span><?php esc_html_e( 'Kaynak Adı', 'namevt-anime-core' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[label]' ); ?>" value="<?php echo esc_attr( $source['label'] ); ?>" placeholder="<?php esc_attr_e( 'Örn. Namevt, Yedek 1', 'namevt-anime-core' ); ?>"></label></p>
			<p><label><span><?php esc_html_e( 'URL', 'namevt-anime-core' ); ?></span><input type="url" name="<?php echo esc_attr( $name . '[url]' ); ?>" value="<?php echo esc_attr( $source['url'] ); ?>" placeholder="https://"></label></p>
			<p><label><span><?php esc_html_e( 'Tür', 'namevt-anime-core' ); ?></span><select name="<?php echo esc_attr( $name . '[kind]' ); ?>"><option value="media" <?php selected( $source['kind'], 'media' ); ?>><?php esc_html_e( 'Doğrudan MP4/WebM', 'namevt-anime-core' ); ?></option><option value="hls" <?php selected( $source['kind'], 'hls' ); ?>><?php esc_html_e( 'HLS (.m3u8)', 'namevt-anime-core' ); ?></option><option value="embed" <?php selected( $source['kind'], 'embed' ); ?>><?php esc_html_e( 'Güvenli Embed (iframe)', 'namevt-anime-core' ); ?></option></select></label></p>
			<p><label><span><?php esc_html_e( 'Dil', 'namevt-anime-core' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[language]' ); ?>" value="<?php echo esc_attr( $source['language'] ); ?>" placeholder="<?php esc_attr_e( 'Türkçe', 'namevt-anime-core' ); ?>"></label></p>
			<p><label><span><?php esc_html_e( 'Ses/Altyazı', 'namevt-anime-core' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[audio]' ); ?>" value="<?php echo esc_attr( $source['audio'] ); ?>" placeholder="<?php esc_attr_e( 'Altyazı veya Dublaj', 'namevt-anime-core' ); ?>"></label></p>
			<p class="nva-source-row__remove"><button type="button" class="button-link-delete" data-nva-remove-source><?php esc_html_e( 'Satırı Kaldır', 'namevt-anime-core' ); ?></button></p>
			</div>
			<div class="nva-source-row__subtitles">
				<div class="nva-source-row__subtitles-head"><strong><?php esc_html_e( 'WebVTT Altyazıları', 'namevt-anime-core' ); ?></strong><button type="button" class="button button-small" data-nva-add-subtitle><?php esc_html_e( 'Altyazı Ekle', 'namevt-anime-core' ); ?></button></div>
				<p class="description"><?php esc_html_e( 'Altyazıyı WordPress Ortam Kütüphanesi’nden seçin veya yeni bir .vtt dosyası yükleyin. Elle WebVTT URL’si girilemez.', 'namevt-anime-core' ); ?></p>
				<div data-nva-subtitle-rows>
					<?php foreach ( $subtitles as $track_index => $subtitle ) : ?>
						<?php self::subtitle_row( $index, $track_index, $subtitle ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders one WebVTT subtitle row inside a source.
	 *
	 * @param int|string $source_index Source row key.
	 * @param int|string $track_index  Subtitle row key.
	 * @param array      $subtitle     Subtitle values.
	 * @return void
	 */
	private static function subtitle_row( $source_index, $track_index, $subtitle ) {
		$name          = 'nva_video_sources[' . $source_index . '][subtitles][' . $track_index . ']';
		$attachment_id = isset( $subtitle['attachment_id'] ) ? absint( $subtitle['attachment_id'] ) : 0;
		$attachment    = $attachment_id ? NVA_Core_Content::get_webvtt_attachment_url( $attachment_id ) : '';
		$filename      = $attachment ? wp_basename( (string) wp_parse_url( $attachment, PHP_URL_PATH ) ) : '';
		?>
		<div class="nva-subtitle-row" data-nva-subtitle-row>
			<label><span><?php esc_html_e( 'Etiket', 'namevt-anime-core' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[label]' ); ?>" value="<?php echo esc_attr( isset( $subtitle['label'] ) ? $subtitle['label'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Türkçe', 'namevt-anime-core' ); ?>"></label>
			<label><span><?php esc_html_e( 'Dil kodu', 'namevt-anime-core' ); ?></span><input type="text" name="<?php echo esc_attr( $name . '[language]' ); ?>" value="<?php echo esc_attr( isset( $subtitle['language'] ) ? $subtitle['language'] : 'tr' ); ?>" placeholder="tr"></label>
			<div class="nva-subtitle-row__file">
				<span><?php esc_html_e( 'WebVTT Dosyası', 'namevt-anime-core' ); ?></span>
				<input type="hidden" name="<?php echo esc_attr( $name . '[attachment_id]' ); ?>" value="<?php echo esc_attr( $attachment_id ); ?>" data-nva-subtitle-attachment>
				<div class="nva-subtitle-row__file-controls">
					<button type="button" class="button button-small" data-nva-subtitle-select><?php esc_html_e( 'Dosya Seç', 'namevt-anime-core' ); ?></button>
					<span class="nva-subtitle-row__filename" data-nva-subtitle-filename aria-live="polite"><?php echo esc_html( $filename ? $filename : __( 'Dosya seçilmedi', 'namevt-anime-core' ) ); ?></span>
					<button type="button" class="button-link-delete" data-nva-subtitle-file-remove <?php echo $attachment_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Dosyayı Temizle', 'namevt-anime-core' ); ?></button>
				</div>
			</div>
			<label class="nva-subtitle-row__default"><input type="checkbox" name="<?php echo esc_attr( $name . '[default]' ); ?>" value="1" <?php checked( ! empty( $subtitle['default'] ) ); ?>> <span><?php esc_html_e( 'Varsayılan', 'namevt-anime-core' ); ?></span></label>
			<button type="button" class="button-link-delete" data-nva-remove-subtitle><?php esc_html_e( 'Kaldır', 'namevt-anime-core' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Saves anime meta.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function save_anime( $post_id ) {
		if ( ! self::can_save( $post_id ) ) {
			return;
		}

		$fields = array(
			'_nva_original_title'     => 'sanitize_text_field',
			'_nva_alternative_titles' => 'sanitize_textarea_field',
			'_nva_backdrop_id'        => array( 'NVA_Core_Content', 'sanitize_image_id' ),
			'_nva_episode_card_image_id' => array( 'NVA_Core_Content', 'sanitize_image_id' ),
			'_nva_trailer_url'        => 'esc_url_raw',
			'_nva_start_date'         => array( 'NVA_Core_Content', 'sanitize_date' ),
			'_nva_end_date'           => array( 'NVA_Core_Content', 'sanitize_date' ),
			'_nva_episode_count'      => 'absint',
			'_nva_duration'           => 'absint',
			'_nva_producer'           => 'sanitize_text_field',
			'_nva_source_type'        => 'sanitize_text_field',
			'_nva_age_rating'         => 'sanitize_text_field',
			'_nva_external_score'     => array( 'NVA_Core_Content', 'sanitize_score' ),
			'_nva_views'              => 'absint',
		);

		self::save_fields( $post_id, $fields );
		update_post_meta( $post_id, '_nva_featured', isset( $_POST['_nva_featured'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Saves season meta.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function save_season( $post_id ) {
		if ( ! self::can_save( $post_id ) ) {
			return;
		}

		self::save_fields(
			$post_id,
			array(
				'_nva_anime_id'      => array( 'NVA_Core_Content', 'sanitize_anime_relationship' ),
				'_nva_season_number' => 'absint',
				'_nva_season_name'   => 'sanitize_text_field',
				'_nva_sort_order'    => 'intval',
				'_nva_air_status'    => 'sanitize_text_field',
			)
		);
	}

	/**
	 * Saves episode meta and source rows.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function save_episode( $post_id ) {
		if ( ! self::can_save( $post_id ) ) {
			return;
		}

		self::save_fields(
			$post_id,
			array(
				'_nva_anime_id'       => array( 'NVA_Core_Content', 'sanitize_anime_relationship' ),
				'_nva_season_id'      => array( 'NVA_Core_Content', 'sanitize_season_relationship' ),
				'_nva_episode_number' => array( 'NVA_Core_Content', 'sanitize_episode_number' ),
				'_nva_air_date'       => array( 'NVA_Core_Content', 'sanitize_date' ),
				'_nva_duration'       => 'absint',
				'_nva_intro_end'      => array( 'NVA_Core_Content', 'sanitize_timestamp' ),
				'_nva_ending_start'   => array( 'NVA_Core_Content', 'sanitize_timestamp' ),
				'_nva_prev_episode'   => array( 'NVA_Core_Content', 'sanitize_episode_relationship' ),
				'_nva_next_episode'   => array( 'NVA_Core_Content', 'sanitize_episode_relationship' ),
				'_nva_views'          => 'absint',
			)
		);

		$sources = isset( $_POST['nva_video_sources'] ) ? wp_unslash( $_POST['nva_video_sources'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $post_id, '_nva_video_sources', NVA_Core_Content::sanitize_sources( $sources ) );
	}

	/**
	 * Adds the video security settings page.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		add_submenu_page(
			'edit.php?post_type=nva_anime',
			__( 'Namevt Anime Ayarları', 'namevt-anime-core' ),
			__( 'Video ve Veri Ayarları', 'namevt-anime-core' ),
			'manage_options',
			'nva-core-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Registers sanitized plugin options.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting( 'nva_core_settings', 'nva_core_allowed_video_hosts', array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_hosts' ), 'default' => nva_core_allowed_video_hosts() ) );
		register_setting( 'nva_core_settings', 'nva_core_allow_local_media', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => true ) );
		register_setting( 'nva_core_settings', 'nva_core_intro_enabled', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => false ) );
		register_setting( 'nva_core_settings', 'nva_core_intro_url', array( 'type' => 'string', 'sanitize_callback' => 'nva_core_sanitize_intro_url', 'default' => '' ) );
		register_setting( 'nva_core_settings', 'nva_core_report_email', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_email', 'default' => get_option( 'admin_email' ) ) );
		register_setting( 'nva_core_settings', 'nva_core_history_limit', array( 'type' => 'integer', 'sanitize_callback' => array( __CLASS__, 'sanitize_history_limit' ), 'default' => 100 ) );
		register_setting( 'nva_core_settings', 'nva_core_premium_servers', array( 'type' => 'boolean', 'sanitize_callback' => 'rest_sanitize_boolean', 'default' => false ) );
		register_setting( 'nva_core_settings', 'nva_core_premium_ext_chrome', array( 'type' => 'string', 'sanitize_callback' => array( __CLASS__, 'sanitize_extension_download_url' ), 'default' => '' ) );
		register_setting( 'nva_core_settings', 'nva_core_premium_ext_firefox', array( 'type' => 'string', 'sanitize_callback' => array( __CLASS__, 'sanitize_extension_download_url' ), 'default' => '' ) );
		register_setting( 'nva_core_settings', 'nva_core_premium_ext_opera', array( 'type' => 'string', 'sanitize_callback' => array( __CLASS__, 'sanitize_extension_download_url' ), 'default' => '' ) );
	}

	/**
	 * Settings UI.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu sayfaya erişim yetkiniz yok.', 'namevt-anime-core' ) );
		}

		$hosts     = implode( "\n", nva_core_allowed_video_hosts() );
		$intro_url = nva_core_sanitize_intro_url( get_option( 'nva_core_intro_url', '' ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Namevt Anime: Video ve Veri Ayarları', 'namevt-anime-core' ); ?></h1>
			<p><?php esc_html_e( 'Harici video kaynakları varsayılan olarak güvenilir kabul edilmez. Yalnızca burada izin verilen alan adları oynatıcıda oluşturulur. Doğrudan HLS akışının manifest ve parça yanıtları sitenize CORS izni vermelidir.', 'namevt-anime-core' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'nva_core_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="nva-core-hosts"><?php esc_html_e( 'İzin Verilen Video Alan Adları', 'namevt-anime-core' ); ?></label></th><td><textarea id="nva-core-hosts" name="nva_core_allowed_video_hosts" rows="8" class="large-text code"><?php echo esc_textarea( $hosts ); ?></textarea><p class="description"><?php esc_html_e( 'Her satıra yalnızca alan adı yazın. Örn. media.example.com. Bu liste bir sağlayıcının gizli medya adresini çözmez; yalnızca yöneticinin girdiği yetkili URL’yi doğrular.', 'namevt-anime-core' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Yerel Medya', 'namevt-anime-core' ); ?></th><td><label><input type="checkbox" name="nva_core_allow_local_media" value="1" <?php checked( get_option( 'nva_core_allow_local_media', 1 ) ); ?>> <?php esc_html_e( 'Bu WordPress sitesindeki medya URL’lerine izin ver', 'namevt-anime-core' ); ?></label></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Video introsu', 'namevt-anime-core' ); ?></th><td><input type="hidden" name="nva_core_intro_enabled" value="0"><label><input type="checkbox" name="nva_core_intro_enabled" value="1" <?php checked( get_option( 'nva_core_intro_enabled', false ) ); ?>> <?php esc_html_e( 'Video introsunu etkinleştir', 'namevt-anime-core' ); ?></label><p class="description"><?php esc_html_e( 'Bu global video yalnız tema tarafından yönetilen native oynatıcıda kullanılır. Bölümdeki Intro Bitişi alanı opening atlama işaretidir ve bu videodan ayrıdır.', 'namevt-anime-core' ); ?></p></td></tr>
					<tr><th scope="row"><label for="nva-core-intro-url"><?php esc_html_e( 'Intro MP4 URL’si', 'namevt-anime-core' ); ?></label></th><td><input id="nva-core-intro-url" type="url" class="regular-text code" name="nva_core_intro_url" value="<?php echo esc_attr( $intro_url ); ?>" placeholder="https://media.example.com/intro.mp4"><p class="description"><?php esc_html_e( 'Yalnızca doğrudan HTTPS .mp4 adresi kabul edilir. URL bu sitenin medya alanında veya izin verilen video alan adlarından birinde olmalıdır; doğrulama uzak sunucuya istek göndermez.', 'namevt-anime-core' ); ?></p></td></tr>
					<tr><th scope="row"><label for="nva-core-email"><?php esc_html_e( 'Hata Bildirim E-postası', 'namevt-anime-core' ); ?></label></th><td><input id="nva-core-email" type="email" class="regular-text" name="nva_core_report_email" value="<?php echo esc_attr( get_option( 'nva_core_report_email', get_option( 'admin_email' ) ) ); ?>"></td></tr>
					<tr><th scope="row"><label for="nva-core-history"><?php esc_html_e( 'Hesap Geçmişi Sınırı', 'namevt-anime-core' ); ?></label></th><td><input id="nva-core-history" type="number" min="20" max="500" name="nva_core_history_limit" value="<?php echo esc_attr( get_option( 'nva_core_history_limit', 100 ) ); ?>"></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Premium Sunucular', 'namevt-anime-core' ); ?></th><td><label><input type="checkbox" name="nva_core_premium_servers" value="1" <?php checked( get_option( 'nva_core_premium_servers', false ) ); ?>> <?php esc_html_e( 'Premium Sunucu Desteğini (Dailymotion ve DoodStream Eklenti Entegrasyonu) Aktifleştir', 'namevt-anime-core' ); ?></label></td></tr>
					<tr><th scope="row"><label for="nva-core-ext-chrome"><?php esc_html_e( 'Chrome Eklenti Linki', 'namevt-anime-core' ); ?></label></th><td><input id="nva-core-ext-chrome" type="url" class="regular-text" name="nva_core_premium_ext_chrome" value="<?php echo esc_attr( get_option( 'nva_core_premium_ext_chrome', '' ) ); ?>" placeholder="https://"></td></tr>
					<tr><th scope="row"><label for="nva-core-ext-firefox"><?php esc_html_e( 'Firefox Eklenti Linki', 'namevt-anime-core' ); ?></label></th><td><input id="nva-core-ext-firefox" type="url" class="regular-text" name="nva_core_premium_ext_firefox" value="<?php echo esc_attr( get_option( 'nva_core_premium_ext_firefox', '' ) ); ?>" placeholder="https://"></td></tr>
					<tr><th scope="row"><label for="nva-core-ext-opera"><?php esc_html_e( 'Opera Eklenti Linki', 'namevt-anime-core' ); ?></label></th><td><input id="nva-core-ext-opera" type="url" class="regular-text" name="nva_core_premium_ext_opera" value="<?php echo esc_attr( get_option( 'nva_core_premium_ext_opera', '' ) ); ?>" placeholder="https://"></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Sanitizes allowed hosts.
	 *
	 * @param mixed $value Submitted textarea or array.
	 * @return array
	 */
	public static function sanitize_hosts( $value ) {
		$items = is_array( $value ) ? $value : preg_split( '/[\r\n,]+/', (string) $value );
		$hosts = array();
		foreach ( $items as $item ) {
			$host = strtolower( preg_replace( '/^www\./', '', trim( sanitize_text_field( $item ) ) ) );
			if ( preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $host ) ) {
				$hosts[] = $host;
			}
		}

		return array_values( array_unique( $hosts ) );
	}

	/**
	 * Bounds stored user history.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public static function sanitize_history_limit( $value ) {
		return max( 20, min( 500, absint( $value ) ) );
	}

	/**
	 * Allows only HTTPS extension downloads or a safe same-site root-relative URL.
	 *
	 * @param mixed $value Download URL candidate.
	 * @return string
	 */
	public static function sanitize_extension_download_url( $value ) {
		if ( ! is_scalar( $value ) || is_bool( $value ) ) {
			return '';
		}

		$url = trim( wp_unslash( (string) $value ) );
		if ( '' === $url || preg_match( '/[\\x00-\\x20\\x7f]/', $url ) ) {
			return '';
		}

		$parts = wp_parse_url( $url );
		if ( false === $parts ) {
			return '';
		}

		if ( isset( $parts['scheme'] ) ) {
			if ( 'https' !== strtolower( (string) $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
				return '';
			}

			return esc_url_raw( $url, array( 'https' ) );
		}

		if ( '/' !== substr( $url, 0, 1 ) || '//' === substr( $url, 0, 2 ) || false !== strpos( $url, '\\' ) || isset( $parts['host'] ) ) {
			return '';
		}

		$path = isset( $parts['path'] ) ? rawurldecode( (string) $parts['path'] ) : '';
		foreach ( explode( '/', $path ) as $segment ) {
			if ( '.' === $segment || '..' === $segment ) {
				return '';
			}
		}

		return esc_url_raw( $url );
	}

	/**
	 * Admin columns for seasons.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function season_columns( $columns ) {
		$columns['nva_anime']  = __( 'Anime', 'namevt-anime-core' );
		$columns['nva_number'] = __( 'Sezon', 'namevt-anime-core' );
		return $columns;
	}

	/**
	 * Season column output.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public static function render_season_column( $column, $post_id ) {
		if ( 'nva_anime' === $column ) {
			echo esc_html( get_the_title( absint( get_post_meta( $post_id, '_nva_anime_id', true ) ) ) ?: '—' );
		} elseif ( 'nva_number' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_nva_season_number', true ) ?: '—' );
		}
	}

	/**
	 * Admin columns for episodes.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function episode_columns( $columns ) {
		$columns['nva_anime']   = __( 'Anime', 'namevt-anime-core' );
		$columns['nva_season']  = __( 'Sezon', 'namevt-anime-core' );
		$columns['nva_episode'] = __( 'Bölüm', 'namevt-anime-core' );
		return $columns;
	}

	/**
	 * Episode column output.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public static function render_episode_column( $column, $post_id ) {
		if ( 'nva_anime' === $column ) {
			echo esc_html( get_the_title( absint( get_post_meta( $post_id, '_nva_anime_id', true ) ) ) ?: '—' );
		} elseif ( 'nva_season' === $column ) {
			echo esc_html( get_the_title( absint( get_post_meta( $post_id, '_nva_season_id', true ) ) ) ?: '—' );
		} elseif ( 'nva_episode' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_nva_episode_number', true ) ?: '—' );
		}
	}

	/**
	 * Generic native text field.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $key        Meta key.
	 * @param string $label      Label.
	 * @param string $type       Input type.
	 * @param string $placeholder Placeholder.
	 * @param string $class      Extra field class.
	 * @param string $step       Number step.
	 * @param string $min        Number min.
	 * @param string $max        Number max.
	 * @return void
	 */
	private static function text_field( $post_id, $key, $label, $type = 'text', $placeholder = '', $class = '', $step = '', $min = '', $max = '' ) {
		$value = get_post_meta( $post_id, $key, true );
		?>
		<p class="nva-admin-field <?php echo 'wide' === $class ? 'nva-admin-field--wide' : ''; ?>">
			<label for="<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
			<input id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo $step ? 'step="' . esc_attr( $step ) . '"' : ''; ?> <?php echo '' !== $min ? 'min="' . esc_attr( $min ) . '"' : ''; ?> <?php echo '' !== $max ? 'max="' . esc_attr( $max ) . '"' : ''; ?>>
		</p>
		<?php
	}

	/**
	 * Linked-post selector.
	 *
	 * @param string $name       Field name.
	 * @param string $label      Label.
	 * @param string $post_type  Related post type.
	 * @param int    $selected   Selected ID.
	 * @param int    $exclude_id Excluded ID.
	 * @return void
	 */
	private static function post_select( $name, $label, $post_type, $selected, $exclude_id = 0 ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'exclude'        => $exclude_id ? array( $exclude_id ) : array(),
			)
		);
		?>
		<p class="nva-admin-field">
			<label for="<?php echo esc_attr( $name ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
			<select id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>">
				<option value="0"><?php esc_html_e( '— Seçin —', 'namevt-anime-core' ); ?></option>
				<?php foreach ( $posts as $related ) : ?>
					<option value="<?php echo esc_attr( $related->ID ); ?>" <?php selected( $selected, $related->ID ); ?>><?php echo esc_html( $related->post_title . ' (#' . $related->ID . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Verifies nonce, capability and save context.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private static function can_save( $post_id ) {
		if ( ! isset( $_POST['nva_core_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nva_core_meta_nonce'] ) ), 'nva_core_save_meta' ) ) {
			return false;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Saves a sanitized field map.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $fields  Key => sanitizer.
	 * @return void
	 */
	private static function save_fields( $post_id, $fields ) {
		foreach ( $fields as $key => $sanitizer ) {
			$value = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			update_post_meta( $post_id, $key, call_user_func( $sanitizer, $value ) );
		}
	}
}
