<?php
/**
 * AI FAQ Builder - Dynamic Model Fetcher
 * Fetches available models dynamically from OpenAI and Google APIs
 *
 * @package Logicrays_AI_FAQ_Builder
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class LOGRFAQ_Model_Fetcher {
    
    private $cache_duration = 86400; // 24 hours

    /**
     * Force-refresh available models for a provider.
     *
     * @param string $provider AI provider slug.
     * @param string $api_key  Provider API key.
     * @return array
     */
    public function refresh_models( $provider, $api_key = '' ) {
        $provider = (string) $provider;
        if ( '' === $provider ) {
            return array();
        }

        delete_transient( 'logicrays_ai_faq_models_' . $provider );
        return $this->get_models_for_provider( $provider, (string) $api_key );
    }
    
    /**
     * Get available models for a specific provider
     */
    public function get_models_for_provider($provider, $api_key = '') {
        if (empty($api_key)) {
            return $this->logrfaq_get_fallback_models($provider);
        }
        
        // Try to get from cache first
        $cache_key = 'logicrays_ai_faq_models_' . $provider;
        $cached_models = get_transient($cache_key);
        
        if ($cached_models !== false && is_array($cached_models)) {
            return $cached_models;
        }
        
        // Fetch fresh models
        try {
            switch ($provider) {
                case 'openai':
                    $models = $this->logrfaq_fetch_openai_models($api_key);
                    break;
                    
                case 'google':
                    $models = $this->logrfaq_fetch_google_models($api_key);
                    break;
                    
                default:
                    $models = $this->logrfaq_get_fallback_models($provider);
            }
            
            // Cache the results
            if (!empty($models)) {
                set_transient($cache_key, $models, $this->cache_duration);
            }
            
            return $models;
            
        } catch (Exception $e) {
            // Return fallback models if API fails
            return $this->logrfaq_get_fallback_models($provider);
        }
    }
    
    /**
     * Fetch available models from OpenAI API
     */
    private function logrfaq_fetch_openai_models($api_key) {
        $api_url = 'https://api.openai.com/v1/models';
        
        $args = array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'timeout' => 15
        );
        
        $response = wp_remote_get($api_url, $args);
        
        if (is_wp_error($response)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception($response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( $status_code < 200 || $status_code >= 300 ) {
            throw new Exception( 'OpenAI API error: ' . absint( $status_code ) );
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!isset($body['data'])) {
            throw new Exception('Invalid OpenAI API response');
        }
        
        // Filter and format OpenAI models
        $models = array();
        $allowed_models = array('gpt-3.5-turbo', 'gpt-4', 'gpt-4-turbo', 'gpt-4o', 'gpt-4o-mini');
        
        foreach ($body['data'] as $model) {
            $model_id = $model['id'];
            
            // Check if model is in our allowed list or starts with allowed prefix
            foreach ($allowed_models as $allowed) {
                if ($model_id === $allowed || strpos($model_id, $allowed) === 0) {
                    $models[$model_id] = $this->logrfaq_format_model_name($model_id);
                    break;
                }
            }
        }
        
        // Sort models
        uksort($models, function($a, $b) {
            $order = array('gpt-3.5-turbo', 'gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-4');
            foreach ($order as $model) {
                if (strpos($a, $model) === 0 && strpos($b, $model) !== 0) return -1;
                if (strpos($b, $model) === 0 && strpos($a, $model) !== 0) return 1;
            }
            return strcmp($a, $b);
        });
        
        return !empty($models) ? $models : $this->logrfaq_get_fallback_models('openai');
    }
    
    /**
     * Fetch available models from Google Gemini API
     */
    private function logrfaq_fetch_google_models($api_key) {
        $api_url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . $api_key;
        
        $args = array(
            'timeout' => 15
        );
        
        $response = wp_remote_get($api_url, $args);
        
        if (is_wp_error($response)) {
             // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            throw new Exception($response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( $status_code < 200 || $status_code >= 300 ) {
            throw new Exception( 'Google API error: ' . absint( $status_code ) );
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (!isset($body['models'])) {
            throw new Exception('Invalid Google API response');
        }
        
        // Filter and format Google models
        $models = array();
        
        foreach ($body['models'] as $model) {
            $model_name = isset($model['name']) ? $model['name'] : '';
            
            // Extract model ID from full name (e.g., "models/gemini-pro" -> "gemini-pro")
            if (strpos($model_name, 'models/') === 0) {
                $model_id = substr($model_name, 7);
            } else {
                $model_id = $model_name;
            }
            
            // Only include Gemini models that support generateContent
            $supported_methods = isset($model['supportedGenerationMethods']) ? $model['supportedGenerationMethods'] : array();
            
            // Check if model supports generateContent and is a Gemini model
            if (strpos($model_id, 'gemini') === 0 && in_array('generateContent', $supported_methods)) {
                // Get display name from API or format it
                if (isset($model['displayName']) && !empty($model['displayName'])) {
                    $display_name = $model['displayName'];
                } else {
                    $display_name = $this->logrfaq_format_model_name($model_id);
                }
                
                // Add model description if available
                if (isset($model['description']) && !empty($model['description'])) {
                    $description = wp_trim_words($model['description'], 8, '...');
                    $display_name .= ' - ' . $description;
                }
                
                $models[$model_id] = $display_name;
            }
        }
        
        // Sort models: stable models first, then experimental, then by version
        uksort($models, array($this, 'logrfaq_sort_gemini_models'));
        
        return !empty($models) ? $models : $this->logrfaq_get_fallback_models('google');
    }
    
    /**
     * Custom sorting for Gemini models
     */
    private function logrfaq_sort_gemini_models($a, $b) {
        // Priority order for common models
        $priority = array(
            'gemini-pro' => 1,
            'gemini-1.5-pro-latest' => 2,
            'gemini-1.5-pro' => 3,
            'gemini-1.5-flash-latest' => 4,
            'gemini-1.5-flash' => 5,
            'gemini-1.0-pro' => 6,
        );
        
        // Check if both have priority
        $a_priority = isset($priority[$a]) ? $priority[$a] : 999;
        $b_priority = isset($priority[$b]) ? $priority[$b] : 999;
        
        if ($a_priority !== $b_priority) {
            return $a_priority - $b_priority;
        }
        
        // Stable models before experimental
        $a_is_experimental = strpos($a, 'experimental') !== false;
        $b_is_experimental = strpos($b, 'experimental') !== false;
        
        if ($a_is_experimental && !$b_is_experimental) return 1;
        if (!$a_is_experimental && $b_is_experimental) return -1;
        
        // Latest versions first
        if (strpos($a, 'latest') !== false && strpos($b, 'latest') === false) return -1;
        if (strpos($b, 'latest') !== false && strpos($a, 'latest') === false) return 1;
        
        // Sort by version number (higher first)
        if (preg_match('/(\d+\.\d+)/', $a, $a_matches) && preg_match('/(\d+\.\d+)/', $b, $b_matches)) {
            return version_compare($b_matches[1], $a_matches[1]);
        }
        
        // Default alphabetical
        return strcmp($a, $b);
    }
    
    /**
     * Format model name for display
     */
    private function logrfaq_format_model_name($model_id) {
        // Common model name mappings
        $model_names = array(
            'gemini-pro' => 'Gemini Pro',
            'gemini-1.0-pro' => 'Gemini 1.0 Pro',
            'gemini-1.5-pro' => 'Gemini 1.5 Pro',
            'gemini-1.5-pro-latest' => 'Gemini 1.5 Pro (Latest)',
            'gemini-1.5-flash' => 'Gemini 1.5 Flash',
            'gemini-1.5-flash-latest' => 'Gemini 1.5 Flash (Latest)',
            'gemini-1.5-flash-8b' => 'Gemini 1.5 Flash 8B',
            'gemini-2.0-flash-exp' => 'Gemini 2.0 Flash (Experimental)',
            'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
            'gpt-4' => 'GPT-4',
            'gpt-4-turbo' => 'GPT-4 Turbo',
            'gpt-4o' => 'GPT-4o',
            'gpt-4o-mini' => 'GPT-4o Mini',
        );
        
        // Check if we have a predefined name
        if (isset($model_names[$model_id])) {
            return $model_names[$model_id];
        }
        
        // Auto-format the name
        $formatted = $model_id;
        
        // Remove date suffixes (e.g., gpt-4-0613 -> gpt-4)
        $formatted = preg_replace('/-\d{4}(-\d{2}(-\d{2})?)?$/', '', $formatted);
        
        // Replace hyphens with spaces
        $formatted = str_replace('-', ' ', $formatted);
        
        // Capitalize words
        $formatted = ucwords($formatted);
        
        // Fix common patterns
        $formatted = str_replace(array('Gpt ', 'Gemini ', ' Pro', ' Flash', ' Exp', ' Latest'), 
                                array('GPT-', 'Gemini ', ' Pro', ' Flash', ' (Experimental)', ' (Latest)'), 
                                $formatted);
        
        // Add version indicators
        if (strpos($model_id, 'experimental') !== false || strpos($model_id, '-exp') !== false) {
            if (strpos($formatted, 'Experimental') === false) {
                $formatted .= ' (Experimental)';
            }
        }
        
        if (strpos($model_id, 'latest') !== false) {
            if (strpos($formatted, 'Latest') === false) {
                $formatted .= ' (Latest)';
            }
        }
        
        return $formatted;
    }
    
    /**
     * Get fallback models when API is unavailable
     */
    private function logrfaq_get_fallback_models($provider) {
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
        
        return isset($fallback_models[$provider]) ? $fallback_models[$provider] : array();
    }
    
    /**
     * Clear cached models
     */
    public function logrfaq_clear_cache($provider = null) {
        if ($provider) {
            delete_transient('logicrays_ai_faq_models_' . $provider);
        } else {
            delete_transient('logicrays_ai_faq_models_openai');
            delete_transient('logicrays_ai_faq_models_google');
        }
    }
    
}

// Back-compat alias: older code references this class name.
if ( ! class_exists( 'Logicrays_AI_FAQ_Model_Fetcher' ) ) {
    class Logicrays_AI_FAQ_Model_Fetcher extends LOGRFAQ_Model_Fetcher {}
}
