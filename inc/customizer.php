<?php
/**
 * Safe Customizer controls and CSS tokens.
 *
 * @package NamevtAnime
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the theme controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function nva_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'nva_theme_panel',
		array(
			'title'       => __( 'Namevt Anime Ayarları', 'namevt-anime' ),
			'description' => __( 'Tasarım, ana sayfa, izleme ekranı ve footer seçenekleri.', 'namevt-anime' ),
			'priority'    => 30,
		)
	);

	$wp_customize->add_section( 'nva_appearance', array( 'title' => __( 'Renkler ve Görünüm', 'namevt-anime' ), 'panel' => 'nva_theme_panel' ) );
	$wp_customize->add_setting( 'nva_default_theme', array( 'default' => 'dark', 'sanitize_callback' => 'nva_sanitize_theme_mode', 'transport' => 'refresh' ) );
	$wp_customize->add_control( 'nva_default_theme', array( 'label' => __( 'Varsayılan Görünüm', 'namevt-anime' ), 'section' => 'nva_appearance', 'type' => 'select', 'choices' => array( 'dark' => __( 'Koyu', 'namevt-anime' ), 'light' => __( 'Açık', 'namevt-anime' ), 'system' => __( 'Sistem Tercihi', 'namevt-anime' ) ) ) );

	$colors = array(
		'nva_color_primary'       => array( __( 'Vurgu Rengi', 'namevt-anime' ), '#dd9218' ),
		'nva_color_primary_hover' => array( __( 'Vurgu Hover Rengi', 'namevt-anime' ), '#f0aa32' ),
		'nva_dark_background'     => array( __( 'Koyu: Sayfa Arka Planı', 'namevt-anime' ), '#16151d' ),
		'nva_dark_surface'        => array( __( 'Koyu: Yüzey', 'namevt-anime' ), '#222222' ),
		'nva_dark_card'           => array( __( 'Koyu: Kart', 'namevt-anime' ), '#333333' ),
		'nva_dark_text'           => array( __( 'Koyu: Metin', 'namevt-anime' ), '#cccccc' ),
		'nva_dark_heading'        => array( __( 'Koyu: Başlık', 'namevt-anime' ), '#ffffff' ),
		'nva_dark_muted'          => array( __( 'Koyu: Soluk Metin', 'namevt-anime' ), '#999999' ),
		'nva_dark_border'         => array( __( 'Koyu: Çerçeve', 'namevt-anime' ), '#312f40' ),
		'nva_light_background'    => array( __( 'Açık: Sayfa Arka Planı', 'namevt-anime' ), '#f5f5f5' ),
		'nva_light_surface'       => array( __( 'Açık: Yüzey', 'namevt-anime' ), '#f4f6fa' ),
		'nva_light_card'          => array( __( 'Açık: Kart', 'namevt-anime' ), '#ffffff' ),
		'nva_light_text'          => array( __( 'Açık: Metin', 'namevt-anime' ), '#333333' ),
		'nva_light_heading'       => array( __( 'Açık: Başlık', 'namevt-anime' ), '#222222' ),
		'nva_light_muted'         => array( __( 'Açık: Soluk Metin', 'namevt-anime' ), '#777777' ),
		'nva_light_border'        => array( __( 'Açık: Çerçeve', 'namevt-anime' ), '#ececec' ),
	);
	foreach ( $colors as $setting => $config ) {
		$wp_customize->add_setting( $setting, array( 'default' => $config[1], 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'refresh' ) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $setting, array( 'label' => $config[0], 'section' => 'nva_appearance' ) ) );
	}

	$wp_customize->add_setting( 'nva_default_cover', array( 'default' => 0, 'sanitize_callback' => 'nva_sanitize_image_attachment_id' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'nva_default_cover', array( 'label' => __( 'Varsayılan Kapak Görseli', 'namevt-anime' ), 'section' => 'nva_appearance', 'mime_type' => 'image' ) ) );

	$wp_customize->add_section( 'nva_home', array( 'title' => __( 'Ana Sayfa', 'namevt-anime' ), 'panel' => 'nva_theme_panel' ) );
	$wp_customize->add_setting( 'nva_hero_mode', array( 'default' => 'featured', 'sanitize_callback' => 'nva_sanitize_hero_mode' ) );
	$wp_customize->add_control( 'nva_hero_mode', array( 'label' => __( 'Hero İçerik Kaynağı', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'select', 'choices' => array( 'featured' => __( 'Öne çıkarılmış animeler', 'namevt-anime' ), 'popular' => __( 'Çok izlenenler', 'namevt-anime' ), 'latest' => __( 'Yeni animeler', 'namevt-anime' ), 'manual' => __( 'Manuel ID listesi', 'namevt-anime' ) ) ) );
	$wp_customize->add_setting( 'nva_hero_manual', array( 'default' => '', 'sanitize_callback' => 'nva_sanitize_id_list' ) );
	$wp_customize->add_control( 'nva_hero_manual', array( 'label' => __( 'Hero Anime ID’leri', 'namevt-anime' ), 'description' => __( 'Virgülle ayırın. Yalnızca “Manuel” kaynakta kullanılır.', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'text' ) );
	$wp_customize->add_setting( 'nva_hero_count', array( 'default' => 5, 'sanitize_callback' => 'nva_sanitize_count' ) );
	$wp_customize->add_control( 'nva_hero_count', array( 'label' => __( 'Hero Slayt Sayısı', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'number', 'input_attrs' => array( 'min' => 1, 'max' => 10 ) ) );

	$sections = nva_home_section_labels();
	$wp_customize->add_setting( 'nva_home_section_order', array( 'default' => implode( ',', array_keys( $sections ) ), 'sanitize_callback' => 'nva_sanitize_section_order' ) );
	$wp_customize->add_control( 'nva_home_section_order', array( 'label' => __( 'Bölüm Sırası', 'namevt-anime' ), 'description' => __( 'Anahtarları virgülle ayırın: continue,new_episodes,new_anime,popular,most_viewed,editors,season,recommendations', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'text' ) );

	foreach ( $sections as $key => $label ) {
		$wp_customize->add_setting( 'nva_section_' . $key, array( 'default' => true, 'sanitize_callback' => 'nva_sanitize_checkbox' ) );
		$wp_customize->add_control( 'nva_section_' . $key, array( 'label' => sprintf( __( 'Göster: %s', 'namevt-anime' ), $label ), 'section' => 'nva_home', 'type' => 'checkbox' ) );
		if ( ! in_array( $key, array( 'continue', 'new_episodes', 'recommendations' ), true ) ) {
			$wp_customize->add_setting( 'nva_' . $key . '_manual', array( 'default' => '', 'sanitize_callback' => 'nva_sanitize_id_list' ) );
			$wp_customize->add_control( 'nva_' . $key . '_manual', array( 'label' => sprintf( __( '%s — Manuel Anime ID’leri', 'namevt-anime' ), $label ), 'description' => __( 'Boş bırakılırsa otomatik seçim yapılır.', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'text' ) );
		}
	}

	$wp_customize->add_setting( 'nva_home_card_count', array( 'default' => 12, 'sanitize_callback' => 'nva_sanitize_count' ) );
	$wp_customize->add_control( 'nva_home_card_count', array( 'label' => __( 'Ana Sayfa Kart Sayısı', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'number', 'input_attrs' => array( 'min' => 4, 'max' => 30 ) ) );
	$wp_customize->add_setting( 'nva_archive_count', array( 'default' => 18, 'sanitize_callback' => 'nva_sanitize_count' ) );
	$wp_customize->add_control( 'nva_archive_count', array( 'label' => __( 'Arşiv Sayfa Başına Kart', 'namevt-anime' ), 'section' => 'nva_home', 'type' => 'number', 'input_attrs' => array( 'min' => 6, 'max' => 36 ) ) );

	$wp_customize->add_section( 'nva_player', array( 'title' => __( 'İzleme Sayfası', 'namevt-anime' ), 'panel' => 'nva_theme_panel' ) );
	$wp_customize->add_setting( 'nva_player_default_poster', array( 'default' => 0, 'sanitize_callback' => 'nva_sanitize_image_attachment_id' ) );
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'nva_player_default_poster',
			array(
				'label'       => __( 'Oynatıcı Başlangıç Görseli', 'namevt-anime' ),
				'description' => __( 'Seçilirse tüm yerleşik bölüm oynatıcılarında video başlamadan önce gösterilir. Boş bırakılırsa anime arka planı, ardından anime kapağı kullanılır. 16:9 görsel önerilir.', 'namevt-anime' ),
				'section'     => 'nva_player',
				'mime_type'   => 'image',
			)
		)
	);
	$player_toggles = array(
		'nva_player_auto_next'      => __( 'Otomatik sonraki bölüm varsayılan olarak açık', 'namevt-anime' ),
		'nva_player_lights_button'  => __( 'Işıkları kapat düğmesini göster', 'namevt-anime' ),
		'nva_player_mark_watched'   => __( 'İzlendi düğmesini göster', 'namevt-anime' ),
		'nva_player_source_report'  => __( 'Kaynak hata bildirimini göster', 'namevt-anime' ),
	);
	foreach ( $player_toggles as $setting => $label ) {
		$wp_customize->add_setting( $setting, array( 'default' => true, 'sanitize_callback' => 'nva_sanitize_checkbox' ) );
		$wp_customize->add_control( $setting, array( 'label' => $label, 'section' => 'nva_player', 'type' => 'checkbox' ) );
	}

	$wp_customize->add_section( 'nva_footer', array( 'title' => __( 'Footer ve Sosyal Bağlantılar', 'namevt-anime' ), 'panel' => 'nva_theme_panel' ) );
	$wp_customize->add_setting( 'nva_footer_text', array( 'default' => __( 'Anime dünyasını hızlı, erişilebilir ve kişiselleştirilmiş bir izleme deneyimiyle keşfedin.', 'namevt-anime' ), 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp_customize->add_control( 'nva_footer_text', array( 'label' => __( 'Footer Açıklaması', 'namevt-anime' ), 'section' => 'nva_footer', 'type' => 'textarea' ) );
	foreach ( array( 'instagram', 'youtube', 'discord', 'x' ) as $network ) {
		$wp_customize->add_setting( 'nva_social_' . $network, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
		$wp_customize->add_control( 'nva_social_' . $network, array( 'label' => sprintf( __( '%s Bağlantısı', 'namevt-anime' ), ucfirst( $network ) ), 'section' => 'nva_footer', 'type' => 'url' ) );
	}
	$wp_customize->add_setting( 'nva_footer_copyright', array( 'default' => '© {year} Namevt. ' . __( 'Tüm hakları saklıdır.', 'namevt-anime' ), 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'nva_footer_copyright', array( 'label' => __( 'Telif Satırı', 'namevt-anime' ), 'description' => __( '{year} geçerli yılla değiştirilir.', 'namevt-anime' ), 'section' => 'nva_footer', 'type' => 'text' ) );
}
add_action( 'customize_register', 'nva_customize_register' );

/**
 * Home section labels shared with templates.
 *
 * @return array
 */
