<?php
/**
 * Plugin Name: WP Order Chatbot
 * Plugin URI: https://example.com/wp-order-chatbot
 * Description: AI-powered chatbot with memory for handling complex order queries on WordPress/WooCommerce sites.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Requires at least: 5.0
 * Tested up to: 6.4
 * WC requires at least: 4.0
 * WC tested up to: 8.5
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WP_ORDER_CHATBOT_VERSION', '1.0.0');
define('WP_ORDER_CHATBOT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WP_ORDER_CHATBOT_PLUGIN_URL', plugin_dir_url(__FILE__));

// Main plugin class
class WP_Order_Chatbot {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        // Load dependencies
        $this->load_dependencies();
        
        // Initialize components
        $this->init_hooks();
        
        // Check WooCommerce dependency
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
    }
    
    private function load_dependencies() {
        require_once WP_ORDER_CHATBOT_PLUGIN_DIR . 'includes/class-memory-manager.php';
        require_once WP_ORDER_CHATBOT_PLUGIN_DIR . 'includes/class-order-context.php';
        require_once WP_ORDER_CHATBOT_PLUGIN_DIR . 'includes/class-chatbot-api.php';
        require_once WP_ORDER_CHATBOT_PLUGIN_DIR . 'includes/class-admin.php';
    }
    
    private function init_hooks() {
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // REST API endpoints
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        
        // Add chatbot to frontend
        add_action('wp_footer', array($this, 'add_chatbot_widget'));
        
        // Admin menu
        add_action('admin_menu', array($this, 'admin_menu'));
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script(
            'wp-order-chatbot-frontend',
            WP_ORDER_CHATBOT_PLUGIN_URL . 'assets/js/chatbot-frontend.js',
            array('jquery'),
            WP_ORDER_CHATBOT_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wp-order-chatbot-frontend',
            WP_ORDER_CHATBOT_PLUGIN_URL . 'assets/css/chatbot-frontend.css',
            array(),
            WP_ORDER_CHATBOT_VERSION
        );
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('wp-order-chatbot-frontend', 'wpOrderChatbot', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => rest_url('wp-order-chatbot/v1/'),
            'nonce' => wp_create_nonce('wp_order_chatbot_nonce'),
            'sessionId' => $this->generate_session_id()
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'wp-order-chatbot') === false) {
            return;
        }
        
        wp_enqueue_script(
            'wp-order-chatbot-admin',
            WP_ORDER_CHATBOT_PLUGIN_URL . 'assets/js/chatbot-admin.js',
            array('jquery'),
            WP_ORDER_CHATBOT_VERSION,
            true
        );
        
        wp_enqueue_style(
            'wp-order-chatbot-admin',
            WP_ORDER_CHATBOT_PLUGIN_URL . 'assets/css/chatbot-admin.css',
            array(),
            WP_ORDER_CHATBOT_VERSION
        );
    }
    
    public function register_rest_routes() {
        $chatbot_api = new WP_Order_Chatbot_API();
        $chatbot_api->register_routes();
    }
    
    public function add_chatbot_widget() {
        if (get_option('wp_order_chatbot_enabled', true)) {
            include WP_ORDER_CHATBOT_PLUGIN_DIR . 'templates/chatbot-widget.php';
        }
    }
    
    public function admin_menu() {
        add_menu_page(
            'Order Chatbot',
            'Order Chatbot',
            'manage_options',
            'wp-order-chatbot',
            array($this, 'admin_page'),
            'dashicons-format-chat',
            30
        );
    }
    
    public function admin_page() {
        $admin = new WP_Order_Chatbot_Admin();
        $admin->display_admin_page();
    }
    
    public function activate() {
        $this->create_tables();
        $this->set_default_options();
    }
    
    public function deactivate() {
        // Clean up if needed
    }
    
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Sessions table
        $sessions_table = $wpdb->prefix . 'chatbot_sessions';
        $sessions_sql = "CREATE TABLE $sessions_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            session_id varchar(255) NOT NULL,
            user_id int(11) DEFAULT NULL,
            created_at timestamp DEFAULT CURRENT_TIMESTAMP,
            expires_at timestamp DEFAULT NULL,
            conversation_data longtext,
            current_intent varchar(100),
            order_context longtext,
            PRIMARY KEY (id),
            UNIQUE KEY session_id (session_id),
            KEY user_id (user_id),
            KEY expires_at (expires_at)
        ) $charset_collate;";
        
        // Memory table
        $memory_table = $wpdb->prefix . 'chatbot_memory';
        $memory_sql = "CREATE TABLE $memory_table (
            id int(11) NOT NULL AUTO_INCREMENT,
            session_id varchar(255) NOT NULL,
            message_type enum('user','bot') NOT NULL,
            message longtext NOT NULL,
            intent varchar(100),
            entities longtext,
            timestamp timestamp DEFAULT CURRENT_TIMESTAMP,
            order_data longtext,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY timestamp (timestamp)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sessions_sql);
        dbDelta($memory_sql);
    }
    
    private function set_default_options() {
        add_option('wp_order_chatbot_enabled', true);
        add_option('wp_order_chatbot_ai_provider', 'openai');
        add_option('wp_order_chatbot_api_key', '');
        add_option('wp_order_chatbot_model', 'gpt-3.5-turbo');
        add_option('wp_order_chatbot_session_timeout', 1800); // 30 minutes
    }
    
    private function generate_session_id() {
        return 'chatbot_' . uniqid() . '_' . time();
    }
    
    public function woocommerce_missing_notice() {
        echo '<div class="notice notice-error"><p>';
        echo __('WP Order Chatbot requires WooCommerce to be installed and activated.', 'wp-order-chatbot');
        echo '</p></div>';
    }
}

// Initialize the plugin
new WP_Order_Chatbot();