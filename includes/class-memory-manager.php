<?php

class WP_Order_Chatbot_Memory_Manager {
    
    private $session_id;
    private $user_id;
    private $session_timeout;
    
    public function __construct($session_id = null) {
        $this->session_id = $session_id;
        $this->user_id = get_current_user_id();
        $this->session_timeout = get_option('wp_order_chatbot_session_timeout', 1800);
        
        if (!$this->session_id) {
            $this->session_id = $this->create_session();
        }
    }
    
    /**
     * Create a new chat session
     */
    public function create_session() {
        global $wpdb;
        
        $session_id = 'chatbot_' . uniqid() . '_' . time();
        $expires_at = date('Y-m-d H:i:s', time() + $this->session_timeout);
        
        $wpdb->insert(
            $wpdb->prefix . 'chatbot_sessions',
            array(
                'session_id' => $session_id,
                'user_id' => $this->user_id,
                'expires_at' => $expires_at,
                'conversation_data' => json_encode(array()),
                'current_intent' => '',
                'order_context' => json_encode(array())
            ),
            array('%s', '%d', '%s', '%s', '%s', '%s')
        );
        
        return $session_id;
    }
    
    /**
     * Store a message in memory
     */
    public function store_message($message, $type = 'user', $intent = '', $entities = array(), $order_data = array()) {
        global $wpdb;
        
        // Clean expired sessions before storing
        $this->clean_expired_sessions();
        
        // Store in memory table
        $wpdb->insert(
            $wpdb->prefix . 'chatbot_memory',
            array(
                'session_id' => $this->session_id,
                'message_type' => $type,
                'message' => $message,
                'intent' => $intent,
                'entities' => json_encode($entities),
                'order_data' => json_encode($order_data)
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        // Update session data
        $this->update_session_context($intent, $order_data);
        
        return $wpdb->insert_id;
    }
    
    /**
     * Retrieve conversation history
     */
    public function get_conversation_history($limit = 20) {
        global $wpdb;
        
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}chatbot_memory 
                WHERE session_id = %s 
                ORDER BY timestamp DESC 
                LIMIT %d",
                $this->session_id,
                $limit
            )
        );
        
        return array_reverse($results);
    }
    
    /**
     * Get current session context
     */
    public function get_session_context() {
        global $wpdb;
        
        $session = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}chatbot_sessions WHERE session_id = %s",
                $this->session_id
            )
        );
        
        if ($session) {
            return array(
                'intent' => $session->current_intent,
                'order_context' => json_decode($session->order_context, true),
                'conversation_data' => json_decode($session->conversation_data, true)
            );
        }
        
        return array();
    }
    
    /**
     * Update session context
     */
    private function update_session_context($intent, $order_data) {
        global $wpdb;
        
        $current_context = $this->get_session_context();
        
        // Update order context if new order data is provided
        if (!empty($order_data)) {
            $order_context = $current_context['order_context'] ?? array();
            $order_context = array_merge($order_context, $order_data);
        } else {
            $order_context = $current_context['order_context'] ?? array();
        }
        
        // Update conversation data
        $conversation_data = $current_context['conversation_data'] ?? array();
        $conversation_data['last_intent'] = $intent;
        $conversation_data['updated_at'] = current_time('mysql');
        
        // Extend session expiry
        $expires_at = date('Y-m-d H:i:s', time() + $this->session_timeout);
        
        $wpdb->update(
            $wpdb->prefix . 'chatbot_sessions',
            array(
                'current_intent' => $intent,
                'order_context' => json_encode($order_context),
                'conversation_data' => json_encode($conversation_data),
                'expires_at' => $expires_at
            ),
            array('session_id' => $this->session_id),
            array('%s', '%s', '%s', '%s'),
            array('%s')
        );
    }
    
    /**
     * Get contextual information for AI processing
     */
    public function get_context_for_ai() {
        $history = $this->get_conversation_history(10);
        $context = $this->get_session_context();
        
        $ai_context = array(
            'conversation_history' => array(),
            'current_intent' => $context['intent'] ?? '',
            'order_context' => $context['order_context'] ?? array(),
            'user_id' => $this->user_id
        );
        
        // Format conversation history for AI
        foreach ($history as $message) {
            $ai_context['conversation_history'][] = array(
                'role' => $message->message_type === 'user' ? 'user' : 'assistant',
                'content' => $message->message,
                'intent' => $message->intent,
                'entities' => json_decode($message->entities, true),
                'timestamp' => $message->timestamp
            );
        }
        
        return $ai_context;
    }
    
    /**
     * Clean expired sessions
     */
    public function clean_expired_sessions() {
        global $wpdb;
        
        // Get expired session IDs
        $expired_sessions = $wpdb->get_col(
            "SELECT session_id FROM {$wpdb->prefix}chatbot_sessions 
            WHERE expires_at < NOW()"
        );
        
        if (!empty($expired_sessions)) {
            $session_placeholders = implode(',', array_fill(0, count($expired_sessions), '%s'));
            
            // Delete memory records
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->prefix}chatbot_memory 
                    WHERE session_id IN ($session_placeholders)",
                    ...$expired_sessions
                )
            );
            
            // Delete session records
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->prefix}chatbot_sessions 
                    WHERE session_id IN ($session_placeholders)",
                    ...$expired_sessions
                )
            );
        }
    }
    
    /**
     * Get session statistics
     */
    public function get_session_stats() {
        global $wpdb;
        
        $stats = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT 
                    COUNT(*) as message_count,
                    COUNT(CASE WHEN message_type = 'user' THEN 1 END) as user_messages,
                    COUNT(CASE WHEN message_type = 'bot' THEN 1 END) as bot_messages,
                    MIN(timestamp) as session_start,
                    MAX(timestamp) as last_activity
                FROM {$wpdb->prefix}chatbot_memory 
                WHERE session_id = %s",
                $this->session_id
            )
        );
        
        return $stats;
    }
    
    public function get_session_id() {
        return $this->session_id;
    }
}