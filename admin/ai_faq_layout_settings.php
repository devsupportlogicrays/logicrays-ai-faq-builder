<?php
if (!defined('ABSPATH')) exit;

class LOGRFAQ_Layout_Settings {
    

    /**
     * Singleton instance.
     *
     * @var self|null
     */
    private static $instance = null;

    private $option_name = 'logrfaq_layout_options';

    /**
     * Get a shared instance (prevents duplicate hooks from multiple `new` calls).
     *
     * @return self
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {        
        add_action('admin_init', array($this, 'logrfaq_page_init'));
        add_action('admin_enqueue_scripts', array($this, 'logrfaq_enqueue_admin_assets'));
        add_action('wp_ajax_logrfaq_preview_layout', array($this, 'logrfaq_handle_preview_ajax'));
        add_action('wp_ajax_logrfaq_reset_layout', array($this, 'logrfaq_handle_reset_ajax'));
        
        // Enqueue frontend styles
        add_action('wp_enqueue_scripts', array($this, 'logrfaq_enqueue_frontend_styles'));
    }    

    public function logrfaq_enqueue_admin_assets($hook) {
        if ( false === strpos( (string) $hook, 'lr-ai-faq-layout-settings' ) ) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Enqueue custom admin assets
        wp_enqueue_style(
            'ai-faq-layout-admin',
            LOGRFAQ_PLUGIN_URL . 'assets/css/layout-admin.css',
            array('wp-color-picker'),
            LOGRFAQ_VERSION
        );
        
        wp_enqueue_script(
            'ai-faq-layout-admin',
            LOGRFAQ_PLUGIN_URL . 'assets/js/layout-admin.js',
            array('jquery', 'wp-color-picker'),
            LOGRFAQ_VERSION,
            true
        );

        // Sanitize localization data
        $localize_data = array(
            'ajaxUrl' => esc_url_raw(admin_url('admin-ajax.php')),
            'nonce' => wp_create_nonce('logrfaq_layout_nonce'),
            'strings' => array(
                'preview' => sanitize_text_field(__('Preview', 'logicrays-ai-faq-builder')),
                'reset' => sanitize_text_field(__('Reset to Default', 'logicrays-ai-faq-builder')),
                'saving' => sanitize_text_field(__('Saving...', 'logicrays-ai-faq-builder')),
                'saved' => sanitize_text_field(__('Settings Saved!', 'logicrays-ai-faq-builder')),
                'error' => sanitize_text_field(__('Error saving settings', 'logicrays-ai-faq-builder')),
                'resetConfirm' => sanitize_text_field(__('Are you sure you want to reset all layout settings to default?', 'logicrays-ai-faq-builder'))
            )
        );

        wp_localize_script('ai-faq-layout-admin', 'logrfaqLayoutAdmin', $localize_data);
    }

	    public function logrfaq_enqueue_frontend_styles() {
	        wp_enqueue_style(
	            'ai-faq-frontend',
	            LOGRFAQ_PLUGIN_URL . 'assets/css/faq-frontend.css',
	            array(),
            LOGRFAQ_VERSION
        );
        
        // Add custom CSS
        $custom_css = $this->logrfaq_generate_custom_css();
        if ($custom_css) {
            wp_add_inline_style('ai-faq-frontend', $custom_css);
        }
    }

    public function logrfaq_page_init() {
        register_setting(
            'logrfaq_layout_group',
            $this->option_name,
            array($this, 'logrfaq_sanitize_options')
        );
    }

    public function logrfaq_create_settings_page() {
        $options = $this->get_options();
        ?>
        <div class="wrap ai-faq-layout-settings">
            <h1><?php esc_html_e('AI FAQ Layout Settings', 'logicrays-ai-faq-builder'); ?></h1>
            
            <div class="ai-faq-layout-container">
                <div class="ai-faq-settings-panel">
                    <form method="post" action="options.php" id="ai-faq-layout-form">
                        <?php
                        settings_fields('logrfaq_layout_group');
                        do_settings_sections('logrfaq_layout_group');
                        ?>

                        <!-- General Settings -->
                        <div class="ai-faq-settings-section">
                            <h2><?php esc_html_e('General Settings', 'logicrays-ai-faq-builder'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('First FAQ Open by Default', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <label class="ai-faq-toggle-switch">
                                            <input type="hidden" name="<?php echo esc_attr($this->option_name); ?>[first_open]" value="0" />
                                            <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[first_open]"
                                                   value="1" <?php checked((int) $options['first_open'], 1); ?> />
                                            <span class="ai-faq-toggle-slider round"></span>
                                        </label>
                                        <span class="ai-faq-toggle-label-text"><?php esc_html_e('Automatically expand the first FAQ item', 'logicrays-ai-faq-builder'); ?></span>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row"><?php esc_html_e('Animation Speed', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[animation_speed]" 
                                               min="100" max="1000" step="50" 
                                               value="<?php echo esc_attr($options['animation_speed']); ?>"
                                               id="animation_speed" />
                                        <span class="range-value"><?php echo esc_html($options['animation_speed']); ?>ms</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Colors & Typography -->
                        <div class="ai-faq-settings-section">
                            <h2><?php esc_html_e('Colors & Typography', 'logicrays-ai-faq-builder'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Background Color', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[bg_color]" 
                                            value="<?php echo esc_attr($options['bg_color']); ?>" 
                                            class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Question Background', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[question_bg]" 
                                               value="<?php echo esc_attr($options['question_bg']); ?>" 
                                               class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Question Text Color', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[question_color]" 
                                               value="<?php echo esc_attr($options['question_color']); ?>" 
                                               class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Answer Background', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[answer_bg]" 
                                               value="<?php echo esc_attr($options['answer_bg']); ?>" 
                                               class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Answer Text Color', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[answer_color]" 
                                               value="<?php echo esc_attr($options['answer_color']); ?>" 
                                               class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Border Color', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[border_color]" 
                                               value="<?php echo esc_attr($options['border_color']); ?>" 
                                               class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Font Family', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <select name="<?php echo esc_attr($this->option_name); ?>[font_family]">
                                            <?php
                                            $fonts = $this->logrfaq_get_available_fonts();
                                            foreach ($fonts as $key => $label) {
                                                echo '<option value="' . esc_attr($key) . '" ' . selected($options['font_family'], $key, false) . '>' . esc_html($label) . '</option>';
                                            }
                                            ?>
                                        </select>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Question Font Size', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[question_font_size]" 
                                               min="12" max="32" step="1" 
                                               value="<?php echo esc_attr($options['question_font_size']); ?>"
                                               id="question_font_size" />
                                        <span class="range-value"><?php echo esc_html($options['question_font_size']); ?>px</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Answer Font Size', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[answer_font_size]" 
                                               min="12" max="24" step="1" 
                                               value="<?php echo esc_attr($options['answer_font_size']); ?>"
                                               id="answer_font_size" />
                                        <span class="range-value"><?php echo esc_html($options['answer_font_size']); ?>px</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Spacing & Layout -->
                        <div class="ai-faq-settings-section">
                            <h2><?php esc_html_e('Spacing & Layout', 'logicrays-ai-faq-builder'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Container Padding', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[container_padding]" 
                                               min="0" max="50" step="5" 
                                               value="<?php echo esc_attr($options['container_padding']); ?>"
                                               id="container_padding" />
                                        <span class="range-value"><?php echo esc_html($options['container_padding']); ?>px</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Question Padding', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[question_padding]" 
                                               min="5" max="30" step="5" 
                                               value="<?php echo esc_attr($options['question_padding']); ?>"
                                               id="question_padding" />
                                        <span class="range-value"><?php echo esc_html($options['question_padding']); ?>px</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Answer Padding', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[answer_padding]" 
                                               min="5" max="30" step="5" 
                                               value="<?php echo esc_attr($options['answer_padding']); ?>"
                                               id="answer_padding" />
                                        <span class="range-value"><?php echo esc_html($options['answer_padding']); ?>px</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Item Spacing', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[item_spacing]" 
                                               min="0" max="30" step="5" 
                                               value="<?php echo esc_attr($options['item_spacing']); ?>"
                                               id="item_spacing" />
                                        <span class="range-value"><?php echo esc_html($options['item_spacing']); ?>px</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Border Width', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[border_width]" 
                                               min="0" max="5" step="1" 
                                               value="<?php echo esc_attr($options['border_width']); ?>"
                                               id="border_width" />
                                        <span class="range-value"><?php echo esc_html($options['border_width']); ?>px</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Border Radius', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[border_radius]" 
                                               min="0" max="20" step="2" 
                                               value="<?php echo esc_attr($options['border_radius']); ?>"
                                               id="border_radius" />
                                        <span class="range-value"><?php echo esc_html($options['border_radius']); ?>px</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Icon Settings -->
                        <div class="ai-faq-settings-section">
                            <h2><?php esc_html_e('Icon Settings', 'logicrays-ai-faq-builder'); ?></h2>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Show Icons', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <label class="ai-faq-toggle-switch">
                                            <input type="hidden" name="<?php echo esc_attr($this->option_name); ?>[show_icons]" value="0" />
                                            <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[show_icons]" 
                                                   value="1" <?php checked((int) $options['show_icons'], 1); ?> />
                                            <span class="ai-faq-toggle-slider round"></span>
                                        </label>
                                        <span class="ai-faq-toggle-label-text"><?php esc_html_e('Display expand/collapse icons', 'logicrays-ai-faq-builder'); ?></span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Icon Style', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <select name="<?php echo esc_attr($this->option_name); ?>[icon_style]">
                                            <option value="plus-minus" <?php selected($options['icon_style'], 'plus-minus'); ?>><?php esc_html_e('Plus/Minus', 'logicrays-ai-faq-builder'); ?></option>
                                            <option value="arrow" <?php selected($options['icon_style'], 'arrow'); ?>><?php esc_html_e('Arrow', 'logicrays-ai-faq-builder'); ?></option>
                                            <option value="chevron" <?php selected($options['icon_style'], 'chevron'); ?>><?php esc_html_e('Chevron', 'logicrays-ai-faq-builder'); ?></option>
                                            <option value="caret" <?php selected($options['icon_style'], 'caret'); ?>><?php esc_html_e('Caret', 'logicrays-ai-faq-builder'); ?></option>
                                        </select>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Icon Position', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <select name="<?php echo esc_attr($this->option_name); ?>[icon_position]">
                                            <option value="right" <?php selected($options['icon_position'], 'right'); ?>><?php esc_html_e('Right', 'logicrays-ai-faq-builder'); ?></option>
                                            <option value="left" <?php selected($options['icon_position'], 'left'); ?>><?php esc_html_e('Left', 'logicrays-ai-faq-builder'); ?></option>
                                        </select>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Icon Color', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[icon_color]" 
                                               value="<?php echo esc_attr($options['icon_color']); ?>" 
                                               class="ai-faq-color-picker" />
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Icon Background', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="text" name="<?php echo esc_attr($this->option_name); ?>[icon_bg_color]" 
                                               value="<?php echo esc_attr($options['icon_bg_color']); ?>" 
                                               class="ai-faq-color-picker" />
                                        <p class="description"><?php esc_html_e('Background color for icons (leave empty for transparent)', 'logicrays-ai-faq-builder'); ?></p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Icon Size', 'logicrays-ai-faq-builder'); ?></th>
                                    <td>
                                        <input type="range" name="<?php echo esc_attr($this->option_name); ?>[icon_size]" 
                                               min="12" max="32" step="2" 
                                               value="<?php echo esc_attr($options['icon_size']); ?>"
                                               id="icon_size" />
                                        <span class="range-value"><?php echo esc_html($options['icon_size']); ?>px</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="ai-faq-form-actions">
                            <?php submit_button(esc_html__('Save Settings', 'logicrays-ai-faq-builder'), 'primary', 'submit', false); ?>
                            <button type="button" class="button" id="ai-faq-preview-btn">
                                <?php esc_html_e('Preview Changes', 'logicrays-ai-faq-builder'); ?>
                            </button>
                            <button type="button" class="button" id="ai-faq-reset-btn">
                                <?php esc_html_e('Reset to Default', 'logicrays-ai-faq-builder'); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="ai-faq-preview-panel">
                    <h3><?php esc_html_e('Live Preview', 'logicrays-ai-faq-builder'); ?></h3>
                    <div id="ai-faq-preview-container">
                        <?php // Phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php echo $this->logrfaq_generate_preview_html(); ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function get_options() {
        $defaults = array(
            'template' => 'accordion',
            'animation' => 'slide',
            'animation_speed' => 400,
            'first_open' => 0,
            'bg_color' => '#ffffff',
            'question_bg' => '#f8f9fa',
            'question_color' => '#333333',
            'answer_bg' => '#ffffff',
            'answer_color' => '#666666',
            'border_color' => '#dee2e6',
            'font_family' => 'inherit',
            'question_font_size' => 16,
            'answer_font_size' => 14,
            'container_padding' => 24,
            'question_padding' => 15,
            'answer_padding' => 15,
            'item_spacing' => 10,
            'border_width' => 1,
            'border_radius' => 4,
            'show_icons' => 1,
            'icon_style' => 'plus-minus',
            'icon_position' => 'right',
            'icon_color' => '#666666',
            'icon_bg_color' => '',
            'icon_size' => 16
        );

        $options = get_option($this->option_name, array());
        return wp_parse_args($options, $defaults);
    }

    public function logrfaq_sanitize_options($input) {
        if (!is_array($input)) {
            return array();
        }
        
        $sanitized = array();
        
        // Sanitize each field with proper validation
        $sanitized['template'] = isset($input['template']) ? sanitize_text_field($input['template']) : 'accordion';
        $sanitized['animation'] = isset($input['animation']) ? sanitize_text_field($input['animation']) : 'slide';
        $sanitized['animation_speed'] = isset($input['animation_speed']) ? absint($input['animation_speed']) : 400;
        $sanitized['first_open'] = (isset($input['first_open']) && (string)$input['first_open'] === '1') ? 1 : 0;
        $sanitized['bg_color'] = isset($input['bg_color']) ? sanitize_hex_color($input['bg_color']) : '#ffffff';
        $sanitized['question_bg'] = isset($input['question_bg']) ? sanitize_hex_color($input['question_bg']) : '#f8f9fa';
        $sanitized['question_color'] = isset($input['question_color']) ? sanitize_hex_color($input['question_color']) : '#333333';
        $sanitized['answer_bg'] = isset($input['answer_bg']) ? sanitize_hex_color($input['answer_bg']) : '#ffffff';
        $sanitized['answer_color'] = isset($input['answer_color']) ? sanitize_hex_color($input['answer_color']) : '#666666';
        $sanitized['border_color'] = isset($input['border_color']) ? sanitize_hex_color($input['border_color']) : '#dee2e6';
        $sanitized['font_family'] = isset($input['font_family']) ? sanitize_text_field($input['font_family']) : 'inherit';
        $sanitized['question_font_size'] = isset($input['question_font_size']) ? absint($input['question_font_size']) : 16;
        $sanitized['answer_font_size'] = isset($input['answer_font_size']) ? absint($input['answer_font_size']) : 14;
        $sanitized['container_padding'] = isset($input['container_padding']) ? absint($input['container_padding']) : 24;
        $sanitized['question_padding'] = isset($input['question_padding']) ? absint($input['question_padding']) : 15;
        $sanitized['answer_padding'] = isset($input['answer_padding']) ? absint($input['answer_padding']) : 15;
        $sanitized['item_spacing'] = isset($input['item_spacing']) ? absint($input['item_spacing']) : 10;
        $sanitized['border_width'] = isset($input['border_width']) ? absint($input['border_width']) : 1;
        $sanitized['border_radius'] = isset($input['border_radius']) ? absint($input['border_radius']) : 4;
        $sanitized['show_icons'] = (isset($input['show_icons']) && (string)$input['show_icons'] === '1') ? 1 : 0;
        $sanitized['icon_style'] = isset($input['icon_style']) ? sanitize_text_field($input['icon_style']) : 'plus-minus';
        $sanitized['icon_position'] = isset($input['icon_position']) ? sanitize_text_field($input['icon_position']) : 'right';
        $sanitized['icon_color'] = isset($input['icon_color']) ? sanitize_hex_color($input['icon_color']) : '#666666';
        $sanitized['icon_bg_color'] = isset($input['icon_bg_color']) ? sanitize_hex_color($input['icon_bg_color']) : '';
        $sanitized['icon_size'] = isset($input['icon_size']) ? absint($input['icon_size']) : 16;

        return $sanitized;
    }

    private function logrfaq_get_available_fonts() {
        return array(
            'inherit' => __('Theme Default', 'logicrays-ai-faq-builder'),
            '"Arial", sans-serif' => 'Arial',
            '"Helvetica Neue", Helvetica, sans-serif' => 'Helvetica',
            '"Georgia", "Times New Roman", serif' => 'Georgia',
            '"Times New Roman", Times, serif' => 'Times New Roman',
            '"Courier New", Courier, monospace' => 'Courier New',
            '"Verdana", Geneva, sans-serif' => 'Verdana',
            '"Trebuchet MS", "Lucida Grande", sans-serif' => 'Trebuchet MS',
            '"Open Sans", sans-serif' => 'Open Sans',
            '"Roboto", sans-serif' => 'Roboto',
            '"Lato", sans-serif' => 'Lato',
            '"Poppins", sans-serif' => 'Poppins'
        );
    }

    private function logrfaq_generate_preview_html() {
        $options = $this->get_options();
        $sample_faqs = array(
            array(
                'question' => 'What is AI FAQ Builder?',
                'answer' => 'AI FAQ Builder is a powerful WordPress plugin that allows you to create and manage FAQ sections with AI assistance.'
            ),
            array(
                'question' => 'How do I customize the appearance?',
                'answer' => 'You can customize colors, fonts, spacing, and animations using the layout settings panel.'
            ),
            array(
                'question' => 'Is it mobile responsive?',
                'answer' => 'Yes, all FAQ templates are fully responsive and work great on mobile devices.'
            )
        );

        $first_open_class = $options['first_open'] ? ' ai-faq-first-open' : '';
        $show_icons_class = $options['show_icons'] ? '' : ' ai-faq-hide-icons';
        $icon_position_class = ' ai-faq-icon-' . esc_attr($options['icon_position']);

        $html = '<div class="ai-faq-container ai-faq-preview' . esc_attr($first_open_class) . esc_attr($show_icons_class) . esc_attr($icon_position_class) . '" style="max-width: 100%; margin: 0 auto;">';
        foreach ($sample_faqs as $index => $faq) {
            $is_first = $index === 0;
            $is_open = $is_first && $options['first_open'];
            
            $html .= '<div class="ai-faq-item' . ($is_open ? ' active' : '') . '" data-index="' . esc_attr($index) . '">';
            $html .= '<div class="ai-faq-question">';
            $html .= '<h4 class="ai-faq-question-text">' . esc_html($faq['question']) . '</h4>';
            if ($options['show_icons']) {
                $icon = $this->logrfaq_get_icon_content($options['icon_style'], $is_open);
                $html .= '<span class="ai-faq-icon ai-faq-toggle-icon">' . $icon . '</span>';
            }
            $html .= '</div>';
            $html .= '<div class="ai-faq-answer" style="' . ($is_open ? 'display: block;' : 'display: none;') . '">';
            $html .= '<p>' . esc_html($faq['answer']) . '</p>';
            $html .= '</div>';
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    private function logrfaq_get_icon_content($style, $is_open = false) {
        switch ($style) {
            case 'arrow':
                return $is_open ? '↑' : '↓';
            case 'chevron':
                return $is_open ? '⌃' : '⌄';
            case 'caret':
                return $is_open ? '▲' : '▼';
            default: // plus-minus
                return $is_open ? '−' : '+';
        }
    }

    public function logrfaq_generate_custom_css() {
        $options = $this->get_options();
        
        // Sanitize all CSS values
        $bg_color = sanitize_hex_color($options['bg_color']);
        $question_bg = sanitize_hex_color($options['question_bg']);
        $question_color = sanitize_hex_color($options['question_color']);
        $answer_bg = sanitize_hex_color($options['answer_bg']);
        $answer_color = sanitize_hex_color($options['answer_color']);
        $border_color = sanitize_hex_color($options['border_color']);
        $icon_color = sanitize_hex_color($options['icon_color']);
        $icon_bg_color = sanitize_hex_color($options['icon_bg_color']);
        
        $container_padding = absint($options['container_padding']);
        $question_padding = absint($options['question_padding']);
        $answer_padding = absint($options['answer_padding']);
        $item_spacing = absint($options['item_spacing']);
        $border_width = absint($options['border_width']);
        $border_radius = absint($options['border_radius']);
        $question_font_size = absint($options['question_font_size']);
        $answer_font_size = absint($options['answer_font_size']);
        $icon_size = absint($options['icon_size']);
        $animation_speed = absint($options['animation_speed']);
        
        $font_family = sanitize_text_field($options['font_family']);
        
        // Build icon background style
        $icon_bg_style = '';
        if (!empty($icon_bg_color)) {
            $icon_bg_style = "
                background-color: {$icon_bg_color} !important;
                border-radius: 50% !important;
                padding: 6px !important;
                width: auto !important;
                height: auto !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
            ";
        }
        
        $css = "
        /* FAQ Container Styles */
        body .ai-faq-container {
            background-color: {$bg_color} !important;
            padding: {$container_padding}px !important;
            border-radius: {$border_radius}px !important;
            font-family: {$font_family} !important;
        }
        
