<?php
// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('logicrays_ai_faq_builder_options');
delete_option('logrfaq_builder_options');
delete_option('logrfaq_layout_options');
delete_option('logicrays_ai_faq_enabled');
delete_option('logicrays_ai_faq_auto_generate');
delete_option('LOGRFAQ_Post_Types');
delete_option('logicrays_ai_faq_api_provider');

// Clear cached model lists.
delete_transient('logicrays_ai_faq_models_openai');
delete_transient('logicrays_ai_faq_models_google');

// Delete post meta keys added by this plugin using WordPress recommended methods.
$logicrays_ai_faq_builder_meta_keys = array( '_ai_generated_faqs', '_ai_faq_display', '_faq_group_questions' );

foreach ( $logicrays_ai_faq_builder_meta_keys as $logicrays_ai_faq_builder_key ) {
	delete_metadata( 'post', null, $logicrays_ai_faq_builder_key, '', true );
}
