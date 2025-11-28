-- reuseit.sql
-- Create database (if not exists) and tables for ReUseIt
CREATE DATABASE IF NOT EXISTS reuseit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reuseit_db;

-- users
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(191) NOT NULL,
  email VARCHAR(191) UNIQUE,
  password VARCHAR(255),
  role VARCHAR(50) NOT NULL DEFAULT 'homeowner',
  verified TINYINT(1) DEFAULT 0,
  profile JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- posts (marketplace)
CREATE TABLE IF NOT EXISTS posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  material VARCHAR(120),
  qty DECIMAL(10,2) DEFAULT 0,
  unit VARCHAR(20) DEFAULT 'kg',
  price DECIMAL(12,2) DEFAULT 0,
  condition_label VARCHAR(60),
  pickup TINYINT(1) DEFAULT 0,
  owner_id INT,
  lat DECIMAL(10,6) DEFAULT 0,
  lng DECIMAL(10,6) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
);

-- inventory (for junkshops)
CREATE TABLE IF NOT EXISTS inventory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT,
  material VARCHAR(120),
  qty DECIMAL(10,2),
  unit VARCHAR(20),
  value DECIMAL(12,2),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- transactions
CREATE TABLE IF NOT EXISTS transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT,
  buyer_id INT,
  seller_id INT,
  amount DECIMAL(12,2),
  status VARCHAR(40) DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (item_id) REFERENCES posts(id) ON DELETE SET NULL,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE SET NULL
);

-- pricing (per material per junkshop)
CREATE TABLE IF NOT EXISTS pricing (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NULL,
  material VARCHAR(120),
  price_per_kg DECIMAL(10,2),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- messages (simple convo storage)
CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  convo_key VARCHAR(255),
  sender_id INT,
  receiver_id INT,
  text TEXT,
  ts TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- settings (generic)
CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(120) PRIMARY KEY,
  v TEXT
);

-- item_images (for waste item photos)
CREATE TABLE IF NOT EXISTS item_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT,
  image_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- purchase_requests (for marketplace orders/purchases)
CREATE TABLE IF NOT EXISTS purchase_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT,
  buyer_id INT,
  seller_id INT,
  quantity DECIMAL(10,2),
  proposed_price DECIMAL(12,2),
  status VARCHAR(40) DEFAULT 'pending',
  message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE SET NULL
);

-- notifications
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(50),
  title VARCHAR(255),
  message TEXT,
  link VARCHAR(255),
  read_status TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- pickup_schedules (for scheduled pickups)
CREATE TABLE IF NOT EXISTS pickup_schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT,
  seller_id INT,
  buyer_id INT,
  scheduled_date DATETIME,
  status VARCHAR(40) DEFAULT 'scheduled',
  pickup_address TEXT,
  contact_phone VARCHAR(20),
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL
);

-- user_locations (for junkshop finder and map features)
CREATE TABLE IF NOT EXISTS user_locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  address TEXT,
  lat DECIMAL(10,6),
  lng DECIMAL(10,6),
  contact_phone VARCHAR(20),
  contact_email VARCHAR(191),
  business_hours JSON,
  materials_accepted JSON,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_user_location (user_id)
);

-- analytics (for reports and tracking)
CREATE TABLE IF NOT EXISTS analytics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  event_type VARCHAR(50),
  event_data JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Add status tracking to transactions (run separately if table already exists)
-- ALTER TABLE transactions 
--   ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
--   ADD COLUMN notes TEXT;

-- Add location fields to users profile for better tracking (run separately if table already exists)
-- ALTER TABLE users 
--   ADD COLUMN phone VARCHAR(20),
--   ADD COLUMN address TEXT;

-- index convenience
CREATE INDEX idx_posts_owner ON posts(owner_id);
CREATE INDEX idx_trans_seller ON transactions(seller_id);
CREATE INDEX idx_trans_buyer ON transactions(buyer_id);
CREATE INDEX idx_trans_status ON transactions(status);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(read_status);
CREATE INDEX idx_purchase_requests_buyer ON purchase_requests(buyer_id);
CREATE INDEX idx_purchase_requests_seller ON purchase_requests(seller_id);
CREATE INDEX idx_purchase_requests_status ON purchase_requests(status);
CREATE INDEX idx_user_locations_user ON user_locations(user_id);
CREATE INDEX idx_pickup_schedules_date ON pickup_schedules(scheduled_date);

-- OPTIONAL: demo data (uncomment to seed)
-- INSERT INTO users (name,email,password,role,verified) VALUES
-- ('Demo Homeowner','demo@local','', 'homeowner',1),
-- ('Demo Vendor','vendor@local','', 'vendor',1),
-- ('Green Junkshop','shop@local','', 'junkshop',1);

-- Note: For security, register via the app to create users (passwords are hashed by PHP).
