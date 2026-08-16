<?php
/**
 * Canonical episode permalinks and legacy URL compatibility.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds and resolves anime/season-aware episode URLs.
 */
final class NVA_Core_Permalinks {
	const REWRITE_SCHEMA_OPTION = 'nva_core_episode_rewrite_schema';
	const REWRITE_SCHEMA         = '1.4.2-episode-routes-v2';

	/** @var bool Whether WordPress hooks were registered in this request. */
	private static $initialized = false;

	/** @var array<string,array<string,int>> Published episode-number counts by season. */
	private static $season_number_counts = array();

	/** @var array<string,int> Unique published season IDs by anime and season number. */
	private static $season_route_ids = array();

	/** @var array<string,int> Unique published anime IDs by slug. */
	private static $anime_route_ids = array();

	/** @var array<string,int> Canonical route resolution cache. */
	private static $route_cache = array();

	/** @var bool Whether the current hierarchical request failed closed. */
	private static $invalid_route = false;

	/**
	 * Registers permalink hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( self::$initialized ) {
			return;
		}

		self::$initialized = true;
		add_action( 'init', array( __CLASS__, 'register_rewrite_rules' ), 20 );
		add_filter( 'nva_episode_canonical_rewrite_rules', array( __CLASS__, 'repair_attachment_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'resolve_episode_query' ), 1 );
		add_filter( 'post_type_link', array( __CLASS__, 'filter_episode_link' ), 10, 4 );
		add_filter( 'url_to_postid', array( __CLASS__, 'filter_url_to_postid' ) );
		add_filter( 'redirect_canonical', array( __CLASS__, 'protect_invalid_route' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_legacy_episode' ), 5 );
		add_action( 'wp_loaded', array( __CLASS__, 'maybe_flush_rewrite_rules' ), 20 );

		foreach ( array( 'save_post_nva_anime', 'save_post_nva_season', 'save_post_nva_episode', 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'reset_request_cache' ), 10, 0 );
		}
		add_action( 'switch_blog', array( __CLASS__, 'reset_request_state' ), 10, 0 );
	}

	/**
	 * Registers the hierarchical permastruct while retaining the flat CPT rule.
	 *
	 * @return void
	 */
	public static function register_rewrite_rules() {
		add_rewrite_tag( '%nva_episode_anime%', '([^/]+)', 'nva_episode_route=1&nva_episode_anime=' );
		add_rewrite_tag( '%nva_episode_season%', '([1-9][0-9]*)', 'nva_episode_season=' );
		add_permastruct(
			'nva_episode_canonical',
			'izle/%nva_episode_anime%/sezon-%nva_episode_season%/bolum-%nva_episode%',
			array(
				'with_front'  => false,
				'ep_mask'     => EP_PERMALINK,
				'paged'       => true,
				'feed'        => true,
				'forcomments' => true,
				'walk_dirs'   => false,
				'endpoints'   => true,
			)
		);
	}

	/**
	 * Restores the parent route captures WordPress removes from attachment rules.
	 *
	 * @param array<string,string> $rules Generated permastruct rules.
	 * @return array<string,string>
	 */
	public static function repair_attachment_rewrite_rules( $rules ) {
		global $wp_rewrite;
		if ( ! is_array( $rules ) || ! $wp_rewrite instanceof WP_Rewrite ) {
			return $rules;
		}

		$old_prefix = 'izle/[^/]+/sezon-[1-9][0-9]*/bolum-[^/]+/';
		$new_prefix = 'izle/([^/]+)/sezon-([1-9][0-9]*)/bolum-([^/]+)/';
		$query_head = $wp_rewrite->index . '?attachment=';
		$repaired   = array();

		foreach ( $rules as $regex => $query ) {
			if ( 0 === strpos( $regex, $old_prefix ) && 0 === strpos( $query, $query_head ) ) {
				$regex = $new_prefix . substr( $regex, strlen( $old_prefix ) );
				$query = preg_replace_callback(
					'/\$matches\[([0-9]+)\]/',
					static function ( $match ) {
						return '$matches[' . ( (int) $match[1] + 3 ) . ']';
					},
					$query
				);
				$query = $wp_rewrite->index . '?nva_episode_route=1&nva_episode_anime=$matches[1]&nva_episode_season=$matches[2]&nva_episode=$matches[3]&' . substr( $query, strlen( $wp_rewrite->index ) + 1 );
			}
			$repaired[ $regex ] = $query;
		}

		return $repaired;
	}

