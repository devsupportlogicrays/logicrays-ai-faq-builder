<?php
/**
 * AI FAQ Builder - AI Generator
 * Handles AI-powered FAQ generation logic.
 *
 * @package Logicrays_AI_FAQ_Builder
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class LOGRFAQ_Generator {
    
    private $options;
    private $default_options;
    
    public function __construct() {
        $this->logrfaq_load_default_options();
        $this->logrfaq_load_plugin_options();
    }
    
    /**
     * Load default options
     */
    private function logrfaq_load_default_options() {
        $this->default_options = array(
            'api_provider' => 'openai',
            'api_key' => '',
            'model' => 'gpt-3.5-turbo',
            'faq_count' => 5,
            'temperature' => 0.7,
            'max_tokens' => 1000
        );
    }
    
    /**
     * Load plugin options from settings
     */
    private function logrfaq_load_plugin_options() {
        if (class_exists('LOGRFAQ_Builder_Admin')) {
            // Use the admin class method to get consistent options
            $this->options = LOGRFAQ_Builder_Admin::get_options();
        } elseif (function_exists('logrfaq_get_option')) {
            $this->options = array(
                'api_provider' => logrfaq_get_option('api_provider', $this->default_options['api_provider']),
                'api_key' => logrfaq_get_option('api_key', $this->default_options['api_key']),
                'model' => logrfaq_get_option('model', $this->default_options['model']),
                'faq_count' => logrfaq_get_option('faq_count', $this->default_options['faq_count']),
                'temperature' => $this->default_options['temperature'],
                'max_tokens' => $this->default_options['max_tokens']
            );
        } else {
            // Fallback to direct option calls
            $plugin_options = get_option('logicrays_ai_faq_builder_options', array());
            if ( empty( $plugin_options ) ) {
                $plugin_options = get_option('logrfaq_builder_options', array());
            }
            $this->options = wp_parse_args($plugin_options, $this->default_options);
        }
        
        // Set provider-specific defaults if model is empty
        if (empty($this->options['model'])) {
            $this->options['model'] = $this->logrfaq_get_default_model_for_provider($this->options['api_provider']);
        }
    }
    
    /**
     * Get default model for a specific provider
     */
    private function logrfaq_get_default_model_for_provider($provider) {
        $defaults = array(
            'openai' => 'gpt-3.5-turbo',
            'google' => 'gemini-1.5-flash'  // Changed from gemini-pro (more reliable and free)
        );
        
        return isset($defaults[$provider]) ? $defaults[$provider] : $defaults['openai'];
    }
    
    /**
     * Get current options
     */
    public function get_options() {
        return $this->options;
    }

    /**
     * Allow callers to override generation options at runtime.
     *
     * @param array $options Options to merge.
     * @return void
     */
    public function set_options( $options ) {
        if ( ! is_array( $options ) ) {
            return;
        }
        $this->options = wp_parse_args( $options, $this->options );
    }
    
    /**
     * Check if API is properly configured
     */
    public function logrfaq_is_configured() {
        return !empty($this->options['api_key']) && !empty($this->options['api_provider']);
    }
    
    /**
     * Generate FAQs for a post
     */
    public function logrfaq_generate_faqs_for_post($post_id, $custom_title = "", $custom_description = "") {
        // Always prepare content first so we have the best-available title/description
        $content = $this->logrfaq_prepare_content($post_id, $custom_title, $custom_description);

        // If AI isn't configured, return a fallback that uses the real content values
        if (!$this->logrfaq_is_configured()) {
            return $this->logrfaq_get_fallback_faqs($content['title'], $content['description']);
        }
        
        try {
            // Generate FAQs based on provider
            $faqs = $this->logrfaq_generate_faqs_by_provider($content);
            
            if (empty($faqs)) {
                // Use prepared content to avoid generic placeholders
                return $this->logrfaq_get_fallback_faqs($content['title'], $content['description']);
            }
            
            return $faqs;
            
        } catch (Exception $e) {
            // Use prepared content to avoid generic placeholders
            return $this->logrfaq_get_fallback_faqs($content['title'], $content['description']);
        }
    }
    
    /**
     * Prepare content for AI processing
     */
    private function logrfaq_prepare_content($post_id, $custom_title, $custom_description) {
        $title = $custom_title;
        $description = $custom_description;
        
        // Get post data if post_id is provided
        if ($post_id > 0) {
            $post = get_post($post_id);
            if ($post) {
                if (empty($title)) {
                    $title = get_the_title($post_id);
                }
                if (empty($description)) {
                    $content = wp_strip_all_tags($post->post_content);
                    $description = wp_trim_words($content, 100);
                }
            }
        }
        
        // Fallback if still empty
        if (empty($title)) {
            $title = __('General Information', 'logicrays-ai-faq-builder');
        }
        if (empty($description)) {
            $description = __('Please provide more specific information for better FAQ generation.', 'logicrays-ai-faq-builder');
        }
        
        return array(
            'title' => $title,
            'description' => $description,
            'faq_count' => $this->options['faq_count']
        );
    }
    
    /**
     * Generate FAQs based on selected provider
     */
    private function logrfaq_generate_faqs_by_provider($content) {
        switch ($this->options['api_provider']) {
            case 'openai':
                return $this->logrfaq_generate_with_openai($content);
                
            case 'google':
                return $this->logrfaq_generate_with_google($content);
                
            default:
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are not output directly.
                throw new Exception('Unsupported API provider: ' . (string) $this->options['api_provider']);
        }
    }
    
    /**
     * Generate FAQs using OpenAI - NOW DYNAMIC
     */
    private function logrfaq_generate_with_openai($content) {
        $api_url = 'https://api.openai.com/v1/chat/completions';
        
        $prompt = $this->logrfaq_create_prompt($content);
        
        // Use the model from settings instead of hardcoded
        $model = !empty($this->options['model']) ? $this->options['model'] : 'gpt-3.5-turbo';
        
        $data = array(
            'model' => $model,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'You are an expert FAQ generator. Create helpful, relevant questions and answers based on the provided content. Return only valid JSON.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'temperature' => isset($this->options['temperature']) ? $this->options['temperature'] : 0.7,
            'max_tokens' => isset($this->options['max_tokens']) ? $this->options['max_tokens'] : 1000
        );
        
        $response = $this->logrfaq_make_api_request($api_url, $data, array(
            'Authorization: Bearer ' . $this->options['api_key'],
            'Content-Type: application/json'
        ));
        
        return $this->logrfaq_parse_openai_response($response);
    }

    /**
     * Generate FAQs using Google Gemini - FIXED VERSION WITH DYNAMIC MAPPING
     */
    private function logrfaq_generate_with_google($content) {
        // Get the model from settings
        $selected_model = !empty($this->options['model']) ? $this->options['model'] : 'gemini-1.5-flash';
        
        // Clean the model name (remove any extra parts like version numbers at the end)
        $api_model = $selected_model;
        
        // Try v1beta first (supports most models including experimental)
        $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $api_model . ':generateContent?key=' . $this->options['api_key'];
        
        $prompt = $this->logrfaq_create_prompt($content);
        
        $data = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array('text' => $prompt)
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => isset($this->options['temperature']) ? $this->options['temperature'] : 0.7,
                'maxOutputTokens' => isset($this->options['max_tokens']) ? $this->options['max_tokens'] : 1000,
                'topP' => 0.8,
                'topK' => 40
            )
        );
        
        try {
            $response = $this->logrfaq_make_api_request($api_url, $data, array(
                'Content-Type: application/json'
            ));
            
            return $this->logrfaq_parse_google_response($response);
            
        } catch (Exception $e) {
            // If v1beta fails, try v1 API for stable models
            if (strpos($e->getMessage(), '404') !== false) {
                $api_url_v1 = 'https://generativelanguage.googleapis.com/v1/models/' . $api_model . ':generateContent?key=' . $this->options['api_key'];
                
                try {
                    $response = $this->logrfaq_make_api_request($api_url_v1, $data, array(
                        'Content-Type: application/json'
                    ));
                    
                    return $this->logrfaq_parse_google_response($response);
                } catch (Exception $e2) {
                    // If both fail, throw the original error
                    throw $e;
                }
            }
            
            throw $e;
        }
    }
    
    /**
     * Create prompt for AI generation
     */
    private function logrfaq_create_prompt($content) {
        $prompt = sprintf(
            "Generate exactly %d frequently asked questions and answers about '%s'. 

Context: %s

Requirements:
1. Create %d relevant, helpful FAQ pairs
2. Questions should be what real users would ask
3. Answers should be informative and accurate
4. Return ONLY a valid JSON array in this format:
[
  {\"question\": \"Question text here?\", \"answer\": \"Detailed answer here.\"},
  {\"question\": \"Another question?\", \"answer\": \"Another detailed answer.\"}
]

Do not include any text before or after the JSON array.",
            $content['faq_count'],
            $content['title'],
            $content['description'],
            $content['faq_count']
        );
        
        return $prompt;
    }
    
    /**
     * Make API request
     */
    private function logrfaq_make_api_request($url, $data, $headers) {
        // Ensure headers are associative
        $normalized_headers = array();
        foreach ($headers as $key => $value) {
            if (is_int($key) && strpos($value, ':') !== false) {
                list($h_key, $h_val) = explode(':', $value, 2);
                $normalized_headers[trim($h_key)] = trim($h_val);
            } else {
                $normalized_headers[$key] = $value;
            }
        }

        $args = array(
            'body'        => wp_json_encode( $data ),
            'headers'     => $normalized_headers,
            'method'      => 'POST',
            'timeout'     => 30,
            'data_format' => 'body'
        );

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are not output directly.
            throw new Exception('API request failed: ' . $response->get_error_message());
        }

        $status_code = (int) wp_remote_retrieve_response_code( $response );
        if ( $status_code < 200 || $status_code >= 300 ) {
            $status_message = wp_remote_retrieve_response_message( $response );
            // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are not output directly.
            throw new Exception(
                sprintf(
                    /* translators: 1: HTTP status code, 2: HTTP status message */
                    __( 'API returned HTTP %1$d (%2$s).', 'logicrays-ai-faq-builder' ),
                    $status_code,
                    $status_message
                )
            );
            // phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }

    /**
     * Parse OpenAI response
     */
    private function logrfaq_parse_openai_response($response) {
        if (!isset($response['choices'][0]['message']['content'])) {
            throw new Exception('Invalid OpenAI response format');
        }
        
        $content = trim($response['choices'][0]['message']['content']);
        $faqs = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are not output directly.
            throw new Exception('Invalid JSON in OpenAI response: ' . json_last_error_msg());
        }
        
        return $this->logrfaq_validate_and_format_faqs($faqs);
    }
    
    /**
     * Parse Google response
     */
    private function logrfaq_parse_google_response($response) {
        if (!isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            throw new Exception('Invalid Google response format');
        }
        
        $content = trim($response['candidates'][0]['content']['parts'][0]['text']);
        
        // Extract JSON from response
        if (preg_match('/\[.*\]/s', $content, $matches)) {
            $content = $matches[0];
        }
        
        $faqs = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are not output directly.
            throw new Exception('Invalid JSON in Google response: ' . json_last_error_msg());
        }
        
        return $this->logrfaq_validate_and_format_faqs($faqs);
    }
    
    /**
     * Validate and format FAQ array
     */
    private function logrfaq_validate_and_format_faqs($faqs) {
        if (!is_array($faqs)) {
            throw new Exception('FAQs is not an array');
        }
        
        $formatted_faqs = array();
        $count = 0;
        
        foreach ($faqs as $faq) {
            if ($count >= $this->options['faq_count']) {
                break;
            }
            
            if (!is_array($faq) || !isset($faq['question']) || !isset($faq['answer'])) {
                continue;
            }
            
            $question = trim($faq['question']);
            $answer = trim($faq['answer']);
            
            if (empty($question) || empty($answer)) {
                continue;
            }
            
            $formatted_faqs[] = array(
                'question' => sanitize_text_field( $question ),
                'answer' => wp_kses_post( $answer )
            );
            
            $count++;
        }
        
        // Ensure we have at least some FAQs
        if (empty($formatted_faqs)) {
            throw new Exception('No valid FAQs generated');
        }
        
        return $formatted_faqs;
    }
    
    /**
     * Get fallback FAQs when AI is not available
     */
    private function logrfaq_get_fallback_faqs($title = '', $description = '') {
        if (empty($title)) {
            $title = __('Sample Topic', 'logicrays-ai-faq-builder');
        }
        
        if (empty($description)) {
            $description = __('Sample description', 'logicrays-ai-faq-builder');
        }

        $title       = sanitize_text_field( (string) $title );
        $description = sanitize_textarea_field( (string) $description );
        
        $fallback_faqs = array();
        $faq_count = min($this->options['faq_count'], 5);
        
        $templates = array(
            array(
                'question' => sprintf(
                    /* translators: %s: FAQ title */
                    __('What is %s?', 'logicrays-ai-faq-builder'),
                    $title
                ),
                'answer' => sprintf(
                    /* translators: 1: FAQ title, 2: FAQ description */
                    __('This is information about %1$s. %2$s', 'logicrays-ai-faq-builder'),
                    $title,
                    $description
                ),
            ),
            array(
                'question' => sprintf(
                    /* translators: %s: FAQ title */
                    __('How does %s work?', 'logicrays-ai-faq-builder'),
                    $title
                ),
                'answer' => __(
                    'This section would explain the functionality and process.',
                    'logicrays-ai-faq-builder'
                ),
            ),
            array(
                'question' => sprintf(
                    /* translators: %s: FAQ title */
                    __('What are the benefits of %s?', 'logicrays-ai-faq-builder'),
                    $title
                ),
                'answer' => __(
                    'Key benefits and advantages would be listed here.',
                    'logicrays-ai-faq-builder'
                ),
            ),
            array(
                'question' => __(
                    'How can I get started?',
                    'logicrays-ai-faq-builder'
                ),
                'answer' => __(
                    'Step-by-step instructions would be provided here.',
                    'logicrays-ai-faq-builder'
                ),
            ),
            array(
                'question' => __(
                    'Where can I get support?',
                    'logicrays-ai-faq-builder'
                ),
                'answer' => __(
                    'Support information and contact details would be available here.',
                    'logicrays-ai-faq-builder'
                ),
            ),
        );
        
        // Return the requested number of FAQs
        return array_slice($templates, 0, $faq_count);
    }
    
    /**
     * Test API connection
     */
    public function logrfaq_test_api_connection() {
        if (!$this->logrfaq_is_configured()) {
            return array(
                'success' => false,
                'message' => __('API not configured', 'logicrays-ai-faq-builder'),
            );
        }

        try {
            $test_content = array(
                'title' => 'Test',
                'description' => 'Test description for API connection',
                'faq_count' => 1,
            );

            $faqs = $this->logrfaq_generate_faqs_by_provider($test_content);

            $message = sprintf(
                /* translators: 1: Provider name, 2: Model name */
                __('API connection successful. Provider: %1$s, Model: %2$s', 'logicrays-ai-faq-builder'),
                $this->options['api_provider'],
                $this->options['model']
            );

            return array(
                'success' => !empty($faqs),
                'message' => !empty($faqs) ? $message : __('API connection failed - no FAQs generated', 'logicrays-ai-faq-builder'),
                'provider' => $this->options['api_provider'],
                'model' => $this->options['model'],
                'faqs_generated' => count($faqs),
            );

        } catch (Exception $e) {
            return array(
                'success' => false,
                'message' => sprintf(
                    /* translators: 1: Provider name, 2: Model name, 3: Error message */
                    __('API test failed for %1$s (%2$s): %3$s', 'logicrays-ai-faq-builder'),
                    $this->options['api_provider'],
                    $this->options['model'],
                    $e->getMessage()
                ),
                'provider' => $this->options['api_provider'],
                'model' => $this->options['model'],
            );
        }
    }

    /**
     * Back-compat wrapper for older method name used by admin settings AJAX.
     *
     * @return array
     */
    public function logicrays_ai_faq_builder_test_api_connection() {
        return $this->logrfaq_test_api_connection();
    }

    /**
     * Get available models for current provider
     */
    public function logrfaq_get_available_models() {
        $models = array(
            'openai' => array(
                'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
                'gpt-4' => 'GPT-4',
                'gpt-4-turbo' => 'GPT-4 Turbo',
                'gpt-4o' => 'GPT-4o',
                'gpt-4o-mini' => 'GPT-4o Mini',
            ),
            'google' => array(
                'gemini-pro' => 'Gemini Pro (1.0)',
                'gemini-1.5-pro' => 'Gemini 1.5 Pro',
                'gemini-1.5-flash' => 'Gemini 1.5 Flash',
            ),
        );
        
        return isset($models[$this->options['api_provider']]) ? $models[$this->options['api_provider']] : array();
    }
}
