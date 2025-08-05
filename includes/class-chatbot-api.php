<?php

class WP_Order_Chatbot_API {
    
    private $namespace = 'wp-order-chatbot/v1';
    
    public function register_routes() {
        // Main chat endpoint
        register_rest_route($this->namespace, '/chat', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_chat'),
            'permission_callback' => array($this, 'check_permissions'),
            'args' => array(
                'message' => array(
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'session_id' => array(
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
        
        // Session management
        register_rest_route($this->namespace, '/session', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_session'),
            'permission_callback' => array($this, 'check_permissions')
        ));
        
        // Order lookup
        register_rest_route($this->namespace, '/orders/(?P<order_id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_order'),
            'permission_callback' => array($this, 'check_order_permissions'),
            'args' => array(
                'order_id' => array(
                    'required' => true,
                    'type' => 'integer'
                )
            )
        ));
    }
    
    public function handle_chat($request) {
        $message = $request->get_param('message');
        $session_id = $request->get_param('session_id');
        
        try {
            // Initialize components
            $memory_manager = new WP_Order_Chatbot_Memory_Manager($session_id);
            $order_context = new WP_Order_Chatbot_Order_Context($memory_manager);
            
            // Parse entities and determine intent
            $entities = $order_context->parse_order_entities($message);
            $conversation_history = $memory_manager->get_conversation_history(5);
            $intent = $order_context->determine_intent($message, $conversation_history);
            
            // Store user message
            $memory_manager->store_message($message, 'user', $intent, $entities);
            
            // Search for relevant orders
            $orders = array();
            if (!empty($entities['order_numbers']) || !empty($entities['emails']) || $intent !== 'greeting') {
                $orders = $order_context->search_orders($entities, get_current_user_id());
            }
            
            // Generate response based on context
            $context = $order_context->generate_context_response($intent, $orders, $entities);
            
            // Get AI response
            $ai_response = $this->get_ai_response($message, $memory_manager->get_context_for_ai(), $context);
            
            // Store bot response
            $memory_manager->store_message($ai_response['message'], 'bot', $intent, array(), $orders);
            
            return new WP_REST_Response(array(
                'success' => true,
                'message' => $ai_response['message'],
                'intent' => $intent,
                'context' => $context,
                'suggestions' => $ai_response['suggestions'] ?? array(),
                'session_id' => $session_id
            ), 200);
            
        } catch (Exception $e) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Sorry, I encountered an error. Please try again.',
                'error' => $e->getMessage()
            ), 500);
        }
    }
    
    private function get_ai_response($user_message, $context, $order_context) {
        $ai_provider = get_option('wp_order_chatbot_ai_provider', 'openai');
        $api_key = get_option('wp_order_chatbot_api_key', '');
        $model = get_option('wp_order_chatbot_model', 'gpt-3.5-turbo');
        
        if (empty($api_key)) {
            return array(
                'message' => 'AI service is not configured. Please contact support.',
                'suggestions' => array()
            );
        }
        
        // Build conversation context for AI
        $messages = array();
        
        // System prompt
        $system_prompt = $this->get_system_prompt($order_context);
        $messages[] = array('role' => 'system', 'content' => $system_prompt);
        
        // Add conversation history
        foreach ($context['conversation_history'] as $msg) {
            $messages[] = array(
                'role' => $msg['role'],
                'content' => $msg['content']
            );
        }
        
        // Add current user message
        $messages[] = array('role' => 'user', 'content' => $user_message);
        
        try {
            $response = $this->call_openai_api($messages, $model, $api_key);
            
            return array(
                'message' => $response['message'],
                'suggestions' => $this->generate_suggestions($order_context['intent'], $order_context['orders'])
            );
            
        } catch (Exception $e) {
            // Fallback response
            return array(
                'message' => $this->get_fallback_response($order_context),
                'suggestions' => $order_context['suggestions'] ?? array()
            );
        }
    }
    
    private function call_openai_api($messages, $model, $api_key) {
        $url = 'https://api.openai.com/v1/chat/completions';
        
        $data = array(
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 500,
            'temperature' => 0.7
        );
        
        $args = array(
            'body' => json_encode($data),
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key
            ),
            'timeout' => 30
        );
        
        $response = wp_remote_post($url, $args);
        
        if (is_wp_error($response)) {
            throw new Exception('API request failed: ' . $response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!isset($data['choices'][0]['message']['content'])) {
            throw new Exception('Invalid API response');
        }
        
        return array(
            'message' => $data['choices'][0]['message']['content']
        );
    }
    
    private function get_system_prompt($order_context) {
        $prompt = "You are a helpful customer service chatbot for a WordPress/WooCommerce store. ";
        $prompt .= "You help customers with order inquiries, tracking, modifications, and general support. ";
        $prompt .= "Always be polite, helpful, and professional. ";
        
        if (!empty($order_context['orders'])) {
            $prompt .= "\nYou have access to the following order information:\n";
            foreach ($order_context['orders'] as $order) {
                $prompt .= sprintf(
                    "Order #%s: Status %s, Total %s %s, Date %s\n",
                    $order['number'],
                    $order['status_name'],
                    $order['currency'],
                    $order['total'],
                    date('M j, Y', strtotime($order['date_created']))
                );
            }
        }
        
        $prompt .= "\nGuidelines:\n";
        $prompt .= "- Keep responses concise and helpful\n";
        $prompt .= "- If you can't find order information, ask for order number or email\n";
        $prompt .= "- For complex issues, offer to escalate to human support\n";
        $prompt .= "- Always verify customer identity before sharing sensitive information\n";
        $prompt .= "- Provide clear next steps when possible\n";
        
        return $prompt;
    }
    
    private function get_fallback_response($order_context) {
        $intent = $order_context['intent'];
        
        switch ($intent) {
            case 'greeting':
                return "Hello! I'm here to help with your orders and questions. How can I assist you today?";
                
            case 'order_status_inquiry':
                return "I'd be happy to help you check your order status. Please provide your order number or the email address used for the purchase.";
                
            case 'order_modification':
                return "I can help you modify your order if it hasn't been processed yet. Please provide your order number so I can check what changes are possible.";
                
            case 'refund_return':
                return "I can assist with returns and refunds. Please provide your order number and let me know which items you'd like to return.";
                
            case 'payment_inquiry':
                return "I can help with payment-related questions. Please provide your order number and describe the issue you're experiencing.";
                
            default:
                return "I'm here to help with your orders and any questions you might have. Could you please provide more details about what you need assistance with?";
        }
    }
    
    private function generate_suggestions($intent, $orders) {
        $suggestions = array();
        
        switch ($intent) {
            case 'greeting':
                $suggestions = array(
                    'Track my order',
                    'Modify my order',
                    'Return an item',
                    'Payment question'
                );
                break;
                
            case 'order_status_inquiry':
                if (!empty($orders)) {
                    $suggestions = array(
                        'Get tracking info',
                        'Delivery estimate',
                        'Contact support'
                    );
                } else {
                    $suggestions = array(
                        'Find by order number',
                        'Find by email',
                        'Check recent orders'
                    );
                }
                break;
                
            case 'order_modification':
                $suggestions = array(
                    'Change address',
                    'Modify items',
                    'Cancel order',
                    'Update payment'
                );
                break;
        }
        
        return $suggestions;
    }
    
    public function create_session($request) {
        $memory_manager = new WP_Order_Chatbot_Memory_Manager();
        $session_id = $memory_manager->get_session_id();
        
        return new WP_REST_Response(array(
            'success' => true,
            'session_id' => $session_id
        ), 200);
    }
    
    public function get_order($request) {
        $order_id = $request->get_param('order_id');
        
        $order = wc_get_order($order_id);
        if (!$order) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Order not found'
            ), 404);
        }
        
        // Check if user has permission to view this order
        $current_user_id = get_current_user_id();
        if ($current_user_id !== $order->get_customer_id() && !current_user_can('manage_woocommerce')) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => 'Access denied'
            ), 403);
        }
        
        $memory_manager = new WP_Order_Chatbot_Memory_Manager();
        $order_context = new WP_Order_Chatbot_Order_Context($memory_manager);
        $order_data = $order_context->format_order_data($order);
        
        return new WP_REST_Response(array(
            'success' => true,
            'order' => $order_data
        ), 200);
    }
    
    public function check_permissions($request) {
        // Allow both logged-in users and guests (for order lookup by email)
        return true;
    }
    
    public function check_order_permissions($request) {
        // Require authentication for direct order access
        return is_user_logged_in() || current_user_can('manage_woocommerce');
    }
}