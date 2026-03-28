# 🏥 Doctor System (PHP & MySQL)

A complete web-based Doctor Management System built using **PHP and MySQL**.
This application allows administrators and doctors to manage patients, appointments, and medical data efficiently.

---

## 🚀 Features

### 🔐 Authentication System

* User registration (Doctor/Admin)
* Secure login & logout
* Session-based authentication
* Protected routes using auth guard

### 👨‍⚕️ Doctor Management

* Add new doctors
* Edit doctor information
* Delete doctors
* View all doctors

### 🧑‍🤝‍🧑 Patient Management

* Add patients
* Edit patient details
* Delete patients
* Assign patients to doctors

### 📅 Appointment System

* Schedule appointments
* Assign doctor & patient
* Update appointment status:

  * Scheduled
  * Completed
  * Cancelled

### 📊 Dashboard

* Overview of system data
* Total doctors, patients, appointments
* Quick navigation

---

## 🛠️ Technologies Used

* **Backend:** PHP (Vanilla)
* **Database:** MySQL
* **Frontend:** HTML, CSS, Bootstrap 5
* **Icons:** Bootstrap Icons
* **JavaScript:** Vanilla JS

---

## 📁 Project Structure

```
doctor-system/
│
├── appointments/        # Appointment management
│   └── index.php
│
├── auth/                # Authentication system
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── config/              # Database configuration
│   ├── db.php           # (ignored in Git)
│   └── db.example.php   # example config
│
├── doctors/             # Doctor CRUD
│   ├── add.php
│   ├── edit.php
│   ├── delete.php
│   └── index.php
│
├── patients/            # Patient CRUD
│   ├── add.php
│   ├── edit.php
│   ├── delete.php
│   └── index.php
│
├── includes/            # Shared components
│   ├── header.php
│   ├── footer.php
│   ├── helpers.php
│   └── auth_guard.php
│
├── dashboard.php        # Main dashboard
├── index.php            # Entry point
├── database.sql         # Database structure
├── .gitignore
└── README.md
```

---

## ⚙️ Installation & Setup

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/doctor-system.git
```

---

### 2. Move project to XAMPP

```
C:\xampp\htdocs\doctor-system
```

---

### 3. Create Database

Open **phpMyAdmin** and create a database:

```
doctor_system
```

---

### 4. Import Database

Import the file:

```
database.sql
```

---

### 5. Configure Database Connection

Rename file:

```
config/db.example.php → config/db.php
```

Edit it with your credentials:

```php
<?php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "doctor_system";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
```

---

### 6. Run the project

Start:

* Apache ✅
* MySQL ✅

Then open in browser:

```
http://localhost/doctor-system
```

---

## 🔒 Security Notes

* `config/db.php` is ignored in Git (contains sensitive credentials)
* Always use prepared statements for queries (recommended)
* Do not upload passwords or secrets to GitHub

---

## 📌 GitHub Setup

### Initialize Git

```bash
git init
git add .
git commit -m "Initial commit"
```

### Connect to GitHub

```bash
git remote add origin https://github.com/albaai/doctor-system.git
git branch -M main
git push -u origin main
```

---