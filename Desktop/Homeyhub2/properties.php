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
                            <a href="#" onclick="event.preventDefault(); openPropertyPanel(<?php echo $property['id']; ?>);" class="property-card-link" style="text-decoration: none; color: inherit; cursor: pointer;">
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
                                <div class="property-card-actions">
                                    <button type="button" class="btn-message-owner" onclick="event.stopPropagation(); event.preventDefault(); messageOwner(<?php echo $property['user_id']; ?>, <?php echo $property['id']; ?>);" style="width: 100%;">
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

// Property Panel Functions (Same as Home Page)
let propertyPanelOpen = false;
let lastFocusableElement = null;

function openPropertyPanel(propertyId) {
    // Show overlay and panel
    const overlay = document.getElementById('property-panel-overlay');
    const panel = document.getElementById('property-details-panel');
    
    overlay.style.display = 'block';
    panel.style.display = 'block';
    
    // Disable body scroll
    document.body.style.overflow = 'hidden';
    propertyPanelOpen = true;
    
    // Load property data
    fetch('/api/get-property.php?id=' + propertyId)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                populatePropertyPanel(data.property);
                // Trigger animation
                setTimeout(() => {
                    overlay.classList.add('active');
                    panel.classList.add('active');
                }, 10);
                // Trap focus
                trapFocus(panel);
            } else {
                console.error('API Error:', data.message || 'Unknown error');
                alert('Failed to load property data: ' + (data.message || 'Unknown error'));
                closePropertyPanel();
            }
        })
        .catch(error => {
            console.error('Fetch Error:', error);
            alert('Failed to load property data. Please try again.');
            closePropertyPanel();
        });
}

function closePropertyPanel() {
    const overlay = document.getElementById('property-panel-overlay');
    const panel = document.getElementById('property-details-panel');
    
    overlay.classList.remove('active');
    panel.classList.remove('active');
    
    // Re-enable body scroll after animation
    setTimeout(() => {
        overlay.style.display = 'none';
        panel.style.display = 'none';
        document.body.style.overflow = '';
        propertyPanelOpen = false;
        releaseFocus();
    }, 350);
}

function populatePropertyPanel(property) {
    // Title and basic info
    document.getElementById('panel-header-title').textContent = property.title || '';
    document.getElementById('panel-title-text').textContent = property.title || '';
    document.getElementById('panel-price').textContent = formatPrice(property.price) || '';
    document.getElementById('panel-location').textContent = (property.address || '') + ', ' + (property.city || '');
    document.getElementById('panel-status').textContent = property.status ? property.status.charAt(0).toUpperCase() + property.status.slice(1) : 'Active';
    document.getElementById('panel-status').className = 'panel-status-badge ' + (property.status || 'active');
    document.getElementById('panel-listing-type').textContent = property.listing_type ? property.listing_type.toUpperCase() : '';
    document.getElementById('panel-listing-type').className = 'panel-listing-badge ' + (property.listing_type || '');
    
    // Stats
    document.getElementById('panel-bedrooms').textContent = property.bedrooms || '0';
    document.getElementById('panel-bathrooms').textContent = property.bathrooms || '0';
    document.getElementById('panel-area').textContent = (property.area || '0') + ' m²';
    
    // Description
    document.getElementById('panel-description').textContent = property.description || 'No description available.';
    
    // Features
    const featuresList = document.getElementById('panel-features');
    featuresList.innerHTML = '';
    if (property.features && property.features.trim()) {
        const features = property.features.split('\n').filter(f => f.trim());
        if (features.length > 0) {
            features.forEach(feature => {
                const li = document.createElement('li');
                li.textContent = feature.trim();
                featuresList.appendChild(li);
            });
        } else {
            featuresList.innerHTML = '<li class="no-features">No features listed</li>';
        }
    } else {
        featuresList.innerHTML = '<li class="no-features">No features listed</li>';
    }
    
    // Images carousel
    const imagesContainer = document.getElementById('panel-images');
    imagesContainer.innerHTML = '';
    
    if (property.images && property.images.length > 0) {
        property.images.forEach((image, index) => {
            const img = document.createElement('img');
            img.src = image.image_path;
            img.alt = property.title;
            img.className = 'panel-image' + (index === 0 ? ' active' : '');
            img.onclick = () => showPanelImage(index);
            imagesContainer.appendChild(img);
        });
        
        // Thumbnails
        const thumbsContainer = document.getElementById('panel-thumbnails');
        thumbsContainer.innerHTML = '';
        property.images.forEach((image, index) => {
            const thumb = document.createElement('img');
            thumb.src = image.image_path;
            thumb.alt = 'Thumbnail ' + (index + 1);
            thumb.className = 'panel-thumb' + (index === 0 ? ' active' : '');
            thumb.onclick = () => showPanelImage(index);
            thumbsContainer.appendChild(thumb);
        });
        
        document.getElementById('panel-image-counter').textContent = '1 / ' + property.images.length;
        window.panelImages = property.images;
        window.currentPanelImage = 0;
    } else {
        imagesContainer.innerHTML = '<div class="panel-no-image">No images available</div>';
        document.getElementById('panel-thumbnails').innerHTML = '';
        document.getElementById('panel-image-counter').textContent = '';
    }
    
    // Set action links
    const propertyId = property.id;
    document.getElementById('panel-view-btn').href = '/property.php?id=' + propertyId;
    <?php if (isLoggedIn()): ?>
    if (property.user_id && property.user_id != <?php echo $_SESSION['user_id']; ?>) {
        document.getElementById('panel-message-btn').href = '/messages.php?start_conversation=' + property.user_id + '&property_id=' + propertyId;
        document.getElementById('panel-message-btn').style.display = 'inline-flex';
    } else {
        document.getElementById('panel-message-btn').style.display = 'none';
    }
    <?php else: ?>
    document.getElementById('panel-message-btn').style.display = 'none';
    <?php endif; ?>
}

