/**
 * Property Form JavaScript
 * Handles location input, map, and image preview
 */

let map;
let marker;
let autocomplete;

document.addEventListener('DOMContentLoaded', function() {
    initLocationMap();
    initAutocomplete();
    initImagePreview();
    initCurrentLocation();
});

/**
 * Initialize location map
 */
function initLocationMap() {
    const mapElement = document.getElementById('location-map');
    if (!mapElement) return;

    // Default center (Tunis, Tunisia)
    map = new google.maps.Map(mapElement, {
        center: { lat: 36.8065, lng: 10.1815 },
        zoom: 12
    });

    // Add click listener to set location
    map.addListener('click', (e) => {
        setLocation(e.latLng.lat(), e.latLng.lng());
    });
}

/**
 * Initialize address autocomplete
 */
function initAutocomplete() {
    const addressInput = document.getElementById('address');
    if (!addressInput) return;

    autocomplete = new google.maps.places.Autocomplete(addressInput, {
        types: ['address'],
        componentRestrictions: { country: 'tn' } // Tunisia
    });

    autocomplete.addListener('place_changed', () => {
        const place = autocomplete.getPlace();
        if (place.geometry) {
            setLocation(
                place.geometry.location.lat(),
                place.geometry.location.lng()
            );
        }
    });
}

/**
 * Set location coordinates and update map
 */
function setLocation(lat, lng) {
    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;

    // Update map marker
    if (marker) {
        marker.setPosition({ lat, lng });
    } else {
        marker = new google.maps.Marker({
            position: { lat, lng },
            map: map,
            draggable: true
        });

        marker.addListener('dragend', (e) => {
            setLocation(e.latLng.lat(), e.latLng.lng());
        });
    }

    map.setCenter({ lat, lng });
    map.setZoom(15);
}

/**
 * Get current location from browser
 */
function initCurrentLocation() {
    const btn = document.getElementById('get-location-btn');
    if (!btn) return;

    btn.addEventListener('click', () => {
        if (navigator.geolocation) {
            btn.disabled = true;
            btn.textContent = 'Getting location...';

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    setLocation(lat, lng);

                    // Reverse geocode to get address
                    const geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ location: { lat, lng } }, (results, status) => {
                        if (status === 'OK' && results[0]) {
                            document.getElementById('address').value = results[0].formatted_address;
                        }
                    });

                    btn.disabled = false;
                    btn.textContent = '📍 Use My Current Location';
                },
                (error) => {
                    alert('Unable to get your location. Please enter address manually.');
                    btn.disabled = false;
                    btn.textContent = '📍 Use My Current Location';
                }
            );
        } else {
            alert('Geolocation is not supported by your browser.');
        }
    });
}

/**
 * Initialize image preview
 */
function initImagePreview() {
    const fileInput = document.getElementById('images');
    const previewContainer = document.getElementById('image-preview');

    if (!fileInput || !previewContainer) return;

    fileInput.addEventListener('change', (e) => {
        previewContainer.innerHTML = '';

        Array.from(e.target.files).forEach((file) => {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (event) => {
                    const img = document.createElement('img');
                    img.src = event.target.result;
                    previewContainer.appendChild(img);
                };
                reader.readAsDataURL(file);
            }
        });
    });
}