function nva_home_section_labels() {
	return array(
		'continue'        => __( 'Kaldığın Yerden Devam Et', 'namevt-anime' ),
		'new_episodes'    => __( 'Son Eklenen Bölümler', 'namevt-anime' ),
		'new_anime'       => __( 'Yeni Animeler', 'namevt-anime' ),
		'popular'         => __( 'Popüler Animeler', 'namevt-anime' ),
		'most_viewed'     => __( 'Çok İzlenenler', 'namevt-anime' ),
		'editors'         => __( 'Editörün Seçtikleri', 'namevt-anime' ),
		'season'          => __( 'Sezonun Öne Çıkanları', 'namevt-anime' ),
		'recommendations' => __( 'Sana Özel Öneriler', 'namevt-anime' ),
	);
}

/** Sanitizes theme mode. */
function nva_sanitize_theme_mode( $value ) {
	return in_array( $value, array( 'dark', 'light', 'system' ), true ) ? $value : 'dark';
}

/** Sanitizes hero mode. */
function nva_sanitize_hero_mode( $value ) {
	return in_array( $value, array( 'featured', 'popular', 'latest', 'manual' ), true ) ? $value : 'featured';
}

/** Sanitizes checkboxes. */
function nva_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Keeps only image attachment IDs selected through the Customizer.
 *
 * @param mixed $value Attachment ID candidate.
 * @return int
 */
