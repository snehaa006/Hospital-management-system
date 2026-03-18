# 🏥 MediCare HMS — Hospital Management System

A complete, professional Hospital Management System built with **PHP + MySQL** featuring three role-based portals (Admin, Doctor, Patient) and a modern bluish-cyan UI.

---

## 📁 Project Structure

```
hms/
├── index.php                  ← Login page (entry point)
├── logout.php
├── database.sql               ← Full schema + sample data
├── assets/
│   ├── css/style.css          ← Main stylesheet (cyan theme)
│   └── js/app.js              ← Shared JS (modals, alerts, charts)
├── includes/
│   ├── db.php                 ← MySQL connection
│   ├── auth.php               ← Session & auth helpers
│   ├── functions.php          ← All shared query functions
│   ├── sidebar_admin.php
│   ├── sidebar_doctor.php
│   └── sidebar_patient.php
└── pages/
    ├── admin/
    │   ├── dashboard.php      ← Stats + charts + recent activity
    │   ├── hospitals.php      ← Manage hospitals & departments
    │   ├── staff.php          ← Add/view doctors, nurses, admin
    │   ├── patients.php       ← Register & manage patients
    │   ├── appointments.php   ← Book & manage OPD appointments
    │   ├── admissions.php     ← IPD admissions, room assignment, discharge
    │   ├── rooms.php          ← Room inventory & status
    │   ├── medications.php    ← Drug formulary
    │   ├── billing.php        ← Auto-generate bills, record payments
    │   ├── bill_detail.php    ← Printable invoice
    │   └── payments.php       ← Payment history
    ├── doctor/
    │   ├── dashboard.php      ← Today's schedule + admitted patients
    │   ├── appointments.php   ← Mark appointments complete/cancelled
    │   ├── patients.php       ← Admitted patients list
    │   └── records.php        ← Add diagnosis, treatment, prescriptions
    └── patient/
        ├── dashboard.php      ← Health summary + quick stats
        ├── book_appointment.php  ← Book OPD with doctor filter
        ├── appointments.php   ← Appointment history
        ├── admissions.php     ← View medical records & prescriptions
        └── bills.php          ← Bills & payment history
```

---

## ⚙️ Setup Instructions (XAMPP)

### 1. Install XAMPP
Download from: https://www.apachefriends.org/  
Start **Apache** and **MySQL** from the XAMPP Control Panel.

### 2. Place the Project
Copy the `hms/` folder into:
```
C:\xampp\htdocs\hms\     (Windows)
/opt/lampp/htdocs/hms/   (Linux)
```

### 3. Import the Database
- Open **phpMyAdmin**: http://localhost/phpmyadmin
- Click **"New"** → Create database named `HospitalDB` (or just import)
- Click the `HospitalDB` database → **Import** tab
- Select `hms/database.sql` → Click **Go**

### 4. Configure DB Connection
Open `hms/includes/db.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Sneha@12345');  // Your MySQL password
define('DB_NAME', 'HospitalDB');
```

### 5. Open in Browser
Visit: **http://localhost/hms/**

---

## 🔐 Login Credentials

| Role    | Username           | Password    |
|---------|--------------------|-------------|
| Admin   | `admin`            | `admin123`  |
| Doctor  | `Rajesh Sharma`    | `doctor123` |
| Doctor  | `Priya Mehta`      | `doctor123` |
| Patient | `Amit Kumar`       | `patient123`|
| Patient | `Sunita Verma`     | `patient123`|

> **Note:** Any doctor name from the Staff table works with password `doctor123`.  
> Any patient name from the Patients table works with password `patient123`.

---

## 🌟 Features

### 🛡️ Admin Portal
- Dashboard with live stats + bar/doughnut charts (Chart.js)
- Manage hospitals and departments
- Add doctors, nurses, and admin staff
- Register and manage patients
- Book and manage OPD appointments (with double-booking prevention)
- Admit patients + assign rooms (IPD)
- Discharge patients (auto-releases room)
- Manage room inventory and status
- Drug formulary management
- Auto-generate bills (room cost × days + medication costs)
- Record payments (Cash, Card, UPI, Insurance)
- Printable invoice page

### 👨‍⚕️ Doctor Portal
- Today's appointment schedule
- View admitted patients under care
- Add/edit medical records (diagnosis + treatment)
- Prescribe medications with dosage instructions
- Mark appointments complete or cancelled

### 👤 Patient Portal
- Personal health summary dashboard
- Book appointments with doctor filtering by department
- View appointment history
- View admission records and prescriptions
- View bills and payment history

---

## 🔧 Tech Stack

| Layer    | Technology                      |
|----------|---------------------------------|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend  | PHP 8.x (procedural + OOP DB)  |
| Database | MySQL 8.x via MySQLi            |
| Charts   | Chart.js (CDN)                  |
| Fonts    | Google Fonts (DM Sans + Syne)   |

---

## 🔒 Security Notes

- All DB queries use **prepared statements** (MySQLi) to prevent SQL injection
- Session-based authentication with role enforcement
- `htmlspecialchars()` used on all output to prevent XSS
- For production: replace plain-text password comparison with `password_hash()` / `password_verify()`

---

## 🖨️ Printing Invoices

Navigate to **Billing → View** on any bill, then press `Ctrl+P` or click the Print button. The sidebar and buttons are hidden in print mode via CSS `@media print`.

---

## 🚀 Production Checklist

- [ ] Store passwords as bcrypt hashes (`password_hash`)
- [ ] Add CSRF tokens to all forms
- [ ] Enable HTTPS (SSL certificate)
- [ ] Set `DB_PASS` to a strong password
- [ ] Restrict `.php` file access via `.htaccess`
- [ ] Enable PHP error logging (not display)

---

*Made for college project submission — MediCare HMS v1.0*
# Hospital-management-system
