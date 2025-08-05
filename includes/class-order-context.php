<?php

class WP_Order_Chatbot_Order_Context {
    
    private $memory_manager;
    
    public function __construct($memory_manager) {
        $this->memory_manager = $memory_manager;
    }
    
    /**
     * Parse user message for order-related entities
     */
    public function parse_order_entities($message) {
        $entities = array();
        
        // Extract order numbers (various formats)
        if (preg_match_all('/\b(?:order\s*(?:number|#|id)?:?\s*)?#?(\d{4,})\b/i', $message, $matches)) {
            $entities['order_numbers'] = array_unique($matches[1]);
        }
        
        // Extract email addresses
        if (preg_match_all('/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/', $message, $matches)) {
            $entities['emails'] = array_unique($matches[0]);
        }
        
        // Extract phone numbers
        if (preg_match_all('/\b(?:\+?1[-.\s]?)?\(?([0-9]{3})\)?[-.\s]?([0-9]{3})[-.\s]?([0-9]{4})\b/', $message, $matches)) {
            $entities['phones'] = array_unique($matches[0]);
        }
        
        // Extract names (simple pattern)
        if (preg_match_all('/\b(?:my\s+name\s+is|i\'m|name:\s*)([A-Z][a-z]+(?:\s+[A-Z][a-z]+)*)/i', $message, $matches)) {
            $entities['names'] = array_unique($matches[1]);
        }
        
        // Extract order statuses
        $status_keywords = array('pending', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded', 'completed', 'on-hold');
        foreach ($status_keywords as $status) {
            if (stripos($message, $status) !== false) {
                $entities['statuses'][] = $status;
            }
        }
        
        return $entities;
    }
    
    /**
     * Determine user intent from message
     */
    public function determine_intent($message, $conversation_history = array()) {
        $message_lower = strtolower($message);
        
        // Order status inquiries
        if (preg_match('/\b(?:where\s+is|status\s+of|track|tracking|shipped|delivery|when\s+will)/i', $message)) {
            return 'order_status_inquiry';
        }
        
        // Order modification requests  
        if (preg_match('/\b(?:change|modify|update|cancel|add|remove|address|shipping)/i', $message)) {
            return 'order_modification';
        }
        
        // Refund/return requests
        if (preg_match('/\b(?:refund|return|exchange|money\s+back|dispute)/i', $message)) {
            return 'refund_return';
        }
        
        // Payment issues
        if (preg_match('/\b(?:payment|charge|billing|credit\s+card|paypal)/i', $message)) {
            return 'payment_inquiry';
        }
        
        // Product inquiries
        if (preg_match('/\b(?:product|item|size|color|specification|available)/i', $message)) {
            return 'product_inquiry';
        }
        
        // General order search
        if (preg_match('/\b(?:find|search|look\s+up|order)/i', $message)) {
            return 'order_search';
        }
        
        // Greeting/initial contact
        if (preg_match('/\b(?:hello|hi|hey|help|support)/i', $message) && empty($conversation_history)) {
            return 'greeting';
        }
        
        return 'general_inquiry';
    }
    
    /**
     * Search for orders based on extracted entities
     */
    public function search_orders($entities, $user_id = null) {
        $orders = array();
        
        // Search by order number
        if (!empty($entities['order_numbers'])) {
            foreach ($entities['order_numbers'] as $order_number) {
                $order = wc_get_order($order_number);
                if ($order && $order->get_id()) {
                    $orders[] = $this->format_order_data($order);
                }
            }
        }
        
        // Search by email
        if (!empty($entities['emails']) && empty($orders)) {
            foreach ($entities['emails'] as $email) {
                $customer_orders = wc_get_orders(array(
                    'billing_email' => $email,
                    'limit' => 5,
                    'orderby' => 'date',
                    'order' => 'DESC'
                ));
                
                foreach ($customer_orders as $order) {
                    $orders[] = $this->format_order_data($order);
                }
            }
        }
        
        // Search by user ID
        if (empty($orders) && $user_id) {
            $user_orders = wc_get_orders(array(
                'customer_id' => $user_id,
                'limit' => 5,
                'orderby' => 'date',
                'order' => 'DESC'
            ));
            
            foreach ($user_orders as $order) {
                $orders[] = $this->format_order_data($order);
            }
        }
        
        return $orders;
    }
    
    /**
     * Format order data for chatbot use
     */
    public function format_order_data($order) {
        if (!$order || !$order->get_id()) {
            return null;
        }
        
        $order_data = array(
            'id' => $order->get_id(),
            'number' => $order->get_order_number(),
            'status' => $order->get_status(),
            'status_name' => wc_get_order_status_name($order->get_status()),
            'total' => $order->get_total(),
            'currency' => $order->get_currency(),
            'date_created' => $order->get_date_created()->format('Y-m-d H:i:s'),
            'customer' => array(
                'name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                'email' => $order->get_billing_email(),
                'phone' => $order->get_billing_phone()
            ),
            'billing_address' => array(
                'first_name' => $order->get_billing_first_name(),
                'last_name' => $order->get_billing_last_name(),
                'company' => $order->get_billing_company(),
                'address_1' => $order->get_billing_address_1(),
                'address_2' => $order->get_billing_address_2(),
                'city' => $order->get_billing_city(),
                'state' => $order->get_billing_state(),
                'postcode' => $order->get_billing_postcode(),
                'country' => $order->get_billing_country()
            ),
            'shipping_address' => array(
                'first_name' => $order->get_shipping_first_name(),
                'last_name' => $order->get_shipping_last_name(),
                'company' => $order->get_shipping_company(),
                'address_1' => $order->get_shipping_address_1(),
                'address_2' => $order->get_shipping_address_2(),
                'city' => $order->get_shipping_city(),
                'state' => $order->get_shipping_state(),
                'postcode' => $order->get_shipping_postcode(),
                'country' => $order->get_shipping_country()
            ),
            'items' => array(),
            'notes' => $order->get_customer_note(),
            'payment_method' => $order->get_payment_method_title()
        );
        
        // Add items
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $order_data['items'][] = array(
                'name' => $item->get_name(),
                'quantity' => $item->get_quantity(),
                'total' => $item->get_total(),
                'sku' => $product ? $product->get_sku() : '',
                'variation_id' => $item->get_variation_id()
            );
        }
        
        // Add shipping info
        $shipping_methods = $order->get_shipping_methods();
        if (!empty($shipping_methods)) {
            $shipping_method = reset($shipping_methods);
            $order_data['shipping'] = array(
                'method' => $shipping_method->get_method_title(),
                'total' => $order->get_shipping_total(),
                'tracking' => get_post_meta($order->get_id(), '_tracking_number', true)
            );
        }
        
        return $order_data;
    }
    
