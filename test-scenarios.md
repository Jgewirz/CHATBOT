# WordPress Order Chatbot - Test Scenarios

## Complex Order Query Test Cases

### Scenario 1: Order Status with Follow-up Questions
**Initial Query:** "Hi, I'm checking on my order"
**Expected Response:** "Hello! I'd be happy to help you check your order status. Please provide your order number or the email address used for the purchase."

**Follow-up:** "Order #12345"
**Expected Response:** "I found your order #12345. Current status: Processing. Order total: $129.99. Your order was placed on Jan 15, 2024 and is currently being prepared for shipment."

**Follow-up:** "When will it ship?"
**Expected Response:** "Based on your order #12345 status, it should ship within 1-2 business days. You'll receive a tracking number via email once it ships. Would you like me to notify you of any updates?"

### Scenario 2: Order Search by Email with Multiple Orders
**Query:** "I placed an order last week but lost the confirmation. My email is john@example.com"
**Expected Behavior:**
1. Search orders by email
2. Display multiple orders if found
3. Ask user to specify which order they're asking about

**Expected Response:** "I found 3 recent orders for john@example.com:
- Order #12345 (Jan 15) - $129.99 - Processing
- Order #12344 (Jan 12) - $89.99 - Completed  
- Order #12343 (Jan 10) - $45.99 - Shipped

Which order would you like to know more about?"

### Scenario 3: Complex Order Modification Request
**Query:** "I need to change the shipping address for my recent order"
**Expected Response:** "I can help you change the shipping address. First, let me find your order. What's your order number or email address?"

**Follow-up:** "Order 12345"
**Expected Response:** "I found order #12345. Since it's still in Processing status, I can help you change the shipping address. What's the new address you'd like to use?"

**Follow-up:** "123 New Street, Chicago, IL 60601"
**Expected Response:** "I've noted the new shipping address: 123 New Street, Chicago, IL 60601. However, I'll need to connect you with our support team to complete this change. Would you like me to create a support ticket with this information?"

### Scenario 4: Multi-turn Conversation with Context
**Turn 1:** "I have a problem with my order"
**Response:** "I'm here to help with your order issue. Could you please provide your order number so I can look into it?"

**Turn 2:** "12345"
**Response:** "I found your order #12345. Current status: Delivered on Jan 20, 2024. What kind of problem are you experiencing?"

**Turn 3:** "I never received it"
**Response:** "I'm sorry to hear you haven't received order #12345, which shows as delivered to 456 Main St, New York, NY 10001 on Jan 20. Let me help you resolve this. Have you checked with neighbors or building management? Also, sometimes packages are left in secure locations."

**Turn 4:** "I checked everywhere"
**Response:** "I understand how frustrating this must be. Since order #12345 shows as delivered but you haven't received it, I'll need to escalate this to our shipping department for investigation. They can contact the carrier (FedEx) to get more details about the delivery. Would you like me to start a claim process for you?"

### Scenario 5: Return/Refund Request with Product Details
**Query:** "I want to return some items from order 12345"
**Expected Response:** "I can help you with returns for order #12345. The order was placed on Jan 15, 2024 and contains:
- Blue Widget (x2) - $25.99 each
- Red Gadget (x1) - $78.01

Which items would you like to return?"

**Follow-up:** "Just one of the blue widgets"
**Expected Response:** "I can process a return for 1 Blue Widget ($25.99) from order #12345. Since the order is within our 30-day return window, you're eligible for a full refund. The return process involves:
1. Print return label (I can email this to you)
2. Pack the item securely
3. Drop off at any authorized location

Would you like me to email you the return label?"

### Scenario 6: Payment Issue Resolution
**Query:** "My card was charged twice for order 12345"
**Expected Response:** "I'm sorry to hear about the duplicate charge issue with order #12345. Let me check your order details:

Order #12345 - Total: $129.99
Payment Method: Visa ending in 1234
Status: Processing

I can see one charge for $129.99 on Jan 15. If you're seeing a duplicate charge, it might be:
1. A pending authorization (will drop off in 3-5 days)
2. An actual duplicate charge that needs investigation