        /* FAQ Title */
        body .ai-faq-container .ai-faq-title {
            text-align: center !important;
            font-family: {$font_family} !important;
            font-size: " . ($question_font_size + 8) . "px !important;
            color: {$question_color} !important;
            margin-bottom: " . ($item_spacing + 10) . "px !important;
        }
        
        /* FAQ Item */
        body .ai-faq-container .ai-faq-item {
            margin-bottom: {$item_spacing}px !important;
            border: {$border_width}px solid {$border_color} !important;
            border-radius: {$border_radius}px !important;
            overflow: hidden !important;
        }
        
        /* FAQ Question */
        body .ai-faq-container .ai-faq-question {
            background-color: {$question_bg} !important;
            color: {$question_color} !important;
            padding: {$question_padding}px !important;
            font-size: {$question_font_size}px !important;
            font-family: {$font_family} !important;
            cursor: pointer !important;
            border: none !important;
            width: 100% !important;
            text-align: left !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            transition: background-color 0.3s ease, opacity 0.3s ease !important;
        }
        
        body .ai-faq-container .ai-faq-question:hover {
            opacity: 0.8 !important;
        }
        
        /* FAQ Question Text */
        body .ai-faq-container .ai-faq-question-text,
        body .ai-faq-container .ai-faq-question h4 {
            font-family: {$font_family} !important;
            font-size: {$question_font_size}px !important;
            color: {$question_color} !important;
            margin: 0 !important;
            font-weight: 600 !important;
            line-height: 1.4 !important;
        }
        