    /**
     * Generate contextual response based on intent and order data
     */
    public function generate_context_response($intent, $orders, $entities) {
        $context = array(
            'intent' => $intent,
            'found_orders' => count($orders),
            'orders' => $orders,
            'entities' => $entities,
            'suggestions' => array()
        );
        
        switch ($intent) {
            case 'order_status_inquiry':
                if (empty($orders)) {
                    $context['message'] = "I couldn't find any orders with the information provided. Can you please provide your order number or email address?";
                    $context['suggestions'] = array(
                        'Provide order number',
                        'Use registered email',
                        'Check order confirmation'
                    );
                } else {
                    $order = $orders[0];
                    $context['message'] = sprintf(
                        "I found your order #%s. Current status: %s. Order total: %s %s",
                        $order['number'],
                        $order['status_name'],
                        $order['currency'],
                        $order['total']
                    );
                    
                    if ($order['status'] === 'shipped' && !empty($order['shipping']['tracking'])) {
                        $context['message'] .= sprintf(". Tracking number: %s", $order['shipping']['tracking']);
                    }
                }
                break;
                
            case 'order_modification':
                if (empty($orders)) {
                    $context['message'] = "To modify an order, I first need to locate it. Please provide your order number.";
                } else {
                    $order = $orders[0];
                    if (in_array($order['status'], array('processing', 'pending'))) {
                        $context['message'] = "I found your order #" . $order['number'] . ". What would you like to modify?";
                        $context['suggestions'] = array(
                            'Change shipping address',
                            'Modify items',
                            'Update payment method'
                        );
                    } else {
                        $context['message'] = "Order #" . $order['number'] . " is currently " . $order['status_name'] . " and cannot be modified. Would you like to contact support?";
                    }
                }
                break;
                
            case 'refund_return':
                if (!empty($orders)) {
                    $order = $orders[0];
                    $context['message'] = sprintf(
                        "I can help with returns for order #%s. The order was placed on %s. What items would you like to return?",
                        $order['number'],
                        date('M j, Y', strtotime($order['date_created']))
                    );
                } else {
                    $context['message'] = "To process a return, I need to find your order first. Please provide your order number.";
                }
                break;
        }
        
        return $context;
    }
    
    /**
     * Check if order can be modified
     */
    public function can_modify_order($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return false;
        }
        
        $modifiable_statuses = array('pending', 'processing', 'on-hold');
        return in_array($order->get_status(), $modifiable_statuses);
    }
    
    /**
     * Get order modification options
     */
    public function get_modification_options($order_id) {
        $order = wc_get_order($order_id);
        if (!$order || !$this->can_modify_order($order_id)) {
            return array();
        }
        
        $options = array();
        
        // Address modification
        if ($order->get_status() === 'pending' || $order->get_status() === 'on-hold') {
            $options[] = array(
                'type' => 'address',
                'label' => 'Change shipping address',
                'available' => true
            );
        }
        
        // Item modification
        if ($order->get_status() === 'pending') {
            $options[] = array(
                'type' => 'items',
                'label' => 'Modify items',
                'available' => true
            );
        }
        
        // Payment method
        if ($order->get_status() === 'pending') {
            $options[] = array(
                'type' => 'payment',
                'label' => 'Update payment method',
                'available' => true
            );
        }
        
        return $options;
    }
}