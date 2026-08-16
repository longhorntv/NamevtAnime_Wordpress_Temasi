<?php
/**
 * Creates and locates the bundled browser extension privacy policy page.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the privacy policy portable with the Core data layer.
 */
final class NVA_Core_Privacy {

	/**
	 * Page slug used by the public site and extension store listings.
	 */
	const PAGE_SLUG = 'eklenti-gizlilik-politikasi';

	/**
	 * Post meta flag used to find the managed page after its slug changes.
	 */
	const PAGE_META_KEY = '_nva_core_privacy_page';

	/**
	 * Option containing the latest known page ID.
	 */
	const PAGE_OPTION = 'nva_core_privacy_page_id';

	/**
	 * Changes only when the bundled policy text or provisioning contract changes.
	 */
	const CONTENT_VERSION = '1.2.5-20260815';

	/**
	 * Registers the upgrade repair hook.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_ensure_page' ) );
	}

	/**
	 * Returns the managed privacy page ID regardless of publication state.
	 *
	 * @return int
	 */
	public static function get_page_id() {
		$stored_id = absint( get_option( self::PAGE_OPTION, 0 ) );
		if ( self::is_managed_page( $stored_id ) ) {
			return $stored_id;
		}

		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
				'posts_per_page' => 1,
				'meta_key'       => self::PAGE_META_KEY,
				'meta_value'     => '1',
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		if ( $pages ) {
			return absint( $pages[0] );
		}

		$candidate = get_page_by_path( self::PAGE_SLUG, OBJECT, 'page' );
		if ( $candidate && self::is_page_record( $candidate->ID ) && 'trash' !== get_post_status( $candidate->ID ) ) {
			return absint( $candidate->ID );
		}

		return 0;
	}

	/**
	 * Creates the policy once and preserves later administrator edits.
	 *
	 * @return int Page ID, or zero when creation failed.
	 */
	public static function ensure_page() {
		$page_id = self::get_page_id();

		if ( ! $page_id ) {
			$page_id = wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => __( 'NamevtAnime Tarayıcı Eklentisi Gizlilik Politikası', 'namevt-anime-core' ),
					'post_name'      => self::PAGE_SLUG,
					'post_content'   => self::get_default_content(),
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				return 0;
			}
		}

		$page_id = absint( $page_id );
		update_post_meta( $page_id, self::PAGE_META_KEY, '1' );
		update_option( self::PAGE_OPTION, $page_id, false );

		$current_privacy_id = absint( get_option( 'wp_page_for_privacy_policy', 0 ) );
		if ( 'publish' === get_post_status( $page_id ) && ! self::is_site_privacy_page_available( $current_privacy_id ) ) {
			update_option( 'wp_page_for_privacy_policy', $page_id );
		}

