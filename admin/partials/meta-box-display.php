<?php
/**
 * Meta Box Display Template
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if (!defined('ABSPATH')) {
	exit;
}

wp_nonce_field('logicrays_ai_faq_meta_box', 'logicrays_ai_faq_meta_box_nonce');

$logicrays_ai_faqs = get_post_meta($post->ID, '_ai_generated_faqs', true);
$logicrays_ai_display = get_post_meta($post->ID, '_ai_faq_display', true);

require_once LOGRFAQ_PLUGIN_DIR . 'admin/partials/faq-editor-row.php';
?>

<div id="faq-group-container">
	<div class="faq-group-header">
		<button type="button" id="generate-faqs-btn"
			class="button button-primary"><?php esc_html_e('Generate FAQs with AI', 'logicrays-ai-faq-builder'); ?></button>
		<button type="button" id="group-add-faq-question-btn"
			class="button"><?php esc_html_e('Add Question Manually', 'logicrays-ai-faq-builder'); ?></button>
	</div>

	<div id="faq-questions-list">
		<?php if ($logicrays_ai_faqs && is_array($logicrays_ai_faqs)): ?>
			<?php foreach ($logicrays_ai_faqs as $logicrays_ai_index => $logicrays_ai_faq): ?>
				<?php echo logrfaq_render_editor_row( (int) $logicrays_ai_index, (array) $logicrays_ai_faq ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<div id="faq-questions-template" style="display: none;">
		<?php echo logrfaq_render_editor_row( '{{INDEX}}', array( 'question' => '', 'answer' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>

	<p>
		<label class="ai-faq-toggle-switch">
			<input type="checkbox" name="ai_faq_display" value="1" <?php checked($logicrays_ai_display, 1); ?> />
			<span class="ai-faq-toggle-slider round"></span>
		</label>
		<label for="ai_faq_display"><?php esc_html_e('Show FAQs on frontend', 'logicrays-ai-faq-builder'); ?></label>
	</p>
</div>
<?php
