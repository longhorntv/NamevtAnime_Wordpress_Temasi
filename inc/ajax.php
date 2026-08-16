<?php
/**
 * Public nonce-protected theme endpoints.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_nva_filter_anime', 'nva_ajax_filter_anime' );
add_action( 'wp_ajax_nopriv_nva_filter_anime', 'nva_ajax_filter_anime' );
add_action( 'wp_ajax_nva_public_cards', 'nva_ajax_public_cards' );
add_action( 'wp_ajax_nopriv_nva_public_cards', 'nva_ajax_public_cards' );
add_action( 'wp_ajax_nva_report_source', 'nva_ajax_report_source' );
add_action( 'wp_ajax_nopriv_nva_report_source', 'nva_ajax_report_source' );
add_action( 'wp_ajax_nva_count_view', 'nva_ajax_count_view' );
add_action( 'wp_ajax_nopriv_nva_count_view', 'nva_ajax_count_view' );
add_action( 'wp_ajax_nva_frontend_login', 'nva_ajax_frontend_login' );
add_action( 'wp_ajax_nopriv_nva_frontend_login', 'nva_ajax_frontend_login' );
add_action( 'wp_ajax_nopriv_nva_frontend_register', 'nva_ajax_frontend_register' );
add_action( 'wp_ajax_nva_frontend_register', 'nva_ajax_frontend_register' );
add_action( 'wp_ajax_nva_update_account', 'nva_ajax_update_account' );

/**
 * Builds a short-lived rate-limit key without storing raw network/user data.
 *
 * @param string $scope          Endpoint scope.
 * @param string $identity       Optional submitted identity.
 * @param bool   $include_remote Whether the network address belongs in this bucket.
 * @return string
 */
function nva_ajax_rate_limit_key( $scope, $identity = '', $include_remote = true ) {
	$remote = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
	$input  = strtolower( (string) $identity ) . ( $include_remote ? '|' . $remote : '' );
	return 'nva_' . sanitize_key( $scope ) . '_' . substr( wp_hash( $input ), 0, 32 );
}

/**
 * Acquires a short option-backed mutex with ownership-safe stale recovery.
 *
 * @param string $resource Lock resource name.
 * @return array|false Lock handle or false on contention.
 */
function nva_ajax_acquire_option_lock( $resource ) {
	global $wpdb;

	$lock_key = 'nva_lock_' . substr( hash( 'sha256', (string) $resource ), 0, 40 );
	$deadline = microtime( true ) + 0.25;
	$token    = ( time() + 10 ) . ':' . wp_generate_uuid4();
	do {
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
		if ( false === strpos( $current, ':' ) ) {
			$expiry += 10; // Migrate an in-flight lock from the previous timestamp format.
		}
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
		usleep( 20000 );
	} while ( microtime( true ) < $deadline );

	return false;
}

/**
 * Releases only the exact mutex generation owned by this request.
 *
 * @param array|false $lock Lock handle.
 * @return void
 */
