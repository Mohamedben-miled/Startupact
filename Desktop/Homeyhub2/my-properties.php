<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// Require login
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please login to view your properties');
    redirect('/login.php');
}

$db = getDBConnection();

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $propertyId = (int)$_GET['delete'];
    
    // Verify ownership
    $stmt = $db->prepare("SELECT id FROM properties WHERE id = ? AND user_id = ?");
    $stmt->execute([$propertyId, $_SESSION['user_id']]);
    
    if ($stmt->fetch()) {
        // Delete property (cascade will delete images and features)
        $stmt = $db->prepare("DELETE FROM properties WHERE id = ?");
        if ($stmt->execute([$propertyId])) {
            setFlashMessage('success', 'Property deleted successfully');
        } else {
            setFlashMessage('error', 'Failed to delete property');
        }
    } else {
        setFlashMessage('error', 'Property not found or access denied');
    }
    
    redirect('/my-properties.php');
}

// Get user's properties
$stmt = $db->prepare("
    SELECT p.*,
           (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM properties p
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$properties = $stmt->fetchAll();

$pageTitle = 'My Properties';
$isMyPropertiesPage = true;
include __DIR__ . '/includes/header.php';
?>

<div class="my-properties-page-minimal">
    <div class="my-properties-header-minimal">
        <div>
            <h1>My Properties</h1>
            <p class="properties-subtitle"><?php echo count($properties); ?> <?php echo count($properties) === 1 ? 'property' : 'properties'; ?></p>
            <p class="properties-ownership-cue">Your active listings</p>
        </div>
        <button type="button" class="btn-add-property-minimal" onclick="openAddModal()">+ Add Property</button>
    </div>

    <?php if (empty($properties)): ?>
        <div class="my-properties-empty-minimal">
            <p>No properties yet</p>
            <button type="button" class="btn-add-property-minimal" onclick="openAddModal()">Add Property</button>
        </div>
    <?php else: ?>
        <div class="properties-section-container">
            <div class="properties-preview-grid">
                <?php foreach ($properties as $property): ?>
                    <article class="property-preview-block">
                    <a href="#" onclick="event.preventDefault(); openPropertyPanel(<?php echo $property['id']; ?>);" class="property-preview-link">
                        <!-- Top Area: Title + Status -->
                        <div class="preview-top">
                            <h2 class="preview-title">
                                <?php echo htmlspecialchars($property['title']); ?>
                            </h2>
                            <span class="preview-status <?php echo $property['listing_type']; ?>">
                                <?php echo strtoupper($property['listing_type']); ?>
                            </span>
                        </div>
                        
                        <!-- Middle Area: Location + Key Facts -->
                        <div class="preview-middle">
                            <div class="preview-location"><?php echo htmlspecialchars($property['city']); ?></div>
                            <div class="preview-facts">
                                <?php 
                                    $facts = [];
                                    if ($property['bedrooms'] > 0) $facts[] = $property['bedrooms'] . ' Bed';
                                    if ($property['area'] > 0) $facts[] = $property['area'] . ' m²';
                                    echo implode(' · ', $facts);
                                ?>
                            </div>
                        </div>
                        
                        <!-- Bottom Area: Price + Affordance -->
                        <div class="preview-bottom">
                            <div class="preview-price"><?php echo formatPrice($property['price']); ?></div>
                            <span class="preview-affordance">→</span>
                        </div>
                    </a>
                    
                    <!-- Actions Menu -->
                    <div class="preview-actions">
                        <button type="button" 
                                class="preview-more-btn" 
                                onclick="event.stopPropagation(); toggleActions(<?php echo $property['id']; ?>)"
                                aria-label="More options">
                            ⋯
                        </button>
                        <div class="preview-actions-menu" id="actions-<?php echo $property['id']; ?>">
                            <button type="button" 
                                    class="action-edit" 
                                    onclick="openEditModal(<?php echo $property['id']; ?>)">
                                Edit
                            </button>
                            <button type="button" 
                                    class="action-delete" 
                                    onclick="confirmDelete(<?php echo $property['id']; ?>, '<?php echo htmlspecialchars(addslashes($property['title'])); ?>')">
                                Delete
                            </button>
                        </div>
                    </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleActions(propertyId) {
    const menu = document.getElementById('actions-' + propertyId);
    const allMenus = document.querySelectorAll('.preview-actions-menu');
    
    // Close all other menus
    allMenus.forEach(m => {
        if (m.id !== 'actions-' + propertyId) {
            m.classList.remove('active');
        }
    });
    
    // Toggle current menu
    menu.classList.toggle('active');
}

// Close menus when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.preview-actions')) {
        document.querySelectorAll('.preview-actions-menu').forEach(menu => {
            menu.classList.remove('active');
        });
    }
});

