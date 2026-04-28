<?php
/**
 * Helper functions for the plugin
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get a specific option value
 *
 * @param string $option_name Option name to retrieve.
 * @param mixed  $default     Default value if option doesn't exist.
 * @return mixed
 */
function logrfaq_get_option( $option_name, $default = '' ) {
	$options = LOGRFAQ_Builder::get_options();
	return isset( $options[ $option_name ] ) ? $options[ $option_name ] : $default;
}

/**
 * Check if API is configured
 *
 * @return bool
 */
function logrfaq_is_api_configured() {
	$api_key      = logrfaq_get_option( 'api_key', '' );
	$api_provider = logrfaq_get_option( 'api_provider', '' );
	return ! empty( $api_key ) && ! empty( $api_provider );
}

/**
 * Get FAQ count setting
 *
 * @return int
 */
function logrfaq_get_faq_count() {
	return (int) logrfaq_get_option( 'faq_count', 5 );
}

/**
 * Get FAQ style setting
 *
 * @return string
 */
function logrfaq_get_faq_style() {
	return logrfaq_get_option( 'faq_style', 'accordion' );
}

/**
 * Check if auto-generate is enabled for products
 *
 * @return bool
 */
function logrfaq_is_auto_generate_products_enabled() {
	return (bool) logrfaq_get_option( 'auto_generate_products', false );
}

/**
 * Check if auto-generate is enabled for posts
 *
 * @return bool
 */
function logrfaq_is_auto_generate_posts_enabled() {
	return (bool) logrfaq_get_option( 'auto_generate_posts', false );
}

/**
 * Check if auto-generate is enabled for pages
 *
 * @return bool
 */
function logrfaq_is_auto_generate_pages_enabled() {
	return (bool) logrfaq_get_option( 'auto_generate_pages', false );
}

/**
 * Check if auto-generation is working for a post type
 *
 * @param string $post_type Post type to check.
 * @return bool
 */
function logrfaq_is_auto_generation_working( $post_type ) {
	$options = LOGRFAQ_Builder::get_options();

	if ( 'product' === $post_type ) {
		return ! empty( $options['auto_generate_products'] );
	} elseif ( 'post' === $post_type ) {
		return ! empty( $options['auto_generate_posts'] );
	} elseif ( 'page' === $post_type ) {
		return ! empty( $options['auto_generate_pages'] );
	}
	
	return false;
}

/**
 * Get auto-generation status for all post types
 *
 * @return array
 */
function logrfaq_get_auto_generation_status() {
	$options        = LOGRFAQ_Builder::get_options();
	$api_configured = logrfaq_is_api_configured();

	return array(
		'auto_generate_products' => ! empty( $options['auto_generate_products'] ),
		'auto_generate_posts'    => ! empty( $options['auto_generate_posts'] ),
		'auto_generate_pages'    => ! empty( $options['auto_generate_pages'] ),
		'api_configured'         => $api_configured,
		'api_provider'           => $options['api_provider'],
		'has_api_key'            => ! empty( $options['api_key'] ),
			'faq_count'              => (int) $options['faq_count'],
		);
}

/**
 * Allowed HTML for sanitized FAQ markup.
 *
 * @return string
 */
function logrfaq_allowed_html() {
	return array(
		'div'      => array(
			'class'       => true,
			'id'          => true,
			'style'       => true,
			'role'        => true,
			'aria-hidden' => true,
			'aria-live'   => true,
			'data-index'  => true,
			'data-tab'    => true,
		),
		'button'   => array(
			'class'         => true,
			'type'          => true,
			'id'            => true,
			'aria-expanded' => true,
			'aria-controls' => true,
			'aria-selected' => true,
			'data-faq-toggle' => true,
			'data-tab'      => true,
			'role'          => true,
			'disabled'      => true,
		),
		'span'     => array(
			'class'       => true,
			'aria-hidden' => true,
		),
		'h2'       => array( 'class' => true ),
		'h3'       => array( 'class' => true ),
		'h4'       => array( 'class' => true ),
		'p'        => array( 'class' => true ),
		'em'       => array(),
		'strong'   => array(),
		'label'    => array(
			'class' => true,
			'for'   => true,
		),
		'input'    => array(
			'type'    => true,
			'class'   => true,
			'id'      => true,
			'checked' => true,
		),
		'textarea' => array(
			'id'    => true,
			'class' => true,
			'name'  => true,
			'rows'  => true,
		),
		'a'        => array(
			'href'   => true,
			'class'  => true,
			'target' => true,
			'rel'    => true,
		),
		'ul'       => array( 'class' => true ),
		'ol'       => array( 'class' => true ),
		'li'       => array( 'class' => true ),
		'br'       => array(),
		'code'     => array( 'class' => true ),
	);
}

