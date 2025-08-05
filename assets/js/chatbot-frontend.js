(function($) {
    'use strict';
    
    class OrderChatbot {
        constructor() {
            this.sessionId = wpOrderChatbot.sessionId || this.generateSessionId();
            this.isOpen = false;
            this.isTyping = false;
            this.messageHistory = [];
            
            this.init();
        }
        
        init() {
            this.bindEvents();
            this.initAutoExpand();
            this.loadSession();
        }
        
        bindEvents() {
            // Toggle chat window
            $('#chatbot-toggle, #chatbot-minimize').on('click', (e) => {
                e.preventDefault();
                this.toggleChat();
            });
            
            // Send message on enter
            $('#chatbot-input').on('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            
            // Send button click
            $('#chatbot-send').on('click', (e) => {
                e.preventDefault();
                this.sendMessage();
            });
            
            // Input validation
            $('#chatbot-input').on('input', () => {
                this.validateInput();
            });
            
            // Suggestion clicks
            $(document).on('click', '.chatbot-suggestion', (e) => {
                const suggestion = $(e.target).text();
                $('#chatbot-input').val(suggestion);
                this.sendMessage();
            });
            
            // Auto-scroll messages
            $('#chatbot-messages').on('DOMNodeInserted', () => {
                this.scrollToBottom();
            });
        }
        
        initAutoExpand() {
            const textarea = $('#chatbot-input')[0];
            if (!textarea) return;
            
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 100) + 'px';
            });
        }
        
        toggleChat() {
            const $window = $('#chatbot-window');
            const $toggle = $('#chatbot-toggle');
            const $chatIcon = $('.chatbot-icon');
            const $closeIcon = $('.chatbot-close-icon');
            
            if (this.isOpen) {
                // Close chat
                $window.addClass('chatbot-slide-out');
                setTimeout(() => {
                    $window.hide().removeClass('chatbot-slide-out');
                }, 300);
                
                $chatIcon.show();
                $closeIcon.hide();
                this.isOpen = false;
            } else {
                // Open chat
                $window.show().addClass('chatbot-slide-in');
                setTimeout(() => {
                    $window.removeClass('chatbot-slide-in');
                }, 300);
                
                $chatIcon.hide();
                $closeIcon.show();
                this.isOpen = true;
                
                // Focus input
                setTimeout(() => {
                    $('#chatbot-input').focus();
                }, 350);
                
                this.scrollToBottom();
            }
        }
        
        validateInput() {
            const $input = $('#chatbot-input');
            const $sendBtn = $('#chatbot-send');
            const message = $input.val().trim();
            
            if (message.length > 0 && !this.isTyping) {
                $sendBtn.prop('disabled', false);
            } else {
                $sendBtn.prop('disabled', true);
            }
        }
        
        async sendMessage() {
            const $input = $('#chatbot-input');
            const message = $input.val().trim();
            
            if (!message || this.isTyping) {
                return;
            }
            
            // Clear input and disable
            $input.val('').trigger('input');
            this.validateInput();
            
            // Add user message to UI
            this.addMessage(message, 'user');
            
            // Hide suggestions
            this.hideSuggestions();
            
            // Show typing indicator
            this.showTypingIndicator();
            
            try {
                // Send to API
                const response = await this.callChatAPI(message);
                
                if (response.success) {
                    // Add bot response
                    this.addMessage(response.message, 'bot');
                    
                    // Show suggestions if available
                    if (response.suggestions && response.suggestions.length > 0) {
                        this.showSuggestions(response.suggestions);
                    }
                    
                    // Store in history
                    this.messageHistory.push(
                        { role: 'user', content: message, timestamp: new Date() },
                        { role: 'assistant', content: response.message, timestamp: new Date() }
                    );
                } else {
                    this.addMessage('Sorry, I encountered an error. Please try again.', 'bot');
                }
            } catch (error) {
                console.error('Chat API Error:', error);
                this.addMessage('Sorry, I\'m having trouble connecting. Please try again.', 'bot');
            } finally {
                this.hideTypingIndicator();
            }
        }
        
        async callChatAPI(message) {
            const response = await fetch(wpOrderChatbot.restUrl + 'chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': wpOrderChatbot.nonce
                },
                body: JSON.stringify({
                    message: message,
                    session_id: this.sessionId
                })
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            return await response.json();
        }
        
        addMessage(content, type) {
            const $messages = $('#chatbot-messages');
            const timestamp = new Date().toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit',
                hour12: false 
            });
            
            const avatarSVG = type === 'user' 
                ? '<path d="M12 12C14.21 12 16 10.21 16 8C16 5.79 14.21 4 12 4C9.79 4 8 5.79 8 8C8 10.21 9.79 12 12 12ZM12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z" fill="white"/>'
                : '<path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2Z" fill="#666"/>';
            
            const messageHTML = `
                <div class="chatbot-message chatbot-message-${type}">
                    <div class="chatbot-message-avatar">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            ${avatarSVG}
                        </svg>
                    </div>
                    <div class="chatbot-message-content">
                        <div class="chatbot-message-bubble">
                            ${this.formatMessage(content)}
                        </div>
                        <div class="chatbot-message-time">${timestamp}</div>
                    </div>
                </div>
            `;
            
            $messages.append(messageHTML);
            this.scrollToBottom();
        }
        
        formatMessage(content) {
            // Basic formatting for links, bold, etc.
            return content
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.*?)\*/g, '<em>$1</em>')
                .replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>')
                .replace(/\n/g, '<br>');
        }
        
        showSuggestions(suggestions) {
            const $suggestionsContainer = $('#chatbot-suggestions');
            $suggestionsContainer.empty();
            
            suggestions.forEach(suggestion => {
                const $suggestion = $(`<button class="chatbot-suggestion">${suggestion}</button>`);
                $suggestionsContainer.append($suggestion);
            });
            
            $suggestionsContainer.show();
        }
        
        hideSuggestions() {
            $('#chatbot-suggestions').hide().empty();
        }
        
        showTypingIndicator() {
            this.isTyping = true;
            $('#chatbot-typing').show();
            this.scrollToBottom();
        }
        
        hideTypingIndicator() {
            this.isTyping = false;
            $('#chatbot-typing').hide();
            this.validateInput();
        }
        
        scrollToBottom() {
            const $messages = $('#chatbot-messages');
            $messages.scrollTop($messages[0].scrollHeight);
        }
        
        generateSessionId() {
            return 'chatbot_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }
        
        loadSession() {
            // Try to restore session from localStorage
            const savedSession = localStorage.getItem('wp_order_chatbot_session');
            if (savedSession) {
                try {
                    const sessionData = JSON.parse(savedSession);
                    if (sessionData.expires > Date.now()) {
                        this.sessionId = sessionData.sessionId;
                        this.messageHistory = sessionData.history || [];
                        
                        // Restore messages to UI
                        this.restoreMessages();
                    }
                } catch (e) {
                    console.warn('Failed to load saved session:', e);
                }
            }
        }
        
        saveSession() {
            const sessionData = {
                sessionId: this.sessionId,
                history: this.messageHistory.slice(-20), // Keep last 20 messages
                expires: Date.now() + (30 * 60 * 1000) // 30 minutes
            };
            
            localStorage.setItem('wp_order_chatbot_session', JSON.stringify(sessionData));
        }
        
        restoreMessages() {
            if (this.messageHistory.length === 0) return;
            
            // Clear default greeting
            $('#chatbot-messages').empty();
            
            // Restore last few messages
            this.messageHistory.slice(-10).forEach(msg => {
                this.addMessage(msg.content, msg.role === 'user' ? 'user' : 'bot');
            });
        }
        
        // Auto-save session periodically
        startAutoSave() {
            setInterval(() => {
                if (this.messageHistory.length > 0) {
                    this.saveSession();
                }
            }, 30000); // Save every 30 seconds
        }
    }
    
    // Initialize chatbot when DOM is ready
    $(document).ready(() => {
        if ($('#wp-order-chatbot-widget').length) {
            window.orderChatbot = new OrderChatbot();
            window.orderChatbot.startAutoSave();
        }
    });
    
    // Save session before page unload
    $(window).on('beforeunload', () => {
        if (window.orderChatbot) {
            window.orderChatbot.saveSession();
        }
    });
    
})(jQuery);