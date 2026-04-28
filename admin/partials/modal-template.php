<?php
/**
 * AI FAQ Generation Modal Template
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- AI FAQ Generation Modal -->
<div id="ai-faq-modal" class="ai-faq-modal" style="display: none;">
	<div class="ai-faq-modal-content">
		<div class="ai-faq-modal-header">
			<h2><?php esc_html_e( 'Generate FAQs with AI', 'logicrays-ai-faq-builder' ); ?></h2>
			<span class="ai-faq-modal-close">×</span>
		</div>
		<div class="ai-faq-modal-body">
			<form id="ai-faq-form">
				<div class="ai-faq-field">
					<label for="ai-faq-title"><?php esc_html_e( 'Title:', 'logicrays-ai-faq-builder' ); ?></label>
					<input type="text" id="ai-faq-title" name="title" placeholder="<?php esc_attr_e( 'Enter a custom title for FAQ generation', 'logicrays-ai-faq-builder' ); ?>" />
					<p class="description"><?php esc_html_e( 'Leave blank to use the post title', 'logicrays-ai-faq-builder' ); ?></p>
				</div>
				<div class="ai-faq-field">
					<label for="ai-faq-description"><?php esc_html_e( 'Description:', 'logicrays-ai-faq-builder' ); ?></label>
					<textarea id="ai-faq-description" name="description" rows="4" placeholder="<?php esc_attr_e( 'Enter a description or context for better FAQ generation', 'logicrays-ai-faq-builder' ); ?>"></textarea>
					<p class="description"><?php esc_html_e( 'Provide additional context to help AI generate more relevant FAQs', 'logicrays-ai-faq-builder' ); ?></p>
				</div>
				<div id="ai-faq-loading" style="display: none;">
					<p><?php esc_html_e( 'Generating FAQs... Please wait.', 'logicrays-ai-faq-builder' ); ?></p>
					<div class="ai-faq-spinner"></div>
				</div>
				<div id="ai-faq-error" style="display: none;" class="notice notice-error">
					<p></p>
				</div>
			</form>
		</div>
		<div class="ai-faq-modal-footer">
			<button type="button" id="ai-faq-create-btn" class="button button-primary"><?php esc_html_e( 'Create FAQs', 'logicrays-ai-faq-builder' ); ?></button>
			<button type="button" id="ai-faq-cancel-btn" class="button"><?php esc_html_e( 'Cancel', 'logicrays-ai-faq-builder' ); ?></button>
		</div>
	</div>
</div>