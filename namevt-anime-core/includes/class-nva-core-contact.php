<?php
/**
 * Contact form storage and administrator-only message screens.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores contact messages without exposing them on the public site or REST API.
 */
final class NVA_Core_Contact {

	/**
	 * Internal post type used for contact messages.
	 */
	const POST_TYPE = 'nva_contact_message';

	/** hCaptcha for WP action paired with the contact widget nonce. */
	const HCAPTCHA_ACTION = 'nva_contact';

	/** hCaptcha for WP response/nonce field name. */
	const HCAPTCHA_NAME = 'nva_hcaptcha_contact';

	/**
	 * Registers public submission and private administration hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'admin_post_nopriv_nva_contact_submit', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_nva_contact_submit', array( __CLASS__, 'handle_submission' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_message_boxes' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_styles' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'message_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_message_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'message_row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, array( __CLASS__, 'message_bulk_actions' ) );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'disable_message_editor' ), 10, 2 );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_privacy_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_privacy_eraser' ) );
	}

	/**
	 * Registers a non-public, administrator-only message post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'İletişim Mesajları', 'namevt-anime-core' ),
					'singular_name'      => __( 'İletişim Mesajı', 'namevt-anime-core' ),
					'menu_name'          => __( 'İletişim Mesajları', 'namevt-anime-core' ),
					'all_items'          => __( 'Tüm Mesajlar', 'namevt-anime-core' ),
					'edit_item'          => __( 'Mesajı Görüntüle', 'namevt-anime-core' ),
					'search_items'       => __( 'Mesajlarda Ara', 'namevt-anime-core' ),
					'not_found'          => __( 'İletişim mesajı bulunamadı.', 'namevt-anime-core' ),
					'not_found_in_trash' => __( 'Çöp kutusunda iletişim mesajı bulunamadı.', 'namevt-anime-core' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'can_export'          => false,
				'query_var'           => false,
				'rewrite'             => false,
				'menu_icon'           => 'dashicons-email-alt',
				'menu_position'       => 25,
				'supports'            => array(),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => 'manage_options',
					'read_post'              => 'manage_options',
					'delete_post'            => 'manage_options',
					'edit_posts'             => 'manage_options',
					'edit_others_posts'      => 'manage_options',
					'edit_private_posts'     => 'manage_options',
					'edit_published_posts'   => 'manage_options',
					'delete_posts'           => 'manage_options',
					'delete_private_posts'   => 'manage_options',
					'delete_published_posts' => 'manage_options',
					'delete_others_posts'    => 'manage_options',
					'publish_posts'          => 'do_not_allow',
					'read_private_posts'     => 'manage_options',
					'create_posts'           => 'do_not_allow',
				),
			)
		);
	}

	/**
	 * Handles a front-end contact submission and always redirects back to the form.
	 *
	 * @return void
	 */
	public static function handle_submission() {
		$request_method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( $_SERVER['REQUEST_METHOD'] ) : '';
		$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) && is_scalar( $_SERVER['CONTENT_LENGTH'] ) ? absint( $_SERVER['CONTENT_LENGTH'] ) : 0;
		if ( 'POST' !== $request_method || $content_length > 32768 ) {
			self::redirect( 'invalid' );
		}