	/**
	 * Makes the custom route selectors available to WordPress.
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = 'nva_episode_route';
		$vars[] = 'nva_episode_anime';
		$vars[] = 'nva_episode_season';
		return array_values( array_unique( $vars ) );
	}

	/**
	 * Replaces the flat episode permalink when every relationship is valid.
	 *
	 * @param string  $post_link Flat WordPress permalink.
	 * @param WP_Post $post      Episode candidate.
	 * @param bool    $leavename Whether the post name should remain tokenized.
	 * @param bool    $sample    Whether this is an admin sample permalink.
	 * @return string
	 */
	public static function filter_episode_link( $post_link, $post, $leavename, $sample ) {
		unset( $leavename, $sample );

		if ( ! $post instanceof WP_Post || 'nva_episode' !== $post->post_type || 'publish' !== $post->post_status || ! self::using_pretty_permalinks() ) {
			return $post_link;
		}

		$route = self::get_episode_route( $post, true );
		if ( ! $route ) {
			return $post_link;
		}

		$path = sprintf(
			'izle/%1$s/sezon-%2$d/bolum-%3$s',
			$route['anime_slug'],
			$route['season_number'],
			$route['episode_number']
		);

		return home_url( user_trailingslashit( $path, 'single' ) );
	}

	/**
	 * Resolves a matched hierarchical request to one exact episode.
	 *
	 * @param WP_Query $query Query being prepared.
	 * @return void
	 */
	public static function resolve_episode_query( $query ) {
		if ( ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		$route_vars = self::matched_route_vars();
		if ( ! $route_vars ) {
			if ( '1' === (string) $query->get( 'nva_episode_route' ) ) {
				self::force_not_found( $query );
			}
			return;
		}

		foreach ( $route_vars as $key => $value ) {
			$query->set( $key, $value );
		}
		foreach ( array( 'p', 'page_id', 'name', 'post_type', 'attachment_id' ) as $selector ) {
			$query->set( $selector, '' );
		}
		if ( ! isset( $route_vars['attachment'] ) ) {
			$query->set( 'attachment', '' );
		}

		$anime_slug     = $route_vars['nva_episode_anime'];
		$season_number  = $route_vars['nva_episode_season'];
		$episode_number = $route_vars['nva_episode'];
		$episode_id    = self::resolve_episode_id( $anime_slug, $season_number, $episode_number );
		if ( ! $episode_id ) {
			self::force_not_found( $query );
			return;
		}

		$attachment_slug = isset( $route_vars['attachment'] ) ? $route_vars['attachment'] : '';
		if ( is_scalar( $attachment_slug ) && '' !== (string) $attachment_slug ) {
			$attachment_id = self::resolve_attachment_id( $episode_id, (string) $attachment_slug );
			if ( ! $attachment_id ) {
				self::force_not_found( $query );
				return;
			}

			$query->set( 'attachment_id', $attachment_id );
			$query->set( 'p', $attachment_id );
			$query->set( 'post_type', 'attachment' );
			$query->set( 'name', '' );
			$query->set( 'nva_episode', '' );
			return;
		}

		$query->set( 'p', $episode_id );
		$query->set( 'post_type', 'nva_episode' );
		$query->set( 'name', '' );
		$query->set( 'nva_episode', '' );
	}

	/** Returns the authoritative route variables captured by WordPress rewrite. */
	private static function matched_route_vars() {
		global $wp;
		if ( ! $wp instanceof WP || 0 !== strpos( (string) $wp->matched_rule, 'izle/' ) ) {
			return array();
		}

		$route_vars = array();
		wp_parse_str( (string) $wp->matched_query, $route_vars );
		foreach ( array( 'nva_episode_route', 'nva_episode_anime', 'nva_episode_season', 'nva_episode' ) as $required ) {
			if ( ! isset( $route_vars[ $required ] ) || ! is_scalar( $route_vars[ $required ] ) ) {
				return array();
			}
		}
		if ( '1' !== (string) $route_vars['nva_episode_route'] ) {
			return array();
		}

		return $route_vars;
	}

	/** Resolves one exact inherited attachment below its real episode parent. */
	private static function resolve_attachment_id( $episode_id, $attachment_slug ) {
		$attachment_slug = sanitize_title( $attachment_slug );
		if ( ! $attachment_slug ) {
			return 0;
		}

		$attachment_ids = get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'post_parent'      => absint( $episode_id ),
				'name'             => $attachment_slug,
				'fields'           => 'ids',
				'posts_per_page'   => 2,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);

		return 1 === count( $attachment_ids ) ? absint( $attachment_ids[0] ) : 0;
	}

