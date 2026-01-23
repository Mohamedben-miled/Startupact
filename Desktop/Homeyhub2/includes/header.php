<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

$currentUser = getCurrentUser();
$flashMessage = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Preload hero image (also reused in footer) to avoid flash on refresh -->
    <link rel="preload" as="image" href="/public/images/herose.png">
    <link rel="stylesheet" href="/public/assets/css/style.css">
    <?php if (basename($_SERVER['PHP_SELF']) === 'index.php'): ?>
    <link rel="stylesheet" href="/public/assets/css/homepage-exact.css">
    <?php endif; ?>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places"></script>
</head>
<body class="<?php 
    $bodyClass = '';
    if (isset($isPropertiesPage) && $isPropertiesPage) $bodyClass = 'properties-page';
    if (isset($isMyPropertiesPage) && $isMyPropertiesPage) $bodyClass = 'my-properties-page';
    echo $bodyClass;
?>">
    <header class="site-header <?php 
        $headerClass = '';
        if (isset($isPropertiesPage) && $isPropertiesPage) $headerClass = 'site-header-solid';
        if (isset($isMyPropertiesPage) && $isMyPropertiesPage) $headerClass = 'site-header-dashboard';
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

