<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// Require login
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please login to edit properties');
    redirect('/login.php');
}

$propertyId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$propertyId) {
    setFlashMessage('error', 'Property not found');
    redirect('/my-properties.php');
}

$db = getDBConnection();

// Get property
$stmt = $db->prepare("SELECT * FROM properties WHERE id = ? AND user_id = ?");
$stmt->execute([$propertyId, $_SESSION['user_id']]);
$property = $stmt->fetch();

if (!$property) {
    setFlashMessage('error', 'Property not found or access denied');
    redirect('/my-properties.php');
}

// Get existing features
$features = getPropertyFeatures($propertyId);
$featuresText = implode("\n", $features);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $propertyType = sanitize($_POST['property_type'] ?? '');
    $listingType = sanitize($_POST['listing_type'] ?? '');
    $price = isset($_POST['price']) ? (float)$_POST['price'] : 0;
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $latitude = isset($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;
    $bedrooms = isset($_POST['bedrooms']) ? (int)$_POST['bedrooms'] : 0;
    $bathrooms = isset($_POST['bathrooms']) ? (int)$_POST['bathrooms'] : 0;
    $area = isset($_POST['area']) ? (float)$_POST['area'] : 0;
    $status = sanitize($_POST['status'] ?? 'active');
    $features = isset($_POST['features']) ? $_POST['features'] : [];
    
    // Validation
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required";
    }
    
    if (empty($city)) {
        $errors[] = "City is required";
    }
    
    // Update property
    if (empty($errors)) {
        $stmt = $db->prepare("
            UPDATE properties 
            SET title = ?, description = ?, property_type = ?, listing_type = ?, price = ?, 
                address = ?, city = ?, latitude = ?, longitude = ?, bedrooms = ?, bathrooms = ?, 
                area = ?, status = ?
            WHERE id = ? AND user_id = ?
        ");
        
        if ($stmt->execute([
            $title, $description, $propertyType, $listingType, $price,
            $address, $city, $latitude, $longitude, $bedrooms, $bathrooms, $area, $status,
            $propertyId, $_SESSION['user_id']
        ])) {
            // Handle new image uploads
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $file = [
                            'tmp_name' => $tmpName,
                            'name' => $_FILES['images']['name'][$key],
                            'size' => $_FILES['images']['size'][$key],
                            'type' => $_FILES['images']['type'][$key]
                        ];
                        uploadPropertyImage($file, $propertyId);
                    }
                }
            }
            
            // Update features
            $db->prepare("DELETE FROM property_features WHERE property_id = ?")->execute([$propertyId]);
            if (!empty($features)) {
                $stmt = $db->prepare("INSERT INTO property_features (property_id, feature_name) VALUES (?, ?)");
                foreach (explode("\n", $features) as $feature) {
                    $feature = trim(sanitize($feature));
                    if (!empty($feature)) {
                        $stmt->execute([$propertyId, $feature]);
                    }
                }
            }
            
            setFlashMessage('success', 'Property updated successfully!');
            redirect('/property.php?id=' . $propertyId);
        } else {
            $errors[] = "Failed to update property. Please try again.";
        }
    }
}

// Get property images
$images = getPropertyImages($propertyId);

