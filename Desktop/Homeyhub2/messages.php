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
$isMessagesPage = true;
include __DIR__ . '/includes/header.php';

$autoOpenConversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
?>

<div class="messages-page-modern">
    <div class="messages-layout-modern">
        <!-- Left Column - Conversations (30%) -->
        <aside class="conversations-panel-modern">
            <div class="conversations-header-modern">
                <h2 class="conversations-title">Messages</h2>
            </div>
            <div id="conversations-list" class="conversations-list-modern">
                <div class="messages-loading-state">
                    <div class="loading-spinner"></div>
                    <p>Loading conversations...</p>
                </div>
            </div>
        </aside>
        
        <!-- Right Column - Chat Area (70%) -->
        <main class="chat-area-modern">
            <!-- Empty State (Default) -->
            <div id="chat-placeholder" class="chat-empty-state-modern">
                <div class="empty-state-content">
                    <div class="empty-state-icon">💬</div>
                    <h3 class="empty-state-title">Select a conversation to start messaging</h3>
                    <p class="empty-state-text">Choose a conversation from the list to view and send messages</p>
                </div>
            </div>
            
            <!-- Active Conversation -->
            <div id="chat-active" class="chat-active-modern" style="display: none;">
                <div class="chat-header-modern">
                    <div class="chat-header-user">
                        <div class="chat-user-avatar" id="chat-user-avatar">
                            <span id="chat-user-initial">U</span>
                        </div>
                        <div class="chat-header-info">
                            <h3 id="chat-other-user-name" class="chat-user-name">User Name</h3>
                            <span id="chat-other-user-status" class="chat-user-status">Active</span>
                        </div>
                    </div>
                </div>
                
                <div id="messages-container" class="messages-area-modern">
                    <div class="messages-loading-state">
                        <div class="loading-spinner"></div>
                        <p>Loading messages...</p>
                    </div>
                </div>
                
                <div class="message-input-wrapper-modern">
                    <form id="message-form" class="message-form-modern">
                        <input 
                            type="text" 
                            id="message-input" 
                            class="message-input-modern" 
                            placeholder="Type a message..." 
                            autocomplete="off"
                            maxlength="5000"
                        >
                        <button type="submit" class="message-send-btn-modern" aria-label="Send message">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Global state
let currentConversationId = <?php echo $autoOpenConversationId; ?>;
let pollingInterval = null;
let lastMessageId = 0;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Load conversations first
    loadConversations();
    
    // Wait for conversations to load, then open conversation
    setTimeout(() => {
        if (currentConversationId) {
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
            if (data.success) {
                renderConversations(data.conversations);
            } else {
                showConversationsError();
            }
        })
        .catch(error => {
            console.error('Error loading conversations:', error);
            showConversationsError();
        });
}

// Show user-friendly error state
function showConversationsError() {
    const list = document.getElementById('conversations-list');
    if (list) {
        list.innerHTML = `
            <div class="messages-error-state">
                <div class="error-icon">⚠️</div>
                <h3>We couldn't load your messages</h3>
                <p>Please try again in a moment</p>
                <button type="button" class="btn-retry" onclick="loadConversations()">Try Again</button>
            </div>
        `;
    }
}

