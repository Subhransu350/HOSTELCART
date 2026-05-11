-- HostelCart Database Schema
CREATE DATABASE IF NOT EXISTS hostel_cart;
USE hostel_cart;

-- Users / Students
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    room_number VARCHAR(20),
    phone VARCHAR(15),
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('student','admin') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(100) NOT NULL,
    color VARCHAR(20) NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    unit VARCHAR(30) DEFAULT 'piece',
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Cart
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id)
);

-- Orders
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    delivery_room VARCHAR(20),
    status ENUM('pending','confirmed','preparing','delivered','cancelled') DEFAULT 'pending',
    payment_method ENUM('cash','upi','wallet') DEFAULT 'cash',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order Items
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Wallet / Balance
CREATE TABLE IF NOT EXISTS wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    balance DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Reviews / Ratings
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    order_id INT NOT NULL,
    rating TINYINT NOT NULL,
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (user_id, product_id, order_id)
);

-- ===================== SEED DATA =====================

-- Admin user (password: admin123)
INSERT INTO users (name, email, password, room_number, role) VALUES
('Admin', 'admin@hostel.com', '$2y$10$p3MuXiwr9cpunja4bjjtLerZU7MqopCNr4787kuXo3iJ3uPLu4EiG', 'ADMIN', 'admin');

-- Student user (password: student123)
INSERT INTO users (name, email, password, room_number, phone) VALUES
('Rahul Sharma', 'rahul@student.com', '$2y$10$uPNiaH/AN3WqahQCwBYz8OXizcVhTyQmLW3ufDoFWsvBc28BMlTXm', 'A-101', '9876543210'),
('Priya Singh', 'priya@student.com', '$2y$10$uPNiaH/AN3WqahQCwBYz8OXizcVhTyQmLW3ufDoFWsvBc28BMlTXm', 'B-205', '9876543211');

-- Categories
INSERT INTO categories (name, icon, color, description) VALUES
('Food & Meals', '<img src="uploads/food_icon.png" width="40">', '#FF6B6B', 'Hot meals, tiffin, daily food'),
('Snacks', '🍿', '#FFB347', 'Chips, biscuits, namkeen'),
('Beverages', '☕', '#4ECDC4', 'Tea, coffee, juices, soft drinks'),
('Medicine', '💊', '#45B7D1', 'Basic medicines, first aid'),
('Grocery', '🛒', '#96CEB4', 'Rice, dal, spices, essentials'),
('Stationery', '📚', '#DDA0DD', 'Pens, notebooks, printing'),
('Hygiene', '🧴', '#98D8C8', 'Soap, shampoo, toiletries'),
('Electronics', '🔌', '#F7DC6F', 'Chargers, cables, adapters');

-- Products
INSERT INTO products (category_id, name, description, price, stock, unit) VALUES
-- Food
(1, 'Veg Thali', 'Full meal with rice, dal, roti, sabzi, salad', 70.00, 50, 'plate'),
(1, 'Egg Fried Rice', 'Tasty egg fried rice with veggies', 60.00, 30, 'plate'),
(1, 'Maggi Noodles', 'Classic Maggi with masala', 25.00, 100, 'plate'),
(1, 'Bread Omelette', '2 egg omelette with 4 bread slices', 40.00, 40, 'plate'),
(1, 'Poha', 'Light breakfast poha with onion', 20.00, 30, 'plate'),
(1, 'Hooka Noodles', 'Delicious stir-fried Hakka noodles with veggies', 80.00, 25, 'plate'),
(1, 'Chicken Dum Biriyani', 'Chicken 2 leg piece with Dum Rice, served with raita and salan.', 160.00, 30, 'plate'),
(1, 'Chicken & Egg Roll', 'Kolkata-style crispy paratha filled with spiced chicken and egg', 90.00, 30, 'piece'),
(1, 'Momos Plate', 'Crispy fried momos served with spicy red chutney.', 50.00, 50, 'plate'),

-- Snacks
(2, 'Lays Classic', 'Salted potato chips 26g', 10.00, 200, 'pack'),
(2, 'Kurkure Masala', 'Spicy masala puffed snack 90g', 20.00, 150, 'pack'),
(2, 'Parle-G Biscuits', 'Classic glucose biscuits', 10.00, 200, 'pack'),
(2, 'Haldirams Bhujia', 'Aloo bhujia namkeen 200g', 35.00, 80, 'pack'),
(2, 'Monaco Crackers', 'Light salted crackers', 20.00, 100, 'pack'),

