<?php
if (!defined('ABSPATH')) exit;

class LOGRFAQ_Post_Type {
    
    private $settings;
    
    public function __construct() {
        // Load settings on initialization
        $this->logrfaq_load_settings();
        
        add_action('init', array($this, 'logrfaq_register_faq_group_post_type'), 5);
        add_action('admin_menu', array($this, 'logrfaq_add_faq_menu'), 20);
        add_action('add_meta_boxes', array($this, 'logrfaq_add_faq_group_meta_boxes'));
        add_action('save_post', array($this, 'logrfaq_save_faq_group_meta'), 10, 2);
        add_action('admin_enqueue_scripts', array($this, 'logrfaq_enqueue_admin_scripts'));
        add_action('wp_ajax_logrfaq_generate_group_faqs', array($this, 'logrfaq_handle_generate_group_faqs_ajax'));
        add_action('manage_logrfaq_group_posts_custom_column', array($this, 'logrfaq_display_shortcode_column'), 10, 2);
        add_filter('manage_logrfaq_group_posts_columns', array($this, 'logrfaq_add_shortcode_column'));
        
        // Register shortcode
        add_shortcode('logrfaq_group', array($this, 'logrfaq_render_faq_group_shortcode'));
        add_shortcode('logicrays_ai_faq_group', array($this, 'logrfaq_render_faq_group_shortcode'));
        
        // Add settings update hook to refresh our settings
        add_action('update_option_logrfaq_builder_options', array($this, 'logrfaq_builder_on_settings_update'), 10, 2);
        add_action('update_option_logicrays_ai_faq_builder_options', array($this, 'logrfaq_builder_on_settings_update'), 10, 2);
        
    }

    /**
     * Load plugin settings
     */
    private function logrfaq_load_settings() {
        if (function_exists('logrfaq_get_option')) {
            $this->settings = array(
                'api_provider' => logrfaq_get_option('api_provider', 'openai'),
                'api_key' => logrfaq_get_option('api_key', ''),
                'faq_count' => logrfaq_get_option('faq_count', 5),
                'faq_style' => logrfaq_get_option('faq_style', 'accordion'),
                'auto_generate_products' => logrfaq_get_option('auto_generate_products', 0),
                'auto_generate_posts' => logrfaq_get_option('auto_generate_posts', 0),
                'auto_generate_pages' => logrfaq_get_option('auto_generate_pages', 0)
            );
        } else {
            // Fallback to direct option calls
            $options = get_option('logrfaq_options', array());
            $this->settings = wp_parse_args($options, array(
                'api_provider' => 'openai',
                'api_key' => '',
                'faq_count' => 5,
                'faq_style' => 'accordion',
                'auto_generate_products' => 0,
                'auto_generate_posts' => 0,
                'auto_generate_pages' => 0
            ));
        }
    }

    /**
     * Handle settings update
     */
    public function logrfaq_builder_on_settings_update($old_value, $new_value) {
        $this->logrfaq_load_settings();
    }


    /**
     * Check if API is configured
     */
    private function logrfaq_is_api_configured() {
        return !empty($this->settings['api_key']) && !empty($this->settings['api_provider']);
    }

    public function logrfaq_register_faq_group_post_type() {
        $labels = array(
            'name' => __('FAQ Groups', 'logicrays-ai-faq-builder'),
            'singular_name' => __('FAQ Group', 'logicrays-ai-faq-builder'),
            'menu_name' => __('FAQ Groups', 'logicrays-ai-faq-builder'),
            'add_new' => __('Add New Group', 'logicrays-ai-faq-builder'),
            'add_new_item' => __('Add New FAQ Group', 'logicrays-ai-faq-builder'),
            'edit_item' => __('Edit FAQ Group', 'logicrays-ai-faq-builder'),
            'new_item' => __('New FAQ Group', 'logicrays-ai-faq-builder'),
            'view_item' => __('View FAQ Group', 'logicrays-ai-faq-builder'),
            'search_items' => __('Search FAQ Groups', 'logicrays-ai-faq-builder'),
            'not_found' => __('No FAQ Groups found', 'logicrays-ai-faq-builder'),
            'not_found_in_trash' => __('No FAQ Groups found in Trash', 'logicrays-ai-faq-builder'),
        );
        
        $args = array(
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'has_archive' => false,
            'menu_icon' => 'dashicons-editor-help',
            'supports' => array('title'),
            'show_in_admin_bar' => false,
            'show_in_nav_menus' => false,
            'can_export' => true,
            'exclude_from_search' => true,
            'publicly_queryable' => false,
        );
        
        register_post_type('logrfaq_group', $args);
    }

