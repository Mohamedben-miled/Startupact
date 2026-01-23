<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDBConnection();

// Get filter parameters
$search = sanitize($_GET['search'] ?? '');
$listingType = sanitize($_GET['listing_type'] ?? '');
$propertyType = sanitize($_GET['property_type'] ?? '');
$city = sanitize($_GET['city'] ?? '');
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : null;

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * PROPERTIES_PER_PAGE;

// Build query
$sql = "SELECT p.*, u.full_name as owner_name,
        (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
        FROM properties p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.status = 'active'";
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.address LIKE ? OR p.city LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if (!empty($listingType)) {
    $sql .= " AND p.listing_type = ?";
    $params[] = $listingType;
}

if (!empty($propertyType)) {
    $sql .= " AND p.property_type = ?";
    $params[] = $propertyType;
}

if (!empty($city)) {
    $sql .= " AND p.city LIKE ?";
    $params[] = "%$city%";
}

if ($minPrice !== null) {
    $sql .= " AND p.price >= ?";
    $params[] = $minPrice;
}

if ($maxPrice !== null) {
    $sql .= " AND p.price <= ?";
    $params[] = $maxPrice;
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM (" . str_replace("SELECT p.*, u.full_name as owner_name,", "SELECT p.id,", $sql) . ") as count_query";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$totalProperties = $countStmt->fetch()['total'];
$totalPages = ceil($totalProperties / PROPERTIES_PER_PAGE);

// Get properties
$sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = PROPERTIES_PER_PAGE;
$params[] = $offset;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();

$pageTitle = 'Properties';
$isPropertiesPage = true;
include __DIR__ . '/includes/header.php';
?>

<div class="properties-page-wrapper">
    <div class="properties-header">
        <h1>Browse Properties</h1>
        <p class="properties-count">Found <?php echo $totalProperties; ?> properties</p>
    </div>

    <div class="properties-layout">
        <!-- Filters Sidebar -->
        <aside class="filters-sidebar">
            <form method="GET" action="/properties.php" class="filters-form">
                <div class="filter-section">
                    <label class="filter-section-label">Search</label>
                    <input type="text" name="search" placeholder="Location, property type..." value="<?php echo htmlspecialchars($search); ?>" class="filter-input">
                </div>

                <div class="filter-section">
                    <label class="filter-section-label">Type</label>
                    <select name="listing_type" class="filter-select">
                        <option value="">All</option>
                        <option value="rent" <?php echo ($listingType === 'rent') ? 'selected' : ''; ?>>For Rent</option>
                        <option value="sale" <?php echo ($listingType === 'sale') ? 'selected' : ''; ?>>For Sale</option>
                    </select>
                </div>

                <div class="filter-section">
                    <label class="filter-section-label">Property Type</label>
                    <select name="property_type" class="filter-select">
                        <option value="">All</option>
                        <option value="apartment" <?php echo ($propertyType === 'apartment') ? 'selected' : ''; ?>>Apartment</option>
                        <option value="house" <?php echo ($propertyType === 'house') ? 'selected' : ''; ?>>House</option>
                        <option value="villa" <?php echo ($propertyType === 'villa') ? 'selected' : ''; ?>>Villa</option>
                        <option value="land" <?php echo ($propertyType === 'land') ? 'selected' : ''; ?>>Land</option>
                        <option value="commercial" <?php echo ($propertyType === 'commercial') ? 'selected' : ''; ?>>Commercial</option>
                        <option value="office" <?php echo ($propertyType === 'office') ? 'selected' : ''; ?>>Office</option>
                    </select>
                </div>

                <div class="filter-section">
                    <label class="filter-section-label">City</label>
                    <input type="text" name="city" placeholder="City name..." value="<?php echo htmlspecialchars($city); ?>" class="filter-input">
                </div>

                <div class="filter-section">
                    <label class="filter-section-label">Price Range</label>
                    <div class="price-range">
                        <input type="number" name="min_price" placeholder="Min" value="<?php echo $minPrice !== null ? $minPrice : ''; ?>" class="filter-input">
                        <span class="price-separator">—</span>
                        <input type="number" name="max_price" placeholder="Max" value="<?php echo $maxPrice !== null ? $maxPrice : ''; ?>" class="filter-input">
                    </div>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-filter-search">Search</button>
                    <a href="/properties.php" class="btn-filter-clear">Clear</a>
                </div>
            </form>
        </aside>

        <!-- Properties Results -->
        <main class="properties-results">
            <?php if (empty($properties)): ?>
                <div class="no-results">
                    <h2>No properties found</h2>
                    <p>Try adjusting your search filters</p>
                </div>
            <?php else: ?>
                <div class="properties-grid-refined">
                    <?php foreach ($properties as $property): ?>
                        <article class="property-card-refined">
                            <a href="/property.php?id=<?php echo $property['id']; ?>" class="property-card-link" style="text-decoration: none; color: inherit;">
                                <div class="property-image-refined">
                                    <?php if ($property['primary_image']): ?>
                                        <img src="<?php echo htmlspecialchars($property['primary_image']); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
                                    <?php else: ?>
                                        <div class="property-image-placeholder"></div>
                                    <?php endif; ?>
                                    <span class="property-badge-refined <?php echo $property['listing_type']; ?>">
                                        <?php echo $property['listing_type'] === 'rent' ? 'Rent' : 'Sale'; ?>
                                    </span>
                                </div>
                                <div class="property-content-refined">
                                    <div class="property-price-refined"><?php echo formatPrice($property['price']); ?></div>
                                    <h2 class="property-title-refined"><?php echo htmlspecialchars($property['title']); ?></h2>
                                    <p class="property-location-refined"><?php echo htmlspecialchars($property['city']); ?></p>
                                    <div class="property-specs-refined">
                                        <?php if ($property['bedrooms'] > 0): ?>
                                            <span class="spec-item"><?php echo $property['bedrooms']; ?> Bed</span>
                                        <?php endif; ?>
                                        <?php if ($property['bathrooms'] > 0): ?>
                                            <span class="spec-item"><?php echo $property['bathrooms']; ?> Bath</span>
                                        <?php endif; ?>
                                        <?php if ($property['area'] > 0): ?>
                                            <span class="spec-item"><?php echo $property['area']; ?> m²</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                            <?php if (isLoggedIn() && isset($property['user_id']) && $property['user_id'] != $_SESSION['user_id']): ?>
                                <div style="padding: 12px 20px; border-top: 1px solid #f1f5f9;">
                                    <button type="button" class="btn-message-owner" onclick="event.stopPropagation(); messageOwner(<?php echo $property['user_id']; ?>, <?php echo $property['id']; ?>);" style="width: 100%;">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                        Message Owner
                                    </button>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination-wrapper">
                        <?php echo paginate($page, $totalPages, '/properties.php'); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
function messageOwner(ownerId, propertyId) {
    if (!ownerId) {
        alert('Invalid owner ID');
        return;
    }
    
    const formData = new FormData();
    formData.append('receiver_id', ownerId);
    
    fetch('/api/start_conversation.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = '/messages.php?conversation_id=' + data.conversation_id;
        } else {
            alert('Error: ' + (data.message || 'Failed to start conversation'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to start conversation');
    });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

