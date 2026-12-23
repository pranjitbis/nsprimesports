# NS Prime Sports – Production & Local Deployment Guide

Welcome to **NS Prime Sports**, a professional, modern, responsive e-commerce web platform for authentic cricket and sports equipment.

This application is built with **Core PHP 8.1+**, **MySQL**, **HTML5/CSS3/JavaScript**, **Bootstrap 5**, **Font Awesome 6**, **Swiper.js**, **Chart.js**, and **FPDF**. It requires **zero Composer dependencies, zero node modules, and zero VPS access**, making it 100% plug-and-play on any standard cPanel or shared hosting environment.

---

## 1. Quick Local Setup & Preview

### Local Server Requirements:
- PHP 8.1, 8.2, 8.3, or 8.4
- MySQL 5.7+ or 8.0+ / MariaDB 10.3+
- PDO MySQL extension enabled (`extension=pdo_mysql` in `php.ini`)
- GD extension enabled (`extension=gd` in `php.ini`)

### Running Locally with PHP Built-In Server:
Open PowerShell or Terminal in the project root:
```bash
cd "C:\Users\pranj\OneDrive\Desktop\tester\e-cormacrce"
php -S 127.0.0.1:8088
```
Then visit:
- **Customer Storefront:** [http://127.0.0.1:8088/](http://127.0.0.1:8088/)
- **Super Admin Panel:** [http://127.0.0.1:8088/admin/login.php](http://127.0.0.1:8088/admin/login.php)

---

## 2. Admin & Customer Accounts

### Super Admin Portal:
- **URL:** `/admin/login.php`
- **Account:** `superadmin` (`admin@nsprimesports.com`) — set a unique password during database provisioning or password rotation.
> *Security Note: Never publish or display default credentials on live login pages.*

### Customer Registration:
- **URL:** `/register.php` & `/login.php`
- Customers can register a new account directly via OTP verification on the storefront.

---

## 3. Deployment on cPanel / Shared Hosting (Step-by-Step)

### Step 1: Upload Files
1. Compress all files in `e-cormacrce/` into a `.zip` archive (do not include the parent folder, zip the contents directly).
2. Log into your **cPanel** dashboard.
3. Open **File Manager** and navigate to `public_html/` (or your subdomain directory e.g., `public_html/sports/`).
4. Click **Upload**, select the zip file, and extract it directly into `public_html`.

### Step 2: Create MySQL Database & User
1. In cPanel, click **MySQL Databases** or **MySQL Database Wizard**.
2. Create a new database, e.g. `cpaneluser_ns_sports`.
3. Create a new MySQL user, e.g. `cpaneluser_ns_admin`, with a strong password.
4. Add the user to the database and grant **ALL PRIVILEGES**.

### Step 3: Import `database.sql` via phpMyAdmin
1. In cPanel, open **phpMyAdmin**.
2. Select your newly created database in the left sidebar.
3. Click the **Import** tab on the top menu.
4. Click **Choose File**, select `database.sql` from your project files, and click **Go** / **Import**.
5. All 24 tables will be created with primary keys, foreign keys, indexes, and initial sports gear catalogs.

### Step 4: Configure `config/database.php`
Open `config/database.php` in cPanel File Manager Code Editor and set your credentials:
```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'cpaneluser_ns_sports');
define('DB_USER', 'cpaneluser_ns_admin');
define('DB_PASS', 'YourStrongPasswordHere');
```

### Step 5: Directory Permissions
Ensure the upload directories are writable:
- `uploads/` & all subdirectories (`products/`, `categories/`, `banners/`, `logos/`, `reviews/`) should have **`755`** permission (or `777` if required by your hosting server setup).

---

## 4. Key Platform Features Checklist

1. **Brand Identity & Responsive UI:**
   - Official NS Prime Sports shield cricket logo.
   - Brand color palette: `#080808` (Primary Black), `#E50914` (Red), `#121212` (Dark BG), `#F5F5F5` (Light Grey).
   - Zero emojis in the UI; Font Awesome 6 icons throughout.
   - Fully responsive on desktop, tablet, and mobile.

2. **Customer Storefront:**
   - Sticky navbar with brand logo, search bar, category dropdown, dynamic live cart count badge.
   - Dynamic banner slider with custom promotional headlines and CTAs.
   - Amazon-inspired product details page: main zoom gallery, thumbnail strip, stock status, ratings breakdown, Add to Cart (AJAX) and Buy Now.
   - Verified customer reviews with star ratings and photo uploads.

3. **Cart & Modular Checkout:**
   - AJAX Cart quantity increments, decrements, and item removals.
   - Coupon validation (min order, expiry, usage limit, per-customer cap).
   - India Postal Pincode API integration (`https://api.postalpincode.in/pincode/{PINCODE}`) auto-populating district and state.
   - Modular payment options: Cash on Delivery (COD) and Demo Online Payment Simulator (Card / UPI / NetBanking) with success/failure testing.

4. **PDF Invoice Engine:**
   - Pure PHP FPDF library (zero Composer requirements).
   - Includes official NS Prime Sports logo, invoice ID, itemized table, tax breakdown, and terms.

5. **Customer Dashboard (12 Sections):**
   - Dashboard, My Orders, My Cart, Track Orders (6-stage timeline), My Addresses, My Profile, My Reviews, My Referrals, Support Center (tickets), Email Notifications, Settings, and Logout.

6. **Super Admin Dashboard (13 Sections):**
   - Dashboard (Analytics cards + Chart.js revenue & orders trends).
   - Products (CRUD with multi-image gallery uploads).
   - Categories (CRUD with custom icon and order).
   - Banners (CRUD with slider display order).
   - Orders (manage status, update payment, download invoice).
   - Customers (360-degree overview of orders, spend, addresses, referrals, tickets).
   - Reviews (approve/reject/delete).
   - Coupons (manage rules & limits).
   - Referrals (real-time click, signup & order value tracking).
   - Support Tickets (chat replies & resolution).
   - Reports & Analytics (period filters & one-click CSV export).
   - Settings (General, SMTP, Gemini AI configuration, Store params).
   - Logout.
