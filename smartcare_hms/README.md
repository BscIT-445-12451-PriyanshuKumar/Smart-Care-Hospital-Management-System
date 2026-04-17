# 🏥 SmartCare Hospital HMS

> A full-featured **Hospital Management System** built with PHP, MySQL, and Bootstrap — supporting Admin, Doctor, Receptionist, and Patient roles.

---

## 📋 Table of Contents
- [Features](#-features)
- [Tech Stack](#-tech-stack)
- [Project Structure](#-project-structure)
- [XAMPP Setup](#-xampp-setup-3-steps-only)
- [Login Credentials](#-login-credentials)
- [Database Schema](#-database-global--single-database--all-tables)
- [Role-wise Modules](#-role-wise-modules)
- [UI & Theme](#-ui--theme)
- [Configuration](#-configuration)
- [Troubleshooting](#-troubleshooting)

---

## ✨ Features

- 🔐 **Role-Based Access Control** — Admin, Doctor, Receptionist, Patient
- 📅 **Appointment Management** — Book, update, and track appointments
- 💊 **Prescription System** — Doctors can write and manage prescriptions
- 🧪 **Lab Reports** — Upload and view lab test results
- 💳 **Billing & Invoicing** — Generate and manage patient bills
- 👥 **Patient Registration** — Full patient profile with medical history
- 📊 **Dashboards** — Role-specific dashboards with stats and quick actions
- ⭐ **Feedback System** — Patients can submit ratings and feedback
- 🌗 **Dark / Light Mode** — Toggle available on every dashboard
- 📱 **Responsive Design** — Works on desktop, tablet, and mobile

---

## 🛠 Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Backend    | PHP 7.4+ (procedural + OOP)       |
| Database   | MySQL 5.7+ / MariaDB 10.4+        |
| Frontend   | HTML5, CSS3, Bootstrap 5          |
| JavaScript | Vanilla JS + jQuery               |
| Server     | Apache (via XAMPP)                |
| Auth       | PHP Sessions                      |

---

## 📁 Project Structure

```
smartcare_hms/
├── index.php                  # Login page
├── register.php               # Patient self-registration
├── dashboard.php              # Role router after login
├── logout.php                 # Session destroy
├── includes/
│   ├── config.php             # DB config, session, auth helpers
│   ├── header.php             # Global nav/header
│   └── footer.php             # Global footer
├── pages/
│   ├── admin/                 # Admin panel pages
│   │   ├── dashboard.php
│   │   ├── doctors.php
│   │   ├── patients.php
│   │   ├── appointments.php
│   │   ├── billing.php
│   │   ├── staff.php
│   │   └── feedback.php
│   ├── doctor/                # Doctor panel pages
│   │   ├── dashboard.php
│   │   ├── appointments.php
│   │   ├── patients.php
│   │   ├── prescriptions.php
│   │   └── reports.php
│   ├── receptionist/          # Receptionist panel pages
│   │   ├── dashboard.php
│   │   ├── register_patient.php
│   │   ├── appointments.php
│   │   └── billing.php
│   └── patient/               # Patient portal pages
│       └── dashboard.php
├── assets/
│   ├── css/
│   │   ├── style.css          # Global styles
│   │   └── patient.css        # Patient portal styles
│   └── js/
│       └── app.js             # Global JS (theme toggle, AJAX helpers)
├── hms_database.sql           # Main database dump
├── global_database.sql        # Alternative full database dump
└── migrate_fixes.sql          # Patch/migration queries
```

---

## ⚡ XAMPP Setup (3 Steps Only)

### Step 1 — Folder copy karo
Copy the project folder into XAMPP's htdocs:
```
C:\xampp\htdocs\smartcare_hms\
```

### Step 2 — Database import karo
1. `http://localhost:88/phpmyadmin` kholo
2. **New** → Database name: `global` → **Create**
3. `global` database select karo → **Import** tab
4. `hms_database.sql` file choose karo → **Go**

### Step 3 — Open karo
```
http://localhost:88/smartcare_hms/
```

> 💡 **Port Note:** If XAMPP runs on port 80 (default), use `http://localhost/smartcare_hms/` instead. The `BASE_URL` in `config.php` auto-detects the port.

---

## 🔐 Login Credentials

| Role         | Username       | Password    |
|--------------|----------------|-------------|
| Admin        | admin          | admin123    |
| Doctor       | doctor         | doctor123   |
| Doctor       | drmeena        | doctor123   |
| Doctor       | drravi         | doctor123   |
| Doctor       | drkiran        | doctor123   |
| Receptionist | recep          | recep123    |
| Patient      | rahul.sharma   | patient123  |
| Patient      | priya.singh    | patient123  |
| Patient      | amit.kumar     | patient123  |
| Patient      | deepak.jha     | patient123  |

> ⚠️ Change these credentials in production!

---

## 🗄️ Database: `global` (Single Database — All Tables)

| Table              | Description                          |
|--------------------|--------------------------------------|
| users              | Admin, Doctor, Receptionist logins   |
| doctors            | Doctor profiles & departments        |
| patients           | All patient records                  |
| patient_accounts   | Patient login credentials            |
| appointments       | All appointments                     |
| prescriptions      | Doctor prescriptions                 |
| lab_reports        | Lab test results                     |
| billing            | Invoices & payments                  |
| staff              | Non-medical staff                    |
| feedback           | Patient feedback & ratings           |

---

## 👤 Role-wise Modules

### 🛡️ Admin
- View overall hospital stats (patients, doctors, revenue)
- Manage doctor accounts and departments
- Manage all patient records
- View and manage all appointments
- Manage non-medical staff
- View billing summaries
- Read and respond to patient feedback

### 🩺 Doctor
- View personal appointment schedule
- Access assigned patient profiles
- Write and manage prescriptions
- Upload / view lab reports
- Track patient treatment history

### 🗂️ Receptionist
- Register new patients
- Book and manage appointments
- Generate bills and process payments
- View daily appointment calendar

### 🧑‍⚕️ Patient
- Self-register via `register.php`
- View upcoming appointments
- View prescriptions from doctors
- Download/view lab reports
- Pay bills online
- Submit feedback and ratings

---

## 🌗 UI & Theme

- **Dark / Light Mode** toggle (☀️🌙) is available on every dashboard — top right corner.
- Theme preference is saved per session.
- Fully **responsive** layout using Bootstrap 5 grid.
- Custom CSS in `assets/css/style.css` and `assets/css/patient.css`.

---

## ⚙️ Configuration

All core settings live in `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // XAMPP default
define('DB_PASS', '');       // XAMPP default (blank)
define('DB_NAME', 'global');
define('SITE_NAME', 'SmartCare Hospital HMS');
```

`BASE_URL` is **auto-detected** — no manual change needed even if you switch ports.

---

## 🛠 Troubleshooting

| Problem | Fix |
|---|---|
| Blank page / 500 error | Enable PHP error display in `php.ini` or check Apache error log |
| Database connection failed | Make sure XAMPP MySQL is running and `DB_NAME` is `global` |
| Login not working | Re-import `hms_database.sql` — credentials may be missing |
| Page not found (404) | Ensure project folder name matches the URL path |
| Port mismatch | Update XAMPP Apache port or use the correct URL (`:80` vs `:88`) |
| Session issues | Make sure `session.save_path` is writable in `php.ini` |

---

## 📄 License

This project is for **educational purposes**. Feel free to use and modify for learning or academic submissions.

---

*Built with ❤️ using PHP + MySQL + Bootstrap 5*
