CREATE DATABASE IF NOT EXISTS smart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','customer','seller') NOT NULL DEFAULT 'customer',
    status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    brand VARCHAR(100) DEFAULT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS cart (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    order_status ENUM('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS wishlist (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS coupons (
    coupon_id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    usage_limit INT NOT NULL DEFAULT 0,
    uses INT NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT IGNORE INTO users (fullname, email, password, role) VALUES
    ('GameZone Admin', 'admin@gamezone.test', '$2y$12$vfYa0iCLTti0gmC.HY8oZ.jqxbVKBl52S0iNZMaU/mivUJw1e/KnK', 'admin'),
    ('Sample Customer', 'customer@gamezone.test', '$2y$12$ZeMES1A5NDFa4cpG/hB4zuf86plbg3Ceo414CSsHOscKmIeQHKZ7e', 'customer');

INSERT IGNORE INTO categories (category_name) VALUES
    ('OMEN Gaming PCs'),
    ('OMEN Monitors'),
    ('HyperX Keyboards'),
    ('Gaming Mice'),
    ('Headsets'),
    ('Gaming Chairs'),
    ('Accessories');

INSERT IGNORE INTO products (category_id, product_name, brand, description, price, stock_quantity, image) VALUES
    (1, 'OMEN 40L Gaming Desktop', 'OMEN', 'High-performance gaming desktop with Intel Core i7, RTX 4070, 32GB RAM, and 1TB SSD for fast load times.', 259999.00, 18, 'images/gaming pc.webp'),
    (1, 'OMEN 25L GT12-0', 'OMEN', 'Compact gaming PC with AMD Ryzen 7, NVIDIA RTX 3060, 16GB RAM, and customizable RGB lighting.', 149999.00, 24, 'images/gaming pc.webp'),
    (2, 'OMEN 27u QHD Gaming Monitor', 'OMEN', '27-inch 144Hz QHD display with G-SYNC support and fast response time for competitive play.', 54999.00, 12, 'images/monitor.webp'),
    (2, 'OMEN 25i Full HD Monitor', 'OMEN', '25-inch Full HD gaming monitor with 165Hz refresh rate and deep contrast levels.', 32999.00, 20, 'images/monitor.webp'),
    (3, 'HyperX Alloy Origins Keyboard', 'HyperX', 'Mechanical keyboard with HyperX Aqua switches, per-key RGB lighting, and aircraft-grade aluminum frame.', 18999.00, 32, 'images/keyboard.jpeg'),
    (3, 'HyperX Alloy FPS Pro', 'HyperX', 'Tenkeyless mechanical gaming keyboard designed for FPS games with responsive red switches.', 13999.00, 27, 'images/keyboard.jpeg'),
    (4, 'HyperX Pulsefire Haste Mouse', 'HyperX', 'Lightweight gaming mouse with 16000 DPI sensor and low-friction switches for precise control.', 7999.00, 45, 'images/mouse.jpeg'),
    (4, 'OMEN Vector Wireless Mouse', 'OMEN', 'Wireless gaming mouse with 16000 DPI and customizable RGB lighting, ideal for long sessions.', 10999.00, 33, 'images/mouse.jpeg'),
    (5, 'HyperX Cloud II Headset', 'HyperX', 'Comfortable surround sound headset with noise-cancelling mic and memory foam ear cushions.', 8999.00, 26, 'images/headset.webp'),
    (5, 'OMEN Mindframe Headset', 'OMEN', 'Premium gaming headset with cooling ear cushions and immersive audio for longer play.', 12999.00, 14, 'images/headset.webp'),
    (6, 'OMEN Citadel Gaming Chair', 'OMEN', 'Ergonomic gaming chair with lumbar support, adjustable armrests, and racing-style design.', 19999.00, 10, 'images/gaming pc.webp'),
    (7, 'HyperX Cloud Earbuds', 'HyperX', 'Lightweight gaming earbuds with inline mic and durable braided cable for mobile gaming.', 4999.00, 38, 'images/accresories.png');
