    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="footer-content">
            <div class="footer-logo">
                <img src="/public/images/logoh.png" alt="<?php echo SITE_NAME; ?>" class="footer-logo-img">
                <span class="footer-brand"><?php echo SITE_NAME; ?></span>
            </div>
            
            <div class="footer-links-grid">
                <div class="footer-links-group">
                    <h4 class="footer-links-heading">Navigation</h4>
                    <ul class="footer-links">
                        <li><a href="/index.php">Home</a></li>
                        <li><a href="/properties.php">Properties</a></li>
                    </ul>
                </div>
                
                <div class="footer-links-group">
                    <h4 class="footer-links-heading">Account</h4>
                    <ul class="footer-links">
                        <?php if (isLoggedIn()): ?>
                            <li><a href="/my-properties.php">My Listings</a></li>
                        <?php else: ?>
                            <li><a href="/login.php">Login</a></li>
                            <li><a href="/register.php">Sign Up</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="footer-links-group">
                    <h4 class="footer-links-heading">Legal</h4>
                    <ul class="footer-links">
                        <li><a href="/contact.php">Contact</a></li>
                        <li><a href="/privacy.php">Privacy Policy</a></li>
                        <li><a href="/terms.php">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-copyright">
                <p>© 2026 <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Chat Widget -->
    <div class="chat-widget">
        <button class="chat-toggle" id="chatToggle">💬</button>
        <div class="chat-container" id="chatContainer">
            <div class="chat-header">
                <h3>Chat Support</h3>
                <button class="chat-close" id="chatClose">×</button>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="message assistant">
                    Hello! How can I help you find your perfect property?
                </div>
            </div>
            <div class="chat-input-container">
                <input type="text" class="chat-input" id="chatInput" placeholder="Type your message...">
                <button class="chat-send" id="chatSend">Send</button>
            </div>
        </div>
    </div>

    <script>
        // Chat widget functionality
        const chatToggle = document.getElementById('chatToggle');
        const chatContainer = document.getElementById('chatContainer');
        const chatClose = document.getElementById('chatClose');
        const chatInput = document.getElementById('chatInput');
        const chatSend = document.getElementById('chatSend');
        const chatMessages = document.getElementById('chatMessages');

        if (chatToggle) {
            chatToggle.addEventListener('click', () => {
                chatContainer.classList.toggle('active');
            });
        }

        if (chatClose) {
            chatClose.addEventListener('click', () => {
                chatContainer.classList.remove('active');
            });
        }

        function addMessage(text, isUser = false) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isUser ? 'user' : 'assistant'}`;
            messageDiv.textContent = text;
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        if (chatSend && chatInput) {
            chatSend.addEventListener('click', () => {
                const message = chatInput.value.trim();
                if (message) {
                    addMessage(message, true);
                    chatInput.value = '';
                    
                    // Simple auto-response (can be replaced with actual API)
                    setTimeout(() => {
                        addMessage("Thank you for your message! Our team will get back to you soon.");
                    }, 1000);
                }
            });

            chatInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    chatSend.click();
                }
            });
        }
    </script>
</body>
</html>