        /* FAQ Answer */
        body .ai-faq-container .ai-faq-answer {
            background-color: {$answer_bg} !important;
            color: {$answer_color} !important;
            padding: {$answer_padding}px !important;
            font-size: {$answer_font_size}px !important;
            font-family: {$font_family} !important;
            border-top: 1px solid {$border_color} !important;
        }
        
        body .ai-faq-container .ai-faq-answer p {
            color: {$answer_color} !important;
            font-size: {$answer_font_size}px !important;
            font-family: {$font_family} !important;
            line-height: 1.6 !important;
            margin: 0 !important;
        }
        
        /* FAQ Icons */
        body .ai-faq-container .ai-faq-icon,
        body .ai-faq-container .ai-faq-toggle-icon {
            color: {$icon_color} !important;
            font-weight: bold !important;
            font-size: {$icon_size}px !important;
            line-height: 1 !important;
            transition: transform {$animation_speed}ms cubic-bezier(0.4, 0, 0.2, 1), 
                        background-color 0.3s ease !important;
            {$icon_bg_style}
        }
        
        /* Hide icons if disabled */
        body .ai-faq-container.ai-faq-hide-icons .ai-faq-icon,
        body .ai-faq-container.ai-faq-hide-icons .ai-faq-toggle-icon {
            display: none !important;
        }
        
