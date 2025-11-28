# ReUseIt - Sustainable Waste Management Platform

A comprehensive web-based platform for managing recyclable waste, connecting homeowners, businesses, junk vendors, and junk shops.

## 🌐 Access URL

**Main URL:** `http://localhost/Reuse_demo/ReUseIt/index.php`

## ✨ Features

### For Homeowners
- List waste items for sale
- Find nearby junkshops
- Browse marketplace
- Track transactions
- Manage purchase requests
- Photo uploads for items

### For Business Owners
- Bulk waste management
- Schedule pickups
- Analytics and reports
- Marketplace integration
- Track waste reduction

### For Junk Vendors
- Purchase from sellers
- Inventory management
- Route planning
- Sell to junk shops
- Track collections

### For Junk Shops
- Manage trade requests
- Set pricing per material
- Inventory tracking
- Analytics dashboard
- Accept/reject offers

## 🚀 Quick Start

1. **Import Database:**
   - Open phpMyAdmin
   - Create database: `reuseit_db`
   - Import: `reuseit.sql`

2. **Configure:**
   - Edit `config/config.php` if needed (defaults work for XAMPP)

3. **Access:**
   - Navigate to: `http://localhost/Reuse_demo/ReUseIt/index.php`
   - Register an account
   - Start using!

## 📁 Project Structure

```
ReUseIt/
├── api/              # API endpoints
├── assets/           # CSS, JS, images
├── config/           # Configuration files
├── includes/         # Shared PHP includes
├── pages/            # Page files by role
│   ├── homeowners/
│   ├── business/
│   ├── vendors/
│   ├── junkshops/
│   ├── lgu/
│   └── admin/
└── uploads/          # User uploads
```

## 🔐 Security

- CSRF protection on all forms
- Password hashing
- SQL injection protection
- Role-based access control
- Secure session management

## 🌍 Offline Support

The system works offline with these considerations:
- **Core features:** Work completely offline
- **Map tiles:** Require internet (but map features work offline)
- **CDN libraries:** Auto-fallback to CDN if local files missing

See `OFFLINE_SETUP.md` for full offline configuration.

## 📋 Requirements

- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx
- Modern web browser

## 📖 Documentation

- `SETUP_INSTRUCTIONS.md` - Detailed setup guide
- `OFFLINE_SETUP.md` - Offline configuration
- `IMPLEMENTATION_SUMMARY.md` - Feature documentation

## 🎨 Role-Based UI

Each user role has a distinct color scheme:
- 🏠 Homeowner: Green
- 🏢 Business: Dark Green
- 🚚 Vendor: Gold/Yellow
- 🏪 Junk Shop: Blue
- 🏛️ LGU: Red
- 🛡️ Admin: Gray

## ✅ Status

**Production Ready** - All core features functional and tested.

---

**Version:** 1.0  
**Last Updated:** 2024

