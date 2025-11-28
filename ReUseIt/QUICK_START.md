# 🚀 Quick Start Guide

## Access URL
**http://localhost/Reuse_demo/ReUseIt/index.php**

## ✅ Setup Checklist

### 1. Database Setup (5 minutes)
- [ ] Open phpMyAdmin: `http://localhost/phpmyadmin`
- [ ] Create database: `reuseit_db`
- [ ] Import file: `ReUseIt/reuseit.sql`
- [ ] Verify tables created

### 2. Configuration (1 minute)
- [ ] Check `config/config.php` (defaults work for XAMPP)
- [ ] Verify database name: `reuseit_db`
- [ ] Verify database user: `root`
- [ ] Verify database password: (empty for XAMPP)

### 3. File Permissions (1 minute)
- [ ] Create folder: `ReUseIt/uploads/waste_images/`
- [ ] Set folder permissions: Read/Write
- [ ] Create folder: `ReUseIt/logs/` (if not exists)

### 4. Test Access (2 minutes)
- [ ] Open: `http://localhost/Reuse_demo/ReUseIt/index.php`
- [ ] Register a test account
- [ ] Login and check dashboard loads
- [ ] Test GPS tracker (allow location permission)

## 🗺️ GPS & Map Features

### Real-time GPS Tracking
- **Page**: GPS Tracker (in navigation menu)
- **Features**: 
  - Start/Stop tracking
  - Real-time location updates
  - Save location
  - Center on Mamburao

### Default Location
- **Mamburao, Occidental Mindoro**
- Coordinates: 13.2833, 120.4667
- All maps default to this location

### Offline Support
- ✅ Works without internet
- ✅ GPS tracking works offline
- ⚠️ Map tiles need internet (but features work without)

## 🎯 Key Features by Role

### Homeowner
- ✅ Dashboard with stats
- ✅ Add waste items (with photos)
- ✅ Find nearby junkshops (GPS-enabled)
- ✅ Real-time GPS tracker
- ✅ Marketplace (buy/sell)
- ✅ Transaction tracking

### Business Owner
- ✅ Bulk waste management
- ✅ Pickup scheduling
- ✅ Analytics & reports
- ✅ Junkshop finder

### Junk Vendor
- ✅ Purchase management
- ✅ Inventory tracking
- ✅ Route planning
- ✅ GPS tracking

### Junk Shop
- ✅ Trade request management
- ✅ Pricing management
- ✅ Inventory tracking
- ✅ Analytics

## 🔧 Troubleshooting

### "Database connection failed"
→ Check MySQL is running in XAMPP
→ Verify database name in config.php

### "Map not loading"
→ Check internet (for tiles)
→ Map features work without tiles
→ GPS works offline

### "GPS not working"
→ Allow location permission in browser
→ Check HTTPS or localhost (required for some browsers)
→ System defaults to Mamburao if GPS unavailable

### "Photo upload fails"
→ Check `uploads/waste_images/` folder exists
→ Verify folder permissions (writable)
→ Check PHP upload settings

## 📱 Testing GPS Features

1. **Open GPS Tracker page**
2. **Click "Start GPS Tracking"**
3. **Allow location permission**
4. **Watch real-time updates**
5. **Click "Center on Mamburao"** to return to default

## 🌐 Offline Testing

1. **Disconnect internet**
2. **Open the system**
3. **GPS tracking still works**
4. **Map features work (without tiles)**
5. **All core features functional**

## ✅ Verification

After setup, you should be able to:
- [x] Register accounts
- [x] Login
- [x] See role-specific dashboards
- [x] Use GPS tracker
- [x] View maps (with or without internet)
- [x] Create waste listings
- [x] Browse marketplace
- [x] Find junkshops
- [x] Track transactions

---

**System is ready!** 🎉

Access at: **http://localhost/Reuse_demo/ReUseIt/index.php**

