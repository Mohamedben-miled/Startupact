<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$propertyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$propertyId) {
    setFlashMessage('error', 'Property not found');
    redirect('/properties.php');
}

$db = getDBConnection();
$stmt = $db->prepare("
    SELECT p.*, u.full_name as owner_name, u.email as owner_email, u.phone as owner_phone
    FROM properties p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$propertyId]);
$property = $stmt->fetch();

if (!$property) {
    setFlashMessage('error', 'Property not found');
    redirect('/properties.php');
}

// Get property images
$images = getPropertyImages($propertyId);

// Get property features
$features = getPropertyFeatures($propertyId);

// Get similar properties
$stmt = $db->prepare("
    SELECT p.*,
           (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM properties p
    WHERE p.id != ? AND p.property_type = ? AND p.listing_type = ? AND p.status = 'active'
    ORDER BY RAND()
    LIMIT 4
");
$stmt->execute([$propertyId, $property['property_type'], $property['listing_type']]);
$similarProperties = $stmt->fetchAll();

$pageTitle = $property['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="property-detail">
    <a href="/properties.php" class="back-link">← Back to Properties</a>
    
    <div class="property-header">
        <h1><?php echo htmlspecialchars($property['title']); ?></h1>
        <div class="property-meta">
            <span class="property-price-large"><?php echo formatPrice($property['price']); ?></span>
            <span class="listing-badge <?php echo $property['listing_type']; ?>">
                <?php echo ucfirst($property['listing_type']); ?>
            </span>
            <span class="status-badge <?php echo $property['status']; ?>">
                <?php echo ucfirst($property['status']); ?>
            </span>
        </div>
        <p class="property-address">📍 <?php echo htmlspecialchars($property['address'] . ', ' . $property['city']); ?></p>
        <?php if (isLoggedIn() && $property['user_id'] != $_SESSION['user_id']): ?>
            <div style="margin-top: 16px;">
                <button type="button" class="btn-message-owner" onclick="messageOwner(<?php echo $property['user_id']; ?>)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    Message Owner
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Property Gallery -->
    <?php if (!empty($images)): ?>
    <div class="property-gallery">
        <div class="gallery-main">
            <img src="<?php echo htmlspecialchars($images[0]['image_path']); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>" id="mainImage">
        </div>
        <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs">
            <?php foreach ($images as $image): ?>
                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" 
                     alt="Thumbnail" 
                     class="gallery-thumb"
                     onclick="document.getElementById('mainImage').src = this.src">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="property-content">
        <div>
            <!-- Description -->
            <div class="property-section">
                <h2>Description</h2>
                <p><?php echo nl2br(htmlspecialchars($property['description'])); ?></p>
            </div>

            <!-- Details -->
            <div class="property-section">
                <h2>Property Details</h2>
                <div class="details-grid">
                    <div class="detail-item">
                        <strong>Property Type</strong>
                        <span><?php echo ucfirst($property['property_type']); ?></span>
                    </div>
                    <div class="detail-item">
                        <strong>Listing Type</strong>
                        <span><?php echo ucfirst($property['listing_type']); ?></span>
                    </div>
                    <?php if ($property['bedrooms'] > 0): ?>
                    <div class="detail-item">
                        <strong>Bedrooms</strong>
                        <span><?php echo $property['bedrooms']; ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($property['bathrooms'] > 0): ?>
                    <div class="detail-item">
                        <strong>Bathrooms</strong>
                        <span><?php echo $property['bathrooms']; ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($property['area'] > 0): ?>
                    <div class="detail-item">
                        <strong>Area</strong>
                        <span><?php echo $property['area']; ?> m²</span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-item">
                        <strong>Status</strong>
                        <span><?php echo ucfirst($property['status']); ?></span>
                    </div>
                    <div class="detail-item">
                        <strong>Listed</strong>
                        <span><?php echo formatDate($property['created_at']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Features -->
            <?php if (!empty($features)): ?>
            <div class="property-section">
                <h2>Features & Amenities</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <?php foreach ($features as $feature): ?>
                        <div style="padding: 0.5rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                            ✓ <?php echo htmlspecialchars($feature); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Map -->
            <?php if ($property['latitude'] && $property['longitude']): ?>
            <div class="property-section">
                <h2>Location</h2>
                <div class="property-map" id="propertyMap"></div>
            </div>
            <?php endif; ?>

            <!-- Similar Properties -->
            <?php if (!empty($similarProperties)): ?>
            <div class="property-section" style="margin-top: 2rem;">
                <h2>Similar Properties</h2>
                <div class="properties-grid">
                    <?php foreach ($similarProperties as $similar): ?>
                        <div class="property-card">
                            <a href="/property.php?id=<?php echo $similar['id']; ?>">
                                <div class="property-image">
                                    <?php if ($similar['primary_image']): ?>
                                        <img src="<?php echo htmlspecialchars($similar['primary_image']); ?>" alt="<?php echo htmlspecialchars($similar['title']); ?>">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                    <span class="listing-badge <?php echo $similar['listing_type']; ?>">
                                        <?php echo ucfirst($similar['listing_type']); ?>
                                    </span>
                                </div>
                                <div class="property-info">
                                    <h3><?php echo htmlspecialchars($similar['title']); ?></h3>
                                    <p class="property-location"><?php echo htmlspecialchars($similar['city']); ?></p>
                                    <div class="property-price"><?php echo formatPrice($similar['price']); ?></div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Contact Card -->
        <div>
            <div class="contact-card">
                <h2>Contact Owner</h2>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($property['owner_name']); ?></p>
                <?php if ($property['owner_phone']): ?>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($property['owner_phone']); ?></p>
                <?php endif; ?>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($property['owner_email']); ?></p>
                
                <form method="POST" action="/api/send-message.php" style="margin-top: 1.5rem;">
                    <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                    <div class="form-group">
                        <label for="sender_name">Your Name</label>
                        <input type="text" id="sender_name" name="sender_name" required>
                    </div>
                    <div class="form-group">
                        <label for="sender_email">Your Email</label>
                        <input type="email" id="sender_email" name="sender_email" required>
                    </div>
                    <div class="form-group">
                        <label for="sender_phone">Your Phone (Optional)</label>
                        <input type="tel" id="sender_phone" name="sender_phone">
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="4" required placeholder="I'm interested in this property..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($property['latitude'] && $property['longitude']): ?>
<script>
    function initPropertyMap() {
        const position = {
            lat: <?php echo $property['latitude']; ?>,
            lng: <?php echo $property['longitude']; ?>
        };
        
        const map = new google.maps.Map(document.getElementById('propertyMap'), {
            center: position,
            zoom: 15
        });
        
        new google.maps.Marker({
            position: position,
            map: map,
            title: '<?php echo addslashes($property['title']); ?>'
        });
    }
    
    if (typeof google !== 'undefined' && google.maps) {
        initPropertyMap();
    } else {
        window.addEventListener('load', initPropertyMap);
    }
    
    function messageOwner(ownerId) {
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
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