        /* Icon position styles */
        body .ai-faq-container.ai-faq-icon-left .ai-faq-question {
            flex-direction: row-reverse !important;
        }
        
        body .ai-faq-container.ai-faq-icon-left .ai-faq-toggle-icon {
            margin-left: 0 !important;
            margin-right: 10px !important;
        }
        
        body .ai-faq-container.ai-faq-icon-right .ai-faq-toggle-icon {
            margin-right: 0 !important;
            margin-left: 10px !important;
        }
        
        /* Animation styles */
        body .ai-faq-container .ai-faq-answer {
            transition: height {$animation_speed}ms cubic-bezier(0.4, 0, 0.2, 1), 
                        opacity {$animation_speed}ms cubic-bezier(0.4, 0, 0.2, 1) !important;
        }
        
        /* First item open by default */
        body .ai-faq-container.ai-faq-first-open .ai-faq-item:first-child .ai-faq-answer {
            display: block !important;
        }
        
        /* Toggle specific styles */
        body .ai-faq-container.ai-faq-toggle .ai-faq-toggle-label {
            background-color: {$question_bg} !important;
            color: {$question_color} !important;
            padding: {$question_padding}px !important;
            font-size: {$question_font_size}px !important;
            font-family: {$font_family} !important;
        }
        
        body .ai-faq-container.ai-faq-toggle .ai-faq-answer-toggle {
            background-color: {$answer_bg} !important;
            color: {$answer_color} !important;
            padding: {$answer_padding}px !important;
            font-size: {$answer_font_size}px !important;
            font-family: {$font_family} !important;
        }
        