		return $page_id;
	}

	/**
	 * Repairs a missing page once after each Core upgrade.
	 *
	 * @return void
	 */
	public static function maybe_ensure_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( self::CONTENT_VERSION === get_option( 'nva_core_privacy_page_schema' ) && self::get_page_id() ) {
			return;
		}

		if ( self::ensure_page() ) {
			update_option( 'nva_core_privacy_page_schema', self::CONTENT_VERSION, false );
		}
	}

	/**
	 * Checks whether an ID belongs to the managed page, including in trash.
	 *
	 * @param int $page_id Candidate page ID.
	 * @return bool
	 */
	private static function is_managed_page( $page_id ) {
		$page_id = absint( $page_id );
		return self::is_page_record( $page_id ) && '1' === (string) get_post_meta( $page_id, self::PAGE_META_KEY, true );
	}

	/**
	 * Checks whether an ID belongs to any existing WordPress page record.
	 *
	 * @param int $page_id Candidate page ID.
	 * @return bool
	 */
	private static function is_page_record( $page_id ) {
		$page_id = absint( $page_id );
		return $page_id && 'page' === get_post_type( $page_id ) && false !== get_post_status( $page_id );
	}

	/**
	 * Preserves an administrator-selected site privacy page in any live state.
	 *
	 * @param int $page_id Candidate page ID.
	 * @return bool
	 */
	private static function is_site_privacy_page_available( $page_id ) {
		return self::is_page_record( $page_id ) && 'trash' !== get_post_status( $page_id );
	}

	/**
	 * Returns the initial Gutenberg-compatible policy content.
	 *
	 * Existing pages are never overwritten when this bundled copy changes.
	 *
	 * @return string
	 */
	private static function get_default_content() {
		$blocks = array(
			'<p class="wp-block-paragraph"><strong>' . esc_html__( 'Yürürlük tarihi:', 'namevt-anime-core' ) . '</strong> ' . esc_html__( '15 Ağustos 2026', 'namevt-anime-core' ) . '<br><strong>' . esc_html__( 'Kapsanan sürümler:', 'namevt-anime-core' ) . '</strong> ' . esc_html__( 'NamevtAnime sitesi ile Firefox, Chrome ve Opera 1.2.5 tarayıcı eklentisi', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Genel bakış', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'NamevtAnime Premium Sunucu Eklentisi yalnız desteklenen anime.namevt.com bölüm sayfalarında, kullanıcı Premium Sekmesi’nden bir kaynak seçtiğinde çalışır. Eklentinin sayfa düzeyindeki kodu başka internet sitelerinde çalışmaz. Amacı, kullanıcı tarafından seçilen Premium Sunucu kaynağının oynatma bilgisini mevcut NamevtAnime oynatıcısına hazırlamaktır.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Site hesabı ve izleme verileri', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Giriş yapmadan kullanılan favoriler, daha sonra izle listesi, izleme geçmişi ve bölüm ilerlemesi yalnız kullanıcının tarayıcısındaki localStorage alanında tutulur ve profil sayfasındaki veri temizleme aracıyla silinebilir. Giriş yapıldığında listeler ile ilerleme WordPress kullanıcı hesabına bağlı olarak veritabanında saklanabilir. Kullanıcının görünen adı, e-posta adresi, profil açıklaması, puanları ve yorumları WordPress hesabı ve yorum sistemi kapsamında işlenir.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'İletişim formu verileri', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'İletişim formu gönderildiğinde ad soyad, e-posta adresi, konu, mesaj, onay ve gönderim zamanı WordPress veritabanında özel bir kayıt olarak saklanır. Kayıtlar herkese açık değildir ve yalnız site yönetimi yetkisine sahip yöneticiler tarafından görüntülenebilir veya silinebilir. Form ham IP adresini, tarayıcı bilgisini ya da yönlendiren sayfayı mesaj kaydına yazmaz; spam hız sınırı için oluşturulan geri döndürülemez geçici özetler kısa süre sonra otomatik olarak sona erer.', 'namevt-anime-core' ) . '</p>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Site yöneticisi hCaptcha for WP eklentisini etkinleştirmişse iletişim formu gönderilmeden önce insan doğrulaması istenir. Bu doğrulama sırasında hCaptcha, IP adresi ve tarayıcıya ait teknik istek verilerini kendi politikası kapsamında işleyebilir; NamevtAnime bu verileri iletişim mesajı kaydına eklemez.', 'namevt-anime-core' ) . ' <a href="https://www.hcaptcha.com/privacy">' . esc_html__( 'hCaptcha Gizlilik Politikası', 'namevt-anime-core' ) . '</a>.</p>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Mesaj formdan gönderildiğinde otomatik e-posta iletilmez. Yönetici gerekli görürse kullanıcının verdiği e-posta adresine kendi e-posta uygulamasından ulaşabilir. Kayıtlar yönetici tarafından silinene veya WordPress kişisel veri silme aracıyla geçerli bir talep tamamlanana kadar tutulur. WordPress kişisel veri dışa aktarma aracı, aynı e-posta adresiyle ilişkilendirilmiş iletişim kayıtlarını da kapsar.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'İşlenen veriler', 'namevt-anime-core' ) . '</h2>',
			'<ul class="wp-block-list"><li>' . esc_html__( 'Kullanıcının seçtiği sağlayıcı bağlantısı veya video kimliği', 'namevt-anime-core' ) . '</li><li>' . esc_html__( 'Oynatma için gereken sağlayıcı yanıtı, poster ve HTTPS HLS/MP4 medya adresi', 'namevt-anime-core' ) . '</li><li>' . esc_html__( 'Dinamik medya alan adı kullanıldığında yalnız o işlem için gereken tam HTTPS kökeni ve Referer bilgisi', 'namevt-anime-core' ) . '</li></ul>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Bu bilgiler yalnız kullanıcının başlattığı oynatma işlemi sırasında geçici olarak işlenir. Eklenti genel tarama geçmişini, form içeriklerini, parolaları, ödeme bilgilerini veya ilgisiz sayfa verilerini toplamaz.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Teknik veri akışı', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Dailymotion kaynağı seçildiğinde gerekli oynatma meta verisi kullanıcının tarayıcısından doğrudan Dailymotion’a gönderilen HTTPS isteğiyle alınır. Bu istek credentials: omit ile yapılır; eklenti Dailymotion çerezlerini isteğe eklemez ve cookies izni istemez. Dönen medya adresi yalnız cdndirector.dailymotion.com veya doğrulanmış bir dmcdn.net alt alan adıysa kabul edilir.', 'namevt-anime-core' ) . '</p>',
			'<p class="wp-block-paragraph">' . esc_html__( 'DoodStream kaynağı seçildiğinde Chrome ve Firefox sürümleri yalnız kullanıcının seçtiği izin verilen sağlayıcı sayfasını geçici ve etkin olmayan bir sekmede açar. Paket içindeki yardımcı kod bu sayfaya yalnız bu işlem için programlı olarak eklenir; sağlayıcı sayfalarında sürekli çalışan genel bir içerik betiği yoktur. Tarayıcı normal sağlayıcı sayfası yüklemesine hizmetin kendi çerezlerini ekleyebilir; eklenti bu çerezleri ayrıca okuyamaz, kopyalayamaz veya geliştiriciye ait bir sunucuya göndermez. Medya adresi hazırlandığında adres aynı NamevtAnime oynatıcısına iletilir ve geçici sekme kapatılır.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Site ve alan adı izinleri', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Eklentinin bildirime dayalı içerik betiği yalnız https://anime.namevt.com/* adresinde çalışır. Namevt ana alanında, diğer alt alanlarda, localhost’ta veya ilgisiz internet sitelerinde sayfa kodu çalıştırılmaz.', 'namevt-anime-core' ) . '</p>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Chrome ve Firefox paketlerindeki optional_host_permissions bildirimi, önceden adı bilinemeyen bir dinamik medya alan adı için kullanıcıdan işlem sırasında yalnız tam https://<alan-adı>/* iznini isteyebilmek amacıyla bulunur. Eklenti joker tüm-site desenini hiçbir zaman permissions.request() çağrısına göndermez. İstek yalnız eklentiye ait penceredeki kullanıcının doğrudan tıklamasıyla yapılır. Tarayıcı verilen tam alan adı iznini kullanıcı kaldırana kadar kendi eklenti izinleri bölümünde tutabilir.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Tarayıcı izinlerinin kullanımı', 'namevt-anime-core' ) . '</h2>',
			'<ul class="wp-block-list"><li>' . esc_html__( 'declarativeNetRequestWithHostAccess: Chrome ve Firefox’ta, yalnız izin verilmiş medya alan adı ve NamevtAnime başlatıcısı için oturumla sınırlı gerekli istek başlığını hazırlamak amacıyla kullanılır. Eski kalıcı kural kimlikleri yükseltme sırasında temizlenir.', 'namevt-anime-core' ) . '</li><li>' . esc_html__( 'scripting: Chrome ve Firefox’ta, yalnız kullanıcı bir Premium Sunucu seçtikten sonra izin verilen geçici sağlayıcı sekmesine paket içindeki yardımcı kodu eklemek amacıyla kullanılır.', 'namevt-anime-core' ) . '</li><li>' . esc_html__( 'Gerekli sağlayıcı alan adları: Seçilen kaynağın meta verisini ve medya yanıtını doğrudan ilgili üçüncü taraf hizmetten almak için kullanılır.', 'namevt-anime-core' ) . '</li></ul>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Eklenti hassas sekme bilgilerini okumaya yarayan tabs iznini, localhost/127.0.0.1 erişimini, depolama iznini veya tüm sitelerde sürekli sayfa erişimini istemez.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Opera sürümünün farkı', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Opera 1.2.5 paketi yalnız sabit Dailymotion akışını destekler. DoodStream sağlayıcı sekmesi iş akışını, dinamik medya alan adı iznini, optional_host_permissions, scripting, declarativeNetRequestWithHostAccess veya tabs iznini içermez. Sayfa kodu Opera’da da yalnız anime.namevt.com üzerinde çalışır.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Saklama, analiz ve paylaşım', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Eklenti uzantı depolaması kullanmaz; seçilen bağlantıyı, oynatma yanıtını, medya adresini, izleme geçmişini veya kalıcı kullanıcı kimliğini saklamaz. Analiz, telemetri, reklam SDK’sı, kullanıcı profilleme sistemi veya uzaktan indirilen çalıştırılabilir kod içermez. İşlenen bilgiler geliştiriciye ait bir sunucuya gönderilmez, satılmaz ve reklam amacıyla paylaşılmaz.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Üçüncü taraf hizmetleri', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Sağlayıcı ve medya istekleri kullanıcının tarayıcısından doğrudan seçilen üçüncü taraf hizmete gider. Bu hizmetler IP adresini, tarayıcı bilgisini ve normal HTTP istek verilerini kendi politikaları kapsamında bağımsız olarak işleyebilir. Dailymotion gizlilik politikası:', 'namevt-anime-core' ) . ' <a href="https://legal.dailymotion.com/en/privacy-policy/">' . esc_html__( 'Dailymotion Gizlilik Politikası', 'namevt-anime-core' ) . '</a>.</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Chrome Web Mağazası Sınırlı Kullanım', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'Eklentinin kullanıcı verilerini kullanması yalnız kullanıcıya görünen tek amacını gerçekleştirmekle sınırlıdır. Kullanıcı verileri reklam, kredi değerlendirmesi, satış, profil oluşturma veya bu politikanın dışında bir amaç için kullanılmaz ve Chrome Web Mağazası Kullanıcı Verileri politikasına uygun biçimde işlenir.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'Kullanıcı tercihi ve silme', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . esc_html__( 'İşlem kullanıcı Premium Sunucu kaynağını seçmeden başlamaz. Kullanıcı ek alan adı iznini reddedebilir, daha önce verdiği tam alan adı iznini tarayıcının eklenti ayarlarından kaldırabilir veya eklentiyi kaldırarak kullanımı tamamen durdurabilir. Eklenti geliştirici tarafında kalıcı kullanıcı kaydı tutmadığı için silinecek bir geliştirici hesabı ya da sunucu kaydı bulunmaz.', 'namevt-anime-core' ) . '</p>',
			'<h2 class="wp-block-heading">' . esc_html__( 'İletişim', 'namevt-anime-core' ) . '</h2>',
			'<p class="wp-block-paragraph">' . sprintf(
				/* translators: 1: support email address, 2: public site hostname. */
				esc_html__( 'Gizlilik soruları için %1$s adresinden veya %2$s üzerinden iletişime geçebilirsiniz.', 'namevt-anime-core' ),
				'<a href="mailto:namevtnovel@gmail.com">namevtnovel@gmail.com</a>',
				'<a href="https://anime.namevt.com/">anime.namevt.com</a>'
			) . '</p>',
		);

		return wp_kses_post( implode( "\n\n", $blocks ) );
	}
}