function showPanelImage(index) {
    const images = document.querySelectorAll('#panel-images .panel-image');
    const thumbs = document.querySelectorAll('#panel-thumbnails .panel-thumb');
    
    images.forEach((img, i) => {
        img.classList.toggle('active', i === index);
    });
    
    thumbs.forEach((thumb, i) => {
        thumb.classList.toggle('active', i === index);
    });
    
    if (window.panelImages) {
        document.getElementById('panel-image-counter').textContent = (index + 1) + ' / ' + window.panelImages.length;
    }
    window.currentPanelImage = index;
}

function formatPrice(price) {
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price) + ' DT';
}

function trapFocus(element) {
    const focusableElements = element.querySelectorAll(
        'a[href], button, textarea, input[type="text"], input[type="radio"], input[type="checkbox"], select'
    );
    const firstFocusable = focusableElements[0];
    const lastFocusable = focusableElements[focusableElements.length - 1];
    
    element.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
            if (e.shiftKey) {
                if (document.activeElement === firstFocusable) {
                    e.preventDefault();
                    lastFocusable.focus();
                }
            } else {
                if (document.activeElement === lastFocusable) {
                    e.preventDefault();
                    firstFocusable.focus();
                }
            }
        }
        if (e.key === 'Escape') {
            closePropertyPanel();
        }
    });
    
    if (firstFocusable) firstFocusable.focus();
}

function releaseFocus() {
    // Focus will return naturally
}

// Close panel on overlay click
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('property-panel-overlay');
    if (overlay) {
        overlay.addEventListener('click', function() {
            if (propertyPanelOpen) {
                closePropertyPanel();
            }
        });
    }
    
    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && propertyPanelOpen) {
            closePropertyPanel();
        }
    });
});
</script>

<!-- Property Details Panel (Same as Home Page) -->
<div id="property-panel-overlay" class="property-panel-overlay" style="display: none;"></div>
<div id="property-details-panel" class="property-details-panel" style="display: none;">
    <div class="property-panel-header">
        <h2 id="panel-header-title">Property Details</h2>
        <button type="button" class="property-panel-close" onclick="closePropertyPanel()" aria-label="Close panel">×</button>
    </div>
    
    <div class="property-panel-content">
        <!-- Images Carousel -->
        <div class="panel-images-section">
            <div id="panel-images" class="panel-images-main"></div>
            <div id="panel-thumbnails" class="panel-thumbnails"></div>
            <div id="panel-image-counter" class="panel-image-counter"></div>
        </div>
        
        <!-- Property Info -->
        <div class="panel-info-section">
            <div class="panel-price-row">
                <span id="panel-price" class="panel-price">0 DT</span>
                <span id="panel-listing-type" class="panel-listing-badge"></span>
                <span id="panel-status" class="panel-status-badge"></span>
            </div>
            
            <h3 id="panel-title-text" class="panel-title-text"></h3>
            <p id="panel-location" class="panel-location-text"></p>
            
            <div class="panel-stats">
                <div class="panel-stat-item">
                    <span class="panel-stat-label">Bedrooms</span>
                    <span id="panel-bedrooms" class="panel-stat-value">0</span>
                </div>
                <div class="panel-stat-item">
                    <span class="panel-stat-label">Bathrooms</span>
                    <span id="panel-bathrooms" class="panel-stat-value">0</span>
                </div>
                <div class="panel-stat-item">
                    <span class="panel-stat-label">Area</span>
                    <span id="panel-area" class="panel-stat-value">0 m²</span>
                </div>
            </div>
        </div>
        
        <!-- Description -->
        <div class="panel-section">
            <h3 class="panel-section-title">Description</h3>
            <p id="panel-description" class="panel-description"></p>
        </div>
        
        <!-- Features -->
        <div class="panel-section">
            <h3 class="panel-section-title">Features</h3>
            <ul id="panel-features" class="panel-features-list"></ul>
        </div>
        
        <!-- Actions -->
        <div class="panel-actions-section">
            <a href="#" id="panel-message-btn" class="panel-action-btn panel-action-message">Message Owner</a>
            <a href="#" id="panel-view-btn" class="panel-action-btn panel-action-view" target="_blank">View Full Page</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>


