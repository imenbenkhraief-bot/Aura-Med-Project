# 💊 Aura Med — Pharmacy Management System

A web-based pharmacy platform that connects clients and pharmacists in one streamlined interface. Clients browse medications, upload prescriptions, and track orders — while admins manage inventory, verify prescriptions, and monitor stock levels in real time.

---

## ✨ Features

### For clients
- **Digital catalog** — browse medications by category (Dermo-cosmetics, Supplements, and more)
- **Prescription upload** — securely attach a doctor's prescription at checkout for regulated medications
- **Shopping cart** — review and adjust your selection before confirming
- **Order history** — follow the status of current and past orders at a glance

### For administrators
- **Dashboard** — real-time overview of pending prescriptions and low-stock alerts
- **Medication management** — full CRUD over the pharmacy's inventory
- **Prescription verification** — review, approve, or reject client-uploaded prescriptions
- **Stock control** — automated alerts for items falling below threshold quantities

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons |
| Backend | PHP 8.x (procedural) |
| Database | MySQL via PDO |
| Environment | XAMPP / localhost |

---

## 📂 Project Structure

```
Aura Med Project/
├── admin/            # Dashboard and management pages
├── assets/           # CSS, JS, and UI images
├── auth/             # Login, register, and logout logic
├── client/           # Catalog, cart, and order history
├── config/
│   └── db.php        # Database connection settings
├── includes/         # Reusable components (navbar, footer)
├── uploads/          # Medication and prescription images
└── auramedDB/        # Full database export
```

---

## ⚙️ Installation

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) with Apache and MySQL

### Steps

1. **Clone or download** the project and place the folder inside `C:/xampp/htdocs/`.

2. **Create the database:**
   - Open phpMyAdmin at `http://localhost/phpmyadmin`
   - Create a new database named `aura_med_db`
   - Import `aura_med_db.sql` from the project root

3. **Configure the connection:**  
   Open `config/db.php` and verify the credentials match your XAMPP setup:
   ```php
   $host   = "localhost";
   $dbname = "aura_med_db";
   $user   = "root";
   $pass   = "";
   ```

4. **Run the app:**  
   Start Apache and MySQL in the XAMPP Control Panel, then visit:
   ```
   http://localhost/Aura%20Med%20Project/
   ```

---

## 🎓 Academic Context

Developed as part of the **Web Development** module at **École Polytechnique de Sousse**, 2nd year preparatory cycle (ICT) — academic year **2025–2026**.

---

## 📄 License

This project is for academic purposes only.

**Developer:** Imen Ben Khraief
