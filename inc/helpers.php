<?php
/**
 * Shared template helpers.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns a provider-neutral source label for public theme surfaces.
 *
 * The original label remains stored for administrators. This fallback also
 * protects the theme when it is briefly used with an older Core version.
 *
 * @param string $label Stored source label.
 * @return string
 */
function nva_public_source_label( $label ) {
	if ( function_exists( 'nva_core_get_public_source_label' ) ) {
		return nva_core_get_public_source_label( $label );
	}

	$label = sanitize_text_field( (string) $label );
	if ( preg_match( '/(?:daily[\s._-]*motion(?:\.com)?|dai\.ly|dood(?:[\s._-]*stream(?:\.com)?|\.(?:watch|video|ws|to|so|la|sh|re|pm))?|playmogo(?:\.com)?)/iu', $label ) ) {
		return __( 'Premium Kaynak', 'namevt-anime' );
	}

	return '' !== $label ? $label : __( 'Video Kaynağı', 'namevt-anime' );
}

/**
 * Returns the bundled, license-safe placeholder.
 *
 * @return string
 */
function nva_placeholder_url() {
	$custom = absint( get_theme_mod( 'nva_default_cover', 0 ) );
	if ( $custom ) {
		$url = wp_get_attachment_image_url( $custom, 'nva-poster' );
		if ( $url ) {
			return $url;
		}
	}
	return NVA_THEME_URI . '/assets/images/placeholder-poster.svg';
}

/**
 * Returns the best image URL for a post.
 *
 * @param int    $post_id Post ID.
 * @param string $size    Image size.
 * @param bool   $backdrop Prefer backdrop meta.
 * @return string
 */
function nva_image_url( $post_id, $size = 'nva-poster', $backdrop = false ) {
	$attachment_id = $backdrop ? absint( get_post_meta( $post_id, '_nva_backdrop_id', true ) ) : get_post_thumbnail_id( $post_id );
	if ( ! $attachment_id && $backdrop ) {
		$attachment_id = get_post_thumbnail_id( $post_id );
	}
	$url = $attachment_id ? wp_get_attachment_image_url( $attachment_id, $size ) : '';
	return $url ?: nva_placeholder_url();
}

/**
 * Returns a valid administrator-selected player poster attachment.
 *
 * @return int
 */
function nva_player_default_poster_attachment_id() {
	$attachment_id = absint( get_theme_mod( 'nva_player_default_poster', 0 ) );
	return $attachment_id && wp_attachment_is_image( $attachment_id ) ? $attachment_id : 0;
}

/**
 * Returns the poster shown before a native player starts.
 *
 * @param int $anime_id Linked anime ID.
 * @return string
 */
function nva_player_poster_url( $anime_id ) {
	$attachment_id = nva_player_default_poster_attachment_id();
	if ( $attachment_id ) {
		$url = wp_get_attachment_image_url( $attachment_id, 'nva-backdrop' );
		if ( $url ) {
			return $url;
		}
	}

	return nva_image_url( absint( $anime_id ), 'nva-backdrop', true );
}

/**
 * Returns the anime landscape image used by episode rows.
 *
 * The anime backdrop is preferred, followed by the anime featured cover.
 * The attachment ID keeps WordPress responsive image output available.
 *
 * @param int    $anime_id Linked anime ID.
 * @param string $context  Rendering context for child-theme filters.
 * @return int
 */
function nva_anime_landscape_image_attachment_id( $anime_id, $context = 'episode-row' ) {
	$anime_id      = absint( $anime_id );
	$attachment_id = 0;
	$candidates    = array(
		absint( get_post_meta( $anime_id, '_nva_backdrop_id', true ) ),
		absint( get_post_thumbnail_id( $anime_id ) ),
	);

	foreach ( $candidates as $candidate ) {
		if ( $candidate && wp_attachment_is_image( $candidate ) ) {
			$attachment_id = $candidate;
			break;
		}
	}

	$attachment_id = absint( apply_filters( 'nva_anime_landscape_image_attachment_id', $attachment_id, $anime_id, sanitize_key( $context ) ) );
	return $attachment_id && wp_attachment_is_image( $attachment_id ) ? $attachment_id : 0;
}

/**
 * Outputs a responsive image with a theme fallback.
 *
 * @param int    $post_id Post ID.
 * @param string $size    WordPress image size.
 * @param string $class   CSS class.
 * @param string $alt     Alt override.
 * @return void
 */