        /* Tabs specific styles */
        body .ai-faq-container.ai-faq-tabs .ai-faq-tab-headers {
            background-color: {$bg_color} !important;
            padding: {$container_padding}px !important;
            border-radius: {$border_radius}px !important;
        }
        
        body .ai-faq-container.ai-faq-tabs .ai-faq-tab-header {
            background-color: {$question_bg} !important;
            color: {$question_color} !important;
            padding: {$question_padding}px !important;
            font-size: {$question_font_size}px !important;
            font-family: {$font_family} !important;
            border: {$border_width}px solid {$border_color} !important;
            border-radius: {$border_radius}px !important;
            margin-bottom: {$item_spacing}px !important;
            box-shadow: none !important;
            transition: all 0.3s ease !important;
        }
        
        body .ai-faq-container.ai-faq-tabs .ai-faq-tab-header:hover {
            background-color: {$question_bg} !important;
            opacity: 0.8 !important;
            border-color: {$border_color} !important;
            color: {$question_color} !important;
        }
        
        body .ai-faq-container.ai-faq-tabs .ai-faq-tab-header.active {
            background-color: {$answer_bg} !important;
            color: {$answer_color} !important;
            border-color: {$icon_color} !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06) !important;
        }
        
        body .ai-faq-container.ai-faq-tabs .ai-faq-tab-contents {
            background-color: {$answer_bg} !important;
            border: {$border_width}px solid {$border_color} !important;
            border-radius: {$border_radius}px !important;
            margin-top: {$item_spacing}px !important;
        }
        
        body .ai-faq-container.ai-faq-tabs .ai-faq-tab-content {
            background-color: {$answer_bg} !important;
            color: {$answer_color} !important;
            padding: {$answer_padding}px !important;
            font-size: {$answer_font_size}px !important;
            font-family: {$font_family} !important;
        }
        
        body .ai-faq-container.ai-faq-tabs .ai-faq-answer {
            background-color: {$answer_bg} !important;
            color: {$answer_color} !important;
            padding: {$answer_padding}px !important;
            font-size: {$answer_font_size}px !important;
            font-family: {$font_family} !important;
        }
        
        /* Responsive styles */
        @media screen and (max-width: 768px) {
            body .ai-faq-container {
                padding: " . max(10, $container_padding - 10) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-question {
                padding: " . max(10, $question_padding - 5) . "px !important;
                font-size: " . max(14, $question_font_size - 2) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-question-text,
            body .ai-faq-container .ai-faq-question h4 {
                font-size: " . max(14, $question_font_size - 2) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-answer {
                padding: " . max(10, $answer_padding - 5) . "px !important;
                font-size: " . max(12, $answer_font_size - 2) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-answer p {
                font-size: " . max(12, $answer_font_size - 2) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-toggle-icon {
                font-size: " . max(14, $icon_size - 2) . "px !important;
            }
        }
        
        @media screen and (max-width: 480px) {
            body .ai-faq-container {
                padding: " . max(5, $container_padding - 15) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-question {
                padding: " . max(8, $question_padding - 7) . "px !important;
                font-size: " . max(13, $question_font_size - 3) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-question-text,
            body .ai-faq-container .ai-faq-question h4 {
                font-size: " . max(13, $question_font_size - 3) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-answer {
                padding: " . max(8, $answer_padding - 7) . "px !important;
                font-size: " . max(11, $answer_font_size - 3) . "px !important;
            }
            
            body .ai-faq-container .ai-faq-answer p {
                font-size: " . max(11, $answer_font_size - 3) . "px !important;
            }
        }
        ";

        return $css;
    }

    public function logrfaq_handle_preview_ajax() {
        // Verify nonce first
        if (!check_ajax_referer('logrfaq_layout_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed', 'logicrays-ai-faq-builder'));
            wp_die();
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied', 'logicrays-ai-faq-builder'));
            wp_die();
        }

        $preview_html = $this->logrfaq_generate_preview_html();
        wp_send_json_success(array('html' => $preview_html));
    }

    public function logrfaq_handle_reset_ajax() {
        // Verify nonce first
        if (!check_ajax_referer('logrfaq_layout_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed', 'logicrays-ai-faq-builder'));
            wp_die();
        }
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied', 'logicrays-ai-faq-builder'));
            wp_die();
        }

        $deleted = delete_option($this->option_name);
        if ($deleted) {
            wp_send_json_success(__('Settings reset to default', 'logicrays-ai-faq-builder'));
        } else {
            wp_send_json_error(__('Failed to reset settings', 'logicrays-ai-faq-builder'));
        }
    }
}