function nva_ajax_release_option_lock( $lock ) {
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

/** Returns the bounded shard and opaque entry ID for one public rate key. */
function nva_ajax_rate_limit_descriptor( $key ) {
	$entry = hash( 'sha256', (string) $key );
	$shard = hexdec( substr( $entry, 0, 2 ) ) % 64;
	$scope = 'legacy';
	if ( preg_match( '/^nva_([a-z0-9_-]{1,96})_[a-f0-9]{32}$/D', (string) $key, $matches ) ) {
		$scope = $matches[1];
	}
	// Separate low-value/high-volume counters (notably public views) from login,
	// registration and reporting capacity. The opaque namespace also keeps option
	// names short even when a future internal scope name grows.
	$namespace = substr( hash( 'sha256', $scope ), 0, 12 );
	return array(
		'entry'  => $entry,
		'option' => 'nva_rate_' . $namespace . '_shard_' . str_pad( dechex( $shard ), 2, '0', STR_PAD_LEFT ),
	);
}

/** Returns the compact shard option name used as a lock resource. */
function nva_ajax_rate_limit_option_name( $key ) {
	$descriptor = nva_ajax_rate_limit_descriptor( $key );
	return $descriptor['option'];
}

/** Reads one complete bounded rate shard directly from the options table. */
function nva_ajax_read_rate_limit_shard( $option_name ) {
	global $wpdb;

	$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $option_name ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$stored = null === $raw ? array() : maybe_unserialize( $raw );
	return array(
		'entries' => is_array( $stored ) && isset( $stored['entries'] ) && is_array( $stored['entries'] ) ? $stored['entries'] : array(),
		'exists'  => null !== $raw,
	);
}

/** Removes expired entries before a shard is read or updated. */
function nva_ajax_prune_rate_limit_entries( $entries ) {
	$entries = is_array( $entries ) ? $entries : array();
	foreach ( $entries as $entry => $state ) {
		if ( ! is_array( $state ) || empty( $state['expires'] ) || absint( $state['expires'] ) <= time() ) {
			unset( $entries[ $entry ] );
		}
	}
	return $entries;
}

/** Stores a complete rate shard while its mutex is held. */
function nva_ajax_store_rate_limit_shard( $option_name, $entries, $exists ) {
	global $wpdb;

	$value = maybe_serialize( array( 'version' => 1, 'entries' => $entries ) );
	$result = $exists
		? $wpdb->update( $wpdb->options, array( 'option_value' => $value ), array( 'option_name' => $option_name ), array( '%s' ), array( '%s' ) )
		: $wpdb->insert( $wpdb->options, array( 'option_name' => $option_name, 'option_value' => $value, 'autoload' => 'off' ), array( '%s', '%s', '%s' ) );
	wp_cache_delete( $option_name, 'options' );
	return false !== $result;
}

/**
 * Reads rate state directly from the options table, bypassing request-local and
 * persistent object caches that can otherwise go stale while waiting on a lock.
 *
 * @param string $key Counter key.
 * @return array Count, absolute expiry and row-existence flag.
 */
function nva_ajax_read_rate_limit_state( $key ) {
	$descriptor = nva_ajax_rate_limit_descriptor( $key );
	$shard = nva_ajax_read_rate_limit_shard( $descriptor['option'] );
	$state = isset( $shard['entries'][ $descriptor['entry'] ] ) && is_array( $shard['entries'][ $descriptor['entry'] ] ) ? $shard['entries'][ $descriptor['entry'] ] : array();
	$count = absint( $state['count'] ?? 0 );
	$expires = absint( $state['expires'] ?? 0 );
	if ( ! $expires || $expires <= time() ) {
		$count = 0;
	}
	return array( 'count' => $count, 'expires' => $expires, 'exists' => isset( $shard['entries'][ $descriptor['entry'] ] ) );
}

/** Writes rate state directly while its option mutex is held. */
function nva_ajax_write_rate_limit_state( $key, $count, $expires ) {
	$descriptor = nva_ajax_rate_limit_descriptor( $key );
	$shard = nva_ajax_read_rate_limit_shard( $descriptor['option'] );
	$shard['entries'] = nva_ajax_prune_rate_limit_entries( $shard['entries'] );
	// Never evict a still-active visitor counter: doing so would let a high-cardinality
	// attacker reset another visitor's quota. A full shard therefore fails closed.
	if ( ! isset( $shard['entries'][ $descriptor['entry'] ] ) && count( $shard['entries'] ) >= 512 ) {
		return false;
	}
	$shard['entries'][ $descriptor['entry'] ] = array( 'count' => absint( $count ), 'expires' => absint( $expires ) );
	return nva_ajax_store_rate_limit_shard( $descriptor['option'], $shard['entries'], $shard['exists'] );
}

/** Deletes one fixed-window rate state while its mutex is held. */
function nva_ajax_delete_rate_limit_state( $key ) {
	global $wpdb;

	$descriptor = nva_ajax_rate_limit_descriptor( $key );
	$shard = nva_ajax_read_rate_limit_shard( $descriptor['option'] );
	unset( $shard['entries'][ $descriptor['entry'] ] );
	$shard['entries'] = nva_ajax_prune_rate_limit_entries( $shard['entries'] );
	if ( $shard['entries'] ) {
		nva_ajax_store_rate_limit_shard( $descriptor['option'], $shard['entries'], $shard['exists'] );
	} elseif ( $shard['exists'] ) {
		$wpdb->delete( $wpdb->options, array( 'option_name' => $descriptor['option'] ), array( '%s' ) );
		wp_cache_delete( $descriptor['option'], 'options' );
	}
}

/** Returns the active fixed-window count. */
function nva_ajax_rate_limit_count( $key ) {
	$state = nva_ajax_read_rate_limit_state( $key );
	return absint( $state['count'] );
}

/** Clears an active fixed-window counter under the same ownership-safe mutex. */
function nva_ajax_clear_rate_limit( $key ) {
	$lock = nva_ajax_acquire_option_lock( 'rate-shard|' . nva_ajax_rate_limit_option_name( $key ) );
	if ( ! $lock ) {
		return false;
	}
	try {
		nva_ajax_delete_rate_limit_state( $key );
		return true;
	} finally {
		nva_ajax_release_option_lock( $lock );
	}
}

/**
 * Atomically increments a database-backed fixed-window counter up to a quota.
 *
 * Once full, the fast path performs no write and never extends the original
 * expiry. A value above $maximum means that the caller must reject the action.
 *
 * @param string $key     Counter key.
 * @param int    $ttl     Fixed window lifetime in seconds.
 * @param int    $maximum Maximum accepted count, or zero for no cap.
 * @return int New count, a value above the cap, or PHP_INT_MAX on contention/storage failure.
 */
function nva_ajax_increment_rate_limit( $key, $ttl, $maximum = 0 ) {
	$ttl     = max( 1, absint( $ttl ) );
	$maximum = absint( $maximum );
	if ( $maximum && nva_ajax_rate_limit_count( $key ) >= $maximum ) {
		return $maximum + 1;
	}

	$lock = nva_ajax_acquire_option_lock( 'rate-shard|' . nva_ajax_rate_limit_option_name( $key ) );
	if ( ! $lock ) {
		return PHP_INT_MAX;
	}

	try {
		$state = nva_ajax_read_rate_limit_state( $key );
		$count = absint( $state['count'] );
		$expires = absint( $state['expires'] );
		if ( ! $expires || $expires <= time() ) {
			$count = 0;
			$expires = time() + $ttl;
		}
		if ( $maximum && $count >= $maximum ) {
			return $maximum + 1;
		}

		++$count;
		return nva_ajax_write_rate_limit_state( $key, $count, $expires ) ? $count : PHP_INT_MAX;
	} finally {
		nva_ajax_release_option_lock( $lock );
	}
}

/** Returns one previously reserved counter slot without changing its window. */
function nva_ajax_release_rate_limit_slot( $key ) {
	$lock = nva_ajax_acquire_option_lock( 'rate-shard|' . nva_ajax_rate_limit_option_name( $key ) );
	if ( ! $lock ) {
		return;
	}

	try {
		$state = nva_ajax_read_rate_limit_state( $key );
		if ( absint( $state['count'] ) > 1 ) {
			nva_ajax_write_rate_limit_state( $key, absint( $state['count'] ) - 1, absint( $state['expires'] ) );
		} else {
			nva_ajax_delete_rate_limit_state( $key );
		}
	} finally {
		nva_ajax_release_option_lock( $lock );
	}
}

/**
 * Atomically increments an integer post-meta counter behind a per-key mutex.
 *
 * @param int    $post_id  Post ID.
 * @param string $meta_key Meta key.
 * @return int Updated counter, or the last observed value on contention.
 */
function nva_ajax_increment_post_meta_counter( $post_id, $meta_key ) {
	$post_id  = absint( $post_id );
	$meta_key = sanitize_key( $meta_key );
	if ( ! $post_id || ! $meta_key ) {
		return 0;
	}

	$lock = nva_ajax_acquire_option_lock( 'postmeta|' . $post_id . '|' . $meta_key );
	if ( ! $lock ) {
		wp_cache_delete( $post_id, 'post_meta' );
		return absint( get_post_meta( $post_id, $meta_key, true ) );
	}

	try {
		// Visibility checks may have primed the whole post-meta cache before this
		// request obtained the mutex. Force a database refresh inside the lock.
		wp_cache_delete( $post_id, 'post_meta' );
		$next = absint( get_post_meta( $post_id, $meta_key, true ) ) + 1;
		if ( false === update_post_meta( $post_id, $meta_key, $next ) ) {
			wp_cache_delete( $post_id, 'post_meta' );
			return absint( get_post_meta( $post_id, $meta_key, true ) );
		}
		return $next;
	} finally {
		nva_ajax_release_option_lock( $lock );
	}
}

/**
 * Verifies the custom AJAX header and an exact same-origin request source.
 *
 * @return bool
 */
function nva_ajax_is_same_origin_request() {
	if ( '1' !== ( $_SERVER['HTTP_X_NVA_REQUEST'] ?? '' ) ) {
		return false;
	}

	$origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ) : wp_get_raw_referer();
	$source = $origin ? wp_parse_url( $origin ) : array();
	$home   = wp_parse_url( home_url( '/' ) );
	if ( ! is_array( $source ) || ! is_array( $home ) || empty( $source['scheme'] ) || empty( $source['host'] ) || empty( $home['scheme'] ) || empty( $home['host'] ) ) {
		return false;
	}

	$source_port = isset( $source['port'] ) ? absint( $source['port'] ) : ( 'https' === strtolower( $source['scheme'] ) ? 443 : 80 );
	$home_port   = isset( $home['port'] ) ? absint( $home['port'] ) : ( 'https' === strtolower( $home['scheme'] ) ? 443 : 80 );

	return strtolower( $source['scheme'] ) === strtolower( $home['scheme'] )
		&& strtolower( $source['host'] ) === strtolower( $home['host'] )
		&& $source_port === $home_port;
}

