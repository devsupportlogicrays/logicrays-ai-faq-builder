<?php
if (!defined('ABSPATH')) exit;

class LOGRFAQ_Admin_Menu {
    
    public function __construct() {
        // Run after the main settings page is registered so submenu URLs are generated correctly.
        add_action( 'admin_menu', array( $this, 'logrfaq_setup_admin_menus' ), 20 );
    }
    
    public function logrfaq_setup_admin_menus() {
        $this->logrfaq_add_layout_settings_page();
    }

    public function logrfaq_add_layout_settings_page() {
        add_submenu_page(
            'lr-ai-faq-builder-admin',
            __('Layout Settings', 'logicrays-ai-faq-builder'),
            __('Layout Settings', 'logicrays-ai-faq-builder'),
            'manage_options',
            'lr-ai-faq-layout-settings',
            array($this, 'logrfaq_create_settings_page')
        );
    }
    
    public function logrfaq_create_settings_page() {
        // Delegate to layout settings class
        $layout_settings = method_exists( 'LOGRFAQ_Layout_Settings', 'instance' )
			? LOGRFAQ_Layout_Settings::instance()
			: new LOGRFAQ_Layout_Settings();
        $layout_settings->logrfaq_create_settings_page();
    }
}
