<?php
/**
 * Basic Admin Page Display
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap">
	<h1><?php echo esc_html__( 'AI FAQ Builder Settings', 'logicrays-ai-faq-builder' ); ?></h1>

	<?php if ( ! empty( $missing_files ) ) : ?>
		<div class="notice notice-warning">
			<p><strong><?php echo esc_html__( 'Warning:', 'logicrays-ai-faq-builder' ); ?></strong> <?php echo esc_html__( 'Some plugin files are missing. Basic functionality is available.', 'logicrays-ai-faq-builder' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="">
			<?php wp_nonce_field( 'logicrays_ai_faq_basic_admin' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Enable Plugin', 'logicrays-ai-faq-builder' ); ?></th>
				<td>
					<label class="switch">
							<input type="checkbox" name="logicrays_ai_faq_enabled" value="1" <?php checked( $enabled ); ?> />
						<span class="slider round"></span>
					</label>
						<label for="logicrays_ai_faq_enabled"><?php echo esc_html__( 'Enable AI FAQ Builder functionality', 'logicrays-ai-faq-builder' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Auto Generate', 'logicrays-ai-faq-builder' ); ?></th>
				<td>
					<label class="switch">
							<input type="checkbox" name="logicrays_ai_faq_auto_generate" value="1" <?php checked( $auto_generate ); ?> />
						<span class="slider round"></span>
					</label>
						<label for="logicrays_ai_faq_auto_generate"><?php echo esc_html__( 'Automatically generate FAQs for new posts', 'logicrays-ai-faq-builder' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'API Provider', 'logicrays-ai-faq-builder' ); ?></th>
				<td>
						<select name="logicrays_ai_faq_api_provider">
						<option value="openai" <?php selected( $api_provider, 'openai' ); ?>><?php echo esc_html__( 'OpenAI', 'logicrays-ai-faq-builder' ); ?></option>
						<option value="google" <?php selected( $api_provider, 'google' ); ?>><?php echo esc_html__( 'Google', 'logicrays-ai-faq-builder' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'API Key', 'logicrays-ai-faq-builder' ); ?></th>
				<td>
						<input type="password" name="logicrays_ai_faq_api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" />
					<p class="description"><?php echo esc_html__( 'Enter your AI provider API key', 'logicrays-ai-faq-builder' ); ?></p>
				</td>
			</tr>
		</table>
		<?php submit_button(); ?>
	</form>

	<div class="card">
		<h2><?php echo esc_html__( 'Usage', 'logicrays-ai-faq-builder' ); ?></h2>
		<p><?php echo wp_kses( __( 'Use shortcode: <code>[logicrays_ai_faq_builder]</code> for individual posts', 'logicrays-ai-faq-builder' ), array( 'code' => array() ) ); ?></p>
		<p><?php echo wp_kses( __( 'Use shortcode: <code>[logicrays_aifaq_group id="123"]</code> for FAQ Groups', 'logicrays-ai-faq-builder' ), array( 'code' => array() ) ); ?></p>
		<p><?php echo wp_kses( __( 'Or in templates: <code>&lt;?php echo do_shortcode(\'[logicrays_aifaq_group id="123"]\'); ?&gt;</code>', 'logicrays-ai-faq-builder' ), array( 'code' => array() ) ); ?></p>

		<h3><?php echo esc_html__( 'Features', 'logicrays-ai-faq-builder' ); ?></h3>
		<ul>
			<li><?php echo esc_html__( 'AI-powered FAQ generation', 'logicrays-ai-faq-builder' ); ?></li>
			<li><?php echo esc_html__( 'FAQ Groups with repeater fields', 'logicrays-ai-faq-builder' ); ?></li>
			<li><?php echo esc_html__( 'Manual FAQ editing', 'logicrays-ai-faq-builder' ); ?></li>
			<li><?php echo esc_html__( 'Accordion-style display', 'logicrays-ai-faq-builder' ); ?></li>
			<li><?php echo esc_html__( 'Shortcode generation', 'logicrays-ai-faq-builder' ); ?></li>
		</ul>
	</div>
</div>
