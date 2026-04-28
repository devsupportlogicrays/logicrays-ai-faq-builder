<?php
/**
 * AI FAQ Builder Enhanced Admin Settings Page
 * 
 * @package Logicrays_AI_FAQ_Builder
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class LOGRFAQ_Builder_Admin
{

    private $options;

    public function __construct()
    {
        add_action('admin_menu', array($this, 'logrfaq_add_plugin_page'));
        add_action('admin_init', array($this, 'logrfaq_page_init'));
        add_action('admin_enqueue_scripts', array($this, 'logrfaq_enqueue_admin_scripts'));
        add_action('wp_ajax_logrfaq_test_ai_connection', array($this, 'logrfaq_handle_test_ai_connection'));
        add_action('wp_ajax_logrfaq_refresh_ai_models', array($this, 'logrfaq_handle_refresh_models'));
    }

    /**
     * Add options page
     */
    public function logrfaq_add_plugin_page()
    {
        add_menu_page(
            __('Logicrays AI FAQ Builder', 'logicrays-ai-faq-builder'), // Page title
            __('AI FAQ Builder', 'logicrays-ai-faq-builder'), // Menu title
            'manage_options',                       // Capability
            'lr-ai-faq-builder-admin',                 // Menu slug
            array($this, 'logrfaq_create_admin_page'),      // Callback function
            'dashicons-lightbulb',                  // Icon
            65                                      // Position
        );
    }

    /**
     * Options page callback
     */
    public function logrfaq_create_admin_page()
    {
        $this->options = get_option('logicrays_ai_faq_builder_options', array());

        // Get usage statistics
        if (class_exists('LOGRFAQ_Generator')) {
            $generator = new LOGRFAQ_Generator();
            $is_configured = $generator->logrfaq_is_configured();
        } else {
            $is_configured = false;
        }

        // Get FAQ Groups count - with error handling
        $faq_groups_count = wp_count_posts('logrfaq_group');
        $published_count = isset($faq_groups_count->publish) ? (int) $faq_groups_count->publish : 0;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('AI FAQ Builder Settings', 'logicrays-ai-faq-builder'); ?></h1>

            <!-- Status Dashboard -->
            <div class="ai-faq-dashboard">
                <h2><?php esc_html_e('Dashboard', 'logicrays-ai-faq-builder'); ?></h2>
                <div class="dashboard-widgets">
                    <div class="dashboard-widget">
                        <div class="widget-icon <?php echo esc_attr($is_configured ? 'status-good' : 'status-error'); ?>">
                            <span
                                class="dashicons <?php echo esc_attr($is_configured ? 'dashicons-yes-alt' : 'dashicons-warning'); ?>"></span>
                        </div>
                        <div class="widget-content">
                            <h3><?php esc_html_e('API Status', 'logicrays-ai-faq-builder'); ?></h3>
                            <p><?php echo esc_html($is_configured ? __('Configured', 'logicrays-ai-faq-builder') : __('Not Configured', 'logicrays-ai-faq-builder')); ?>
                            </p>
                            <?php if ($is_configured): ?>
                                <button type="button" id="test-api-connection" class="button button-small">
                                    <?php esc_html_e('Test Connection', 'logicrays-ai-faq-builder'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="dashboard-widget">
                        <div class="widget-icon status-info">
                            <span class="dashicons dashicons-editor-help"></span>
                        </div>
                        <div class="widget-content">
                            <h3><?php esc_html_e('FAQ Groups', 'logicrays-ai-faq-builder'); ?></h3>
                            <p>
                                <?php
                                printf(
                                    /* translators: %d: Number of FAQ groups created */
                                    esc_html__( '%d Groups Created', 'logicrays-ai-faq-builder' ),
                                    absint( $published_count )
                                );
                                ?>
                            </p>
                            <a href="<?php echo esc_url(admin_url('edit.php?post_type=logrfaq_group')); ?>"
                                class="button button-small">
                                <?php esc_html_e('Manage Groups', 'logicrays-ai-faq-builder'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div id="api-test-result" class="notice" style="display: none;">
                <p></p>
            </div>

            <form method="post" action="options.php">
                <?php
                settings_fields('logrfaq_option_group');
                do_settings_sections('ai-faq-builder-admin');
                submit_button();
                ?>
            </form>

            <div class="ai-faq-builder-info">
                <div class="info-section">
                    <h3><?php esc_html_e('How to Use', 'logicrays-ai-faq-builder'); ?></h3>

                    <h4><?php esc_html_e('Individual Post/Page FAQs:', 'logicrays-ai-faq-builder'); ?></h4>
                    <p><?php esc_html_e('Use shortcode:', 'logicrays-ai-faq-builder'); ?>
                        <code>[logicrays_ai_faq_builder]</code>
                    </p>
                    <p><?php esc_html_e('Or add to your theme:', 'logicrays-ai-faq-builder'); ?>
                        <code>&lt;?php echo do_shortcode('[logicrays_ai_faq_builder]'); ?&gt;</code>
                    </p>

                    <h4><?php esc_html_e('FAQ Groups (Recommended):', 'logicrays-ai-faq-builder'); ?></h4>
                    <p><?php esc_html_e('Create reusable FAQ groups with shortcode:', 'logicrays-ai-faq-builder'); ?>
                        <code>[logrfaq_group id="123"]</code>
                    </p>
                    <p>
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=logrfaq_group')); ?>"
                            class="button button-primary">
                            <?php esc_html_e('Create New FAQ Group', 'logicrays-ai-faq-builder'); ?>
                        </a>
                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=logrfaq_group')); ?>" class="button">
                            <?php esc_html_e('View All FAQ Groups', 'logicrays-ai-faq-builder'); ?>
                        </a>
                    </p>
                </div>

                <div class="info-section">
                    <h3><?php esc_html_e('Features', 'logicrays-ai-faq-builder'); ?></h3>
                    <div class="features-grid">
                        <div class="feature-item">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <strong><?php esc_html_e('AI-Powered Generation', 'logicrays-ai-faq-builder'); ?></strong>
                            <p><?php esc_html_e('Automatic FAQ generation using multiple AI providers', 'logicrays-ai-faq-builder'); ?>
                            </p>
                        </div>
                        <div class="feature-item">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <strong><?php esc_html_e('FAQ Groups', 'logicrays-ai-faq-builder'); ?></strong>
                            <p><?php esc_html_e('Create reusable FAQ collections for different topics', 'logicrays-ai-faq-builder'); ?>
                            </p>
                        </div>
                        <div class="feature-item">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <strong><?php esc_html_e('Multiple Display Styles', 'logicrays-ai-faq-builder'); ?></strong>
                            <p><?php esc_html_e('Accordion, list, cards and tabs display options', 'logicrays-ai-faq-builder'); ?>
                            </p>
                        </div>
                        <div class="feature-item">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <strong><?php esc_html_e('WooCommerce Integration', 'logicrays-ai-faq-builder'); ?></strong>
                            <p><?php esc_html_e('Automatic FAQ generation for products', 'logicrays-ai-faq-builder'); ?></p>
                        </div>
                        <div class="feature-item">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <strong><?php esc_html_e('Manual Editing', 'logicrays-ai-faq-builder'); ?></strong>
                            <p><?php esc_html_e('Edit and customize AI-generated FAQs', 'logicrays-ai-faq-builder'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="info-section">
                    <h3><?php esc_html_e('Settings Impact', 'logicrays-ai-faq-builder'); ?></h3>
                    <div class="settings-impact">
                        <div class="impact-item">
                            <strong><?php esc_html_e('FAQ Count Setting:', 'logicrays-ai-faq-builder'); ?></strong>
                            <p>
                                <?php
                                /* translators: %d: Number of FAQs to be generated */
                                printf(esc_html__('All AI generations will create exactly %d FAQs', 'logicrays-ai-faq-builder'), esc_html(isset($this->options['faq_count']) ? (int) $this->options['faq_count'] : 5));
                                ?>
                            </p>
                        </div>
                        <div class="impact-item">
                            <strong><?php esc_html_e('Display Style Setting:', 'logicrays-ai-faq-builder'); ?></strong>
                            <p>
                                <?php
                                /* translators: %s: Default FAQ display style */
                                printf(esc_html__('Default style for all FAQ displays: %s', 'logicrays-ai-faq-builder'), esc_html(ucfirst(isset($this->options['faq_style']) ? $this->options['faq_style'] : 'accordion')));
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Register and add settings
     */
   public function logrfaq_page_init() {
        register_setting(
            'logrfaq_option_group',
            'logicrays_ai_faq_builder_options',
            array($this, 'logrfaq_sanitize')
        );
        
        // General Settings Section
        add_settings_section(
            'logicrays_ai_faq_builder_general',
            __('General Settings', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_general_section_info'),
            'ai-faq-builder-admin'
        );
        
        // AI API Settings Section
        add_settings_section(
            'logicrays_ai_faq_builder_api',
            __('AI API Settings', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_api_section_info'),
            'ai-faq-builder-admin'
        );
        
        // API Provider
        add_settings_field(
            'api_provider',
            __('AI Provider', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_api_provider_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_api'
        );
        
        // AI Model
        add_settings_field(
            'model',
            __('AI Model', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_model_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_api'
        );
        
        // API Key
        add_settings_field(
            'api_key',
            __('API Key', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_api_key_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_api'
        );
        
        // FAQ Settings Section
        add_settings_section(
            'logicrays_ai_faq_builder_faq',
            __('FAQ Settings', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_section_info'),
            'ai-faq-builder-admin'
        );
        
        // Number of FAQs
        add_settings_field(
            'faq_count',
            __('Number of FAQs to Generate', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_count_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_faq'
        );
        
        // FAQ Style
        add_settings_field(
            'faq_style',
            __('Default FAQ Display Style', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_style_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_faq'
        );
        
        // Auto-generate Settings
        add_settings_section(
            'logicrays_ai_faq_builder_auto',
            __('Auto-generation Settings', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_auto_section_info'),
            'ai-faq-builder-admin'
        );
        
        // Auto-generate for Products
        add_settings_field(
            'auto_generate_products',
            __('Auto-generate for New Products', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_auto_generate_products_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_auto'
        );
        
        // Auto-generate for Posts
        add_settings_field(
            'auto_generate_posts',
            __('Auto-generate for New Posts', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_auto_generate_posts_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_auto'
        );
        
        // Auto-generate for Pages
        add_settings_field(
            'auto_generate_pages',
            __('Auto-generate for New Pages', 'logicrays-ai-faq-builder'),
            array($this, 'logrfaq_auto_generate_pages_callback'),
            'ai-faq-builder-admin',
            'logicrays_ai_faq_builder_auto'
        );
    }

    /**
     * Sanitize each setting field as needed
     */
    public function logrfaq_sanitize($input)
    {
        if (!is_array($input)) {
            return array();
        }

        $new_input = array();

        if (isset($input['api_provider'])) {
            $new_input['api_provider'] = sanitize_text_field( wp_unslash( $input['api_provider'] ) );
        }

        if (isset($input['model'])) {
            $new_input['model'] = sanitize_text_field( wp_unslash( $input['model'] ) );
        }

        if (isset($input['api_key'])) {
            // If a new API key is provided, use it; otherwise keep the existing one
            $new_key = sanitize_text_field( wp_unslash( $input['api_key'] ) );
            if (!empty($new_key)) {
                $new_input['api_key'] = $new_key;
            } else {
                // Keep existing key if new one is empty
                $existing_options = get_option('logicrays_ai_faq_builder_options', array());
                if (isset($existing_options['api_key']) && !empty($existing_options['api_key'])) {
                    $new_input['api_key'] = $existing_options['api_key'];
                }
            }
        }

        if (isset($input['faq_count'])) {
            $new_input['faq_count'] = absint( wp_unslash( $input['faq_count'] ) );
            if ($new_input['faq_count'] < 1)
                $new_input['faq_count'] = 1;
            if ($new_input['faq_count'] > 10)
                $new_input['faq_count'] = 10;
        }

        if (isset($input['faq_style'])) {
            $allowed_styles = array('accordion', 'list', 'tabs', 'cards');
            $style = sanitize_text_field( wp_unslash( $input['faq_style'] ) );
            $new_input['faq_style'] = in_array( $style, $allowed_styles, true ) ? $style : 'accordion';
        }

        $new_input['auto_generate_products'] = isset($input['auto_generate_products']) ? 1 : 0;
        $new_input['auto_generate_posts'] = isset($input['auto_generate_posts']) ? 1 : 0;
        $new_input['auto_generate_pages'] = isset($input['auto_generate_pages']) ? 1 : 0;

        return $new_input;
    }

    /**
     * Section info callbacks
     */
    public function logrfaq_general_section_info()
    {
        echo '<p>' . esc_html__('Configure general plugin settings. These settings affect both individual post FAQs and FAQ Groups.', 'logicrays-ai-faq-builder') . '</p>';
    }

    public function logrfaq_api_section_info()
    {
        echo '<p>' . esc_html__('Configure your AI API settings. You need a valid API key from your chosen provider to use automatic FAQ generation.', 'logicrays-ai-faq-builder') . '</p>';
    }

    public function logrfaq_section_info()
    {
        echo '<p>' . esc_html__('Customize how FAQs are displayed and generated. These settings apply to all FAQ Groups and individual post FAQs.', 'logicrays-ai-faq-builder') . '</p>';
    }

    public function logrfaq_auto_section_info()
    {
        echo '<p>' . esc_html__('Configure automatic FAQ generation for new content.', 'logicrays-ai-faq-builder') . '</p>';

        // Check if API is configured
        $options = $this->get_options();
        $api_configured = !empty($options['api_key']) && !empty($options['api_provider']);

        if (!$api_configured) {
            echo '<div class="notice notice-info inline" style="margin: 10px 0; padding: 10px 15px; background: #e7f3ff; border-left: 4px solid #0073aa;">';
            echo '<p><strong>' . esc_html__('Note:', 'logicrays-ai-faq-builder') . '</strong> ' . esc_html__('Your AI API is not configured. When auto-generation is enabled, the system will generate basic FAQ templates using your content. To get AI-powered FAQs, please configure your API settings above.', 'logicrays-ai-faq-builder') . '</p>';
            echo '</div>';
        }
    }

    /**
     * Field callbacks
     */
    public function logrfaq_api_provider_callback()
    {
        $value = isset($this->options['api_provider']) ? $this->options['api_provider'] : 'openai';
        $providers = array(
            'openai' => 'OpenAI (GPT)',
            'google' => 'Google (Gemini)'
        );

        echo '<select id="api_provider" name="logicrays_ai_faq_builder_options[api_provider]">';
        foreach ($providers as $key => $label) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($key),
                selected($value, $key, false),
                esc_html($label)
            );
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__('Select your preferred AI provider. This affects both individual post FAQs and FAQ Groups.', 'logicrays-ai-faq-builder') . '</p>';
    }

    public function logrfaq_model_callback()
    {
        $provider = isset($this->options['api_provider']) ? $this->options['api_provider'] : 'openai';
        $value = isset($this->options['model']) ? $this->options['model'] : '';
        $api_key = isset($this->options['api_key']) ? $this->options['api_key'] : '';

        // Define fallback models per provider
        $fallback_models = array(
            'openai' => array(
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
                'gpt-4o-mini' => 'GPT-4o Mini',
                'gpt-4o' => 'GPT-4o',
                'gpt-4-turbo' => 'GPT-4 Turbo',
                'gpt-4' => 'GPT-4',
            ),
            'google' => array(
                'gemini-pro' => 'Gemini Pro',
                'gemini-1.5-pro-latest' => 'Gemini 1.5 Pro (Latest)',
                'gemini-1.5-pro' => 'Gemini 1.5 Pro',
                'gemini-1.5-flash-latest' => 'Gemini 1.5 Flash (Latest)',
                'gemini-1.5-flash' => 'Gemini 1.5 Flash',
                'gemini-1.5-flash-8b' => 'Gemini 1.5 Flash 8B',
                'gemini-1.0-pro' => 'Gemini 1.0 Pro',
            ),
        );

        // Get models dynamically if API key is present
        if (!empty($api_key) && class_exists('Logicrays_AI_FAQ_Model_Fetcher')) {
            $fetcher = new Logicrays_AI_FAQ_Model_Fetcher();
            $models = $fetcher->get_models_for_provider($provider, $api_key);

            // If dynamic fetch fails, use fallback
            if (empty($models)) {
                $models = isset($fallback_models[$provider]) ? $fallback_models[$provider] : array();
            }
        } else {
            // Use fallback models when no API key
            $models = isset($fallback_models[$provider]) ? $fallback_models[$provider] : array();
        }

        // Set default model if none selected
        if (empty($value) && !empty($models)) {
            $value = array_keys($models)[0];
        }

        // Display model dropdown
        echo '<select id="model" name="logicrays_ai_faq_builder_options[model]" data-provider="' . esc_attr($provider) . '">';
        foreach ($models as $key => $label) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($key),
                selected($value, $key, false),
                esc_html($label)
            );
        }
        echo '</select>';

        echo ' <button type="button" id="refresh-models" class="button button-small" title="' . esc_attr__('Refresh available models', 'logicrays-ai-faq-builder') . '">';
        echo '<span class="dashicons dashicons-update" style="margin-top: 3px;"></span>';
        echo '</button>';

        echo '<p class="description">' . esc_html__('Select the AI model. Click refresh to fetch latest available models.', 'logicrays-ai-faq-builder') . '</p>';
    }

    public function logrfaq_api_key_callback()
    {
        // Get the saved API key (do NOT send it to the browser)
        $saved_key = isset($this->options['api_key']) ? $this->options['api_key'] : '';

        // Show placeholder text if key exists, empty if not
        $display_value = '';
        $placeholder_text = ! empty( $saved_key )
            ? __( 'API key saved (leave blank to keep)', 'logicrays-ai-faq-builder' )
            : __( 'Enter API key', 'logicrays-ai-faq-builder' );

        printf(
            '<input type="password" id="api_key" name="logicrays_ai_faq_builder_options[api_key]" value="%s" placeholder="%s" class="regular-text" autocomplete="new-password" />',
            esc_attr($display_value),
            esc_attr($placeholder_text)
        );

        if (!empty($saved_key)) {
            echo '<p class="description" style="color: #00a32a;">' . esc_html__( 'API key is configured. Leave field empty to keep current key, or enter a new key to replace it.', 'logicrays-ai-faq-builder' ) . '</p>';
        } else {
            echo '<p class="description">' . esc_html__( 'Enter your AI provider API key.', 'logicrays-ai-faq-builder' ) . '</p>';
        }
    }

	    public function logrfaq_count_callback()
	    {
	        $count = isset( $this->options['faq_count'] ) ? absint( $this->options['faq_count'] ) : 5;
	        printf(
	            '<input type="number" id="faq_count" name="logicrays_ai_faq_builder_options[faq_count]" value="%s" min="1" max="10" />',
	            esc_attr( $count )
	        );
        printf(
            '<p class="description">%s</p>',
            sprintf(
                /* translators: %d is the number of FAQs to be generated. */
                esc_html__( 'Currently set to generate %d FAQs for all AI requests.', 'logicrays-ai-faq-builder' ),
                absint( $count )
            )
        );
    }

    public function logrfaq_style_callback()
    {
        $value = isset($this->options['faq_style']) ? $this->options['faq_style'] : 'accordion';
        $styles = array(
            'accordion' => __('Accordion (Toggle)', 'logicrays-ai-faq-builder'),
            'list' => __('Simple List', 'logicrays-ai-faq-builder'),
            'tabs' => __('Tabs', 'logicrays-ai-faq-builder'),
            'cards' => __('Cards', 'logicrays-ai-faq-builder')
        );

        echo '<select id="faq_style" name="logicrays_ai_faq_builder_options[faq_style]">';
        foreach ($styles as $key => $label) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($key),
                selected($value, $key, false),
                esc_html($label)
            );
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__('Default display style for all FAQs. Can be overridden in individual shortcodes.', 'logicrays-ai-faq-builder') . '</p>';
    }

    public function logrfaq_auto_generate_products_callback()
    {
        $checked = isset($this->options['auto_generate_products']) && $this->options['auto_generate_products'] ? 'checked="checked"' : '';
        echo '<label class="ai-faq-toggle-switch">';
        printf(
            '<input type="checkbox" id="auto_generate_products" name="logicrays_ai_faq_builder_options[auto_generate_products]" value="1" %s />',
            esc_attr($checked)
        );
        echo '<span class="ai-faq-toggle-slider round"></span></label>';
        echo '<span class="ai-faq-toggle-label-text">' . esc_html__('Automatically generate FAQs when new WooCommerce products are published', 'logicrays-ai-faq-builder') . '</span>';

        // Check if API is configured
        $options = $this->get_options();
        $api_configured = !empty($options['api_key']) && !empty($options['api_provider']);

        if (!$api_configured) {
            echo '<p class="description" style="color: #0073aa;">' . esc_html__('Fallback Mode: When enabled without API configuration, basic FAQ templates will be generated using your product content.', 'logicrays-ai-faq-builder') . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('AI-powered FAQs will be automatically generated for new products.', 'logicrays-ai-faq-builder') . '</p>';
        }
    }

    public function logrfaq_auto_generate_posts_callback()
    {
        $checked = isset($this->options['auto_generate_posts']) && $this->options['auto_generate_posts'] ? 'checked="checked"' : '';
        echo '<label class="ai-faq-toggle-switch">';
        printf(
            '<input type="checkbox" id="auto_generate_posts" name="logicrays_ai_faq_builder_options[auto_generate_posts]" value="1" %s />',
            esc_attr($checked)
        );
        echo '<span class="ai-faq-toggle-slider round"></span></label>';
        echo '<span class="ai-faq-toggle-label-text">' . esc_html__('Automatically generate FAQs when new posts are published', 'logicrays-ai-faq-builder') . '</span>';

        // Check if API is configured
        $options = $this->get_options();
        $api_configured = !empty($options['api_key']) && !empty($options['api_provider']);

        if (!$api_configured) {
            echo '<p class="description" style="color: #0073aa;">' . esc_html__('Fallback Mode: When enabled without API configuration, basic FAQ templates will be generated using your post content.', 'logicrays-ai-faq-builder') . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('AI-powered FAQs will be automatically generated for new posts.', 'logicrays-ai-faq-builder') . '</p>';
        }
    }

    public function logrfaq_auto_generate_pages_callback()
    {
        $checked = isset($this->options['auto_generate_pages']) && $this->options['auto_generate_pages'] ? 'checked="checked"' : '';
        echo '<label class="ai-faq-toggle-switch">';
        printf(
            '<input type="checkbox" id="auto_generate_pages" name="logicrays_ai_faq_builder_options[auto_generate_pages]" value="1" %s />',
            esc_attr($checked)
        );
        echo '<span class="ai-faq-toggle-slider round"></span></label>';
        echo '<span class="ai-faq-toggle-label-text">' . esc_html__('Automatically generate FAQs when new pages are published', 'logicrays-ai-faq-builder') . '</span>';

        // Check if API is configured
        $options = $this->get_options();
        $api_configured = !empty($options['api_key']) && !empty($options['api_provider']);

        if (!$api_configured) {
            echo '<p class="description" style="color: #0073aa;">' . esc_html__('Fallback Mode: When enabled without API configuration, basic FAQ templates will be generated using your page content.', 'logicrays-ai-faq-builder') . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('AI-powered FAQs will be automatically generated for new pages.', 'logicrays-ai-faq-builder') . '</p>';
        }
    }

    /**
     * Handle refresh models AJAX request
     */
    public function logrfaq_handle_refresh_models()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied', 'logicrays-ai-faq-builder'));
        }

        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'logrfaq_refresh_models_nonce')) {
            wp_send_json_error(esc_html__('Security check failed', 'logicrays-ai-faq-builder'));
        }

        $provider = isset($_POST['provider']) ? sanitize_text_field(wp_unslash($_POST['provider'])) : '';
        $api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';

        if (empty($provider) || empty($api_key)) {
            wp_send_json_error(esc_html__('Provider and API key are required', 'logicrays-ai-faq-builder'));
        }

        if (!class_exists('Logicrays_AI_FAQ_Model_Fetcher')) {
            wp_send_json_error(esc_html__('Model fetcher class not available', 'logicrays-ai-faq-builder'));
        }

        try {
            $fetcher = new Logicrays_AI_FAQ_Model_Fetcher();
            $models = $fetcher->refresh_models($provider, $api_key);

            if (empty($models)) {
                wp_send_json_error(esc_html__('No models found for this provider', 'logicrays-ai-faq-builder'));
            }

            wp_send_json_success(array(
                'models' => $models,
                'message' => sprintf(
                    /* translators: %d: number of models found */
                    esc_html__('Found %d available models', 'logicrays-ai-faq-builder'),
                    count($models)
                )
            ));

        } catch (Exception $e) {
            wp_send_json_error(esc_html($e->getMessage()));
        }
    }

    /**
     * Handle AI connection test
     */
    public function logrfaq_handle_test_ai_connection()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied', 'logicrays-ai-faq-builder'));
        }

        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';

        if (!wp_verify_nonce($nonce, 'logicrays_ai_faq_test_ai_connection_nonce')) {
            wp_send_json_error(esc_html__('Security check failed', 'logicrays-ai-faq-builder'));
        }

        if (!class_exists('LOGRFAQ_Generator')) {
            wp_send_json_error(esc_html__('AI Generator class not available', 'logicrays-ai-faq-builder'));
        }

        try {
            $generator = new LOGRFAQ_Generator();
            $result = $generator->logicrays_ai_faq_builder_test_api_connection();

            if (is_array($result) && isset($result['success']) && $result['success']) {
                $message = isset($result['message']) ? $result['message'] : __('Connection successful', 'logicrays-ai-faq-builder');
                wp_send_json_success(esc_html($message));
            } else {
                $message = isset($result['message']) ? $result['message'] : __('Connection failed', 'logicrays-ai-faq-builder');
                wp_send_json_error(esc_html($message));
            }
        } catch (Exception $e) {
            wp_send_json_error(esc_html($e->getMessage()));
        }
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function logrfaq_enqueue_admin_scripts($hook)
    {
        // Only run on this plugin's settings page.
        if ( 'toplevel_page_lr-ai-faq-builder-admin' !== $hook ) {
            return;
        }

        wp_enqueue_script('jquery');

        // Add inline script for API testing and dynamic model selection
        wp_add_inline_script('jquery', '
        jQuery(document).ready(function($) {
            // API Connection Test
            $("#test-api-connection").on("click", function() {          
                var button = $(this);
                var result = $("#api-test-result");
                
                button.addClass("loading").text("' . esc_js(__('Testing...', 'logicrays-ai-faq-builder')) . '");
                result.hide();
                
                    $.ajax({
                        url: ajaxurl,
                        type: "POST",
                        data: {
                        action: "logrfaq_test_ai_connection",
                        nonce: ' . wp_json_encode( wp_create_nonce( 'logicrays_ai_faq_test_ai_connection_nonce' ) ) . '
                    },
                  success: function(response) {
                        if (response.success) {
                            result.removeClass("notice-error").addClass("notice-success");
                            result.find("p").text("' . esc_js(__('Success:', 'logicrays-ai-faq-builder')) . ' " + response.data);
                        } else {
                            result.removeClass("notice-success").addClass("notice-error");
                            result.find("p").text("' . esc_js(__('Error:', 'logicrays-ai-faq-builder')) . ' " + response.data);
                        }
                        result.show();
                    },
                    error: function() {
                        result.removeClass("notice-success").addClass("notice-error");
                        result.find("p").text("' . esc_js(__('Connection test failed', 'logicrays-ai-faq-builder')) . '");
                        result.show();
                    },
                    complete: function() {
                        button.removeClass("loading").text("' . esc_js(__('Test Connection', 'logicrays-ai-faq-builder')) . '");
                    }
                });
            });
            
            // Refresh Models
            $("#refresh-models").on("click", function() {
                var button = $(this);
                var modelDropdown = $("#model");
                var provider = $("#api_provider").val();
                var apiKey = $("#api_key").val();
                var result = $("#api-test-result");
                
                // Get current API key from settings if field is empty
                if (!apiKey) {
                    result.removeClass("notice-success").addClass("notice-error");
                    result.find("p").text("' . esc_js(__('Error:', 'logicrays-ai-faq-builder')) . ' ' . esc_js(__('Please enter your API key first', 'logicrays-ai-faq-builder')) . '");
                    result.show();
                    return;
                }
                
                button.prop("disabled", true).find(".dashicons").addClass("rotating");
                
                $.ajax({
                    url: ajaxurl,
                    type: "POST",
                    data: {
                        action: "logrfaq_refresh_ai_models",
                        provider: provider,
                        api_key: apiKey,
                        nonce: ' . wp_json_encode( wp_create_nonce( 'logrfaq_refresh_models_nonce' ) ) . '
                    },
                    success: function(response) {
                        if (response.success && response.data.models) {
                            var currentModel = modelDropdown.val();
                            modelDropdown.empty();
                            
                            $.each(response.data.models, function(value, label) {
                                modelDropdown.append($("<option>", {
                                    value: value,
                                    text: label
                                }));
                            });
                            
                            // Restore selection if still available
                            if (currentModel && response.data.models[currentModel]) {
                                modelDropdown.val(currentModel);
                            }
                            
                            result.removeClass("notice-error").addClass("notice-success");
                            var successMessage = response.data && response.data.message ? response.data.message : "";
                            result.find("p").text("' . esc_js(__('Success:', 'logicrays-ai-faq-builder')) . ' " + successMessage);
                        } else {
                            result.removeClass("notice-success").addClass("notice-error");
                            var errorMessage = response.data || "' . esc_js(__('Failed to refresh models', 'logicrays-ai-faq-builder')) . '";
                            result.find("p").text("' . esc_js(__('Error:', 'logicrays-ai-faq-builder')) . ' " + errorMessage);
                        }
                        result.show();
                    },
                    error: function() {
                        result.removeClass("notice-success").addClass("notice-error");
                        result.find("p").text("' . esc_js(__('Failed to refresh models', 'logicrays-ai-faq-builder')) . '");
                        result.show();
                    },
                    complete: function() {
                        button.prop("disabled", false).find(".dashicons").removeClass("rotating");
                    }
                });
            });
            
            // Fallback models for each provider
            var fallbackModels = {
                openai: {
                    "gpt-3.5-turbo": "GPT-3.5 Turbo",
                    "gpt-4o-mini": "GPT-4o Mini",
                    "gpt-4o": "GPT-4o",
                    "gpt-4-turbo": "GPT-4 Turbo",
                    "gpt-4": "GPT-4"
                },
                google: {
                    "gemini-pro": "Gemini Pro",
                    "gemini-1.5-pro-latest": "Gemini 1.5 Pro (Latest)",
                    "gemini-1.5-pro": "Gemini 1.5 Pro",
                    "gemini-1.5-flash-latest": "Gemini 1.5 Flash (Latest)",
                    "gemini-1.5-flash": "Gemini 1.5 Flash",
                    "gemini-1.5-flash-8b": "Gemini 1.5 Flash 8B",
                    "gemini-1.0-pro": "Gemini 1.0 Pro"
                }
            };
            
            // Function to load fallback models
            function loadFallbackModels(provider) {
                var modelDropdown = $("#model");
                var currentModel = modelDropdown.val();
                
                modelDropdown.empty();
                
                if (fallbackModels[provider]) {
                    $.each(fallbackModels[provider], function(value, label) {
                        modelDropdown.append($("<option>", {
                            value: value,
                            text: label
                        }));
                    });
                    
                    // Try to restore selection if available for this provider
                    if (currentModel && fallbackModels[provider][currentModel]) {
                        modelDropdown.val(currentModel);
                    }
                }
            }
            
            // Dynamic Model Selection based on Provider
            $("#api_provider").on("change", function() {
                var provider = $(this).val();
                var apiKey = $("#api_key").val();
                
                // Load fallback models first (instant feedback)
                loadFallbackModels(provider);
                
                // Then try to refresh from API if key is present
                if (apiKey) {
                    $("#refresh-models").click();
                }
                
                // Update API key description
                var apiKeyRow = $("#api_key").closest("tr");
                var descriptions = {
                    "openai": "' . esc_js(__('Get your API key from https://platform.openai.com/api-keys', 'logicrays-ai-faq-builder')) . '",
                    "google": "' . esc_js(__('Get your API key from https://makersuite.google.com/app/apikey', 'logicrays-ai-faq-builder')) . '"
                };
                apiKeyRow.find(".description").first().text(descriptions[provider] || "' . esc_js(__('Enter your AI provider API key', 'logicrays-ai-faq-builder')) . '");
            });
            
            // Preview FAQ count impact
            $("#faq_count").on("input", function() {
                var count = $(this).val();
                $(this).next(".description").text("' . esc_js(__('Currently set to generate', 'logicrays-ai-faq-builder')) . ' " + count + " ' . esc_js(__('FAQs for all AI requests.', 'logicrays-ai-faq-builder')) . '");
            });
            
            // Show style preview
            $("#faq_style").on("change", function() {
                var style = $(this).val();
                var descriptions = {
                    "accordion": "' . esc_js(__('Expandable questions with toggle functionality', 'logicrays-ai-faq-builder')) . '",
                    "list": "' . esc_js(__('Simple list format with all answers visible', 'logicrays-ai-faq-builder')) . '", 
                    "tabs": "' . esc_js(__('Tab-based navigation between questions', 'logicrays-ai-faq-builder')) . '",
                    "cards": "' . esc_js(__('Card-based layout for modern appearance', 'logicrays-ai-faq-builder')) . '"
                };
                $(this).next(".description").text("' . esc_js(__('Default display style for all FAQs. Can be overridden in individual shortcodes.', 'logicrays-ai-faq-builder')) . ' " + descriptions[style]);
            });
        });
        ');
    }

    /**
     * Always use this method to fetch plugin options with defaults.
     * Ensures the latest admin settings are used everywhere (frontend and backend).
     */
    public static function get_options()
    {
        $defaults = array(
            'api_provider' => 'openai',
            'api_key' => '',
            'model' => 'gpt-3.5-turbo',
            'faq_count' => 5,
            'faq_style' => 'accordion',
            'auto_generate_products' => 0,
            'auto_generate_posts' => 0,
            'auto_generate_pages' => 0
        );

        $options = get_option('logicrays_ai_faq_builder_options', $defaults);
        return wp_parse_args($options, $defaults);
    }
}

// Initialize the admin class
if (is_admin()) {
    new LOGRFAQ_Builder_Admin();
}
