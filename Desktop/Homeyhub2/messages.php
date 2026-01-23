<?php
/**
 * Messaging System - Main Page
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// Require login
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please login to access messages');
    redirect('/login.php');
}

$pageTitle = 'Messages';
include __DIR__ . '/includes/header.php';

$autoOpenConversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
?>

<div class="messages-page">
    <div class="messages-container">
        <!-- Left Column - Conversations List -->
        <div class="conversations-sidebar">
            <div class="conversations-header">
                <h2>Messages</h2>
            </div>
            <div id="conversations-list" class="conversations-list">
                <div class="loading-state">Loading conversations...</div>
            </div>
        </div>
        
        <!-- Right Column - Chat Window -->
        <div class="chat-window">
            <div id="chat-placeholder" class="chat-placeholder">
                <div class="placeholder-content">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <h3>Select a conversation</h3>
                    <p>Choose a conversation from the list to start messaging</p>
                </div>
            </div>
            
            <div id="chat-active" class="chat-active" style="display: none;">
                <div class="chat-header">
                    <div class="chat-header-info">
                        <h3 id="chat-other-user-name">User Name</h3>
                        <span id="chat-other-user-status" class="chat-status">Online</span>
                    </div>
                </div>
                
                <div id="messages-container" class="messages-container-inner">
                    <div class="loading-state">Loading messages...</div>
                </div>
                
                <div class="message-input-container">
                    <form id="message-form" class="message-form">
                        <input 
                            type="text" 
                            id="message-input" 
                            class="message-input" 
                            placeholder="Type a message..." 
                            autocomplete="off"
                            maxlength="5000"
                        >
                        <button type="submit" class="message-send-btn" aria-label="Send message">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Global state
let currentConversationId = <?php echo $autoOpenConversationId; ?>;
let pollingInterval = null;
let lastMessageId = 0;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    console.log('=== Messages Page Initialized ===');
    console.log('Current Conversation ID:', currentConversationId);
    
    // Load conversations first
    loadConversations();
    
    // Wait for conversations to load, then open conversation
    setTimeout(() => {
        if (currentConversationId) {
            console.log('Auto-opening conversation:', currentConversationId);
            loadConversation(currentConversationId);
        }
    }, 300);
    
    // Start polling for new messages
    startPolling();
});

// Load conversations list
function loadConversations() {
    fetch('/api/fetch_conversations.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Conversations data:', data); // Debug log
            if (data.success) {
                renderConversations(data.conversations);
            } else {
                const list = document.getElementById('conversations-list');
                if (list) {
                    list.innerHTML = '<div class="error-state">Failed to load conversations: ' + (data.message || 'Unknown error') + '</div>';
                }
            }
        })
        .catch(error => {
            console.error('Error loading conversations:', error);
            const list = document.getElementById('conversations-list');
            if (list) {
                list.innerHTML = '<div class="error-state">Error loading conversations. Check console for details.</div>';
            }
        });
}

// Render conversations list
function renderConversations(conversations) {
    const container = document.getElementById('conversations-list');
    
    if (conversations.length === 0) {
        container.innerHTML = '<div class="empty-state">No conversations yet</div>';
        return;
    }
    
    container.innerHTML = conversations.map(conv => `
        <div class="conversation-item ${conv.id === currentConversationId ? 'active' : ''}" 
             onclick="loadConversation(${conv.id})">
            <div class="conversation-avatar">
                ${conv.other_user_name.charAt(0).toUpperCase()}
            </div>
            <div class="conversation-content">
                <div class="conversation-header-row">
                    <span class="conversation-name">${escapeHtml(conv.other_user_name)}</span>
                    ${conv.unread_count > 0 ? `<span class="unread-badge">${conv.unread_count}</span>` : ''}
                </div>
                <p class="conversation-preview">${escapeHtml(conv.last_message)}</p>
                <span class="conversation-time">${formatTime(conv.last_message_at)}</span>
            </div>
        </div>
    `).join('');
}

// Load a specific conversation
function loadConversation(conversationId) {
    if (!conversationId) {
        console.error('No conversation ID provided');
        return;
    }
    
    currentConversationId = conversationId;
    
    // Update active state in list
    document.querySelectorAll('.conversation-item').forEach(item => {
        item.classList.remove('active');
    });
    const activeItem = document.querySelector(`.conversation-item[onclick*="${conversationId}"]`);
    if (activeItem) {
        activeItem.classList.add('active');
    }
    
    // Show chat window
    const placeholder = document.getElementById('chat-placeholder');
    const active = document.getElementById('chat-active');
    if (placeholder) placeholder.style.display = 'none';
    if (active) active.style.display = 'flex';
    
    // Show loading state
    const messagesContainer = document.getElementById('messages-container');
    if (messagesContainer) {
        messagesContainer.innerHTML = '<div class="loading-state">Loading messages...</div>';
    }
    
    // Load messages
    fetch(`/api/fetch_messages.php?conversation_id=${conversationId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Messages data:', data); // Debug log
            if (data.success && data.messages) {
                console.log('Rendering', data.messages.length, 'messages');
                renderMessages(data.messages);
                updateChatHeader(conversationId);
            } else {
                console.error('Failed to load messages:', data);
                if (messagesContainer) {
                    messagesContainer.innerHTML = 
                        '<div class="error-state">Failed to load messages: ' + (data.message || 'Unknown error') + '</div>';
                }
            }
        })
        .catch(error => {
            console.error('Error loading messages:', error);
            if (messagesContainer) {
                messagesContainer.innerHTML = 
                    '<div class="error-state">Error loading messages. Check console for details.</div>';
            }
        });
}

// Render messages
function renderMessages(messages) {
    console.log('=== renderMessages called ===');
    console.log('Messages array:', messages);
    console.log('Messages count:', messages ? messages.length : 0);
    
    const container = document.getElementById('messages-container');
    if (!container) {
        console.error('❌ Messages container not found!');
        return;
    }
    
    console.log('✅ Container found:', container);
    
    if (!messages || messages.length === 0) {
        console.log('No messages, showing empty state');
        container.innerHTML = '<div class="empty-state">No messages yet. Start the conversation!</div>';
        lastMessageId = 0;
        return;
    }
    
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    console.log('Current user ID:', currentUserId);
    
    const messagesHTML = messages.map((msg, index) => {
        const isSent = msg.sender_id == currentUserId;
        console.log(`Message ${index}:`, msg.message, 'isSent:', isSent);
        return `
            <div class="message ${isSent ? 'message-sent' : 'message-received'}">
                <div class="message-bubble">
                    <p class="message-text">${escapeHtml(msg.message)}</p>
                    <span class="message-time">${formatMessageTime(msg.created_at)}</span>
                </div>
            </div>
        `;
    }).join('');
    
    console.log('Generated HTML length:', messagesHTML.length);
    container.innerHTML = messagesHTML;
    console.log('✅ Messages rendered to container');
    console.log('Container innerHTML length:', container.innerHTML.length);
    
    // Update last message ID
    if (messages.length > 0) {
        lastMessageId = messages[messages.length - 1].id;
        console.log('Last message ID:', lastMessageId);
    }
    
    // Scroll to bottom
    setTimeout(() => {
        scrollToBottom();
        console.log('Scrolled to bottom');
    }, 100);
}

// Update chat header with other user info
function updateChatHeader(conversationId) {
    fetch('/api/fetch_conversations.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const conv = data.conversations.find(c => c.id == conversationId);
                if (conv) {
                    document.getElementById('chat-other-user-name').textContent = conv.other_user_name;
                }
            }
        });
}

// Send message
document.getElementById('message-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const messageInput = document.getElementById('message-input');
    const message = messageInput.value.trim();
    
    if (!message || !currentConversationId) return;
    
    // Disable input
    messageInput.disabled = true;
    
    const formData = new FormData();
    formData.append('conversation_id', currentConversationId);
    formData.append('message', message);
    
    fetch('/api/send_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageInput.value = '';
            // Add message to UI immediately
            addMessageToUI(data.message);
            // Reload conversations to update last message
            loadConversations();
        } else {
            alert('Failed to send message: ' + (data.message || 'Unknown error'));
        }
        messageInput.disabled = false;
        messageInput.focus();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to send message');
        messageInput.disabled = false;
        messageInput.focus();
    });
});

// Add message to UI
function addMessageToUI(message) {
    const container = document.getElementById('messages-container');
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    const isSent = message.sender_id == currentUserId;
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${isSent ? 'message-sent' : 'message-received'}`;
    messageDiv.innerHTML = `
        <div class="message-bubble">
            <p class="message-text">${escapeHtml(message.message)}</p>
            <span class="message-time">${formatMessageTime(message.created_at)}</span>
        </div>
    `;
    
    container.appendChild(messageDiv);
    lastMessageId = message.id;
    scrollToBottom();
}

// Poll for new messages
function startPolling() {
    if (pollingInterval) clearInterval(pollingInterval);
    
    pollingInterval = setInterval(() => {
        if (currentConversationId) {
            pollNewMessages();
        }
        // Also refresh conversations list
        loadConversations();
    }, 3000);
}

// Poll for new messages in current conversation
function pollNewMessages() {
    if (!currentConversationId || !lastMessageId) return;
    
    fetch(`/api/fetch_messages.php?conversation_id=${currentConversationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.messages.length > 0) {
                const newMessages = data.messages.filter(msg => msg.id > lastMessageId);
                if (newMessages.length > 0) {
                    newMessages.forEach(msg => addMessageToUI(msg));
                    loadConversations(); // Update unread counts
                }
            }
        })
        .catch(error => console.error('Polling error:', error));
}

// Scroll to bottom
function scrollToBottom() {
    const container = document.getElementById('messages-container');
    container.scrollTop = container.scrollHeight;
}

// Utility functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatTime(timestamp) {
    const date = new Date(timestamp);
    const now = new Date();
    const diff = now - date;
    
    if (diff < 60000) return 'Just now';
    if (diff < 3600000) return Math.floor(diff / 60000) + 'm ago';
    if (diff < 86400000) return Math.floor(diff / 3600000) + 'h ago';
    if (diff < 604800000) return Math.floor(diff / 86400000) + 'd ago';
    
    return date.toLocaleDateString();
}

function formatMessageTime(timestamp) {
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (pollingInterval) clearInterval(pollingInterval);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

