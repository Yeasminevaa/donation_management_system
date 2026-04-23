# HopeRelief — Donation Management System
### A Portfolio-Level NGO Disaster Relief Fundraising Platform

---

## 📁 File & Folder Structure

```
EVA's Donation Project/
├── index.php                   ← Public homepage (campaigns list)
├── campaign.php                ← Campaign detail + donation form
├── leaderboard.php             ← Top donors leaderboard
├── api.php                     ← AJAX API (donate, get_campaign_data, report)
├── schema.sql                  ← Full MySQL schema + sample data
├── .env                        ← Environment variables (DB config)
│
├── includes/
│   ├── db.php                  ← PDO database connection
│   ├── functions.php           ← Helper functions (sanitize, format, etc.)
│   ├── header.php              ← Public site header/nav
│   └── footer.php              ← Public site footer
│
├── admin/
│   ├── index.php               ← Admin dashboard (stats, reports, recent)
│   ├── campaigns.php           ← Manage campaigns (CRUD + status toggle)
│   ├── donations.php           ← View all donations (paginated, searchable)
│   ├── reports.php             ← Fraud reports management
│   ├── login.php               ← Admin authentication page
│   ├── logout.php              ← Admin logout
│   ├── header.php              ← Admin panel header (sidebar layout)
│   └── footer.php              ← Admin panel footer
│
└── assets/
    ├── css/
    │   ├── style.css           ← Main design system (900+ lines)
    │   └── admin.css           ← Admin-specific styles
    ├── js/
    │   └── main.js             ← All JavaScript (AJAX, toast, counters, nav)
    └── images/                 ← Project assets
```

---

## 🚀 How to Run on XAMPP (Step-by-Step)

### Step 1: Place the Project
Copy/move the entire `EVA's Donation Project` folder into:
```
C:\xampp\htdocs\    (Windows)
/Applications/XAMPP/htdocs/    (Mac)
```
Rename the folder (no spaces) for easier URLs if desired:
```
EVAs_Donation_Project
```

### Step 2: Start XAMPP
1. Open **XAMPP Control Panel**
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**

### Step 3: Import the Database
1. Open your browser → go to: **http://localhost/phpmyadmin**
2. Click **"New"** on the left sidebar
3. Name the database: `donation_db` → click **Create**
4. Click on `donation_db` in the left menu
5. Click the **"Import"** tab at the top
6. Click **"Choose File"** → select `schema.sql` from your project folder
7. Click **"Go"** (bottom of page)

### Step 4: Add Admin User
The system requires an admin user to access the dashboard. Run this SQL in phpMyAdmin:
```sql
INSERT INTO `admins` (`full_name`, `email`, `password`) 
VALUES ('Administrator', 'admin@example.com', 'admin123');
```
*(Note: The system supports both plain text and hashed passwords for convenience.)*

### Step 5: Verify Database Connection
Open `includes/db.php` and ensure the credentials match your local setup:
```php
$host     = '127.0.0.1';
$dbname   = 'donation_db';
$username = 'root';
$password = '';
```

### Step 6: Open the Site
```
http://localhost/EVAs_Donation_Project/index.php        ← Public homepage
http://localhost/EVAs_Donation_Project/admin/login.php  ← Admin Login
```

---

## ✅ Features Checklist

| Feature | Status |
|---|---|
| Homepage with campaign cards | ✅ |
| Campaign detail page | ✅ |
| Donation form (AJAX, no reload) | ✅ |
| Live progress bar update | ✅ |
| Recent donations feed (auto-refresh 7s) | ✅ |
| Toast notification on donation | ✅ |
| Quick-amount buttons | ✅ |
| Fraud report form (AJAX) | ✅ |
| Leaderboard with podium (top 3) | ✅ |
| Auto-complete campaign when funded | ✅ |
| Urgent campaign badge + animation | ✅ |
| Admin dashboard (stats, reports) | ✅ |
| Admin: Create/Edit/Delete campaigns | ✅ |
| Admin: Quick status toggle (Approve/Reject) | ✅ |
| Admin: View all donations (paginated) | ✅ |
| Admin: Search donations | ✅ |
| Admin: Fraud reports page | ✅ |
| Admin: Image URL preview | ✅ |
| Admin: Campaign search/filter | ✅ |
| Mobile responsive (hamburger nav) | ✅ |
| Animated number counters | ✅ |
| Animated progress bars on scroll | ✅ |
| PDO prepared statements | ✅ |
| Input sanitization | ✅ |
| SQL injection protection | ✅ |

---

## 🛠️ Technologies Used

- **Frontend**: HTML5, Vanilla CSS3 (Custom Design System), JavaScript (ES6+).
- **Backend**: PHP 7.4+ (Procedural & OOP mix).
- **Database**: MySQL (PDO Extension for secure queries).
- **Icons & Fonts**: Font Awesome 6.5, Google Fonts (Inter & Poppins).
- **Asynchronous**: AJAX (Native Fetch API) for seamless updates.

---

## 🎨 Design Highlights

- **Color Palette**: Deep navy (`#0a0e27`) + Vibrant orange (`#e85d04`) — disaster relief urgency.
- **Typography**: Poppins (headings) + Inter (body).
- **Hero**: Animated floating cards with glassmorphism effects.
- **Campaign Cards**: Image zoom hover, shimmer progress bar, urgent pulse badge.
- **Leaderboard**: 3D gold/silver/bronze podium display.
- **Admin**: 2-column sidebar layout with sticky nav, collapsible on mobile.
- **Animations**: Float, pulse, shimmer, slideIn, fadeIn, toastIn/Out.

---

## 🔐 Security Features

- All user inputs sanitized with `sanitize()` → `htmlspecialchars(strip_tags(trim()))`.
- All DB queries use **PDO prepared statements** (no raw string interpolation).
- Input length limits enforced (name ≤ 100 chars, amount ≤ $1M).
- Campaign status verified before accepting donations.
- Database transactions with rollback on error.
- `intval()` / `floatval()` for numeric inputs.

---

## 🌐 Pages Overview

| URL | Description |
|---|---|
| `/index.php` | Homepage — lists active campaigns |
| `/campaign.php?id=N` | Campaign detail with donation form |
| `/leaderboard.php` | Top donors with podium |
| `/admin/index.php` | Admin dashboard |
| `/admin/campaigns.php` | Campaign CRUD management |
| `/admin/donations.php` | All donations (paginated) |
| `/admin/reports.php` | Fraud reports |

---

*Built for portfolio demonstration. No real payments processed.*

