<?php
/**
 * AI FAQ Builder - Shortcodes
 * Handles all shortcode registration and logic for the plugin.
 *
 * @package Logicrays_AI_FAQ_Builder
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Shortcode handler for [logicrays_ai_faq_builder]
/**
 * Renders FAQs for a post via shortcode.
 *
 * @param array $atts Shortcode attributes.
 * @return string HTML output for FAQs.
 */
function logrfaq_shortcode($atts) {
	    if (!get_option('logicrays_ai_faq_enabled', true)) {
	        return '';
	    }
    $atts = shortcode_atts(array(
        'id' => get_the_ID(),
        'style' => ''
    ), $atts, 'logicrays_ai_faq_builder');
    $post_id = intval($atts['id']);
    $faqs = get_post_meta($post_id, '_ai_generated_faqs', true);
	    if (empty($faqs) || !is_array($faqs)) {
	        return '<div class="ai-faq-placeholder"><p><em>' . esc_html__( 'No FAQs available. Generate FAQs in the post editor.', 'logicrays-ai-faq-builder' ) . '</em></p></div>';
	    }

	    if ( function_exists( 'logrfaq_enqueue_public_assets' ) ) {
	        logrfaq_enqueue_public_assets();
	    }
    $style = $atts['style'];
    if (empty($style)) {
        $style = function_exists('logrfaq_get_option') ? logrfaq_get_option('faq_style', 'accordion') : 'accordion';
    }
    // Fetch layout settings
    $layout_options = function_exists('logrfaq_get_layout_options') ? logrfaq_get_layout_options() : array();
    if (class_exists('LOGRFAQ_Renderer')) {
        $renderer = new LOGRFAQ_Renderer();
        $output = $renderer->logrfaq_render_faqs($faqs, $style, $layout_options);
        return logrfaq_sanitize_html($output);
    }
    return '';
}
add_shortcode('logicrays_ai_faq_builder', 'logrfaq_shortcode'); 
add_shortcode('logrfaq_builder', 'logrfaq_shortcode');