function nva_post_image( $post_id, $size = 'nva-poster', $class = '', $alt = '' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		echo wp_get_attachment_image(
			get_post_thumbnail_id( $post_id ),
			$size,
			false,
			array(
				'class'   => $class,
				'alt'     => $alt ?: get_the_title( $post_id ),
				'loading' => 'lazy',
			)
		);
		return;
	}
	?>
	<img class="<?php echo esc_attr( $class ); ?>" src="<?php echo esc_url( nva_placeholder_url() ); ?>" alt="<?php echo esc_attr( $alt ?: get_the_title( $post_id ) ); ?>" loading="lazy" width="480" height="680">
	<?php
}

/**
 * Returns the preferred landscape attachment for a home-page episode card.
 *
 * An anime-level promotional image overrides individual episode artwork on
 * the two wide home rails. Older content keeps the established episode then
 * anime-cover fallback without requiring a data migration.
 *
 * @param int  $episode_id      Episode post ID.
 * @param int  $anime_id        Linked anime ID, when it is already known.
 * @param bool $use_wide_image  Whether the anime-level wide image may override the episode artwork.
 * @return int
 */
function nva_episode_card_image_attachment_id( $episode_id, $anime_id = 0, $use_wide_image = false ) {
	$episode_id = absint( $episode_id );
	$anime_id   = $anime_id ? absint( $anime_id ) : nva_linked_anime_id( $episode_id );
	$candidates = array();
	if ( $use_wide_image ) {
		$candidates[] = absint( get_post_meta( $anime_id, '_nva_episode_card_image_id', true ) );
	}
	$candidates[] = absint( get_post_thumbnail_id( $episode_id ) );
	$candidates[] = absint( get_post_thumbnail_id( $anime_id ) );

	foreach ( $candidates as $attachment_id ) {
		if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
			return $attachment_id;
		}
	}

	return 0;
}

/**
 * Returns the linked anime for an episode or season.
 *
 * @param int $post_id Episode/season ID.
 * @return int
 */
function nva_linked_anime_id( $post_id ) {
	if ( 'nva_anime' === get_post_type( $post_id ) ) {
		return absint( $post_id );
	}
	return absint( get_post_meta( $post_id, '_nva_anime_id', true ) );
}

/**
 * Returns the post that owns the effective password for a singular entry.
 *
 * Seasons inherit their anime's protection. Episodes inherit a linked season's
 * password first, then the directly or season-linked anime password, when they
 * do not define an independent lock. This prevents child permalinks from
 * bypassing a protected catalog parent.
 *
 * @param int $post_id Anime or episode ID.
 * @return int Password owner post ID, or zero when no password is configured.
 */
function nva_password_owner_post_id( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return 0;
	}

	if ( '' !== (string) get_post_field( 'post_password', $post_id ) ) {
		return $post_id;
	}

	$post_type = get_post_type( $post_id );
	$anime_ids = array();
	if ( 'nva_episode' === $post_type ) {
		$season_id = absint( get_post_meta( $post_id, '_nva_season_id', true ) );
		if ( $season_id && 'nva_season' === get_post_type( $season_id ) ) {
			if ( '' !== (string) get_post_field( 'post_password', $season_id ) ) {
				return $season_id;
			}
			$anime_ids[] = absint( get_post_meta( $season_id, '_nva_anime_id', true ) );
		}
	}
	if ( in_array( $post_type, array( 'nva_season', 'nva_episode' ), true ) ) {
		array_unshift( $anime_ids, nva_linked_anime_id( $post_id ) );
	}

	foreach ( array_values( array_unique( array_filter( $anime_ids ) ) ) as $anime_id ) {
		if ( 'nva_anime' === get_post_type( $anime_id ) && '' !== (string) get_post_field( 'post_password', $anime_id ) ) {
			return $anime_id;
		}
	}

	return 0;
}

/**
 * Returns the post whose password must be supplied before singular content is rendered.
 *
 * @param int $post_id Anime or episode ID.
 * @return int Protected post ID, or zero when the visitor may continue.
 */
function nva_password_protected_post_id( $post_id ) {
	$password_owner = nva_password_owner_post_id( $post_id );
	return $password_owner && post_password_required( $password_owner ) ? $password_owner : 0;
}

