<?php
/**
 * Content types, taxonomies and public data helpers.
 *
 * @package NamevtAnimeCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers portable anime content models.
 */
final class NVA_Core_Content {
	/** @var int[]|null Password/non-public-parent candidates for this request. */
	private static $password_candidate_cache = null;

	/** @var array<string,array<int,bool>> Server-side inherited REST grants. */
	private static $rest_parent_password_grants = array();

	/** @var array<string,int> Request-local local-upload URL resolution cache. */
	private static $local_attachment_url_cache = array();

	/**
	 * Hooks content registration.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_content_types' ) );
		add_action( 'init', array( __CLASS__, 'register_meta' ), 20 );
		add_action( 'pre_get_posts', array( __CLASS__, 'order_linked_content' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'exclude_password_frontend_items' ), 20 );
		add_action( 'pre_get_comments', array( __CLASS__, 'exclude_password_frontend_comments' ), 20 );
		add_filter( 'comments_open', array( __CLASS__, 'protect_password_comments_open' ), 20, 2 );
		add_filter( 'pings_open', array( __CLASS__, 'protect_password_comments_open' ), 20, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'block_nonpublic_parent_singular' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'block_password_embed' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'block_password_attachment_page' ), 0 );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'use_relationship_editor' ), 10, 2 );
		foreach ( array( 'nva_anime', 'nva_season', 'nva_episode' ) as $post_type ) {
			add_filter( 'rest_prepare_' . $post_type, array( __CLASS__, 'protect_password_rest_response' ), 10, 3 );
			add_filter( 'rest_' . $post_type . '_query', array( __CLASS__, 'exclude_password_rest_items' ), 10, 2 );
		}
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'block_password_rest_item' ), 10, 3 );
		add_filter( 'rest_post_search_query', array( __CLASS__, 'exclude_password_rest_search' ), 10, 2 );
		add_filter( 'rest_comment_query', array( __CLASS__, 'exclude_password_rest_comments' ), 10, 2 );
		add_filter( 'rest_attachment_query', array( __CLASS__, 'exclude_password_rest_media' ), 10, 2 );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'exclude_password_sitemap_items' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'exclude_private_taxonomy_sitemaps' ) );
		add_filter( 'oembed_response_data', array( __CLASS__, 'protect_password_oembed_data' ), PHP_INT_MAX, 4 );
		add_action( 'save_post', array( __CLASS__, 'reset_password_visibility_cache' ) );
		add_action( 'added_post_meta', array( __CLASS__, 'reset_password_visibility_cache' ) );
		add_action( 'updated_post_meta', array( __CLASS__, 'reset_password_visibility_cache' ) );
		add_action( 'deleted_post_meta', array( __CLASS__, 'reset_password_visibility_cache' ) );
	}

	/** Clears request-local visibility state after content or relationship writes. */
	public static function reset_password_visibility_cache() {
		self::$password_candidate_cache = null;
		self::$local_attachment_url_cache = array();
	}

	/**
	 * Keeps relationship and repeatable source fields consistently visible.
	 *
	 * The post types remain REST-enabled; only their editing experience uses
	 * WordPress' mature meta-box layout.
	 *
	 * @param bool   $use_block_editor Whether the block editor would be used.
	 * @param string $post_type       Current post type.
	 * @return bool
	 */
	public static function use_relationship_editor( $use_block_editor, $post_type ) {
		if ( in_array( $post_type, array( 'nva_anime', 'nva_season', 'nva_episode' ), true ) ) {
			return false;
		}

		return $use_block_editor;
	}

	/**
	 * Registers post types and taxonomies.
	 *
	 * @return void
	 */
	public static function register_content_types() {
		register_post_type(
			'nva_anime',
			array(
				'labels'             => self::labels( __( 'Anime', 'namevt-anime-core' ), __( 'Animeler', 'namevt-anime-core' ) ),
				'public'             => true,
				'has_archive'        => 'animeler',
				'rewrite'            => array( 'slug' => 'anime', 'with_front' => false ),
				'menu_icon'          => 'dashicons-video-alt3',
				'menu_position'      => 20,
				'show_in_rest'       => true,
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'comments', 'author', 'revisions', 'custom-fields' ),
				'taxonomies'         => array( 'nva_genre', 'nva_studio', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform' ),
				'publicly_queryable' => true,
				'show_in_nav_menus'  => true,
				'map_meta_cap'       => true,
			)
		);

		register_post_type(
			'nva_season',
			array(
				'labels'             => self::labels( __( 'Sezon', 'namevt-anime-core' ), __( 'Sezonlar', 'namevt-anime-core' ) ),
				'public'             => true,
				'has_archive'        => false,
				'rewrite'            => false,
				'query_var'          => false,
				'menu_icon'          => 'dashicons-playlist-video',
				'menu_position'      => 21,
				'show_in_rest'       => true,
				'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields' ),
				'publicly_queryable' => false,
				'exclude_from_search' => true,
				'map_meta_cap'       => true,
			)
		);