	/**
	 * Lets WordPress oEmbed resolve exact same-site canonical episode URLs.
	 *
	 * @param string $url URL passed to url_to_postid().
	 * @return string
	 */
	public static function filter_url_to_postid( $url ) {
		$episode_id = self::resolve_episode_url( $url );
		return $episode_id ? add_query_arg( 'p', $episode_id, home_url( '/' ) ) : $url;
	}

	/**
	 * Resolves an exact same-site canonical episode URL.
	 *
	 * @param string $url Candidate canonical URL.
	 * @return int
	 */
	public static function resolve_episode_url( $url ) {
		$relative = self::relative_home_path( $url );
		if ( false === $relative || ! preg_match( '#^izle/([^/]+)/sezon-([1-9][0-9]*)/bolum-([0-9]+(?:\.[0-9]{1,2})?)/?$#u', $relative, $matches ) ) {
			return 0;
		}

		$episode_id = self::resolve_episode_id( $matches[1], $matches[2], $matches[3] );
		if ( ! $episode_id ) {
			return 0;
		}

		$canonical = get_permalink( $episode_id );
		return $canonical && self::same_url_path( $url, $canonical ) ? $episode_id : 0;
	}

	/**
	 * Converts an anime/season/episode tuple to one published episode ID.
	 *
	 * @param mixed $anime_slug    Anime slug.
	 * @param mixed $season_number Positive season number.
	 * @param mixed $episode_number Episode number.
	 * @return int
	 */
	public static function resolve_episode_id( $anime_slug, $season_number, $episode_number ) {
		if ( ! is_scalar( $anime_slug ) || ! is_scalar( $season_number ) || ! is_scalar( $episode_number ) ) {
			return 0;
		}

		$anime_slug      = (string) $anime_slug;
		$season_string   = (string) $season_number;
		$season_value    = absint( $season_string );
		$episode_string  = (string) $episode_number;
		if (
			'' === $anime_slug || strlen( $anime_slug ) > 200 || preg_match( '/[\\\\\x00-\x1F\x7F]/', $anime_slug ) ||
			! preg_match( '/^[1-9][0-9]*$/', $season_string ) || 0 === $season_value || (string) $season_value !== $season_string ||
			! preg_match( '/^[0-9]+(?:\.[0-9]{1,2})?$/', $episode_string ) ||
			$episode_string !== NVA_Core_Content::sanitize_episode_number( $episode_string )
		) {
			return 0;
		}

		$cache_key = get_current_blog_id() . '|' . $anime_slug . '|' . $season_string . '|' . $episode_string;
		if ( array_key_exists( $cache_key, self::$route_cache ) ) {
			return self::$route_cache[ $cache_key ];
		}
		self::$route_cache[ $cache_key ] = 0;

		$anime_id = self::published_anime_id( $anime_slug );
		$anime    = $anime_id ? get_post( $anime_id ) : null;
		if ( ! $anime instanceof WP_Post || ! self::same_slug_segment( $anime_slug, (string) $anime->post_name ) ) {
			return 0;
		}

		$season_id = self::published_season_id( $anime_id, $season_value );
		if ( ! $season_id ) {
			return 0;
		}

		$episode_ids = get_posts(
			array(
				'post_type'        => 'nva_episode',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'posts_per_page'   => 2,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => array(
					'relation' => 'AND',
					array( 'key' => '_nva_anime_id', 'value' => absint( $anime->ID ), 'compare' => '=', 'type' => 'NUMERIC' ),
					array( 'key' => '_nva_season_id', 'value' => $season_id, 'compare' => '=', 'type' => 'NUMERIC' ),
					array( 'key' => '_nva_episode_number', 'value' => $episode_string, 'compare' => '=', 'type' => 'CHAR' ),
				),
			)
		);
		if ( 1 !== count( $episode_ids ) ) {
			return 0;
		}

		$episode = get_post( absint( $episode_ids[0] ) );
		$route   = self::get_episode_route( $episode, false );
		if (
			! $route ||
			$route['anime_slug'] !== $anime->post_name ||
			$route['season_number'] !== $season_value ||
			$route['episode_number'] !== $episode_string
		) {
			return 0;
		}

		self::$route_cache[ $cache_key ] = absint( $episode->ID );
		return self::$route_cache[ $cache_key ];
	}