/**
 * Builds the standard anonymous post-password form without embedding an owner ID.
 *
 * WordPress' default form uses `pwbox-{post_id}` as its DOM identifier. For an
 * episode protected by its season or anime that exposes the otherwise private
 * parent relationship. The postpass endpoint only needs the password value, so
 * a request-local, relationship-free identifier preserves the normal workflow.
 *
 * @return string Safe password form markup.
 */
function nva_password_form() {
	$field_id = wp_unique_id( 'nva-post-password-' );
	$action   = site_url( 'wp-login.php?action=postpass', 'login_post' );

	return sprintf(
		'<form action="%1$s" class="post-password-form" method="post"><p>%2$s</p><p><label for="%3$s">%4$s <input name="post_password" id="%3$s" type="password" spellcheck="false" autocomplete="current-password" size="20"></label> <input type="submit" name="Submit" value="%5$s"></p></form>',
		esc_url( $action ),
		esc_html__( 'Bu içerik parola korumalıdır. Görüntülemek için parolayı girin.', 'namevt-anime' ),
		esc_attr( $field_id ),
		esc_html__( 'Parola:', 'namevt-anime' ),
		esc_attr__( 'Gönder', 'namevt-anime' )
	);
}

/**
 * Builds a quoted CSS url() token without allowing the URL to end the string.
 *
 * @param string $url Absolute HTTP(S) asset URL.
 * @return string CSS value, or "none" when the URL is invalid.
 */
function nva_css_url_value( $url ) {
	$url = esc_url_raw( (string) $url, array( 'http', 'https' ) );
	if ( '' === $url ) {
		return 'none';
	}

	$url = str_replace(
		array( '\\', '"', "'", '(', ')' ),
		array( '%5C', '%22', '%27', '%28', '%29' ),
		$url
	);
	return 'url("' . $url . '")';
}

/**
 * Sorts posts by the first available numeric meta value.
 *
 * Querying with meta_key excludes posts where that optional field was never
 * stored. Sorting after the bounded query keeps those valid seasons/episodes
 * visible while preserving numeric ordering when metadata exists.
 *
 * @param WP_Post[] $posts     Posts to sort.
 * @param string[]  $meta_keys Numeric meta keys in fallback order.
 * @return WP_Post[]
 */
function nva_sort_posts_by_numeric_meta( $posts, $meta_keys ) {
	$meta_keys = array_values( array_filter( array_map( 'sanitize_key', (array) $meta_keys ) ) );
	usort(
		$posts,
		static function ( $left, $right ) use ( $meta_keys ) {
			$values = array();
			foreach ( array( $left, $right ) as $post ) {
				$value = null;
				foreach ( $meta_keys as $meta_key ) {
					$candidate = get_post_meta( $post->ID, $meta_key, true );
					if ( '' !== $candidate && is_numeric( $candidate ) ) {
						$value = (float) $candidate;
						break;
					}
				}
				$values[] = $value;
			}

			if ( null !== $values[0] || null !== $values[1] ) {
				if ( null === $values[0] ) {
					return 1;
				}
				if ( null === $values[1] ) {
					return -1;
				}
				if ( $values[0] !== $values[1] ) {
					return $values[0] < $values[1] ? -1 : 1;
				}
			}

			$title_order = strnatcasecmp( get_the_title( $left ), get_the_title( $right ) );
			return 0 !== $title_order ? $title_order : ( absint( $left->ID ) <=> absint( $right->ID ) );
		}
	);

	return $posts;
}

/**
 * Fetches seasons for an anime.
 *
 * @param int $anime_id Anime ID.
 * @return WP_Post[]
 */