/**
 * Sanitize FAQ markup returned by renderer callbacks.
 *
 * @param string $html Raw FAQ HTML.
 * @return string
 */
function logrfaq_sanitize_html( $html ) {
	return wp_kses( (string) $html, logrfaq_allowed_html() );
}

/**
 * Determine whether the current request is likely to render FAQs on the frontend.
 *
 * @return bool
 */
function logrfaq_should_enqueue_public_assets() {
	if ( is_admin() ) {
		return false;
	}

	if ( is_singular() ) {
		global $post;
		if ( $post && is_string( $post->post_content ) ) {
			$shortcode_tags = array(
				'logrfaq_group',
				'logicrays_ai_faq_group',
				'logicrays_ai_faq_builder',
				'logrfaq_builder',
			);
			foreach ( $shortcode_tags as $shortcode_tag ) {
				if ( has_shortcode( $post->post_content, $shortcode_tag ) ) {
					return true;
				}
			}

			$display = get_post_meta( $post->ID, '_ai_faq_display', true );
			$faqs    = get_post_meta( $post->ID, '_ai_generated_faqs', true );
			if ( ! empty( $faqs ) && $display ) {
				return true;
			}
		}
	}

	return (bool) apply_filters( 'logicrays_ai_faq_should_enqueue_frontend', false );
}

/**
 * Enqueue public-facing assets needed to display FAQs.
 *
 * Safe to call from shortcodes and filters; WordPress will de-duplicate by handle.
 *
 * @return void
 */
function logrfaq_enqueue_public_assets() {
	$css_path = LOGRFAQ_PLUGIN_DIR . 'assets/css/faq-frontend.css';
	if ( file_exists( $css_path ) ) {
		if ( ! wp_style_is( 'ai-faq-frontend', 'registered' ) ) {
			wp_register_style(
				'ai-faq-frontend',
				LOGRFAQ_PLUGIN_URL . 'assets/css/faq-frontend.css',
				array(),
				LOGRFAQ_VERSION
			);
		}
		wp_enqueue_style( 'ai-faq-frontend' );
	}

	$toggle_js_path = LOGRFAQ_PLUGIN_DIR . 'assets/js/faq-toggle.js';
	if ( file_exists( $toggle_js_path ) ) {
		if ( ! wp_script_is( 'logicrays-ai-faq-toggle', 'registered' ) ) {
			wp_register_script(
				'logicrays-ai-faq-toggle',
				LOGRFAQ_PLUGIN_URL . 'assets/js/faq-toggle.js',
				array( 'jquery' ),
				LOGRFAQ_VERSION,
				true
			);
		}
		wp_enqueue_script( 'logicrays-ai-faq-toggle' );
	}

	$frontend_js_path = LOGRFAQ_PLUGIN_DIR . 'assets/js/ai-faq-frontend.js';
	if ( file_exists( $frontend_js_path ) ) {
		if ( ! wp_script_is( 'logicrays-ai-faq-frontend', 'registered' ) ) {
			wp_register_script(
				'logicrays-ai-faq-frontend',
				LOGRFAQ_PLUGIN_URL . 'assets/js/ai-faq-frontend.js',
				array( 'jquery' ),
				LOGRFAQ_VERSION,
				true
			);
		}
		wp_enqueue_script( 'logicrays-ai-faq-frontend' );
	}
}
