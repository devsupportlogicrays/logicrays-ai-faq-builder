<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
/**
 * AI FAQ Builder - Public Hooks
 * Handles all frontend hooks and content injection for the plugin.
 *
 * @package Logicrays_AI_FAQ_Builder
 */
/**
 * Injects FAQs into post content.
 *
 * @param string $content The post content.
 * @return string Modified content with FAQs.
 */
function logrfaq_add_to_content($content) {
    if (is_singular() && in_the_loop() && is_main_query()) {
        // Cart/Checkout pages are handled separately to avoid duplicate injection.
        if ( function_exists( 'is_cart' ) && is_cart() ) {
            return $content;
        }
        if ( function_exists( 'is_checkout' ) && is_checkout() ) {
            return $content;
        }
        global $post;
        if ($post->post_type === 'product') {
            return $content;
        }
        $faq_html = logrfaq_render_for_post($post->ID);
        if ($faq_html) {
            $content .= logrfaq_sanitize_html($faq_html);
        }
    }
    return $content;
}
add_filter('the_content', 'logrfaq_add_to_content', 20);

/**
 * Displays FAQs on WooCommerce product pages.
 */
function logrfaq_display_for_product() {
    if (!is_product()) return;
    global $post;
    echo wp_kses( logrfaq_render_for_post( $post->ID ), logrfaq_allowed_html() );
}
add_action('woocommerce_after_single_product_summary', 'logrfaq_display_for_product', 15);

/**
 * Helper for rendering FAQs for a post.
 *
 * @param int $post_id The post ID.
 * @return string HTML output for FAQs.
 */
function logrfaq_render_for_post($post_id) {
    $faqs = get_post_meta($post_id, '_ai_generated_faqs', true);
    $display = get_post_meta($post_id, '_ai_faq_display', true);
    if (!empty($faqs) && $display) {
        $style = function_exists('logrfaq_get_option') ? logrfaq_get_option('faq_style', 'accordion') : 'accordion';
        // Fetch layout settings
        $layout_options = function_exists('logrfaq_get_layout_options') ? logrfaq_get_layout_options() : array();
        if (class_exists('LOGRFAQ_Renderer')) {
            $renderer = new LOGRFAQ_Renderer();
            return $renderer->logrfaq_render_faqs($faqs, $style, $layout_options);
        }
    }
    return '';
} 

// Check if theme is block-based
if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
    // Block themes → use the_content filter
    add_filter( 'the_content', 'logrfaq_append_to_block_pages' );
} else {
    // Classic themes → use WooCommerce hooks if WooCommerce is active
    if ( class_exists( 'WooCommerce' ) ) {
        add_action( 'woocommerce_after_cart', 'logrfaq_display_for_cart' );
        add_action( 'woocommerce_after_checkout_form', 'logrfaq_display_for_checkout' );
    }
}

function logrfaq_display_for_cart() {
    if ( function_exists( 'wc_get_page_id' ) ) {
        $faq_html = logrfaq_render_for_post( wc_get_page_id( 'cart' ) );
        if ( ! empty( $faq_html ) ) {
            echo wp_kses( $faq_html, logrfaq_allowed_html() );
        }
    }
}

function logrfaq_display_for_checkout() {
    if ( function_exists( 'wc_get_page_id' ) ) {
        $faq_html = logrfaq_render_for_post( wc_get_page_id( 'checkout' ) );
        if ( ! empty( $faq_html ) ) {
            echo wp_kses( $faq_html, logrfaq_allowed_html() );
        }
    }
}

function logrfaq_append_to_block_pages( $content ) {
    if ( function_exists( 'wc_get_page_id' ) ) {
        if ( is_cart() ) {
            $faq_html = logrfaq_render_for_post( wc_get_page_id( 'cart' ) );
            if ( ! empty( $faq_html ) ) {
                $content .= logrfaq_sanitize_html( $faq_html );
            }
        }

        if ( is_checkout() ) {
            $faq_html = logrfaq_render_for_post( wc_get_page_id( 'checkout' ) );
            if ( ! empty( $faq_html ) ) {
                $content .= logrfaq_sanitize_html( $faq_html );
            }
        }
    }

    return $content;
}