function nva_get_seasons( $anime_id ) {
	static $request_cache = array();

	$anime_id = absint( $anime_id );
	if ( isset( $request_cache[ $anime_id ] ) ) {
		return $request_cache[ $anime_id ];
	}

	$seasons = get_posts(
		array(
			'post_type'      => 'nva_season',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => array(
				array(
					'key'     => '_nva_anime_id',
					'value'   => $anime_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	$seasons = array_values(
		array_filter(
			$seasons,
			static function ( $season ) {
				return $season instanceof WP_Post && ! nva_password_protected_post_id( $season->ID );
			}
		)
	);

	$request_cache[ $anime_id ] = nva_sort_posts_by_numeric_meta( $seasons, array( '_nva_sort_order', '_nva_season_number' ) );
	return $request_cache[ $anime_id ];
}

/**
 * Fetches episodes for an anime or season.
 *
 * @param int $anime_id  Anime ID.
 * @param int $season_id Optional season ID.
 * @param int $limit     Maximum rows.
 * @return WP_Post[]
 */
function nva_get_episodes( $anime_id, $season_id = 0, $limit = 200 ) {
	static $request_cache = array();

	$anime_id  = absint( $anime_id );
	$season_id = absint( $season_id );
	$limit     = max( 1, min( 500, absint( $limit ) ) );
	$cache_key = $anime_id . ':' . $season_id . ':' . $limit;
	if ( isset( $request_cache[ $cache_key ] ) ) {
		return $request_cache[ $cache_key ];
	}

	$meta_query = array(
		array(
			'key'     => '_nva_anime_id',
			'value'   => $anime_id,
			'compare' => '=',
			'type'    => 'NUMERIC',
		),
	);
	if ( $season_id ) {
		$meta_query[] = array(
			'key'     => '_nva_season_id',
				'value'   => $season_id,
			'compare' => '=',
			'type'    => 'NUMERIC',
		);
	}

	$episodes = get_posts(
		array(
			'post_type'      => 'nva_episode',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => $meta_query,
		)
	);

	$episodes = array_values(
		array_filter(
			$episodes,
			static function ( $episode ) {
				return $episode instanceof WP_Post && ! nva_password_protected_post_id( $episode->ID );
			}
		)
	);

	$request_cache[ $cache_key ] = nva_sort_posts_by_numeric_meta( $episodes, array( '_nva_episode_number' ) );
	return $request_cache[ $cache_key ];
}

/**
 * Finds previous/next episode, honoring explicit relationships first.
 *
 * @param int    $episode_id Current episode.
 * @param string $direction  prev or next.
 * @return int
 */
function nva_neighbor_episode_id( $episode_id, $direction ) {
	$direction = 'prev' === $direction ? 'prev' : 'next';
	$explicit  = absint( get_post_meta( $episode_id, '_nva_' . $direction . '_episode', true ) );
	if ( $explicit && 'nva_episode' === get_post_type( $explicit ) && 'publish' === get_post_status( $explicit ) && ! nva_password_protected_post_id( $explicit ) ) {
		return $explicit;
	}

	$anime_id  = nva_linked_anime_id( $episode_id );
	$season_id = absint( get_post_meta( $episode_id, '_nva_season_id', true ) );
	$episodes  = nva_get_episodes( $anime_id, $season_id );
	$ids       = wp_list_pluck( $episodes, 'ID' );
	$index     = array_search( absint( $episode_id ), array_map( 'absint', $ids ), true );
	if ( false === $index ) {
		return 0;
	}

	$target = 'prev' === $direction ? $index - 1 : $index + 1;
	if ( isset( $ids[ $target ] ) ) {
		return absint( $ids[ $target ] );
	}

	$seasons        = nva_get_seasons( $anime_id );
	$season_ids     = array_map( 'absint', wp_list_pluck( $seasons, 'ID' ) );
	$season_index   = array_search( $season_id, $season_ids, true );
	$adjacent_index = false !== $season_index ? $season_index + ( 'prev' === $direction ? -1 : 1 ) : -1;
	$adjacent_id    = isset( $season_ids[ $adjacent_index ] ) ? $season_ids[ $adjacent_index ] : 0;
	$adjacent       = $adjacent_id ? nva_get_episodes( $anime_id, $adjacent_id ) : array();
	if ( ! $adjacent ) {
		return 0;
	}

	return 'prev' === $direction ? absint( $adjacent[ count( $adjacent ) - 1 ]->ID ) : absint( $adjacent[0]->ID );
}

/**
 * Human-friendly duration.
 *
 * @param mixed $minutes Minute value.
 * @return string
 */
function nva_duration( $minutes ) {
	$minutes = absint( $minutes );
	return $minutes ? sprintf( _n( '%d dakika', '%d dakika', $minutes, 'namevt-anime' ), $minutes ) : __( 'Süre belirtilmedi', 'namevt-anime' );
}

/**
 * Finds the public profile page created for the theme.
 *
 * @return int
 */
function nva_get_profile_page_id() {
	$page = get_page_by_path( 'profil', OBJECT, 'page' );
	if ( $page && 'publish' === get_post_status( $page ) && 'page-profile.php' === get_page_template_slug( $page->ID ) ) {
		return absint( $page->ID );
	}

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template',
			'meta_value'     => 'page-profile.php',
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	return $pages ? absint( $pages[0] ) : 0;
}

/**
 * Returns the theme-owned profile URL and optional panel fragment.
 *
 * This helper must never send visitors to wp-admin or wp-login.php.
 *
 * @param string $section Optional profile section key.
 * @return string
 */
function nva_get_profile_url( $section = '' ) {
	$page_id = nva_get_profile_page_id();
	$url     = $page_id ? get_permalink( $page_id ) : home_url( '/profil/' );
	$targets = array(
		'settings' => 'ayarlar',
		'privacy'  => 'gizlilik',
	);
	$section = sanitize_key( $section );

	if ( isset( $targets[ $section ] ) ) {
		$url .= '#' . $targets[ $section ];
	}

	return $url;
}

/**
 * Finds the public privacy policy page provisioned by Core.
 *
 * @return int
 */
function nva_get_privacy_policy_page_id() {
	$page_id = 0;

	if ( class_exists( 'NVA_Core_Privacy' ) ) {
		$page_id = NVA_Core_Privacy::get_page_id();
	}
	if ( ! $page_id ) {
		$page_id = absint( get_option( 'nva_core_privacy_page_id', 0 ) );
	}
	if ( $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id ) ) {
		return $page_id;
	}

	$page = get_page_by_path( 'eklenti-gizlilik-politikasi', OBJECT, 'page' );
	if ( $page && 'publish' === get_post_status( $page->ID ) ) {
		return absint( $page->ID );
	}

	$page_id = absint( get_option( 'wp_page_for_privacy_policy', 0 ) );
	return $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id ) ? $page_id : 0;
}

/**
 * Returns the extension privacy policy URL without depending on Core at runtime.
 *
 * @return string
 */
function nva_get_privacy_policy_url() {
	$page_id = nva_get_privacy_policy_page_id();
	return $page_id ? get_permalink( $page_id ) : home_url( '/eklenti-gizlilik-politikasi/' );
}

/**
 * Finds the published contact page created for this theme.
 *
 * @return int
 */
function nva_get_contact_page_id() {
	$page = get_page_by_path( 'iletisim', OBJECT, 'page' );
	if ( $page && 'publish' === get_post_status( $page->ID ) && 'page-contact.php' === get_page_template_slug( $page->ID ) ) {
		return absint( $page->ID );
	}

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template',
			'meta_value'     => 'page-contact.php',
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);

	return $pages ? absint( $pages[0] ) : 0;
}

/**
 * Returns the public contact page URL.
 *
 * @return string
 */
function nva_get_contact_url() {
	$page_id = nva_get_contact_page_id();
	return $page_id ? get_permalink( $page_id ) : home_url( '/iletisim/' );
}

/**
 * Whether this single-site installation can use the inline registration flow.
 *
 * Multisite registration has its own activation workflow and deliberately
 * falls back to the network signup page.
 *
 * @return bool
 */
function nva_can_inline_register() {
	return ! is_multisite() && (bool) get_option( 'users_can_register' );
}

/**
 * Returns the canonical WordPress registration fallback URL.
 *
 * @return string
 */
function nva_get_registration_url() {
	return is_multisite() ? wp_signup_location() : wp_registration_url();
}

/**
 * Detects the active hCaptcha for WP public API and shortcode.
 *
 * @return bool
 */
function nva_hcaptcha_is_available() {
	return shortcode_exists( 'hcaptcha' ) && class_exists( '\\HCaptcha\\Helpers\\API' ) && is_callable( array( '\\HCaptcha\\Helpers\\API', 'verify_post' ) );
}

/**
 * Renders an hCaptcha widget for a controlled Namevt auth form.
 *
 * @param string $context Login or register context.
 * @return void
 */
function nva_render_auth_hcaptcha( $context ) {
	if ( ! nva_hcaptcha_is_available() ) {
		return;
	}
	$context = 'register' === $context ? 'register' : 'login';
	$action  = 'nva_' . $context;
	$name    = 'nva_hcaptcha_' . $context;
	$markup  = do_shortcode( sprintf( '[hcaptcha action="%s" name="%s" force="true" theme="auto"]', $action, $name ) );
	if ( $markup ) {
		echo '<div class="nva-auth-hcaptcha" data-nva-auth-hcaptcha="' . esc_attr( $context ) . '">' . $markup . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Renders hCaptcha for the contact form only when hCaptcha for WP is active.
 *
 * The compact widget keeps the challenge inside narrow mobile form cards. Core
 * performs the matching server-side verification before storing a message.
 *
 * @return void
 */
function nva_render_contact_hcaptcha() {
	if ( ! nva_hcaptcha_is_available() ) {
		return;
	}

	$markup = do_shortcode( '[hcaptcha action="nva_contact" name="nva_hcaptcha_contact" force="true" theme="auto" size="compact"]' );
	if ( $markup ) {
		echo '<div class="nva-contact-hcaptcha" data-nva-contact-hcaptcha><span>' . esc_html__( 'İnsan doğrulaması', 'namevt-anime' ) . '</span><div>' . $markup . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Verifies hCaptcha for an auth form when the integration is active.
 *
 * @param string $context Login or register context.
 * @return bool
 */
function nva_verify_auth_hcaptcha( $context ) {
	if ( ! nva_hcaptcha_is_available() ) {
		return true;
	}
	$context = 'register' === $context ? 'register' : 'login';
	try {
		return null === \HCaptcha\Helpers\API::verify_post( 'nva_hcaptcha_' . $context, 'nva_' . $context );
	} catch ( Throwable $error ) {
		return false;
	}
}

/**
 * Renders an inline icon from a controlled SVG map.
 *
 * @param string $name  Icon name.
 * @param string $class Extra class.
 * @return string
 */
function nva_icon( $name, $class = '' ) {
	$paths = array(
		'play'       => '<path d="M8 5v14l11-7z"/>',
		'pause'      => '<path d="M8 5v14M16 5v14"/>',
		'rewind'     => '<path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/><path d="M10 9v6M14 9v6"/>',
		'forward'    => '<path d="M21 12a9 9 0 1 1-3-6.7M21 4v5h-5"/><path d="M10 9v6M14 9v6"/>',
		'volume'     => '<path d="M5 9v6h4l5 4V5L9 9H5z"/><path d="M17 9a4 4 0 0 1 0 6M19 6a8 8 0 0 1 0 12"/>',
		'volume-x'   => '<path d="M5 9v6h4l5 4V5L9 9H5zM18 9l4 4M22 9l-4 4"/>',
		'captions'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 10H8a2 2 0 0 0 0 4h2M18 10h-2a2 2 0 0 0 0 4h2"/>',
		'picture-in-picture' => '<rect x="3" y="5" width="18" height="14" rx="2"/><rect x="12" y="11" width="7" height="5" rx="1"/>',
		'search'     => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'menu'       => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'      => '<path d="m6 6 12 12M18 6 6 18"/>',
		'sun'        => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/>',
		'moon'       => '<path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/>',
		'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'mail'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
		'lock'       => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'heart'      => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8z"/>',
		'bookmark'   => '<path d="M6 3h12v18l-6-4-6 4z"/>',
		'check'      => '<path d="m5 12 4 4L19 6"/>',
		'chevron-l'  => '<path d="m15 18-6-6 6-6"/>',
		'chevron-r'  => '<path d="m9 18 6-6-6-6"/>',
		'filter'     => '<path d="M4 5h16M7 12h10M10 19h4"/>',
		'eye'        => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'star'       => '<path d="m12 2 3 6 7 .9-5 4.8 1.3 6.8L12 17l-6.3 3.5L7 13.7 2 8.9 9 8z"/>',
		'alert'      => '<path d="M10.3 3.5 2.4 18a2 2 0 0 0 1.8 3h15.6a2 2 0 0 0 1.8-3L13.7 3.5a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
		'home'       => '<path d="m3 11 9-8 9 8v10h-6v-6H9v6H3z"/>',
		'list'       => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3" cy="6" r="1"/><circle cx="3" cy="12" r="1"/><circle cx="3" cy="18" r="1"/>',
		'gear'       => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1.1V21h-4v-.09A1.7 1.7 0 0 0 8.6 19.4a1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1.1-.4H3v-4h.09A1.7 1.7 0 0 0 4.6 8.6a1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1.1V3h4v.09A1.7 1.7 0 0 0 15.4 4.6a1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.4 9c.1.38.3.73.6 1 .3.28.68.42 1.1.4h.09v4h-.09c-.42-.02-.8.12-1.1.4-.3.27-.5.62-.6 1z"/>',
		'sliders'    => '<path d="M4 6h5M15 6h5M4 12h9M17 12h3M4 18h3M11 18h9"/><circle cx="12" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="9" cy="18" r="2"/>',
		'expand'     => '<path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/>',
		'lightbulb'  => '<path d="M9 18h6M10 22h4M8.5 15.5A7 7 0 1 1 15.5 15.5L14 18h-4z"/>',
		'share'      => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="nva-icon ' . esc_attr( $class ) . '" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>';
}

/**
 * Returns a filtered anime archive query argument set from the URL.
 *
 * @param array $request Request map.
 * @param int   $paged   Current page.
 * @return array
 */
function nva_archive_query_args( $request, $paged = 1 ) {
	$allowed_taxonomies = array( 'nva_genre', 'nva_year', 'nva_status', 'nva_format', 'nva_language', 'nva_audio', 'nva_platform' );
	$tax_query          = array( 'relation' => 'AND' );
	foreach ( $allowed_taxonomies as $taxonomy ) {
		if ( ! empty( $request[ $taxonomy ] ) ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => sanitize_title( wp_unslash( $request[ $taxonomy ] ) ),
			);
		}
	}

	$args = array(
		'post_type'           => 'nva_anime',
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => absint( get_theme_mod( 'nva_archive_count', 18 ) ) ?: 18,
		'paged'               => max( 1, absint( $paged ) ),
		'ignore_sticky_posts' => true,
		's'                   => isset( $request['s'] ) ? sanitize_text_field( wp_unslash( $request['s'] ) ) : '',
	);
	if ( count( $tax_query ) > 1 ) {
		$args['tax_query'] = $tax_query;
	}

	$orderby = isset( $request['orderby'] ) ? sanitize_key( wp_unslash( $request['orderby'] ) ) : 'newest';
	switch ( $orderby ) {
		case 'score':
			$args['meta_key'] = '_nva_site_score';
			$args['orderby']  = 'meta_value_num title';
			$args['order']    = 'DESC';
			break;
		case 'popular':
			$args['meta_key'] = '_nva_views';
			$args['orderby']  = 'meta_value_num title';
			$args['order']    = 'DESC';
			break;
		case 'title_asc':
			$args['orderby'] = 'title';
			$args['order']   = 'ASC';
			break;
		default:
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
	}
	return $args;
}

/**
 * Returns a manual-ID or automatic home section query.
 *
 * @param string $section Section key.
 * @param int    $count   Result count.
 * @return WP_Query
 */
function nva_home_anime_query( $section, $count ) {
	$manual = sanitize_text_field( get_theme_mod( 'nva_' . $section . '_manual', '' ) );
	$ids    = array_values( array_filter( array_map( 'absint', preg_split( '/[\s,]+/', $manual ) ) ) );
	$args   = array(
		'post_type'           => 'nva_anime',
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => max( 1, min( 30, absint( $count ) ) ),
		'ignore_sticky_posts' => true,
	);
	if ( $ids ) {
		$args['post__in'] = $ids;
		$args['orderby']  = 'post__in';
		return new WP_Query( $args );
	}

	if ( in_array( $section, array( 'popular', 'most_viewed' ), true ) ) {
		$args['meta_key'] = '_nva_views';
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'DESC';
	} elseif ( 'editors' === $section || 'season' === $section ) {
		$args['meta_query'] = array( array( 'key' => '_nva_featured', 'value' => 1, 'compare' => '=', 'type' => 'NUMERIC' ) );
		$args['orderby']    = 'date';
		$args['order']      = 'DESC';
	} else {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	}
	return new WP_Query( $args );
}

/**
 * Returns the most recently published anime for compact watch-page lists.
 *
 * @param int   $limit       Maximum number of posts.
 * @param int[] $exclude_ids Anime IDs to omit.
 * @return WP_Post[]
 */
function nva_get_recent_anime( $limit = 10, $exclude_ids = array() ) {
	return get_posts(
		array(
			'post_type'           => 'nva_anime',
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => max( 1, min( 10, absint( $limit ) ) ),
			'post__not_in'        => array_values( array_filter( array_map( 'absint', (array) $exclude_ids ) ) ),
			'orderby'             => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}
