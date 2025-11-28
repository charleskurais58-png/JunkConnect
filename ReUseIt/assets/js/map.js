// map.js - Real-time GPS Tracking & Offline Map for Mamburao, Occidental Mindoro
(function() {
  'use strict';

  // Mamburao, Occidental Mindoro coordinates (default center)
  const MAMBURAO_CENTER = [13.2833, 120.4667];
  const MAMBURAO_ZOOM = 13;

  let map = null;
  let markers = [];
  let userMarker = null;
  let userLocation = null;
  let watchId = null;
  let isTracking = false;

  // Create offline-friendly marker icons (using SVG data URIs)
  function createMarkerIcon(color = 'blue') {
    const colors = {
      blue: '#3388ff',
      green: '#2f7a3a',
      red: '#dc3545',
      yellow: '#ffc107'
    };
    const fillColor = colors[color] || colors.blue;
    
    return L.divIcon({
      className: 'custom-marker',
      html: `<div style="background-color:${fillColor}; width:30px; height:30px; border-radius:50% 50% 50% 0; transform:rotate(-45deg); border:3px solid white; box-shadow:0 2px 8px rgba(0,0,0,0.3);">
        <div style="transform:rotate(45deg); color:white; font-size:16px; line-height:30px; text-align:center;">📍</div>
      </div>`,
      iconSize: [30, 30],
      iconAnchor: [15, 30],
      popupAnchor: [0, -30]
    });
  }

  // Initialize map with Mamburao as default
  function initMap(containerId, options = {}) {
    const defaultCenter = options.center || MAMBURAO_CENTER;
    const defaultZoom = options.zoom || MAMBURAO_ZOOM;

    if (typeof L === 'undefined') {
      console.error('Leaflet library not loaded');
      const container = document.getElementById(containerId);
      if (container) {
        container.innerHTML = '<div style="padding:20px; text-align:center; color:#666; background:#f5f5f5; border-radius:8px;"><strong>Map Unavailable</strong><br><small>Leaflet library not loaded. Using offline mode.</small><br><small>Default Location: Mamburao, Occidental Mindoro</small></div>';
      }
      return null;
    }

    map = L.map(containerId, {
      center: defaultCenter,
      zoom: defaultZoom,
      zoomControl: options.zoomControl !== false
    });

    // Try multiple tile sources with offline fallback
    const tileSources = [
      {
        url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '&copy; OpenStreetMap contributors'
      },
      {
        url: 'https://{s}.tile.osm.org/{z}/{x}/{y}.png',
        attribution: '&copy; OpenStreetMap contributors'
      }
    ];

    let tileLayer = null;
    let tileIndex = 0;

    function tryNextTileSource() {
      if (tileIndex < tileSources.length) {
        const source = tileSources[tileIndex];
        tileLayer = L.tileLayer(source.url, {
          maxZoom: 19,
          attribution: source.attribution,
          errorTileUrl: 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjU2IiBoZWlnaHQ9IjI1NiIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjU2IiBoZWlnaHQ9IjI1NiIgZmlsbD0iI2Y1ZjVmNSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM5OTk5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5NYW1idXJhbywgT2NjaWRlbnRhbCBNaW5kb3JvPC90ZXh0Pjwvc3ZnPg=='
        });
        
        tileLayer.addTo(map);
        
        tileLayer.on('tileerror', function() {
          tileIndex++;
          if (tileIndex < tileSources.length) {
            map.removeLayer(tileLayer);
            tryNextTileSource();
          } else {
            showOfflineNotice(containerId);
          }
        });
      } else {
        showOfflineNotice(containerId);
      }
    }

    tryNextTileSource();

    // Add Mamburao center marker
    const mamburaoMarker = L.marker(MAMBURAO_CENTER, {
      icon: createMarkerIcon('green')
    }).addTo(map).bindPopup(`
      <div style="text-align:center;">
        <strong>📍 Mamburao, Occidental Mindoro</strong><br>
        <small>Default Location</small>
      </div>
    `);

    // Try to get user's current location
    if (navigator.geolocation && options.getUserLocation !== false) {
      getCurrentLocation();
    } else {
      // Default to Mamburao if GPS not available
      userLocation = MAMBURAO_CENTER;
    }

    return map;
  }

  function showOfflineNotice(containerId) {
    if (!document.getElementById('map-offline-notice')) {
      const notice = document.createElement('div');
      notice.id = 'map-offline-notice';
      notice.style.cssText = 'position:absolute; top:10px; left:10px; background:#fff3cd; padding:10px 14px; border-radius:6px; font-size:12px; z-index:1000; border:2px solid #ffc107; max-width:250px; box-shadow:0 4px 12px rgba(0,0,0,0.15);';
      notice.innerHTML = `
        <div style="font-weight:600; margin-bottom:4px;">⚠️ Offline Mode</div>
        <div style="font-size:11px;">Map tiles unavailable. Using Mamburao, Occidental Mindoro as default location. GPS tracking still works.</div>
      `;
      const container = document.getElementById(containerId);
      if (container) {
        container.appendChild(notice);
        setTimeout(() => {
          if (notice.parentNode) {
            notice.style.opacity = '0.7';
          }
        }, 5000);
      }
    }
  }

  // Get current location (one-time)
  function getCurrentLocation() {
    if (!navigator.geolocation) {
      userLocation = MAMBURAO_CENTER;
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (position) => {
        userLocation = [position.coords.latitude, position.coords.longitude];
        updateUserMarker(userLocation, 'Your Current Location');
        if (map) {
          map.setView(userLocation, 15);
        }
      },
      (error) => {
        console.log('Geolocation error:', error);
        userLocation = MAMBURAO_CENTER;
        updateUserMarker(MAMBURAO_CENTER, 'Mamburao, Occidental Mindoro (Default)');
      },
      {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 0
      }
    );
  }

  // Start real-time GPS tracking
  function startGPSTracking(callback) {
    if (!navigator.geolocation) {
      console.warn('Geolocation not supported');
      return null;
    }

    if (isTracking) {
      console.log('GPS tracking already active');
      return watchId;
    }

    isTracking = true;
    watchId = navigator.geolocation.watchPosition(
      (position) => {
        const newLocation = [position.coords.latitude, position.coords.longitude];
        const accuracy = position.coords.accuracy || 0;
        
        userLocation = newLocation;
        updateUserMarker(newLocation, `
          <div style="text-align:center;">
            <strong>📍 Your Location</strong><br>
            <small>Lat: ${newLocation[0].toFixed(6)}</small><br>
            <small>Lng: ${newLocation[1].toFixed(6)}</small><br>
            ${accuracy > 0 ? `<small>Accuracy: ±${Math.round(accuracy)}m</small>` : ''}
          </div>
        `);
        
        if (map) {
          map.setView(newLocation, Math.max(map.getZoom(), 15));
        }

        if (callback) {
          callback(newLocation, accuracy);
        }
      },
      (error) => {
        console.error('GPS tracking error:', error);
        isTracking = false;
        if (error.code === error.PERMISSION_DENIED) {
          alert('GPS permission denied. Using Mamburao as default location.');
        }
        userLocation = MAMBURAO_CENTER;
      },
      {
        enableHighAccuracy: true,
        timeout: 5000,
        maximumAge: 1000
      }
    );

    return watchId;
  }

  // Stop GPS tracking
  function stopGPSTracking() {
    if (watchId !== null) {
      navigator.geolocation.clearWatch(watchId);
      watchId = null;
      isTracking = false;
    }
  }

  // Update user marker on map
  function updateUserMarker(location, popupText) {
    if (!map) return;

    if (userMarker) {
      map.removeLayer(userMarker);
    }

    userMarker = L.marker(location, {
      icon: createMarkerIcon('blue'),
      draggable: false
    }).addTo(map);

    if (popupText) {
      userMarker.bindPopup(popupText).openPopup();
    }

    // Add pulsing circle for real-time tracking
    if (isTracking) {
      const circle = L.circle(location, {
        color: '#3388ff',
        fillColor: '#3388ff',
        fillOpacity: 0.1,
        radius: 50
      }).addTo(map);
      
      setTimeout(() => {
        if (map && circle) {
          map.removeLayer(circle);
        }
      }, 2000);
    }
  }

  // Calculate distance between two coordinates (Haversine formula)
  function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // Earth's radius in km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c; // Distance in km
  }

  // Load and display junkshops on map
  async function loadJunkshops(filters = {}) {
    if (!map) return [];

    try {
      const params = new URLSearchParams();
      if (filters.material) params.append('material', filters.material);
      if (filters.maxDistance) params.append('maxDistance', filters.maxDistance);
      
      // Use user location or default to Mamburao
      const searchLocation = userLocation || MAMBURAO_CENTER;
      params.append('lat', searchLocation[0]);
      params.append('lng', searchLocation[1]);

      const response = await fetch(`../../api/junkshops_list.php?${params.toString()}`);
      const junkshops = await response.json();

      // Clear existing markers
      markers.forEach(marker => map.removeLayer(marker));
      markers = [];

      junkshops.forEach(shop => {
        if (shop.lat && shop.lng) {
          const distance = calculateDistance(
            searchLocation[0], searchLocation[1],
            parseFloat(shop.lat), parseFloat(shop.lng)
          );

          const marker = L.marker([shop.lat, shop.lng], {
            icon: createMarkerIcon('green')
          }).addTo(map);

          let popupContent = `
            <div style="min-width:200px;">
              <strong>${shop.name || 'Junkshop'}</strong><br>
              ${shop.address ? `<small>${shop.address}</small><br>` : ''}
              ${shop.phone ? `<small>📞 ${shop.phone}</small><br>` : ''}
              <small>📍 ${distance.toFixed(2)} km from ${userLocation ? 'your location' : 'Mamburao'}</small><br>
              ${shop.materials_accepted ? `<small>Accepts: ${Array.isArray(shop.materials_accepted) ? shop.materials_accepted.join(', ') : shop.materials_accepted}</small>` : ''}
              <div style="margin-top:8px;">
                <button class="btn" onclick="window.openContact('${shop.user_id || shop.id}')" style="width:100%;">Contact</button>
              </div>
            </div>
          `;

          marker.bindPopup(popupContent);
          markers.push(marker);
        }
      });

      // Fit map to show all markers
      if (markers.length > 0) {
        const group = new L.featureGroup(markers);
        if (userMarker) group.addLayer(userMarker);
        map.fitBounds(group.getBounds().pad(0.1));
      }

      return junkshops;
    } catch (error) {
      console.error('Error loading junkshops:', error);
      return [];
    }
  }

  // Load marketplace items on map
  async function loadMarketplaceItems(filters = {}) {
    if (!map) return [];

    try {
      const params = new URLSearchParams();
      if (filters.material) params.append('material', filters.material);
      if (filters.maxPrice) params.append('maxPrice', filters.maxPrice);

      const response = await fetch(`../../api/posts_list.php?${params.toString()}`);
      const items = await response.json();

      // Clear existing item markers
      markers.forEach(marker => {
        if (marker.options.itemMarker) {
          map.removeLayer(marker);
        }
      });
      markers = markers.filter(m => !m.options.itemMarker);

      items.forEach(item => {
        if (item.lat && item.lng) {
          const marker = L.circleMarker([item.lat, item.lng], {
            radius: 8,
            fillColor: '#2f7a3a',
            color: '#fff',
            weight: 2,
            fillOpacity: 0.8,
            itemMarker: true
          }).addTo(map);

          const popupContent = `
            <div style="min-width:200px;">
              <strong>${item.title}</strong><br>
              <small>${item.material || '—'} • ${item.qty || 0} ${item.unit || 'kg'}</small><br>
              <strong>₱${Number(item.price || 0).toFixed(2)}</strong><br>
              <div style="margin-top:8px;">
                <button class="btn" onclick="window.viewItem(${item.id})" style="width:100%;">View Details</button>
              </div>
            </div>
          `;

          marker.bindPopup(popupContent);
          markers.push(marker);
        }
      });

      return items;
    } catch (error) {
      console.error('Error loading marketplace items:', error);
      return [];
    }
  }

  // Export functions to window for global access
  window.MapUtils = {
    init: initMap,
    loadJunkshops: loadJunkshops,
    loadMarketplaceItems: loadMarketplaceItems,
    calculateDistance: calculateDistance,
    getMap: () => map,
    getUserLocation: () => userLocation || MAMBURAO_CENTER,
    getMamburaoCenter: () => MAMBURAO_CENTER,
    startGPSTracking: startGPSTracking,
    stopGPSTracking: stopGPSTracking,
    isTracking: () => isTracking,
    setUserLocation: (lat, lng) => {
      userLocation = [lat, lng];
      if (map) {
        map.setView(userLocation, 15);
        updateUserMarker(userLocation, 'Your Location');
      }
    },
    centerOnMamburao: () => {
      if (map) {
        map.setView(MAMBURAO_CENTER, MAMBURAO_ZOOM);
      }
    }
  };

  // Helper functions for UI interactions
  window.openContact = function(userId) {
    if (window.openChat) {
      window.openChat(userId);
    } else {
      window.location.href = `../../pages/homeowners/chat.php?user_id=${userId}`;
    }
  };

  window.viewItem = function(itemId) {
    window.location.href = `../../pages/homeowners/marketplace.php?item_id=${itemId}`;
  };

})();
