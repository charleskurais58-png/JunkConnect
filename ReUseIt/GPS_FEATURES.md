# GPS & Map Features - Mamburao Based

## 🗺️ Real-time GPS Tracking

The system includes comprehensive GPS tracking features:

### Features:
1. **Real-time GPS Tracking**
   - Continuous location updates
   - Works offline (uses cached location)
   - Accuracy display
   - Visual tracking indicator

2. **Mamburao Default Location**
   - Default center: 13.2833° N, 120.4667° E
   - All maps default to Mamburao, Occidental Mindoro
   - One-click return to Mamburao center

3. **Offline Map Support**
   - Works without internet connection
   - Offline tile fallback
   - GPS tracking works offline
   - Map features functional without tiles

## 📍 GPS Tracker Page

Access: `pages/homeowners/gps_tracker.php`

**Features:**
- Start/Stop real-time GPS tracking
- Display current coordinates
- Show GPS accuracy
- Save location to database
- Center on Mamburao button
- Live map with tracking indicator

## 🗺️ Map Features

### Default Location
- **Mamburao, Occidental Mindoro**
- Coordinates: 13.2833, 120.4667
- Zoom level: 13

### Offline Capabilities
- Map initializes even without internet
- Shows offline notice if tiles unavailable
- All map features work (markers, popups, etc.)
- GPS tracking independent of map tiles

### Real-time Updates
- GPS updates every second when tracking
- Automatic map centering on location
- Visual pulsing circle for active tracking
- Distance calculations from user location

## 🔧 Usage

### Start GPS Tracking
```javascript
window.MapUtils.startGPSTracking((location, accuracy) => {
  console.log('Location:', location);
  console.log('Accuracy:', accuracy);
});
```

### Stop GPS Tracking
```javascript
window.MapUtils.stopGPSTracking();
```

### Center on Mamburao
```javascript
window.MapUtils.centerOnMamburao();
```

### Get Current Location
```javascript
const location = window.MapUtils.getUserLocation();
// Returns [lat, lng] or Mamburao coordinates if GPS unavailable
```

## 📱 Browser Compatibility

- **Chrome/Edge**: Full GPS support
- **Firefox**: Full GPS support
- **Safari**: Full GPS support (requires HTTPS or localhost)
- **Mobile**: Full GPS support with high accuracy

## ⚠️ Permissions

The system requests GPS permission on first use. If denied:
- Defaults to Mamburao coordinates
- All features still work
- User can manually set location

## 🌐 Offline Mode

**What works offline:**
- ✅ GPS tracking
- ✅ Map markers
- ✅ Distance calculations
- ✅ Location saving
- ✅ All map features

**What requires internet:**
- ⚠️ Map tiles (background images)
- ✅ System works without tiles

## 🎯 Mamburao Integration

All features are Mamburao-based:
- Default map center
- Default search location
- Fallback location
- Reference point for distances

---

**Status**: ✅ Fully functional with real-time GPS and offline support

