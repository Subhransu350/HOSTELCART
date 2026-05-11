# 🛒 HostelCart - Complete Hostel Shopping System

A full-featured PHP + MySQL hostel cart application for students to order food, snacks, medicine, grocery, and more.

---

## 🚀 SETUP INSTRUCTIONS

### Requirements
- PHP 7.4+ (with PDO/MySQLi)
- MySQL 5.7+ or MariaDB
- Apache/Nginx web server
- XAMPP / WAMP / LAMP recommended

---

### Step 1: Database Setup

1. Open **phpMyAdmin** or MySQL CLI
2. Import the `database.sql` file:
   ```
   mysql -u root -p < database.sql
   ```
   OR in phpMyAdmin: Import → Choose `database.sql` → Go

---

### Step 2: Project Setup

1. Copy the `hostel_cart/` folder to your web root:
   - **XAMPP**: `C:/xampp/htdocs/hostel_cart/`
   - **WAMP**: `C:/wamp64/www/hostel_cart/`
   - **Linux**: `/var/www/html/hostel_cart/`

2. Edit `includes/config.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');        // Your MySQL password
   define('DB_NAME', 'hostel_cart');
   ```

3. Set permissions (Linux):
   ```bash
   chmod 755 hostel_cart/
   chmod 777 hostel_cart/uploads/products/
   ```

---

### Step 3: Access the App

- **Homepage**: `http://localhost/hostel_cart/`
- **Admin Panel**: `http://localhost/hostel_cart/admin/dashboard.php`

---

## 🔐 Demo Accounts

| Role    | Email                | Password    |
|---------|---------------------|-------------|
| Admin   | admin@hostel.com    | admin123    |
| Student | rahul@student.com   | student123  |
| Student | priya@student.com   | student123  |

---

## 📁 Project Structure

```
hostel_cart/
├── index.php              → Homepage with hero, categories, featured products
├── shop.php               → Full shop with filters & search
├── cart.php               → Shopping cart & checkout
├── checkout.php           → Order processing
├── orders.php             → Student's order history with tracking
├── profile.php            → Profile management + wallet top-up
├── login.php              → Login page
├── register.php           → Registration page
├── logout.php             → Session destroyer
│
├── includes/
│   ├── config.php         → DB config, session, helper functions
│   ├── header.php         → Navigation bar
│   └── footer.php         → Footer + JS
│
├── css/
│   └── style.css          → Complete styles (vibrant orange theme)
│
├── js/
│   └── main.js            → AJAX cart, toast notifications
│
├── ajax/
│   ├── cart.php           → Add/update/remove cart items (AJAX)
│   └── clear_cart.php     → Clear entire cart
│
├── admin/
│   ├── dashboard.php      → Admin overview + quick order updates
│   ├── orders.php         → Full orders management with filters
│   ├── products.php       → Add/edit/delete products + stock
│   ├── categories.php     → Category management
│   └── students.php       → Student accounts overview
│
├── uploads/
│   └── products/          → Product images folder
│
└── database.sql           → Full database schema + seed data
```

---

## ✨ Features

### 🎓 Student Features
- **Register & Login** with room number
- **Browse** 40+ products across 8 categories
- **Search** products by name/description
- **Filter** by category, sort by price/name
- **Add to Cart** with AJAX quantity controls
- **Cart Management** - add/remove/clear
- **Checkout** with room delivery & notes
- **Payment Methods**: Cash / UPI / Wallet
- **Order Tracking** with visual timeline (Pending → Confirmed → Preparing → Delivered)
- **Wallet System** - add money, pay via wallet
- **Profile Management** - edit details, change password

### 🔧 Admin Features
- **Dashboard** with stats: orders, revenue, students
- **Order Management** - update status for all orders
- **Product Management** - add/hide/delete products, update stock
- **Low Stock Alerts**
- **Category Management** - add/delete categories with emoji icons
- **Student Overview** - all accounts with wallet balances
- **Filter Orders** by status tab

### 🎨 UI/UX
- **Vibrant orange** brand theme
- **AJAX cart** - no page reload on add/remove
- **Toast notifications** for all actions
- **Live quantity controls** on product cards
- **Order status timeline** visualization
- **Responsive design** for mobile

---

## 🛍️ Product Categories

| Category    | Items     |
|-------------|-----------|
| 🍱 Food & Meals | Thali, Fried Rice, Maggi, Omelette |
| 🍿 Snacks   | Chips, Biscuits, Namkeen |
| ☕ Beverages | Tea, Coffee, Juices |
| 💊 Medicine | Paracetamol, Eno, Band-Aid |
| 🛒 Grocery  | Eggs, Bread, Salt, Butter |
| 📚 Stationery | Pens, Notebooks, Markers |
| 🧴 Hygiene  | Soap, Shampoo, Toothpaste , Detergent Powder |
| 🔌 Electronics | Cables, Chargers, Earphones |

---

## 🔒 Security Features
- Password hashing with `password_hash()`
- SQL injection prevention with `real_escape_string`
- Session-based authentication
- Role-based access control (admin/student)
- CSRF protection via POST-only cart actions