/**
 * Get the current post ID for FAQ schema generation.
 *
 * @return int
 */
function logrfaq_get_schema_post_id() {
    if ( function_exists( 'is_cart' ) && is_cart() && function_exists( 'wc_get_page_id' ) ) {
        return absint( wc_get_page_id( 'cart' ) );
    }

    if ( function_exists( 'is_checkout' ) && is_checkout() && function_exists( 'wc_get_page_id' ) ) {
        return absint( wc_get_page_id( 'checkout' ) );
    }

    if ( is_singular() ) {
        return absint( get_queried_object_id() );
    }

    return 0;
}

/**
 * Prepare valid FAQs for schema output.
 *
 * @param int $post_id Post ID to read FAQs from.
 * @return array
 */
function logrfaq_get_schema_faqs( $post_id ) {
    if ( ! $post_id ) {
        return array();
    }

    $display = get_post_meta( $post_id, '_ai_faq_display', true );
    $can_render_faqs = ! empty( $display );

    if ( ! $can_render_faqs ) {
        $post_content = get_post_field( 'post_content', $post_id );
        if ( is_string( $post_content ) ) {
            $shortcode_tags = array(
                'logicrays_ai_faq_builder',
                'logrfaq_builder',
                'logicrays_ai_faq_group',
                'logrfaq_group',
            );

            foreach ( $shortcode_tags as $shortcode_tag ) {
                if ( has_shortcode( $post_content, $shortcode_tag ) ) {
                    $can_render_faqs = true;
                    break;
                }
            }
        }
    }

    if ( ! $can_render_faqs ) {
        return array();
    }

    $faqs = get_post_meta( $post_id, '_ai_generated_faqs', true );
    if ( empty( $faqs ) || ! is_array( $faqs ) ) {
        return array();
    }

    $valid_faqs = array();
    foreach ( $faqs as $faq ) {
        $faq      = (array) $faq;
        $question = isset( $faq['question'] ) ? trim( wp_strip_all_tags( (string) $faq['question'] ) ) : '';
        $answer   = isset( $faq['answer'] ) ? trim( wp_strip_all_tags( (string) wp_kses_post( $faq['answer'] ) ) ) : '';

        if ( '' !== $question && '' !== $answer ) {
            $valid_faqs[] = array(
                'question' => $question,
                'answer'   => $answer,
            );
        }
    }

    return $valid_faqs;
}

/**
 * Print FAQPage JSON-LD for current frontend page.
 *
 * @return void
 */
function logrfaq_output_faq_schema() {
    static $printed = false;

    if ( $printed || is_admin() || is_feed() || is_robots() || is_trackback() ) {
        return;
    }

    if ( ! get_option( 'logicrays_ai_faq_enabled', true ) ) {
        return;
    }

    $post_id = logrfaq_get_schema_post_id();
    $faqs    = logrfaq_get_schema_faqs( $post_id );

    if ( empty( $faqs ) ) {
        return;
    }

    $main_entity = array();
    foreach ( $faqs as $faq ) {
        $main_entity[] = array(
            '@type'          => 'Question',
            'name'           => $faq['question'],
            'acceptedAnswer' => array(
                '@type' => 'Answer',
                'text'  => $faq['answer'],
            ),
        );
    }

    if ( empty( $main_entity ) ) {
        return;
    }

    $schema = array(
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => $main_entity,
    );

    /**
     * Filter FAQ schema payload before rendering.
     *
     * @param array $schema  Schema data.
     * @param int   $post_id Current post ID.
     * @param array $faqs    Valid FAQ list.
     */
    $schema = apply_filters( 'logicrays_ai_faq_schema_data', $schema, $post_id, $faqs );

    if ( empty( $schema ) || ! is_array( $schema ) ) {
        return;
    }

    $json = wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    if ( false === $json || '' === $json ) {
        return;
    }

    $printed = true;
    echo '<script type="application/ld+json" id="logicrays-ai-faq-schema">' . $json . '</script>';
}
add_action( 'wp_head', 'logrfaq_output_faq_schema', 30 );
