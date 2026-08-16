<?php
/**
 * User lists, ratings, history and progress.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores account data in protected user meta and exposes nonce-protected AJAX actions.
 */
final class NVA_Core_User_Library {

	/**
	 * User meta key map.
	 *
	 * @var array
	 */
	private static $keys = array(
		'favorites' => '_nva_favorites',
		'watchlist' => '_nva_watchlist',
		'watched'   => '_nva_watched',
		'progress'  => '_nva_progress',
		'history'   => '_nva_history',
		'ratings'   => '_nva_ratings',
	);

	/**
	 * Rating locks and anime IDs retained between delete_user and deleted_user.
	 *
	 * @var array
	 */
	private static $pending_user_deletions = array();

	/**
	 * Prevents duplicate WP-CLI registration when init() is invoked by a test.
	 *
	 * @var bool
	 */
	private static $cli_registered = false;

	/**
	 * Registers AJAX handlers.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_ajax_nva_user_library', array( __CLASS__, 'handle_library' ) );
		add_action( 'wp_ajax_nva_save_progress', array( __CLASS__, 'handle_progress' ) );
		add_action( 'wp_ajax_nva_remove_progress', array( __CLASS__, 'handle_remove_progress' ) );
		add_action( 'wp_ajax_nva_rate_anime', array( __CLASS__, 'handle_rating' ) );
		add_action( 'wp_ajax_nva_merge_local', array( __CLASS__, 'handle_merge' ) );
		add_action( 'wp_ajax_nva_get_user_state', array( __CLASS__, 'handle_get_state' ) );
		add_action( 'delete_user', array( __CLASS__, 'handle_user_delete' ), 10, 3 );
		add_action( 'wpmu_delete_user', array( __CLASS__, 'handle_user_delete' ), 10, 2 );
		add_action( 'deleted_user', array( __CLASS__, 'handle_user_deleted' ), 10, 3 );
		add_action( 'nva_core_retry_rating_removal', array( __CLASS__, 'handle_rating_removal_retry' ), 10, 3 );
		add_action( 'nva_core_reconcile_all_ratings', array( __CLASS__, 'handle_scheduled_rating_reconcile' ) );
		add_action( 'admin_post_nva_core_reconcile_ratings', array( __CLASS__, 'handle_admin_rating_reconcile' ) );

		if ( ! self::$cli_registered && defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			\WP_CLI::add_command( 'nva ratings reconcile', array( __CLASS__, 'handle_cli_rating_reconcile' ) );
			self::$cli_registered = true;
		}
	}

	/**
	 * Toggles an anime/episode in an account list.
	 *
	 * @return void
	 */
	public static function handle_library() {
		$user_id = self::authorize();
		$list    = isset( $_POST['list'] ) ? sanitize_key( wp_unslash( $_POST['list'] ) ) : '';
		$item_id = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$clear   = isset( $_POST['clear'] ) && rest_sanitize_boolean( wp_unslash( $_POST['clear'] ) );

		$clearable_lists = array( 'favorites', 'watchlist', 'watched', 'progress', 'history' );
		if ( $clear && in_array( $list, $clearable_lists, true ) ) {
			update_user_meta( $user_id, self::user_meta_key( $list ), array() );
			wp_send_json_success(
				array(
					'list'    => $list,
					'count'   => 0,
					'message' => __( 'Liste temizlendi.', 'namevt-anime-core' ),
				)
			);
		}

		if ( ! in_array( $list, array( 'favorites', 'watchlist', 'watched' ), true ) || ! $item_id ) {
			wp_send_json_error( array( 'message' => __( 'Geçersiz liste isteği.', 'namevt-anime-core' ) ), 400 );
		}

		$expected_type = 'watched' === $list ? 'nva_episode' : 'nva_anime';
		if ( ! self::is_library_item_visible( $item_id, $expected_type ) ) {
			wp_send_json_error( array( 'message' => __( 'İçerik bulunamadı.', 'namevt-anime-core' ) ), 404 );
		}

		$items  = self::id_list( get_user_meta( $user_id, self::user_meta_key( $list ), true ) );
		$active = isset( $_POST['active'] ) ? rest_sanitize_boolean( wp_unslash( $_POST['active'] ) ) : ! in_array( $item_id, $items, true );

		if ( $active ) {
			$items[] = $item_id;
		} else {
			$items = array_diff( $items, array( $item_id ) );
		}

		$items = array_slice( array_values( array_unique( array_map( 'absint', $items ) ) ), -1000 );
		update_user_meta( $user_id, self::user_meta_key( $list ), $items );

		wp_send_json_success(
			array(
				'list'    => $list,
				'item_id' => $item_id,
				'active'  => $active,
				'count'   => count( $items ),
				'message' => $active ? __( 'Listeye eklendi.', 'namevt-anime-core' ) : __( 'Listeden kaldırıldı.', 'namevt-anime-core' ),
			)
		);
	}

	/**
	 * Stores watch progress and bounded history.
	 *
	 * @return void
	 */
	public static function handle_progress() {
		$user_id    = self::authorize();
		$episode_id = isset( $_POST['episode_id'] ) ? absint( $_POST['episode_id'] ) : 0;
		$anime_id   = isset( $_POST['anime_id'] ) ? absint( $_POST['anime_id'] ) : 0;

		$linked_anime_id = self::published_episode_anime_id( $episode_id );
		if ( ! $linked_anime_id || $linked_anime_id !== $anime_id ) {
			wp_send_json_error( array( 'message' => __( 'Geçersiz bölüm bilgisi.', 'namevt-anime-core' ) ), 400 );
		}

		$position = self::finite_nonnegative_number( isset( $_POST['position'] ) ? wp_unslash( $_POST['position'] ) : 0 );
		$duration = self::finite_nonnegative_number( isset( $_POST['duration'] ) ? wp_unslash( $_POST['duration'] ) : 0 );
		if ( null === $position || null === $duration ) {
			wp_send_json_error( array( 'message' => __( 'Geçersiz oynatma konumu.', 'namevt-anime-core' ) ), 400 );
		}
		$position = $duration > 0 ? min( $position, $duration ) : $position;
		$percent  = $duration > 0 ? min( 100, round( ( $position / $duration ) * 100, 2 ) ) : 0;
		$complete = isset( $_POST['complete'] ) && rest_sanitize_boolean( wp_unslash( $_POST['complete'] ) );

		$progress = get_user_meta( $user_id, self::user_meta_key( 'progress' ), true );
		$progress = is_array( $progress ) ? $progress : array();
		$progress[ $episode_id ] = array(
			'episode_id' => $episode_id,
			'anime_id'   => $anime_id,
			'position'   => round( $position, 2 ),
			'duration'   => round( $duration, 2 ),
			'percent'    => $complete ? 100 : $percent,
			'updated'    => time(),
		);
		$progress = self::limit_progress( $progress );
		update_user_meta( $user_id, self::user_meta_key( 'progress' ), $progress );

		$history = get_user_meta( $user_id, self::user_meta_key( 'history' ), true );
		$history = is_array( $history ) ? $history : array();
		$history = array_values(
			array_filter(
				$history,
				static function ( $entry ) use ( $episode_id ) {
					return ! is_array( $entry ) || absint( $entry['episode_id'] ?? 0 ) !== $episode_id;
				}
			)
		);
		array_unshift( $history, array( 'episode_id' => $episode_id, 'anime_id' => $anime_id, 'viewed_at' => time() ) );
		$history = array_slice( $history, 0, NVA_Core_Admin::sanitize_history_limit( get_option( 'nva_core_history_limit', 100 ) ) );
		update_user_meta( $user_id, self::user_meta_key( 'history' ), $history );

		if ( $complete ) {
			$watched   = self::id_list( get_user_meta( $user_id, self::user_meta_key( 'watched' ), true ) );
			$watched[] = $episode_id;
			update_user_meta( $user_id, self::user_meta_key( 'watched' ), array_values( array_unique( $watched ) ) );
		}

		wp_send_json_success( array( 'progress' => $progress[ $episode_id ] ) );
	}

