# SchoolFind — School Lost & Found Portal

A complete PHP/MySQL web application for managing school lost and found items.
Runs on **XAMPP** (localhost).

---

## Quick Setup (5 steps)

### 1. Copy files to XAMPP
Place the entire `school-lost-found/` folder into:
```
C:\xampp\htdocs\school-lost-found\
```

### 2. Start XAMPP
Open the XAMPP Control Panel and start:
- **Apache**
- **MySQL**

### 3. Create the database
Open your browser and go to:
```
http://localhost/phpmyadmin
```
- Click **New** on the left sidebar
- Create database named: `school_lost_found`
- Then click **Import** and select `school-lost-found/database.sql`
- Click **Go**

### 4. Configure database (if needed)
Open `config.php` and verify these match your XAMPP settings:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // default XAMPP has no password
define('DB_NAME', 'school_lost_found');
define('SITE_URL', 'http://localhost/school-lost-found');
```

### 5. Open the site
Visit: **http://localhost/school-lost-found/**

---

## Login Credentials

### Student Login
| Email | Password |
|-------|----------|
| alice@student.edu | password |
| bob@student.edu | password |
| clara@student.edu | password |

### Admin Login
Go to: http://localhost/school-lost-found/admin/login.php

| Email | Password |
|-------|----------|
| admin@schoolfind.com | password |

---

## File Structure

```
school-lost-found/
│
├── index.php           — Public homepage & item browser
├── login.php           — Student login
├── register.php        — Student registration
├── logout.php          — Logout
├── item.php            — Item detail / claim page
├── config.php          — Database & site config (edit this)
├── database.sql        — Import this into phpMyAdmin
│
├── uploads/            — Uploaded item photos (auto-created)
│
├── admin/
│   ├── dashboard.php   — Admin overview & stats
│   ├── login.php       — Admin login
│   ├── items.php       — Manage all items (approve, edit, delete)
│   ├── users.php       — Manage users (suspend/activate)
│   ├── reports.php     — Analytics & claims management
│   └── logout.php      — Admin logout
│
├── user/
│   ├── dashboard.php   — Student dashboard
│   ├── report.php      — Submit lost/found report
│   ├── my_reports.php  — View & manage own reports
│   └── profile.php     — Edit profile & change password
│
├── includes/
│   ├── header.php      — HTML <head> (shared)
│   ├── footer.php      — Site footer (shared)
│   └── navbar.php      — Top navigation bar (shared)
│
├── css/
│   └── style.css       — All custom styles
├── js/
│   └── script.js       — Interactive behaviors
└── images/
    └── favicon.svg
```

---

## Features

### Student Features
- Browse all lost & found items with search and category filters
- Report lost or found items with photo upload
- Claim items with a message to the reporter
- View dashboard with personal stats and notifications
- Manage own reports (view, delete)
- Edit profile and change password

### Admin Features
- Dashboard with live statistics and activity chart
- Approve, edit, or delete any item report
- Add admin notes visible on item pages
- Manage all user accounts (activate/suspend)
- Review and approve/reject claim requests
- Category breakdown analytics

### Design
- Modern desktop-optimized layout
- Font Awesome 6 icons (no emojis)
- Responsive grid-based CSS (no Bootstrap dependency)
- Inter font via Google Fonts
- Sticky navigation with user dropdown
- Drag & drop image upload with preview
- Auto-dismiss alerts
- Animated stat counters

---

## Troubleshooting

| Problem | Fix |
|---------|-----|
| Blank page | Check Apache & MySQL are running in XAMPP |
| Database error | Ensure `school_lost_found` DB exists and SQL was imported |
| Images not showing | Verify `uploads/` folder has write permissions (chmod 755) |
| Wrong URL | Update `SITE_URL` in `config.php` to match your setup |
| Password not working | Passwords are hashed — use `password` for demo accounts |
