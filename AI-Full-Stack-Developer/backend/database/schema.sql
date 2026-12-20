CREATE DATABASE IF NOT EXISTS baker_old_cipendawa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE baker_old_cipendawa;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS flavors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  tagline VARCHAR(160) NOT NULL DEFAULT '',
  description TEXT,
  price INT NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  ingredients VARCHAR(200) DEFAULT '',
  weight VARCHAR(40) DEFAULT '',
  shelf_life VARCHAR(40) DEFAULT '',
  allergen VARCHAR(120) DEFAULT '',
  color CHAR(7) NOT NULL DEFAULT '#D9A25E',
  image VARCHAR(120) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  method ENUM('ambil','antar') NOT NULL DEFAULT 'ambil',
  address VARCHAR(255) DEFAULT '',
  payment ENUM('transfer','qris','cod') NOT NULL DEFAULT 'transfer',
  total INT NOT NULL,
  status ENUM('baru','diproses','siap','selesai','batal') NOT NULL DEFAULT 'baru',
  note VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status), INDEX (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  flavor_id INT NOT NULL,
  flavor_name VARCHAR(80) NOT NULL,
  price INT NOT NULL,
  qty INT NOT NULL,
  subtotal INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (flavor_id) REFERENCES flavors(id)
) ENGINE=InnoDB;

-- Akun admin awal: admin@bakeroldcipendawa.test / admin123  (SEGERA GANTI!)
INSERT INTO users (name, phone, email, password, role) VALUES
('Admin', '08000000000', 'admin@bakeroldcipendawa.test', '$2y$10$VujTc9O65HlBW4P0oCrG1O8UhfAjRaS6i2G68KVLdChM3X9xlAp/S', 'admin');

-- Data contoh: harga & stok HANYA CONTOH, ubah lewat Dasbor Admin > Rasa & Stok
INSERT INTO flavors (name, tagline, description, price, stock, ingredients, weight, shelf_life, allergen, color) VALUES
('Original','Roti lembut klasik, gurih-manis yang pas dinikmati kapan saja.','Rasa dasar dari Baker Old Cipendawa: tekstur empuk dan aroma roti hangat. Cocok untuk sarapan atau camilan sore.',8000,50,'Tepung terigu, ragi, gula, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#D9A25E'),
('Vanilla','Aroma vanilla yang lembut dengan rasa manis seimbang.','Roti empuk beraroma vanilla, enak dimakan polos maupun dengan selai.',9000,50,'Tepung terigu, vanilla, gula, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#EBD6A5'),
('Cokelat','Cita rasa cokelat yang kaya di setiap gigitan.','Roti empuk dengan rasa cokelat pekat, favorit untuk pencinta manis.',10000,50,'Tepung terigu, cokelat, gula, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#6B4330'),
('Keju','Gurih keju yang lumer dan mengenyangkan.','Perpaduan roti lembut dan keju gurih, pas untuk camilan atau bekal.',10000,50,'Tepung terigu, keju, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#E8B93F'),
('Pandan Butter','Wangi pandan berpadu butter yang gurih.','Roti beraroma pandan dengan sentuhan butter, lembut dan harum.',10000,50,'Tepung terigu, pandan, butter','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#9CBF7A'),
('Pandan Cokelat','Wangi pandan dipadu manisnya cokelat.','Kombinasi aroma pandan dan cokelat dalam roti yang empuk.',11000,50,'Tepung terigu, pandan, cokelat','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#5E7A4F');