	/**
	 * Removes one episode from the continue-watching and history collections.
	 *
	 * @return void
	 */
	public static function handle_remove_progress() {
		$user_id    = self::authorize();
		$episode_id = isset( $_POST['episode_id'] ) ? absint( $_POST['episode_id'] ) : 0;

		if ( ! self::is_library_item_visible( $episode_id, 'nva_episode' ) ) {
			wp_send_json_error( array( 'message' => __( 'Geçersiz bölüm bilgisi.', 'namevt-anime-core' ) ), 400 );
		}

		$progress = get_user_meta( $user_id, self::user_meta_key( 'progress' ), true );
		$progress = is_array( $progress ) ? $progress : array();
		unset( $progress[ $episode_id ], $progress[ (string) $episode_id ] );
		update_user_meta( $user_id, self::user_meta_key( 'progress' ), $progress );

		$history = get_user_meta( $user_id, self::user_meta_key( 'history' ), true );
		$history = is_array( $history ) ? $history : array();
		$history = array_values(
			array_filter(
				$history,
				static function ( $entry ) use ( $episode_id ) {
					return ! is_array( $entry ) || absint( $entry['episode_id'] ?? 0 ) !== $episode_id;
				}
			)
		);
		update_user_meta( $user_id, self::user_meta_key( 'history' ), $history );

		wp_send_json_success(
			array(
				'episode_id' => $episode_id,
				'message'    => __( 'Bölüm devam listesinden kaldırıldı.', 'namevt-anime-core' ),
			)
		);
	}

	/**
	 * Stores a 1-10 user rating and updates the cached aggregate.
	 *
	 * @return void
	 */
	public static function handle_rating() {
		$user_id  = self::authorize();
		$anime_id = isset( $_POST['anime_id'] ) ? absint( $_POST['anime_id'] ) : 0;
		$score    = isset( $_POST['score'] ) ? absint( $_POST['score'] ) : 0;

		if ( ! self::is_library_item_visible( $anime_id, 'nva_anime' ) || $score < 1 || $score > 10 ) {
			wp_send_json_error( array( 'message' => __( 'Puan 1 ile 10 arasında olmalıdır.', 'namevt-anime-core' ) ), 400 );
		}
		if ( self::is_rating_reconcile_running() || self::is_user_rating_deleting( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Puan sistemi şu anda uzlaştırılıyor. Lütfen yeniden deneyin.', 'namevt-anime-core' ) ), 409 );
		}

		$user_lock = self::acquire_user_rating_lock( $user_id );
		if ( ! $user_lock ) {
			wp_send_json_error( array( 'message' => __( 'Puanınız şu anda işleniyor. Lütfen yeniden deneyin.', 'namevt-anime-core' ) ), 409 );
		}
		if ( self::is_rating_reconcile_running() || self::is_user_rating_deleting( $user_id ) ) {
			self::release_rating_lock( $user_lock );
			wp_send_json_error( array( 'message' => __( 'Puan sistemi şu anda uzlaştırılıyor. Lütfen yeniden deneyin.', 'namevt-anime-core' ) ), 409 );
		}
		$lock = self::acquire_rating_lock( $anime_id );
		if ( ! $lock ) {
			self::release_rating_lock( $user_lock );
			wp_send_json_error( array( 'message' => __( 'Puanınız şu anda işleniyor. Lütfen yeniden deneyin.', 'namevt-anime-core' ) ), 409 );
		}
		if ( self::is_rating_reconcile_running() || self::is_user_rating_deleting( $user_id ) ) {
			self::release_rating_lock( $lock );
			self::release_rating_lock( $user_lock );
			wp_send_json_error( array( 'message' => __( 'Puan sistemi şu anda uzlaştırılıyor. Lütfen yeniden deneyin.', 'namevt-anime-core' ) ), 409 );
		}

		$result = null;
		try {
			$ratings = get_user_meta( $user_id, self::user_meta_key( 'ratings' ), true );
			$ratings = is_array( $ratings ) ? $ratings : array();
			$old     = isset( $ratings[ $anime_id ] ) ? absint( $ratings[ $anime_id ] ) : 0;

			if ( $old !== $score ) {
				$ratings[ $anime_id ] = $score;
				if ( false === update_user_meta( $user_id, self::user_meta_key( 'ratings' ), $ratings ) ) {
					$result = new WP_Error( 'nva_rating_store_failed' );
				}
			}

			if ( ! is_wp_error( $result ) ) {
				$result = self::adjust_rating_aggregate( $anime_id, $old, $score );
				if ( is_wp_error( $result ) ) {
					$extended_lock = self::refresh_rating_lock( $lock, 300 );
					if ( $extended_lock ) {
						$lock   = $extended_lock;
						$result = self::reconcile_anime_rating_aggregate( $anime_id, false, true );
					}
				}
			}
			if ( is_wp_error( $result ) ) {
				self::schedule_anime_rating_reconcile( $anime_id, $score, $user_id, 30 );
			}
		} finally {
			self::release_rating_lock( $lock );
			self::release_rating_lock( $user_lock );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => __( 'Puanınız kaydedilemedi. Lütfen yeniden deneyin.', 'namevt-anime-core' ) ), 503 );
		}
		$aggregate = $result;

