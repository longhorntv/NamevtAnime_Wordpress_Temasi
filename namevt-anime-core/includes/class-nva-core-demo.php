<?php
/**
 * Optional, explicit demo content importer.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates original placeholder content only when an administrator asks for it.
 */
final class NVA_Core_Demo {

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_post_nva_core_import_demo', array( __CLASS__, 'import' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Adds the importer page.
	 *
	 * @return void
	 */
	public static function add_page() {
		add_submenu_page(
			'edit.php?post_type=nva_anime',
			__( 'Demo İçerik', 'namevt-anime-core' ),
			__( 'Demo İçerik', 'namevt-anime-core' ),
			'manage_options',
			'nva-core-demo',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Importer page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu sayfaya erişim yetkiniz yok.', 'namevt-anime-core' ) );
		}

		$imported = get_option( 'nva_core_demo_content', array() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Namevt Anime Demo İçeriği', 'namevt-anime-core' ); ?></h1>
			<p><?php esc_html_e( 'Bu araç, lisanslı anime görsellerini kopyalamadan özgün örnek anime, sezon ve bölüm kayıtları oluşturur. Kartlar tema içindeki güvenli yer tutucu görseli kullanır.', 'namevt-anime-core' ); ?></p>
			<?php if ( $imported ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Demo içerik daha önce oluşturulmuş. Yinelenen kayıtları önlemek için içe aktarma kilitlendi.', 'namevt-anime-core' ); ?></p></div>
			<?php else : ?>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="nva_core_import_demo">
					<?php wp_nonce_field( 'nva_core_import_demo' ); ?>
					<?php submit_button( __( 'Demo İçeriği Oluştur', 'namevt-anime-core' ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Creates demo data after explicit nonce-protected submission.
	 *
	 * @return void
	 */
	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'namevt-anime-core' ) );
		}
		check_admin_referer( 'nva_core_import_demo' );

		if ( get_option( 'nva_core_demo_content', array() ) ) {
			self::redirect( 'exists' );
		}

		$genres = array( 'Aksiyon', 'Fantastik', 'Macera', 'Bilim Kurgu', 'Dram', 'Komedi', 'Gizem', 'Yaşamdan Kesitler' );
		foreach ( $genres as $genre ) {
			if ( ! term_exists( $genre, 'nva_genre' ) ) {
				wp_insert_term( $genre, 'nva_genre' );
			}
		}

		$terms = array(
			'nva_status'   => array( 'Devam Ediyor', 'Tamamlandı' ),
			'nva_format'   => array( 'TV Serisi', 'Film' ),
			'nva_language' => array( 'Japonca', 'Türkçe' ),
			'nva_audio'    => array( 'Türkçe Altyazı', 'Türkçe Dublaj' ),
			'nva_platform' => array( 'Namevt' ),
			'nva_studio'   => array( 'Namevt Studio' ),
			'nva_year'     => array( gmdate( 'Y' ), (string) ( (int) gmdate( 'Y' ) - 1 ) ),
		);
		foreach ( $terms as $taxonomy => $names ) {
			foreach ( $names as $name ) {
				if ( ! term_exists( $name, $taxonomy ) ) {
					wp_insert_term( $name, $taxonomy );
				}
			}
		}

		$shows = array(
			array( 'Gölgelerin Ardında', 'Shadowbound Chronicle', 'Bir sınır kentinin genç izcisi, kayıp yıldız haritasının peşinde gölgelerle örülü eski bir sırrı açığa çıkarır.', array( 'Fantastik', 'Macera' ), 8.7, true ),
			array( 'Neon Ufuk', 'Neon Horizon', 'Yüzen metropolün arşivcisi, şehrin anılarını silen bir ağ hatasını çözmek için yeraltı pilotlarıyla güçlerini birleştirir.', array( 'Bilim Kurgu', 'Gizem' ), 8.4, true ),
			array( 'Ay Işığı Mutfağı', 'Moonlit Kitchen', 'Gece açık küçük bir lokanta, her bölümde farklı bir yolcunun hayatını değiştiren sıcak bir yemeğe ev sahipliği yapar.', array( 'Yaşamdan Kesitler', 'Komedi' ), 8.1, false ),
			array( 'Kızıl Pusula', 'Crimson Compass', 'Kendi yönünü gösteren esrarengiz bir pusula, iki rakip kâşifi dünyanın unutulmuş kıyılarına sürükler.', array( 'Aksiyon', 'Macera' ), 8.9, true ),
			array( 'Sessiz Yörünge', 'Silent Orbit', 'Uzak bir araştırma istasyonunda kalan altı kişi, Dünya’dan gelen son mesajın gerçek olup olmadığını sorgular.', array( 'Bilim Kurgu', 'Dram' ), 8.0, false ),
			array( 'Rüzgârın Notları', 'Notes of the Wind', 'Kasabanın eski radyo kulesini onaran lise kulübü, yıllar önce kaydedilmiş bir ses günlüğü bulur.', array( 'Dram', 'Yaşamdan Kesitler' ), 7.9, false ),
		);

		$created = array( 'anime' => array(), 'season' => array(), 'episode' => array(), 'pages' => array() );
		foreach ( $shows as $show_index => $show ) {
			$anime_id = wp_insert_post(
				array(
					'post_type'    => 'nva_anime',
					'post_status'  => 'publish',
					'post_title'   => $show[0],
					'post_content' => $show[2],
					'post_excerpt' => wp_trim_words( $show[2], 24 ),
				)
			);
			if ( is_wp_error( $anime_id ) ) {
				continue;
			}

			$created['anime'][] = $anime_id;
			update_post_meta( $anime_id, '_nva_original_title', $show[1] );
			update_post_meta( $anime_id, '_nva_episode_count', 4 );
			update_post_meta( $anime_id, '_nva_duration', 24 );
			update_post_meta( $anime_id, '_nva_age_rating', '+13' );
			update_post_meta( $anime_id, '_nva_source_type', 'Özgün Hikâye' );
			update_post_meta( $anime_id, '_nva_external_score', $show[4] );
			update_post_meta( $anime_id, '_nva_views', 3200 - ( $show_index * 340 ) );
			update_post_meta( $anime_id, '_nva_featured', $show[5] ? 1 : 0 );
			update_post_meta( $anime_id, '_nva_start_date', gmdate( 'Y-m-d', strtotime( '-' . ( $show_index + 1 ) . ' months' ) ) );
			wp_set_object_terms( $anime_id, $show[3], 'nva_genre' );
			wp_set_object_terms( $anime_id, 'Devam Ediyor', 'nva_status' );
			wp_set_object_terms( $anime_id, 'TV Serisi', 'nva_format' );
			wp_set_object_terms( $anime_id, 'Japonca', 'nva_language' );
			wp_set_object_terms( $anime_id, 0 === $show_index % 2 ? 'Türkçe Altyazı' : 'Türkçe Dublaj', 'nva_audio' );
			wp_set_object_terms( $anime_id, 'Namevt', 'nva_platform' );
			wp_set_object_terms( $anime_id, 'Namevt Studio', 'nva_studio' );
			wp_set_object_terms( $anime_id, gmdate( 'Y' ), 'nva_year' );

			$season_id = wp_insert_post(
				array(
					'post_type'   => 'nva_season',
					'post_status' => 'publish',
					'post_title'  => $show[0] . ' — 1. Sezon',
				)
			);
			if ( is_wp_error( $season_id ) ) {
				continue;
			}
			$created['season'][] = $season_id;
			update_post_meta( $season_id, '_nva_anime_id', $anime_id );
			update_post_meta( $season_id, '_nva_season_number', 1 );
			update_post_meta( $season_id, '_nva_season_name', 'Başlangıç' );
			update_post_meta( $season_id, '_nva_sort_order', 1 );
			update_post_meta( $season_id, '_nva_air_status', 'Devam Ediyor' );

			$episode_ids = array();
			for ( $episode_number = 1; $episode_number <= 4; $episode_number++ ) {
				$episode_id = wp_insert_post(
					array(
						'post_type'    => 'nva_episode',
						'post_status'  => 'publish',
						'post_title'   => $show[0] . ' — ' . $episode_number . '. Bölüm',
						'post_content' => sprintf( __( '%1$s serisinin %2$d. demo bölümü. Bu metin tema akışını güvenli ve lisanssız içerikle göstermek için oluşturuldu.', 'namevt-anime-core' ), $show[0], $episode_number ),
						'post_date'    => gmdate( 'Y-m-d H:i:s', strtotime( '-' . ( ( 4 - $episode_number ) + $show_index ) . ' days' ) ),
					)
				);
				if ( is_wp_error( $episode_id ) ) {
					continue;
				}
				$episode_ids[]             = $episode_id;
				$created['episode'][]       = $episode_id;
				update_post_meta( $episode_id, '_nva_anime_id', $anime_id );
				update_post_meta( $episode_id, '_nva_season_id', $season_id );
				update_post_meta( $episode_id, '_nva_episode_number', (string) $episode_number );
				update_post_meta( $episode_id, '_nva_air_date', gmdate( 'Y-m-d', strtotime( '-' . ( 4 - $episode_number ) . ' days' ) ) );
				update_post_meta( $episode_id, '_nva_duration', 24 );
				update_post_meta( $episode_id, '_nva_views', 1200 - ( $episode_number * 75 ) );
				update_post_meta(
					$episode_id,
					'_nva_video_sources',
					array(
						array(
							'label'    => 'Açık Kaynak Demo',
							'url'      => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
							'kind'     => 'embed',
							'language' => 'Türkçe',
							'audio'    => 'Altyazı',
						),
						array(
							'label'    => 'Yedek Demo',
							'url'      => 'https://youtu.be/aqz-KE-bpKQ',
							'kind'     => 'embed',
							'language' => 'Türkçe',
							'audio'    => 'Dublaj',
						),
					)
				);
			}

			foreach ( $episode_ids as $index => $episode_id ) {
				if ( isset( $episode_ids[ $index - 1 ] ) ) {
					update_post_meta( $episode_id, '_nva_prev_episode', $episode_ids[ $index - 1 ] );
				}
				if ( isset( $episode_ids[ $index + 1 ] ) ) {
					update_post_meta( $episode_id, '_nva_next_episode', $episode_ids[ $index + 1 ] );
				}
			}
		}

		$profile_page = get_page_by_path( 'profil' );
		if ( ! $profile_page ) {
			$profile_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Profilim', 'namevt-anime-core' ),
					'post_name'    => 'profil',
					'post_content' => __( 'Favorileriniz, izleme listeniz ve ilerlemeniz bu sayfada görüntülenir.', 'namevt-anime-core' ),
				)
			);
			if ( ! is_wp_error( $profile_id ) ) {
				update_post_meta( $profile_id, '_wp_page_template', 'page-profile.php' );
				$created['pages'][] = $profile_id;
			}
		}

		update_option( 'nva_core_demo_content', $created, false );
		self::redirect( 'success' );
	}

	/**
	 * Displays one-time importer result notices.
	 *
	 * @return void
	 */
	public static function notice() {
		if ( empty( $_GET['page'] ) || 'nva-core-demo' !== sanitize_key( wp_unslash( $_GET['page'] ) ) || empty( $_GET['nva_demo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$result = sanitize_key( wp_unslash( $_GET['nva_demo'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'success' === $result ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Demo anime, sezon, bölüm ve profil sayfası oluşturuldu.', 'namevt-anime-core' ) . '</p></div>';
		} elseif ( 'exists' === $result ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Demo içerik zaten mevcut; yinelenen kayıt oluşturulmadı.', 'namevt-anime-core' ) . '</p></div>';
		}
	}

	/**
	 * Redirects back to the importer page.
	 *
	 * @param string $result Result key.
	 * @return void
	 */
	private static function redirect( $result ) {
		wp_safe_redirect( add_query_arg( array( 'post_type' => 'nva_anime', 'page' => 'nva-core-demo', 'nva_demo' => $result ), admin_url( 'edit.php' ) ) );
		exit;
	}
}
