# 🌿 Fresh Inventory — Shop Management System
### Student: Rubal Paudyal | P2837547 | DMU Computer Science
### Supervisor: Dr. Idongesit Williams

---

## 📦 Installation Guide

### Requirements
- PHP 7.4+ or PHP 8.x
- MySQL 5.7+ / MariaDB
- Apache or Nginx (XAMPP / WAMP / LAMP recommended)
- phpMyAdmin (optional, for DB management)

---

### Step 1 — Set Up the Database

1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Click **Import**
3. Select the file `fresh_inventory.sql`
4. Click **Go** — the `fresh_inventory` database will be created with sample data

---

### Step 2 — Configure Database Connection

Open `includes/db.php` and update:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Your MySQL username
define('DB_PASS', '');           // Your MySQL password
define('DB_NAME', 'fresh_inventory');
```

---

### Step 3 — Place Files in Web Server

**XAMPP**: Copy the `fresh_inventory` folder to `C:/xampp/htdocs/`

**WAMP**: Copy to `C:/wamp64/www/`

**Linux**: Copy to `/var/www/html/`

---

### Step 4 — Set Upload Permissions

The `uploads/` folder needs write permissions:

**Linux/Mac:**
```bash
chmod 755 uploads/
```

**Windows (XAMPP):** Usually works by default.

---

### Step 5 — Access the Application

Open your browser and go to:
```
http://localhost/fresh_inventory/
```

**Default Login:**
- Username: `admin`
- Password: `admin123`

---

## 🚀 Features

| Feature | Description |
|---------|-------------|
| 📊 Dashboard | Live stats, expiry warnings, category chart |
| 📦 Product Management | Add/Edit/Delete products with image upload |
| 🖼️ Image Upload | Drag & drop product photos (JPG/PNG/WEBP) |
| ⏰ Expiry Tracker | Card-view with visual freshness indicator |
| 🔔 Smart Alerts | Auto-generated expired/near-expiry alerts |
| 📂 Categories | Create and manage product categories |
| 📈 Reports | Inventory health, waste risk score, value reports |
| 🔍 Live Search | Real-time product search in topbar |
| 📝 Activity Logs | Full audit trail of inventory changes |
| 🔐 Authentication | Secure login/logout with session management |

---

## 🗂️ Project Structure

```
fresh_inventory/
├── assets/
│   ├── css/style.css         Main stylesheet
│   └── js/app.js             JavaScript functions
├── includes/
│   ├── db.php                Database connection & config
│   ├── header.php            Sidebar + topbar template
│   └── footer.php            Footer template
├── uploads/                  Product images (auto-created)
├── index.php                 Dashboard
├── login.php                 Authentication
├── logout.php                Session destroy
├── products.php              Product listing
├── add_product.php           Add new product
├── edit_product.php          Edit existing product
├── view_product.php          Product detail view
├── delete_product.php        Delete handler
├── expiry_tracker.php        Expiry monitoring
├── categories.php            Category management
├── alerts.php                Alert centre
├── logs.php                  Activity log viewer
├── reports.php               Analytics & reports
├── search.php                AJAX search handler
└── fresh_inventory.sql       Database schema + sample data
```

---

## 📱 Technology Stack

- **Frontend**: HTML5, CSS3 (custom design system), Vanilla JavaScript
- **Backend**: PHP 8.x
- **Database**: MySQL via MySQLi
- **Icons**: Font Awesome 6
- **Fonts**: Syne + DM Sans (Google Fonts)
- **No frameworks required** — pure PHP, no Composer needed

---

*Fresh Inventory — Built for DMU Computer Science Final Year Project, 2026*