		wp_send_json_success( array( 'score' => $score, 'average' => $aggregate['average'], 'count' => $aggregate['count'], 'message' => __( 'Puanınız kaydedildi.', 'namevt-anime-core' ) ) );
	}

	/**
	 * Merges a bounded, sanitized local-state payload into the signed-in account.
	 *
	 * @return void
	 */
	public static function handle_merge() {
		$user_id = self::authorize();
		$raw     = isset( $_POST['state'] ) ? wp_unslash( $_POST['state'] ) : '';
		if ( ! is_scalar( $raw ) || strlen( (string) $raw ) > 250000 ) {
			wp_send_json_error( array( 'message' => __( 'Yerel kayıt paketi çok büyük.', 'namevt-anime-core' ) ), 413 );
		}

		$state = json_decode( (string) $raw, true );
		if ( ! is_array( $state ) ) {
			wp_send_json_error( array( 'message' => __( 'Yerel kayıt okunamadı.', 'namevt-anime-core' ) ), 400 );
		}

		foreach ( array( 'favorites', 'watchlist', 'watched' ) as $list ) {
			$existing = self::id_list( get_user_meta( $user_id, self::user_meta_key( $list ), true ) );
			$incoming = self::id_list( $state[ $list ] ?? array() );
			$expected = 'watched' === $list ? 'nva_episode' : 'nva_anime';
			$merged   = array_filter(
				array_unique( array_merge( $existing, $incoming ) ),
				static function ( $id ) use ( $expected ) {
					return self::is_library_item_visible( $id, $expected );
				}
			);
			update_user_meta( $user_id, self::user_meta_key( $list ), array_slice( array_values( $merged ), -1000 ) );
		}

		$progress = get_user_meta( $user_id, self::user_meta_key( 'progress' ), true );
		$progress = is_array( $progress ) ? $progress : array();
		foreach ( (array) ( $state['progress'] ?? array() ) as $episode_id => $entry ) {
			$episode_id = absint( $episode_id );
			$anime_id   = self::published_episode_anime_id( $episode_id );
			if ( ! $anime_id || ! is_array( $entry ) ) {
				continue;
			}
			$duration = self::finite_nonnegative_number( isset( $entry['duration'] ) ? $entry['duration'] : 0 );
			$position = self::finite_nonnegative_number( isset( $entry['position'] ) ? $entry['position'] : 0 );
			$updated  = self::finite_nonnegative_number( isset( $entry['updated'] ) ? $entry['updated'] : time() );
			if ( null === $duration || null === $position || null === $updated ) {
				continue;
			}
			$updated = (int) min( PHP_INT_MAX, round( $updated ) );
			if ( ! isset( $progress[ $episode_id ] ) || absint( $progress[ $episode_id ]['updated'] ?? 0 ) < $updated ) {
				$position = $duration ? min( $position, $duration ) : $position;
				$progress[ $episode_id ] = array(
					'episode_id' => $episode_id,
					'anime_id'   => $anime_id,
					'position'   => $position,
					'duration'   => $duration,
					'percent'    => $duration ? min( 100, round( ( $position / $duration ) * 100, 2 ) ) : 0,
					'updated'    => $updated,
				);
			}
		}
		update_user_meta( $user_id, self::user_meta_key( 'progress' ), self::limit_progress( $progress ) );

		wp_send_json_success( array( 'state' => self::get_state( $user_id ), 'message' => __( 'Yerel listeniz hesabınızla birleştirildi.', 'namevt-anime-core' ) ) );
	}

	/**
	 * Returns the canonical account state.
	 *
	 * @return void
	 */
	public static function handle_get_state() {
		$user_id = self::authorize();
		wp_send_json_success( array( 'state' => self::get_state( $user_id ) ) );
	}

	/**
	 * Freezes one user's rating map until WordPress has removed their metadata.
	 *
	 * The aggregate is not decremented here. deleted_user performs an exact,
	 * idempotent rebuild after the canonical map is gone, so a delayed retry can
	 * never subtract the same score twice.
	 *
	 * @param int      $user_id  User being deleted or removed from this site.
	 * @param int|null $reassign Unused WordPress reassignment target.
	 * @param mixed    $user     Unused user object.
	 * @return void
	 */
	public static function handle_user_delete( $user_id, $reassign = null, $user = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$user_id = absint( $user_id );
		if ( ! $user_id || isset( self::$pending_user_deletions[ $user_id ] ) ) {
			return;
		}

		$delete_lock = self::acquire_named_rating_lock( 'nva_rating_user_delete_' . $user_id, 1, 3600 );
		if ( ! $delete_lock ) {
			return;
		}

		$user_lock = self::acquire_user_rating_lock( $user_id, 500, 3600 );
		if ( ! $user_lock ) {
			self::$pending_user_deletions[ $user_id ] = array(
				'delete_lock' => $delete_lock,
				'user_lock'   => false,
				'ratings'     => array(),
				'full'        => true,
				'network'     => 'wpmu_delete_user' === current_filter(),
			);
			return;
		}

		$ratings = self::canonical_rating_entries( get_user_meta( $user_id, self::user_meta_key( 'ratings' ), true ) );
		self::$pending_user_deletions[ $user_id ] = array(
			'delete_lock' => $delete_lock,
			'user_lock'   => $user_lock,
			'ratings'     => $ratings,
			'full'        => false,
			'network'     => 'wpmu_delete_user' === current_filter(),
		);

		if ( count( $ratings ) > 20 ) {
			self::schedule_full_rating_reconcile( 30 );
		} else {
			foreach ( $ratings as $anime_id => $score ) {
				self::schedule_anime_rating_reconcile( $anime_id, $score, $user_id, 30 );
			}
		}
	}

	/**
	 * Rebuilds affected aggregates after WordPress has removed canonical usermeta.
	 *
	 * @param int      $user_id  Deleted WordPress user ID.
	 * @param int|null $reassign Unused WordPress reassignment target.
	 * @param mixed    $user     Unused user object.
	 * @return void
	 */
	public static function handle_user_deleted( $user_id, $reassign = null, $user = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$user_id = absint( $user_id );
		if ( ! $user_id || ! isset( self::$pending_user_deletions[ $user_id ] ) ) {
			return;
		}

		$pending = self::$pending_user_deletions[ $user_id ];
		try {
			if ( ! empty( $pending['network'] ) && is_multisite() ) {
				$site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
				foreach ( $site_ids as $site_id ) {
					switch_to_blog( absint( $site_id ) );
					self::schedule_full_rating_reconcile( 30 );
					restore_current_blog();
				}
				return;
			}

			if ( is_multisite() ) {
				// wp_delete_user() only removes site membership on Multisite. Remove
				// this site's scoped state explicitly; never import ambiguous legacy
				// global _nva_* maps into more than one site.
				foreach ( array_keys( self::$keys ) as $name ) {
					delete_user_meta( $user_id, self::user_meta_key( $name ) );
				}
			}

			if ( ! empty( $pending['full'] ) ) {
				self::schedule_full_rating_reconcile( 30 );
				return;
			}
			if ( count( $pending['ratings'] ) > 20 ) {
				// Avoid one complete canonical scan per anime for unusually large
				// accounts; one O(users + ratings + anime) job repairs them all.
				self::schedule_full_rating_reconcile( 30 );
				return;
			}

			foreach ( $pending['ratings'] as $anime_id => $score ) {
				$args = array( absint( $anime_id ), absint( $score ), $user_id );
				if ( self::is_rating_reconcile_running() ) {
					self::schedule_anime_rating_reconcile( $anime_id, $score, $user_id, 30 );
					continue;
				}

				$result = self::reconcile_anime_rating_aggregate( $anime_id );
				if ( is_wp_error( $result ) ) {
					self::schedule_anime_rating_reconcile( $anime_id, $score, $user_id, 30 );
				} else {
					wp_clear_scheduled_hook( 'nva_core_retry_rating_removal', $args );
				}
			}
		} finally {
			self::release_rating_lock( $pending['user_lock'] );
			self::release_rating_lock( $pending['delete_lock'] );
			unset( self::$pending_user_deletions[ $user_id ] );
		}
	}

	/**
	 * Runs an idempotent exact rebuild for a formerly delta-based retry event.
	 *
	 * @param int $anime_id Anime post ID.
	 * @param int $score     Legacy score argument retained for event identity.
	 * @param int $user_id   Deleted user ID retained for event identity.
	 * @return void
	 */
	public static function handle_rating_removal_retry( $anime_id, $score, $user_id ) {
		$anime_id = absint( $anime_id );
		$score    = absint( $score );
		$user_id  = absint( $user_id );
		if ( ! $anime_id || 'nva_anime' !== get_post_type( $anime_id ) ) {
			return;
		}

		if ( self::is_rating_reconcile_running() || is_wp_error( self::reconcile_anime_rating_aggregate( $anime_id ) ) ) {
			self::schedule_anime_rating_reconcile( $anime_id, $score, $user_id, 30 );
		}
	}

	/**
	 * Runs a capability- and nonce-protected aggregate reconciliation request.
	 *
	 * @return void
	 */
	public static function handle_admin_rating_reconcile() {
		if ( 'POST' !== strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? (string) $_SERVER['REQUEST_METHOD'] : '' ) ) {
			wp_die( esc_html__( 'Bu işlem yalnızca POST ile çalışır.', 'namevt-anime-core' ), '', array( 'response' => 405 ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'namevt-anime-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'nva_core_reconcile_ratings' );

		$dry_run = isset( $_POST['dry_run'] ) && rest_sanitize_boolean( wp_unslash( $_POST['dry_run'] ) );
		$result  = self::reconcile_all_ratings( $dry_run );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 503 );
		}
		wp_send_json_success( $result );
	}

	/**
	 * WP-CLI callback for `wp nva ratings reconcile [--dry-run]`.
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 * @return void
	 */
	public static function handle_cli_rating_reconcile( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		$dry_run = isset( $assoc_args['dry-run'] ) && false !== $assoc_args['dry-run'];
		$result  = self::reconcile_all_ratings( $dry_run );
		if ( is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
		}

		\WP_CLI::log( wp_json_encode( $result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		\WP_CLI::success( $dry_run ? 'Puan uzlaştırma dry-run tamamlandı.' : 'Puan aggregate değerleri uzlaştırıldı.' );
	}

	/**
	 * Runs a delayed full reconciliation after an exceptional deletion lock miss.
	 *
	 * @return void
	 */
	public static function handle_scheduled_rating_reconcile() {
		$result = self::reconcile_all_ratings_internal( false );
		if ( is_wp_error( $result ) ) {
			self::schedule_full_rating_reconcile( 60 );
		}
	}

	/**
	 * Recalculates every anime aggregate from canonical user ratings.
	 *
	 * This is intentionally an administrator/WP-CLI API. HTTP callers must use
	 * the nonce-protected admin-post handler rather than calling it anonymously.
	 *
	 * @param bool $dry_run Compare without changing aggregate metadata.
	 * @return array|WP_Error
	 */
	public static function reconcile_all_ratings( $dry_run = false ) {
		$is_cli = defined( 'WP_CLI' ) && WP_CLI;
		if ( ! $is_cli && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'nva_rating_reconcile_forbidden', __( 'Puan uzlaştırması için yönetici yetkisi gerekir.', 'namevt-anime-core' ) );
		}

		return self::reconcile_all_ratings_internal( (bool) $dry_run );
	}

	/**
	 * Performs one site-scoped, exact and idempotent full reconciliation.
	 *
	 * @param bool $dry_run Compare without changing aggregate metadata.
	 * @return array|WP_Error
	 */
	private static function reconcile_all_ratings_internal( $dry_run ) {
		$reconcile_lock = self::acquire_named_rating_lock( self::rating_reconcile_lock_key(), 1, 300 );
		if ( ! $reconcile_lock ) {
			return new WP_Error( 'nva_rating_reconcile_busy', __( 'Başka bir puan uzlaştırması çalışıyor.', 'namevt-anime-core' ) );
		}

		try {
			$anime_ids = self::all_anime_ids();

			// The global marker rejects new rating mutations. Touch each anime lock
			// once to let a request that crossed the marker boundary finish before
			// the canonical snapshot is collected.
			foreach ( $anime_ids as $index => $anime_id ) {
				if ( 'nva_anime' !== get_post_type( $anime_id ) ) {
					continue;
				}
				$quiesce_lock = self::acquire_rating_lock( $anime_id, 200, 30 );
				if ( ! $quiesce_lock ) {
					return new WP_Error( 'nva_rating_reconcile_contention', __( 'Etkin bir puan isteği nedeniyle uzlaştırma başlatılamadı.', 'namevt-anime-core' ) );
				}
				self::release_rating_lock( $quiesce_lock );
				if ( 0 === ( $index + 1 ) % 100 ) {
					$reconcile_lock = self::refresh_rating_lock( $reconcile_lock, 300 );
					if ( ! $reconcile_lock ) {
						return new WP_Error( 'nva_rating_reconcile_lock_lost', __( 'Puan uzlaştırma kilidi kaybedildi.', 'namevt-anime-core' ) );
					}
				}
			}

			$reconcile_lock = self::refresh_rating_lock( $reconcile_lock, 300 );
			if ( ! $reconcile_lock ) {
				return new WP_Error( 'nva_rating_reconcile_lock_lost', __( 'Puan uzlaştırma kilidi kaybedildi.', 'namevt-anime-core' ) );
			}

			$collection = self::collect_canonical_rating_aggregates( 0, $reconcile_lock );
			if ( is_wp_error( $collection ) ) {
				return $collection;
			}
			$changed    = 0;
			$processed  = 0;

			foreach ( $anime_ids as $index => $anime_id ) {
				if ( 'nva_anime' !== get_post_type( $anime_id ) ) {
					continue;
				}
				$expected = isset( $collection['aggregates'][ $anime_id ] ) ? $collection['aggregates'][ $anime_id ] : self::empty_rating_aggregate();
				$current  = self::current_rating_aggregate( $anime_id );
				if ( ! self::rating_aggregates_equal( $current, $expected ) ) {
					++$changed;
					if ( ! $dry_run && is_wp_error( self::write_rating_aggregate_verified( $anime_id, $expected ) ) ) {
						return new WP_Error( 'nva_rating_reconcile_write_failed', __( 'Bir anime puanı doğrulanarak yazılamadı.', 'namevt-anime-core' ) );
					}
				}
				++$processed;

				if ( 0 === ( $index + 1 ) % 100 ) {
					$reconcile_lock = self::refresh_rating_lock( $reconcile_lock, 300 );
					if ( ! $reconcile_lock ) {
						return new WP_Error( 'nva_rating_reconcile_lock_lost', __( 'Puan uzlaştırma kilidi kaybedildi.', 'namevt-anime-core' ) );
					}
				}
			}

			return array(
				'dry_run'         => (bool) $dry_run,
				'processed_anime' => $processed,
				'changed_anime'   => $changed,
				'canonical_users' => $collection['users'],
				'invalid_entries' => $collection['invalid'],
			);
		} finally {
			self::release_rating_lock( $reconcile_lock );
		}
	}

	/**
	 * Retrieves all list keys for a user.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	public static function get_state( $user_id ) {
		$state = array( 'version' => 1 );
		foreach ( array_keys( self::$keys ) as $name ) {
			$value          = get_user_meta( $user_id, self::user_meta_key( $name ), true );
			$state[ $name ] = is_array( $value ) ? $value : array();
		}
		return self::filter_state_for_visibility( $state );
	}

	/**
	 * Removes entries that became private after they were saved to an account.
	 *
	 * Write handlers already reject hidden objects, but a publisher may add a
	 * password later. Filtering every read keeps IDs, relationships, timestamps
	 * and hidden-item counts out of AJAX bootstrap and profile-page state while
	 * preserving the stored entry so it can reappear after a valid unlock.
	 *
	 * @param array $state Raw site-scoped user state.
	 * @return array Publicly visible state for the current request.
	 */
	private static function filter_state_for_visibility( $state ) {
		foreach ( array( 'favorites', 'watchlist' ) as $list ) {
			$state[ $list ] = array_values(
				array_filter(
					self::id_list( $state[ $list ] ?? array() ),
					static function ( $anime_id ) {
						return self::is_library_item_visible( $anime_id, 'nva_anime' );
					}
				)
			);
		}

		$state['watched'] = array_values(
			array_filter(
				self::id_list( $state['watched'] ?? array() ),
				static function ( $episode_id ) {
					return (bool) self::published_episode_anime_id( $episode_id );
				}
			)
		);

		$visible_progress = array();
		foreach ( (array) ( $state['progress'] ?? array() ) as $raw_episode_id => $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$episode_id = absint( $entry['episode_id'] ?? $raw_episode_id );
			$anime_id   = self::published_episode_anime_id( $episode_id );
			$stored_anime_id = absint( $entry['anime_id'] ?? 0 );
			if ( ! $anime_id || ( $stored_anime_id && $stored_anime_id !== $anime_id ) ) {
				continue;
			}
			$entry['episode_id'] = $episode_id;
			$entry['anime_id']   = $anime_id;
			$visible_progress[ $episode_id ] = $entry;
		}
		$state['progress'] = $visible_progress;

		$visible_history = array();
		foreach ( (array) ( $state['history'] ?? array() ) as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$episode_id = absint( $entry['episode_id'] ?? 0 );
			$anime_id   = self::published_episode_anime_id( $episode_id );
			$stored_anime_id = absint( $entry['anime_id'] ?? 0 );
			if ( ! $anime_id || ( $stored_anime_id && $stored_anime_id !== $anime_id ) ) {
				continue;
			}
			$entry['episode_id'] = $episode_id;
			$entry['anime_id']   = $anime_id;
			$visible_history[]   = $entry;
		}
		$state['history'] = $visible_history;

		$visible_ratings = array();
		foreach ( self::canonical_rating_entries( $state['ratings'] ?? array() ) as $anime_id => $score ) {
			if ( self::is_library_item_visible( $anime_id, 'nva_anime' ) ) {
				$visible_ratings[ $anime_id ] = $score;
			}
		}
		$state['ratings'] = $visible_ratings;

		return $state;
	}

	/**
	 * Verifies frontend nonce and login.
	 *
	 * @return int User ID.
	 */
	private static function authorize() {
		check_ajax_referer( 'nva_frontend', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Bu işlem için giriş yapmalısınız.', 'namevt-anime-core' ) ), 401 );
		}
		return get_current_user_id();
	}

	/**
	 * Resolves a published episode's published anime relationship.
	 *
	 * @param int $episode_id Episode candidate.
	 * @return int
	 */
	private static function published_episode_anime_id( $episode_id ) {
		$episode_id = absint( $episode_id );
		if ( ! self::is_library_item_visible( $episode_id, 'nva_episode' ) ) {
			return 0;
		}

		$anime_id = absint( get_post_meta( $episode_id, '_nva_anime_id', true ) );
		if ( ! $anime_id || 'nva_anime' !== get_post_type( $anime_id ) || 'publish' !== get_post_status( $anime_id ) ) {
			return 0;
		}

		return $anime_id;
	}

	/**
	 * Applies the public library visibility policy to anime and episodes.
	 *
	 * A password-protected episode uses its own password. An episode without an
	 * independent password inherits the linked anime's password requirement so a
	 * public episode endpoint cannot expose protected parent content.
	 *
	 * @param int    $post_id       Post candidate.
	 * @param string $expected_type Required post type.
	 * @return bool
	 */
	private static function is_library_item_visible( $post_id, $expected_type ) {
		$post_id = absint( $post_id );
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || $expected_type !== $post->post_type || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return false;
		}

		if ( 'nva_episode' === $expected_type && '' === (string) $post->post_password ) {
			$anime_ids = array( absint( get_post_meta( $post_id, '_nva_anime_id', true ) ) );
			$season_id = absint( get_post_meta( $post_id, '_nva_season_id', true ) );
			$season    = $season_id ? get_post( $season_id ) : null;
			if ( $season_id && ( ! $season || 'nva_season' !== $season->post_type || 'publish' !== $season->post_status ) ) {
				return false;
			}
			if ( $season && 'nva_season' === $season->post_type ) {
				if ( post_password_required( $season ) ) {
					return false;
				}
				$anime_ids[] = absint( get_post_meta( $season_id, '_nva_anime_id', true ) );
			}

			foreach ( array_values( array_unique( array_filter( $anime_ids ) ) ) as $anime_id ) {
				$anime = get_post( $anime_id );
				if ( ! $anime || 'nva_anime' !== $anime->post_type || 'publish' !== $anime->post_status || post_password_required( $anime ) ) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Accepts only finite, non-negative numeric state values.
	 *
	 * @param mixed $value Numeric candidate.
	 * @return float|null
	 */
	private static function finite_nonnegative_number( $value ) {
		if ( ! is_scalar( $value ) || is_bool( $value ) || ! is_numeric( $value ) ) {
			return null;
		}

		$number = (float) $value;
		return is_finite( $number ) && $number >= 0 ? $number : null;
	}

	/**
	 * Updates cached totals from one canonical user-rating transition.
	 *
	 * @param int $anime_id Anime post ID.
	 * @param int $old_score Previous score, or zero.
	 * @param int $new_score New score, or zero when removing a rating.
	 * @return array|WP_Error Aggregate data or a verified-write failure.
	 */
	private static function adjust_rating_aggregate( $anime_id, $old_score, $new_score ) {
		$anime_id  = absint( $anime_id );
		$old_score = absint( $old_score );
		$new_score = absint( $new_score );

		// The caller holds the anime mutex. Discard any metadata primed before
		// the mutex so an in-process cache cannot resurrect a predecessor value.
		wp_cache_delete( $anime_id, 'post_meta' );
		$current = self::current_rating_aggregate( $anime_id );
		$total   = $current['total'];
		$count   = $current['count'];

		if ( $old_score >= 1 && $old_score <= 10 ) {
			$total = max( 0, $total - $old_score );
			if ( ! $new_score ) {
				$count = max( 0, $count - 1 );
			}
		} elseif ( $new_score >= 1 && $new_score <= 10 ) {
			++$count;
		}

		if ( $new_score >= 1 && $new_score <= 10 ) {
			$total += $new_score;
		}
		if ( ! $count ) {
			$total = 0;
		}

		return self::write_rating_aggregate_verified(
			$anime_id,
			array(
				'total'   => $total,
				'count'   => $count,
				'average' => $count ? round( $total / $count, 1 ) : 0,
			)
		);
	}

	/**
	 * Rebuilds one anime from canonical user maps, optionally using a held lock.
	 *
	 * @param int  $anime_id  Anime post ID.
	 * @param bool $dry_run   Compare without writing.
	 * @param bool $lock_held Whether the caller already owns the anime mutex.
	 * @return array|WP_Error
	 */
	private static function reconcile_anime_rating_aggregate( $anime_id, $dry_run = false, $lock_held = false ) {
		$anime_id = absint( $anime_id );
		if ( ! $anime_id || 'nva_anime' !== get_post_type( $anime_id ) ) {
			return new WP_Error( 'nva_rating_reconcile_invalid_anime' );
		}

		$lock = false;
		if ( ! $lock_held ) {
			$lock = self::acquire_rating_lock( $anime_id, 200, 300 );
			if ( ! $lock ) {
				return new WP_Error( 'nva_rating_reconcile_busy' );
			}
		}

		try {
			$collection = self::collect_canonical_rating_aggregates( $anime_id );
			if ( is_wp_error( $collection ) ) {
				return $collection;
			}
			$aggregate = isset( $collection['aggregates'][ $anime_id ] ) ? $collection['aggregates'][ $anime_id ] : self::empty_rating_aggregate();
			if ( $dry_run ) {
				$aggregate['changed'] = ! self::rating_aggregates_equal( self::current_rating_aggregate( $anime_id ), $aggregate );
				return $aggregate;
			}

			return self::write_rating_aggregate_verified( $anime_id, $aggregate );
		} finally {
			if ( ! $lock_held ) {
				self::release_rating_lock( $lock );
			}
		}
	}

	/**
	 * Writes all derived aggregate fields and verifies their final database state.
	 *
	 * update_post_meta() returns false both for an unchanged value and for a
	 * database failure, so correctness is decided by an uncached readback.
	 *
	 * @param int   $anime_id Anime post ID.
	 * @param array $aggregate Expected total, count and average.
	 * @return array|WP_Error
	 */
	private static function write_rating_aggregate_verified( $anime_id, $aggregate ) {
		$anime_id = absint( $anime_id );
		$expected = array(
			'total'   => max( 0, (float) ( $aggregate['total'] ?? 0 ) ),
			'count'   => absint( $aggregate['count'] ?? 0 ),
			'average' => max( 0, min( 10, (float) ( $aggregate['average'] ?? 0 ) ) ),
		);

		update_post_meta( $anime_id, '_nva_rating_total', $expected['total'] );
		update_post_meta( $anime_id, '_nva_rating_count', $expected['count'] );
		update_post_meta( $anime_id, '_nva_site_score', $expected['average'] );
		wp_cache_delete( $anime_id, 'post_meta' );

		$stored = self::current_rating_aggregate( $anime_id );
		if ( ! self::rating_aggregates_equal( $stored, $expected ) ) {
			return new WP_Error( 'nva_rating_aggregate_write_failed' );
		}

		return $stored;
	}

	/** Returns the current derived aggregate in normalized form. */
	private static function current_rating_aggregate( $anime_id ) {
		$total = (float) get_post_meta( $anime_id, '_nva_rating_total', true );
		$count = absint( get_post_meta( $anime_id, '_nva_rating_count', true ) );
		$avg   = (float) get_post_meta( $anime_id, '_nva_site_score', true );
		return array(
			'total'   => is_finite( $total ) && $total >= 0 ? $total : 0,
			'count'   => $count,
			'average' => is_finite( $avg ) && $avg >= 0 && $avg <= 10 ? $avg : 0,
		);
	}

	/** Returns a normalized empty aggregate. */
	private static function empty_rating_aggregate() {
		return array( 'total' => 0.0, 'count' => 0, 'average' => 0.0 );
	}

	/** Compares aggregate values without depending on numeric storage strings. */
	private static function rating_aggregates_equal( $left, $right ) {
		return absint( $left['count'] ?? 0 ) === absint( $right['count'] ?? 0 )
			&& abs( (float) ( $left['total'] ?? 0 ) - (float) ( $right['total'] ?? 0 ) ) < 0.00001
			&& abs( (float) ( $left['average'] ?? 0 ) - (float) ( $right['average'] ?? 0 ) ) < 0.00001;
	}

	/**
	 * Streams canonical rating maps and builds exact site-scoped aggregates.
	 *
	 * Duplicate usermeta rows are collapsed to the first row, matching the
	 * single-value metadata contract. Raw values are parsed as the plugin's strict
	 * integer map without object deserialization; orphan rows are excluded by join.
	 *
	 * @param int              $target_anime_id Rebuild only one anime, or zero for all.
	 * @param array|false|null $heartbeat_lock  Optional owned full-reconcile lock.
	 * @return array|WP_Error
	 */
	private static function collect_canonical_rating_aggregates( $target_anime_id = 0, &$heartbeat_lock = null ) {
		global $wpdb;

		$target_anime_id = absint( $target_anime_id );
		$meta_key        = self::user_meta_key( 'ratings' );
		$cursor          = 0;
		$aggregates      = array();
		$user_count      = 0;
		$invalid_count   = 0;

		do {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT um.user_id, um.umeta_id, um.meta_value
					FROM {$wpdb->usermeta} um
					INNER JOIN {$wpdb->users} u ON u.ID = um.user_id
					WHERE um.meta_key = %s AND um.user_id > %d
					ORDER BY um.user_id ASC, um.umeta_id ASC
					LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$meta_key,
					$cursor,
					250
				),
				ARRAY_A
			);
			if ( ! is_array( $rows ) ) {
				return new WP_Error( 'nva_rating_canonical_read_failed' );
			}

			$seen_users = array();
			foreach ( $rows as $row ) {
				$user_id = absint( $row['user_id'] ?? 0 );
				$cursor  = max( $cursor, $user_id );
				if ( ! $user_id || isset( $seen_users[ $user_id ] ) ) {
					continue;
				}
				$seen_users[ $user_id ] = true;
				++$user_count;

				$decoded = self::decode_rating_map( $row['meta_value'] ?? '' );
				if ( ! is_array( $decoded ) ) {
					++$invalid_count;
					continue;
				}

				$entries = self::canonical_rating_entries( $decoded, $invalid_count, $target_anime_id );
				foreach ( $entries as $anime_id => $score ) {
					if ( ! isset( $aggregates[ $anime_id ] ) ) {
						$aggregates[ $anime_id ] = self::empty_rating_aggregate();
					}
					$aggregates[ $anime_id ]['total'] += $score;
					++$aggregates[ $anime_id ]['count'];
				}
			}

			if ( is_array( $heartbeat_lock ) ) {
				$refreshed = self::refresh_rating_lock( $heartbeat_lock, 300 );
				if ( ! $refreshed ) {
					return new WP_Error( 'nva_rating_reconcile_lock_lost' );
				}
				$heartbeat_lock = $refreshed;
			}
		} while ( count( $rows ) === 250 );

		foreach ( $aggregates as &$aggregate ) {
			$aggregate['average'] = $aggregate['count'] ? round( $aggregate['total'] / $aggregate['count'], 1 ) : 0.0;
		}
		unset( $aggregate );

		return array(
			'aggregates' => $aggregates,
			'users'      => $user_count,
			'invalid'    => $invalid_count,
		);
	}

	/** Safely decodes the plugin's strict integer-to-integer serialized map. */
	private static function decode_rating_map( $raw ) {
		if ( is_array( $raw ) ) {
			return $raw;
		}
		if ( ! is_string( $raw ) ) {
			return null;
		}

		$raw = trim( $raw );
		if ( ! preg_match( '/^a:([0-9]+):\{((?:i:[0-9]+;i:[0-9]+;)*)\}$/D', $raw, $map_match ) ) {
			return null;
		}

		preg_match_all( '/i:([0-9]+);i:([0-9]+);/', $map_match[2], $entry_matches, PREG_SET_ORDER );
		if ( (int) $map_match[1] !== count( $entry_matches ) ) {
			return null;
		}

		$ratings = array();
		foreach ( $entry_matches as $entry_match ) {
			$anime_id = self::strict_positive_integer( $entry_match[1] );
			$score    = self::strict_positive_integer( $entry_match[2] );
			if ( ! $anime_id || ! $score ) {
				return null;
			}
			$ratings[ $anime_id ] = $score;
		}
		return $ratings;
	}

	/**
	 * Keeps only strict 1-10 scores attached to real anime IDs.
	 *
	 * @param mixed $ratings          Candidate rating map.
	 * @param int   $invalid_count    Invalid-entry counter.
	 * @param int   $target_anime_id  Optional target filter.
	 * @return array
	 */
	private static function canonical_rating_entries( $ratings, &$invalid_count = 0, $target_anime_id = 0 ) {
		$entries         = array();
		$target_anime_id = absint( $target_anime_id );
		if ( ! is_array( $ratings ) ) {
			++$invalid_count;
			return $entries;
		}

		foreach ( $ratings as $raw_anime_id => $raw_score ) {
			$anime_id = self::strict_positive_integer( $raw_anime_id );
			$score    = self::strict_positive_integer( $raw_score );
			if ( ! $anime_id || ! $score || $score > 10 || ( $target_anime_id && $anime_id !== $target_anime_id ) ) {
				if ( ! $target_anime_id || $anime_id === $target_anime_id || ! $anime_id ) {
					++$invalid_count;
				}
				continue;
			}
			if ( 'nva_anime' !== get_post_type( $anime_id ) ) {
				++$invalid_count;
				continue;
			}
			$entries[ $anime_id ] = $score;
		}

		return $entries;
	}

	/** Accepts only a positive integer or its canonical decimal string. */
	private static function strict_positive_integer( $value ) {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : 0;
		}
		if ( ! is_string( $value ) || ! preg_match( '/^[1-9][0-9]*$/D', $value ) ) {
			return 0;
		}
		$integer = (int) $value;
		return $integer > 0 && (string) $integer === $value ? $integer : 0;
	}

	/** Returns all anime IDs for the current site in deterministic order. */
	private static function all_anime_ids() {
		global $wpdb;

		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s ORDER BY ID ASC", 'nva_anime' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_values( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) );
	}

	/** Returns a site-scoped key on Multisite and the legacy key on single-site. */
	private static function user_meta_key( $name ) {
		$name = sanitize_key( $name );
		if ( ! isset( self::$keys[ $name ] ) ) {
			return '';
		}
		if ( ! is_multisite() ) {
			return self::$keys[ $name ];
		}

		global $wpdb;

		// Legacy global _nva_* usermeta cannot be attributed to one site when
		// post IDs overlap, so it is deliberately not copied automatically.
		return $wpdb->get_blog_prefix( get_current_blog_id() ) . self::$keys[ $name ];
	}

	/** Returns the current site's full-reconciliation mutex key. */
	private static function rating_reconcile_lock_key() {
		return 'nva_rating_reconcile_lock';
	}

	/** Reads a lock directly so a process-local options cache cannot hide it. */
	private static function named_rating_lock_is_active( $key ) {
		global $wpdb;

		$value  = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $key ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$expiry = absint( strtok( $value, ':' ) );
		return $expiry > time();
	}

	/** Returns whether a full reconciliation currently blocks rating writes. */
	private static function is_rating_reconcile_running() {
		return self::named_rating_lock_is_active( self::rating_reconcile_lock_key() );
	}

	/** Returns whether WordPress is currently deleting this user's rating map. */
	private static function is_user_rating_deleting( $user_id ) {
		return self::named_rating_lock_is_active( 'nva_rating_user_delete_' . absint( $user_id ) );
	}

	/** Schedules one idempotent exact anime reconciliation. */
	private static function schedule_anime_rating_reconcile( $anime_id, $score, $user_id, $delay ) {
		$args = array( absint( $anime_id ), absint( $score ), absint( $user_id ) );
		if ( ! wp_next_scheduled( 'nva_core_retry_rating_removal', $args ) ) {
			wp_schedule_single_event( time() + max( 10, absint( $delay ) ), 'nva_core_retry_rating_removal', $args );
		}
	}

	/** Schedules one exceptional full reconciliation without duplicate jobs. */
	private static function schedule_full_rating_reconcile( $delay ) {
		if ( ! wp_next_scheduled( 'nva_core_reconcile_all_ratings' ) ) {
			wp_schedule_single_event( time() + max( 10, absint( $delay ) ), 'nva_core_reconcile_all_ratings' );
		}
	}

	/**
	 * Acquires an anime-scoped add_option mutex for aggregate transitions.
	 *
	 * @param int $anime_id Anime post ID.
	 * @param int $attempts Number of short acquisition attempts.
	 * @param int $ttl      Lock lifetime in seconds.
	 * @return array|false Lock handle on success, otherwise false.
	 */
	private static function acquire_rating_lock( $anime_id, $attempts = 1, $ttl = 10 ) {
		return self::acquire_named_rating_lock( 'nva_rating_lock_' . absint( $anime_id ), $attempts, $ttl );
	}

	/**
	 * Serializes updates to one user's canonical ratings map.
	 *
	 * @param int $user_id User ID.
	 * @param int $attempts Number of short acquisition attempts.
	 * @param int $ttl      Lock lifetime in seconds.
	 * @return array|false
	 */
	private static function acquire_user_rating_lock( $user_id, $attempts = 1, $ttl = 10 ) {
		return self::acquire_named_rating_lock( 'nva_rating_user_lock_' . absint( $user_id ), $attempts, $ttl );
	}

	/**
	 * Acquires an ownership-safe named ratings mutex.
	 *
	 * @param string $lock_key Option name.
	 * @param int    $attempts Number of short acquisition attempts.
	 * @param int    $ttl      Lock lifetime in seconds.
	 * @return array|false
	 */
	private static function acquire_named_rating_lock( $lock_key, $attempts = 1, $ttl = 10 ) {
		global $wpdb;

		$attempts = max( 1, absint( $attempts ) );
		$ttl      = max( 5, min( 3600, absint( $ttl ) ) );

		for ( $attempt = 0; $attempt < $attempts; ++$attempt ) {
			$token = ( time() + $ttl ) . ':' . wp_generate_uuid4();
			$inserted = $wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$lock_key,
					$token
				)
			);
			wp_cache_delete( $lock_key, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			if ( 1 === $inserted ) {
				return array( 'key' => $lock_key, 'token' => $token );
			}

			$current = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $lock_key ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$expiry  = absint( strtok( $current, ':' ) );
			if ( $current && $expiry && $expiry <= time() ) {
				$updated = $wpdb->update(
					$wpdb->options,
					array( 'option_value' => $token ),
					array( 'option_name' => $lock_key, 'option_value' => $current ),
					array( '%s' ),
					array( '%s', '%s' )
				);
				wp_cache_delete( $lock_key, 'options' );
				wp_cache_delete( 'notoptions', 'options' );
				if ( 1 === $updated ) {
					return array( 'key' => $lock_key, 'token' => $token );
				}
			}

			if ( $attempt + 1 < $attempts ) {
				usleep( 10000 );
			}
		}

		return false;
	}

	/**
	 * Extends only the named mutex generation owned by this request.
	 *
	 * @param array|false $lock Lock handle.
	 * @param int         $ttl  New lifetime in seconds.
	 * @return array|false Refreshed handle or false after ownership loss.
	 */
	private static function refresh_rating_lock( $lock, $ttl ) {
		global $wpdb;

		if ( ! is_array( $lock ) || empty( $lock['key'] ) || empty( $lock['token'] ) ) {
			return false;
		}
		$ttl     = max( 5, min( 3600, absint( $ttl ) ) );
		$current = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $lock['key'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! hash_equals( (string) $lock['token'], $current ) ) {
			return false;
		}

		$parts  = explode( ':', $current, 2 );
		$expiry = absint( $parts[0] ?? 0 );
		if ( $expiry > time() + max( 5, (int) floor( $ttl / 4 ) ) ) {
			return $lock;
		}
		if ( empty( $parts[1] ) ) {
			return false;
		}

		$new_token = ( time() + $ttl ) . ':' . $parts[1];
		$updated   = $wpdb->update(
			$wpdb->options,
			array( 'option_value' => $new_token ),
			array( 'option_name' => $lock['key'], 'option_value' => $current ),
			array( '%s' ),
			array( '%s', '%s' )
		);
		wp_cache_delete( $lock['key'], 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		return 1 === $updated ? array( 'key' => $lock['key'], 'token' => $new_token ) : false;
	}

	/**
	 * Releases only the rating mutex generation owned by this request.
	 *
	 * @param array|false $lock Lock handle.
	 * @return void
	 */
	private static function release_rating_lock( $lock ) {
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
		wp_cache_delete( 'notoptions', 'options' );
	}

	/**
	 * Sanitizes an ID list.
	 *
	 * @param mixed $value Raw list.
	 * @return array
	 */
	private static function id_list( $value ) {
		return array_values( array_filter( array_unique( array_map( 'absint', is_array( $value ) ? $value : array() ) ) ) );
	}

	/**
	 * Bounds progress and keeps the most recent entries.
	 *
	 * @param array $progress Progress map.
	 * @return array
	 */
	private static function limit_progress( $progress ) {
		uasort(
			$progress,
			static function ( $a, $b ) {
				return absint( $b['updated'] ?? 0 ) <=> absint( $a['updated'] ?? 0 );
			}
		);
		return array_slice( $progress, 0, NVA_Core_Admin::sanitize_history_limit( get_option( 'nva_core_history_limit', 100 ) ), true );
	}
}

/**
 * Returns one current-user list for theme templates.
 *
	* @param string $name Library key.
	* @return array
 */
function nva_core_get_current_user_library( $name ) {
	if ( ! is_user_logged_in() ) {
		return array();
	}
	$state = NVA_Core_User_Library::get_state( get_current_user_id() );
	return isset( $state[ $name ] ) && is_array( $state[ $name ] ) ? $state[ $name ] : array();
}