$pageTitle = 'Edit Property';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Edit Property</h1>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="form-section">
    <h2>Basic Information</h2>
    
    <div class="form-group">
        <label for="title">Property Title *</label>
        <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($property['title']); ?>">
    </div>
    
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($property['description']); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="property_type">Property Type *</label>
            <select id="property_type" name="property_type" required>
                <option value="apartment" <?php echo ($property['property_type'] === 'apartment') ? 'selected' : ''; ?>>Apartment</option>
                <option value="house" <?php echo ($property['property_type'] === 'house') ? 'selected' : ''; ?>>House</option>
                <option value="villa" <?php echo ($property['property_type'] === 'villa') ? 'selected' : ''; ?>>Villa</option>
                <option value="land" <?php echo ($property['property_type'] === 'land') ? 'selected' : ''; ?>>Land</option>
                <option value="commercial" <?php echo ($property['property_type'] === 'commercial') ? 'selected' : ''; ?>>Commercial</option>
                <option value="office" <?php echo ($property['property_type'] === 'office') ? 'selected' : ''; ?>>Office</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="listing_type">Listing Type *</label>
            <select id="listing_type" name="listing_type" required>
                <option value="rent" <?php echo ($property['listing_type'] === 'rent') ? 'selected' : ''; ?>>For Rent</option>
                <option value="sale" <?php echo ($property['listing_type'] === 'sale') ? 'selected' : ''; ?>>For Sale</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="price">Price (DT) *</label>
            <input type="number" id="price" name="price" step="0.01" min="0" required value="<?php echo $property['price']; ?>">
        </div>
        
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" <?php echo ($property['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="sold" <?php echo ($property['status'] === 'sold') ? 'selected' : ''; ?>>Sold</option>
                <option value="rented" <?php echo ($property['status'] === 'rented') ? 'selected' : ''; ?>>Rented</option>
                <option value="inactive" <?php echo ($property['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
    </div>
    
    <h2 style="margin-top: 2rem;">Location</h2>
    
    <div class="form-group">
        <label for="address">Address *</label>
        <input type="text" id="address" name="address" required value="<?php echo htmlspecialchars($property['address']); ?>">
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="city">City *</label>
            <input type="text" id="city" name="city" required value="<?php echo htmlspecialchars($property['city']); ?>">
        </div>
        
        <div class="form-group">
            <label for="latitude">Latitude</label>
            <input type="number" id="latitude" name="latitude" step="any" value="<?php echo $property['latitude']; ?>">
        </div>
        
        <div class="form-group">
            <label for="longitude">Longitude</label>
            <input type="number" id="longitude" name="longitude" step="any" value="<?php echo $property['longitude']; ?>">
        </div>
    </div>
    
    <div class="form-group">
        <button type="button" id="get-location-btn" class="btn btn-secondary">📍 Use My Current Location</button>
    </div>
    
    <div class="form-group">
        <div class="location-map" id="location-map" style="width: 100%; height: 400px; border-radius: var(--radius-lg); overflow: hidden; margin-top: 1rem;"></div>
    </div>
    
    <h2 style="margin-top: 2rem;">Property Details</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label for="bedrooms">Bedrooms</label>
            <input type="number" id="bedrooms" name="bedrooms" min="0" value="<?php echo $property['bedrooms']; ?>">
        </div>
        
        <div class="form-group">
            <label for="bathrooms">Bathrooms</label>
            <input type="number" id="bathrooms" name="bathrooms" min="0" value="<?php echo $property['bathrooms']; ?>">
        </div>
        
        <div class="form-group">
            <label for="area">Area (m²)</label>
            <input type="number" id="area" name="area" step="0.01" min="0" value="<?php echo $property['area']; ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label for="features">Features (one per line)</label>
        <textarea id="features" name="features" rows="4"><?php echo htmlspecialchars($featuresText); ?></textarea>
    </div>
    
    <h2 style="margin-top: 2rem;">Images</h2>
    
    <?php if (!empty($images)): ?>
        <div class="image-preview" style="margin-bottom: 1rem;">
            <?php foreach ($images as $image): ?>
                <div style="position: relative; display: inline-block; margin: 0.5rem;">
                    <img src="<?php echo htmlspecialchars($image['image_path']); ?>" style="width: 150px; height: 150px; object-fit: cover; border-radius: var(--radius-md);">
                    <a href="/api/delete-image.php?id=<?php echo $image['id']; ?>" 
                       onclick="return confirm('Delete this image?');"
                       style="position: absolute; top: 5px; right: 5px; background: var(--error-color); color: white; padding: 0.25rem 0.5rem; border-radius: var(--radius-sm); text-decoration: none;">×</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div class="form-group">
        <label for="images">Add More Images</label>
        <input type="file" id="images" name="images[]" multiple accept="image/*">
    </div>
    
    <div class="image-preview" id="image-preview"></div>
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-large">Update Property</button>
        <a href="/my-properties.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script src="/public/assets/js/property-form.js"></script>
<script>
    // Initialize map with existing location
    document.addEventListener('DOMContentLoaded', function() {
        const lat = <?php echo $property['latitude'] ?: 'null'; ?>;
        const lng = <?php echo $property['longitude'] ?: 'null'; ?>;
        
        if (lat && lng && typeof google !== 'undefined') {
            const mapElement = document.getElementById('location-map');
            if (mapElement) {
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
                    document.getElementById('latitude').value = e.latLng.lat();
                    document.getElementById('longitude').value = e.latLng.lng();
                });
            }
        }
    });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

