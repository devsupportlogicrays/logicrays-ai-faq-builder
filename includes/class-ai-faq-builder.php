<?php
/**
 * Main plugin class
 *
 * @package Logicrays_AI_FAQ_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LOGRFAQ_Builder {

	private $missing_files = array();
	private $options       = array();

	public function __construct() {
		$this->logrfaq_load_options();
		
		add_action( 'init', array( $this, 'logrfaq_init_page' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'logrfaq_admin_css_scripts' ) );
		add_action( 'admin_footer', array( $this, 'logrfaq_render_modal_html' ) );
		add_action( 'admin_notices', array( $this, 'logrfaq_admin_notices' ) );

		// Initialize admin menu
		if ( is_admin() ) {
			new LOGRFAQ_Admin_Menu();
		}
	}

	public static function uninstall() {
		delete_option( 'logicrays_ai_faq_builder_options' );
		delete_option( 'logrfaq_builder_options' ); // Legacy option key.
		delete_option( 'logrfaq_layout_options' );
		delete_post_meta_by_key( '_ai_generated_faqs' );
		delete_post_meta_by_key( '_ai_faq_display' );
		delete_post_meta_by_key( '_faq_group_questions' );
	}

	private function logrfaq_load_options() {
		$this->options = self::get_options();
	}

	public function logrfaq_on_options_update( $old_value, $new_value ) {
		$this->logrfaq_load_options();
	}

	public function get_option( $key, $default = '' ) {
		return isset( $this->options[ $key ] ) ? $this->options[ $key ] : $default;
	}

	public function logrfaq_render_modal_html() {
		require_once LOGRFAQ_PLUGIN_DIR . 'admin/partials/modal-template.php';
	}

	public function logrfaq_init_page() {
		$this->logrfaq_include_files();
		$this->logrfaq_init_hooks();
	}

		public function logrfaq_admin_css_scripts() {
			global $post_type;

			$css_path = LOGRFAQ_PLUGIN_DIR . 'assets/css/admin.css';
			$css_url  = LOGRFAQ_PLUGIN_URL . 'assets/css/admin.css';
		
			if ( file_exists( $css_path ) ) {
				wp_enqueue_style( 'logicrays-ai-faq-admin-style', $css_url, array(), LOGRFAQ_VERSION );
			}
		}

	private function logrfaq_include_files() {
		$files = array(
			'includes/ai-generator.php' => true,
			'includes/faq-render.php'   => true,
		);

		foreach ( $files as $file => $required ) {
			$file_path = LOGRFAQ_PLUGIN_DIR . $file;

			if ( file_exists( $file_path ) && is_readable( $file_path ) ) {
				require_once $file_path;
			} else {
				if ( $required ) {
					$this->missing_files[] = $file;
				}
			}
		}

		if ( is_admin() ) {
			$admin_file = LOGRFAQ_PLUGIN_DIR . 'admin/settings-page.php';
			if ( file_exists( $admin_file ) && is_readable( $admin_file ) ) {
				require_once $admin_file;
			} else {
				$this->logrfaq_create_basic_admin();
			}
		}
	}

	private function logrfaq_init_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'logrfaq_enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'logrfaq_enqueue_admin_assets' ) );

		add_action( 'add_meta_boxes', array( $this, 'logrfaq_add_faq_meta_box' ) );
		add_action( 'save_post', array( $this, 'logrfaq_save_faq_meta_box' ) );

		add_action( 'save_post', array( $this, 'logrfaq_auto_generate_faqs' ), 20 );
		add_action( 'woocommerce_process_product_meta', array( $this, 'logrfaq_auto_generate_faqs' ), 20 );
		add_action( 'publish_page', array( $this, 'logrfaq_auto_generate_faqs' ), 20 );

			add_action( 'wp_ajax_logrfaq_generate_faqs', array( $this, 'logrfaq_handle_generate_faqs_ajax' ) );
	}

	private function logrfaq_create_basic_admin() {
		require_once LOGRFAQ_PLUGIN_DIR . 'admin/partials/basic-admin-page.php';
	}

	public function basic_admin_page() {
		require LOGRFAQ_PLUGIN_DIR . 'admin/partials/basic-admin-page-display.php';
	}

	public function logrfaq_enqueue_frontend_assets() {
		if ( ! $this->logrfaq_should_enqueue_frontend() ) {
			return;
		}

		// Centralized enqueue used by both shortcodes and automatic renders.
		if ( function_exists( 'logrfaq_enqueue_public_assets' ) ) {
			logrfaq_enqueue_public_assets();
			return;
		}

		// Fallback: enqueue only the accordion script.
		$js_disk = LOGRFAQ_PLUGIN_DIR . 'assets/js/faq-toggle.js';
		$js_url  = LOGRFAQ_PLUGIN_URL . 'assets/js/faq-toggle.js';

		if ( file_exists( $js_disk ) ) {
			wp_enqueue_script( 'logicrays-ai-faq-toggle', $js_url, array( 'jquery' ), LOGRFAQ_VERSION, true );
		}
	}

	private function logrfaq_should_enqueue_frontend() {
		if ( function_exists( 'logrfaq_should_enqueue_public_assets' ) ) {
			return (bool) logrfaq_should_enqueue_public_assets();
		}

		return false;
	}

		public function logrfaq_enqueue_admin_assets( $hook ) {
			if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
				$screen = get_current_screen();
				if ( ! $screen ) {
					return;
				}

				$post_types = get_option( 'LOGRFAQ_Post_Types', array( 'post', 'page', 'product' ) );
				if ( ! in_array( $screen->post_type, $post_types, true ) ) {
					return;
				}

				wp_enqueue_style( 'logicrays-ai-faq-groups-admin', LOGRFAQ_PLUGIN_URL . 'assets/css/faq-groups-admin.css', array(), LOGRFAQ_VERSION );
				wp_enqueue_script( 'jquery' );
				wp_enqueue_editor();
				wp_enqueue_media();

				$post_id  = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen context.
				$post     = $post_id ? get_post( $post_id ) : null;
				$faqs     = $post_id ? get_post_meta( $post_id, '_ai_generated_faqs', true ) : array();
				$faq_count = is_array( $faqs ) ? count( $faqs ) : 0;

			wp_enqueue_script(
				'logicrays-aifaq-meta-box',
				LOGRFAQ_PLUGIN_URL . 'assets/js/meta-box-script.js',
				array( 'jquery' ),
				LOGRFAQ_VERSION,
				true
			);

			wp_localize_script(
				'logicrays-aifaq-meta-box',
					'logicraysaifaqMetaBox',
					array(
						'postId'       => $post_id,
						'faqCount'     => $faq_count,
						'nonce'        => wp_create_nonce( 'logrfaq_generate_faqs_nonce' ),
						'postTitle'    => $post ? $post->post_title : '',
						'postContent'  => $post ? wp_strip_all_tags( $post->post_content ) : '',
						'i18n'         => array(
							'confirmRemove'   => esc_html__( 'Are you sure you want to remove this FAQ?', 'logicrays-ai-faq-builder' ),
						'faqsGenerated'   => esc_html__( 'FAQs generated successfully.', 'logicrays-ai-faq-builder' ),
						'errorOccurred'   => esc_html__( 'An error occurred. Please try again.', 'logicrays-ai-faq-builder' ),
						'unexpectedError' => esc_html__( 'An unexpected error occurred.', 'logicrays-ai-faq-builder' ),
					),
				)
			);
		}
	}

	public function logrfaq_add_faq_meta_box() {
		if ( ! get_option( 'logicrays_ai_faq_enabled', true ) ) {
			return;
		}
		
		$post_types = get_option( 'LOGRFAQ_Post_Types', array( 'post', 'page', 'product' ) );
		
		foreach ( $post_types as $post_type ) {
			add_meta_box(
					'logicrays_ai_faq_meta_box',
				esc_html__( 'AI Generated FAQs', 'logicrays-ai-faq-builder' ),
				array( $this, 'logrfaq_meta_box_callback' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	public function logrfaq_meta_box_callback( $post ) {
		require LOGRFAQ_PLUGIN_DIR . 'admin/partials/meta-box-display.php';
	}

	public function logrfaq_save_faq_meta_box( $post_id ) {
			if ( ! isset( $_POST['logicrays_ai_faq_meta_box_nonce'] ) ||
				! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['logicrays_ai_faq_meta_box_nonce'] ) ), 'logicrays_ai_faq_meta_box' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$faqs     = array();
		$raw_faqs = array();

		if ( isset( $_POST['ai_faqs'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per-field below.
			$raw_faqs = wp_unslash( $_POST['ai_faqs'] );
		}

		if ( is_array( $raw_faqs ) ) {

			foreach ( $raw_faqs as $faq ) {
				$faq = (array) $faq;

				$question = isset( $faq['question'] )
					? sanitize_text_field( $faq['question'] )
					: '';

				$answer = isset( $faq['answer'] )
					? wp_kses_post( $faq['answer'] )
					: '';

				if ( '' !== $question && '' !== $answer ) {
					$faqs[] = array(
						'question' => $question,
						'answer'   => $answer,
					);
				}
			}
		}

		if ( ! empty( $faqs ) ) {
			update_post_meta( $post_id, '_ai_generated_faqs', $faqs );
		} else {
			delete_post_meta( $post_id, '_ai_generated_faqs' );
		}



		$display = isset( $_POST['ai_faq_display'] ) ? 1 : 0;
		update_post_meta( $post_id, '_ai_faq_display', $display );
	}

	public function logrfaq_auto_generate_faqs( $post_id ) {
		$options = self::get_options();

		$post_type       = get_post_type( $post_id );
		$should_generate = false;

		if ( 'product' === $post_type && ! empty( $options['auto_generate_products'] ) ) {
			$should_generate = true;
		} elseif ( 'post' === $post_type && ! empty( $options['auto_generate_posts'] ) ) {
			$should_generate = true;
		} elseif ( 'page' === $post_type && ! empty( $options['auto_generate_pages'] ) ) {
			$should_generate = true;
		}

		if ( ! $should_generate ) {
			return;
		}

		$existing_faqs = get_post_meta( $post_id, '_ai_generated_faqs', true );
		if ( ! empty( $existing_faqs ) ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}

		$created     = strtotime( $post->post_date );
		$modified    = strtotime( $post->post_modified );
		$is_new_post = ( $modified - $created ) < 60;

		if ( ! $is_new_post ) {
			return;
		}

		if ( class_exists( 'LOGRFAQ_Generator' ) ) {
			try {
				$ai_generator = new LOGRFAQ_Generator();

				if ( method_exists( $ai_generator, 'set_options' ) ) {
					$ai_generator->set_options( $options );
				}

				$faqs = $ai_generator->logrfaq_generate_faqs_for_post( $post_id );

				if ( ! empty( $faqs ) ) {
					update_post_meta( $post_id, '_ai_generated_faqs', $faqs );
					update_post_meta( $post_id, '_ai_faq_display', 1 );
				}
			} catch ( Exception $e ) {
				// Silent catch
			}
		}
	}

	public function shortcode_handler( $atts ) {
		if ( ! get_option( 'logicrays_ai_faq_enabled', true ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'id'    => get_the_ID(),
				'style' => '',
			),
			$atts,
			'logicrays_ai_faq_builder'
		);

		$post_id = (int) $atts['id'];
		$faqs    = get_post_meta( $post_id, '_ai_generated_faqs', true );

		if ( empty( $faqs ) || ! is_array( $faqs ) ) {
			return '<div class="ai-faq-placeholder"><p><em>' . esc_html__( 'No FAQs available. Generate FAQs in the post editor.', 'logicrays-ai-faq-builder' ) . '</em></p></div>';
		}

		$style = $atts['style'];
		if ( empty( $style ) ) {
			$style = function_exists( 'logrfaq_get_option' ) ? logrfaq_get_option( 'faq_style', 'accordion' ) : 'accordion';
		}

				if ( class_exists( 'LOGRFAQ_Renderer' ) ) {
					$renderer = new LOGRFAQ_Renderer();
					$layout_options = function_exists( 'logrfaq_get_layout_options' ) ? logrfaq_get_layout_options() : array();
					return logrfaq_sanitize_html(
						$renderer->logrfaq_render_faqs( $faqs, $style, is_array( $layout_options ) ? $layout_options : array() )
					);
				}

		return '';
	}

	public function logrfaq_handle_generate_faqs_ajax() {
		require LOGRFAQ_PLUGIN_DIR . 'admin/ajax/generate-faqs.php';
	}

	public function logrfaq_admin_notices() {
		if ( ! empty( $this->missing_files ) && current_user_can( 'manage_options' ) ) {
			$escaped = array_map( 'esc_html', $this->missing_files );
			?>
			<div class="notice notice-warning">
				<p><strong><?php echo esc_html__( 'AI FAQ Builder:', 'logicrays-ai-faq-builder' ); ?></strong> <?php echo esc_html__( 'Some plugin files are missing. The plugin will work with basic functionality.', 'logicrays-ai-faq-builder' ); ?></p>
				<p><?php echo wp_kses_post( '<code>' . implode( '</code>, <code>', $escaped ) . '</code>' ); ?></p>
			</div>
			<?php
		}
	}

	public function logrfaq_activate() {
		if ( version_compare( get_bloginfo( 'version' ), '6.5', '<' ) ) {
			add_action( 'admin_notices', array( $this, 'logrfaq_version_requirements_notice' ) );
			deactivate_plugins( plugin_basename( LOGRFAQ_PLUGIN_FILE ) );
			return;
		}

		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			add_action( 'admin_notices', array( $this, 'logrfaq_version_requirements_notice' ) );
			deactivate_plugins( plugin_basename( LOGRFAQ_PLUGIN_FILE ) );
			return;
		}

			add_option( 'logicrays_ai_faq_enabled', true );
			add_option( 'logicrays_ai_faq_auto_generate', false );
			add_option( 'LOGRFAQ_Post_Types', array( 'post', 'page', 'product' ) );
			add_option( 'logicrays_ai_faq_api_provider', 'openai' );

		$directories = array(
			LOGRFAQ_PLUGIN_DIR . 'admin/',
			LOGRFAQ_PLUGIN_DIR . 'includes/',
			LOGRFAQ_PLUGIN_DIR . 'assets/',
			LOGRFAQ_PLUGIN_DIR . 'assets/css/',
			LOGRFAQ_PLUGIN_DIR . 'assets/js/',
		);

		foreach ( $directories as $dir ) {
			if ( ! file_exists( $dir ) ) {
				wp_mkdir_p( $dir );
			}
		}

		flush_rewrite_rules();
	}

	public function logrfaq_version_requirements_notice() {
		?>
		<div class="notice notice-error is-dismissible">
			<p>
				<strong><?php echo esc_html__( 'AI FAQ Builder Error:', 'logicrays-ai-faq-builder' ); ?></strong>
				<?php
				if ( version_compare( get_bloginfo( 'version' ), '6.5', '<' ) ) {
					printf(
						'%s',
						sprintf(
							/* translators: %s: Current installed WordPress version */
							esc_html__( 'This plugin requires WordPress version 6.5 or higher. Your current version is %s. Please update WordPress to activate the plugin.', 'logicrays-ai-faq-builder' ),
							esc_html( get_bloginfo( 'version' ) )
						)
					);
				} elseif ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
					printf(
						'%s',
						sprintf(
							/* translators: %s: Current installed PHP version */
							esc_html__( 'This plugin requires PHP version 7.4 or higher. Your current version is %s. Please update PHP to activate the plugin.', 'logicrays-ai-faq-builder' ),
							esc_html( PHP_VERSION )
						)
					);
				}
				?>
			</p>
		</div>
		<?php
	}

	public function logrfaq_deactivate() {
		wp_clear_scheduled_hook( 'ai_faq_cleanup' );
		wp_clear_scheduled_hook( 'logrfaq_ai_faq_cleanup' );
	}

	public static function get_options() {
		$defaults = array(
			'api_provider'           => 'openai',
			'api_key'                => '',
			'model'                  => 'gpt-3.5-turbo',
			'faq_count'              => 5,
			'faq_style'              => 'accordion',
			'auto_generate_products' => 0,
			'auto_generate_posts'    => 0,
			'auto_generate_pages'    => 0,
		);

		$options = get_option( 'logicrays_ai_faq_builder_options', array() );
		if ( empty( $options ) ) {
			// Back-compat for older versions.
			$options = get_option( 'logrfaq_builder_options', array() );
		}

		return wp_parse_args( is_array( $options ) ? $options : array(), $defaults );
	}
}
