/**
 * Property Map Module
 * Clean, modular Google Maps implementation for property listings
 * 
 * Features:
 * - Handles exact, approximate, and hidden location precision
 * - Marker click opens property slide-in panel
 * - Card hover highlights markers
 * - Auto-fits bounds to visible properties
 * - Works in preview mode (homepage) and interactive mode (properties page)
 */

(function() {
    'use strict';

    // City center coordinates for Tunisia (fallback when no coordinates)
    const CITY_CENTERS = {
        'Tunis': { lat: 36.8065, lng: 10.1815 },
        'Sfax': { lat: 34.7406, lng: 10.7603 },
        'Sousse': { lat: 35.8254, lng: 10.6360 },
        'Kairouan': { lat: 35.6711, lng: 10.1007 },
        'Bizerte': { lat: 37.2744, lng: 9.8739 },
        'Gabès': { lat: 33.8815, lng: 10.0982 },
        'Ariana': { lat: 36.8601, lng: 10.1934 },
        'Gafsa': { lat: 34.4250, lng: 8.7842 },
        'Monastir': { lat: 35.7774, lng: 10.8262 },
        'Ben Arous': { lat: 36.7531, lng: 10.2189 }
    };

    const DEFAULT_CENTER = { lat: 36.8065, lng: 10.1815 }; // Tunis

    /**
     * PropertyMap Class
     * Main map controller
     */
    class PropertyMap {
        constructor(containerId, options = {}) {
            this.containerId = containerId;
            this.container = document.getElementById(containerId);
            
            if (!this.container) {
                console.warn(`Map container #${containerId} not found`);
                return;
            }

            // Options
            this.options = {
                previewMode: options.previewMode || false, // Homepage: no interaction
                mutedStyles: options.mutedStyles || false, // Homepage: muted appearance
                center: options.center || DEFAULT_CENTER,
                zoom: options.zoom || 12,
                ...options
            };

            // State
            this.map = null;
            this.markers = {}; // { propertyId: marker }
            this.properties = [];
            this.bounds = null;
            this.isInitialized = false;

            // Initialize when Google Maps is ready
            this.init();
        }

        /**
         * Initialize map
         */
        init() {
            if (this.isInitialized) return;

            // Wait for Google Maps API
            if (typeof google === 'undefined' || !google.maps) {
                if (window.googleMapsLoaded) {
                    // API loaded but not ready yet
                    setTimeout(() => this.init(), 100);
                } else {
                    // Wait for API load event
                    window.addEventListener('googlemapsloaded', () => this.init(), { once: true });
                    // Fallback timeout
                    setTimeout(() => {
                        if (!this.isInitialized && typeof google === 'undefined') {
                            this.showError('Google Maps API failed to load');
                        }
                    }, 5000);
                }
                return;
            }

            try {
                this.createMap();
                this.isInitialized = true;
            } catch (error) {
                console.error('Map initialization error:', error);
                this.showError('Failed to initialize map');
            }
        }

        /**
         * Create Google Maps instance
         */
        createMap() {
            const mapOptions = {
                center: this.options.center,
                zoom: this.options.zoom,
                styles: this.options.mutedStyles ? this.getMutedStyles() : [],
                disableDefaultUI: this.options.previewMode,
                zoomControl: !this.options.previewMode,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: !this.options.previewMode,
                gestureHandling: this.options.previewMode ? 'none' : 'auto'
            };

            this.map = new google.maps.Map(this.container, mapOptions);
            this.bounds = new google.maps.LatLngBounds();
        }

        /**
         * Get muted map styles for preview mode
         */
        getMutedStyles() {
            return [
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
        }

        /**
         * Set properties and render markers
         * @param {Array} properties - Array of property objects
         */
        setProperties(properties) {
            if (!this.isInitialized) {
                // Store for later initialization
                this.properties = properties;
                return;
            }

            this.properties = properties || [];
            this.clearMarkers();
            this.addMarkers();
            this.fitBounds();
        }

        /**
         * Clear all markers
         */
        clearMarkers() {
            Object.values(this.markers).forEach(marker => {
                if (marker.circle) marker.circle.setMap(null);
                marker.setMap(null);
            });
            this.markers = {};
            this.bounds = new google.maps.LatLngBounds();
        }

        /**
         * Add markers for all properties
         */
        addMarkers() {
            this.properties.forEach(property => {
                const position = this.getPropertyPosition(property);
                if (position) {
                    this.addMarker(property, position);
                }
            });
        }

        /**
         * Get position for a property (handles location precision)
         * @param {Object} property - Property object
         * @returns {Object|null} - { lat, lng } or null
         */
        getPropertyPosition(property) {
            const precision = property.location_precision || 'approximate';
            
            // Exact location: use provided coordinates
            if (precision === 'exact' && property.latitude && property.longitude) {
                return {
                    lat: parseFloat(property.latitude),
                    lng: parseFloat(property.longitude)
                };
            }

            // Approximate or hidden: use city center with fuzzing
            if (property.city) {
                const cityCenter = CITY_CENTERS[property.city] || DEFAULT_CENTER;
                // Add small random offset (fuzzing) - ±0.01 degrees (~1km)
                const offset = () => (Math.random() - 0.5) * 0.02;
                return {
                    lat: cityCenter.lat + offset(),
                    lng: cityCenter.lng + offset()
                };
            }

            // Fallback to default center with fuzzing
            const offset = () => (Math.random() - 0.5) * 0.02;
            return {
                lat: DEFAULT_CENTER.lat + offset(),
                lng: DEFAULT_CENTER.lng + offset()
            };
        }

        /**
         * Add a single marker
         * @param {Object} property - Property object
         * @param {Object} position - { lat, lng }
         */
        addMarker(property, position) {
            const precision = property.location_precision || 'approximate';
            const listingType = property.listing_type || 'rent';

            // Marker icon based on listing type
            const iconUrl = listingType === 'rent' 
                ? 'http://maps.google.com/mapfiles/ms/icons/green-dot.png'
                : 'http://maps.google.com/mapfiles/ms/icons/red-dot.png';

            // Marker size based on precision
            let iconSize = 24;
            if (precision === 'exact') iconSize = 28;
            else if (precision === 'hidden') iconSize = 20;

            const marker = new google.maps.Marker({
                position: position,
                map: this.map,
                title: property.title || 'Property',
                icon: {
                    url: iconUrl,
                    scaledSize: new google.maps.Size(iconSize, iconSize)
                },
                animation: google.maps.Animation.DROP,
                zIndex: precision === 'exact' ? 1000 : 500
            });

            // For hidden locations, add a circle to show approximate area
            if (precision === 'hidden') {
                const circle = new google.maps.Circle({
                    map: this.map,
                    center: position,
                    radius: 500, // 500 meters
                    fillColor: listingType === 'rent' ? '#10b981' : '#ef4444',
                    fillOpacity: 0.2,
                    strokeColor: listingType === 'rent' ? '#10b981' : '#ef4444',
                    strokeOpacity: 0.5,
                    strokeWeight: 2
                });
                marker.circle = circle;
            }

            // Click handler: open property slide-in panel
            marker.addListener('click', () => {
                if (property.id && window.openPropertyPanel) {
                    window.openPropertyPanel(property.id);
                }
            });

            // Store marker
            this.markers[property.id] = marker;
            this.bounds.extend(position);
        }

        /**
         * Fit map bounds to show all markers
         */
        fitBounds() {
            if (!this.bounds || this.bounds.isEmpty()) {
                // No markers, use default center
                this.map.setCenter(this.options.center);
                this.map.setZoom(this.options.zoom);
                return;
            }

            // Add padding
            const padding = 0.1;
            const ne = this.bounds.getNorthEast();
            const sw = this.bounds.getSouthWest();
            const latDiff = (ne.lat() - sw.lat()) * padding;
            const lngDiff = (ne.lng() - sw.lng()) * padding;
            
            this.bounds.extend({ lat: ne.lat() + latDiff, lng: ne.lng() + lngDiff });
            this.bounds.extend({ lat: sw.lat() - latDiff, lng: sw.lng() - lngDiff });
            
            this.map.fitBounds(this.bounds);
        }

        /**
         * Highlight marker (for card hover)
         * @param {number} propertyId - Property ID
         */
        highlightMarker(propertyId) {
            const marker = this.markers[propertyId];
            if (!marker) return;

            const currentIcon = marker.getIcon();
            marker.setIcon({
                url: currentIcon.url,
                scaledSize: new google.maps.Size(36, 36)
            });
            marker.setZIndex(2000);
        }

        /**
         * Unhighlight marker
         * @param {number} propertyId - Property ID
         */
        unhighlightMarker(propertyId) {
            const marker = this.markers[propertyId];
            if (!marker) return;

            const precision = this.properties.find(p => p.id === propertyId)?.location_precision || 'approximate';
            const size = precision === 'exact' ? 28 : precision === 'hidden' ? 20 : 24;
            
            const currentIcon = marker.getIcon();
            marker.setIcon({
                url: currentIcon.url,
                scaledSize: new google.maps.Size(size, size)
            });
            marker.setZIndex(precision === 'exact' ? 1000 : 500);
        }

        /**
         * Show error message
         * @param {string} message - Error message
         */
        showError(message) {
            this.container.setAttribute('data-error', 'true');
            this.container.innerHTML = `
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; padding: 40px; color: #64748b; background: rgba(248, 250, 252, 0.8); border-radius: 0 0 16px 16px;">
                    <div style="font-size: 48px; margin-bottom: 16px; opacity: 0.5;">🗺️</div>
                    <p style="margin: 0 0 8px 0; font-size: 16px; font-weight: 600; color: #334155;">Map Preview Unavailable</p>
                    <p style="margin: 0; font-size: 14px; color: #94a3b8;">Please check your Google Maps API key configuration</p>
                </div>
            `;
        }

        /**
         * Escape HTML to prevent XSS
         * @param {string} text - Text to escape
         * @returns {string} - Escaped text
         */
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    }

    // Export to global scope
    window.PropertyMap = PropertyMap;

    /**
     * Initialize map when DOM is ready
     * Looks for data-properties attribute on map container
     */
    function initMaps() {
        // Find all map containers with data-properties attribute
        document.querySelectorAll('[data-properties]').forEach(container => {
            const containerId = container.id;
            if (!containerId) {
                console.warn('Map container missing ID');
                return;
            }

            try {
                const propertiesJson = container.getAttribute('data-properties');
                const properties = JSON.parse(propertiesJson || '[]');
                
                const previewMode = container.hasAttribute('data-preview-mode');
                const mutedStyles = container.hasAttribute('data-muted-styles');

                const map = new PropertyMap(containerId, {
                    previewMode: previewMode,
                    mutedStyles: mutedStyles || previewMode
                });

                map.setProperties(properties);

                // Store map instance for hover effects
                container._propertyMap = map;
                
                // Dispatch ready event
                container.dispatchEvent(new Event('propertymapready'));
            } catch (error) {
                console.error(`Failed to initialize map ${containerId}:`, error);
            }
        });
    }

    // Initialize when ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMaps);
    } else {
        initMaps();
    }

    // Also initialize when Google Maps loads
    window.addEventListener('googlemapsloaded', initMaps);

})();