		$nonce = sanitize_text_field( self::field_string( $_POST, 'nva_contact_nonce' ) );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'nva_contact_submit' ) ) {
			self::redirect( 'invalid' );
		}

		if ( isset( $_POST['nva_contact_website'] ) && ! is_scalar( $_POST['nva_contact_website'] ) ) {
			self::redirect( 'invalid' );
		}
		$honeypot = sanitize_text_field( self::field_string( $_POST, 'nva_contact_website' ) );
		if ( '' !== $honeypot ) {
			self::redirect( 'success' );
		}

		$prepared = self::prepare_message( $_POST );
		if ( is_wp_error( $prepared ) ) {
			self::redirect( 'invalid' );
		}

		$rate_key = self::rate_limit_key();
		$duplicate_key = self::duplicate_key( $_POST );
		if ( get_transient( $duplicate_key ) ) {
			self::redirect( 'wait' );
		}

		if ( self::hcaptcha_is_available() ) {
			$captcha_rate_key = self::captcha_attempt_key();
			if ( ! self::reserve_rate_slot( $captcha_rate_key, 10, 15 * MINUTE_IN_SECONDS ) ) {
				self::redirect( 'wait' );
			}
			if ( ! self::verify_hcaptcha() ) {
				self::redirect( 'captcha' );
			}
		}

		if ( ! self::reserve_rate_slot( $rate_key, 3, 15 * MINUTE_IN_SECONDS ) ) {
			self::redirect( 'wait' );
		}

		$message_id = self::insert_message( $prepared );
		if ( is_wp_error( $message_id ) ) {
			self::release_rate_slot( $rate_key, 15 * MINUTE_IN_SECONDS );
			self::redirect( 'error' );
		}

		set_transient( $duplicate_key, '1', 15 * MINUTE_IN_SECONDS );
		self::redirect( 'success' );
	}

	/**
	 * Detects the current public API exposed by an active hCaptcha for WP plugin.
	 *
	 * @return bool
	 */
	public static function hcaptcha_is_available() {
		return shortcode_exists( 'hcaptcha' ) && class_exists( '\\HCaptcha\\Helpers\\API' ) && is_callable( array( '\\HCaptcha\\Helpers\\API', 'verify_post' ) );
	}

	/**
	 * Verifies the contact challenge when hCaptcha for WP is active.
	 *
	 * A missing optional plugin deliberately leaves the form usable. When the
	 * plugin is active, any API error fails closed and no message is stored.
	 *
	 * @return bool
	 */
	public static function verify_hcaptcha() {
		if ( ! self::hcaptcha_is_available() ) {
			return true;
		}

		try {
			return null === \HCaptcha\Helpers\API::verify_post( self::HCAPTCHA_NAME, self::HCAPTCHA_ACTION );
		} catch ( Throwable $error ) {
			return false;
		}
	}

	/**
	 * Validates and stores a message. Kept separate for deterministic tests.
	 *
	 * @param array $data Raw field map.
	 * @return int|WP_Error
	 */
	public static function create_message( $data ) {
		$prepared = self::prepare_message( $data );
		return is_wp_error( $prepared ) ? $prepared : self::insert_message( $prepared );
	}

	/**
	 * Sanitizes and validates a message without storing it.
	 *
	 * @param array $data Raw field map.
	 * @return array|WP_Error
	 */
	private static function prepare_message( $data ) {
		$data    = is_array( $data ) ? $data : array();
		$name    = sanitize_text_field( self::field_string( $data, 'nva_contact_name' ) );
		$email   = sanitize_email( self::field_string( $data, 'nva_contact_email' ) );
		$subject = sanitize_text_field( self::field_string( $data, 'nva_contact_subject' ) );
		$message = sanitize_textarea_field( self::field_string( $data, 'nva_contact_message' ) );
		$consent = '1' === self::field_string( $data, 'nva_contact_consent' );

		if ( self::text_length( $name ) < 2 || self::text_length( $name ) > 100 || self::text_length( $email ) > 190 || self::text_length( $subject ) < 3 || self::text_length( $subject ) > 160 || self::text_length( $message ) < 10 || self::text_length( $message ) > 5000 || ! is_email( $email ) || ! $consent ) {
			return new WP_Error( 'nva_contact_invalid', __( 'Lütfen zorunlu iletişim alanlarını geçerli biçimde doldurun.', 'namevt-anime-core' ) );
		}

		return array(
			'name'    => $name,
			'email'   => $email,
			'subject' => $subject,
			'message' => $message,
		);
	}

	/**
	 * Stores an already validated message as an administrator-only record.
	 *
	 * @param array $data Sanitized message fields.
	 * @return int|WP_Error
	 */
	private static function insert_message( $data ) {
		return wp_insert_post(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'private',
				'post_title'     => $data['subject'],
				'post_content'   => $data['message'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
				'meta_input'     => array(
					'_nva_contact_name'       => $data['name'],
					'_nva_contact_email'      => $data['email'],
					'_nva_contact_subject'    => $data['subject'],
					'_nva_contact_consent_at' => current_time( 'mysql', true ),
				),
			),
			true
		);
	}

	/**
	 * Removes the editor and adds read-only details plus deletion controls.
	 *
	 * @param WP_Post $post Current message.
	 * @return void
	 */
	public static function add_message_boxes( $post ) {
		remove_meta_box( 'submitdiv', self::POST_TYPE, 'side' );
		remove_meta_box( 'slugdiv', self::POST_TYPE, 'normal' );
		add_meta_box( 'nva-contact-details', __( 'Mesaj Ayrıntıları', 'namevt-anime-core' ), array( __CLASS__, 'render_message_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'nva-contact-actions', __( 'İşlemler', 'namevt-anime-core' ), array( __CLASS__, 'render_actions_box' ), self::POST_TYPE, 'side', 'high' );
	}

	/**
	 * Renders the administrator-only read-only message details.
	 *
	 * @param WP_Post $post Current message.
	 * @return void
	 */
	public static function render_message_box( $post ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu mesajı görüntüleme yetkiniz yok.', 'namevt-anime-core' ) );
		}

		$name    = (string) get_post_meta( $post->ID, '_nva_contact_name', true );
		$email   = (string) get_post_meta( $post->ID, '_nva_contact_email', true );
		$subject = (string) get_post_meta( $post->ID, '_nva_contact_subject', true );
		?>
		<div class="nva-contact-admin-message">
			<dl>
				<div><dt><?php esc_html_e( 'Ad Soyad', 'namevt-anime-core' ); ?></dt><dd><?php echo esc_html( $name ); ?></dd></div>
				<div><dt><?php esc_html_e( 'E-posta', 'namevt-anime-core' ); ?></dt><dd><a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a></dd></div>
				<div><dt><?php esc_html_e( 'Konu', 'namevt-anime-core' ); ?></dt><dd><?php echo esc_html( $subject ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Gönderim zamanı', 'namevt-anime-core' ); ?></dt><dd><?php echo esc_html( get_the_date( '', $post ) . ' ' . get_the_time( '', $post ) ); ?></dd></div>
			</dl>
			<div class="nva-contact-admin-message__body"><h3><?php esc_html_e( 'Mesaj', 'namevt-anime-core' ); ?></h3><p><?php echo wp_kses_post( nl2br( esc_html( $post->post_content ) ) ); ?></p></div>
		</div>
		<?php
	}

	/**
	 * Renders deletion-only actions; there is intentionally no reply form.
	 *
	 * @param WP_Post $post Current message.
	 * @return void
	 */
	public static function render_actions_box( $post ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$delete_url = get_delete_post_link( $post->ID, '', false );
		?>
		<p><?php esc_html_e( 'Bu kayıt yalnız görüntülenebilir. Gerekirse kullanıcıya kendi e-posta uygulamanızdan ulaşabilirsiniz.', 'namevt-anime-core' ); ?></p>
		<?php if ( $delete_url ) : ?><p><a class="button-link-delete" href="<?php echo esc_url( $delete_url ); ?>"><?php esc_html_e( 'Çöp Kutusuna Taşı', 'namevt-anime-core' ); ?></a></p><?php endif; ?>
		<?php
	}

	/**
	 * Defines compact administrator list columns.
	 *
	 * @param array $columns Default columns.
	 * @return array
	 */
	public static function message_columns( $columns ) {
		return array(
			'cb'                 => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox">',
			'title'              => __( 'Konu', 'namevt-anime-core' ),
			'nva_contact_sender' => __( 'Gönderen', 'namevt-anime-core' ),
			'nva_contact_email'  => __( 'E-posta', 'namevt-anime-core' ),
			'nva_contact_body'   => __( 'Mesaj', 'namevt-anime-core' ),
			'date'               => __( 'Tarih', 'namevt-anime-core' ),
		);
	}

	/**
	 * Renders administrator list values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Message ID.
	 * @return void
	 */
	public static function render_message_column( $column, $post_id ) {
		if ( 'nva_contact_sender' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_nva_contact_name', true ) );
		} elseif ( 'nva_contact_email' === $column ) {
			$email = (string) get_post_meta( $post_id, '_nva_contact_email', true );
			echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		} elseif ( 'nva_contact_body' === $column ) {
			echo esc_html( wp_trim_words( get_post_field( 'post_content', $post_id ), 18, '…' ) );
		}
	}

	/**
	 * Keeps only view and delete actions for messages.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Current post.
	 * @return array
	 */
	public static function message_row_actions( $actions, $post ) {
		if ( self::POST_TYPE !== $post->post_type ) {
			return $actions;
		}

		unset( $actions['inline hide-if-no-js'], $actions['view'] );
		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Görüntüle', 'namevt-anime-core' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Removes bulk editing while retaining WordPress trash/delete actions.
	 *
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function message_bulk_actions( $actions ) {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * Messages never use a content editor.
	 *
	 * @param bool   $use_block_editor Current decision.
	 * @param string $post_type        Post type.
	 * @return bool
	 */
	public static function disable_message_editor( $use_block_editor, $post_type ) {
		return self::POST_TYPE === $post_type ? false : $use_block_editor;
	}

	/**
	 * Adds contact messages to WordPress' personal data export tool.
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public static function register_privacy_exporter( $exporters ) {
		$exporters['namevt-anime-contact-messages'] = array(
			'exporter_friendly_name' => __( 'NamevtAnime İletişim Mesajları', 'namevt-anime-core' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Exports contact messages matching an exact normalized email address.
	 *
	 * @param string $email_address Requested email.
	 * @param int    $page          Export page.
	 * @return array
	 */
	public static function export_personal_data( $email_address, $page = 1 ) {
		$email = sanitize_email( $email_address );
		$page  = max( 1, absint( $page ) );
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'private', 'trash' ),
				'posts_per_page' => 50,
				'paged'          => $page,
				'meta_key'       => '_nva_contact_email',
				'meta_value'     => $email,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$data = array();

		foreach ( $query->posts as $message ) {
			$data[] = array(
				'group_id'    => 'namevt-anime-contact-messages',
				'group_label' => __( 'İletişim Mesajları', 'namevt-anime-core' ),
				'item_id'     => 'contact-message-' . $message->ID,
				'data'        => array(
					array( 'name' => __( 'Ad Soyad', 'namevt-anime-core' ), 'value' => get_post_meta( $message->ID, '_nva_contact_name', true ) ),
					array( 'name' => __( 'E-posta', 'namevt-anime-core' ), 'value' => $email ),
					array( 'name' => __( 'Konu', 'namevt-anime-core' ), 'value' => get_post_meta( $message->ID, '_nva_contact_subject', true ) ),
					array( 'name' => __( 'Mesaj', 'namevt-anime-core' ), 'value' => $message->post_content ),
					array( 'name' => __( 'Gönderim zamanı', 'namevt-anime-core' ), 'value' => get_date_from_gmt( $message->post_date_gmt ) ),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => $page >= (int) $query->max_num_pages,
		);
	}

	/**
	 * Adds contact messages to WordPress' personal data erasure tool.
	 *
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public static function register_privacy_eraser( $erasers ) {
		$erasers['namevt-anime-contact-messages'] = array(
			'eraser_friendly_name' => __( 'NamevtAnime İletişim Mesajları', 'namevt-anime-core' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Permanently erases contact records after an explicit WordPress privacy request.
	 *
	 * @param string $email_address Requested email.
	 * @param int    $page          Erasure page.
	 * @return array
	 */
	public static function erase_personal_data( $email_address, $page = 1 ) {
		$email = sanitize_email( $email_address );
		$page  = max( 1, absint( $page ) ); // Kept for the WordPress eraser callback contract.
		$ids   = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'private', 'trash' ),
				'posts_per_page' => 50,
				'meta_key'       => '_nva_contact_email',
				'meta_value'     => $email,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$removed = false;

		foreach ( $ids as $message_id ) {
			if ( wp_delete_post( $message_id, true ) ) {
				$removed = true;
			}
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $ids ) < 50,
		);
	}

	/**
	 * Loads the existing lightweight Core admin stylesheet on message screens.
	 *
	 * @return void
	 */
	public static function enqueue_admin_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'nva-core-contact-admin', NVA_CORE_URL . 'assets/admin.css', array(), NVA_CORE_VERSION );
	}

	/**
	 * Produces a short, non-reversible throttle key without storing an IP address.
	 *
	 * @return string
	 */
	private static function rate_limit_key() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_scalar( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return 'nva_contact_rate_' . substr( hash_hmac( 'sha256', $remote, wp_salt( 'nonce' ) ), 0, 40 );
	}

	/**
	 * Produces an independent hCaptcha verification-attempt throttle key.
	 *
	 * @return string
	 */
	private static function captcha_attempt_key() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_scalar( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return 'nva_contact_captcha_' . substr( hash_hmac( 'sha256', $remote, wp_salt( 'nonce' ) ), 0, 40 );
	}

	/**
	 * Atomically reserves one rate-limit slot behind a short database lock.
	 *
	 * A bounded, sharded option store keeps parallel requests from observing the
	 * same counter value without creating one permanent row per visitor.
	 *
	 * @param string $rate_key   Hashed rate key.
	 * @param int    $limit      Maximum requests in the window.
	 * @param int    $expiration Window lifetime in seconds.
	 * @return bool
	 */
	private static function reserve_rate_slot( $rate_key, $limit, $expiration ) {
		$lock_key = self::rate_state_option_name( $rate_key ) . '_lock';
		$lock = self::acquire_rate_lock( $lock_key );
		if ( ! $lock ) {
			return false;
		}

		try {
			$state = self::read_rate_state( $rate_key );
			$count = absint( $state['count'] );
			$expires = absint( $state['expires'] );
			if ( ! $expires || $expires <= time() ) {
				$count = 0;
				$expires = time() + max( 1, absint( $expiration ) );
			}
			if ( $count >= absint( $limit ) ) {
				return false;
			}

			return self::write_rate_state( $rate_key, $count + 1, $expires );
		} finally {
			self::release_rate_lock( $lock );
		}
	}

	/**
	 * Returns a reserved slot when message persistence fails.
	 *
	 * @param string $rate_key   Hashed rate key.
	 * @param int    $expiration Window lifetime in seconds.
	 * @return void
	 */
	private static function release_rate_slot( $rate_key, $expiration ) {
		$lock_key = self::rate_state_option_name( $rate_key ) . '_lock';
		$lock = self::acquire_rate_lock( $lock_key );
		if ( ! $lock ) {
			return;
		}

		try {
			$state = self::read_rate_state( $rate_key );
			$count = absint( $state['count'] );
			if ( $count > 1 ) {
				self::write_rate_state( $rate_key, $count - 1, absint( $state['expires'] ) );
			} else {
				self::delete_rate_state( $rate_key );
			}
		} finally {
			self::release_rate_lock( $lock );
		}
	}

	/** Returns the bounded shard and opaque entry ID for one contact rate key. */
	private static function rate_state_descriptor( $rate_key ) {
		$entry = hash( 'sha256', (string) $rate_key );
		$shard = hexdec( substr( $entry, 0, 2 ) ) % 32;
		return array(
			'entry'  => $entry,
			'option' => 'nva_contact_shard_' . str_pad( dechex( $shard ), 2, '0', STR_PAD_LEFT ),
		);
	}

	/** Returns the private database shard used for one hashed rate key. */
	private static function rate_state_option_name( $rate_key ) {
		$descriptor = self::rate_state_descriptor( $rate_key );
		return $descriptor['option'];
	}

	/** Reads one complete contact-rate shard directly from the options table. */
	private static function read_rate_shard( $option_name ) {
		global $wpdb;

		$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option_name ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$stored = null === $raw ? array() : maybe_unserialize( $raw );
		return array(
			'entries' => is_array( $stored ) && isset( $stored['entries'] ) && is_array( $stored['entries'] ) ? $stored['entries'] : array(),
			'exists'  => null !== $raw,
		);
	}

	/** Prunes expired contact entries before a shard is read or updated. */
	private static function prune_rate_entries( $entries ) {
		$entries = is_array( $entries ) ? $entries : array();
		foreach ( $entries as $entry => $state ) {
			if ( ! is_array( $state ) || empty( $state['expires'] ) || absint( $state['expires'] ) <= time() ) {
				unset( $entries[ $entry ] );
			}
		}
		return $entries;
	}

	/** Stores one complete contact-rate shard while its mutex is held. */
	private static function store_rate_shard( $option_name, $entries, $exists ) {
		global $wpdb;

		$value = maybe_serialize( array( 'version' => 1, 'entries' => $entries ) );
		$result = $exists
			? $wpdb->update( $wpdb->options, array( 'option_value' => $value ), array( 'option_name' => $option_name ), array( '%s' ), array( '%s' ) )
			: $wpdb->insert( $wpdb->options, array( 'option_name' => $option_name, 'option_value' => $value, 'autoload' => 'off' ), array( '%s', '%s', '%s' ) );
		wp_cache_delete( $option_name, 'options' );
		return false !== $result;
	}

	/** Reads contact throttle state directly so object-cache staleness cannot bypass it. */
	private static function read_rate_state( $rate_key ) {
		$descriptor = self::rate_state_descriptor( $rate_key );
		$shard = self::read_rate_shard( $descriptor['option'] );
		$state = isset( $shard['entries'][ $descriptor['entry'] ] ) && is_array( $shard['entries'][ $descriptor['entry'] ] ) ? $shard['entries'][ $descriptor['entry'] ] : array();
		$count = absint( $state['count'] ?? 0 );
		$expires = absint( $state['expires'] ?? 0 );
		if ( ! $expires || $expires <= time() ) {
			$count = 0;
		}
		return array( 'count' => $count, 'expires' => $expires, 'exists' => isset( $shard['entries'][ $descriptor['entry'] ] ) );
	}

	/** Persists contact throttle state directly while its mutex is held. */
	private static function write_rate_state( $rate_key, $count, $expires ) {
		$descriptor = self::rate_state_descriptor( $rate_key );
		$shard = self::read_rate_shard( $descriptor['option'] );
		$shard['entries'] = self::prune_rate_entries( $shard['entries'] );
		// Active counters must never be evicted to make room for attacker-created
		// identities. Reject a new reservation when the bounded shard is full.
		if ( ! isset( $shard['entries'][ $descriptor['entry'] ] ) && count( $shard['entries'] ) >= 256 ) {
			return false;
		}
		$shard['entries'][ $descriptor['entry'] ] = array( 'count' => absint( $count ), 'expires' => absint( $expires ) );
		return self::store_rate_shard( $descriptor['option'], $shard['entries'], $shard['exists'] );
	}

	/** Removes contact throttle state directly while its mutex is held. */
	private static function delete_rate_state( $rate_key ) {
		global $wpdb;

		$descriptor = self::rate_state_descriptor( $rate_key );
		$shard = self::read_rate_shard( $descriptor['option'] );
		unset( $shard['entries'][ $descriptor['entry'] ] );
		$shard['entries'] = self::prune_rate_entries( $shard['entries'] );
		if ( $shard['entries'] ) {
			self::store_rate_shard( $descriptor['option'], $shard['entries'], $shard['exists'] );
		} elseif ( $shard['exists'] ) {
			$wpdb->delete( $wpdb->options, array( 'option_name' => $descriptor['option'] ), array( '%s' ) );
			wp_cache_delete( $descriptor['option'], 'options' );
		}
	}

	/**
	 * Acquires an add_option-backed mutex and recovers abandoned short locks.
	 *
	 * @param string $lock_key Option name.
	 * @return array|false
	 */
	private static function acquire_rate_lock( $lock_key ) {
		global $wpdb;

		$token = ( time() + 10 ) . ':' . wp_generate_uuid4();
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$lock_key,
				$token
			)
		);
		wp_cache_delete( $lock_key, 'options' );
		if ( 1 === $inserted ) {
			return array( 'key' => $lock_key, 'token' => $token );
		}

		$current = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $lock_key ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$expiry  = absint( strtok( $current, ':' ) );
		if ( $current && $expiry && $expiry < time() ) {
			$updated = $wpdb->update(
				$wpdb->options,
				array( 'option_value' => $token ),
				array( 'option_name' => $lock_key, 'option_value' => $current ),
				array( '%s' ),
				array( '%s', '%s' )
			);
			wp_cache_delete( $lock_key, 'options' );
			if ( 1 === $updated ) {
				return array( 'key' => $lock_key, 'token' => $token );
			}
		}

		return false;
	}

	/**
	 * Releases only the exact contact-rate mutex generation owned here.
	 *
	 * @param array|false $lock Lock handle.
	 * @return void
	 */
	private static function release_rate_lock( $lock ) {
		global $wpdb;

		if ( ! is_array( $lock ) || empty( $lock['key'] ) || empty( $lock['token'] ) ) {
			return;
		}
		$wpdb->delete(
			$wpdb->options,
			array( 'option_name' => $lock['key'], 'option_value' => $lock['token'] ),
			array( '%s', '%s' )
		);
		wp_cache_delete( $lock['key'], 'options' );
	}

	/**
	 * Produces a non-reversible duplicate-content key.
	 *
	 * @param array $data Raw field map.
	 * @return string
	 */
	private static function duplicate_key( $data ) {
		$input = strtolower( sanitize_email( self::field_string( $data, 'nva_contact_email' ) ) ) . '|' . sanitize_text_field( self::field_string( $data, 'nva_contact_subject' ) ) . '|' . sanitize_textarea_field( self::field_string( $data, 'nva_contact_message' ) );
		return 'nva_contact_duplicate_' . substr( hash_hmac( 'sha256', $input, wp_salt( 'nonce' ) ), 0, 40 );
	}

	/**
	 * Reads only scalar form values and fails closed on crafted arrays.
	 *
	 * @param array  $data Field map.
	 * @param string $key  Field key.
	 * @return string
	 */
	private static function field_string( $data, $key ) {
		if ( ! is_array( $data ) || ! isset( $data[ $key ] ) || ! is_scalar( $data[ $key ] ) ) {
			return '';
		}
		return wp_unslash( (string) $data[ $key ] );
	}

	/**
	 * Counts text safely on installations with or without mbstring.
	 *
	 * @param string $value Text value.
	 * @return int
	 */
	private static function text_length( $value ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $value ) : strlen( (string) $value );
	}

	/**
	 * Redirects to the public contact page with a non-sensitive status code.
	 *
	 * @param string $status Result key.
	 * @return void
	 */
	private static function redirect( $status ) {
		$status = in_array( $status, array( 'success', 'invalid', 'wait', 'captcha', 'error' ), true ) ? $status : 'invalid';
		$page = get_page_by_path( 'iletisim', OBJECT, 'page' );
		$url  = $page && 'publish' === get_post_status( $page->ID ) ? get_permalink( $page->ID ) : home_url( '/iletisim/' );
		$url  = add_query_arg( 'nva_contact', sanitize_key( $status ), $url ) . '#nva-contact-form';
		nocache_headers();
		wp_safe_redirect( $url, 303 );
		exit;
	}
}
