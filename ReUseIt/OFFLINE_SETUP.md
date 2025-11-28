# Offline Setup Instructions

## Quick Setup for Local/Offline Use

The system is configured to work at: `http://localhost/Reuse_demo/ReUseIt/index.php`

### Step 1: Download External Libraries (For Full Offline Support)

To make the system work completely offline, download these libraries:

#### 1. Leaflet (Map Library)
- Download from: https://unpkg.com/leaflet@1.9.4/dist/leaflet.css
- Download from: https://unpkg.com/leaflet@1.9.4/dist/leaflet.js
- Save to: `ReUseIt/assets/libs/leaflet/`

#### 2. Chart.js
- Download from: https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js
- Save to: `ReUseIt/assets/libs/chartjs/chart.umd.min.js`

#### 3. Font Awesome
- Download from: https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css
- Download the entire font-awesome package and extract to: `ReUseIt/assets/libs/fontawesome/`

### Step 2: Create Directory Structure

Create these directories if they don't exist:
```
ReUseIt/
  assets/
    libs/
      leaflet/
      chartjs/
      fontawesome/
        css/
        webfonts/
```

### Step 3: Database Setup

1. Open phpMyAdmin
2. Create database: `reuseit_db`
3. Import `reuseit.sql` file
4. Update `config/config.php` if needed (defaults should work for XAMPP)

### Step 4: File Permissions

Ensure these directories are writable:
- `uploads/waste_images/` (for photo uploads)
- `logs/` (for error logs)

### Step 5: Test the System

1. Navigate to: `http://localhost/Reuse_demo/ReUseIt/index.php`
2. Register a new account
3. Test all features

## Note on Map Tiles

The map uses OpenStreetMap tiles which require internet connection. However:
- The map will still initialize offline
- You'll see a message if tiles can't load
- All other features work without internet

## Fallback Behavior

The system is designed with CDN fallbacks:
- If local files don't exist, it automatically uses CDN
- This ensures the system works even if libraries aren't downloaded
- For true offline use, download the libraries as described above

## Current Configuration

- Base URL: `http://localhost/Reuse_demo/ReUseIt`
- Database: `reuseit_db` on `localhost`
- All paths are relative and work with this setup

