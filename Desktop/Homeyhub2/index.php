<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDBConnection();

// Get featured properties
$stmt = $db->prepare("
    SELECT p.*, u.full_name as owner_name, 
           (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM properties p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.status = 'active' AND p.featured = 1
    ORDER BY p.created_at DESC
    LIMIT 3
");
$stmt->execute();
$featuredProperties = $stmt->fetchAll();

// Get properties for map
$stmt = $db->prepare("
    SELECT p.*, p.latitude, p.longitude,
           (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM properties p
    WHERE p.status = 'active' AND p.latitude IS NOT NULL AND p.longitude IS NOT NULL
    LIMIT 50
");
$stmt->execute();
$mapProperties = $stmt->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-exact">
    <div class="hero-bg-wrapper">
        <img src="/public/images/herose.png" alt="City Skyline" class="hero-bg-img">
        <div class="hero-gradient-overlay"></div>
    </div>
    
    <div class="hero-content-exact">
        <div class="container-hero">
            <h1 class="hero-headline">Find Your Next Home, Smarter.</h1>
            <p class="hero-subheadline">Search with ease or let our AI assistant help you find the perfect place.</p>
            
            <div class="hero-buttons">
                <a href="/add-property.php" class="btn-post-property">Post a Property</a>
                <a href="/my-properties.php" class="btn-my-listings">My Listings</a>
            </div>
            
            <!-- Search Bar Card -->
            <div class="search-card">
                <form method="GET" action="/properties.php" class="search-form-exact">
                    <div class="search-field-wrapper">
                        <span class="search-icon-field">📍</span>
                        <input type="text" name="search" placeholder="Location" class="search-input" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                    </div>
                    
                    <div class="search-field-wrapper">
                        <span class="search-icon-field">🏢</span>
                        <select name="property_type" class="search-select">
                            <option value="">Property Type</option>
                            <option value="apartment">Apartment</option>
                            <option value="house">House</option>
                            <option value="villa">Villa</option>
                            <option value="land">Land</option>
                            <option value="commercial">Commercial</option>
                            <option value="office">Office</option>
                        </select>
                    </div>
                    
                    <div class="search-field-wrapper">
                        <span class="search-icon-field">💰</span>
                        <select name="max_price" class="search-select">
                            <option value="">Max Budget</option>
                            <option value="500">500 DT</option>
                            <option value="1000">1,000 DT</option>
                            <option value="2000">2,000 DT</option>
                            <option value="5000">5,000 DT</option>
                            <option value="10000">10,000 DT</option>
                            <option value="50000">50,000 DT</option>
                            <option value="100000">100,000 DT</option>
                        </select>
                    </div>
                    
                    <div class="search-toggle-pill">
                        <button type="button" class="pill-btn <?php echo (!isset($_GET['listing_type']) || $_GET['listing_type'] === 'rent') ? 'pill-active' : ''; ?>" data-value="rent">Rent</button>
                        <button type="button" class="pill-btn <?php echo (isset($_GET['listing_type']) && $_GET['listing_type'] === 'sale') ? 'pill-active' : ''; ?>" data-value="sale">Buy</button>
                        <input type="hidden" name="listing_type" id="listing_type_hidden" value="<?php echo htmlspecialchars($_GET['listing_type'] ?? 'rent'); ?>">
                    </div>
                    
                    <button type="submit" class="btn-search-submit">Search</button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Main Content Area -->
<div class="main-content-exact">
    <div class="container-main">
        <div class="two-column-layout">
            <!-- Left: Featured Properties -->
            <section class="featured-section-exact">
                <h2 class="section-heading">Featured Properties</h2>
                <div class="properties-grid-exact">
                    <?php if (!empty($featuredProperties)): ?>
                        <?php foreach ($featuredProperties as $property): ?>
                            <div class="property-card-exact">
                                <a href="/property.php?id=<?php echo $property['id']; ?>" class="property-link">
                                    <div class="property-image-exact">
                                        <?php if ($property['primary_image']): ?>
                                            <img src="<?php echo htmlspecialchars($property['primary_image']); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
                                        <?php else: ?>
                                            <div class="no-image-placeholder">No Image</div>
                                        <?php endif; ?>
                                        <span class="property-tag <?php echo $property['listing_type'] === 'rent' ? 'tag-rent' : 'tag-sale'; ?>">
                                            <?php echo $property['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?>
                                        </span>
                                    </div>
                                    <div class="property-details-exact">
                                        <h3 class="property-title-exact"><?php echo htmlspecialchars($property['title']); ?></h3>
                                        <p class="property-location-exact"><?php echo htmlspecialchars($property['city']); ?></p>
                                        <div class="property-price-exact">
                                            <?php echo formatPrice($property['price']); ?>
                                            <?php if ($property['listing_type'] === 'rent'): ?>
                                                <span class="price-suffix">/month</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="property-specs-exact">
                                            <?php if ($property['bedrooms'] > 0): ?>
                                                <span><?php echo $property['bedrooms']; ?> Bed</span>
                                            <?php endif; ?>
                                            <?php if ($property['bathrooms'] > 0): ?>
                                                <span><?php echo $property['bathrooms']; ?> Bath</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p class="empty-text">No featured properties yet. Add your first property!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
            
            <!-- Right: Explore the Map -->
            <section class="map-section-exact">
                <h2 class="section-heading">Explore the Map</h2>
                <div class="map-container-exact" id="exploreMapExact">
                    <!-- Map will be initialized here -->
                </div>
                <div class="map-chat-bubble-exact">
                    <p>Hi <?php echo isLoggedIn() ? htmlspecialchars(explode(' ', getCurrentUser()['full_name'])[0]) : 'Guest'; ?>! Need help finding a home?</p>
                    <span class="chat-notification">1</span>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
// Toggle buttons for Rent/Buy
document.querySelectorAll('.pill-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.pill-btn').forEach(b => b.classList.remove('pill-active'));
        this.classList.add('pill-active');
        document.getElementById('listing_type_hidden').value = this.dataset.value;
    });
});

// Initialize map
function initExploreMapExact() {
    const mapElement = document.getElementById('exploreMapExact');
    if (!mapElement) return;
    
    const properties = <?php echo json_encode($mapProperties); ?>;
    
    if (typeof google === 'undefined' || !google.maps) {
        console.error('Google Maps API not loaded');
        return;
    }
    
    const map = new google.maps.Map(mapElement, {
        center: { lat: 36.8065, lng: 10.1815 },
        zoom: 12,
        styles: [
            {
                featureType: 'poi',
                elementType: 'labels',
                stylers: [{ visibility: 'off' }]
            }
        ]
    });
    
    if (properties && properties.length > 0) {
        const bounds = new google.maps.LatLngBounds();
        
        properties.forEach(property => {
            if (property.latitude && property.longitude) {
                const position = {
                    lat: parseFloat(property.latitude),
                    lng: parseFloat(property.longitude)
                };
                
                const marker = new google.maps.Marker({
                    position: position,
                    map: map,
                    icon: {
                        url: property.listing_type === 'rent' 
                            ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                            : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png',
                        scaledSize: new google.maps.Size(32, 32)
                    }
                });
                
                bounds.extend(position);
            }
        });
        
        if (properties.length > 0) {
            map.fitBounds(bounds);
        }
    }
}

if (typeof google !== 'undefined' && google.maps) {
    initExploreMapExact();
} else {
    window.addEventListener('load', initExploreMapExact);
}
</script>

<!-- Popular Locations -->
<section class="home-locations-compact">
    <div class="container-main">
        <h2 class="section-heading">Popular locations</h2>
        <div class="locations-row">
            <a class="location-pill" href="/properties.php?city=<?php echo urlencode('La Marsa'); ?>">La Marsa</a>
            <a class="location-pill" href="/properties.php?city=<?php echo urlencode('Aouina'); ?>">Aouina</a>
            <a class="location-pill" href="/properties.php?city=<?php echo urlencode('Lac 2'); ?>">Lac 2</a>
            <a class="location-pill" href="/properties.php?city=<?php echo urlencode('City Center'); ?>">City Center</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
