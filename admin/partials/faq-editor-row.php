<?php
/**
 * FAQ Editor Row Template
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render FAQ editor row
 *
 * @param int|string $index FAQ index.
 * @param array      $faq   FAQ data.
 * @return string
 */
function logrfaq_render_editor_row( $index, $faq ) {
	$question  = isset( $faq['question'] ) ? $faq['question'] : '';
	$answer    = isset( $faq['answer'] ) ? $faq['answer'] : '';
	$editor_id = 'ai_faq_answer_' . ( is_numeric( $index ) ? (int) $index : $index );

	ob_start();
	?>
	<div class="faq-question-row" data-index="<?php echo esc_attr( $index ); ?>">
		<div class="faq-question-header">
			<h4>
				<?php esc_html_e( 'FAQ', 'logicrays-ai-faq-builder' ); ?>
				<span class="faq-number">
					<?php echo is_numeric( $index ) ? (int) $index + 1 : '{{NUMBER}}'; ?>
				</span>
			</h4>
			<div class="faq-question-actions">
				<button type="button" class="button faq-toggle-btn" title="<?php echo esc_attr__( 'Toggle', 'logicrays-ai-faq-builder' ); ?>">
					<span class="dashicons dashicons-arrow-down-alt2"></span>
				</button>
				<button type="button" class="button faq-remove-btn" title="<?php echo esc_attr__( 'Remove', 'logicrays-ai-faq-builder' ); ?>">
					<span class="dashicons dashicons-trash"></span>
				</button>
			</div>
		</div>
		<div class="faq-question-content" style="display: none;">
			<div class="faq-field">
				<label><?php esc_html_e( 'Question:', 'logicrays-ai-faq-builder' ); ?></label>
				<input
					type="text"
					name="ai_faqs[<?php echo esc_attr( $index ); ?>][question]"
					value="<?php echo esc_attr( $question ); ?>"
					placeholder="<?php echo esc_attr__( 'Enter your question here...', 'logicrays-ai-faq-builder' ); ?>"
					class="widefat"
				/>
				
			</div>
			<div class="faq-field">
				<label><?php esc_html_e( 'Answer:', 'logicrays-ai-faq-builder' ); ?></label>
				<textarea
					id="<?php echo esc_attr( $editor_id ); ?>"
					name="ai_faqs[<?php echo esc_attr( $index ); ?>][answer]"
					class="widefat faq-answer-textarea"
					rows="8"
					data-editor-id="<?php echo esc_attr( $editor_id ); ?>"
				><?php echo esc_textarea( $answer ); ?></textarea>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}