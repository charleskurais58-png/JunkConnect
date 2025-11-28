# ReUseIt - Setup Instructions

## 🚀 Quick Start

### System URL
**Access the system at:** `http://localhost/Reuse_demo/ReUseIt/index.php`

## 📋 Setup Steps

### 1. Database Setup

1. Open **phpMyAdmin** (usually at `http://localhost/phpmyadmin`)
2. Create a new database named: `reuseit_db`
3. Select the database
4. Click **Import** tab
5. Choose the file: `ReUseIt/reuseit.sql`
6. Click **Go** to import

### 2. Configuration Check

The system is pre-configured for XAMPP:
- Database Host: `127.0.0.1`
- Database Name: `reuseit_db`
- Database User: `root`
- Database Password: (empty - XAMPP default)

If your setup is different, edit: `ReUseIt/config/config.php`

### 3. File Permissions

Make sure these directories are writable:
- `ReUseIt/uploads/waste_images/` - For photo uploads
- `ReUseIt/logs/` - For error logs

**Windows:** Right-click folder → Properties → Security → Edit → Allow "Write"

### 4. Test the System

1. Open browser: `http://localhost/Reuse_demo/ReUseIt/index.php`
2. Register a new account (choose any role)
3. Login and explore the dashboard

## 🌐 Offline/Online Mode

### Online Mode (Default)
The system works immediately with internet connection:
- Uses CDN for libraries (Leaflet, Chart.js, Font Awesome)
- Map tiles load from OpenStreetMap
- All features work normally

### Offline Mode Setup (Optional)

For **complete offline functionality**, download these libraries:

#### Option 1: Manual Download

1. **Leaflet** (Map Library):
   - CSS: https://unpkg.com/leaflet@1.9.4/dist/leaflet.css
   - JS: https://unpkg.com/leaflet@1.9.4/dist/leaflet.js
   - Save to: `ReUseIt/assets/libs/leaflet/`

2. **Chart.js**:
   - JS: https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js
   - Save to: `ReUseIt/assets/libs/chartjs/chart.umd.min.js`

3. **Font Awesome**:
   - Download: https://fontawesome.com/download
   - Extract to: `ReUseIt/assets/libs/fontawesome/`

#### Option 2: Use CDN Fallback (Recommended)
The system automatically falls back to CDN if local files don't exist. This means:
- ✅ Works online immediately
- ✅ Works offline if libraries are downloaded
- ✅ No action needed for basic use

## 🗺️ Map Functionality

**Note:** Map tiles require internet connection. However:
- ✅ Map interface works offline
- ✅ Markers and features work offline
- ✅ Only the background tiles need internet
- ✅ System shows a notice if tiles can't load

## ✅ Verification Checklist

After setup, verify:

- [ ] Database imported successfully
- [ ] Can access: `http://localhost/Reuse_demo/ReUseIt/index.php`
- [ ] Can register a new account
- [ ] Can login
- [ ] Dashboard loads correctly
- [ ] Navigation menu appears
- [ ] Can create a waste listing
- [ ] Can browse marketplace

## 🔧 Troubleshooting

### Issue: "Database connection failed"
**Solution:** 
- Check MySQL is running in XAMPP
- Verify database name in `config/config.php`
- Check database credentials

### Issue: "Page not found" or 404 errors
**Solution:**
- Verify URL: `http://localhost/Reuse_demo/ReUseIt/index.php`
- Check Apache is running in XAMPP
- Verify file structure matches expected paths

### Issue: "Map not loading"
**Solution:**
- Check internet connection (for map tiles)
- Map will still work for markers/features without tiles
- See offline setup instructions above

### Issue: "Photo upload fails"
**Solution:**
- Check `uploads/waste_images/` directory exists
- Verify directory permissions (writable)
- Check PHP upload settings in `php.ini`

## 📱 System Requirements

- **PHP:** 7.4 or higher
- **MySQL:** 5.7 or higher
- **Web Server:** Apache (XAMPP includes this)
- **Browser:** Modern browser with JavaScript enabled

## 🎯 Default Accounts

No default accounts are created for security. Register new accounts through the registration page.

## 📞 Support

If you encounter issues:
1. Check error logs in: `ReUseIt/logs/error_log.txt`
2. Check browser console for JavaScript errors
3. Verify all setup steps above

---

**System Status:** ✅ Ready to use at `http://localhost/Reuse_demo/ReUseIt/index.php`