		register_post_type(
			'nva_episode',
			array(
				'labels'             => self::labels( __( 'Bölüm', 'namevt-anime-core' ), __( 'Bölümler', 'namevt-anime-core' ) ),
				'public'             => true,
				'has_archive'        => false,
				'rewrite'            => array( 'slug' => 'izle', 'with_front' => false ),
				'menu_icon'          => 'dashicons-controls-play',
				'menu_position'      => 22,
				'show_in_rest'       => true,
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'comments', 'author', 'revisions', 'custom-fields' ),
				'publicly_queryable' => true,
				'map_meta_cap'       => true,
			)
		);

		$taxonomies = array(
			'nva_genre'    => array( __( 'Tür', 'namevt-anime-core' ), __( 'Türler', 'namevt-anime-core' ), true ),
			'nva_studio'   => array( __( 'Stüdyo', 'namevt-anime-core' ), __( 'Stüdyolar', 'namevt-anime-core' ), false ),
			'nva_year'     => array( __( 'Yapım Yılı', 'namevt-anime-core' ), __( 'Yapım Yılları', 'namevt-anime-core' ), false ),
			'nva_status'   => array( __( 'Yayın Durumu', 'namevt-anime-core' ), __( 'Yayın Durumları', 'namevt-anime-core' ), false ),
			'nva_format'   => array( __( 'İçerik Türü', 'namevt-anime-core' ), __( 'İçerik Türleri', 'namevt-anime-core' ), false ),
			'nva_language' => array( __( 'Dil', 'namevt-anime-core' ), __( 'Diller', 'namevt-anime-core' ), false ),
			'nva_audio'    => array( __( 'Dublaj/Altyazı', 'namevt-anime-core' ), __( 'Dublaj/Altyazı Durumları', 'namevt-anime-core' ), false ),
			'nva_platform' => array( __( 'Platform', 'namevt-anime-core' ), __( 'Platformlar', 'namevt-anime-core' ), false ),
		);

		foreach ( $taxonomies as $taxonomy => $settings ) {
			register_taxonomy(
				$taxonomy,
				array( 'nva_anime' ),
				array(
					'labels'            => self::taxonomy_labels( $settings[0], $settings[1] ),
					'public'            => true,
					'show_in_rest'      => false,
					'show_admin_column' => true,
					'hierarchical'      => (bool) $settings[2],
					'rewrite'           => array( 'slug' => str_replace( 'nva_', 'anime-', $taxonomy ) ),
				)
			);
		}
	}

	/**
	 * Registers protected post meta with strict sanitizers.
	 *
	 * @return void
	 */
	public static function register_meta() {
		$anime_fields = array(
			'_nva_original_title'     => array( 'string', array( __CLASS__, 'sanitize_text' ), '' ),
			'_nva_alternative_titles' => array( 'string', array( __CLASS__, 'sanitize_textarea' ), '' ),
			'_nva_backdrop_id'        => array( 'integer', array( __CLASS__, 'sanitize_image_id' ), 0 ),
			'_nva_episode_card_image_id' => array( 'integer', array( __CLASS__, 'sanitize_image_id' ), 0 ),
			'_nva_trailer_url'        => array( 'string', array( __CLASS__, 'sanitize_url' ), '' ),
			'_nva_start_date'         => array( 'string', array( __CLASS__, 'sanitize_date' ), '' ),
			'_nva_end_date'           => array( 'string', array( __CLASS__, 'sanitize_date' ), '' ),
			'_nva_episode_count'      => array( 'integer', array( __CLASS__, 'sanitize_absint' ), 0 ),
			'_nva_duration'           => array( 'integer', array( __CLASS__, 'sanitize_absint' ), 0 ),
			'_nva_producer'           => array( 'string', array( __CLASS__, 'sanitize_text' ), '' ),
			'_nva_source_type'        => array( 'string', array( __CLASS__, 'sanitize_text' ), '' ),
			'_nva_age_rating'         => array( 'string', array( __CLASS__, 'sanitize_text' ), '' ),
			'_nva_external_score'     => array( 'number', array( __CLASS__, 'sanitize_score' ), 0 ),
			'_nva_views'              => array( 'integer', array( __CLASS__, 'sanitize_absint' ), 0 ),
			'_nva_featured'           => array( 'boolean', array( __CLASS__, 'sanitize_boolean' ), false ),
		);

		$season_fields = array(
			'_nva_anime_id'      => array( 'integer', array( __CLASS__, 'sanitize_anime_relationship' ), 0 ),
			'_nva_season_number' => array( 'integer', array( __CLASS__, 'sanitize_absint' ), 1 ),
			'_nva_season_name'   => array( 'string', array( __CLASS__, 'sanitize_text' ), '' ),
			'_nva_sort_order'    => array( 'integer', array( __CLASS__, 'sanitize_int' ), 0 ),
			'_nva_air_status'    => array( 'string', array( __CLASS__, 'sanitize_text' ), '' ),
		);

		$episode_fields = array(
			'_nva_anime_id'       => array( 'integer', array( __CLASS__, 'sanitize_anime_relationship' ), 0 ),
			'_nva_season_id'      => array( 'integer', array( __CLASS__, 'sanitize_season_relationship' ), 0 ),
			'_nva_episode_number' => array( 'string', array( __CLASS__, 'sanitize_episode_number' ), '' ),
			'_nva_air_date'       => array( 'string', array( __CLASS__, 'sanitize_date' ), '' ),
			'_nva_duration'       => array( 'integer', array( __CLASS__, 'sanitize_absint' ), 0 ),
			'_nva_intro_end'      => array( 'number', array( __CLASS__, 'sanitize_timestamp' ), 0 ),
			'_nva_ending_start'   => array( 'number', array( __CLASS__, 'sanitize_timestamp' ), 0 ),
			'_nva_prev_episode'   => array( 'integer', array( __CLASS__, 'sanitize_episode_relationship' ), 0 ),
			'_nva_next_episode'   => array( 'integer', array( __CLASS__, 'sanitize_episode_relationship' ), 0 ),
			'_nva_views'          => array( 'integer', array( __CLASS__, 'sanitize_absint' ), 0 ),
			'_nva_video_sources'  => array( 'array', array( __CLASS__, 'sanitize_sources' ), array() ),
		);

		self::register_meta_group( 'nva_anime', $anime_fields );
		self::register_meta_group( 'nva_season', $season_fields );
		self::register_meta_group( 'nva_episode', $episode_fields );
	}

	/**
	 * Registers a meta map for one post type.
	 *
	 * @param string $post_type Post type.
	 * @param array  $fields    Field definitions.
	 * @return void
	 */
	private static function register_meta_group( $post_type, $fields ) {
		foreach ( $fields as $key => $config ) {
			$rest_schema = array(
				'type'    => $config[0],
				'context' => array( 'edit' ),
			);
			if ( 'array' === $config[0] ) {
				$rest_schema['items'] = array(
					'type'                 => 'object',
					'additionalProperties' => true,
				);
			}

			$args = array(
				'single'            => true,
				'type'              => $config[0],
				'sanitize_callback' => $config[1],
				'auth_callback'     => array( __CLASS__, 'can_edit_meta' ),
				'default'           => $config[2],
				'show_in_rest'      => array( 'schema' => $rest_schema ),
			);

			register_post_meta( $post_type, $key, $args );
		}
	}

	/**
	 * Applies the theme's effective password boundary to REST representations.
	 *
	 * WordPress understands a post's own password, but an episode or season also
	 * inherits its linked anime's password in NamevtAnime. Public REST responses
	 * therefore need the same boundary so standard fields, artwork and relations
	 * cannot bypass the singular templates. Editors retain the full edit context.
	 *
	 * @param WP_REST_Response $response Prepared response.
	 * @param WP_Post          $post     Current post.
	 * @param WP_REST_Request  $request  Current request.
	 * @return WP_REST_Response
	 */
	public static function protect_password_rest_response( $response, $post, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $response instanceof WP_REST_Response || ! $post instanceof WP_Post ) {
			return $response;
		}

		$nonpublic_parent = self::has_nonpublic_parent_relationship( $post );
		$password_owner   = self::password_owner_post_id( $post );
		if (
			( ! $nonpublic_parent || current_user_can( 'edit_post', $post->ID ) ) &&
			( ! $password_owner || self::rest_password_granted( $password_owner, $post, $request ) )
		) {
			return $response;
		}

		$data = $response->get_data();
		if ( isset( $data['title'] ) && is_array( $data['title'] ) ) {
			$data['title'] = array( 'rendered' => esc_html__( 'Korumalı içerik', 'namevt-anime-core' ) );
		}
		if ( isset( $data['content'] ) && is_array( $data['content'] ) ) {
			$data['content'] = array(
				'rendered'  => '',
				'protected' => true,
			);
		}
		if ( isset( $data['excerpt'] ) && is_array( $data['excerpt'] ) ) {
			$data['excerpt'] = array( 'rendered' => '', 'protected' => true );
		}
		if ( array_key_exists( 'featured_media', $data ) ) {
			$data['featured_media'] = 0;
		}
		if ( array_key_exists( 'author', $data ) ) {
			$data['author'] = 0;
		}
		if ( array_key_exists( 'meta', $data ) ) {
			$data['meta'] = array();
		}
		foreach ( array( 'nva_genre', 'nva_studio', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform' ) as $taxonomy ) {
			if ( array_key_exists( $taxonomy, $data ) ) {
				$data[ $taxonomy ] = array();
			}
		}

		$response->set_data( $data );
		$response->remove_link( 'https://api.w.org/featuredmedia' );
		$response->remove_link( 'https://api.w.org/author' );
		return $response;
	}

	/**
	 * Removes protected objects from REST collections before totals are counted.
	 *
	 * @param array           $args    WP_Query arguments.
	 * @param WP_REST_Request $request Current request.
	 * @return array
	 */
	public static function exclude_password_rest_items( $args, $request ) {
		$hidden_ids = self::hidden_password_post_ids( $request );
		if ( $hidden_ids ) {
			$args = self::exclude_hidden_from_post_args( $args, $hidden_ids );
		}
		return $args;
	}

	/**
	 * Excludes protected catalog children from front-end lists, searches, feeds
	 * and secondary carousel queries while retaining singular password forms.
	 *
	 * @param WP_Query $query Query being prepared.
	 * @return void
	 */
	public static function exclude_password_frontend_items( $query ) {
		if (
			! $query instanceof WP_Query ||
			is_admin() ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			( $query->is_singular() && ! $query->is_feed() )
		) {
			return;
		}

		$post_type = $query->get( 'post_type' );
		$post_types = is_array( $post_type ) ? $post_type : array( $post_type );
		$all_types  = ! $post_type || in_array( 'any', $post_types, true );
		$relevant   = $all_types
			? ( $query->is_search() || $query->is_feed() || $query->is_home() )
			: (bool) array_intersect( array( 'nva_anime', 'nva_season', 'nva_episode', 'attachment' ), $post_types );
		if ( ! $relevant ) {
			return;
		}

		$hidden_ids = self::hidden_password_post_ids();
		if ( $all_types || in_array( 'attachment', $post_types, true ) ) {
			$hidden_ids = array_values( array_unique( array_merge( $hidden_ids, self::hidden_password_attachment_ids() ) ) );
		}
		if ( $hidden_ids ) {
			if ( $query->is_feed() && $query->is_singular() ) {
				$requested_id = absint( $query->get( 'p' ) ?: $query->get( 'page_id' ) ?: $query->get( 'attachment_id' ) );
				if ( ! $requested_id ) {
					$query_post_types = (array) $query->get( 'post_type' );
					foreach ( array_intersect( array( 'nva_anime', 'nva_season', 'nva_episode', 'attachment' ), $query_post_types ) as $query_post_type ) {
						$slug = $query->get( $query_post_type ) ?: $query->get( 'name' );
						$post = is_scalar( $slug ) && '' !== (string) $slug ? get_page_by_path( sanitize_title( $slug ), OBJECT, $query_post_type ) : null;
						if ( $post instanceof WP_Post ) {
							$requested_id = absint( $post->ID );
							break;
						}
					}
				}
				if ( $requested_id && in_array( $requested_id, $hidden_ids, true ) ) {
					// WP_Query ignores post__not_in when an exact `p` wins. Replace
					// every singular selector with a known-empty post type instead.
					$query->set( 'p', 0 );
					$query->set( 'page_id', 0 );
					$query->set( 'attachment_id', 0 );
					$query->set( 'name', '' );
					$query->set( 'post_type', 'nva_password_hidden' );
					$query->set( 'post__in', array( 0 ) );
				}
			}
			$post__in = array_values( array_filter( array_map( 'absint', (array) $query->get( 'post__in' ) ) ) );
			if ( $post__in ) {
				$allowed_ids = array_values( array_diff( $post__in, $hidden_ids ) );
				$query->set( 'post__in', $allowed_ids ? $allowed_ids : array( 0 ) );
			}
			$query->set( 'post__not_in', array_values( array_unique( array_merge( array_map( 'absint', (array) $query->get( 'post__not_in' ) ), $hidden_ids ) ) ) );
		}
	}

	/**
	 * Excludes comments belonging to protected catalog objects from public feeds.
	 *
	 * @param WP_Comment_Query $query Comment query.
	 * @return void
	 */
	public static function exclude_password_frontend_comments( $query ) {
		if ( ! $query instanceof WP_Comment_Query || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$hidden_ids = self::hidden_password_post_ids();
		if ( $hidden_ids ) {
			$existing = isset( $query->query_vars['post__not_in'] ) ? (array) $query->query_vars['post__not_in'] : array();
			$query->query_vars['post__not_in'] = array_values( array_unique( array_merge( array_map( 'absint', $existing ), $hidden_ids ) ) );
		}
	}

	/**
	 * Closes native comments, REST comments, pingbacks and trackbacks until the
	 * effective anime/season/episode password has been supplied.
	 *
	 * @param bool $open    Whether WordPress considers discussion open.
	 * @param int  $post_id Target post ID.
	 * @return bool
	 */
	public static function protect_password_comments_open( $open, $post_id ) {
		if ( ! $open ) {
			return false;
		}
		$post = get_post( absint( $post_id ) );
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, array( 'nva_anime', 'nva_season', 'nva_episode' ), true ) ) {
			return $open;
		}

		if ( self::has_nonpublic_parent_relationship( $post ) && ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}

		$password_owner = self::password_owner_post_id( $post );
		return $password_owner && ! current_user_can( 'edit_post', $post->ID ) && post_password_required( $password_owner ) ? false : $open;
	}

	/** Blocks a published child whose configured catalog parent is not public. */
	public static function block_nonpublic_parent_singular() {
		if ( ! is_singular( array( 'nva_season', 'nva_episode' ) ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! self::has_nonpublic_parent_relationship( $post ) || current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		nocache_headers();
		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->set_404();
		}
		wp_die(
			esc_html__( 'İçerik bulunamadı.', 'namevt-anime-core' ),
			esc_html__( 'İçerik bulunamadı', 'namevt-anime-core' ),
			array( 'response' => 404 )
		);
	}

	/**
	 * Blocks WordPress' alternate embed template for effectively protected items.
	 *
	 * The theme's singular templates enforce the same boundary, but `?embed=true`
	 * is rendered by WordPress core and would otherwise expose a child whose
	 * password belongs to its season or anime.
	 *
	 * @return void
	 */
	public static function block_password_embed() {
		if ( ! is_embed() || ! is_singular( array( 'nva_anime', 'nva_season', 'nva_episode' ) ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$password_owner = self::password_owner_post_id( $post );
		if ( ! $password_owner || current_user_can( 'edit_post', $post->ID ) || ! post_password_required( $password_owner ) ) {
			return;
		}

		nocache_headers();
		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->set_404();
		}
		wp_die(
			esc_html__( 'İçerik bulunamadı.', 'namevt-anime-core' ),
			esc_html__( 'İçerik bulunamadı', 'namevt-anime-core' ),
			array( 'response' => 404 )
		);
	}

	/** Blocks attachment permalinks reverse-referenced by protected content. */
	public static function block_password_attachment_page() {
		$attachment = get_queried_object();
		if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
			return;
		}

		$attachment_id = absint( $attachment->ID );
		if ( ! $attachment_id || ! in_array( $attachment_id, self::hidden_password_attachment_ids(), true ) ) {
			return;
		}

		nocache_headers();
		global $wp_query;
		if ( $wp_query instanceof WP_Query ) {
			$wp_query->set_404();
		}
		wp_die(
			esc_html__( 'İçerik bulunamadı.', 'namevt-anime-core' ),
			esc_html__( 'İçerik bulunamadı', 'namevt-anime-core' ),
			array( 'response' => 404 )
		);
	}

	/**
	 * Applies the same exclusion to the REST search handler.
	 *
	 * @param array           $args    Search query arguments.
	 * @param WP_REST_Request $request Current request.
	 * @return array
	 */
	public static function exclude_password_rest_search( $args, $request ) {
		$hidden_ids = array_values(
			array_unique(
				array_merge( self::hidden_password_post_ids( $request ), self::hidden_password_attachment_ids( $request ) )
			)
		);
		if ( $hidden_ids ) {
			$args = self::exclude_hidden_from_post_args( $args, $hidden_ids );
		}
		return $args;
	}

	/**
	 * Hides comments attached to protected catalog objects from REST collections.
	 *
	 * @param array           $args    Comment query arguments.
	 * @param WP_REST_Request $request Current request.
	 * @return array
	 */
	public static function exclude_password_rest_comments( $args, $request ) {
		$hidden_ids = self::hidden_password_post_ids( $request );
		if ( $hidden_ids ) {
			if ( ! empty( $args['comment__in'] ) ) {
				$allowed_comments = array();
				foreach ( array_map( 'absint', (array) $args['comment__in'] ) as $comment_id ) {
					$comment = get_comment( $comment_id );
					if ( $comment instanceof WP_Comment && ! in_array( absint( $comment->comment_post_ID ), $hidden_ids, true ) ) {
						$allowed_comments[] = $comment_id;
					}
				}
				$args['comment__in'] = $allowed_comments ? array_values( array_unique( $allowed_comments ) ) : array( 0 );
			}
			$args['post__not_in'] = array_values( array_unique( array_merge( array_map( 'absint', (array) ( $args['post__not_in'] ?? array() ) ), $hidden_ids ) ) );
		}
		return $args;
	}

	/**
	 * Hides media whose attachment parent is a protected catalog object.
	 *
	 * @param array           $args    Attachment query arguments.
	 * @param WP_REST_Request $request Current request.
	 * @return array
	 */
	public static function exclude_password_rest_media( $args, $request ) {
		$hidden_ids            = self::hidden_password_post_ids( $request );
		$hidden_attachment_ids = self::hidden_password_attachment_ids( $request );
		if ( $hidden_attachment_ids ) {
			$args = self::exclude_hidden_from_post_args( $args, $hidden_attachment_ids );
		}
		if ( $hidden_ids ) {
			if ( ! empty( $args['post__in'] ) ) {
				$allowed_attachments = array();
				foreach ( array_map( 'absint', (array) $args['post__in'] ) as $attachment_id ) {
					$attachment = get_post( $attachment_id );
					if ( $attachment instanceof WP_Post && ! in_array( absint( $attachment->post_parent ), $hidden_ids, true ) ) {
						$allowed_attachments[] = $attachment_id;
					}
				}
				$args['post__in'] = $allowed_attachments ? array_values( array_unique( $allowed_attachments ) ) : array( 0 );
			}
			if ( isset( $args['post_parent'] ) && in_array( absint( $args['post_parent'] ), $hidden_ids, true ) ) {
				$args['post__in'] = array( 0 );
			}
			if ( isset( $args['post_parent__in'] ) ) {
				$allowed_parents = array_values( array_diff( array_map( 'absint', (array) $args['post_parent__in'] ), $hidden_ids ) );
				if ( $allowed_parents ) {
					$args['post_parent__in'] = $allowed_parents;
				} else {
					unset( $args['post_parent__in'] );
					$args['post__in'] = array( 0 );
				}
			}
			$args['post_parent__not_in'] = array_values( array_unique( array_merge( array_map( 'absint', (array) ( $args['post_parent__not_in'] ?? array() ) ), $hidden_ids ) ) );
		}
		return $args;
	}

	/**
	 * Rejects generated oEmbed data for effectively protected catalog entries.
	 *
	 * @param array|false $data   Prepared oEmbed response data.
	 * @param WP_Post     $post   Embedded post.
	 * @param int         $width  Requested width.
	 * @param int         $height Calculated height.
	 * @return array|false
	 */
	public static function protect_password_oembed_data( $data, $post, $width, $height ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! $post instanceof WP_Post ) {
			return $data;
		}
		if ( 'attachment' === $post->post_type ) {
			return in_array( absint( $post->ID ), self::hidden_password_attachment_ids(), true ) ? false : $data;
		}
		if ( ! in_array( $post->post_type, array( 'nva_anime', 'nva_season', 'nva_episode' ), true ) ) {
			return $data;
		}
		if ( self::has_nonpublic_parent_relationship( $post ) && ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}

		$password_owner = self::password_owner_post_id( $post );
		if ( $password_owner && ! current_user_can( 'edit_post', $post->ID ) && post_password_required( $password_owner ) ) {
			return false;
		}
		return $data;
	}

	/**
	 * Keeps protected catalog URLs out of WordPress post sitemaps.
	 *
	 * @param array  $args      Sitemap query arguments.
	 * @param string $post_type Sitemap post type.
	 * @return array
	 */
	public static function exclude_password_sitemap_items( $args, $post_type ) {
		if ( ! in_array( $post_type, array( 'nva_anime', 'nva_season', 'nva_episode' ), true ) ) {
			return $args;
		}

		$hidden_ids = self::hidden_password_post_ids();
		if ( $hidden_ids ) {
			$args = self::exclude_hidden_from_post_args( $args, $hidden_ids );
		}
		return $args;
	}

	/**
	 * Removes custom anime taxonomies from public XML sitemaps.
	 *
	 * Their stored term counts include protected anime and cannot be safely used
	 * as a public discovery surface without recalculating every term dynamically.
	 *
	 * @param array $taxonomies Public taxonomy objects keyed by name.
	 * @return array
	 */
	public static function exclude_private_taxonomy_sitemaps( $taxonomies ) {
		foreach ( array( 'nva_genre', 'nva_studio', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform' ) as $taxonomy ) {
			unset( $taxonomies[ $taxonomy ] );
		}
		return $taxonomies;
	}

	/**
	 * Applies hidden IDs to WP_Query args without an include-list precedence gap.
	 *
	 * WordPress treats post__in and post__not_in as mutually exclusive in parts
	 * of its SQL builder. Intersect an existing include list first and use [0]
	 * when nothing remains, then retain the exclusion as defense in depth.
	 *
	 * @param array $args       WP_Query arguments.
	 * @param int[] $hidden_ids IDs unavailable to the current request.
	 * @return array
	 */
	private static function exclude_hidden_from_post_args( $args, $hidden_ids ) {
		$hidden_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $hidden_ids ) ) ) );
		$post__in   = array_values( array_filter( array_map( 'absint', (array) ( $args['post__in'] ?? array() ) ) ) );
		if ( $post__in ) {
			$allowed_ids      = array_values( array_diff( $post__in, $hidden_ids ) );
			$args['post__in'] = $allowed_ids ? $allowed_ids : array( 0 );
		}
		$args['post__not_in'] = array_values(
			array_unique(
				array_merge( array_map( 'absint', (array) ( $args['post__not_in'] ?? array() ) ), $hidden_ids )
			)
		);
		return $args;
	}

	/**
	 * Makes a protected single REST object indistinguishable from an unknown ID.
	 *
	 * A correct `password` parameter, a valid post-password cookie or edit
	 * capability still grants access. Parent anime/season passwords are checked
	 * here because WordPress core only knows the child's own password column.
	 *
	 * @param mixed           $result  Earlier dispatch result.
	 * @param WP_REST_Server  $server  REST server.
	 * @param WP_REST_Request $request Current request.
	 * @return mixed
	 */
	public static function block_password_rest_item( $result, $server, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( null !== $result || ! in_array( strtoupper( $request->get_method() ), array( 'GET', 'HEAD' ), true ) ) {
			return $result;
		}

		$route = $request->get_route();
		$post  = null;
		if ( preg_match( '#^/wp/v2/(nva_anime|nva_season|nva_episode)/(\d+)(?:/|$)#', $route, $matches ) ) {
			$candidate = get_post( absint( $matches[2] ) );
			if ( $candidate instanceof WP_Post && $matches[1] === $candidate->post_type ) {
				$post = $candidate;
			}
		} elseif ( preg_match( '#^/wp/v2/comments/(\d+)(?:/|$)#', $route, $matches ) ) {
			$comment = get_comment( absint( $matches[1] ) );
			$post    = $comment instanceof WP_Comment ? get_post( $comment->comment_post_ID ) : null;
		} elseif ( preg_match( '#^/wp/v2/media/(\d+)(?:/|$)#', $route, $matches ) ) {
			$attachment = get_post( absint( $matches[1] ) );
			$attachment_id = $attachment instanceof WP_Post ? absint( $attachment->ID ) : 0;
			$hidden_without_request = $attachment_id && in_array( $attachment_id, self::hidden_password_attachment_ids(), true );
			$hidden_for_request     = $attachment_id && in_array( $attachment_id, self::hidden_password_attachment_ids( $request ), true );
			if ( $hidden_for_request ) {
				return new WP_Error(
					'rest_post_invalid_id',
					__( 'Geçersiz içerik kimliği.', 'namevt-anime-core' ),
					array( 'status' => 404 )
				);
			}
			if ( $hidden_without_request && ! $hidden_for_request && is_string( $request->get_param( 'password' ) ) && '' !== $request->get_param( 'password' ) ) {
				// A verified reverse-reference password unlocked this attachment.
				// Clear it before the media controller compares it with the
				// attachment's own (normally empty) post_password column.
				$request->set_param( 'password', '' );
				return $result;
			}
			$post       = $attachment instanceof WP_Post && $attachment->post_parent ? get_post( $attachment->post_parent ) : null;
		} elseif ( 0 === strpos( $route, '/oembed/1.0/embed' ) ) {
			$url = $request->get_param( 'url' );
			$post = is_string( $url ) && '' !== $url ? self::post_from_oembed_url( $url ) : null;
		}

		if ( $post instanceof WP_Post && 'attachment' === $post->post_type ) {
			if ( in_array( absint( $post->ID ), self::hidden_password_attachment_ids( $request ), true ) ) {
				return new WP_Error(
					'rest_post_invalid_id',
					__( 'Geçersiz içerik kimliği.', 'namevt-anime-core' ),
					array( 'status' => 404 )
				);
			}
			return $result;
		}
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, array( 'nva_anime', 'nva_season', 'nva_episode' ), true ) ) {
			return $result;
		}
		if ( self::has_nonpublic_parent_relationship( $post ) && ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error(
				'rest_post_invalid_id',
				__( 'Geçersiz içerik kimliği.', 'namevt-anime-core' ),
				array( 'status' => 404 )
			);
		}

		$password_owner = self::password_owner_post_id( $post );
		if ( $password_owner && absint( $password_owner ) !== absint( $post->ID ) && self::rest_supplied_password_matches( $password_owner, $request ) ) {
			// Core compares any supplied password with the child's own password.
			// Mark a verified inherited password and clear it before that check.
			self::mark_rest_parent_password_grant( $password_owner, $request );
			$request->set_param( 'password', '' );
			return $result;
		}
		if ( ! $password_owner || self::rest_password_granted( $password_owner, $post, $request ) ) {
			return $result;
		}

		return new WP_Error(
			'rest_post_invalid_id',
			__( 'Geçersiz içerik kimliği.', 'namevt-anime-core' ),
			array( 'status' => 404 )
		);
	}

	/**
	 * Resolves a same-site oEmbed URL without relying on a filtered front query.
	 *
	 * `url_to_postid()` may run a normal WP_Query. Our privacy filter correctly
	 * removes a hidden child from that query, which makes it unsuitable for the
	 * pre-dispatch access decision. Resolve canonical query IDs and final slugs
	 * directly, then retain url_to_postid() only as a validated fallback.
	 *
	 * @param string $url Candidate URL.
	 * @return WP_Post|null
	 */
	private static function post_from_oembed_url( $url ) {
		if ( ! class_exists( 'NVA_Core_Permalinks' ) || ! NVA_Core_Permalinks::is_same_origin_url( $url ) ) {
			return null;
		}

		$target = wp_parse_url( $url );
		$home   = wp_parse_url( home_url( '/' ) );
		if ( ! is_array( $target ) || ! is_array( $home ) ) {
			return null;
		}
		$episode_id = NVA_Core_Permalinks::resolve_episode_url( $url );
		$episode    = $episode_id ? get_post( $episode_id ) : null;
		if ( $episode instanceof WP_Post && 'nva_episode' === $episode->post_type ) {
			return $episode;
		}
		$path      = untrailingslashit( rawurldecode( (string) ( $target['path'] ?? '/' ) ) );
		$home_path = untrailingslashit( rawurldecode( (string) ( $home['path'] ?? '/' ) ) );
		if ( $path !== $home_path ) {
			$segments = explode( '/', trim( $path, '/' ) );
			$slug     = sanitize_title( end( $segments ) );
			if ( $slug ) {
				foreach ( array( 'nva_anime', 'nva_episode', 'attachment' ) as $post_type ) {
					$post = get_page_by_path( $slug, OBJECT, $post_type );
					if ( $post instanceof WP_Post && self::oembed_url_matches_post( $url, $post ) ) {
						return $post;
					}
				}
			}
		}

		$query = array();
		if ( ! empty( $target['query'] ) ) {
			parse_str( $target['query'], $query );
		}
		if ( ! empty( $query['p'] ) ) {
			$post = get_post( absint( $query['p'] ) );
			if ( $post instanceof WP_Post && in_array( $post->post_type, array( 'nva_anime', 'nva_season', 'nva_episode', 'attachment' ), true ) ) {
				return $post;
			}
		}
		if ( ! empty( $query['attachment_id'] ) ) {
			$post = get_post( absint( $query['attachment_id'] ) );
			if ( $post instanceof WP_Post && 'attachment' === $post->post_type ) {
				return $post;
			}
		}
		foreach ( array( 'nva_anime', 'nva_season', 'nva_episode', 'attachment' ) as $post_type ) {
			if ( ! empty( $query[ $post_type ] ) && is_scalar( $query[ $post_type ] ) ) {
				$post = get_page_by_path( sanitize_title( wp_unslash( $query[ $post_type ] ) ), OBJECT, $post_type );
				if ( $post instanceof WP_Post ) {
					return $post;
				}
			}
		}

		$resolved_id = absint( url_to_postid( $url ) );
		$post        = $resolved_id ? get_post( $resolved_id ) : null;
		return $post instanceof WP_Post && in_array( $post->post_type, array( 'nva_anime', 'nva_season', 'nva_episode', 'attachment' ), true ) ? $post : null;
	}

	/** Checks that a slug candidate owns the exact canonical URL being embedded. */
	private static function oembed_url_matches_post( $url, $post ) {
		$canonical_url = get_permalink( $post );
		if (
			! class_exists( 'NVA_Core_Permalinks' ) ||
			! NVA_Core_Permalinks::is_same_origin_url( $url ) ||
			! NVA_Core_Permalinks::is_same_origin_url( $canonical_url )
		) {
			return false;
		}

		$target    = wp_parse_url( $url );
		$canonical = wp_parse_url( $canonical_url );
		if ( ! is_array( $target ) || ! is_array( $canonical ) ) {
			return false;
		}

		$target_path    = untrailingslashit( rawurldecode( (string) ( $target['path'] ?? '/' ) ) );
		$canonical_path = untrailingslashit( rawurldecode( (string) ( $canonical['path'] ?? '/' ) ) );
		if ( $target_path !== $canonical_path ) {
			return false;
		}

		$target_query    = array();
		$canonical_query = array();
		parse_str( (string) ( $target['query'] ?? '' ), $target_query );
		parse_str( (string) ( $canonical['query'] ?? '' ), $canonical_query );
		foreach ( $canonical_query as $key => $value ) {
			if ( ! array_key_exists( $key, $target_query ) || $target_query[ $key ] !== $value ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a configured anime/season relationship points outside public data.
	 *
	 * Editors may prepare a published child before its parent is published, but
	 * anonymous requests must not turn that child into a title, ID or metadata
	 * oracle for draft/private parents.
	 *
	 * @param WP_Post $post Catalog child.
	 * @return bool
	 */
	private static function has_nonpublic_parent_relationship( $post ) {
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, array( 'nva_season', 'nva_episode' ), true ) ) {
			return false;
		}

		$anime_id = absint( get_post_meta( $post->ID, '_nva_anime_id', true ) );
		if ( $anime_id ) {
			$anime = get_post( $anime_id );
			if ( ! $anime instanceof WP_Post || 'nva_anime' !== $anime->post_type || 'publish' !== $anime->post_status ) {
				return true;
			}
		}

		if ( 'nva_episode' === $post->post_type ) {
			$season_id = absint( get_post_meta( $post->ID, '_nva_season_id', true ) );
			if ( $season_id ) {
				$season = get_post( $season_id );
				if ( ! $season instanceof WP_Post || 'nva_season' !== $season->post_type || 'publish' !== $season->post_status ) {
					return true;
				}
				$season_anime_id = absint( get_post_meta( $season_id, '_nva_anime_id', true ) );
				if ( $season_anime_id ) {
					$season_anime = get_post( $season_anime_id );
					if ( ! $season_anime instanceof WP_Post || 'nva_anime' !== $season_anime->post_type || 'publish' !== $season_anime->post_status ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Returns the post that owns the effective password for a REST object.
	 *
	 * @param WP_Post $post Anime, season or episode.
	 * @return int
	 */
	private static function password_owner_post_id( $post ) {
		if ( '' !== (string) $post->post_password ) {
			return absint( $post->ID );
		}

		$anime_ids = array();
		if ( 'nva_episode' === $post->post_type ) {
			$season_id = absint( get_post_meta( $post->ID, '_nva_season_id', true ) );
			if ( $season_id && 'nva_season' === get_post_type( $season_id ) ) {
				if ( '' !== (string) get_post_field( 'post_password', $season_id ) ) {
					return $season_id;
				}
				$anime_ids[] = absint( get_post_meta( $season_id, '_nva_anime_id', true ) );
			}
		}
		if ( in_array( $post->post_type, array( 'nva_season', 'nva_episode' ), true ) ) {
			array_unshift( $anime_ids, absint( get_post_meta( $post->ID, '_nva_anime_id', true ) ) );
		}

		foreach ( array_values( array_unique( array_filter( $anime_ids ) ) ) as $anime_id ) {
			if ( 'nva_anime' === get_post_type( $anime_id ) && '' !== (string) get_post_field( 'post_password', $anime_id ) ) {
				return $anime_id;
			}
		}

		return 0;
	}

	/**
	 * Checks edit capability, explicit REST password and the standard cookie.
	 *
	 * @param int             $password_owner Password owner ID.
	 * @param WP_Post         $post           Requested object.
	 * @param WP_REST_Request $request        Current request.
	 * @return bool
	 */
	private static function rest_password_granted( $password_owner, $post, $request ) {
		if ( ! $password_owner ) {
			return true;
		}
		if ( current_user_can( 'edit_post', $post->ID ) ) {
			return true;
		}
		if ( self::has_rest_parent_password_grant( $password_owner, $request ) ) {
			return true;
		}
		if ( self::rest_supplied_password_matches( $password_owner, $request ) ) {
			return true;
		}

		return ! post_password_required( $password_owner );
	}

	/**
	 * Checks an explicit REST password without mutating the global postpass cookie.
	 *
	 * @param int             $password_owner Password owner ID.
	 * @param WP_REST_Request $request        Current request.
	 * @return bool
	 */
	private static function rest_supplied_password_matches( $password_owner, $request ) {
		$supplied = $request->get_param( 'password' );
		$stored   = (string) get_post_field( 'post_password', $password_owner );
		return is_string( $supplied ) && '' !== $supplied && '' !== $stored && hash_equals( $stored, $supplied );
	}

	/** Records an inherited-password grant outside client-controlled parameters. */
	private static function mark_rest_parent_password_grant( $password_owner, $request ) {
		$request_key = spl_object_hash( $request );
		if ( ! isset( self::$rest_parent_password_grants[ $request_key ] ) ) {
			self::$rest_parent_password_grants[ $request_key ] = array();
		}
		self::$rest_parent_password_grants[ $request_key ][ absint( $password_owner ) ] = true;
	}

	/** Checks a server-side inherited-password grant for this exact request object. */
	private static function has_rest_parent_password_grant( $password_owner, $request ) {
		$request_key = spl_object_hash( $request );
		return ! empty( self::$rest_parent_password_grants[ $request_key ][ absint( $password_owner ) ] );
	}

	/**
	 * Returns protected IDs the current visitor or REST request may not inspect.
	 *
	 * @param WP_REST_Request|null $request Optional REST request with a password.
	 * @return int[]
	 */
	private static function hidden_password_post_ids( $request = null ) {
		$hidden_ids = array();
		foreach ( self::password_candidate_ids() as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			if ( self::has_nonpublic_parent_relationship( $post ) && ! current_user_can( 'edit_post', $post->ID ) ) {
				$hidden_ids[] = absint( $post_id );
				continue;
			}

			$password_owner = self::password_owner_post_id( $post );
			$granted = $request instanceof WP_REST_Request
				? self::rest_password_granted( $password_owner, $post, $request )
				: ( current_user_can( 'edit_post', $post->ID ) || ! post_password_required( $password_owner ) );
			if ( $password_owner && ! $granted ) {
				$hidden_ids[] = absint( $post_id );
			}
		}

		return $hidden_ids;
	}

	/**
	 * Returns attachments referenced only through currently hidden catalog data.
	 *
	 * Attachment post_parent is not authoritative in WordPress: the same media
	 * item can be selected as a featured image, anime backdrop/card or WebVTT
	 * subtitle while remaining unparented or parented elsewhere. Those reverse
	 * references must be removed from discovery APIs as well.
	 *
	 * @param WP_REST_Request|null $request Optional REST password context.
	 * @return int[]
	 */
	private static function hidden_password_attachment_ids( $request = null ) {
		$attachment_ids = array();
		$hidden_post_ids = self::hidden_password_post_ids( $request );
		foreach ( $hidden_post_ids as $post_id ) {
			foreach ( array( '_thumbnail_id', '_nva_backdrop_id', '_nva_episode_card_image_id' ) as $meta_key ) {
				$attachment_ids[] = absint( get_post_meta( $post_id, $meta_key, true ) );
			}
			$attachment_ids = array_merge(
				$attachment_ids,
				self::attachment_ids_from_local_urls( array( get_post_meta( $post_id, '_nva_trailer_url', true ) ) )
			);

			$sources = get_post_meta( $post_id, '_nva_video_sources', true );
			foreach ( is_array( $sources ) ? $sources : array() as $source ) {
				if ( is_array( $source ) ) {
					$attachment_ids = array_merge(
						$attachment_ids,
						self::attachment_ids_from_local_urls( array( $source['url'] ?? '' ) )
					);
				}
				foreach ( is_array( $source ) ? (array) ( $source['subtitles'] ?? array() ) : array() as $subtitle ) {
					if ( is_array( $subtitle ) ) {
						$attachment_ids[] = absint( $subtitle['attachment_id'] ?? 0 );
					}
				}
			}

			$content = (string) get_post_field( 'post_content', $post_id );
			$excerpt = (string) get_post_field( 'post_excerpt', $post_id );
			$attachment_ids = array_merge( $attachment_ids, self::attachment_ids_from_local_urls( array( $content, $excerpt ) ) );
			if ( preg_match_all( '/\b(?:wp-image-|attachment_)([0-9]+)\b/', $content, $matches ) ) {
				$attachment_ids = array_merge( $attachment_ids, array_map( 'absint', $matches[1] ) );
			}
			if ( preg_match_all( '/\[gallery\b[^\]]*\bids=(?:"|\')([^"\']+)(?:"|\')/i', $content, $gallery_matches ) ) {
				foreach ( $gallery_matches[1] as $gallery_ids ) {
					$attachment_ids = array_merge( $attachment_ids, array_map( 'absint', explode( ',', $gallery_ids ) ) );
				}
			}
		}

		if ( $hidden_post_ids ) {
			global $wpdb;
			$placeholders = implode( ', ', array_fill( 0, count( $hidden_post_ids ), '%d' ) );
			$sql = $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_parent IN ({$placeholders})",
				$hidden_post_ids
			); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$attachment_ids = array_merge( $attachment_ids, array_map( 'absint', (array) $wpdb->get_col( $sql ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$attachment_ids = array_values( array_unique( array_filter( array_map( 'absint', $attachment_ids ) ) ) );
		return array_values(
			array_filter(
				$attachment_ids,
				static function ( $attachment_id ) {
					return 'attachment' === get_post_type( $attachment_id );
				}
			)
		);
	}

	/**
	 * Resolves Media Library items referenced by local upload URLs.
	 *
	 * Source, trailer and editor content can store an attachment URL without its
	 * numeric ID. Only URLs under the current uploads base are considered, so
	 * this lookup neither follows remote URLs nor turns arbitrary links into
	 * protected media relationships.
	 *
	 * @param array $values URL values or content containing URLs.
	 * @return int[]
	 */
	private static function attachment_ids_from_local_urls( $values ) {
		$uploads = wp_get_upload_dir();
		$base_url = empty( $uploads['error'] ) && ! empty( $uploads['baseurl'] ) ? untrailingslashit( (string) $uploads['baseurl'] ) : '';
		$base = $base_url ? wp_parse_url( $base_url ) : false;
		if ( ! is_array( $base ) || empty( $base['host'] ) ) {
			return array();
		}

		$base_scheme = strtolower( (string) ( $base['scheme'] ?? 'https' ) );
		$base_host   = strtolower( rtrim( (string) $base['host'], '.' ) );
		$base_port   = isset( $base['port'] ) ? absint( $base['port'] ) : ( 'https' === $base_scheme ? 443 : 80 );
		$base_path   = '/' . trim( (string) ( $base['path'] ?? '' ), '/' );
		$base_path   = '/' === $base_path ? '/' : trailingslashit( $base_path );
		$origin      = $base_scheme . '://' . $base_host . ( in_array( $base_port, array( 80, 443 ), true ) ? '' : ':' . $base_port );
		$candidates  = array();

		foreach ( (array) $values as $value ) {
			if ( ! is_string( $value ) || '' === trim( $value ) ) {
				continue;
			}
			$value = html_entity_decode( str_replace( '\\/', '/', $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$candidates[] = trim( $value );
			$candidates = array_merge( $candidates, wp_extract_urls( $value ) );
			if ( preg_match_all( '~(?:https?:)?//[^\s"\'<>()[\]]+|/[^\s"\'<>()[\]]+~i', $value, $matches ) ) {
				$candidates = array_merge( $candidates, $matches[0] );
			}
		}

		$attachment_ids = array();
		foreach ( array_unique( $candidates ) as $candidate ) {
			$candidate = trim( (string) $candidate, " \t\n\r\0\x0B,;" );
			if ( 0 === strpos( $candidate, '//' ) ) {
				$candidate = $base_scheme . ':' . $candidate;
			} elseif ( 0 === strpos( $candidate, '/' ) ) {
				$candidate = $origin . $candidate;
			}

			$parts = wp_parse_url( $candidate );
			if ( ! is_array( $parts ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
				continue;
			}
			$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
			$host   = strtolower( rtrim( (string) $parts['host'], '.' ) );
			$port   = isset( $parts['port'] ) ? absint( $parts['port'] ) : ( 'https' === $scheme ? 443 : 80 );
			$path   = (string) ( $parts['path'] ?? '' );
			if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || $host !== $base_host || $port !== $base_port || 0 !== strpos( $path, $base_path ) ) {
				continue;
			}

			$lookup_url = $origin . $path;
			if ( array_key_exists( $lookup_url, self::$local_attachment_url_cache ) ) {
				$attachment_id = self::$local_attachment_url_cache[ $lookup_url ];
			} else {
				$attachment_id = absint( attachment_url_to_postid( $lookup_url ) );
				if ( ! $attachment_id ) {
					$relative_path = ltrim( substr( $path, strlen( $base_path ) ), '/' );
					$attachment_id = self::attachment_id_from_intermediate_upload_path( $relative_path );
				}
				self::$local_attachment_url_cache[ $lookup_url ] = $attachment_id;
			}
			if ( $attachment_id ) {
				$attachment_ids[] = $attachment_id;
			}
		}

		return array_values( array_unique( $attachment_ids ) );
	}

	/**
	 * Resolves a generated image size to its original attachment metadata.
	 *
	 * WordPress' attachment_url_to_postid() only matches `_wp_attached_file`.
	 * Intermediate `-300x200` and `-scaled` filenames live in serialized
	 * attachment metadata. Candidate rows are narrowed by the exact filename,
	 * then the upload directory and structured metadata are verified to prevent
	 * basename collisions from resolving to another attachment.
	 *
	 * @param string $relative_path Path relative to the uploads base URL.
	 * @return int
	 */
	private static function attachment_id_from_intermediate_upload_path( $relative_path ) {
		$relative_path = ltrim( wp_normalize_path( (string) $relative_path ), '/' );
		$filename      = basename( $relative_path );
		$directory     = wp_normalize_path( dirname( $relative_path ) );
		$directory     = '.' === $directory ? '' : trim( $directory, '/' );
		if ( '' === $filename ) {
			return 0;
		}

		global $wpdb;
		$like = '%' . $wpdb->esc_like( $filename ) . '%';
		$candidate_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				'_wp_attachment_metadata',
				$like
			)
		); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( array_map( 'absint', (array) $candidate_ids ) as $attachment_id ) {
			if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
				continue;
			}
			$attached_path = ltrim( wp_normalize_path( (string) get_post_meta( $attachment_id, '_wp_attached_file', true ) ), '/' );
			$attached_dir  = wp_normalize_path( dirname( $attached_path ) );
			$attached_dir  = '.' === $attached_dir ? '' : trim( $attached_dir, '/' );
			if ( $attached_dir !== $directory ) {
				continue;
			}
			$metadata = wp_get_attachment_metadata( $attachment_id );
			if ( self::attachment_metadata_references_filename( $metadata, $filename ) ) {
				return $attachment_id;
			}
		}

		return 0;
	}

	/** Recursively checks only metadata file fields for an exact basename. */
	private static function attachment_metadata_references_filename( $metadata, $filename ) {
		if ( ! is_array( $metadata ) ) {
			return false;
		}
		foreach ( $metadata as $key => $value ) {
			if (
				is_string( $value ) &&
				in_array( (string) $key, array( 'file', 'original_image' ), true ) &&
				$filename === basename( wp_normalize_path( $value ) )
			) {
				return true;
			}
			if ( is_array( $value ) && self::attachment_metadata_references_filename( $value, $filename ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Finds published objects whose own or effective parent carries a password.
	 *
	 * This direct, bounded candidate query avoids scanning every episode on each
	 * REST collection request. Values are rechecked with WordPress APIs before
	 * they are excluded, and the cache lives for one request only.
	 *
	 * @return int[]
	 */
	private static function password_candidate_ids() {
		if ( null !== self::$password_candidate_cache ) {
			return self::$password_candidate_cache;
		}

		global $wpdb;
		$sql = $wpdb->prepare(
			"SELECT DISTINCT child.ID
			FROM {$wpdb->posts} child
			LEFT JOIN {$wpdb->postmeta} anime_rel ON anime_rel.post_id = child.ID AND anime_rel.meta_key = %s
			LEFT JOIN {$wpdb->posts} anime_parent ON anime_parent.ID = anime_rel.meta_value AND anime_parent.post_type = 'nva_anime'
			LEFT JOIN {$wpdb->postmeta} season_rel ON season_rel.post_id = child.ID AND season_rel.meta_key = %s
			LEFT JOIN {$wpdb->posts} season_parent ON season_parent.ID = season_rel.meta_value AND season_parent.post_type = 'nva_season'
			LEFT JOIN {$wpdb->postmeta} season_anime_rel ON season_anime_rel.post_id = season_parent.ID AND season_anime_rel.meta_key = %s
			LEFT JOIN {$wpdb->posts} season_anime ON season_anime.ID = season_anime_rel.meta_value AND season_anime.post_type = 'nva_anime'
			WHERE child.post_status = 'publish'
			AND child.post_type IN ('nva_anime', 'nva_season', 'nva_episode')
			AND (
				child.post_password <> '' OR
				anime_parent.post_password <> '' OR
				season_parent.post_password <> '' OR
				season_anime.post_password <> '' OR
				(
					child.post_type IN ('nva_season', 'nva_episode') AND
					anime_rel.meta_value NOT IN ('', '0') AND
					(anime_parent.ID IS NULL OR anime_parent.post_status <> 'publish')
				) OR
				(
					child.post_type = 'nva_episode' AND
					season_rel.meta_value NOT IN ('', '0') AND
					(season_parent.ID IS NULL OR season_parent.post_status <> 'publish')
				) OR
				(
					child.post_type = 'nva_episode' AND
					season_anime_rel.meta_value NOT IN ('', '0') AND
					(season_anime.ID IS NULL OR season_anime.post_status <> 'publish')
				)
			)",
			'_nva_anime_id',
			'_nva_season_id',
			'_nva_anime_id'
		); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		self::$password_candidate_cache = array_values( array_unique( array_map( 'absint', (array) $wpdb->get_col( $sql ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return self::$password_candidate_cache;
	}

	/** Sanitizes a short text meta value while accepting WordPress filter context. */
	public static function sanitize_text( $value ) {
		return sanitize_text_field( $value );
	}

	/** Sanitizes a multiline text meta value while accepting WordPress filter context. */
	public static function sanitize_textarea( $value ) {
		return sanitize_textarea_field( $value );
	}

	/** Sanitizes an absolute integer meta value while accepting WordPress filter context. */
	public static function sanitize_absint( $value ) {
		return absint( $value );
	}

	/**
	 * Keeps an anime relationship only when the current editor may edit it.
	 *
	 * @param mixed $value Related post ID candidate.
	 * @return int
	 */
	public static function sanitize_anime_relationship( $value ) {
		return self::sanitize_relationship_id( $value, 'nva_anime' );
	}

	/**
	 * Keeps a season relationship only when the current editor may edit it.
	 *
	 * @param mixed $value Related post ID candidate.
	 * @return int
	 */
	public static function sanitize_season_relationship( $value ) {
		return self::sanitize_relationship_id( $value, 'nva_season' );
	}

	/**
	 * Keeps an episode relationship only when the current editor may edit it.
	 *
	 * @param mixed $value Related post ID candidate.
	 * @return int
	 */
	public static function sanitize_episode_relationship( $value ) {
		return self::sanitize_relationship_id( $value, 'nva_episode' );
	}

	/**
	 * Applies one relationship policy to classic, REST and programmatic meta writes.
	 *
	 * Unauthenticated PHP jobs have no remotely supplied WordPress user context and
	 * remain available for trusted imports. HTTP-facing classic and REST writes are
	 * authenticated separately and must also be able to edit the relationship target.
	 *
	 * @param mixed  $value             Related post ID candidate.
	 * @param string $expected_post_type Required target post type.
	 * @return int
	 */
	private static function sanitize_relationship_id( $value, $expected_post_type ) {
		$related_id = absint( $value );
		if ( ! $related_id ) {
			return 0;
		}

		if ( $expected_post_type !== get_post_type( $related_id ) ) {
			return 0;
		}

		if ( is_user_logged_in() && ! current_user_can( 'edit_post', $related_id ) ) {
			return 0;
		}

		return $related_id;
	}

	/**
	 * Keeps an attachment ID only when it belongs to an image.
	 *
	 * @param mixed $value Attachment ID candidate.
	 * @return int
	 */
	public static function sanitize_image_id( $value ) {
		$attachment_id = absint( $value );
		return $attachment_id && wp_attachment_is_image( $attachment_id ) ? $attachment_id : 0;
	}

	/** Sanitizes a signed integer meta value while accepting WordPress filter context. */
	public static function sanitize_int( $value ) {
		return (int) $value;
	}

	/** Sanitizes a URL meta value while accepting WordPress filter context. */
	public static function sanitize_url( $value ) {
		return esc_url_raw( $value, array( 'http', 'https' ) );
	}

	/** Sanitizes a boolean meta value while accepting WordPress filter context. */
	public static function sanitize_boolean( $value ) {
		return rest_sanitize_boolean( $value );
	}

	/**
	 * REST meta authorization.
	 *
	 * @param bool   $allowed  Existing decision.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Post ID.
	 * @return bool
	 */
	public static function can_edit_meta( $allowed, $meta_key, $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Date sanitizer.
	 *
	 * @param string $value Date candidate.
	 * @return string
	 */
	public static function sanitize_date( $value ) {
		$value = sanitize_text_field( $value );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}

	/**
	 * Score sanitizer (0-10).
	 *
	 * @param mixed $value Score candidate.
	 * @return float
	 */
	public static function sanitize_score( $value ) {
		return max( 0, min( 10, (float) $value ) );
	}

	/**
	 * Sanitizes a non-negative player timestamp in seconds.
	 *
	 * @param mixed $value Timestamp candidate.
	 * @return float
	 */
	public static function sanitize_timestamp( $value ) {
		$value = is_string( $value ) ? str_replace( ',', '.', $value ) : $value;
		return round( max( 0, (float) $value ), 2 );
	}

	/**
	 * Episode number sanitizer.
	 *
	 * @param string $value Episode number.
	 * @return string
	 */
	public static function sanitize_episode_number( $value ) {
		$value = str_replace( ',', '.', sanitize_text_field( $value ) );
		return preg_match( '/^\d+(?:\.\d{1,2})?$/', $value ) ? $value : '';
	}

	/**
	 * Checks a local file for the .vtt extension and WebVTT signature.
	 *
	 * Only the short header prefix is read; cue payloads are left to the browser's
	 * WebVTT parser. A UTF-8 byte-order mark is accepted as allowed by the format.
	 *
	 * @param string $file Local file path.
	 * @return bool
	 */
	public static function is_valid_webvtt_file( $file ) {
		if ( ! is_string( $file ) || ! is_file( $file ) || ! is_readable( $file ) ) {
			return false;
		}

		$prefix = file_get_contents( $file, false, null, 0, 1024 );
		if ( false === $prefix || '' === $prefix || false !== strpos( $prefix, "\0" ) ) {
			return false;
		}
		if ( 0 === strpos( $prefix, "\xEF\xBB\xBF" ) ) {
			$prefix = substr( $prefix, 3 );
		}

		return (bool) preg_match( '/^WEBVTT(?:[ \t][^\r\n]*)?(?:\r\n|\r|\n|$)/', $prefix );
	}

	/**
	 * Resolves a validated Media Library WebVTT attachment to its public URL.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return string
	 */
	public static function get_webvtt_attachment_url( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) || 'text/vtt' !== strtolower( (string) get_post_mime_type( $attachment_id ) ) ) {
			return '';
		}

		$file = get_attached_file( $attachment_id );
		$url  = wp_get_attachment_url( $attachment_id );
		if ( 'vtt' !== strtolower( pathinfo( (string) $file, PATHINFO_EXTENSION ) ) || ! self::is_valid_webvtt_file( $file ) || ! $url || 'vtt' !== strtolower( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) ) {
			return '';
		}

		return esc_url_raw( $url, array( 'http', 'https' ) );
	}

	/**
	 * Sanitizes WebVTT subtitle rows attached to a video source.
	 *
	 * @param mixed $subtitles Raw subtitle rows.
	 * @return array
	 */
	public static function sanitize_subtitles( $subtitles ) {
		if ( ! is_array( $subtitles ) ) {
			return array();
		}

		$clean       = array();
		$has_default = false;
		foreach ( array_slice( $subtitles, 0, 10 ) as $subtitle ) {
			if ( ! is_array( $subtitle ) ) {
				continue;
			}

			$attachment_id = isset( $subtitle['attachment_id'] ) ? absint( $subtitle['attachment_id'] ) : 0;
			if ( ! self::get_webvtt_attachment_url( $attachment_id ) ) {
				continue;
			}

			$language = isset( $subtitle['language'] ) ? strtolower( sanitize_text_field( $subtitle['language'] ) ) : 'tr';
			if ( ! preg_match( '/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/', $language ) ) {
				$language = 'tr';
			}

			$is_default = ! $has_default && ! empty( $subtitle['default'] );
			$has_default = $has_default || $is_default;
			$label       = isset( $subtitle['label'] ) ? sanitize_text_field( $subtitle['label'] ) : '';
			$clean[]     = array(
				'label'         => $label ? $label : strtoupper( $language ),
				'language'      => $language,
				'attachment_id' => $attachment_id,
				'default'       => $is_default ? 1 : 0,
			);
		}

		return array_values( $clean );
	}

	/**
	 * Sanitizes repeatable video source rows.
	 *
	 * @param mixed $sources Raw rows.
	 * @return array
	 */
	public static function sanitize_sources( $sources ) {
		if ( ! is_array( $sources ) ) {
			return array();
		}

		$clean = array();
		foreach ( array_slice( $sources, 0, 30 ) as $source ) {
			if ( ! is_array( $source ) ) {
				continue;
			}

			$url = isset( $source['url'] ) ? esc_url_raw( $source['url'], array( 'http', 'https' ) ) : '';
			if ( ! $url ) {
				continue;
			}

			$kind      = isset( $source['kind'] ) && in_array( $source['kind'], array( 'embed', 'media', 'hls' ), true ) ? $source['kind'] : 'embed';
			$label     = isset( $source['label'] ) ? sanitize_text_field( $source['label'] ) : '';
			$subtitles = isset( $source['subtitles'] ) ? $source['subtitles'] : array();
			$clean[] = array(
				'label'    => $label ? $label : __( 'Kaynak', 'namevt-anime-core' ),
				'url'      => $url,
				'kind'     => $kind,
				'language' => isset( $source['language'] ) ? sanitize_text_field( $source['language'] ) : '',
				'audio'    => isset( $source['audio'] ) ? sanitize_text_field( $source['audio'] ) : '',
				'subtitles' => self::sanitize_subtitles( $subtitles ),
			);
		}

		return array_values( $clean );
	}

	/**
	 * Sorts seasons and episodes predictably in admin queries.
	 *
	 * @param WP_Query $query Query instance.
	 * @return void
	 */
	public static function order_linked_content( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$post_type = $query->get( 'post_type' );
		if ( 'nva_season' === $post_type ) {
			$query->set( 'meta_key', '_nva_sort_order' );
			$query->set( 'orderby', 'meta_value_num title' );
			$query->set( 'order', 'ASC' );
		} elseif ( 'nva_episode' === $post_type ) {
			$query->set( 'meta_key', '_nva_episode_number' );
			$query->set( 'orderby', 'meta_value_num' );
			$query->set( 'order', 'DESC' );
		}
	}

	/**
	 * Post type labels.
	 *
	 * @param string $singular Singular label.
	 * @param string $plural   Plural label.
	 * @return array
	 */
	private static function labels( $singular, $plural ) {
		return array(
			'name'                  => $plural,
			'singular_name'         => $singular,
			'add_new'               => __( 'Yeni Ekle', 'namevt-anime-core' ),
			'add_new_item'          => sprintf( __( 'Yeni %s Ekle', 'namevt-anime-core' ), $singular ),
			'edit_item'             => sprintf( __( '%s Düzenle', 'namevt-anime-core' ), $singular ),
			'new_item'              => sprintf( __( 'Yeni %s', 'namevt-anime-core' ), $singular ),
			'view_item'             => sprintf( __( '%s Görüntüle', 'namevt-anime-core' ), $singular ),
			'view_items'            => sprintf( __( '%s Görüntüle', 'namevt-anime-core' ), $plural ),
			'search_items'          => sprintf( __( '%s Ara', 'namevt-anime-core' ), $plural ),
			'not_found'             => __( 'İçerik bulunamadı.', 'namevt-anime-core' ),
			'not_found_in_trash'    => __( 'Çöpte içerik bulunamadı.', 'namevt-anime-core' ),
			'all_items'             => sprintf( __( 'Tüm %s', 'namevt-anime-core' ), $plural ),
			'archives'              => sprintf( __( '%s Arşivi', 'namevt-anime-core' ), $plural ),
			'attributes'            => sprintf( __( '%s Özellikleri', 'namevt-anime-core' ), $singular ),
			'item_published'        => sprintf( __( '%s yayımlandı.', 'namevt-anime-core' ), $singular ),
			'item_updated'          => sprintf( __( '%s güncellendi.', 'namevt-anime-core' ), $singular ),
			'featured_image'        => __( 'Kapak görseli', 'namevt-anime-core' ),
			'set_featured_image'    => __( 'Kapak görseli belirle', 'namevt-anime-core' ),
			'remove_featured_image' => __( 'Kapak görselini kaldır', 'namevt-anime-core' ),
			'use_featured_image'    => __( 'Kapak görseli olarak kullan', 'namevt-anime-core' ),
			'menu_name'             => $plural,
		);
	}

	/**
	 * Taxonomy labels.
	 *
	 * @param string $singular Singular label.
	 * @param string $plural   Plural label.
	 * @return array
	 */
	private static function taxonomy_labels( $singular, $plural ) {
		return array(
			'name'          => $plural,
			'singular_name' => $singular,
			'search_items'  => sprintf( __( '%s Ara', 'namevt-anime-core' ), $plural ),
			'all_items'     => sprintf( __( 'Tüm %s', 'namevt-anime-core' ), $plural ),
			'edit_item'     => sprintf( __( '%s Düzenle', 'namevt-anime-core' ), $singular ),
			'update_item'   => sprintf( __( '%s Güncelle', 'namevt-anime-core' ), $singular ),
			'add_new_item'  => sprintf( __( 'Yeni %s Ekle', 'namevt-anime-core' ), $singular ),
			'new_item_name' => sprintf( __( 'Yeni %s Adı', 'namevt-anime-core' ), $singular ),
			'menu_name'     => $plural,
		);
	}
}

/**
 * Returns an episode's sanitized video sources.
 *
 * @param int $episode_id Episode post ID.
 * @return array
 */
function nva_core_get_sources( $episode_id ) {
	return NVA_Core_Content::sanitize_sources( get_post_meta( absint( $episode_id ), '_nva_video_sources', true ) );
}

/**
 * Returns normalized allowed video hosts.
 *
 * @return array
 */
function nva_core_allowed_video_hosts() {
	$defaults = array( 'youtube.com', 'youtu.be', 'vimeo.com', 'dailymotion.com', 'streamable.com' );
	$hosts    = get_option( 'nva_core_allowed_video_hosts', $defaults );
	$hosts    = is_array( $hosts ) ? $hosts : preg_split( '/[\r\n,]+/', (string) $hosts );

	return array_values(
		array_unique(
			array_filter(
				array_map(
					static function ( $host ) {
						return strtolower( preg_replace( '/^www\./', '', sanitize_text_field( trim( $host ) ) ) );
					},
					$hosts
				)
			)
		)
	);
}

/**
 * Checks whether a parsed host is a domain or one of its subdomains.
 *
 * @param string $host   Parsed URL host.
 * @param string $domain Expected base domain.
 * @return bool
 */
function nva_core_host_matches_domain( $host, $domain ) {
	$host   = strtolower( rtrim( trim( (string) $host ), '.' ) );
	$domain = strtolower( trim( trim( (string) $domain ), '.' ) );
	if ( '' === $host || '' === $domain ) {
		return false;
	}

	return $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain;
}

/**
 * Resolves a supported premium provider from an HTTPS page URL.
 *
 * Keeping this decision in one place prevents validation, markup and asset
 * loading from drifting apart when a provider changes domains.
 *
 * @param string $url Provider page URL.
 * @return string Empty string, dailymotion or doodstream.
 */
function nva_core_get_premium_provider( $url ) {
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) || empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) ) {
		return '';
	}

	$providers = array(
		'dailymotion' => array( 'dailymotion.com', 'dai.ly' ),
		'doodstream'  => array( 'dood.watch', 'dood.video', 'dood.ws', 'dood.to', 'doodstream.com', 'playmogo.com' ),
	);

	/**
	 * Filters the exact provider domains supported by an authorized integration.
	 *
	 * @param array $providers Provider key => base-domain list.
	 * @param string $url      Original provider URL.
	 */
	$providers = apply_filters( 'nva_core_premium_provider_domains', $providers, $url );
	$host      = strtolower( rtrim( (string) $parts['host'], '.' ) );
	if ( ! is_array( $providers ) ) {
		return '';
	}

	foreach ( $providers as $provider => $domains ) {
		if ( ! in_array( $provider, array( 'dailymotion', 'doodstream' ), true ) ) {
			continue;
		}
		foreach ( (array) $domains as $domain ) {
			if ( nva_core_host_matches_domain( $host, $domain ) ) {
				return sanitize_key( $provider );
			}
		}
	}

	return '';
}

/**
 * Returns a provider-neutral source label for public player surfaces.
 *
 * The stored editorial label is intentionally left unchanged so administrators
 * can still identify the provider in wp-admin. Only rendered frontend copies
 * pass through this helper.
 *
 * @param string $label Stored source label.
 * @return string
 */
function nva_core_get_public_source_label( $label ) {
	$label = sanitize_text_field( (string) $label );
	if ( preg_match( '/(?:daily[\s._-]*motion(?:\.com)?|dai\.ly|dood(?:[\s._-]*stream(?:\.com)?|\.(?:watch|video|ws|to|so|la|sh|re|pm))?|playmogo(?:\.com)?)/iu', $label ) ) {
		return __( 'Premium Kaynak', 'namevt-anime-core' );
	}

	return '' !== $label ? $label : __( 'Video Kaynağı', 'namevt-anime-core' );
}

/**
 * Validates a source URL against local-media and host rules.
 *
	 * @param string $url  Source URL.
	 * @param string $kind Source kind.
	 * @return bool
 */
function nva_core_is_source_allowed( $url, $kind = 'embed' ) {
	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) || empty( $parts['scheme'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
		return false;
	}
	$scheme           = strtolower( $parts['scheme'] );
	$host             = strtolower( preg_replace( '/^www\./', '', $parts['host'] ) );
	$premium_provider = nva_core_get_premium_provider( $url );

	if ( 'premium' === $kind ) {
		return (bool) get_option( 'nva_core_premium_servers', false ) && '' !== $premium_provider;
	}
	if ( ! in_array( $kind, array( 'media', 'hls', 'embed' ), true ) ) {
		return false;
	}

	if ( in_array( $kind, array( 'media', 'hls' ), true ) && ! nva_core_is_direct_source_type( $url, $kind ) ) {
		return false;
	}

	$site_host   = strtolower( preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	$site_scheme = strtolower( (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) );
	if ( in_array( $kind, array( 'media', 'hls' ), true ) && $site_host === $host && get_option( 'nva_core_allow_local_media', 1 ) ) {
		return 'https' !== $site_scheme || 'https' === $scheme;
	}
	if ( 'https' !== $scheme ) {
		return false;
	}

	foreach ( nva_core_allowed_video_hosts() as $allowed ) {
		if ( $host === $allowed || substr( $host, -strlen( '.' . $allowed ) ) === '.' . $allowed ) {
			return true;
		}
	}

	return false;
}

/**
 * Restricts direct player resources to expected file types.
 *
 * Signed query parameters are preserved, but the URL path must still expose a
 * supported extension. Integrations with an authorized API may extend this
 * decision through the filter without changing the theme.
 *
	 * @param string $url  Direct resource URL.
	 * @param string $kind Resource kind.
	 * @return bool
 */
function nva_core_is_direct_source_type( $url, $kind ) {
	$path      = (string) wp_parse_url( $url, PHP_URL_PATH );
	$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$allowed   = array(
		'media' => array( 'mp4', 'm4v', 'webm', 'ogv', 'ogg' ),
		'hls'   => array( 'm3u8' ),
	);
	$is_valid = isset( $allowed[ $kind ] ) && in_array( $extension, $allowed[ $kind ], true );

	/**
	 * Filters direct media type validation for an authorized integration.
	 *
	 * @param bool   $is_valid Whether the URL passed the built-in extension rule.
	 * @param string $url      Resource URL.
	 * @param string $kind     Resource kind.
	 */
	return (bool) apply_filters( 'nva_core_is_direct_source_type', $is_valid, $url, $kind );
}

/**
 * Sanitizes the optional global native-player intro URL.
 *
 * The intro must be a direct HTTPS MP4 on either the current site (when local
 * media is enabled) or an administrator-approved video host. Validation is
 * deliberately URL-only and never performs a server-side request.
 *
 * @param mixed $value Raw option value.
 * @return string Sanitized URL or an empty string when rejected.
 */
function nva_core_sanitize_intro_url( $value ) {
	$url = esc_url_raw( trim( (string) $value ), array( 'https' ) );
	if ( '' === $url ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if (
		empty( $parts['scheme'] ) ||
		'https' !== strtolower( $parts['scheme'] ) ||
		empty( $parts['host'] ) ||
		empty( $parts['path'] ) ||
		isset( $parts['user'] ) ||
		isset( $parts['pass'] ) ||
		'mp4' !== strtolower( pathinfo( $parts['path'], PATHINFO_EXTENSION ) )
	) {
		return '';
	}

	$host      = strtolower( preg_replace( '/^www\./', '', rtrim( $parts['host'], '.' ) ) );
	$site_host = strtolower( preg_replace( '/^www\./', '', rtrim( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '.' ) ) );
	if ( '' !== $site_host && $site_host === $host && get_option( 'nva_core_allow_local_media', 1 ) ) {
		return $url;
	}

	foreach ( nva_core_allowed_video_hosts() as $allowed ) {
		if ( nva_core_host_matches_domain( $host, $allowed ) ) {
			return $url;
		}
	}

	return '';
}

/**
 * Converts common public video URLs to deterministic, privacy-aware embed URLs.
 *
 * This avoids relying on a remote oEmbed request during playback while still
 * keeping the administrator-entered URL subject to the host allowlist.
 *
 * @param string $url Approved source URL.
 * @return string
 */
function nva_core_normalize_embed_url( $url ) {
	$parts = wp_parse_url( $url );
	$host  = isset( $parts['host'] ) ? strtolower( preg_replace( '/^www\./', '', $parts['host'] ) ) : '';
	$path  = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
	$id    = '';

	if ( 'youtu.be' === $host ) {
		$id = strtok( $path, '/' );
	} elseif ( in_array( $host, array( 'youtube.com', 'm.youtube.com' ), true ) ) {
		if ( 0 === strpos( $path, 'embed/' ) || 0 === strpos( $path, 'shorts/' ) ) {
			$path_parts = explode( '/', $path );
			$id         = isset( $path_parts[1] ) ? $path_parts[1] : '';
		} elseif ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
			$id = isset( $query['v'] ) ? $query['v'] : '';
		}

		if ( preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $id );
		}
	} elseif ( 'vimeo.com' === $host && preg_match( '/^(?:video\/)?([0-9]+)$/', $path, $matches ) ) {
		return 'https://player.vimeo.com/video/' . rawurlencode( $matches[1] );
	} elseif ( nva_core_host_matches_domain( $host, 'dailymotion.com' ) && preg_match( '#^(?:embed/)?video/([A-Za-z0-9]{4,64})#i', $path, $matches ) ) {
		return 'https://www.dailymotion.com/embed/video/' . rawurlencode( $matches[1] );
	} elseif ( 'dai.ly' === $host && preg_match( '#^([A-Za-z0-9]{4,64})#', $path, $matches ) ) {
		return 'https://www.dailymotion.com/embed/video/' . rawurlencode( $matches[1] );
	} elseif ( 'streamable.com' === $host && preg_match( '/^([A-Za-z0-9]+)$/', $path, $matches ) ) {
		return 'https://streamable.com/e/' . rawurlencode( $matches[1] );
	}

	if ( preg_match( '/^[A-Za-z0-9_-]{6,20}$/', $id ) ) {
		return 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $id );
	}

	return '';
}

/**
 * Builds the theme-owned control surface for an authorized direct stream.
 *
	 * @param array $source Sanitized and authorized source row.
	 * @return string
 */
function nva_core_get_native_player_markup( $source, $premium_provider = '' ) {
	$subtitles = array();
	foreach ( $source['subtitles'] as $subtitle ) {
		$url = NVA_Core_Content::get_webvtt_attachment_url( isset( $subtitle['attachment_id'] ) ? $subtitle['attachment_id'] : 0 );
		if ( $url ) {
			$subtitle['url'] = $url;
			$subtitles[]     = $subtitle;
		}
	}
	$needs_cors = 'hls' === $source['kind'];
	$icon       = static function ( $name ) {
		return function_exists( 'nva_icon' ) ? nva_icon( $name ) : '';
	};
	$menu_header = static function ( $title, $back ) use ( $icon ) {
		?>
		<header class="nva-player-menu__header">
			<button type="button" data-nva-settings-back="<?php echo esc_attr( $back ); ?>" aria-label="<?php esc_attr_e( 'Geri dön', 'namevt-anime-core' ); ?>"><?php echo $icon( 'chevron-l' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<span><?php echo esc_html( $title ); ?></span>
		</header>
		<?php
	};
	$menu_choice = static function ( $setting, $value, $label, $data_label = '' ) {
		?>
		<button class="nva-player-menu__choice" type="button" role="radio" aria-checked="false" data-nva-setting-option="<?php echo esc_attr( $setting ); ?>" data-value="<?php echo esc_attr( $value ); ?>" <?php echo $data_label ? 'data-label="' . esc_attr( $data_label ) . '"' : ''; ?>>
			<span class="nva-player-menu__check" aria-hidden="true"></span>
			<span><?php echo esc_html( $label ); ?></span>
		</button>
		<?php
	};
	$menu_row = static function ( $view, $label, $summary_key, $summary, $icon_name = 'sliders', $entry = '', $disabled = false ) use ( $icon ) {
		?>
		<button class="nva-player-menu__row" type="button" data-nva-settings-open="<?php echo esc_attr( $view ); ?>" <?php echo $entry ? 'data-nva-menu-entry="' . esc_attr( $entry ) . '"' : ''; ?> <?php disabled( $disabled ); ?>>
			<?php echo $icon( $icon_name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="nva-player-menu__label"><?php echo esc_html( $label ); ?></span>
			<span class="nva-player-menu__value" data-nva-setting-summary="<?php echo esc_attr( $summary_key ); ?>"><?php echo esc_html( $summary ); ?></span>
			<?php echo $icon( 'chevron-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
		<?php
	};

	ob_start();
	?>
	<div class="nva-native-player" data-nva-native-player data-stream-kind="<?php echo esc_attr( $source['kind'] ); ?>" data-stream-url="<?php echo esc_url( $source['url'] ); ?>" data-source-label="<?php echo esc_attr( $source['label'] ); ?>" <?php echo $premium_provider ? 'data-premium-provider="' . esc_attr( $premium_provider ) . '"' : ''; ?>>
		<video class="nva-native-player__video" data-nva-video preload="metadata" playsinline tabindex="0" <?php echo $needs_cors ? 'crossorigin="anonymous"' : ''; ?>>
			<?php foreach ( $subtitles as $subtitle ) : ?>
				<track kind="subtitles" src="<?php echo esc_url( $subtitle['url'] ); ?>" srclang="<?php echo esc_attr( $subtitle['language'] ); ?>" label="<?php echo esc_attr( $subtitle['label'] ); ?>" <?php echo $subtitle['default'] ? 'default' : ''; ?>>
			<?php endforeach; ?>
		</video>
		<div class="nva-native-player__captions nva-native-player__captions--top" data-nva-caption-display-top hidden aria-live="polite"></div>
		<div class="nva-native-player__captions" data-nva-caption-display hidden aria-live="polite"></div>

		<button class="nva-native-player__big-play" type="button" data-nva-big-play aria-label="<?php esc_attr_e( 'Videoyu oynat', 'namevt-anime-core' ); ?>">
			<?php echo $icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>

		<div class="nva-native-player__status" data-nva-player-status hidden role="status" aria-live="polite">
			<span class="nva-native-player__spinner" aria-hidden="true"></span>
			<span data-nva-status-text><?php esc_html_e( 'Video hazırlanıyor…', 'namevt-anime-core' ); ?></span>
		</div>

		<div class="nva-native-player__error" data-nva-player-error hidden role="alert">
			<?php echo $icon( 'alert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<strong><?php esc_html_e( 'Bu kaynak oynatılamadı', 'namevt-anime-core' ); ?></strong>
			<span data-nva-error-text><?php esc_html_e( 'Kaynağı veya bağlantı izinlerini kontrol edin.', 'namevt-anime-core' ); ?></span>
			<button type="button" data-nva-try-next hidden><?php esc_html_e( 'Sonraki Kaynağı Dene', 'namevt-anime-core' ); ?></button>
		</div>

		<div class="nva-native-player__chrome" data-nva-player-chrome>
			<label class="nva-native-player__seek">
				<span class="screen-reader-text"><?php esc_html_e( 'Video konumu', 'namevt-anime-core' ); ?></span>
				<span class="nva-native-player__chapters" aria-hidden="true">
					<span data-nva-intro-marker hidden></span>
					<span data-nva-ending-marker hidden></span>
				</span>
				<input type="range" min="0" max="100" value="0" step="0.05" data-nva-seek aria-label="<?php esc_attr_e( 'Video konumu', 'namevt-anime-core' ); ?>">
			</label>
			<div class="nva-native-player__controls">
				<button type="button" data-nva-play aria-label="<?php esc_attr_e( 'Oynat', 'namevt-anime-core' ); ?>"><span data-nva-icon-play><?php echo $icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span data-nva-icon-pause hidden><?php echo $icon( 'pause' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></button>
				<button class="nva-native-player__skip" type="button" data-nva-rewind aria-label="<?php esc_attr_e( 'Geri sar', 'namevt-anime-core' ); ?>"><?php echo $icon( 'rewind' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-nva-skip-label>5</span></button>
				<button class="nva-native-player__skip" type="button" data-nva-forward aria-label="<?php esc_attr_e( 'İleri sar', 'namevt-anime-core' ); ?>"><?php echo $icon( 'forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-nva-skip-label>5</span></button>
				<div class="nva-native-player__volume">
					<button type="button" data-nva-mute aria-label="<?php esc_attr_e( 'Sesi kapat', 'namevt-anime-core' ); ?>"><span data-nva-icon-volume><?php echo $icon( 'volume' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span data-nva-icon-muted hidden><?php echo $icon( 'volume-x' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span></button>
					<input type="range" min="0" max="1" value="1" step="0.05" data-nva-volume aria-label="<?php esc_attr_e( 'Ses düzeyi', 'namevt-anime-core' ); ?>">
				</div>
				<span class="nva-native-player__time"><span data-nva-current-time>00:00</span><i>/</i><span data-nva-duration>00:00</span></span>
				<span class="nva-native-player__spacer"></span>
				<span class="nva-native-player__title"><strong data-nva-player-title><?php echo esc_html( $source['label'] ); ?></strong><span data-nva-player-episode></span></span>
				<button type="button" data-nva-episodes-toggle aria-expanded="false" aria-label="<?php esc_attr_e( 'Sezon ve bölümler', 'namevt-anime-core' ); ?>"><?php echo $icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" data-nva-settings-toggle aria-expanded="false" aria-label="<?php esc_attr_e( 'Oynatıcı ayarları', 'namevt-anime-core' ); ?>"><?php echo $icon( 'gear' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" data-nva-player-fullscreen aria-label="<?php esc_attr_e( 'Tam ekran', 'namevt-anime-core' ); ?>"><?php echo $icon( 'expand' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		</div>

		<div class="nva-native-player__legacy-selects" aria-hidden="true">
			<label class="nva-native-player__select" data-nva-audio-wrap hidden><span><?php esc_html_e( 'Ses', 'namevt-anime-core' ); ?></span><select data-nva-audio-select tabindex="-1" aria-label="<?php esc_attr_e( 'Ses parçası', 'namevt-anime-core' ); ?>"></select></label>
			<label class="nva-native-player__select" data-nva-caption-wrap <?php echo $subtitles ? '' : 'hidden'; ?>><span><?php esc_html_e( 'Altyazı', 'namevt-anime-core' ); ?></span><select data-nva-caption-select tabindex="-1" aria-label="<?php esc_attr_e( 'Altyazı', 'namevt-anime-core' ); ?>"><option value="-1"><?php esc_html_e( 'Altyazı Kapalı', 'namevt-anime-core' ); ?></option></select></label>
			<label class="nva-native-player__select" data-nva-quality-wrap hidden><span><?php esc_html_e( 'Kalite', 'namevt-anime-core' ); ?></span><select data-nva-quality-select tabindex="-1" aria-label="<?php esc_attr_e( 'Video kalitesi', 'namevt-anime-core' ); ?>"><option value="-1"><?php esc_html_e( 'Otomatik', 'namevt-anime-core' ); ?></option></select></label>
			<label class="nva-native-player__select"><span><?php esc_html_e( 'Hız', 'namevt-anime-core' ); ?></span><select data-nva-speed tabindex="-1" aria-label="<?php esc_attr_e( 'Oynatma hızı', 'namevt-anime-core' ); ?>"><option value="0.5">0.5×</option><option value="0.75">0.75×</option><option value="1" selected>1×</option><option value="1.05">1.05×</option><option value="1.1">1.10×</option><option value="1.15">1.15×</option><option value="1.2">1.20×</option><option value="1.25">1.25×</option><option value="1.5">1.5×</option><option value="2">2×</option></select></label>
		</div>

		<div class="nva-player-settings" data-nva-settings-panel data-current-view="root" role="dialog" aria-label="<?php esc_attr_e( 'Oynatıcı ayarları', 'namevt-anime-core' ); ?>" hidden>
			<section class="nva-player-menu__view" data-nva-settings-view="root">
				<h2 class="screen-reader-text"><?php esc_html_e( 'Oynatıcı ayarları', 'namevt-anime-core' ); ?></h2>
				<?php $menu_row( 'ratio', __( 'Aspect Ratio', 'namevt-anime-core' ), 'ratio', __( 'Default', 'namevt-anime-core' ), 'picture-in-picture' ); ?>
				<?php $menu_row( 'speed', __( 'Hız', 'namevt-anime-core' ), 'speed', __( 'Normal', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'quality', __( 'Kalite', 'namevt-anime-core' ), 'quality', __( 'Otomatik', 'namevt-anime-core' ), 'sliders', 'quality', true ); ?>
				<?php $menu_row( 'audio', __( 'Ses', 'namevt-anime-core' ), 'audio', __( 'Varsayılan', 'namevt-anime-core' ), 'sliders', 'audio', true ); ?>
				<?php $menu_row( 'caption', __( 'Alt Yazı Grubu', 'namevt-anime-core' ), 'caption', __( 'Kapalı', 'namevt-anime-core' ), 'sliders', 'caption', true ); ?>
				<?php $menu_row( 'subtitles', __( 'Alt Yazı', 'namevt-anime-core' ), 'subtitles', __( 'Ayarları', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'player', __( 'Oynatıcı Ayarları', 'namevt-anime-core' ), 'player', __( 'Yönet', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'filters', __( 'Video Filtre', 'namevt-anime-core' ), 'filter', __( 'Kapalı', 'namevt-anime-core' ) ); ?>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="ratio" hidden>
				<?php $menu_header( __( 'Aspect Ratio', 'namevt-anime-core' ), 'root' ); ?>
				<?php $menu_choice( 'ratio', 'default', __( 'Default', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'ratio', '4:3', '4:3' ); ?>
				<?php $menu_choice( 'ratio', '16:9', '16:9' ); ?>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="speed" hidden>
				<?php $menu_header( __( 'Hız', 'namevt-anime-core' ), 'root' ); ?>
				<?php $menu_choice( 'speed', '0.5', '0.5' ); ?>
				<?php $menu_choice( 'speed', '0.75', '0.75' ); ?>
				<?php $menu_choice( 'speed', '1', __( 'Normal', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'speed', '1.05', '1.05' ); ?>
				<?php $menu_choice( 'speed', '1.1', '1.10' ); ?>
				<?php $menu_choice( 'speed', '1.15', '1.15' ); ?>
				<?php $menu_choice( 'speed', '1.2', '1.20' ); ?>
				<?php $menu_choice( 'speed', '1.25', '1.25' ); ?>
				<?php $menu_choice( 'speed', '1.5', '1.5' ); ?>
				<?php $menu_choice( 'speed', '2', '2' ); ?>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="quality" hidden>
				<?php $menu_header( __( 'Kalite', 'namevt-anime-core' ), 'root' ); ?>
				<div role="radiogroup" aria-label="<?php esc_attr_e( 'Video kalitesi', 'namevt-anime-core' ); ?>" data-nva-quality-options></div>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="audio" hidden>
				<?php $menu_header( __( 'Ses', 'namevt-anime-core' ), 'root' ); ?>
				<div role="radiogroup" aria-label="<?php esc_attr_e( 'Ses parçası', 'namevt-anime-core' ); ?>" data-nva-audio-options></div>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="caption" hidden>
				<?php $menu_header( __( 'Alt Yazı Grubu', 'namevt-anime-core' ), 'root' ); ?>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Görünüm', 'namevt-anime-core' ); ?></span>
					<label class="nva-player-switch"><input type="checkbox" data-nva-setting-toggle="captionsVisible" aria-label="<?php esc_attr_e( 'Altyazı görünümünü aç veya kapat', 'namevt-anime-core' ); ?>"><span aria-hidden="true"></span></label>
				</div>
				<div role="radiogroup" aria-label="<?php esc_attr_e( 'Altyazı dili', 'namevt-anime-core' ); ?>" data-nva-caption-options></div>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="subtitles" hidden>
				<?php $menu_header( __( 'Alt Yazı', 'namevt-anime-core' ), 'root' ); ?>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Yazı Boyutu', 'namevt-anime-core' ); ?></span>
					<output data-nva-setting-output="captionSize">50px</output>
					<input type="range" min="18" max="72" step="1" value="50" data-nva-setting-range="captionSize" aria-label="<?php esc_attr_e( 'Altyazı yazı boyutu', 'namevt-anime-core' ); ?>">
				</div>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Kenar Boşluğu', 'namevt-anime-core' ); ?></span>
					<output data-nva-setting-output="captionOffset">20px</output>
					<input type="range" min="0" max="80" step="1" value="20" data-nva-setting-range="captionOffset" aria-label="<?php esc_attr_e( 'Altyazı kenar boşluğu', 'namevt-anime-core' ); ?>">
				</div>
				<?php $menu_row( 'caption-color', __( 'Yazı Rengi', 'namevt-anime-core' ), 'captionColor', __( 'Beyaz', 'namevt-anime-core' ) ); ?>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Arka Plan', 'namevt-anime-core' ); ?></span>
					<label class="nva-player-switch"><input type="checkbox" data-nva-setting-toggle="captionBackground" aria-label="<?php esc_attr_e( 'Altyazı arka planını aç veya kapat', 'namevt-anime-core' ); ?>"><span aria-hidden="true"></span></label>
				</div>
				<?php $menu_row( 'caption-font', __( 'Yazı Tipi', 'namevt-anime-core' ), 'captionFont', 'Palatino' ); ?>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Metin Gölgesi', 'namevt-anime-core' ); ?></span>
					<label class="nva-player-switch"><input type="checkbox" data-nva-setting-toggle="captionShadow" aria-label="<?php esc_attr_e( 'Altyazı metin gölgesini aç veya kapat', 'namevt-anime-core' ); ?>"><span aria-hidden="true"></span></label>
				</div>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Kalın Metin', 'namevt-anime-core' ); ?></span>
					<label class="nva-player-switch"><input type="checkbox" data-nva-setting-toggle="captionBold" aria-label="<?php esc_attr_e( 'Kalın altyazıyı aç veya kapat', 'namevt-anime-core' ); ?>"><span aria-hidden="true"></span></label>
				</div>
				<button class="nva-player-menu__action" type="button" data-nva-caption-reset><?php esc_html_e( 'Ayarları Sıfırla', 'namevt-anime-core' ); ?></button>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="caption-color" hidden>
				<?php $menu_header( __( 'Yazı Rengi', 'namevt-anime-core' ), 'subtitles' ); ?>
				<?php $menu_choice( 'captionColor', '#ffffff', __( 'Beyaz', 'namevt-anime-core' ), __( 'Beyaz', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'captionColor', '#ffd400', __( 'Sarı', 'namevt-anime-core' ), __( 'Sarı', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'captionColor', '#4deaff', __( 'Camgöbeği', 'namevt-anime-core' ), __( 'Camgöbeği', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'captionColor', '#6dff75', __( 'Yeşil', 'namevt-anime-core' ), __( 'Yeşil', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'captionColor', '#ff4b4b', __( 'Kırmızı', 'namevt-anime-core' ), __( 'Kırmızı', 'namevt-anime-core' ) ); ?>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="caption-font" hidden>
				<?php $menu_header( __( 'Yazı Tipi', 'namevt-anime-core' ), 'subtitles' ); ?>
				<?php foreach ( array( 'Arial', 'Times New Roman', 'Courier New', 'Georgia', 'Verdana', 'Tahoma', 'Palatino', 'Comic Sans MS', 'Trebuchet MS', 'Garamond' ) as $font_name ) : ?>
					<?php $menu_choice( 'captionFont', $font_name, $font_name ); ?>
				<?php endforeach; ?>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="player" hidden>
				<?php $menu_header( __( 'Oynatıcı Ayarları', 'namevt-anime-core' ), 'root' ); ?>
				<div class="nva-player-menu__setting">
					<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'İleri-Geri Aralığı', 'namevt-anime-core' ); ?></span>
					<output data-nva-setting-output="skipSeconds">5sn</output>
					<input type="range" min="5" max="30" step="5" value="5" data-nva-setting-range="skipSeconds" aria-label="<?php esc_attr_e( 'İleri geri atlama aralığı', 'namevt-anime-core' ); ?>">
				</div>
				<?php foreach ( array(
					'numberSeek'     => __( 'Sayılar ile Zaman Atlama', 'namevt-anime-core' ),
					'autoSkip'       => __( 'Intro & Ending Otomatik Atla', 'namevt-anime-core' ),
					'autoNext'       => __( 'Sonraki Bölüme Otomatik Geç', 'namevt-anime-core' ),
					'autoFullscreen' => __( 'Otomatik Tam Ekran', 'namevt-anime-core' ),
				) as $toggle_key => $toggle_label ) : ?>
					<div class="nva-player-menu__setting">
						<?php echo $icon( 'sliders' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $toggle_label ); ?></span>
						<label class="nva-player-switch"><input type="checkbox" data-nva-setting-toggle="<?php echo esc_attr( $toggle_key ); ?>" aria-label="<?php echo esc_attr( $toggle_label ); ?>"><span aria-hidden="true"></span></label>
					</div>
				<?php endforeach; ?>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="filters" hidden>
				<?php $menu_header( __( 'Video Filtre', 'namevt-anime-core' ), 'root' ); ?>
				<?php $menu_row( 'filter-cinematic', __( 'Cinematic', 'namevt-anime-core' ), 'filterCinematic', __( 'Yönet', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'filter-vintage', __( 'Vintage', 'namevt-anime-core' ), 'filterVintage', __( 'Yönet', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'filter-mood', __( 'Mood', 'namevt-anime-core' ), 'filterMood', __( 'Yönet', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'filter-style', __( 'Style', 'namevt-anime-core' ), 'filterStyle', __( 'Yönet', 'namevt-anime-core' ) ); ?>
				<?php $menu_row( 'filter-color', __( 'Color', 'namevt-anime-core' ), 'filterColor', __( 'Yönet', 'namevt-anime-core' ) ); ?>
				<button class="nva-player-menu__action nva-player-menu__action--danger" type="button" role="radio" aria-checked="false" data-nva-setting-option="filter" data-value="none" data-label="<?php esc_attr_e( 'Kapalı', 'namevt-anime-core' ); ?>"><?php esc_html_e( 'Filtreyi Kapat', 'namevt-anime-core' ); ?></button>
			</section>

			<section class="nva-player-menu__view" data-nva-settings-view="filter-cinematic" hidden>
				<?php $menu_header( __( 'Cinematic', 'namevt-anime-core' ), 'filters' ); ?>
				<?php $menu_choice( 'filter', 'hollywood', __( 'Hollywood', 'namevt-anime-core' ), __( 'Hollywood', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'filter', 'film-noir', __( 'Film Noir', 'namevt-anime-core' ), __( 'Film Noir', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'filter', 'blockbuster', __( 'Blockbuster', 'namevt-anime-core' ), __( 'Blockbuster', 'namevt-anime-core' ) ); ?>
			</section>
			<section class="nva-player-menu__view" data-nva-settings-view="filter-vintage" hidden>
				<?php $menu_header( __( 'Vintage', 'namevt-anime-core' ), 'filters' ); ?>
				<?php $menu_choice( 'filter', 'old-film', __( 'Old Film', 'namevt-anime-core' ), __( 'Old Film', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'filter', 'vhs', 'VHS', 'VHS' ); ?>
			</section>
			<section class="nva-player-menu__view" data-nva-settings-view="filter-mood" hidden>
				<?php $menu_header( __( 'Mood', 'namevt-anime-core' ), 'filters' ); ?>
				<?php $menu_choice( 'filter', 'romance', __( 'Romance', 'namevt-anime-core' ), __( 'Romance', 'namevt-anime-core' ) ); ?>
			</section>
			<section class="nva-player-menu__view" data-nva-settings-view="filter-style" hidden>
				<?php $menu_header( __( 'Style', 'namevt-anime-core' ), 'filters' ); ?>
				<?php $menu_choice( 'filter', 'anime', __( 'Anime', 'namevt-anime-core' ), __( 'Anime', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'filter', 'comic', __( 'Comic', 'namevt-anime-core' ), __( 'Comic', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'filter', 'cartoon', __( 'Cartoon', 'namevt-anime-core' ), __( 'Cartoon', 'namevt-anime-core' ) ); ?>
			</section>
			<section class="nva-player-menu__view" data-nva-settings-view="filter-color" hidden>
				<?php $menu_header( __( 'Color', 'namevt-anime-core' ), 'filters' ); ?>
				<?php $menu_choice( 'filter', 'warm', __( 'Warm', 'namevt-anime-core' ), __( 'Warm', 'namevt-anime-core' ) ); ?>
				<?php $menu_choice( 'filter', 'high-contrast', __( 'High Contrast', 'namevt-anime-core' ), __( 'High Contrast', 'namevt-anime-core' ) ); ?>
			</section>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Builds safe player markup for an administrator-approved source.
 *
 * @param array $source Sanitized source row.
 * @return string
 */
function nva_core_get_source_markup( $source ) {
	$source = NVA_Core_Content::sanitize_sources( array( $source ) );
	if ( empty( $source[0] ) ) {
		return '';
	}

	$source            = $source[0];
	$source['label']   = nva_core_get_public_source_label( $source['label'] );
	$detected_provider = nva_core_get_premium_provider( $source['url'] );
	$premium_provider  = get_option( 'nva_core_premium_servers', false ) ? $detected_provider : '';

	/*
	 * A Dailymotion page URL is not a direct MP4 file. When the optional
	 * extension integration is disabled, keep the editorial row usable by
	 * falling back to Dailymotion's HTTPS embed instead of silently removing it.
	 */
	if ( ! $premium_provider && 'dailymotion' === $detected_provider && in_array( $source['kind'], array( 'media', 'hls' ), true ) ) {
		$source['kind'] = 'embed';
	}
	if ( ! nva_core_is_source_allowed( $source['url'], $premium_provider ? 'premium' : $source['kind'] ) ) {
		return '';
	}

	if ( $premium_provider ) {
		$source['kind'] = 'premium';
		return nva_core_get_native_player_markup( $source, $premium_provider );
	}

	if ( in_array( $source['kind'], array( 'media', 'hls' ), true ) ) {
		return nva_core_get_native_player_markup( $source );
	}

	$normalized_url = nva_core_normalize_embed_url( $source['url'] );
	$embed_url      = $normalized_url ? $normalized_url : $source['url'];
	$sandbox        = $normalized_url
		? 'allow-scripts allow-same-origin allow-presentation'
		: 'allow-scripts allow-same-origin allow-presentation allow-forms';

	/*
	 * Do not run remote oEmbed discovery while WordPress is generating the
	 * watch page. Generic providers are already HTTPS/allowlist-checked above,
	 * and their administrator-supplied embed URL can be rendered directly.
	 */
	$embed = sprintf(
		'<iframe src="%1$s" title="%2$s" loading="lazy" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" sandbox="%3$s"></iframe>',
		esc_url( $embed_url ),
		esc_attr( $source['label'] ),
		esc_attr( $sandbox )
	);

	$allowed_html = array(
		'iframe' => array(
			'src'            => true,
			'class'          => true,
			'id'             => true,
			'title'          => true,
			'width'          => true,
			'height'         => true,
			'frameborder'    => true,
			'allow'          => true,
			'allowfullscreen'=> true,
			'loading'        => true,
			'referrerpolicy' => true,
			'sandbox'        => true,
		),
		'video' => array(
			'id'       => true,
			'class'    => true,
			'src'      => true,
			'type'     => true,
			'controls' => true,
			'preload'  => true,
			'poster'   => true,
			'width'    => true,
			'height'   => true,
			'playsinline' => true,
			'style'    => true,
		),
		'source' => array(
			'src'  => true,
			'type' => true,
		),
		'div' => array( 'class' => true, 'style' => true ),
	);

	return wp_kses( $embed, $allowed_html );
}
