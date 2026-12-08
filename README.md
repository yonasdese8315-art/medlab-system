# MedLab — Laboratory Management System
### Tibebe Ghion Specialized Hospital, Bahir Dar, Ethiopia

A full-stack medical laboratory management system built with **PHP**, **MySQL**, and **Vanilla JavaScript**.

---

## Features

| Module | What it does |
|--------|-------------|
| **Public Homepage** | Modern landing page — services, lab tests catalog, how it works, contact |
| **Auth** | Login + patient self-registration, role-based redirect, forgot/reset password |
| **Admin Dashboard** | User management, audit logs, full system overview |
| **Doctor** | Order lab tests for patients, view results, manage patients |
| **Lab Technician** | Process test requests, record results, equipment usage |
| **Researcher** | Manage experiments, equipment booking, research data |
| **Patient Portal** | View test results, appointments, test history, profile |
| **Equipment** | Track lab equipment status, maintenance, availability |
| **Experiments** | Research experiment management and tracking |
| **Schedules** | Lab schedule management |
| **Reports** | Equipment, experiment, and schedule reports |

---

## Security

- Passwords hashed with **bcrypt**
- CSRF token protection on all forms
- Role-based access control (Admin, Doctor, Technician, Researcher, Patient)
- PDO prepared statements (no SQL injection)
- Session security hardening

---

## Setup

### Requirements
- XAMPP (Apache + MySQL + PHP 7.4+)

### 1. Copy project
```
c:\xampp\htdocs\medlab-system\
```

### 2. Import database
In phpMyAdmin:
1. Create database: `lab_db`
2. Import: `laboratory-management-system/database/medlab_fixed.sql`

### 3. Open in browser
```
http://localhost/medlab-system/laboratory-management-system/
```

---

## Default Login Credentials

| Role | Username | Password |
|------|----------|----------|
| **Admin** | `admin` | `admin123` |
| **Doctor** | `kebede.alemu` | `staff123` |
| **Technician** | `alem.tadesse` | `staff123` |
| **Researcher** | `yonas.bekele` | `staff123` |
| **Patient** | `abebe.girma` | `patient123` |

> Change all passwords after first login.

---

## Project Structure

```
medlab-system/
└── laboratory-management-system/
    ├── config/
    │   └── database.php          ← PDO connection + app constants
    ├── controllers/
    │   ├── authController.php    ← Login/logout/session
    │   ├── equipmentController.php
    │   ├── experimentController.php
    │   └── scheduleController.php
    ├── models/
    │   ├── User.php
    │   ├── Patient.php
    │   ├── Equipment.php
    │   ├── Experiment.php
    │   └── Schedule.php
    ├── pages/
    │   ├── dashboard.php         ← Admin dashboard
    │   ├── patient_dashboard.php
    │   ├── doctor_dashboard.php
    │   ├── technician_dashboard.php
    │   ├── researcher_dashboard.php
    │   ├── reports.php
    │   ├── equipment.php
    │   ├── experiments.php
    │   ├── users.php
    │   └── ...
    ├── patient/                  ← Patient portal pages
    ├── staff/                    ← Staff portal pages
    ├── includes/
    │   ├── auth_check.php        ← Session + CSRF helpers
    │   ├── header.php
    │   ├── footer.php
    │   └── navbar.php
    ├── assets/                   ← CSS, JS, images
    ├── database/
    │   ├── medlab_fixed.sql      ← ✅ Use this (correct bcrypt hashes)
    │   └── medlab.sql            ← Original with sample data
    └── index.php                 ← Public homepage + login modal
```

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3 (custom dark theme), Vanilla JS |
| Icons | Font Awesome 6.5 |
| Backend | PHP 7.4+ (OOP, PDO) |
| Database | MySQL 5.7+ / MariaDB |
| Server | Apache (XAMPP) |
| Hospital | Tibebe Ghion Specialized Hospital, Bahir Dar |