	/**
	 * Returns the canonical route data for one coherent published episode.
	 *
	 * @param WP_Post|int $episode     Episode object or ID.
	 * @param bool        $check_unique Whether the tuple must be unique.
	 * @return array<string,mixed>|array{}
	 */
	private static function get_episode_route( $episode, $check_unique ) {
		$episode = get_post( $episode );
		if ( ! $episode instanceof WP_Post || 'nva_episode' !== $episode->post_type || 'publish' !== $episode->post_status ) {
			return array();
		}

		foreach ( array( '_nva_anime_id', '_nva_season_id', '_nva_episode_number' ) as $meta_key ) {
			if ( ! metadata_exists( 'post', $episode->ID, $meta_key ) ) {
				return array();
			}
		}

		$anime_id      = absint( get_post_meta( $episode->ID, '_nva_anime_id', true ) );
		$season_id     = absint( get_post_meta( $episode->ID, '_nva_season_id', true ) );
		$episode_number = (string) get_post_meta( $episode->ID, '_nva_episode_number', true );
		$anime         = get_post( $anime_id );
		$season        = get_post( $season_id );
		if (
			! $anime instanceof WP_Post || 'nva_anime' !== $anime->post_type || 'publish' !== $anime->post_status || '' === (string) $anime->post_name ||
			! $season instanceof WP_Post || 'nva_season' !== $season->post_type || 'publish' !== $season->post_status ||
			! metadata_exists( 'post', $season_id, '_nva_anime_id' ) ||
			! metadata_exists( 'post', $season_id, '_nva_season_number' )
		) {
			return array();
		}

		$season_anime_id = absint( get_post_meta( $season_id, '_nva_anime_id', true ) );
		$season_number   = absint( get_post_meta( $season_id, '_nva_season_number', true ) );
		if (
			! $anime_id || $anime_id !== $season_anime_id || ! $season_number ||
			'' === $episode_number || $episode_number !== NVA_Core_Content::sanitize_episode_number( $episode_number )
		) {
			return array();
		}

		if ( $check_unique ) {
			if (
				$anime_id !== self::published_anime_id( (string) $anime->post_name ) ||
				$season_id !== self::published_season_id( $anime_id, $season_number ) ||
				1 !== self::episode_number_count( $anime_id, $season_id, $episode_number )
			) {
				return array();
			}
		}

		return array(
			'anime_id'       => $anime_id,
			'anime_slug'     => (string) $anime->post_name,
			'season_id'      => $season_id,
			'season_number'  => $season_number,
			'episode_number' => $episode_number,
		);
	}

	/** Counts one episode number within a published anime season. */
	private static function episode_number_count( $anime_id, $season_id, $episode_number ) {
		$cache_key = get_current_blog_id() . '|' . absint( $anime_id ) . '|' . absint( $season_id );
		if ( ! isset( self::$season_number_counts[ $cache_key ] ) ) {
			self::$season_number_counts[ $cache_key ] = array();
			$episode_ids = get_posts(
				array(
					'post_type'        => 'nva_episode',
					'post_status'      => 'publish',
					'fields'           => 'ids',
					'posts_per_page'   => -1,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'no_found_rows'    => true,
					'suppress_filters' => true,
					'meta_query'       => array(
						'relation' => 'AND',
						array( 'key' => '_nva_anime_id', 'value' => absint( $anime_id ), 'compare' => '=', 'type' => 'NUMERIC' ),
						array( 'key' => '_nva_season_id', 'value' => absint( $season_id ), 'compare' => '=', 'type' => 'NUMERIC' ),
					),
				)
			);
			foreach ( $episode_ids as $episode_id ) {
				$number = (string) get_post_meta( $episode_id, '_nva_episode_number', true );
				if ( '' !== $number && $number === NVA_Core_Content::sanitize_episode_number( $number ) ) {
					self::$season_number_counts[ $cache_key ][ $number ] = isset( self::$season_number_counts[ $cache_key ][ $number ] ) ? self::$season_number_counts[ $cache_key ][ $number ] + 1 : 1;
				}
			}
		}

		return absint( self::$season_number_counts[ $cache_key ][ $episode_number ] ?? 0 );
	}

