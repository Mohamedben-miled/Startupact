/**
 * Google Maps Integration
 * Initialize map with property markers
 */

let map;
let markers = [];

/**
 * Initialize map with properties
 */
function initMap(properties = []) {
    // Default center (Tunis, Tunisia)
    const defaultCenter = { lat: 36.8065, lng: 10.1815 };
    
    // Create map
    map = new google.maps.Map(document.getElementById('map'), {
        center: defaultCenter,
        zoom: 12,
        styles: [
            {
                featureType: 'poi',
                elementType: 'labels',
                stylers: [{ visibility: 'off' }]
            }
        ]
    });

    // Add markers for each property
    if (properties && properties.length > 0) {
        properties.forEach(property => {
            if (property.latitude && property.longitude) {
                addMarker(property);
            }
        });

        // Fit bounds to show all markers
        if (markers.length > 0) {
            const bounds = new google.maps.LatLngBounds();
            markers.forEach(marker => {
                bounds.extend(marker.getPosition());
            });
            map.fitBounds(bounds);
        }
    }
}

/**
 * Add marker for a property
 */
function addMarker(property) {
    const position = {
        lat: parseFloat(property.latitude),
        lng: parseFloat(property.longitude)
    };

    const marker = new google.maps.Marker({
        position: position,
        map: map,
        title: property.title,
        icon: {
            url: property.listing_type === 'rent' 
                ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png',
            scaledSize: new google.maps.Size(32, 32)
        }
    });

    // Info window
    const infoWindow = new google.maps.InfoWindow({
        content: `
            <div style="padding: 10px; min-width: 200px;">
                <h3 style="margin: 0 0 8px 0; font-size: 16px;">${escapeHtml(property.title)}</h3>
                <p style="margin: 0 0 8px 0; color: #666;">${escapeHtml(property.address || '')}</p>
                <p style="margin: 0; font-weight: bold; color: #2563eb;">${formatPrice(property.price)}</p>
                <a href="/property.php?id=${property.id}" style="display: inline-block; margin-top: 8px; color: #2563eb;">View Details</a>
            </div>
        `
    });

    marker.addListener('click', () => {
        infoWindow.open(map, marker);
    });

    markers.push(marker);
    return marker;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Format price
 */
function formatPrice(price) {
    return new Intl.NumberFormat('en-US').format(price) + ' DT';
}

