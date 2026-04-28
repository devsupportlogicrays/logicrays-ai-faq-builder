<?php
/**
 * AJAX handler for generating FAQs
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Verify nonce
if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'logrfaq_generate_faqs_nonce' ) ) {
	wp_send_json_error( array( 'message' => __( 'Security check failed', 'logicrays-ai-faq-builder' ) ) );
}

$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;

// Check permissions
if ( ! current_user_can( 'edit_post', $post_id ) ) {
	wp_send_json_error( array( 'message' => __( 'Permission denied', 'logicrays-ai-faq-builder' ) ) );
}

// Check if AI Generator class exists
if ( ! class_exists( 'LOGRFAQ_Generator' ) ) {
	wp_send_json_error( array( 'message' => __( 'AI Generator not available', 'logicrays-ai-faq-builder' ) ) );
}

// Accept optional custom title/description from the popup
$logicrays_ai_custom_title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
$logicrays_ai_custom_description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';

// Generate FAQs
$logicrays_ai_generator = new LOGRFAQ_Generator();
$logicrays_ai_faqs         = $logicrays_ai_generator->logrfaq_generate_faqs_for_post( $post_id, $logicrays_ai_custom_title, $logicrays_ai_custom_description );

if ( empty( $logicrays_ai_faqs ) ) {
	wp_send_json_error( array( 'message' => __( 'Could not generate FAQs. Please check your API settings.', 'logicrays-ai-faq-builder' ) ) );
}

// Save FAQs
update_post_meta( $post_id, '_ai_generated_faqs', $logicrays_ai_faqs );

// Load the FAQ editor row function
require_once LOGRFAQ_PLUGIN_DIR . 'admin/partials/faq-editor-row.php';

// Generate HTML for all FAQs
$logicrays_ai_html = '';
foreach ( $logicrays_ai_faqs as $logicrays_ai_index => $logicrays_ai_faq ) {
	$logicrays_ai_html .= logrfaq_render_editor_row( (int) $logicrays_ai_index, (array) $logicrays_ai_faq );
}

wp_send_json_success(
	array(
		'html'  => $logicrays_ai_html,
		'count' => count( $logicrays_ai_faqs ),
	)
);