Can you tell me the exact amounts and dates you see on your statement?"

### Scenario 7: Shipping Delay Investigation
**Query:** "My order was supposed to arrive yesterday but it didn't"
**Expected Response:** "I'd be happy to help track down your delayed order. Please provide your order number so I can check the shipping details."

**Follow-up:** "Order 12345"
**Expected Response:** "I found order #12345. Here are the shipping details:
- Shipped: Jan 18, 2024
- Carrier: FedEx
- Tracking: 1234567890
- Expected Delivery: Jan 20, 2024
- Current Status: In Transit

Let me check the latest tracking information... It appears there was a weather delay in Chicago. The new estimated delivery is Jan 22, 2024. Would you like me to see if we can expedite shipping or provide any compensation for the delay?"

### Scenario 8: Guest User Order Lookup
**Query:** "I placed an order as a guest and need to check the status"
**Expected Response:** "I can help you check your guest order status. For security, I'll need both your order number and the email address you used for the purchase."

**Follow-up:** "Order 12345 and email john@example.com"
**Expected Response:** "Thank you for providing the verification details. I found your guest order #12345:
- Email: john@example.com
- Status: Shipped
- Tracking: FDX123456789
- Expected Delivery: Jan 22, 2024

Your order is currently in transit and should arrive as scheduled."

## Memory System Test Cases

### Context Retention Test
1. User asks about order 12345
2. Bot retrieves and displays order info
3. User asks "when will it arrive?" (without mentioning order number)
4. Bot should remember they're discussing order 12345 and provide shipping info

### Session Persistence Test
1. User starts conversation, discusses order 12345
2. User closes chat widget
3. User reopens chat within session timeout
4. Previous conversation should be restored

### Multi-Order Context Test
1. User mentions order 12345
2. Later mentions order 12346
3. User asks "what's the status?" 
4. Bot should ask which order they're referring to (12345 or 12346)

## Performance Test Scenarios

### High Volume Test
- Simulate 50 concurrent users
- Each user sends 10 messages
- Measure response times and memory usage

### Large Order History Test
- User with 100+ orders
- Search by email should be fast and accurate
- Pagination should work correctly

### Session Cleanup Test
- Create 1000 expired sessions
- Run cleanup process
- Verify database performance remains good

## Error Handling Test Cases

### API Failure Scenarios
1. **AI API Down**: Should show fallback responses
2. **Invalid API Key**: Should show configuration error
3. **Rate Limited**: Should queue requests or show delay message

### Database Issues
1. **Connection Lost**: Should gracefully handle and retry
2. **Table Missing**: Should show maintenance message
3. **Query Timeout**: Should show appropriate error

### Invalid Inputs
1. **Malformed Order Numbers**: Should ask for clarification
2. **Invalid Email Format**: Should request valid email
3. **SQL Injection Attempts**: Should be safely sanitized

## Security Test Cases

### Permission Tests
1. User A tries to access User B's orders - Should be denied
2. Guest tries to access registered user orders - Should be denied
3. Invalid session tokens - Should create new session

### Data Validation
1. XSS attempts in messages - Should be sanitized
2. Long message inputs - Should be truncated safely
3. Special characters - Should be handled correctly

## Integration Test Cases

### WooCommerce Integration
1. Order status changes should reflect immediately
2. Product variations should display correctly
3. Multiple payment methods should be handled
4. International orders with different currencies

### WordPress Integration  
1. User login/logout should update permissions
2. Plugin deactivation should clean up properly
3. Theme changes shouldn't break widget styling
4. Multisite compatibility

## Expected Results Summary

All test scenarios should demonstrate:
- **Accurate order retrieval** based on various search criteria
- **Contextual conversation flow** with memory retention
- **Appropriate error handling** for edge cases  
- **Security compliance** with WordPress standards
- **Performance optimization** under load
- **User-friendly responses** that guide toward resolution

## Test Automation

Create automated tests for:
- API endpoint responses
- Database query performance
- Session management
- Memory cleanup processes
- Security validation