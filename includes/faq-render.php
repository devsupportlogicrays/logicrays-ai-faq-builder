<?php
/**
 * AI FAQ Builder - FAQ Renderer
 * Handles frontend display of FAQs in various styles.
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if (!defined('ABSPATH')) {
    exit;
}

class LOGRFAQ_Renderer {
    
    private $styles = array(
        'accordion' => 'Accordion Style',
        'list' => 'Simple List',
        'tabs' => 'Tab Style',
        'cards' => 'Card Style',
        'toggle' => 'Toggle Style'
    );
    
    public function __construct() {
        // Enqueue styles when the class is instantiated
        add_action('wp_enqueue_scripts', array($this, 'logrfaq_enqueue_styles'));
    }
    
    /**
     * Enqueue the CSS file
     */
    public function logrfaq_enqueue_styles() {
        // Use the plugin's shared frontend stylesheet.
        if ( defined( 'LOGRFAQ_PLUGIN_DIR' ) && defined( 'LOGRFAQ_PLUGIN_URL' ) ) {
            $css_file = LOGRFAQ_PLUGIN_DIR . 'assets/css/faq-frontend.css';
            if ( file_exists( $css_file ) ) {
                if ( ! wp_style_is( 'ai-faq-frontend', 'registered' ) ) {
                    wp_register_style(
                        'ai-faq-frontend',
                        LOGRFAQ_PLUGIN_URL . 'assets/css/faq-frontend.css',
                        array(),
                        defined( 'LOGRFAQ_VERSION' ) ? LOGRFAQ_VERSION : false
                    );
                }
                wp_enqueue_style( 'ai-faq-frontend' );
            }
        }
    }
        
    /**
     * Render FAQs with specified style
     */
    public function logrfaq_render_faqs($faqs, $style = 'accordion', $options = array()) {
        
        
        if (empty($faqs) || !is_array($faqs)) {
            
            return '<div class="ai-faq-empty ai-faq-error"><p><em>' . esc_html__( 'No FAQs available.', 'logicrays-ai-faq-builder' ) . '</em></p></div>';
        }
        
        $valid_faqs = array_filter($faqs, function($faq) {
            if (!isset($faq['question']) || !isset($faq['answer']) || empty(trim($faq['question'])) || empty(trim($faq['answer']))) {
                
                return false;
            }
            return true;
        });
        
        if (empty($valid_faqs)) {
            
            return '<div class="ai-faq-empty ai-faq-error"><p><em>' . esc_html__( 'No valid FAQs available.', 'logicrays-ai-faq-builder' ) . '</em></p></div>';
        }
        
        $defaults = array(
            'title' => __( 'Frequently Asked Questions', 'logicrays-ai-faq-builder' ),
            'show_title' => true,
            'animate' => true,
            'collapsible' => true,
            'expand_first' => false, // Back-compat; renderer uses `first_open`.
            'first_open' => false,
            'animation' => 'slide',
            'icon_style' => 'plus-minus',
            'icon_position' => 'right',
            'show_icons' => 1
        );
        $options = wp_parse_args($options, $defaults);
        
        // Apply layout settings filter
        $options = apply_filters('logicrays_ai_faq_render_options', $options, array('style' => $style));
        
        // Build icon classes
        $icon_style_class = 'ai-faq-icon-' . esc_attr($options['icon_style']);
        $icon_position_class = $options['icon_position'] === 'left' ? 'ai-faq-icon-left' : 'ai-faq-icon-right';
        $hide_icons_class = empty($options['show_icons']) ? 'ai-faq-hide-icons' : '';
        $animation_slug = isset( $options['animation'] ) ? sanitize_key( (string) $options['animation'] ) : '';
        $allowed_animations = array( 'slide', 'fade', 'bounce' );
        if ( in_array( $animation_slug, $allowed_animations, true ) ) {
            $animation_class = 'ai-faq-' . $animation_slug;
        } else {
            $animation_class = ! empty( $options['animate'] ) ? 'ai-faq-slide' : '';
        }
        $container_classes = trim('ai-faq-container ai-faq-' . esc_attr($style) . ' ' . $icon_style_class . ' ' . $icon_position_class . ' ' . $hide_icons_class . ' ' . $animation_class);
        
        switch ($style) {
            case 'list':
                return $this->logrfaq_render_list_style($valid_faqs, $options, $container_classes);
            case 'tabs':
                return $this->logrfaq_render_tabs_style($valid_faqs, $options, $container_classes);
            case 'cards':
                return $this->logrfaq_render_cards_style($valid_faqs, $options, $container_classes);
            case 'toggle':
                return $this->logrfaq_render_toggle_style($valid_faqs, $options, $container_classes);
            case 'accordion':
            default:
                return $this->logrfaq_render_accordion_style($valid_faqs, $options, $container_classes);
        }
    }
    
    /**
     * Render accordion style FAQs (Toggleable with click functionality)
     */
    private function logrfaq_render_accordion_style($faqs, $options, $container_classes) {
        $html = '<div class="' . esc_attr($container_classes) . '">';
        if ($options['show_title']) {
            $html .= '<h3 class="ai-faq-title">' . esc_html($options['title']) . '</h3>';
        }
        $html .= '<div class="ai-faq-items">';
        foreach ($faqs as $index => $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) continue;
            
            $index = absint( $index );
            $expanded = !empty($options['first_open']) && $index === 0;
            $active_class = $expanded ? ' active' : '';
            
            $html .= '<div class="ai-faq-item' . $active_class . '" data-index="' . $index . '">';
            $html .= '<button class="ai-faq-question ai-faq-toggle-button" aria-expanded="' . ($expanded ? 'true' : 'false') . '" aria-controls="ai-faq-answer-' . $index . '" data-faq-toggle="' . $index . '">';
            $html .= '<span class="ai-faq-question-text">' . esc_html($faq['question']) . '</span>';
            $html .= '<span class="ai-faq-toggle-icon" aria-hidden="true"></span>';
            $html .= '</button>';
            $html .= '<div class="ai-faq-answer" id="ai-faq-answer-' . $index . '" role="region" aria-hidden="' . ($expanded ? 'false' : 'true') . '">';
            $html .= '<div class="ai-faq-answer-content">' . wp_kses_post(wpautop($faq['answer'])) . '</div>';
            $html .= '</div>';
            $html .= '</div>';
        }
        $html .= '</div>';
        $html .= '</div>';
        return $html;
    }
    
    /**
     * Render list style FAQs (No toggle, direct Q&A display)
     */
    private function logrfaq_render_list_style($faqs, $options, $container_classes) {
        $html = '<div class="' . esc_attr($container_classes) . '">';
        
        if (!empty($options['show_title']) && !empty($options['title'])) {
            $html .= '<h3 class="ai-faq-title">' . esc_html($options['title']) . '</h3>';
        }

        $html .= '<div class="ai-faq-items ai-faq-list-style">';

        foreach ($faqs as $index => $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue; // skip invalid
            }

            $html .= '<div class="ai-faq-item ai-faq-list-item">';
            $html .= '<h4 class="ai-faq-question ai-faq-list-question">' . esc_html($faq['question']) . '</h4>';
            $html .= '<div class="ai-faq-answer ai-faq-list-answer">' . wp_kses_post(wpautop($faq['answer'])) . '</div>';
            $html .= '</div>';
        }

        $html .= '</div>'; // .ai-faq-items
        $html .= '</div>'; // container

        return $html;
    }
    
    /**
     * Render tabs style FAQs
     */
    private function logrfaq_render_tabs_style($faqs, $options, $container_classes) {
        $html = '<div class="' . esc_attr($container_classes) . '">';
        if ($options['show_title']) {
            $html .= '<h3 class="ai-faq-title">' . esc_html($options['title']) . '</h3>';
        }
        // Tab navigation
        $html .= '<div class="ai-faq-tab-headers" role="tablist">';
        foreach ($faqs as $index => $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }
            $index  = absint( $index );
            $active = $index === 0 ? ' active' : '';
            $html .= '<button class="ai-faq-tab-header' . $active . '" data-tab="' . $index . '" role="tab" aria-controls="ai-faq-tab-' . $index . '" aria-selected="' . ($active ? 'true' : 'false') . '">';
            $html .= esc_html($faq['question']);
            $html .= '</button>';
        }
        $html .= '</div>';
        // Tab content
        $html .= '<div class="ai-faq-tab-contents">';
        foreach ($faqs as $index => $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }
            $index  = absint( $index );
            $active = $index === 0 ? ' active' : '';
            $html .= '<div class="ai-faq-tab-content' . $active . '" id="ai-faq-tab-' . $index . '" role="tabpanel" aria-hidden="' . ($active ? 'false' : 'true') . '">';
            $html .= '<div class="ai-faq-answer">' . wp_kses_post(wpautop($faq['answer'])) . '</div>';
            $html .= '</div>';
        }
        $html .= '</div>';
        $html .= '</div>';        
        return $html;
    }
    
    /**
     * Render cards style FAQs (No toggle, direct Q&A display)
     */
    private function logrfaq_render_cards_style($faqs, $options, $container_classes) {
        // Add card style class only for this layout
        $container_classes .= ' ai-faq-card-style';

        $html = '<div class="' . esc_attr($container_classes) . '">';
        if (!empty($options['show_title']) && !empty($options['title'])) {
            $html .= '<h3 class="ai-faq-title">' . esc_html($options['title']) . '</h3>';
        }

        $html .= '<div class="ai-faq-items">';
        foreach ($faqs as $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) continue;

            $html .= '<div class="ai-faq-card">';
            $html .= '<h4 class="ai-faq-question ai-faq-card-question">' . esc_html($faq['question']) . '</h4>';
            $html .= '<div class="ai-faq-answer ai-faq-card-answer">' . wp_kses_post(wpautop($faq['answer'])) . '</div>';
            $html .= '</div>';
        }
        $html .= '</div>'; // .ai-faq-items
        $html .= '</div>'; // container
        return $html;
    }
    
    /**
     * Render toggle style FAQs (Individual toggles using checkboxes)
     */
    private function logrfaq_render_toggle_style($faqs, $options, $container_classes) {
        $html = '<div class="' . esc_attr($container_classes) . '">';
        if ($options['show_title']) {
            $html .= '<h3 class="ai-faq-title">' . esc_html($options['title']) . '</h3>';
        }
        $html .= '<div class="ai-faq-items">';
        foreach ($faqs as $index => $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }
            
            $index = absint( $index );
            $checked = !empty($options['first_open']) && $index === 0 ? ' checked' : '';
            $active_class = !empty($options['first_open']) && $index === 0 ? ' active' : '';
            
            $html .= '<div class="ai-faq-item ai-faq-toggle-item' . $active_class . '">';
            $html .= '<label class="ai-faq-toggle-switch"><input type="checkbox" class="ai-faq-toggle-input" id="ai-faq-toggle-' . $index . '"' . $checked . ' /><span class="ai-faq-toggle-slider round"></span></label>';
            $html .= '<label class="ai-faq-toggle-label" for="ai-faq-toggle-' . $index . '">';
            $html .= '<span class="ai-faq-question-text">' . esc_html($faq['question']) . '</span>';
            $html .= '<span class="ai-faq-toggle-icon" aria-hidden="true"></span>';
            $html .= '</label>';
            $html .= '<div class="ai-faq-answer ai-faq-toggle-answer">';
            $html .= '<div class="ai-faq-answer-content">' . wp_kses_post(wpautop($faq['answer'])) . '</div>';
            $html .= '</div>';
            $html .= '</div>';
        }
        $html .= '</div>';
        $html .= '</div>';
        return $html;
    }
    
    /**
     * Get available styles
     */
    public function get_available_styles() {
        return $this->styles;
    }
    
    /**
     * Render FAQ for specific post
     */
    public function render_post_faqs($post_id, $style = 'accordion', $options = array()) {
        $faqs = get_post_meta($post_id, '_ai_generated_faqs', true);

        if ( empty( $faqs ) || ! is_array( $faqs ) ) {
            return $this->logrfaq_render_faqs( array(), $style, $options );
        }
        return $this->logrfaq_render_faqs($faqs, $style, $options);
    }
    
    /**
     * Get FAQ count for a post
     */
    public function get_faq_count($post_id) {
        $faqs = get_post_meta($post_id, '_ai_generated_faqs', true);
        return is_array($faqs) ? count(array_filter($faqs, function($faq) {
            return isset($faq['question']) && isset($faq['answer']) && !empty(trim($faq['question'])) && !empty(trim($faq['answer']));
        })) : 0;
    }
}