function confirmDelete(propertyId, propertyTitle) {
    if (confirm('Are you sure you want to delete "' + propertyTitle + '"?\n\nThis action cannot be undone.')) {
        window.location.href = '/my-properties.php?delete=' + propertyId;
    }
}

function openEditModal(propertyId) {
    // Close any open action menus
    document.querySelectorAll('.preview-actions-menu').forEach(menu => {
        menu.classList.remove('active');
    });
    
    // Show modal
    const modal = document.getElementById('edit-property-modal');
    modal.style.display = 'flex';
    
    // Load property data
    fetch('/api/get-property.php?id=' + propertyId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateEditForm(data.property);
            } else {
                alert('Failed to load property data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load property data');
        });
}

function closeEditModal() {
    const modal = document.getElementById('edit-property-modal');
    modal.style.display = 'none';
    document.getElementById('edit-property-form').reset();
    document.getElementById('edit-map-container').style.display = 'none';
    document.getElementById('toggle-map-btn').textContent = 'Show Map (Optional)';
}

function populateEditForm(property) {
    document.getElementById('edit-property-id').value = property.id;
    document.getElementById('edit-title').value = property.title || '';
    document.getElementById('edit-description').value = property.description || '';
    document.getElementById('edit-property-type').value = property.property_type || '';
    document.getElementById('edit-listing-type').value = property.listing_type || '';
    document.getElementById('edit-price').value = property.price || '';
    document.getElementById('edit-address').value = property.address || '';
    document.getElementById('edit-city').value = property.city || '';
    document.getElementById('edit-latitude').value = property.latitude || '';
    document.getElementById('edit-longitude').value = property.longitude || '';
    document.getElementById('edit-bedrooms').value = property.bedrooms || '';
    document.getElementById('edit-bathrooms').value = property.bathrooms || '';
    document.getElementById('edit-area').value = property.area || '';
    document.getElementById('edit-status').value = property.status || 'active';
    document.getElementById('edit-features').value = property.features || '';
    
    // Initialize map if coordinates exist
    if (property.latitude && property.longitude) {
        setTimeout(() => initEditMap(parseFloat(property.latitude), parseFloat(property.longitude)), 100);
    }
}

function initEditMap(lat, lng) {
    const mapElement = document.getElementById('edit-location-map');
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
        document.getElementById('edit-latitude').value = e.latLng.lat();
        document.getElementById('edit-longitude').value = e.latLng.lng();
    });
    
    // Store map and marker for later use
    window.editMap = map;
    window.editMarker = marker;
}

function toggleMap() {
    const mapContainer = document.getElementById('edit-map-container');
    const toggleBtn = document.getElementById('toggle-map-btn');
    
    if (mapContainer.style.display === 'none') {
        mapContainer.style.display = 'block';
        toggleBtn.textContent = 'Hide Map';
        
        // Initialize map if not already done
        const lat = parseFloat(document.getElementById('edit-latitude').value);
        const lng = parseFloat(document.getElementById('edit-longitude').value);
        
        if (lat && lng) {
            initEditMap(lat, lng);
        } else {
            // Use current location or default
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((position) => {
                    initEditMap(position.coords.latitude, position.coords.longitude);
                }, () => {
                    // Default to Tunis
                    initEditMap(36.8065, 10.1815);
                });
            } else {
                initEditMap(36.8065, 10.1815);
            }
        }
    } else {
        mapContainer.style.display = 'none';
        toggleBtn.textContent = 'Show Map (Optional)';
    }
}

