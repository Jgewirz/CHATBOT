<?php

class WP_Order_Chatbot_Admin {
    
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    public function register_settings() {
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_enabled');
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_ai_provider');
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_api_key');
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_model');
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_session_timeout');
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_widget_position');
        register_setting('wp_order_chatbot_settings', 'wp_order_chatbot_greeting_message');
    }
    
    public function display_admin_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
        }
        
        $current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
        ?>
        <div class="wrap">
            <h1>Order Chatbot Settings</h1>
            
            <nav class="nav-tab-wrapper">
                <a href="?page=wp-order-chatbot&tab=general" class="nav-tab <?php echo $current_tab === 'general' ? 'nav-tab-active' : ''; ?>">General</a>
                <a href="?page=wp-order-chatbot&tab=ai" class="nav-tab <?php echo $current_tab === 'ai' ? 'nav-tab-active' : ''; ?>">AI Configuration</a>
                <a href="?page=wp-order-chatbot&tab=appearance" class="nav-tab <?php echo $current_tab === 'appearance' ? 'nav-tab-active' : ''; ?>">Appearance</a>
                <a href="?page=wp-order-chatbot&tab=analytics" class="nav-tab <?php echo $current_tab === 'analytics' ? 'nav-tab-active' : ''; ?>">Analytics</a>
            </nav>
            
            <form method="post" action="">
                <?php wp_nonce_field('wp_order_chatbot_settings', 'wp_order_chatbot_nonce'); ?>
                
                <?php
                switch ($current_tab) {
                    case 'general':
                        $this->display_general_settings();
                        break;
                    case 'ai':
                        $this->display_ai_settings();
                        break;
                    case 'appearance':
                        $this->display_appearance_settings();
                        break;
                    case 'analytics':
                        $this->display_analytics();
                        break;
                }
                ?>
                
                <?php if ($current_tab !== 'analytics'): ?>
                    <?php submit_button(); ?>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }
    
    private function display_general_settings() {
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">Enable Chatbot</th>
                <td>
                    <label>
                        <input type="checkbox" name="wp_order_chatbot_enabled" value="1" 
                               <?php checked(get_option('wp_order_chatbot_enabled', true)); ?> />
                        Enable the chatbot widget on your website
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row">Session Timeout</th>
                <td>
                    <input type="number" name="wp_order_chatbot_session_timeout" 
                           value="<?php echo esc_attr(get_option('wp_order_chatbot_session_timeout', 1800)); ?>" min="300" max="7200" />
                    <p class="description">Session timeout in seconds (5 minutes to 2 hours)</p>
                </td>
            </tr>
            <tr>
                <th scope="row">Greeting Message</th>
                <td>
                    <textarea name="wp_order_chatbot_greeting_message" rows="3" cols="50"><?php 
                        echo esc_textarea(get_option('wp_order_chatbot_greeting_message', 'Hello! How can I help you with your order today?')); 
                    ?></textarea>
                    <p class="description">Initial message shown when chat opens</p>
                </td>
            </tr>
        </table>
        <?php
    }
    
    private function display_ai_settings() {
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">AI Provider</th>
                <td>
                    <select name="wp_order_chatbot_ai_provider">
                        <option value="openai" <?php selected(get_option('wp_order_chatbot_ai_provider', 'openai'), 'openai'); ?>>OpenAI</option>
                        <option value="anthropic" <?php selected(get_option('wp_order_chatbot_ai_provider'), 'anthropic'); ?>>Anthropic (Claude)</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">API Key</th>
                <td>
                    <input type="password" name="wp_order_chatbot_api_key" 
                           value="<?php echo esc_attr(get_option('wp_order_chatbot_api_key')); ?>" 
                           class="regular-text" />
                    <p class="description">Your AI provider API key</p>
                </td>
            </tr>
            <tr>
                <th scope="row">AI Model</th>
                <td>
                    <select name="wp_order_chatbot_model">
                        <option value="gpt-3.5-turbo" <?php selected(get_option('wp_order_chatbot_model', 'gpt-3.5-turbo'), 'gpt-3.5-turbo'); ?>>GPT-3.5 Turbo</option>
                        <option value="gpt-4" <?php selected(get_option('wp_order_chatbot_model'), 'gpt-4'); ?>>GPT-4</option>
                        <option value="gpt-4-turbo" <?php selected(get_option('wp_order_chatbot_model'), 'gpt-4-turbo'); ?>>GPT-4 Turbo</option>
                    </select>
                </td>
            </tr>
        </table>
        
        <div class="chatbot-test-section">
            <h3>Test AI Connection</h3>
            <button type="button" id="test-ai-connection" class="button">Test Connection</button>
            <div id="ai-test-result"></div>
        </div>
        <?php
    }
    
    private function display_appearance_settings() {
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">Widget Position</th>
                <td>
                    <select name="wp_order_chatbot_widget_position">
                        <option value="bottom-right" <?php selected(get_option('wp_order_chatbot_widget_position', 'bottom-right'), 'bottom-right'); ?>>Bottom Right</option>
                        <option value="bottom-left" <?php selected(get_option('wp_order_chatbot_widget_position'), 'bottom-left'); ?>>Bottom Left</option>
                        <option value="top-right" <?php selected(get_option('wp_order_chatbot_widget_position'), 'top-right'); ?>>Top Right</option>
                        <option value="top-left" <?php selected(get_option('wp_order_chatbot_widget_position'), 'top-left'); ?>>Top Left</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">Primary Color</th>
                <td>
                    <input type="color" name="wp_order_chatbot_primary_color" 
                           value="<?php echo esc_attr(get_option('wp_order_chatbot_primary_color', '#0073aa')); ?>" />
                </td>
            </tr>
            <tr>
                <th scope="row">Widget Icon</th>
                <td>
                    <select name="wp_order_chatbot_icon">
                        <option value="chat" <?php selected(get_option('wp_order_chatbot_icon', 'chat'), 'chat'); ?>>Chat Bubble</option>
                        <option value="support" <?php selected(get_option('wp_order_chatbot_icon'), 'support'); ?>>Support</option>
                        <option value="help" <?php selected(get_option('wp_order_chatbot_icon'), 'help'); ?>>Help</option>
                    </select>
                </td>
            </tr>
        </table>
        
        <div class="chatbot-preview">
            <h3>Widget Preview</h3>
            <div id="chatbot-widget-preview">
                <!-- Preview will be loaded here -->
            </div>
        </div>
        <?php
    }
    
    private function display_analytics() {
        global $wpdb;
        
        // Get analytics data
        $total_sessions = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}chatbot_sessions");
        $total_messages = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}chatbot_memory");
        $active_sessions = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}chatbot_sessions WHERE expires_at > NOW()");
        
        // Get message stats by day (last 30 days)
        $daily_stats = $wpdb->get_results("
            SELECT DATE(timestamp) as date, COUNT(*) as message_count 
            FROM {$wpdb->prefix}chatbot_memory 
            WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(timestamp)
            ORDER BY date DESC
        ");
        
        // Get top intents
        $top_intents = $wpdb->get_results("
            SELECT intent, COUNT(*) as count 
            FROM {$wpdb->prefix}chatbot_memory 
            WHERE intent != '' AND timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY intent 
            ORDER BY count DESC 
            LIMIT 10
        ");
        
        ?>
        <div class="chatbot-analytics">
            <div class="analytics-summary">
                <div class="stat-box">
                    <h3>Total Sessions</h3>
                    <div class="stat-number"><?php echo number_format($total_sessions); ?></div>
                </div>
                <div class="stat-box">
                    <h3>Total Messages</h3>
                    <div class="stat-number"><?php echo number_format($total_messages); ?></div>
                </div>
                <div class="stat-box">
                    <h3>Active Sessions</h3>
                    <div class="stat-number"><?php echo number_format($active_sessions); ?></div>
                </div>
            </div>
            
            <div class="analytics-charts">
                <div class="chart-section">
                    <h3>Daily Message Volume (Last 30 Days)</h3>
                    <canvas id="daily-messages-chart"></canvas>
                </div>
                
                <div class="chart-section">
                    <h3>Top User Intents</h3>
                    <div class="intents-list">
                        <?php foreach ($top_intents as $intent): ?>
                            <div class="intent-item">
                                <span class="intent-name"><?php echo esc_html(ucwords(str_replace('_', ' ', $intent->intent))); ?></span>
                                <span class="intent-count"><?php echo number_format($intent->count); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="analytics-actions">
                <button type="button" id="export-analytics" class="button">Export Data</button>
                <button type="button" id="clear-old-data" class="button button-secondary">Clear Old Data</button>
            </div>
        </div>
        
        <script>
        // Pass data to JavaScript for charts
        window.chatbotAnalytics = {
            dailyStats: <?php echo json_encode($daily_stats); ?>,
            topIntents: <?php echo json_encode($top_intents); ?>
        };
        </script>
        <?php
    }
    
    private function save_settings() {
        if (!wp_verify_nonce($_POST['wp_order_chatbot_nonce'], 'wp_order_chatbot_settings')) {
            wp_die('Security check failed');
        }
        
        $settings = array(
            'wp_order_chatbot_enabled',
            'wp_order_chatbot_ai_provider',
            'wp_order_chatbot_api_key',
            'wp_order_chatbot_model',
            'wp_order_chatbot_session_timeout',
            'wp_order_chatbot_widget_position',
            'wp_order_chatbot_greeting_message',
            'wp_order_chatbot_primary_color',
            'wp_order_chatbot_icon'
        );
        
        foreach ($settings as $setting) {
            if (isset($_POST[$setting])) {
                update_option($setting, sanitize_text_field($_POST[$setting]));
            }
        }
        
        echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
    }
}