	/** Returns one published anime ID only when its exact slug is unambiguous. */
	private static function published_anime_id( $anime_slug ) {
		$cache_key = get_current_blog_id() . '|' . $anime_slug;
		if ( array_key_exists( $cache_key, self::$anime_route_ids ) ) {
			return self::$anime_route_ids[ $cache_key ];
		}

		$anime_ids = get_posts(
			array(
				'post_type'        => 'nva_anime',
				'post_status'      => 'publish',
				'name'             => $anime_slug,
				'fields'           => 'ids',
				'posts_per_page'   => 2,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		self::$anime_route_ids[ $cache_key ] = 1 === count( $anime_ids ) ? absint( $anime_ids[0] ) : 0;
		return self::$anime_route_ids[ $cache_key ];
	}

	/** Returns one published season ID only when its anime/number tuple is unique. */
	private static function published_season_id( $anime_id, $season_number ) {
		$cache_key = get_current_blog_id() . '|' . absint( $anime_id ) . '|' . absint( $season_number );
		if ( array_key_exists( $cache_key, self::$season_route_ids ) ) {
			return self::$season_route_ids[ $cache_key ];
		}

		$season_ids = get_posts(
			array(
				'post_type'        => 'nva_season',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'posts_per_page'   => 2,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => array(
					'relation' => 'AND',
					array(
						'key'     => '_nva_anime_id',
						'value'   => absint( $anime_id ),
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => '_nva_season_number',
						'value'   => absint( $season_number ),
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		self::$season_route_ids[ $cache_key ] = 1 === count( $season_ids ) ? absint( $season_ids[0] ) : 0;
		return self::$season_route_ids[ $cache_key ];
	}

	/** Forces an invalid/spoofed hierarchical route to return no content. */
	private static function force_not_found( $query ) {
		self::$invalid_route = true;
		$query->set( 'p', 0 );
		$query->set( 'post_type', 'nva_episode' );
		$query->set( 'name', 'nva-invalid-episode-route' );
		$query->set( 'nva_episode', '' );
		$query->set( 'post__in', array( 0 ) );
	}

	/** Prevents WordPress from guessing another post for an invalid route. */
	public static function protect_invalid_route( $redirect_url, $requested_url ) {
		unset( $requested_url );
		return self::$invalid_route ? false : $redirect_url;
	}

	/** Redirects an exact old flat episode URL to its hierarchical canonical URL. */
	public static function redirect_legacy_episode() {
		if ( ! is_singular( 'nva_episode' ) || is_preview() ) {
			return;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$target      = self::legacy_redirect_target( $post, $request_uri );
		if ( $target ) {
			wp_safe_redirect( $target, 301, 'Namevt Anime Core' );
			exit;
		}
	}

	/** Returns a new canonical target only for the exact old flat path. */
	public static function legacy_redirect_target( $episode, $request_uri ) {
		$episode = get_post( $episode );
		if ( ! $episode instanceof WP_Post || 'nva_episode' !== $episode->post_type || '' === (string) $episode->post_name ) {
			return '';
		}

		$canonical = get_permalink( $episode );
		$legacy    = home_url( user_trailingslashit( 'izle/' . $episode->post_name, 'single' ) );
		if ( ! $canonical || self::same_url_path( $canonical, $legacy ) ) {
			return '';
		}

		$request_path = is_string( $request_uri ) ? wp_parse_url( $request_uri, PHP_URL_PATH ) : '';
		$legacy_path  = wp_parse_url( $legacy, PHP_URL_PATH );
		if ( ! is_string( $request_path ) || ! is_string( $legacy_path ) ) {
			return '';
		}

		$request_path = untrailingslashit( rawurldecode( $request_path ) );
		$legacy_path  = untrailingslashit( rawurldecode( $legacy_path ) );
		if ( $request_path === $legacy_path ) {
			return $canonical;
		}
		if ( 0 !== strpos( $request_path, $legacy_path . '/' ) ) {
			return '';
		}

		$suffix = substr( $request_path, strlen( $legacy_path ) + 1 );
		if ( ! preg_match( '#^(?:embed|trackback|comment-page-[1-9][0-9]*|page/[1-9][0-9]*|[1-9][0-9]*|feed(?:/(?:feed|rdf|rss|rss2|atom))?|feed|rdf|rss|rss2|atom)$#', $suffix ) ) {
			return '';
		}

		return trailingslashit( $canonical ) . trailingslashit( $suffix );
	}

	/** Performs a one-time rewrite refresh after an in-place plugin upgrade. */
	public static function maybe_flush_rewrite_rules() {
		if ( self::REWRITE_SCHEMA === (string) get_option( self::REWRITE_SCHEMA_OPTION, '' ) ) {
			return;
		}

		self::register_rewrite_rules();
		flush_rewrite_rules( false );
		self::mark_rewrite_rules_current();
	}

	/** Marks the installed rewrite schema after activation or upgrade. */
	public static function mark_rewrite_rules_current() {
		update_option( self::REWRITE_SCHEMA_OPTION, self::REWRITE_SCHEMA, false );
	}

	/** Clears request-local route and uniqueness caches after content writes. */
	public static function reset_request_cache() {
		self::$season_number_counts = array();
		self::$season_route_ids     = array();
		self::$anime_route_ids      = array();
		self::$route_cache          = array();
	}

	/** Clears blog-scoped caches and redirect state after switch_to_blog(). */
	public static function reset_request_state() {
		self::reset_request_cache();
		self::$invalid_route = false;
	}

	/** Whether the site currently uses pretty permalinks. */
	private static function using_pretty_permalinks() {
		global $wp_rewrite;
		return $wp_rewrite instanceof WP_Rewrite && $wp_rewrite->using_permalinks();
	}

	/**
	 * Whether an absolute HTTP(S) URL has the same origin as WordPress home.
	 *
	 * Explicit default ports are equivalent to their omitted forms (for example,
	 * https://example.com:443 and https://example.com). User-info is rejected so
	 * callers can safely use this as the common origin gate for local URL lookup.
	 *
	 * @param string $url Candidate absolute URL.
	 * @return bool
	 */
	public static function is_same_origin_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}

		return self::same_origin_parts( wp_parse_url( $url ), wp_parse_url( home_url( '/' ) ) );
	}

	/** Returns a same-site path relative to the WordPress home directory. */
	private static function relative_home_path( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}

		$target = wp_parse_url( $url );
		$home   = wp_parse_url( home_url( '/' ) );
		if ( ! self::same_origin_parts( $target, $home ) ) {
			return false;
		}

		$target_path = trim( rawurldecode( (string) ( $target['path'] ?? '/' ) ), '/' );
		$home_path   = trim( rawurldecode( (string) ( $home['path'] ?? '/' ) ), '/' );
		if ( $home_path ) {
			if ( $target_path === $home_path ) {
				return '';
			}
			if ( 0 !== strpos( $target_path, $home_path . '/' ) ) {
				return false;
			}
			$target_path = substr( $target_path, strlen( $home_path ) + 1 );
		}

		return $target_path;
	}

	/** Compares parsed URL origins using their effective HTTP(S) ports. */
	private static function same_origin_parts( $target, $home ) {
		$target_scheme = is_array( $target ) ? strtolower( (string) ( $target['scheme'] ?? '' ) ) : '';
		$home_scheme   = is_array( $home ) ? strtolower( (string) ( $home['scheme'] ?? '' ) ) : '';

		return
			is_array( $target ) && is_array( $home ) &&
			! empty( $target['host'] ) && ! empty( $home['host'] ) &&
			0 === strcasecmp( (string) $target['host'], (string) $home['host'] ) &&
			in_array( $target_scheme, array( 'http', 'https' ), true ) &&
			$target_scheme === $home_scheme &&
			self::effective_port( $target ) === self::effective_port( $home ) &&
			empty( $target['user'] ) && empty( $target['pass'] );
	}

	/** Returns an explicit or scheme-default HTTP port. */
	private static function effective_port( $parts ) {
		if ( isset( $parts['port'] ) ) {
			return absint( $parts['port'] );
		}
		return 'https' === strtolower( (string) ( $parts['scheme'] ?? '' ) ) ? 443 : 80;
	}

	/** Compares one captured URL segment with WordPress' stored encoded slug. */
	private static function same_slug_segment( $captured, $stored ) {
		return rawurldecode( (string) $captured ) === rawurldecode( (string) $stored );
	}

	/** Compares two same-site URL paths while ignoring trailing slashes. */
	private static function same_url_path( $left, $right ) {
		$left_path  = self::relative_home_path( $left );
		$right_path = self::relative_home_path( $right );
		return false !== $left_path && false !== $right_path && untrailingslashit( $left_path ) === untrailingslashit( $right_path );
	}
}