function submitEditForm(event) {
    event.preventDefault();
    
    const form = document.getElementById('edit-property-form');
    const formData = new FormData(form);
    
    fetch('/api/update-property.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Property updated successfully!');
            closeEditModal();
            window.location.reload();
        } else {
            alert('Error: ' + (data.message || 'Failed to update property'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to update property');
    });
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const editModal = document.getElementById('edit-property-modal');
    const addModal = document.getElementById('add-property-modal');
    if (event.target === editModal) {
        closeEditModal();
    }
    if (event.target === addModal) {
        closeAddModal();
    }
});

function openAddModal() {
    const modal = document.getElementById('add-property-modal');
    modal.style.display = 'flex';
    document.getElementById('add-property-form').reset();
    document.getElementById('add-map-container').style.display = 'none';
    document.getElementById('toggle-add-map-btn').textContent = 'Show Map (Optional)';
}

function closeAddModal() {
    const modal = document.getElementById('add-property-modal');
    modal.style.display = 'none';
    document.getElementById('add-property-form').reset();
    document.getElementById('add-map-container').style.display = 'none';
    document.getElementById('toggle-add-map-btn').textContent = 'Show Map (Optional)';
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
            window.location.reload();
        } else {
            alert('Error: ' + (data.message || 'Failed to add property'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to add property');
    });
}

// ===== PROPERTY DETAILS PANEL =====
let propertyPanelOpen = false;
let focusableElements = [];
let firstFocusableElement = null;
let lastFocusableElement = null;

function openPropertyPanel(propertyId) {
    // Close any open action menus
    document.querySelectorAll('.preview-actions-menu').forEach(menu => {
        menu.classList.remove('active');
    });
    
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
        .then(response => response.json())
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
                alert('Failed to load property data');
                closePropertyPanel();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load property data');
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
    document.getElementById('panel-edit-btn').onclick = () => {
        closePropertyPanel();
        setTimeout(() => openEditModal(property.id), 400);
    };
    document.getElementById('panel-view-btn').href = '/property.php?id=' + property.id;
    document.getElementById('panel-delete-btn').onclick = () => {
        closePropertyPanel();
        setTimeout(() => confirmDelete(property.id, property.title), 400);
    };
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
    if (!price) return '0 DT';
    return new Intl.NumberFormat('en-US').format(price) + ' DT';
}

function trapFocus(panel) {
    // Get all focusable elements
    focusableElements = Array.from(panel.querySelectorAll(
        'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
    ));
    
    if (focusableElements.length > 0) {
        firstFocusableElement = focusableElements[0];
        lastFocusableElement = focusableElements[focusableElements.length - 1];
        firstFocusableElement.focus();
    }
}

function releaseFocus() {
    focusableElements = [];
    firstFocusableElement = null;
    lastFocusableElement = null;
}

// Keyboard navigation for panel
document.addEventListener('keydown', function(event) {
    if (!propertyPanelOpen) return;
    
    // ESC to close
    if (event.key === 'Escape') {
        closePropertyPanel();
        return;
    }
    
    // Tab trapping
    if (event.key === 'Tab') {
        if (focusableElements.length === 0) return;
        
        if (event.shiftKey) {
            // Shift + Tab
            if (document.activeElement === firstFocusableElement) {
                event.preventDefault();
                lastFocusableElement.focus();
            }
        } else {
            // Tab
            if (document.activeElement === lastFocusableElement) {
                event.preventDefault();
                firstFocusableElement.focus();
            }
        }
    }
});

// Close panel when clicking overlay
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('property-panel-overlay');
    if (overlay) {
        overlay.addEventListener('click', function(event) {
            if (event.target === this) {
                closePropertyPanel();
            }
        });
    }
});
</script>