-- Beverages
(3, 'Chai (Tea)', 'Hot masala tea', 10.00, 999, 'cup'),
(3, 'Coffee', 'Hot instant coffee', 39.00, 999, 'cup'),
(3, 'Frooti Mango', 'Mango fruit drink 200ml', 90.00, 100, 'bottle'),
(3, 'Coca Cola 250ml', 'Chilled soft drink', 20.00, 80, 'bottle'),
(3, 'Nimbu Pani', 'Fresh lemon water with salt/sugar', 15.00, 50, 'glass'),

-- Medicine
(4, 'Paracetamol 650mg', 'Fever & pain relief (strip of 10)', 30.00, 50, 'strip'),
(4, 'Disprin', 'Headache relief tablet', 30.00, 40, 'strip'),
(4, 'Eno Sachet', 'Acidity relief, any flavor', 10.00, 60, 'sachet'),
(4, 'Band-Aid (5pcs)', 'Adhesive bandage strips', 20.00, 30, 'pack'),
(4, 'Vicks VapoRub 25g', 'Cold and cough relief', 55.00, 25, 'bottle'),

-- Grocery
(5, 'Amul Butter 100g', 'Fresh white butter', 55.00, 40, 'piece'),
(5, 'Eggs (6 pcs)', 'Farm fresh eggs', 60.00, 30, 'carton'),
(5, 'Bread Loaf', 'Soft sandwich bread', 40.00, 25, 'loaf'),
(5, 'Sugar 500g', 'Fine white sugar', 25.00, 50, 'pack'),
(5, 'Tata Salt 1kg', 'Iodized salt', 25.00, 40, 'pack'),

-- Stationery
(6, 'Ball Pen (Blue)', 'Smooth writing pen', 10.00, 100, 'piece'),
(6, 'A4 Sheets (100)', 'White printing paper', 60.00, 30, 'ream'),
(6, 'Highlighter Set', 'Multi-color highlighters 4 pcs', 40.00, 40, 'set'),
(6, 'Notebook 200 pages', 'Single line notebook', 50.00, 50, 'piece'),
(6, 'Stapler', 'Small desk stapler with pins', 80.00, 20, 'piece'),

-- Hygiene
(7, 'Dove Soap 100g', 'Moisturizing beauty bar', 45.00, 60, 'piece'),
(7, 'Head & Shoulders 180ml', 'Anti-dandruff shampoo', 140.00, 30, 'bottle'),
(7, 'Colgate Toothpaste', 'Strong teeth toothpaste 150g', 60.00, 50, 'piece'),
(7, 'Dettol Hand Wash 200ml', 'Antibacterial liquid soap', 75.00, 40, 'bottle'),
(7, 'Harpic Toilet Cleaner', '500ml toilet cleaner', 80.00, 25, 'bottle'),

-- Electronics
(8, 'USB-C Charging Cable', '1m fast charging cable', 150.00, 20, 'piece'),
(8, 'Phone Holder Clip', 'Universal clip phone stand', 80.00, 15, 'piece'),
(8, 'Earphones (Wired)', 'Standard 3.5mm earphones', 120.00, 20, 'piece'),
(8, '5V 2A Adapter', 'Phone charger adapter', 450.00, 20, 'piece'),
(8, 'Extension Board 3m', '3 socket extension cord', 350.00, 10, 'piece');

-- Wallets for students
INSERT INTO wallet (user_id, balance) VALUES (2, 500.00), (3, 250.00);

-- Assign category images to all products
UPDATE products SET image = CONCAT('cat_', category_id, '.png');

-- Assign specific images to food items
UPDATE products SET image = 'food_veg_thali.png' WHERE name = 'Veg Thali';
UPDATE products SET image = 'food_egg_fried_rice.png' WHERE name = 'Egg Fried Rice';
UPDATE products SET image = 'food_maggi.png' WHERE name = 'Maggi Noodles';
UPDATE products SET image = 'food_bread_omelette.png' WHERE name = 'Bread Omelette';
UPDATE products SET image = 'food_poha.png' WHERE name = 'Poha';

