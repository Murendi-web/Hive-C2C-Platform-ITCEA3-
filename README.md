# ⬡ Hive C2C Platform
### By DataHive Technologies (PTY) LTD
**Module:** ITECA3-12 Web Development and E-Commerce  
**Student:** Murendeni Mukhethwa Nelwamondo | EDUV4942677

---

## XAMPP Setup Instructions

### Step 1 – Copy Files
Copy the entire `hive/` folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\hive\
```

### Step 2 – Import the Database
1. Open XAMPP Control Panel → Start **Apache** and **MySQL**
2. Go to `http://localhost/phpmyadmin`
3. Click **New** → Create database named `hive_db`
4. Click the `hive_db` database → go to **Import** tab
5. Choose `hive_db.sql` from this folder → Click **Go**

### Step 3 – Create Uploads Folder
Make sure this folder exists and is writable:
```
C:\xampp\htdocs\hive\assets\img\listings\
```

### Step 4 – Visit the Site
Open your browser and go to:  
`http://localhost/hive`

### Admin Login
- **URL:** `http://localhost/hive/admin/index.php`
- **Email:** `admin@hive.co.za`
- **Password:** `password` *(bcrypt hash is pre-set in SQL — update in phpMyAdmin for production)*

---

## Features Implemented
-  User Registration & Login (bcrypt passwords)
-  Create / Browse / Filter Listings
-  Seller Contact Card (Phone, WhatsApp, Email per listing)
-  Sandbox Card Payment with Live Preview (Visa/MC/Amex detection)
-  Escrow Order System (held → shipped → delivered → released)
-  Contact / Reach-Out Form (stored in DB, visible in Admin)
-  Admin Panel with RBAC (manage users, listings, contacts)
-  Responsive Design (mobile, tablet, desktop)
-  Category Filter (JavaScript, no page reload)
-  Flash Messages, Form Validation (client + server side)

## Tech Stack
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla ES5+)
- **Backend:** PHP 7.4+ (PDO, password_hash/verify)
- **Database:** MySQL (InnoDB, foreign keys)
- **Fonts:** Google Fonts (Syne + DM Sans)
- **Icons:** Font Awesome 6

---
© 2025 DataHive Technologies (PTY) LTD. All Rights Reserved.
