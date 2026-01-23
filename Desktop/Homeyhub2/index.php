<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDBConnection();

// Get featured properties (4-6 for better visual impact)
$stmt = $db->prepare("
    SELECT p.*, u.full_name as owner_name, 
           (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM properties p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.status = 'active' AND p.featured = 1
    ORDER BY p.created_at DESC
    LIMIT 6
");
$stmt->execute();
$featuredProperties = $stmt->fetchAll();

// Get featured properties for map (only show featured listings on map)
$stmt = $db->prepare("
    SELECT p.*, p.latitude, p.longitude,
           (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM properties p
    WHERE p.status = 'active' AND p.featured = 1 AND p.latitude IS NOT NULL AND p.longitude IS NOT NULL
    ORDER BY p.created_at DESC
    LIMIT 6
");
$stmt->execute();
$mapProperties = $stmt->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-exact">
    <div class="hero-bg-wrapper">
        <div class="hero-gradient-overlay"></div>
    </div>
    
    <div class="hero-content-exact">
        <div class="container-hero">
            <h1 class="hero-headline">Find Your Next Home, Smarter.</h1>
            <p class="hero-subheadline">Discover your perfect property with ease</p>
            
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
            
            <div class="hero-buttons">
                <button type="button" class="btn-post-property" onclick="openAddModal()">Post a Property</button>
                <a href="/my-properties.php" class="btn-my-listings">My Listings</a>
            </div>
        </div>
    </div>
</section>

<!-- Featured Properties Section (Clean Two-Column: Listings + Map) -->
<section class="featured-properties-section">
    <div class="featured-section-container">
        <h2 class="featured-section-heading">Featured Properties</h2>
        <div class="featured-layout-clean">
            <!-- Listings Column (70% - Primary Focus) -->
            <div class="featured-listings-clean">
                <div class="featured-grid-clean">
                    <?php if (!empty($featuredProperties)): ?>
                        <?php foreach ($featuredProperties as $property): ?>
                            <article class="featured-card-clean" data-property-id="<?php echo $property['id']; ?>" 
                                     data-lat="<?php echo htmlspecialchars($property['latitude'] ?? ''); ?>" 
                                     data-lng="<?php echo htmlspecialchars($property['longitude'] ?? ''); ?>">
                                <a href="#" onclick="event.preventDefault(); openPropertyPanel(<?php echo $property['id']; ?>);" class="featured-card-link">
                                    <div class="featured-card-image">
                                        <?php if ($property['primary_image']): ?>
                                            <img src="<?php echo htmlspecialchars($property['primary_image']); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
                                        <?php else: ?>
                                            <div class="featured-card-no-image">No Image</div>
                                        <?php endif; ?>
                                        <span class="featured-card-badge <?php echo $property['listing_type'] === 'rent' ? 'badge-rent' : 'badge-sale'; ?>">
                                            <?php echo $property['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?>
                                        </span>
                                    </div>
                                    <div class="featured-card-content">
                                        <h3 class="featured-card-title"><?php echo htmlspecialchars($property['title']); ?></h3>
                                        <p class="featured-card-location"><?php echo htmlspecialchars($property['city']); ?></p>
                                        <div class="featured-card-price">
                                            <?php echo formatPrice($property['price']); ?>
                                            <?php if ($property['listing_type'] === 'rent'): ?>
                                                <span class="price-period">/month</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="featured-card-specs">
                                            <?php if ($property['bedrooms'] > 0): ?>
                                                <span><?php echo $property['bedrooms']; ?> Bed</span>
                                            <?php endif; ?>
                                            <?php if ($property['bathrooms'] > 0): ?>
                                                <span><?php echo $property['bathrooms']; ?> Bath</span>
                                            <?php endif; ?>
                                            <?php if ($property['area'] > 0): ?>
                                                <span><?php echo number_format($property['area'], 0); ?> m²</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="featured-empty-state">
                            <p>No featured properties yet. Add your first property!</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="featured-cta-clean">
                    <a href="/properties.php" class="btn-view-all-clean">View All Properties</a>
                </div>
            </div>
            
            <!-- Map Column (30% - Secondary) -->
            <div class="featured-map-clean">
                <div class="featured-map-container" id="exploreMapPreview">
                    <!-- Map preview will be initialized here -->
                </div>
                <div class="featured-map-cta-overlay">
                    <a href="/properties.php?view=map" class="featured-map-cta-btn">
                        <span class="map-icon">🗺️</span>
                        <span class="map-text">Open Full Map</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Toggle buttons for Rent/Buy
document.querySelectorAll('.pill-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.pill-btn').forEach(b => b.classList.remove('pill-active'));
        this.classList.add('pill-active');
        document.getElementById('listing_type_hidden').value = this.dataset.value;
    });
});

// Initialize map preview (side-by-side with listings, muted, showing only featured properties)
let mapMarkers = {}; // Store markers by property ID for hover highlighting

function initMapPreview() {
    const mapElement = document.getElementById('exploreMapPreview');
    if (!mapElement) return;
    
    // Use only featured properties for the map
    const featuredProperties = <?php echo json_encode($featuredProperties); ?>;
    const properties = featuredProperties.filter(p => p.latitude && p.longitude);
    
    if (typeof google === 'undefined' || !google.maps) {
        console.error('Google Maps API not loaded');
        return;
    }
    
    // Muted map styles for subtle appearance
    const mutedMapStyles = [
        {
            featureType: 'poi',
            elementType: 'labels',
            stylers: [{ visibility: 'off' }]
        },
        {
            featureType: 'road',
            elementType: 'geometry',
            stylers: [{ saturation: -50 }, { lightness: 20 }]
        },
        {
            featureType: 'water',
            stylers: [{ saturation: -50 }, { lightness: 20 }]
        },
        {
            featureType: 'landscape',
            stylers: [{ saturation: -30 }, { lightness: 10 }]
        }
    ];
    
    const map = new google.maps.Map(mapElement, {
        center: { lat: 36.8065, lng: 10.1815 },
        zoom: 12,
        mapId: 'DEMO_MAP_ID',
        styles: mutedMapStyles,
        disableDefaultUI: true,
        zoomControl: false,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: false,
        gestureHandling: 'none' // Prevent interaction
    });
    
    if (properties && properties.length > 0) {
        const bounds = new google.maps.LatLngBounds();
        
        // Check if AdvancedMarkerElement is available
        const useAdvancedMarkers = typeof google.maps.marker !== 'undefined' && google.maps.marker.AdvancedMarkerElement;
        
        properties.forEach(property => {
            if (property.latitude && property.longitude) {
                const position = {
                    lat: parseFloat(property.latitude),
                    lng: parseFloat(property.longitude)
                };
                
                let marker;
                
                if (useAdvancedMarkers) {
                    const pinElement = document.createElement('div');
                    pinElement.className = 'custom-marker';
                    pinElement.style.width = '20px';
                    pinElement.style.height = '20px';
                    pinElement.style.borderRadius = '50%';
                    pinElement.style.backgroundColor = property.listing_type === 'rent' ? '#10b981' : '#ef4444';
                    pinElement.style.border = '2px solid white';
                    pinElement.style.boxShadow = '0 2px 4px rgba(0,0,0,0.3)';
                    pinElement.style.transition = 'all 0.3s ease';
                    
                    marker = new google.maps.marker.AdvancedMarkerElement({
                        map: map,
                        position: position,
                        title: property.title,
                        content: pinElement
                    });
                    
                    // Store pin element for hover effects
                    marker.pinElement = pinElement;
                } else {
                    marker = new google.maps.Marker({
                        position: position,
                        map: map,
                        title: property.title,
                        icon: {
                            url: property.listing_type === 'rent' 
                                ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                                : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png',
                            scaledSize: new google.maps.Size(20, 20)
                        }
                    });
                }
                
                // Store marker by property ID for hover highlighting
                if (property.id) {
                    mapMarkers[property.id] = marker;
                }
                
                bounds.extend(position);
            }
        });
        
        if (properties.length > 0) {
            map.fitBounds(bounds);
            // Add padding to bounds
            const padding = 0.1;
            const ne = bounds.getNorthEast();
            const sw = bounds.getSouthWest();
            const latDiff = (ne.lat() - sw.lat()) * padding;
            const lngDiff = (ne.lng() - sw.lng()) * padding;
            bounds.extend({ lat: ne.lat() + latDiff, lng: ne.lng() + lngDiff });
            bounds.extend({ lat: sw.lat() - latDiff, lng: sw.lng() - lngDiff });
            map.fitBounds(bounds);
        }
    }
    
    // Add hover highlighting to property cards
    document.querySelectorAll('.featured-card-clean').forEach(card => {
        const propertyId = card.getAttribute('data-property-id');
        
        card.addEventListener('mouseenter', function() {
            if (mapMarkers[propertyId] && mapMarkers[propertyId].pinElement) {
                const pin = mapMarkers[propertyId].pinElement;
                pin.style.transform = 'scale(1.5)';
                pin.style.boxShadow = '0 4px 8px rgba(0,0,0,0.5)';
                pin.style.zIndex = '1000';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            if (mapMarkers[propertyId] && mapMarkers[propertyId].pinElement) {
                const pin = mapMarkers[propertyId].pinElement;
                pin.style.transform = 'scale(1)';
                pin.style.boxShadow = '0 2px 4px rgba(0,0,0,0.3)';
                pin.style.zIndex = 'auto';
            }
        });
    });
}

// Wait for Google Maps API to load
function waitForGoogleMaps() {
    if (typeof google !== 'undefined' && google.maps && google.maps.Map) {
        initMapPreview();
    } else if (window.googleMapsLoaded) {
        setTimeout(waitForGoogleMaps, 100);
    } else {
        window.addEventListener('googlemapsloaded', initMapPreview);
        setTimeout(function() {
            if (typeof google === 'undefined' || !google.maps) {
                console.error('Google Maps API failed to load.');
                const mapElement = document.getElementById('exploreMapPreview');
                if (mapElement) {
                    mapElement.innerHTML = '<div style="padding: 20px; text-align: center; color: var(--text-muted);"><p>Map preview unavailable</p></div>';
                }
            }
        }, 5000);
    }
}

// Start initialization
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', waitForGoogleMaps);
} else {
    waitForGoogleMaps();
}
</script>


<!-- Add Property Modal -->
<div id="add-property-modal" class="edit-modal" style="display: none;">
    <div class="edit-modal-content">
        <div class="edit-modal-header">
            <h2>Add New Property</h2>
            <button type="button" class="edit-modal-close" onclick="closeAddModal()">×</button>
        </div>
        
        <form id="add-property-form" class="edit-modal-form" onsubmit="submitAddForm(event)" enctype="multipart/form-data">
            <div class="edit-form-group">
                <label for="add-title">Property Title *</label>
                <input type="text" id="add-title" name="title" required>
            </div>
            
            <div class="edit-form-group">
                <label for="add-description">Description</label>
                <textarea id="add-description" name="description" rows="3"></textarea>
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="add-property-type">Property Type *</label>
                    <select id="add-property-type" name="property_type" required>
                        <option value="">Select...</option>
                        <option value="apartment">Apartment</option>
                        <option value="house">House</option>
                        <option value="villa">Villa</option>
                        <option value="land">Land</option>
                        <option value="commercial">Commercial</option>
                        <option value="office">Office</option>
                    </select>
                </div>
                
                <div class="edit-form-group">
                    <label for="add-listing-type">Listing Type *</label>
                    <select id="add-listing-type" name="listing_type" required>
                        <option value="">Select...</option>
                        <option value="rent">For Rent</option>
                        <option value="sale">For Sale</option>
                    </select>
                </div>
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="add-price">Price (DT) *</label>
                    <input type="number" id="add-price" name="price" step="0.01" min="0" required>
                </div>
            </div>
            
            <div class="edit-form-group">
                <label for="add-address">Address *</label>
                <input type="text" id="add-address" name="address" required placeholder="Enter address manually">
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="add-city">City *</label>
                    <input type="text" id="add-city" name="city" required>
                </div>
            </div>
            
            <div class="edit-form-group">
                <button type="button" id="toggle-add-map-btn" class="btn-map-toggle" onclick="toggleAddMap()">Show Map (Optional)</button>
            </div>
            
            <div id="add-map-container" style="display: none;">
                <div class="edit-form-row">
                    <div class="edit-form-group">
                        <label for="add-latitude">Latitude</label>
                        <input type="number" id="add-latitude" name="latitude" step="any" placeholder="Auto-filled from map">
                    </div>
                    
                    <div class="edit-form-group">
                        <label for="add-longitude">Longitude</label>
                        <input type="number" id="add-longitude" name="longitude" step="any" placeholder="Auto-filled from map">
                    </div>
                </div>
                
                <div class="edit-form-group">
                    <div id="add-location-map" style="width: 100%; height: 300px; border-radius: 8px; overflow: hidden;"></div>
                </div>
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="add-bedrooms">Bedrooms</label>
                    <input type="number" id="add-bedrooms" name="bedrooms" min="0" value="0">
                </div>
                
                <div class="edit-form-group">
                    <label for="add-bathrooms">Bathrooms</label>
                    <input type="number" id="add-bathrooms" name="bathrooms" min="0" value="0">
                </div>
                
                <div class="edit-form-group">
                    <label for="add-area">Area (m²)</label>
                    <input type="number" id="add-area" name="area" step="0.01" min="0" value="0">
                </div>
            </div>
            
            <div class="edit-form-group">
                <label for="add-features">Features (one per line)</label>
                <textarea id="add-features" name="features" rows="3" placeholder="Swimming Pool&#10;Garden&#10;Parking"></textarea>
            </div>
            
            <div class="edit-form-group">
                <label for="add-images">Property Images (Optional)</label>
                <input type="file" id="add-images" name="images[]" multiple accept="image/*">
                <small style="display: block; margin-top: 4px; color: var(--text-muted); font-size: 12px;">You can select multiple images. Max 5MB per image.</small>
            </div>
            
            <div class="edit-modal-actions">
                <button type="submit" class="btn-edit-save">Add Property</button>
                <button type="button" class="btn-edit-cancel" onclick="closeAddModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Add Property Modal Functions
function openAddModal() {
    <?php if (!isLoggedIn()): ?>
        alert('Please login to add a property');
        window.location.href = '/login.php';
        return;
    <?php endif; ?>
    
    const modal = document.getElementById('add-property-modal');
    if (modal) {
        modal.style.display = 'flex';
        document.getElementById('add-property-form').reset();
        document.getElementById('add-map-container').style.display = 'none';
        document.getElementById('toggle-add-map-btn').textContent = 'Show Map (Optional)';
    }
}

function closeAddModal() {
    const modal = document.getElementById('add-property-modal');
    if (modal) {
        modal.style.display = 'none';
        document.getElementById('add-property-form').reset();
        document.getElementById('add-map-container').style.display = 'none';
        document.getElementById('toggle-add-map-btn').textContent = 'Show Map (Optional)';
    }
}

function toggleAddMap() {
    const mapContainer = document.getElementById('add-map-container');
    const toggleBtn = document.getElementById('toggle-add-map-btn');
    
    if (mapContainer.style.display === 'none') {
        mapContainer.style.display = 'block';
        toggleBtn.textContent = 'Hide Map';
        
        // Initialize map
        const lat = parseFloat(document.getElementById('add-latitude').value);
        const lng = parseFloat(document.getElementById('add-longitude').value);
        
        if (lat && lng) {
            initAddMap(lat, lng);
        } else {
            // Use current location or default
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    initAddMap(position.coords.latitude, position.coords.longitude);
                }, () => {
                    // Default to Tunis
                    initAddMap(36.8065, 10.1815);
                });
            } else {
                initAddMap(36.8065, 10.1815);
            }
        }
    } else {
        mapContainer.style.display = 'none';
        toggleBtn.textContent = 'Show Map (Optional)';
    }
}