-- Assign specific images to snack items
UPDATE products SET image = 'snack_lays.png' WHERE name = 'Lays Classic';
UPDATE products SET image = 'snack_kurkure.png' WHERE name = 'Kurkure Masala';
UPDATE products SET image = 'snack_parleg.png' WHERE name = 'Parle-G Biscuits';
UPDATE products SET image = 'snack_bhujia.png' WHERE name = 'Haldirams Bhujia';

-- Assign specific images to beverages
UPDATE products SET image = 'tea_cup_plate.jpg' WHERE name = 'Chai (Tea)';
UPDATE products SET image = 'coffee_packet.png' WHERE name = 'Coffee';
UPDATE products SET image = 'frooti_mango_new.png' WHERE name = 'Frooti Mango';
UPDATE products SET image = 'real_coke.jpg' WHERE name = 'Coca Cola 250ml';
UPDATE products SET image = 'real_lemonade.jpg' WHERE name = 'Nimbu Pani';

-- Assign specific images to medicine
UPDATE products SET image = 'paracetamol_650_strip.png' WHERE name = 'Paracetamol 650mg';
UPDATE products SET image = 'real_vicks.jpg' WHERE name = 'Vicks VapoRub 25g';
UPDATE products SET image = 'real_bandaid.jpg' WHERE name = 'Band-Aid (5pcs)';
UPDATE products SET image = 'eno_sachet.png' WHERE name = 'Eno Sachet';
UPDATE products SET image = 'disprin_strip.png' WHERE name = 'Disprin';

-- Assign specific images to grocery
UPDATE products SET image = 'amul_butter.png' WHERE name = 'Amul Butter 100g';
UPDATE products SET image = 'fresh_eggs.png' WHERE name = 'Eggs (6 pcs)';
UPDATE products SET image = 'bread_loaf.png' WHERE name = 'Bread Loaf';
UPDATE products SET image = 'local_sugar_packet.png' WHERE name = 'Sugar 500g';
UPDATE products SET image = 'tata_salt_original.png' WHERE name = 'Tata Salt 1kg';

-- Assign specific images to stationery
UPDATE products SET image = 'ball_pen.png' WHERE name = 'Ball Pen (Blue)';
UPDATE products SET image = 'a4_sheets.png' WHERE name = 'A4 Sheets (100)';
UPDATE products SET image = 'highlighter_set.png' WHERE name = 'Highlighter Set';
UPDATE products SET image = 'notebook.png' WHERE name = 'Notebook 200 pages';
UPDATE products SET image = 'stapler.png' WHERE name = 'Stapler';

-- Assign specific images to hygiene
UPDATE products SET image = 'dove_soap.png' WHERE name = 'Dove Soap 100g';
UPDATE products SET image = 'head_shoulders.png' WHERE name = 'Head & Shoulders 180ml';
UPDATE products SET image = 'colgate_toothpaste.png' WHERE name = 'Colgate Toothpaste';
UPDATE products SET image = 'dettol_handwash.png' WHERE name = 'Dettol Hand Wash 200ml';
UPDATE products SET image = 'harpic_cleaner.png' WHERE name = 'Harpic Toilet Cleaner';

-- Assign specific images to Food & Meals
UPDATE products SET image = 'hakka_noodles.png' WHERE name = 'Hooka Noodles';
UPDATE products SET image = 'chicken_biriyani.png' WHERE name = 'Chicken Dum Biriyani';
UPDATE products SET image = 'chicken_egg_roll.png' WHERE name = 'Chicken & Egg Roll';
UPDATE products SET image = 'momos.png' WHERE name = 'Momos Plate';

-- Assign specific images to electronics
UPDATE products SET image = 'extension_board_new.png' WHERE name = 'Extension Board 3m';
UPDATE products SET image = 'power_adapter_real.png' WHERE name = '5V 2A Adapter';
UPDATE products SET image = 'wired_earphones_new.png' WHERE name = 'Earphones (Wired)';
UPDATE products SET image = 'phone_holder_clip_new.png' WHERE name = 'Phone Holder Clip';
UPDATE products SET image = 'usb_c_cable.png' WHERE name = 'USB-C Charging Cable';
