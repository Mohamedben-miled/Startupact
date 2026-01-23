<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

session_destroy();
setFlashMessage('success', 'You have been logged out successfully.');
redirect('/index.php');

