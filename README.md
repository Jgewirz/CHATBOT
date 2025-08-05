# WordPress Order Chatbot

An AI-powered chatbot with memory for handling complex order queries on WordPress/WooCommerce sites.

## Features

- **Intelligent Order Processing**: Handles complex order inquiries with context awareness
- **Memory System**: Maintains conversation history and order context across sessions
- **WooCommerce Integration**: Direct access to order data, customer information, and order status
- **AI-Powered Responses**: Uses OpenAI or Anthropic for natural language processing
- **Responsive Design**: Works on desktop and mobile devices
- **Session Management**: Persistent sessions with automatic cleanup
- **Admin Dashboard**: Comprehensive settings and analytics

## Installation

1. **Upload Plugin**
   ```bash
   # Upload the plugin folder to wp-content/plugins/
   cp -r wordpress-order-chatbot /path/to/wordpress/wp-content/plugins/
   ```

2. **Activate Plugin**
   - Go to WordPress Admin → Plugins
   - Find "WP Order Chatbot" and click "Activate"

3. **Configure AI Provider**
   - Go to Admin → Order Chatbot → AI Configuration
   - Choose your AI provider (OpenAI or Anthropic)
   - Enter your API key
   - Select the model (recommended: GPT-3.5 Turbo)

4. **Enable Chatbot**
   - Go to Admin → Order Chatbot → General
   - Check "Enable Chatbot"
   - Customize greeting message

## Requirements

- WordPress 5.0+
- WooCommerce 4.0+
- PHP 7.4+
- AI Provider API Key (OpenAI or Anthropic)

## Configuration

### General Settings
- **Enable/Disable**: Toggle chatbot visibility
- **Session Timeout**: How long sessions remain active (5 minutes to 2 hours)
- **Greeting Message**: Initial message shown to users

### AI Configuration
- **Provider**: Choose between OpenAI and Anthropic
- **API Key**: Your AI service API key
- **Model**: AI model to use (GPT-3.5 Turbo, GPT-4, etc.)

### Appearance
- **Position**: Bottom-right, bottom-left, top-right, top-left
- **Colors**: Customize primary color and theme
- **Icon**: Choose widget icon style

## Usage Examples

### Order Status Inquiry
```
User: "Hi, what's the status of order #12345?"
Bot: "I found your order #12345. Current status: Processing. Order total: $129.99. Your order was placed on Jan 15, 2024 and is currently being prepared for shipment."
```

### Complex Order Search
```
User: "I placed an order last week but can't find the confirmation email. My email is john@example.com"
Bot: "I found 2 recent orders for john@example.com:
- Order #12345 (Jan 15) - $129.99 - Processing
- Order #12344 (Jan 12) - $89.99 - Completed
Which order are you asking about?"
```

### Order Modification
```
User: "I need to change the shipping address for order #12345"
Bot: "I found order #12345. Since it's still in Processing status, I can help you change the shipping address. What's the new address you'd like to use?"
```

## Memory System

The chatbot maintains conversation context through:

- **Session Memory**: Active conversation state (30 minutes default)
- **Order Context**: Currently discussed orders and their details
- **Intent Tracking**: Understanding of what the user wants to accomplish
- **Entity Recognition**: Extraction of order numbers, emails, names, etc.

## API Endpoints

### Chat Endpoint
```
POST /wp-json/wp-order-chatbot/v1/chat
{
    "message": "User message",
    "session_id": "session_identifier"
}
```

### Session Management
```
POST /wp-json/wp-order-chatbot/v1/session
```

### Order Lookup
```
GET /wp-json/wp-order-chatbot/v1/orders/{order_id}
```

## Database Tables

### chatbot_sessions
Stores active chat sessions with conversation context.

### chatbot_memory
Stores individual messages and extracted entities.

## Security Features

- **Session Validation**: Secure session management
- **Permission Checks**: Users can only access their own orders
- **Data Sanitization**: All inputs are sanitized and validated
- **Nonce Protection**: WordPress nonce verification
- **Rate Limiting**: Built-in API call throttling

## Customization

### Custom Styling
Add custom CSS to override default styles:

```css
.chatbot-widget {
    --chatbot-primary: #your-color;
}
```

### Hooks and Filters
```php
// Modify AI response before sending
add_filter('wp_order_chatbot_ai_response', function($response, $context) {
    // Your customization
    return $response;
}, 10, 2);

// Add custom order data
add_filter('wp_order_chatbot_order_data', function($data, $order) {
    // Add custom fields
    return $data;
}, 10, 2);
```

## Troubleshooting

### Common Issues

1. **Chatbot not appearing**
   - Check if plugin is activated
   - Verify "Enable Chatbot" setting
   - Check for JavaScript errors in browser console

2. **AI responses not working**
   - Verify API key is correct
   - Check AI provider service status
   - Review error logs in WordPress admin

3. **Order data not found**
   - Ensure WooCommerce is active
   - Check order permissions
   - Verify order exists and belongs to user

### Debug Mode
Add to wp-config.php:
```php
define('WP_ORDER_CHATBOT_DEBUG', true);
```

## Performance Optimization

- Sessions automatically expire and clean up
- Database queries are optimized
- Frontend assets are minified
- Caching compatible

## Analytics

The admin dashboard provides:
- Total sessions and messages
- Popular user intents
- Daily usage statistics
- Performance metrics

## Support

For support and bug reports, please contact the development team or submit issues through the appropriate channels.

## License

GPL v2 or later