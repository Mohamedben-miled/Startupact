<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// Require login
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please login to add a property');
    redirect('/login.php');
}

$errors = [];
$success = false;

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
    $features = isset($_POST['features']) ? $_POST['features'] : '';
    
    // Validation
    if (empty($title)) {
        $errors[] = "Title is required";
    }
    
    if (empty($propertyType) || !in_array($propertyType, ['apartment', 'house', 'villa', 'land', 'commercial', 'office'])) {
        $errors[] = "Valid property type is required";
    }
    
    if (empty($listingType) || !in_array($listingType, ['rent', 'sale'])) {
        $errors[] = "Listing type is required";
    }
    
    if ($price <= 0) {
        $errors[] = "Valid price is required";
    }
    
    if (empty($address)) {
        $errors[] = "Address is required";
    }
    
    if (empty($city)) {
        $errors[] = "City is required";
    }
    
    // Insert property
    if (empty($errors)) {
        $db = getDBConnection();
        $stmt = $db->prepare("
            INSERT INTO properties (user_id, title, description, property_type, listing_type, price, address, city, latitude, longitude, bedrooms, bathrooms, area, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        if ($stmt->execute([
            $_SESSION['user_id'],
            $title,
            $description,
            $propertyType,
            $listingType,
            $price,
            $address,
            $city,
            $latitude,
            $longitude,
            $bedrooms,
            $bathrooms,
            $area
        ])) {
            $propertyId = $db->lastInsertId();
            
            // Handle image uploads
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
            
            // Add features
            if (!empty($features)) {
                $featuresArray = is_array($features) ? $features : explode("\n", $features);
                $stmt = $db->prepare("INSERT INTO property_features (property_id, feature_name) VALUES (?, ?)");
                foreach ($featuresArray as $feature) {
                    $feature = trim(sanitize($feature));
                    if (!empty($feature)) {
                        $stmt->execute([$propertyId, $feature]);
                    }
                }
            }
            
            setFlashMessage('success', 'Property added successfully!');
            redirect('/property.php?id=' . $propertyId);
        } else {
            $errors[] = "Failed to add property. Please try again.";
        }
    }
}

$pageTitle = 'Add Property';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Add New Property</h1>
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
        <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
    </div>
    
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="property_type">Property Type *</label>
            <select id="property_type" name="property_type" required>
                <option value="">Select...</option>
                <option value="apartment" <?php echo (($_POST['property_type'] ?? '') === 'apartment') ? 'selected' : ''; ?>>Apartment</option>
                <option value="house" <?php echo (($_POST['property_type'] ?? '') === 'house') ? 'selected' : ''; ?>>House</option>
                <option value="villa" <?php echo (($_POST['property_type'] ?? '') === 'villa') ? 'selected' : ''; ?>>Villa</option>
                <option value="land" <?php echo (($_POST['property_type'] ?? '') === 'land') ? 'selected' : ''; ?>>Land</option>
                <option value="commercial" <?php echo (($_POST['property_type'] ?? '') === 'commercial') ? 'selected' : ''; ?>>Commercial</option>
                <option value="office" <?php echo (($_POST['property_type'] ?? '') === 'office') ? 'selected' : ''; ?>>Office</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="listing_type">Listing Type *</label>
            <select id="listing_type" name="listing_type" required>
                <option value="">Select...</option>
                <option value="rent" <?php echo (($_POST['listing_type'] ?? '') === 'rent') ? 'selected' : ''; ?>>For Rent</option>
                <option value="sale" <?php echo (($_POST['listing_type'] ?? '') === 'sale') ? 'selected' : ''; ?>>For Sale</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="price">Price (DT) *</label>
            <input type="number" id="price" name="price" step="0.01" min="0" required value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
        </div>
    </div>
    
    <h2 style="margin-top: 2rem;">Location</h2>
    
    <div class="form-group">
        <label for="address">Address *</label>
        <input type="text" id="address" name="address" required value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
        <small>Start typing to search for address</small>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="city">City *</label>
            <input type="text" id="city" name="city" required value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="latitude">Latitude</label>
            <input type="number" id="latitude" name="latitude" step="any" value="<?php echo htmlspecialchars($_POST['latitude'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="longitude">Longitude</label>
            <input type="number" id="longitude" name="longitude" step="any" value="<?php echo htmlspecialchars($_POST['longitude'] ?? ''); ?>">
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
            <input type="number" id="bedrooms" name="bedrooms" min="0" value="<?php echo htmlspecialchars($_POST['bedrooms'] ?? '0'); ?>">
        </div>
        
        <div class="form-group">
            <label for="bathrooms">Bathrooms</label>
            <input type="number" id="bathrooms" name="bathrooms" min="0" value="<?php echo htmlspecialchars($_POST['bathrooms'] ?? '0'); ?>">
        </div>
        
        <div class="form-group">
            <label for="area">Area (m²)</label>
            <input type="number" id="area" name="area" step="0.01" min="0" value="<?php echo htmlspecialchars($_POST['area'] ?? '0'); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label for="features">Features (one per line)</label>
        <textarea id="features" name="features" rows="4" placeholder="Swimming Pool&#10;Garden&#10;Parking&#10;Air Conditioning"><?php echo htmlspecialchars($_POST['features'] ?? ''); ?></textarea>
        <small>Enter each feature on a new line</small>
    </div>
    
    <h2 style="margin-top: 2rem;">Images</h2>
    
    <div class="form-group">
        <label for="images">Property Images</label>
        <input type="file" id="images" name="images[]" multiple accept="image/*">
        <small>You can select multiple images. Max 5MB per image.</small>
    </div>
    
    <div class="image-preview" id="image-preview"></div>
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-large">Add Property</button>
        <a href="/my-properties.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script src="/public/assets/js/property-form.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>