function initAddMap(lat, lng) {
    const mapElement = document.getElementById('add-location-map');
    if (!mapElement || typeof google === 'undefined') return;
    
    const map = new google.maps.Map(mapElement, {
        center: { lat: lat, lng: lng },
        zoom: 15
    });
    
    const marker = new google.maps.Marker({
        position: { lat: lat, lng: lng },
        map: map,
        draggable: true
    });
    
    marker.addListener('dragend', (e) => {
        document.getElementById('add-latitude').value = e.latLng.lat();
        document.getElementById('add-longitude').value = e.latLng.lng();
    });
    
    // Store map and marker
    window.addMap = map;
    window.addMarker = marker;
}

function submitAddForm(event) {
    event.preventDefault();
    
    const form = document.getElementById('add-property-form');
    const formData = new FormData(form);
    
    fetch('/api/create-property.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Property added successfully!');
            closeAddModal();
            window.location.href = '/my-properties.php';
        } else {
            alert('Error: ' + (data.message || 'Failed to add property'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to add property');
    });
}

// Close modal on overlay click
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('add-property-modal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeAddModal();
            }
        });
        
        // Close on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeAddModal();
            }
        });
    }
});

// Property Panel Functions (Reused from My Listings)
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

<!-- Property Details Panel (Reused from My Listings) -->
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

