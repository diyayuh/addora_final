CREATE DATABASE IF NOT EXISTS addora_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE addora_v2;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 phone VARCHAR(32) NOT NULL DEFAULT '',
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 description VARCHAR(500) NOT NULL,
 active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 category_id INT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 description TEXT NOT NULL,
 price DECIMAL(10,2) NOT NULL CHECK (price > 0),
 stock INT UNSIGNED NOT NULL DEFAULT 0,
 image VARCHAR(255) NOT NULL DEFAULT '',
 active BOOLEAN NOT NULL DEFAULT TRUE,
 featured BOOLEAN NOT NULL DEFAULT FALSE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (category_id) REFERENCES categories(id),
 INDEX catalog (active,category_id,id),
 INDEX inventory (stock),
 INDEX product_name (name)
) ENGINE=InnoDB;
CREATE TABLE cart_items (
 user_id INT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NOT NULL,
 quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id,product_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;
CREATE TABLE orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 reference CHAR(19) NOT NULL UNIQUE,
 checkout_token CHAR(64) NOT NULL,
 status ENUM('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
 recipient VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL,
 phone VARCHAR(32) NOT NULL,
 address VARCHAR(500) NOT NULL,
 total DECIMAL(20,2) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id),
 UNIQUE (user_id,checkout_token),
 INDEX history (user_id,status,id),
 INDEX status_date (status,created_at),
 INDEX order_date (created_at)
) ENGINE=InnoDB;
CREATE TABLE order_items (
 order_id INT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NOT NULL,
 product_name VARCHAR(150) NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
 PRIMARY KEY (order_id,product_id),
 FOREIGN KEY (order_id) REFERENCES orders(id),
 FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;
CREATE TABLE login_limits (
 bucket CHAR(64) PRIMARY KEY,
 attempts INT UNSIGNED NOT NULL,
 expires_at DATETIME NOT NULL,
 INDEX (expires_at)
) ENGINE=InnoDB;
INSERT INTO categories (name,description) VALUES
('Electronics','Everyday tech and audio'),('Fashion','Comfortable everyday wear'),
('Beauty and Personal Care','Daily care essentials'),('Home and Living','Thoughtful objects for your home'),
('School and Office Supplies','Tools for work and study'),('Accessories','Small details for everyday carry'),
('Sports and Outdoors','Gear for active days'),('Pet Supplies','Essentials for your pets'),
('Food and Beverages','Pantry and coffee favorites');
INSERT INTO products (category_id,name,description,price,stock,image,featured) VALUES
(1,'Studio Wireless Headphones','Cushioned over-ear headphones with Bluetooth and a fold-flat design.',2490,24,'headphones',1),
(4,'Everyday Ceramic Mug','A glazed ceramic mug with a comfortable handle and a 350 mL capacity.',390,32,'mug',1),
(6,'Classic Carry Backpack','A lightweight daypack with a padded laptop sleeve.',1490,17,'backpack',1),
(2,'Court Canvas Sneakers','Low-top canvas sneakers with rubber soles.',1290,12,'shoes',1),
(5,'Layflat Notebook','An A5 ruled notebook with a durable cover and lay-flat binding.',220,45,'notebook',0),
(7,'Trail Water Bottle','A reusable stainless steel bottle for daily outings.',690,4,'bottle',0),
(8,'Soft Walk Pet Lead','A woven lead with a comfortable padded grip.',450,0,'lead',0),
(9,'House Blend Coffee','A 250 g bag of medium-roast whole bean coffee.',520,16,'coffee',0),
(3,'Daily Hand Balm','A compact 50 mL moisturizing balm for everyday use.',320,21,'balm',0);