function nva_sanitize_image_attachment_id( $value ) {
	$attachment_id = absint( $value );
	return $attachment_id && wp_attachment_is_image( $attachment_id ) ? $attachment_id : 0;
}

/** Sanitizes bounded content counts. */
function nva_sanitize_count( $value ) {
	return max( 1, min( 36, absint( $value ) ) );
}

/** Sanitizes comma-separated IDs. */
function nva_sanitize_id_list( $value ) {
	return implode( ',', array_values( array_filter( array_unique( array_map( 'absint', preg_split( '/[\s,]+/', (string) $value ) ) ) ) ) );
}

/** Sanitizes and completes section order. */
function nva_sanitize_section_order( $value ) {
	$allowed = array_keys( nva_home_section_labels() );
	$items   = array_values( array_unique( array_filter( array_map( 'sanitize_key', explode( ',', (string) $value ) ) ) ) );
	$items   = array_values( array_intersect( $items, $allowed ) );
	return implode( ',', array_merge( $items, array_diff( $allowed, $items ) ) );
}

/**
 * Adds Customizer color values as a narrow token override.
 *
 * @return void
 */
function nva_customizer_color_tokens() {
	$tokens = array(
		'--nva-primary'       => get_theme_mod( 'nva_color_primary', '#dd9218' ),
		'--nva-primary-hover' => get_theme_mod( 'nva_color_primary_hover', '#f0aa32' ),
		'--nva-bg'            => get_theme_mod( 'nva_dark_background', '#16151d' ),
		'--nva-surface'       => get_theme_mod( 'nva_dark_surface', '#222222' ),
		'--nva-card'          => get_theme_mod( 'nva_dark_card', '#333333' ),
		'--nva-text'          => get_theme_mod( 'nva_dark_text', '#cccccc' ),
		'--nva-heading'       => get_theme_mod( 'nva_dark_heading', '#ffffff' ),
		'--nva-muted'         => get_theme_mod( 'nva_dark_muted', '#999999' ),
		'--nva-border'        => get_theme_mod( 'nva_dark_border', '#312f40' ),
	);
	$light = array(
		'--nva-bg'      => get_theme_mod( 'nva_light_background', '#f5f5f5' ),
		'--nva-surface' => get_theme_mod( 'nva_light_surface', '#f4f6fa' ),
		'--nva-card'    => get_theme_mod( 'nva_light_card', '#ffffff' ),
		'--nva-text'    => get_theme_mod( 'nva_light_text', '#333333' ),
		'--nva-heading' => get_theme_mod( 'nva_light_heading', '#222222' ),
		'--nva-muted'   => get_theme_mod( 'nva_light_muted', '#777777' ),
		'--nva-border'  => get_theme_mod( 'nva_light_border', '#ececec' ),
	);
	$rule = ':root{' . implode( '', array_map( static function ( $key, $value ) { return $key . ':' . sanitize_hex_color( $value ) . ';'; }, array_keys( $tokens ), $tokens ) ) . '}';
	$rule .= '[data-theme="light"]{' . implode( '', array_map( static function ( $key, $value ) { return $key . ':' . sanitize_hex_color( $value ) . ';'; }, array_keys( $light ), $light ) ) . '}';
	wp_add_inline_style( 'namevt-anime-main', $rule );
}
add_action( 'wp_enqueue_scripts', 'nva_customizer_color_tokens', 30 );
