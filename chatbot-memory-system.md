# WordPress Order Chatbot - Memory System Design

## Architecture Overview

### 1. Memory Components
- **Session Memory**: Temporary conversation context (15-30 min sessions)
- **Persistent Memory**: Long-term user preferences and order history
- **Context Memory**: Current conversation state and intent
- **Order Memory**: Active order details being discussed

### 2. Database Schema

#### `chatbot_sessions`
```sql
CREATE TABLE chatbot_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(255) UNIQUE,
    user_id INT,
    created_at TIMESTAMP,
    expires_at TIMESTAMP,
    conversation_data TEXT,
    current_intent VARCHAR(100),
    order_context TEXT
);
```

#### `chatbot_memory`
```sql
CREATE TABLE chatbot_memory (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(255),
    message_type ENUM('user', 'bot'),
    message TEXT,
    intent VARCHAR(100),
    entities TEXT,
    timestamp TIMESTAMP,
    order_data TEXT
);
```

### 3. Memory Management Classes

#### `ChatbotMemoryManager`
- Store/retrieve conversation history
- Manage session lifecycle 
- Context switching between orders
- Intent persistence

#### `OrderContextManager` 
- Parse order-related queries
- Maintain order state
- WooCommerce data integration
- Multi-order conversation handling

### 4. Integration Points
- WooCommerce orders, customers, products
- WordPress user system
- REST API endpoints
- Real-time chat interface

### 5. Memory Retention Policies
- Session data: 30 minutes idle timeout
- Conversation history: 24 hours 
- Order context: Until resolved
- User preferences: Persistent