<!-- Edit Property Modal -->
<div id="edit-property-modal" class="edit-modal" style="display: none;">
    <div class="edit-modal-content">
        <div class="edit-modal-header">
            <h2>Edit Property</h2>
            <button type="button" class="edit-modal-close" onclick="closeEditModal()">×</button>
        </div>
        
        <form id="edit-property-form" class="edit-modal-form" onsubmit="submitEditForm(event)">
            <input type="hidden" id="edit-property-id" name="property_id">
            
            <div class="edit-form-group">
                <label for="edit-title">Property Title *</label>
                <input type="text" id="edit-title" name="title" required>
            </div>
            
            <div class="edit-form-group">
                <label for="edit-description">Description</label>
                <textarea id="edit-description" name="description" rows="3"></textarea>
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="edit-property-type">Property Type *</label>
                    <select id="edit-property-type" name="property_type" required>
                        <option value="apartment">Apartment</option>
                        <option value="house">House</option>
                        <option value="villa">Villa</option>
                        <option value="land">Land</option>
                        <option value="commercial">Commercial</option>
                        <option value="office">Office</option>
                    </select>
                </div>
                
                <div class="edit-form-group">
                    <label for="edit-listing-type">Listing Type *</label>
                    <select id="edit-listing-type" name="listing_type" required>
                        <option value="rent">For Rent</option>
                        <option value="sale">For Sale</option>
                    </select>
                </div>
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="edit-price">Price (DT) *</label>
                    <input type="number" id="edit-price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="edit-form-group">
                    <label for="edit-status">Status</label>
                    <select id="edit-status" name="status">
                        <option value="active">Active</option>
                        <option value="sold">Sold</option>
                        <option value="rented">Rented</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="edit-form-group">
                <label for="edit-address">Address *</label>
                <input type="text" id="edit-address" name="address" required placeholder="Enter address manually">
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="edit-city">City *</label>
                    <input type="text" id="edit-city" name="city" required>
                </div>
            </div>
            
            <div class="edit-form-group">
                <button type="button" id="toggle-map-btn" class="btn-map-toggle" onclick="toggleMap()">Show Map (Optional)</button>
            </div>
            
            <div id="edit-map-container" style="display: none;">
                <div class="edit-form-row">
                    <div class="edit-form-group">
                        <label for="edit-latitude">Latitude</label>
                        <input type="number" id="edit-latitude" name="latitude" step="any" placeholder="Auto-filled from map">
                    </div>
                    
                    <div class="edit-form-group">
                        <label for="edit-longitude">Longitude</label>
                        <input type="number" id="edit-longitude" name="longitude" step="any" placeholder="Auto-filled from map">
                    </div>
                </div>
                
                <div class="edit-form-group">
                    <div id="edit-location-map" style="width: 100%; height: 300px; border-radius: 8px; overflow: hidden;"></div>
                </div>
            </div>
            
            <div class="edit-form-row">
                <div class="edit-form-group">
                    <label for="edit-bedrooms">Bedrooms</label>
                    <input type="number" id="edit-bedrooms" name="bedrooms" min="0">
                </div>
                
                <div class="edit-form-group">
                    <label for="edit-bathrooms">Bathrooms</label>
                    <input type="number" id="edit-bathrooms" name="bathrooms" min="0">
                </div>
                
                <div class="edit-form-group">
                    <label for="edit-area">Area (m²)</label>
                    <input type="number" id="edit-area" name="area" step="0.01" min="0">
                </div>
            </div>
            
            <div class="edit-form-group">
                <label for="edit-features">Features (one per line)</label>
                <textarea id="edit-features" name="features" rows="3"></textarea>
            </div>
            
            <div class="edit-modal-actions">
                <button type="submit" class="btn-edit-save">Save Changes</button>
                <button type="button" class="btn-edit-cancel" onclick="closeEditModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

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
                <small style="display: block; margin-top: 4px; color: #64748b; font-size: 12px;">You can select multiple images. Max 5MB per image.</small>
            </div>
            
            <div class="edit-modal-actions">
                <button type="submit" class="btn-edit-save">Add Property</button>
                <button type="button" class="btn-edit-cancel" onclick="closeAddModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Property Details Panel -->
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
            <button type="button" id="panel-edit-btn" class="panel-action-btn panel-action-edit">Edit Property</button>
            <a href="#" id="panel-view-btn" class="panel-action-btn panel-action-view" target="_blank">View Public Page</a>
            <button type="button" id="panel-delete-btn" class="panel-action-btn panel-action-delete">Delete Property</button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