// Render conversations list
function renderConversations(conversations) {
    const container = document.getElementById('conversations-list');
    
    if (!conversations || conversations.length === 0) {
        container.innerHTML = `
            <div class="messages-empty-state">
                <div class="empty-icon">💬</div>
                <h3>No conversations yet</h3>
                <p>Start a conversation by messaging a property owner</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = conversations.map(conv => {
        const initial = conv.other_user_name ? conv.other_user_name.charAt(0).toUpperCase() : 'U';
        const preview = conv.last_message || 'No messages yet';
        const isActive = conv.id === currentConversationId;
        
        return `
            <div class="conversation-item-modern ${isActive ? 'active' : ''}" 
                 onclick="loadConversation(${conv.id})">
                <div class="conversation-avatar-modern">
                    ${initial}
                </div>
                <div class="conversation-content-modern">
                    <div class="conversation-header-modern">
                        <span class="conversation-name-modern">${escapeHtml(conv.other_user_name || 'Unknown User')}</span>
                        ${conv.unread_count > 0 ? `<span class="unread-badge-modern">${conv.unread_count}</span>` : ''}
                        <span class="conversation-time-modern">${formatTime(conv.last_message_at || new Date())}</span>
                    </div>
                    <p class="conversation-preview-modern">${escapeHtml(preview)}</p>
                </div>
            </div>
        `;
    }).join('');
}

// Load a specific conversation
function loadConversation(conversationId) {
    if (!conversationId) {
        return;
    }
    
    currentConversationId = conversationId;
    
    // Update active state in list
    document.querySelectorAll('.conversation-item-modern').forEach(item => {
        item.classList.remove('active');
    });
    const activeItem = document.querySelector(`.conversation-item-modern[onclick*="${conversationId}"]`);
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
        messagesContainer.innerHTML = `
            <div class="messages-loading-state">
                <div class="loading-spinner"></div>
                <p>Loading messages...</p>
            </div>
        `;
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
            if (data.success && data.messages) {
                renderMessages(data.messages);
                updateChatHeader(conversationId);
            } else {
                showMessagesError();
            }
        })
        .catch(error => {
            console.error('Error loading messages:', error);
            showMessagesError();
        });
}

// Show user-friendly error state for messages
function showMessagesError() {
    const messagesContainer = document.getElementById('messages-container');
    if (messagesContainer) {
        messagesContainer.innerHTML = `
            <div class="messages-error-state">
                <div class="error-icon">⚠️</div>
                <h3>We couldn't load the messages</h3>
                <p>Please try again in a moment</p>
                <button type="button" class="btn-retry" onclick="loadConversation(${currentConversationId})">Try Again</button>
            </div>
        `;
    }
}

// Render messages
function renderMessages(messages) {
    const container = document.getElementById('messages-container');
    if (!container) {
        return;
    }
    
    if (!messages || messages.length === 0) {
        container.innerHTML = `
            <div class="messages-empty-state">
                <div class="empty-icon">💬</div>
                <h3>No messages yet</h3>
                <p>Start the conversation by sending a message</p>
            </div>
        `;
        lastMessageId = 0;
        return;
    }
    
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    
    const messagesHTML = messages.map((msg) => {
        const isSent = msg.sender_id == currentUserId;
        return `
            <div class="message-bubble-modern ${isSent ? 'message-sent-modern' : 'message-received-modern'}">
                <div class="bubble-content">
                    <p class="bubble-text">${escapeHtml(msg.message)}</p>
                    <span class="bubble-time">${formatMessageTime(msg.created_at)}</span>
                </div>
            </div>
        `;
    }).join('');
    
    container.innerHTML = messagesHTML;
    
    // Update last message ID
    if (messages.length > 0) {
        lastMessageId = messages[messages.length - 1].id;
    }
    
    // Scroll to bottom
    setTimeout(() => {
        scrollToBottom();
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
                    const userName = conv.other_user_name || 'Unknown User';
                    const initial = userName.charAt(0).toUpperCase();
                    
                    document.getElementById('chat-other-user-name').textContent = userName;
                    document.getElementById('chat-user-initial').textContent = initial;
                }
            }
        })
        .catch(error => {
            console.error('Error updating chat header:', error);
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
            // User-friendly error message
            const errorMsg = data.message || 'Failed to send message. Please try again.';
            showTemporaryError(errorMsg);
        }
        messageInput.disabled = false;
        messageInput.focus();
    })
    .catch(error => {
        console.error('Error:', error);
        showTemporaryError('Failed to send message. Please check your connection and try again.');
        messageInput.disabled = false;
        messageInput.focus();
    });
});

// Add message to UI
function addMessageToUI(message) {
    const container = document.getElementById('messages-container');
    if (!container) return;
    
    // Remove empty state if present
    const emptyState = container.querySelector('.messages-empty-state');
    if (emptyState) {
        emptyState.remove();
    }
    
    const currentUserId = <?php echo $_SESSION['user_id']; ?>;
    const isSent = message.sender_id == currentUserId;
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message-bubble-modern ${isSent ? 'message-sent-modern' : 'message-received-modern'}`;
    messageDiv.innerHTML = `
        <div class="bubble-content">
            <p class="bubble-text">${escapeHtml(message.message)}</p>
            <span class="bubble-time">${formatMessageTime(message.created_at)}</span>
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
        .catch(error => {
            // Silently handle polling errors - don't disrupt user experience
            console.error('Polling error:', error);
        });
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

// Show temporary error message
function showTemporaryError(message) {
    const errorDiv = document.createElement('div');
    errorDiv.className = 'message-error-toast';
    errorDiv.textContent = message;
    document.body.appendChild(errorDiv);
    
    setTimeout(() => {
        errorDiv.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        errorDiv.classList.remove('show');
        setTimeout(() => errorDiv.remove(), 300);
    }, 3000);
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (pollingInterval) clearInterval(pollingInterval);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

