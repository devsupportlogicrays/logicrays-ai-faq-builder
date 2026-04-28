<?php
/**
 * Basic Admin Page Setup (fallback)
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page(
			esc_html__( 'AI FAQ Builder Settings', 'logicrays-ai-faq-builder' ),
			esc_html__( 'AI FAQ Builder', 'logicrays-ai-faq-builder' ),
			'manage_options',
			'logicrays-ai-faq-builder-admin',
			'logrfaq_basic_admin_page_display',
			'dashicons-lightbulb',
			65
		);
	}
);

/**
 * Display basic admin page
 */
function logrfaq_basic_admin_page_display() {
	if ( isset( $_POST['submit'] ) ) {
	check_admin_referer( 'logicrays_ai_faq_basic_admin' );

	$options = array(
		'logicrays_ai_faq_enabled'        => isset( $_POST['logicrays_ai_faq_enabled'] ) ? 1 : 0,
		'logicrays_ai_faq_auto_generate'  => isset( $_POST['logicrays_ai_faq_auto_generate'] ) ? 1 : 0,
		'logicrays_ai_faq_api_provider'   => isset( $_POST['logicrays_ai_faq_api_provider'] ) ? sanitize_text_field( wp_unslash( $_POST['logicrays_ai_faq_api_provider'] ) ) : 'openai',
			'logicrays_ai_faq_api_key'        => isset( $_POST['logicrays_ai_faq_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['logicrays_ai_faq_api_key'] ) ) : '',
	);

	foreach ( $options as $key => $value ) {
		update_option( $key, $value );
	}

	echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved!', 'logicrays-ai-faq-builder' ) . '</p></div>';
}

$enabled       = (bool) get_option( 'logicrays_ai_faq_enabled', true );
$auto_generate = (bool) get_option( 'logicrays_ai_faq_auto_generate', false );
$api_provider  = get_option( 'logicrays_ai_faq_api_provider', 'openai' );
$api_key       = get_option( 'logicrays_ai_faq_api_key', '' );

// Get missing files from the main class
$ai_faq_builder = new LOGRFAQ_Builder();
$reflection     = new ReflectionClass( $ai_faq_builder );
$property       = $reflection->getProperty( 'missing_files' );
$property->setAccessible( true );
$missing_files = $property->getValue( $ai_faq_builder );

	require LOGRFAQ_PLUGIN_DIR . 'admin/partials/basic-admin-page-display.php';
}