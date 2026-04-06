# TaskFlow — Task Manager Web App

A full-stack task manager with authentication built using **PHP, MySQL, JavaScript, HTML & CSS**.

---

## 📁 Project Structure

```
taskmanager/
├── index.php             ← Login / Register page
├── dashboard.php         ← Main dashboard (protected)
├── database.sql          ← Run this first to set up DB
│
├── includes/
│   ├── config.php        ← DB credentials & app settings
│   ├── db.php            ← PDO database singleton
│   └── auth.php          ← Register / Login / Logout helpers
│
├── api/
│   ├── auth.php          ← JSON endpoint: login, register, logout, check
│   └── tasks.php         ← JSON REST endpoint: CRUD tasks
│
├── css/
│   └── style.css         ← All styles (dark theme, animations, responsive)
│
└── js/
    └── app.js            ← All frontend logic (fetch API, rendering, modals)
```

---

## ⚙️ Setup Instructions

### Requirements
- PHP 8.0+
- MySQL 5.7+ or MariaDB 10.3+
- A local server: **XAMPP**, **WAMP**, **MAMP**, or **Laragon**

---

### Step 1 — Database

1. Open **phpMyAdmin** (or any MySQL client)
2. Run the contents of `database.sql`
   - This creates the `taskmanager_db` database + `users` and `tasks` tables

---

### Step 2 — Configure DB credentials

Edit `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password (often blank for XAMPP)
define('DB_NAME', 'taskmanager_db');
```

---

### Step 3 — Place files in server root

- **XAMPP**: Copy folder to `C:/xampp/htdocs/taskmanager/`
- **WAMP**:  Copy folder to `C:/wamp64/www/taskmanager/`
- **MAMP**:  Copy folder to `/Applications/MAMP/htdocs/taskmanager/`

---

### Step 4 — Open in browser

```
http://localhost/taskmanager/
```

---

## ✨ Features

- **Auth**: Register, Login, Logout with PHP sessions & bcrypt passwords
- **Tasks CRUD**: Create, Read, Update, Delete tasks via REST API
- **Filters**: Filter by status (Todo / In Progress / Done)
- **Sort**: By newest, due date, priority, or title
- **Search**: Live search with debounce
- **Priority**: High / Medium / Low with color-coded dots
- **Due Dates**: Overdue tasks highlighted in red
- **Quick Status**: Change task status inline without opening modal
- **Animations**: Smooth slide-in, count-up stats, modal transitions
- **Responsive**: Mobile-friendly with collapsible sidebar
- **Dark Theme**: Polished dark UI with Syne + DM Sans fonts

---

## 🔒 Security Notes

- Passwords hashed with `password_hash()` (bcrypt)
- All DB queries use prepared statements (PDO) — SQL injection safe
- Session ID regenerated on login
- All user input sanitized and validated server-side

---

## 🚀 Quick Demo Credentials

Register a new account directly on the login page — no seed data needed.
