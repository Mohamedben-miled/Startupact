<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

$currentUser = getCurrentUser();
$flashMessage = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php if (basename($_SERVER['PHP_SELF']) === 'index.php'): ?>
    <!-- Preload hero image only on homepage where it's actually used -->
    <link rel="preload" as="image" href="/public/images/herose.png" fetchpriority="high">
    <?php endif; ?>
    <link rel="stylesheet" href="/public/assets/css/style.css">
    <?php if (basename($_SERVER['PHP_SELF']) === 'index.php'): ?>
    <link rel="stylesheet" href="/public/assets/css/homepage-exact.css">
    <?php endif; ?>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places,marker&callback=initGoogleMaps" async defer></script>
    <script>
        // Theme System - Single Source of Truth: data-theme on <html>
        (function() {
            // Get saved theme preference, default to dark
            const savedTheme = localStorage.getItem('theme') || 'dark';
            
            // Apply theme immediately to prevent flash
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
        
        // Theme toggle function - global
        window.toggleTheme = function() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Update attribute
            html.setAttribute('data-theme', newTheme);
            
            // Save preference
            localStorage.setItem('theme', newTheme);
            
            console.log('Switched to', newTheme.toUpperCase(), 'mode');
        };
        
        // Initialize toggle button
        function initThemeToggle() {
            const themeToggle = document.getElementById('themeToggle');
            if (themeToggle) {
                // Remove any existing listeners by cloning
                const newButton = themeToggle.cloneNode(true);
                themeToggle.parentNode.replaceChild(newButton, themeToggle);
                
                // Add click listener
                newButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    window.toggleTheme();
                });
            }
        }
        
        // Initialize when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initThemeToggle);
        } else {
            initThemeToggle();
        }
        
        // Global callback for Google Maps API
        function initGoogleMaps() {
            window.googleMapsLoaded = true;
            // Trigger custom event for map initialization
            window.dispatchEvent(new Event('googlemapsloaded'));
        }
        
        // Handle API load errors
        window.gm_authFailure = function() {
            console.error('Google Maps API authentication failed. Please check your API key.');
            const mapContainer = document.getElementById('exploreMapExact');
            if (mapContainer) {
                mapContainer.innerHTML = '<div style="padding: 20px; text-align: center; color: #666;"><p>Unable to load map. Please check API key configuration.</p></div>';
            }
        };
    </script>
</head>
<body class="<?php 
    $bodyClass = '';
    if (isset($isPropertiesPage) && $isPropertiesPage) $bodyClass = 'properties-page';
    if (isset($isMyPropertiesPage) && $isMyPropertiesPage) $bodyClass = 'my-properties-page';
    if (isset($isMessagesPage) && $isMessagesPage) $bodyClass = 'messages-page';
    echo $bodyClass;
?>">
    <header class="site-header <?php 
        $headerClass = '';
        if (isset($isPropertiesPage) && $isPropertiesPage) $headerClass = 'site-header-solid';
        if (isset($isMyPropertiesPage) && $isMyPropertiesPage) $headerClass = 'site-header-dashboard';
        if (isset($isMessagesPage) && $isMessagesPage) $headerClass = 'site-header-dashboard';
        echo $headerClass;
    ?>">
        <div class="container">
            <nav class="navbar">
                <div class="navbar-brand">
                    <a href="/index.php">
                        <img src="/public/images/logoh.png" alt="<?php echo SITE_NAME; ?>" style="height: 40px; margin-right: 0.5rem;">
                        <?php echo SITE_NAME; ?>
                    </a>
                </div>
                <div class="navbar-menu">
                    <a href="/index.php" class="nav-link">Home</a>
                    <a href="/properties.php" class="nav-link">Properties</a>
                    <?php if (isLoggedIn()): ?>
                        <a href="/my-properties.php" class="nav-link">My Listings</a>
                        <a href="/messages.php" class="nav-link">Messages</a>
                        <div class="user-menu">
                            <span class="user-name">Hello, <?php echo htmlspecialchars(explode(' ', $currentUser['full_name'])[0]); ?></span>
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="/login.php" class="nav-link">Login</a>
                        <a href="/register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                    <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">
                        <span class="theme-icon-light">☀️</span>
                        <span class="theme-icon-dark">🌙</span>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <main>
        <?php if ($flashMessage): ?>
            <div class="alert alert-<?php echo $flashMessage['type']; ?>">
                <?php echo htmlspecialchars($flashMessage['message']); ?>
            </div>
        <?php endif; ?>