// Initialize the layout settings
LOGRFAQ_Layout_Settings::instance();

if (!function_exists('logrfaq_get_layout_options')) {
    function logrfaq_get_layout_options() {
        if ( class_exists( 'LOGRFAQ_Layout_Settings' ) && method_exists( 'LOGRFAQ_Layout_Settings', 'instance' ) ) {
            return LOGRFAQ_Layout_Settings::instance()->get_options();
        }

        // Fallback: avoid fatals if class is unavailable.
        $defaults = array(
            'template' => 'accordion',
            'animation' => 'slide',
            'animation_speed' => 400,
            'first_open' => 0,
            'bg_color' => '#ffffff',
            'question_bg' => '#f8f9fa',
            'question_color' => '#333333',
            'answer_bg' => '#ffffff',
            'answer_color' => '#666666',
            'border_color' => '#dee2e6',
            'font_family' => 'inherit',
            'question_font_size' => 16,
            'answer_font_size' => 14,
            'container_padding' => 24,
            'question_padding' => 15,
            'answer_padding' => 15,
            'item_spacing' => 10,
            'border_width' => 1,
            'border_radius' => 4,
            'show_icons' => 1,
            'icon_style' => 'plus-minus',
            'icon_position' => 'right',
            'icon_color' => '#666666',
            'icon_bg_color' => '',
            'icon_size' => 16,
        );

        $options = get_option( 'logrfaq_layout_options', array() );
        return wp_parse_args( is_array( $options ) ? $options : array(), $defaults );
    }
}
