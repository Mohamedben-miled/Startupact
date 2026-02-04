<?php
/**
 * Helper Functions
 * HomeyHub Real Estate Platform
 */

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT id, username, email, full_name, phone, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Check if user is admin
 */
function isAdmin() {
    $user = getCurrentUser();
    return $user && $user['role'] === 'admin';
}

/**
 * Sanitize input
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format price
 */
function formatPrice($price) {
    return number_format($price, 0, '.', ',') . ' DT';
}

/**
 * Format date
 */
function formatDate($date) {
    return date('d M Y', strtotime($date));
}

/**
 * Get property images
 */
function getPropertyImages($propertyId, $primaryOnly = false) {
    $db = getDBConnection();
    $sql = "SELECT * FROM property_images WHERE property_id = ?";
    
    if ($primaryOnly) {
        $sql .= " AND is_primary = 1";
    }
    
    $sql .= " ORDER BY is_primary DESC, display_order ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$propertyId]);
    return $stmt->fetchAll();
}

/**
 * Get primary image
 */
function getPrimaryImage($propertyId) {
    $images = getPropertyImages($propertyId, true);
    if (!empty($images)) {
        return $images[0]['image_path'];
    }
    
    // Fallback to first image
    $images = getPropertyImages($propertyId);
    if (!empty($images)) {
        return $images[0]['image_path'];
    }
    
    return '/public/images/no-image.jpg';
}

/**
 * Upload property image
 */
function uploadPropertyImage($file, $propertyId) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return false;
    }
    
    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return false;
    }
    
    // Create upload directory if it doesn't exist
    $uploadDir = UPLOAD_PATH . $propertyId . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $relativePath = UPLOAD_URL . $propertyId . '/' . $filename;
        
        // Save to database
        $db = getDBConnection();
        $stmt = $db->prepare("INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)");
        
        // Check if this is the first image (make it primary)
        $existingImages = getPropertyImages($propertyId);
        $isPrimary = empty($existingImages) ? 1 : 0;
        
        $stmt->execute([$propertyId, $relativePath, $isPrimary]);
        
        return $relativePath;
    }
    
    return false;
}

/**
 * Delete property image
 */
function deletePropertyImage($imageId) {
    $db = getDBConnection();
    
    // Get image path
    $stmt = $db->prepare("SELECT image_path FROM property_images WHERE id = ?");
    $stmt->execute([$imageId]);
    $image = $stmt->fetch();
    
    if ($image) {
        // Delete file
        $filepath = BASE_PATH . $image['image_path'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        
        // Delete from database
        $stmt = $db->prepare("DELETE FROM property_images WHERE id = ?");
        $stmt->execute([$imageId]);
        
        return true;
    }
    
    return false;
}

/**
 * Get property features
 */
function getPropertyFeatures($propertyId) {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT feature_name FROM property_features WHERE property_id = ? ORDER BY feature_name");
    $stmt->execute([$propertyId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return ['type' => $type, 'message' => $message];
    }
    return null;
}

/**
 * Generate pagination
 */
function paginate($currentPage, $totalPages, $baseUrl) {
    $html = '<div class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($currentPage - 1) . '" class="btn btn-secondary">Previous</a>';
    }
    
    // Page numbers
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i == $currentPage) {
            $html .= '<span class="btn btn-primary">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $baseUrl . '?page=' . $i . '" class="btn btn-secondary">' . $i . '</a>';
        }
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . '?page=' . ($currentPage + 1) . '" class="btn btn-secondary">Next</a>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Calculate rental revenue for a property
 * Returns array with: billing_type, rate, time_rented, total_revenue
 */
function calculateRentalRevenue($property) {
    // Only calculate for rented rent properties
    if ($property['listing_type'] !== 'rent' || $property['status'] !== 'rented' || empty($property['rented_since'])) {
        return null;
    }
    
    $billingType = $property['billing_type'] ?? 'monthly';
    $price = (float)$property['price'];
    $rentedSince = new DateTime($property['rented_since']);
    $now = new DateTime();
    
    $result = [
        'billing_type' => $billingType,
        'rate' => $price,
        'time_rented' => 0,
        'total_revenue' => 0
    ];
    
    if ($billingType === 'daily') {
        // Calculate full days
        $interval = $now->diff($rentedSince);
        $days = $interval->days;
        $result['time_rented'] = $days;
        $result['total_revenue'] = $days * $price;
    } else {
        // Calculate full months
        $years = $now->diff($rentedSince)->y;
        $months = $now->diff($rentedSince)->m;
        $totalMonths = ($years * 12) + $months;
        $result['time_rented'] = $totalMonths;
        $result['total_revenue'] = $totalMonths * $price;
    }
    
    return $result;
}

/**
 * Format rental rate display
 */
function formatRentalRate($billingType, $price) {
    if ($billingType === 'daily') {
        return formatPrice($price) . ' / day';
    } else {
        return formatPrice($price) . ' / month';
    }
}

/**
 * Format time rented display
 */
function formatTimeRented($billingType, $time) {
    if ($billingType === 'daily') {
        return $time . ' ' . ($time === 1 ? 'day' : 'days');
    } else {
        return $time . ' ' . ($time === 1 ? 'month' : 'months');
    }
}

/**
 * Calculate sales revenue for a sold property
 * Returns sale_price if available, otherwise returns 0
 */
function calculateSalesRevenue($property) {
    // Only calculate for sold sale properties
    if ($property['listing_type'] !== 'sale' || $property['status'] !== 'sold') {
        return null;
    }
    
    // Use sale_price if available, otherwise use original price
    $salePrice = !empty($property['sale_price']) ? (float)$property['sale_price'] : (float)$property['price'];
    
    return [
        'sale_price' => $salePrice,
        'sold_date' => $property['sold_date'] ?? null
    ];
}