    public function logrfaq_add_faq_menu() {
        // Add FAQ Groups as submenu under AI FAQ Builder
        add_submenu_page(
            'lr-ai-faq-builder-admin',
            __('FAQ Groups', 'logicrays-ai-faq-builder'),
            __('FAQ Groups', 'logicrays-ai-faq-builder'),
            'manage_options',
            'edit.php?post_type=logrfaq_group'
        );
    }

    public function logrfaq_add_faq_group_meta_boxes() {
        add_meta_box(
            'faq-group-questions',
            __('FAQ Questions & Answers', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_render_faq_group_meta_box'),
            'logrfaq_group',
            'normal',
            'high'
        );
        
        add_meta_box(
            'faq-group-shortcode',
            __('Shortcode', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_render_shortcode_meta_box'),
            'logrfaq_group',
            'side',
            'default'
        );

        // Add settings info meta box if API not configured
        if (!$this->logrfaq_is_api_configured()) {
            add_meta_box(
                'faq-group-settings-info',
                __('Configuration Required', 'logicrays-ai-faq-builder'),
                array($this, 'logrfaq_render_settings_info_meta_box'),
                'logrfaq_group',
                'side',
                'high'
            );
        }
    }

    /**
     * Render settings info meta box
     */
    public function logrfaq_render_settings_info_meta_box($post) {
        ?>
        <div class="faq-settings-notice">
            <p><strong><?php esc_html_e('AI Generation Not Available', 'logicrays-ai-faq-builder'); ?></strong></p>
            <p><?php esc_html_e('To use AI FAQ generation, you need to configure your API settings.', 'logicrays-ai-faq-builder'); ?></p>

            <h4><?php esc_html_e('Required Settings:', 'logicrays-ai-faq-builder'); ?></h4>
            <ul>
                <?php if (empty($this->settings['api_provider']) || $this->settings['api_provider'] === ''): ?>
                    <li style="color: #d63638;"><?php esc_html_e('AI Provider not selected', 'logicrays-ai-faq-builder'); ?></li>
                <?php else: ?>
                <li style="color: #00a32a;">
                     <?php
                        echo sprintf(
                            /* translators: %s: Name of the AI provider */
                            esc_html__( 'AI Provider: %s', 'logicrays-ai-faq-builder' ),
                            esc_html( ucfirst( $this->settings['api_provider'] ) )
                        );
                    ?>
                </li>                
                <?php endif; ?>
                
                <?php if (empty($this->settings['api_key'])): ?>
                <li style="color: #d63638;"><?php esc_html_e( 'API Key not configured', 'logicrays-ai-faq-builder' ); ?></li>
                <?php else: ?>
                <li style="color: #00a32a;"><?php esc_html_e( 'API Key configured', 'logicrays-ai-faq-builder' ); ?></li>
                <?php endif; ?>
            </ul>
            
            <p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=lr-ai-faq-builder-admin' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Configure Settings', 'logicrays-ai-faq-builder' ); ?>
                </a>
            </p>
            
            <p class="description">
                <?php esc_html_e( 'You can still add FAQs manually even without API configuration.', 'logicrays-ai-faq-builder' ); ?>
            </p>
        </div>
        <?php
    }

    public function logrfaq_render_faq_group_meta_box($post) {
        wp_nonce_field('faq_group_meta_box', 'faq_group_meta_box_nonce');
        
        $faqs = get_post_meta($post->ID, '_faq_group_questions', true);
        if (!is_array($faqs)) {
            $faqs = array();
        }

        // Show current settings info
        $this->logrfaq_render_current_settings_info();
        ?>
        <div id="faq-group-container">
            <div class="faq-group-header">
                <?php if ($this->logrfaq_is_api_configured()): ?>
                <button type="button" id="generate-group-faqs-btn" class="button button-primary">
                <?php
                printf(
                    /* translators: %1$d: Number of FAQs to generate, %2$s: Name of the AI provider */
                    esc_html__( 'Generate %1$d FAQs with AI (%2$s)', 'logicrays-ai-faq-builder' ),
                    absint( $this->settings['faq_count'] ),
                    esc_html( ucfirst( $this->settings['api_provider'] ) )
                );
                ?>
                </button>
                <?php else: ?>
                <button type="button" id="generate-group-faqs-btn" class="button button-primary" disabled title="<?php esc_attr_e( 'Configure API settings first', 'logicrays-ai-faq-builder' ); ?>">
                    <?php esc_html_e( 'Generate FAQs with AI (Not Configured)', 'logicrays-ai-faq-builder' ); ?>
                </button>
                <?php endif; ?>
                
                <button type="button" id="group-add-faq-question-btn" class="button">
                    <?php esc_html_e( 'Add Question Manually', 'logicrays-ai-faq-builder' ); ?>
                </button>
            </div>
            
            <div id="faq-questions-list">
                <?php if (!empty($faqs)) : ?>
                    <?php foreach ($faqs as $index => $faq) : ?>
                        <?php // PHPCS:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php echo $this->logrfaq_render_faq_question_row($index, $faq); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div id="faq-questions-template" style="display: none;">
            <?php // PHPCS:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>    
            <?php echo $this->logrfaq_render_faq_question_row('{{INDEX}}', array('question' => '', 'answer' => '')); ?>
            </div>
        </div>

        <?php if ($this->logrfaq_is_api_configured()): ?>
        <!-- AI Generation Modal -->
        <div id="ai-faq-group-modal" class="ai-faq-modal" style="display: none;">
            <div class="ai-faq-modal-content">
                <div class="ai-faq-modal-header">
                    <h2>
                        <?php
                        /* translators: %1$d: Number of FAQs to generate, %2$s: Name of the AI provider */
                        printf( esc_html__( 'Generate %1$d FAQs with %2$s', 'logicrays-ai-faq-builder' ), absint($this->settings['faq_count']), esc_html( ucfirst( $this->settings['api_provider'] ) ) );
                        ?>
                    </h2>
                    <span class="ai-faq-modal-close">&times;</span>
                </div>
                <div class="ai-faq-modal-body">
                    <div class="ai-faq-field">
                        <label for="ai-faq-group-title"><?php esc_html_e('Title:', 'logicrays-ai-faq-builder'); ?></label>
                        <input type="text" id="ai-faq-group-title" placeholder="<?php esc_attr_e('Enter topic title', 'logicrays-ai-faq-builder'); ?>" />
                        <p class="description"><?php esc_html_e('Main topic or subject for FAQ generation', 'logicrays-ai-faq-builder'); ?></p>
                    </div> 
                    <div class="ai-faq-field">
                        <label for="ai-faq-group-description"><?php esc_html_e('Description:', 'logicrays-ai-faq-builder'); ?></label>
                        <textarea id="ai-faq-group-description" rows="4" placeholder="<?php esc_attr_e('Provide context and details', 'logicrays-ai-faq-builder'); ?>"></textarea>
                        <p class="description"><?php esc_html_e('Additional context to help generate relevant FAQs', 'logicrays-ai-faq-builder'); ?></p>
                    </div>
                    <div id="ai-faq-group-loading" style="display: none;">
                        <p>
                            <?php
                            /* translators: %1$d: Number of FAQs being generated, %2$s: Name of the AI provider */
                            printf( esc_html__( 'Generating %1$d FAQs using %2$s... Please wait.', 'logicrays-ai-faq-builder' ), absint($this->settings['faq_count']), esc_html( ucfirst( $this->settings['api_provider'] ) ) );
                            ?>
                        </p>
                        <div class="ai-faq-spinner"></div>
                    </div>
                    <div id="ai-faq-group-error" style="display: none;" class="notice notice-error">
                        <p></p>
                    </div>
                </div>
                <div class="ai-faq-modal-footer">
                    <button type="button" id="ai-faq-group-generate-btn" class="button button-primary">
                        <?php
                        /* translators: %d: Number of FAQs to generate */
                        printf( esc_html__( 'Generate %d FAQs', 'logicrays-ai-faq-builder' ), absint($this->settings['faq_count']) );
                        ?>
                    </button>
                    <button type="button" id="ai-faq-group-cancel-btn" class="button">
                        <?php esc_html_e('Cancel', 'logicrays-ai-faq-builder'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php
    }

    /**
     * Show current settings info
     */
    private function logrfaq_render_current_settings_info() {
        ?>
        <div class="faq-current-settings">
            <h4 style="margin-top: 0;"><?php esc_html_e('Current Settings:', 'logicrays-ai-faq-builder'); ?></h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <strong><?php esc_html_e('AI Provider:', 'logicrays-ai-faq-builder'); ?></strong> 
                    <?php echo esc_html(ucfirst($this->settings['api_provider'])); ?>
                    <?php if (!$this->logrfaq_is_api_configured()): ?>
                    <span style="color: #d63638;">(<?php esc_html_e('Not Configured', 'logicrays-ai-faq-builder'); ?>)</span>
                    <?php endif; ?>
                </div>
                <div>
                    <strong><?php esc_html_e('FAQ Count:', 'logicrays-ai-faq-builder'); ?></strong> 
                    <?php echo absint($this->settings['faq_count']); ?>
                </div>
                <div>
                    <strong><?php esc_html_e('Default Style:', 'logicrays-ai-faq-builder'); ?></strong> 
                    <?php echo esc_html(ucfirst($this->settings['faq_style'])); ?>
                </div>
                
            </div>
            <p style="margin: 10px 0 0; font-size: 12px; color: #666;">
                <?php esc_html_e('These settings are inherited from the main plugin configuration.', 'logicrays-ai-faq-builder'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=lr-ai-faq-builder-admin')); ?>"><?php esc_html_e('Change Settings', 'logicrays-ai-faq-builder'); ?></a>
            </p>
        </div>
        <?php
    }

    public function logrfaq_render_shortcode_meta_box($post) {
        if ($post->ID) {
            $shortcode = '[logrfaq_group id="' . $post->ID . '"]';
            $default_style = $this->settings['faq_style'];
            ?>
            <div class="shortcode-display">
                <label><?php esc_html_e('Use this shortcode to display the FAQ group:', 'logicrays-ai-faq-builder'); ?></label>
                <input type="text" readonly value="<?php echo esc_attr($shortcode); ?>" class="widefat" onclick="this.select()" />
                <p class="description"><?php esc_html_e('Copy and paste this shortcode into any post, page, or widget.', 'logicrays-ai-faq-builder'); ?></p>
                
                <h4><?php esc_html_e('Style Options:', 'logicrays-ai-faq-builder'); ?></h4>
                <p><strong><?php esc_html_e('Default (uses current setting):', 'logicrays-ai-faq-builder'); ?></strong><br>
                <code>[logrfaq_group id="<?php echo absint($post->ID); ?>"]</code><br>
                <p><small>
                    <?php
                    /* translators: %s: Name of the style used for FAQs */
                    printf( esc_html__( 'Will use: %s style', 'logicrays-ai-faq-builder' ), esc_html( $default_style ) );
                    ?>
                </small></p>                
                <p><strong><?php esc_html_e('With custom style:', 'logicrays-ai-faq-builder'); ?></strong></p>
                <p><code>[logrfaq_group id="<?php echo absint($post->ID); ?>" style="accordion"]</code></p>
                <p><code>[logrfaq_group id="<?php echo absint($post->ID); ?>" style="list"]</code></p>
                <p><code>[logrfaq_group id="<?php echo absint($post->ID); ?>" style="tabs"]</code></p>
                <p><code>[logrfaq_group id="<?php echo absint($post->ID); ?>" style="cards"]</code></p>
                <p class="description"><?php esc_html_e('Available styles: accordion, list, tabs, cards', 'logicrays-ai-faq-builder'); ?></p>
            </div>
            <?php
        } else {
            ?>
            <p><?php esc_html_e('Shortcode will be available after saving the FAQ group.', 'logicrays-ai-faq-builder'); ?></p>
            <?php
        }
    }

    private function logrfaq_render_faq_question_row($index, $faq) {
        $question = isset($faq['question']) ? $faq['question'] : '';
        $answer = isset($faq['answer']) ? $faq['answer'] : '';
        $editor_id = 'faq_answer_' . esc_attr($index);
        
        ob_start();
        ?>
	            <div class="faq-question-row" data-index="<?php echo esc_attr($index); ?>">
	            <div class="faq-question-header">
	                <h4>
	                    <?php esc_html_e( 'FAQ', 'logicrays-ai-faq-builder' ); ?>
	                    <span class="faq-number">
	                        <?php echo is_numeric( $index ) ? absint( $index ) + 1 : '{{NUMBER}}'; ?>
	                    </span>
	                </h4>               
	                <div class="faq-question-actions">
                    <button type="button" class="button faq-toggle-btn" title="<?php esc_attr_e('Toggle', 'logicrays-ai-faq-builder'); ?>">
                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                    </button>
                    <button type="button" class="button faq-remove-btn" title="<?php esc_attr_e('Remove', 'logicrays-ai-faq-builder'); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
            <div class="faq-question-content">
                <div class="faq-field">
                    <label><?php esc_html_e('Question:', 'logicrays-ai-faq-builder'); ?></label>
                    <input type="text" name="faq_questions[<?php echo esc_attr($index); ?>][question]" 
                        value="<?php echo esc_attr($question); ?>" 
                        placeholder="<?php esc_attr_e('Enter your question here...', 'logicrays-ai-faq-builder'); ?>" 
                        class="widefat" />
                </div>
                <div class="faq-field">
                    <label><?php esc_html_e('Answer:', 'logicrays-ai-faq-builder'); ?></label>
                    <textarea
                        id="<?php echo esc_attr($editor_id); ?>"
                        name="faq_questions[<?php echo esc_attr($index); ?>][answer]"
                        class="widefat faq-answer-textarea"
                        rows="8"
                        data-editor-id="<?php echo esc_attr($editor_id); ?>"
                    ><?php echo esc_textarea($answer); ?></textarea>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function logrfaq_save_faq_group_meta($post_id, $post) {
        if (!isset($_POST['faq_group_meta_box_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['faq_group_meta_box_nonce'])), 'faq_group_meta_box')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if ($post->post_type !== 'logrfaq_group') {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $faqs = array();
        if ( isset( $_POST['faq_questions'] ) && is_array( $_POST['faq_questions'] ) ) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated and sanitized below
            $raw_faq_questions = wp_unslash( $_POST['faq_questions'] );

            // Validate that the result is still an array
            if ( is_array( $raw_faq_questions ) ) {
                foreach ( $raw_faq_questions as $faq_data ) {
                    if ( is_array( $faq_data ) && ( ! empty( $faq_data['question'] ) || ! empty( $faq_data['answer'] ) ) ) {
                        $faqs[] = array(
                            'question' => isset( $faq_data['question'] ) ? sanitize_text_field( $faq_data['question'] ) : '',
                            'answer'   => isset( $faq_data['answer'] ) ? wp_kses_post( $faq_data['answer'] ) : '',
                        );
                    }
                }
            }
        }

        update_post_meta($post_id, '_faq_group_questions', $faqs);
    }

    public function logrfaq_enqueue_admin_scripts($hook) {
        global $post_type;
        
        // Only enqueue on FAQ group pages
        if ($post_type !== 'logrfaq_group') {
            return;
        }
        
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_editor();
        wp_enqueue_media();
        
        // Enqueue admin CSS
        wp_enqueue_style(
            'ai-faq-groups-admin-css',
            LOGRFAQ_PLUGIN_URL . 'assets/css/faq-groups-admin.css',
            array(),
            LOGRFAQ_VERSION
        );
        
        // Enqueue custom admin script
        wp_enqueue_script(
            'ai-faq-groups-admin',
            LOGRFAQ_PLUGIN_URL . 'assets/js/faq-groups-admin.js',
            array('jquery', 'jquery-ui-sortable', 'editor'),
            LOGRFAQ_VERSION,
            true
        );
        
        // Localize script with data
        wp_localize_script('ai-faq-groups-admin', 'logicraysAiFaqGroupsAdmin', array(
            'nonce' => wp_create_nonce('logrfaq_generate_group_faqs_nonce'),
            'isConfigured' => $this->logrfaq_is_api_configured(),
            'postId' => get_the_ID(),
            'ajaxurl' => admin_url('admin-ajax.php'),
            'i18n' => array(
                'confirmRemove' => esc_html__('Are you sure you want to remove this FAQ?', 'logicrays-ai-faq-builder'),
                'generatingFaqs' => esc_html__('Generating FAQs... Please wait.', 'logicrays-ai-faq-builder'),
                'errorOccurred' => esc_html__('An error occurred. Please try again.', 'logicrays-ai-faq-builder'),
                'unexpectedError' => esc_html__('An unexpected error occurred.', 'logicrays-ai-faq-builder'),
                'faqsGenerated' => esc_html__('FAQs generated successfully.', 'logicrays-ai-faq-builder'),
            )
        ));
    }

    public function logrfaq_handle_generate_group_faqs_ajax() {
        // Check if nonce exists and validate it
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'logrfaq_generate_group_faqs_nonce')) {
            wp_send_json_error(esc_html__('Security check failed', 'logicrays-ai-faq-builder'));
        }

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(esc_html__('Permission denied', 'logicrays-ai-faq-builder'));
        }

        if (!$this->logrfaq_is_api_configured()) {
            wp_send_json_error(esc_html__('API not configured. Please check your settings.', 'logicrays-ai-faq-builder'));
        }

        // Validate and sanitize input - check if keys exist first
        if (!isset($_POST['title'])) {
            wp_send_json_error(esc_html__('Title is required', 'logicrays-ai-faq-builder'));
        }

        $title = sanitize_text_field(wp_unslash($_POST['title']));
        $description = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';

        if (empty($title)) {
            wp_send_json_error(esc_html__('Title is required', 'logicrays-ai-faq-builder'));
        }

        if (!class_exists('LOGRFAQ_Generator')) {
            wp_send_json_error(esc_html__('AI Generator not available', 'logicrays-ai-faq-builder'));
        }

        try {
            $ai_generator = new LOGRFAQ_Generator();
            
            // Pass settings to the AI generator
            $generation_options = array(
                'api_provider' => $this->settings['api_provider'],
                'api_key' => $this->settings['api_key'],
                'faq_count' => $this->settings['faq_count']
            );
            
            // Check if LOGRFAQ_Generator supports settings
            if (method_exists($ai_generator, 'set_options')) {
                $ai_generator->set_options($generation_options);
            }
            
            $faqs = $ai_generator->logrfaq_generate_faqs_for_post(0, $title, $description);

            if (empty($faqs)) {
                wp_send_json_error(esc_html__('Could not generate FAQs. Please check your AI settings and try again.', 'logicrays-ai-faq-builder'));
            }

            // Ensure we have the right number of FAQs based on settings
            if (count($faqs) > $this->settings['faq_count']) {
                $faqs = array_slice($faqs, 0, $this->settings['faq_count']);
            }

            wp_send_json_success(array(
                'faqs' => $faqs,
                'count' => count($faqs),
                'settings' => $this->settings
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(esc_html__('Failed to generate FAQs. Please try again later.', 'logicrays-ai-faq-builder'));
        }
    }

    public function logrfaq_add_shortcode_column($columns) {
        $columns['shortcode'] = esc_html__('Shortcode', 'logicrays-ai-faq-builder');
        $columns['faq_count'] = esc_html__('FAQ Count', 'logicrays-ai-faq-builder');
        $columns['settings_status'] = esc_html__('AI Status', 'logicrays-ai-faq-builder');
        return $columns;
    }

    public function logrfaq_display_shortcode_column($column, $post_id) {
        if ($column === 'shortcode') {
            $shortcode = '[logrfaq_group id="' . absint($post_id) . '"]';
            echo '<input type="text" readonly value="' . esc_attr($shortcode) . '" class="shortcode-display-input" onclick="this.select()" style="width: 200px; background: #f9f9f9; font-family: monospace; font-size: 12px;" />';
        }
        
        if ( $column === 'faq_count' ) {
            $faqs = get_post_meta( $post_id, '_faq_group_questions', true );
            $count = is_array( $faqs ) ? count( array_filter( $faqs, function( $faq ) {
                return !empty( $faq['question'] ) && !empty( $faq['answer'] );
            } ) ) : 0;
            ?>
            <span class="faq-count-badge">
               <?php
                /* translators: %d: Number of FAQs */
                echo esc_html( sprintf( _n( '%d FAQ', '%d FAQs', $count, 'logicrays-ai-faq-builder' ), absint( $count ) ) );
                ?>
            </span>
            <?php
        }

        if ($column === 'settings_status') {
            if ($this->logrfaq_is_api_configured()) {
                echo '<span style="color: #00a32a;">' . esc_html(ucfirst($this->settings['api_provider'])) . '</span>';
            } else {
                echo '<span style="color: #d63638;">' . esc_html__('Not Configured', 'logicrays-ai-faq-builder') . '</span>';
            }
        }
    }

	    public function logrfaq_render_faq_group_shortcode($atts) {
	        $atts = shortcode_atts(array(
	            'id' => 0,
	            'style' => $this->settings['faq_style'],
	            'title' => '',
	        ), $atts, 'logrfaq_group');

	        $group_id = intval($atts['id']);
	        if (!$group_id) {
	            return '<div class="ai-faq-error">' . esc_html__('FAQ Group ID is required.', 'logicrays-ai-faq-builder') . '</div>';
	        }

	        $post = get_post($group_id);
	        if (!$post || $post->post_type !== 'logrfaq_group' || $post->post_status !== 'publish') {
	            return '<div class="ai-faq-error">' . esc_html__('FAQ Group not found or not published.', 'logicrays-ai-faq-builder') . '</div>';
	        }

	        $allowed_styles = array( 'accordion', 'list', 'tabs', 'cards', 'toggle' );
	        $style          = isset( $atts['style'] ) ? sanitize_text_field( $atts['style'] ) : 'accordion';
	        if ( ! in_array( $style, $allowed_styles, true ) ) {
	            $style = 'accordion';
	        }

	        $title = ! empty( $atts['title'] ) ? sanitize_text_field( $atts['title'] ) : $post->post_title;

	        $faqs = get_post_meta($group_id, '_faq_group_questions', true);
	        if (empty($faqs) || !is_array($faqs)) {
	            return '<div class="ai-faq-empty">' . esc_html__('No FAQs available in this group.', 'logicrays-ai-faq-builder') . '</div>';
	        }

        // Filter out empty FAQs
        $faqs = array_filter($faqs, function($faq) {
            return !empty($faq['question']) && !empty($faq['answer']);
        });

	        if (empty($faqs)) {
	            return '<div class="ai-faq-empty">' . esc_html__('No valid FAQs available in this group.', 'logicrays-ai-faq-builder') . '</div>';
	        }

	        if ( function_exists( 'logrfaq_enqueue_public_assets' ) ) {
	            logrfaq_enqueue_public_assets();
	        }

	        // Use existing renderer if available
	        if (class_exists('LOGRFAQ_Renderer')) {
	            $renderer = new LOGRFAQ_Renderer();
	            $layout_options  = function_exists( 'logrfaq_get_layout_options' ) ? logrfaq_get_layout_options() : array();
	            $render_options  = is_array( $layout_options ) ? $layout_options : array();
	            $render_options['title'] = $title;

	            return logrfaq_sanitize_html( $renderer->logrfaq_render_faqs( $faqs, $style, $render_options ) );
	        }

	        // Fallback rendering
	        return logrfaq_sanitize_html( $this->logrfaq_render_faqs_fallback( $faqs, $title, $style ) );
	    }

    private function logrfaq_render_faqs_fallback($faqs, $title, $style = 'accordion') {
        $html = '<div class="ai-faq-container ai-faq-' . esc_attr($style) . '">';
        $html .= '<h3 class="ai-faq-title">' . esc_html($title) . '</h3>';
        $html .= '<div class="ai-faq-items">';

        foreach ($faqs as $index => $faq) {
            $html .= '<div class="ai-faq-item" data-index="' . absint($index) . '">';
            $html .= '<button class="ai-faq-question" aria-expanded="false" aria-controls="ai-faq-answer-' . absint($index) . '">';
            $html .= '<h4>' . esc_html($faq['question']) . '</h4>';
            $html .= '<span class="ai-faq-toggle-icon" aria-hidden="true"></span>';
            $html .= '</button>';
            $html .= '<div class="ai-faq-answer" id="ai-faq-answer-' . absint($index) . '" aria-hidden="true" style="display: none;">';
            $html .= '<div class="ai-faq-answer-content">' . wp_kses_post(wpautop($faq['answer'])) . '</div>';
            $html .= '</div>';
            $html .= '</div>';
        }

        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }
}

new LOGRFAQ_Post_Type();
