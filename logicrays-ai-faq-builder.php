<?php
/**
 * Plugin Name: Logicrays AI FAQ Builder
 * Plugin URI: https://logicrays.com/logicrays-ai-faq-builder
 * Description: Automatically generates FAQs using AI for WooCommerce products and posts with toggle UI.
 * Version: 1.0.1
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Logicrays
 * Author URI: https://www.logicrays.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: logicrays-ai-faq-builder
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
if ( ! defined( 'LOGRFAQ_VERSION' ) ) {
	define( 'LOGRFAQ_VERSION', '1.0.1' );
}
if ( ! defined( 'LOGRFAQ_PLUGIN_FILE' ) ) {
	define( 'LOGRFAQ_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'LOGRFAQ_PLUGIN_DIR' ) ) {
	define( 'LOGRFAQ_PLUGIN_DIR', plugin_dir_path( LOGRFAQ_PLUGIN_FILE ) );
}
if ( ! defined( 'LOGRFAQ_PLUGIN_URL' ) ) {
	define( 'LOGRFAQ_PLUGIN_URL', plugin_dir_url( LOGRFAQ_PLUGIN_FILE ) );
}

// Include core files
require_once LOGRFAQ_PLUGIN_DIR . 'includes/class-ai-faq-builder.php';
require_once LOGRFAQ_PLUGIN_DIR . 'includes/helper-functions.php';
require_once LOGRFAQ_PLUGIN_DIR . 'admin/ai_faq_layout_settings.php';
require_once LOGRFAQ_PLUGIN_DIR . 'admin/class-faq-post-type.php';

// Include admin files
if ( is_admin() ) {
	require_once LOGRFAQ_PLUGIN_DIR . 'admin/ai_faq_admin_menu.php';
}

// Include frontend files
require_once LOGRFAQ_PLUGIN_DIR . 'includes/shortcodes.php';
require_once LOGRFAQ_PLUGIN_DIR . 'includes/hooks.php';
// Load Model Fetcher
require_once LOGRFAQ_PLUGIN_DIR . 'includes/class-ai-faq-model-fetcher.php';

// Settings link on Plugins page
add_filter(
	'plugin_action_links_' . plugin_basename( LOGRFAQ_PLUGIN_FILE ),
	function ( $links ) {
		$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=lr-ai-faq-builder-admin' ) ) . '">' . esc_html__( 'Settings', 'logicrays-ai-faq-builder' ) . '</a>';
		return $links;
	}
);

/**
 * Plugin activation.
 */
function logrfaq_activate_plugin() {
	if ( version_compare( get_bloginfo( 'version' ), '6.5', '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'Logicrays AI FAQ Builder requires WordPress 6.5 or higher.', 'logicrays-ai-faq-builder' ),
			esc_html__( 'Plugin Activation Error', 'logicrays-ai-faq-builder' ),
			array( 'back_link' => true )
		);
	}

	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'Logicrays AI FAQ Builder requires PHP 7.4 or higher.', 'logicrays-ai-faq-builder' ),
			esc_html__( 'Plugin Activation Error', 'logicrays-ai-faq-builder' ),
			array( 'back_link' => true )
		);
	}

	add_option( 'logicrays_ai_faq_enabled', true );
	add_option( 'logicrays_ai_faq_auto_generate', false );
	add_option( 'LOGRFAQ_Post_Types', array( 'post', 'page', 'product' ) );
	add_option( 'logicrays_ai_faq_api_provider', 'openai' );

	// Migrate legacy options, if present.
	$legacy_options = get_option( 'logrfaq_builder_options', array() );
	$new_options    = get_option( 'logicrays_ai_faq_builder_options', array() );
	if ( empty( $new_options ) && ! empty( $legacy_options ) ) {
		update_option( 'logicrays_ai_faq_builder_options', $legacy_options );
	}

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'logrfaq_activate_plugin' );

/**
 * Plugin deactivation.
 */
function logrfaq_deactivate_plugin() {
	// Clear legacy and prefixed cron hooks (if scheduled).
	wp_clear_scheduled_hook( 'ai_faq_cleanup' );
	wp_clear_scheduled_hook( 'logrfaq_ai_faq_cleanup' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'logrfaq_deactivate_plugin' );

// Initialize the plugin
function logrfaq_builder_init() {
	new LOGRFAQ_Builder();
}
add_action( 'plugins_loaded', 'logrfaq_builder_init' );