/**
 * Authenticates a visitor inside the theme login dialog.
 *
 * @return void
 */
function nva_ajax_frontend_login() {
	if ( false === check_ajax_referer( 'nva_auth_login', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Giriş oturumu süresi doldu. Sayfayı yenileyip yeniden deneyin.', 'namevt-anime' ) ), 403 );
	}
	if ( ! nva_ajax_is_same_origin_request() ) {
		wp_send_json_error( array( 'message' => __( 'Giriş isteği doğrulanamadı. Sayfayı yenileyip yeniden deneyin.', 'namevt-anime' ) ), 403 );
	}
	if ( is_user_logged_in() ) {
		wp_send_json_success( array( 'message' => __( 'Zaten giriş yaptınız.', 'namevt-anime' ) ) );
	}
	$ip_limit_key = nva_ajax_rate_limit_key( 'login_ip' );
	if ( nva_ajax_increment_rate_limit( $ip_limit_key, 15 * MINUTE_IN_SECONDS, 20 ) > 20 ) {
		header( 'Retry-After: 900' );
		wp_send_json_error( array( 'message' => __( 'Çok fazla giriş denemesi yapıldı. Lütfen 15 dakika sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}
	if ( ! nva_verify_auth_hcaptcha( 'login' ) ) {
		wp_send_json_error( array( 'message' => __( 'Lütfen hCaptcha doğrulamasını tamamlayın.', 'namevt-anime' ) ), 403 );
	}

	$login    = isset( $_POST['login'] ) && is_string( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : '';
	$password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
	$remember = ! empty( $_POST['remember'] );
	if ( ! $login || ! $password || strlen( $login ) > 100 || strlen( $password ) > 4096 ) {
		wp_send_json_error( array( 'message' => __( 'Kullanıcı adı ve parolanızı kontrol edin.', 'namevt-anime' ) ), 400 );
	}

	$login_record   = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
	$login_identity = $login_record instanceof WP_User ? 'user:' . $login_record->ID : 'login:' . $login;
	$user_limit_key = nva_ajax_rate_limit_key( 'login_user', $login_identity, false );
	if ( nva_ajax_increment_rate_limit( $user_limit_key, 15 * MINUTE_IN_SECONDS, 5 ) > 5 ) {
		header( 'Retry-After: 900' );
		wp_send_json_error( array( 'message' => __( 'Çok fazla giriş denemesi yapıldı. Lütfen 15 dakika sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}
	$user = wp_signon(
		array(
			'user_login'    => $login,
			'user_password' => $password,
			'remember'      => $remember,
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		wp_send_json_error( array( 'message' => __( 'Giriş bilgileri doğrulanamadı. Lütfen yeniden deneyin.', 'namevt-anime' ) ), 401 );
	}

	nva_ajax_clear_rate_limit( $user_limit_key );
	wp_set_current_user( $user->ID );
	wp_send_json_success(
		array(
			'message'     => __( 'Giriş başarılı. Hesabınız hazırlanıyor…', 'namevt-anime' ),
			'displayName' => $user->display_name,
		)
	);
}

/**
 * Creates a standard WordPress viewer account from the theme dialog.
 *
 * @return void
 */
function nva_ajax_frontend_register() {
	if ( false === check_ajax_referer( 'nva_auth_register', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Kayıt oturumu süresi doldu. Sayfayı yenileyip yeniden deneyin.', 'namevt-anime' ) ), 403 );
	}
	if ( ! nva_ajax_is_same_origin_request() ) {
		wp_send_json_error( array( 'message' => __( 'Kayıt isteği doğrulanamadı. Sayfayı yenileyip yeniden deneyin.', 'namevt-anime' ) ), 403 );
	}
	if ( is_user_logged_in() ) {
		wp_send_json_success( array( 'message' => __( 'Zaten giriş yaptınız.', 'namevt-anime' ) ) );
	}
	if ( is_multisite() || ! get_option( 'users_can_register' ) ) {
		wp_send_json_error( array( 'message' => __( 'Yeni hesap kaydı şu anda kullanılamıyor.', 'namevt-anime' ) ), 403 );
	}
	$attempt_key = nva_ajax_rate_limit_key( 'register_ip' );
	$success_key = nva_ajax_rate_limit_key( 'register_success' );
	if ( nva_ajax_increment_rate_limit( $attempt_key, 15 * MINUTE_IN_SECONDS, 10 ) > 10 || nva_ajax_rate_limit_count( $success_key ) >= 3 ) {
		header( 'Retry-After: 3600' );
		wp_send_json_error( array( 'message' => __( 'Çok fazla kayıt denemesi yapıldı. Lütfen daha sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}
	if ( ! empty( $_POST['website'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Kayıt bilgileri doğrulanamadı.', 'namevt-anime' ) ), 400 );
	}
	if ( ! nva_verify_auth_hcaptcha( 'register' ) ) {
		wp_send_json_error( array( 'message' => __( 'Lütfen hCaptcha doğrulamasını tamamlayın.', 'namevt-anime' ) ), 403 );
	}

	$raw_login        = isset( $_POST['username'] ) && is_string( $_POST['username'] ) ? trim( wp_unslash( $_POST['username'] ) ) : '';
	$user_login       = sanitize_user( $raw_login, true );
	$raw_email        = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '';
	$user_email       = apply_filters( 'user_registration_email', sanitize_email( $raw_email ) );
	$display_name     = isset( $_POST['display_name'] ) && is_string( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
	$password         = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
	$confirm_password = isset( $_POST['confirm_password'] ) && is_string( $_POST['confirm_password'] ) ? wp_unslash( $_POST['confirm_password'] ) : '';
	$username_key     = nva_ajax_rate_limit_key( 'register_username', strtolower( $user_login ), false );
	$email_key        = nva_ajax_rate_limit_key( 'register_email', strtolower( $user_email ), false );

	if (
		nva_ajax_increment_rate_limit( $username_key, HOUR_IN_SECONDS, 5 ) > 5 ||
		nva_ajax_increment_rate_limit( $email_key, HOUR_IN_SECONDS, 5 ) > 5
	) {
		header( 'Retry-After: 3600' );
		wp_send_json_error( array( 'message' => __( 'Çok fazla kayıt denemesi yapıldı. Lütfen daha sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}

	$errors = new WP_Error();
	if ( ! $user_login || $raw_login !== $user_login || strlen( $user_login ) > 60 || ! validate_username( $user_login ) ) {
		$errors->add( 'invalid_username', 'invalid' );
	}
	$illegal_logins = array_map( 'strtolower', (array) apply_filters( 'illegal_user_logins', array() ) );
	if ( in_array( strtolower( $user_login ), $illegal_logins, true ) || username_exists( $user_login ) ) {
		$errors->add( 'unavailable_username', 'invalid' );
	}
	if ( ! $user_email || strlen( $user_email ) > 100 || ! is_email( $user_email ) || email_exists( $user_email ) ) {
		$errors->add( 'unavailable_email', 'invalid' );
	}
	if ( ! $display_name || strlen( $display_name ) > 100 ) {
		$errors->add( 'invalid_display_name', 'invalid' );
	}
	if ( strlen( $password ) < 12 || strlen( $password ) > 4096 || $password !== $confirm_password ) {
		$errors->add( 'invalid_password', 'invalid' );
	}

	do_action( 'register_post', $user_login, $user_email, $errors );
	$errors = apply_filters( 'registration_errors', $errors, $user_login, $user_email );
	if ( $errors->has_errors() ) {
		wp_send_json_error( array( 'message' => __( 'Bu bilgilerle hesap oluşturulamıyor. Bilgilerinizi kontrol edin veya giriş yapmayı deneyin.', 'namevt-anime' ) ), 400 );
	}
	if ( nva_ajax_increment_rate_limit( $success_key, HOUR_IN_SECONDS, 3 ) > 3 ) {
		header( 'Retry-After: 3600' );
		wp_send_json_error( array( 'message' => __( 'Çok fazla kayıt denemesi yapıldı. Lütfen daha sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}

	$role = sanitize_key( get_option( 'default_role', 'subscriber' ) );
	if ( ! get_role( $role ) ) {
		$role = 'subscriber';
	}
	$user_id = wp_insert_user(
		array(
			'user_login'   => $user_login,
			'user_email'   => $user_email,
			'user_pass'    => $password,
			'display_name' => $display_name,
			'role'         => $role,
		)
	);
	if ( is_wp_error( $user_id ) ) {
		wp_send_json_error( array( 'message' => __( 'Hesap oluşturulamadı. Lütfen daha sonra yeniden deneyin.', 'namevt-anime' ) ), 500 );
	}

	do_action( 'register_new_user', $user_id );
	$created_user = get_userdata( $user_id );
	$login_name   = $created_user instanceof WP_User ? $created_user->user_login : $user_login;
	$user = wp_signon(
		array(
			'user_login'    => $login_name,
			'user_password' => $password,
			'remember'      => false,
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		wp_send_json_success(
			array(
				'message'        => __( 'Hesabınız oluşturuldu. Güvenlik doğrulamasını tamamlamak için giriş yapın.', 'namevt-anime' ),
				'accountCreated' => true,
				'loggedIn'       => false,
				'login'          => $login_name,
			)
		);
	}

	wp_set_current_user( $user->ID );
	wp_send_json_success(
		array(
			'message'        => __( 'Hesabınız oluşturuldu. Profiliniz hazırlanıyor…', 'namevt-anime' ),
			'accountCreated' => true,
			'loggedIn'       => true,
			'displayName'    => $user->display_name,
		)
	);
}

/**
 * Updates the current user's public profile and optional password.
 *
 * Email and password changes require the current password.
 *
 * @return void
 */
function nva_ajax_update_account() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => __( 'Bu işlem için giriş yapmalısınız.', 'namevt-anime' ) ), 401 );
	}
	if ( false === check_ajax_referer( 'nva_account_update_' . get_current_user_id(), 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Hesap oturumu süresi doldu. Sayfayı yenileyip yeniden deneyin.', 'namevt-anime' ) ), 403 );
	}
	if ( '1' !== ( $_SERVER['HTTP_X_NVA_REQUEST'] ?? '' ) || ! current_user_can( 'edit_user', get_current_user_id() ) ) {
		wp_send_json_error( array( 'message' => __( 'Bu hesap için işlem yetkiniz bulunmuyor.', 'namevt-anime' ) ), 403 );
	}

	$user             = wp_get_current_user();
	$display_name     = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
	$email            = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$description      = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
	$current_password = isset( $_POST['current_password'] ) && is_string( $_POST['current_password'] ) ? wp_unslash( $_POST['current_password'] ) : '';
	$new_password     = isset( $_POST['new_password'] ) && is_string( $_POST['new_password'] ) ? wp_unslash( $_POST['new_password'] ) : '';
	$confirm_password = isset( $_POST['confirm_password'] ) && is_string( $_POST['confirm_password'] ) ? wp_unslash( $_POST['confirm_password'] ) : '';
	if ( strlen( $current_password ) > 4096 ) {
		wp_send_json_error( array( 'message' => __( 'Mevcut parola doğrulanamadı.', 'namevt-anime' ) ), 400 );
	}

	if ( ! $display_name || strlen( $display_name ) > 100 ) {
		wp_send_json_error( array( 'message' => __( 'Görünen adınızı kontrol edin.', 'namevt-anime' ) ), 400 );
	}
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => __( 'Geçerli bir e-posta adresi girin.', 'namevt-anime' ) ), 400 );
	}
	if ( strlen( $description ) > 2000 ) {
		wp_send_json_error( array( 'message' => __( 'Hakkınızda alanı en fazla 2000 karakter olabilir.', 'namevt-anime' ) ), 400 );
	}

	$sensitive_change = $email !== $user->user_email || '' !== $new_password;
	$verification_key = nva_ajax_rate_limit_key( 'account_verify', (string) $user->ID, false );
	if ( $sensitive_change && nva_ajax_increment_rate_limit( $verification_key, 15 * MINUTE_IN_SECONDS, 5 ) > 5 ) {
		header( 'Retry-After: 900' );
		wp_send_json_error( array( 'message' => __( 'Çok fazla doğrulama denemesi yapıldı. Lütfen 15 dakika sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}
	if ( $sensitive_change && ( ! $current_password || ! wp_check_password( $current_password, $user->user_pass, $user->ID ) ) ) {
		wp_send_json_error( array( 'message' => __( 'E-posta veya parola değişikliği için mevcut parolanızı doğrulayın.', 'namevt-anime' ) ), 403 );
	}
	if ( $sensitive_change ) {
		nva_ajax_clear_rate_limit( $verification_key );
	}
	$existing_email_user = email_exists( $email );
	if ( $existing_email_user && absint( $existing_email_user ) !== absint( $user->ID ) ) {
		wp_send_json_error( array( 'message' => __( 'E-posta adresi güncellenemedi. Bilgilerinizi kontrol edin.', 'namevt-anime' ) ), 409 );
	}
	if ( $new_password ) {
		if ( strlen( $new_password ) < 12 || strlen( $new_password ) > 4096 ) {
			wp_send_json_error( array( 'message' => __( 'Yeni parola en az 12 karakter olmalıdır.', 'namevt-anime' ) ), 400 );
		}
		if ( $new_password !== $confirm_password ) {
			wp_send_json_error( array( 'message' => __( 'Yeni parola alanları eşleşmiyor.', 'namevt-anime' ) ), 400 );
		}
	}

	$userdata = array(
		'ID'           => $user->ID,
		'display_name' => $display_name,
		'user_email'   => $email,
		'description'  => $description,
	);
	if ( $new_password ) {
		$userdata['user_pass'] = $new_password;
	}
	$result = wp_update_user( $userdata );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => __( 'Hesap ayarları kaydedilemedi. Lütfen yeniden deneyin.', 'namevt-anime' ) ), 500 );
	}
	wp_send_json_success(
		array(
			'message'     => __( 'Hesap ayarlarınız kaydedildi.', 'namevt-anime' ),
			'displayName' => $display_name,
			'email'       => $email,
		)
	);
}

/**
 * Returns filtered anime cards while retaining a normal GET fallback.
 *
 * @return void
 */
function nva_ajax_filter_anime() {
	check_ajax_referer( 'nva_frontend', 'nonce' );
	$paged = isset( $_POST['paged'] ) ? absint( $_POST['paged'] ) : 1;
	$query = new WP_Query( nva_archive_query_args( $_POST, $paged ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	ob_start();
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/anime', 'card' );
		}
	} else {
		get_template_part( 'template-parts/content', 'empty', array( 'title' => __( 'Eşleşen anime bulunamadı', 'namevt-anime' ), 'message' => __( 'Filtreleri azaltmayı veya farklı bir arama yapmayı deneyin.', 'namevt-anime' ) ) );
	}
	$cards = ob_get_clean();
	wp_reset_postdata();

	ob_start();
	nva_render_archive_pagination( $query, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$pagination = ob_get_clean();

	wp_send_json_success(
		array(
			'cards'      => $cards,
			'pagination' => $pagination,
			'count'      => absint( $query->found_posts ),
			'page'       => max( 1, $paged ),
			'maxPages'   => absint( $query->max_num_pages ),
		)
	);
}

/**
 * Renders cards for local-storage lists using public post IDs only.
 *
 * @return void
 */
function nva_ajax_public_cards() {
	check_ajax_referer( 'nva_frontend', 'nonce' );
	$context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : '';
	$raw_ids = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array();
	if ( is_string( $raw_ids ) ) {
		$raw_ids = json_decode( $raw_ids, true );
	}
	$ids = array_slice( array_values( array_filter( array_unique( array_map( 'absint', is_array( $raw_ids ) ? $raw_ids : array() ) ) ) ), 0, 60 );
	$ids = array_values(
		array_filter(
			$ids,
			static function ( $post_id ) {
				return in_array( get_post_type( $post_id ), array( 'nva_anime', 'nva_episode' ), true ) &&
					'publish' === get_post_status( $post_id ) &&
					! nva_password_protected_post_id( $post_id );
			}
		)
	);

	if ( ! $ids ) {
		wp_send_json_success( array( 'cards' => '', 'count' => 0 ) );
	}

	$query = new WP_Query(
		array(
			'post_type'      => array( 'nva_anime', 'nva_episode' ),
			'post_status'    => 'publish',
			'post__in'       => $ids,
			'orderby'        => 'post__in',
			'posts_per_page' => 60,
		)
	);
	ob_start();
	while ( $query->have_posts() ) {
		$query->the_post();
		if ( 'nva_episode' === get_post_type() ) {
			$is_continue = 'continue' === $context;
			$card_args   = array( 'continue' => $is_continue );
			if ( $is_continue ) {
				$card_args['use_wide_image'] = true;
			}
			get_template_part( 'template-parts/episode', 'card', $card_args );
		} else {
			get_template_part( 'template-parts/anime', 'card' );
		}
	}
	$cards = ob_get_clean();
	wp_reset_postdata();

	wp_send_json_success( array( 'cards' => $cards, 'count' => absint( $query->post_count ) ) );
}

/**
 * Receives a rate-limited source issue report and emails the configured address.
 *
 * @return void
 */
function nva_ajax_report_source() {
	check_ajax_referer( 'nva_frontend', 'nonce' );
	$episode_id = isset( $_POST['episode_id'] ) ? absint( $_POST['episode_id'] ) : 0;
	$source     = isset( $_POST['source'] ) && is_string( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
	$message    = isset( $_POST['message'] ) && is_string( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	$source_len = function_exists( 'mb_strlen' ) ? mb_strlen( $source, 'UTF-8' ) : strlen( $source );
	$message_len = function_exists( 'mb_strlen' ) ? mb_strlen( $message, 'UTF-8' ) : strlen( $message );

	if (
		'nva_episode' !== get_post_type( $episode_id ) ||
		'publish' !== get_post_status( $episode_id ) ||
		nva_password_protected_post_id( $episode_id ) ||
		! $source ||
		$source_len > 160 ||
		$message_len < 5 ||
		$message_len > 1000
	) {
		wp_send_json_error( array( 'message' => __( 'Lütfen kaynak ve hata açıklamasını kontrol edin.', 'namevt-anime' ) ), 400 );
	}

	$allowed_labels = array();
	if ( function_exists( 'nva_core_get_sources' ) && function_exists( 'nva_core_get_source_markup' ) ) {
		foreach ( nva_core_get_sources( $episode_id ) as $stored_source ) {
			if ( nva_core_get_source_markup( $stored_source ) ) {
				$allowed_labels[] = nva_public_source_label( $stored_source['label'] ?? '' );
			}
		}
	}
	if ( ! in_array( $source, $allowed_labels, true ) ) {
		wp_send_json_error( array( 'message' => __( 'Lütfen kaynak ve hata açıklamasını kontrol edin.', 'namevt-anime' ) ), 400 );
	}

	$global_key  = nva_ajax_rate_limit_key( 'report_ip' );
	$episode_key = nva_ajax_rate_limit_key( 'report_episode', (string) $episode_id );
	if ( nva_ajax_increment_rate_limit( $episode_key, HOUR_IN_SECONDS, 1 ) > 1 ) {
		wp_send_json_error( array( 'message' => __( 'Bu bölüm için yakın zamanda bildirim gönderdiniz.', 'namevt-anime' ) ), 429 );
	}
	if ( nva_ajax_increment_rate_limit( $global_key, HOUR_IN_SECONDS, 5 ) > 5 ) {
		nva_ajax_release_rate_limit_slot( $episode_key );
		header( 'Retry-After: 3600' );
		wp_send_json_error( array( 'message' => __( 'Yakın zamanda çok sayıda bildirim gönderdiniz. Lütfen daha sonra yeniden deneyin.', 'namevt-anime' ) ), 429 );
	}

	$recipient = sanitize_email( get_option( 'nva_core_report_email', get_option( 'admin_email' ) ) );
	$subject   = sprintf( __( '[Namevt Anime] Kaynak hatası: %s', 'namevt-anime' ), get_the_title( $episode_id ) );
	$body      = sprintf(
		"%s\n%s\n%s\n%s",
		sprintf( __( 'Bölüm: %s', 'namevt-anime' ), get_permalink( $episode_id ) ),
		sprintf( __( 'Kaynak: %s', 'namevt-anime' ), $source ),
		sprintf( __( 'Açıklama: %s', 'namevt-anime' ), $message ),
		sprintf( __( 'Kullanıcı: %s', 'namevt-anime' ), is_user_logged_in() ? get_current_user_id() : __( 'Misafir', 'namevt-anime' ) )
	);

	$sent = $recipient ? wp_mail( $recipient, $subject, $body ) : false;
	if ( ! $sent ) {
		nva_ajax_release_rate_limit_slot( $episode_key );
		nva_ajax_release_rate_limit_slot( $global_key );
		wp_send_json_error( array( 'message' => __( 'Bildirim şu anda gönderilemedi.', 'namevt-anime' ) ), 500 );
	}

	wp_send_json_success( array( 'message' => __( 'Kaynak hatası yönetime iletildi. Teşekkürler.', 'namevt-anime' ) ) );
}

/**
 * Counts one public view per browser/network fingerprint per hour.
 *
 * @return void
 */
function nva_ajax_count_view() {
	check_ajax_referer( 'nva_frontend', 'nonce' );
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! in_array( get_post_type( $post_id ), array( 'nva_anime', 'nva_episode' ), true ) || 'publish' !== get_post_status( $post_id ) || nva_password_protected_post_id( $post_id ) ) {
		wp_send_json_error( array(), 400 );
	}

	$fingerprint = is_user_logged_in()
		? 'user:' . get_current_user_id()
		: 'ip:' . sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
	$key         = 'nva_view_' . substr( wp_hash( $fingerprint . '|' . $post_id ), 0, 32 );
	if ( 1 === nva_ajax_increment_rate_limit( $key, HOUR_IN_SECONDS, 1 ) ) {
		nva_ajax_increment_post_meta_counter( $post_id, '_nva_views' );
	}
	wp_send_json_success();
}

/**
 * Outputs accessible archive pagination.
 *
 * @param WP_Query $query   Anime query.
 * @param array    $request Current request map.
 * @return void
 */
function nva_render_archive_pagination( $query, $request = array() ) {
	if ( $query->max_num_pages < 2 ) {
		return;
	}

	$args = array();
	foreach ( array( 's', 'nva_genre', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform', 'orderby' ) as $key ) {
		if ( ! empty( $request[ $key ] ) ) {
			$args[ $key ] = sanitize_text_field( wp_unslash( $request[ $key ] ) );
		}
	}

	$current = isset( $request['paged'] ) ? max( 1, absint( $request['paged'] ) ) : max( 1, get_query_var( 'paged' ) );
	$base    = trailingslashit( get_post_type_archive_link( 'nva_anime' ) ) . '%_%';
	$links   = paginate_links(
		array(
			'base'      => $base,
			'format'    => 'sayfa/%#%/',
			'current'   => $current,
			'total'     => absint( $query->max_num_pages ),
			'mid_size'  => 2,
			'prev_text' => nva_icon( 'chevron-l' ) . '<span class="screen-reader-text">' . esc_html__( 'Önceki sayfa', 'namevt-anime' ) . '</span>',
			'next_text' => nva_icon( 'chevron-r' ) . '<span class="screen-reader-text">' . esc_html__( 'Sonraki sayfa', 'namevt-anime' ) . '</span>',
			'add_args'  => $args,
			'type'      => 'list',
		)
	);
	if ( $links ) {
		echo '<nav class="nva-pagination" aria-label="' . esc_attr__( 'Anime sayfaları', 'namevt-anime' ) . '">' . wp_kses_post( $links ) . '</nav>';
	}
}
