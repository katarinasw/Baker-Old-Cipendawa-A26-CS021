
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


-- Data contoh: harga & stok HANYA CONTOH, ubah lewat Dasbor Admin > Rasa & Stok
INSERT INTO flavors (name, tagline, description, price, stock, ingredients, weight, shelf_life, allergen, color) VALUES
('Original','Roti lembut klasik, gurih-manis yang pas dinikmati kapan saja.','Rasa dasar dari Baker Old Cipendawa: tekstur empuk dan aroma roti hangat. Cocok untuk sarapan atau camilan sore.',8000,50,'Tepung terigu, ragi, gula, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#D9A25E'),
('Vanilla','Aroma vanilla yang lembut dengan rasa manis seimbang.','Roti empuk beraroma vanilla, enak dimakan polos maupun dengan selai.',9000,50,'Tepung terigu, vanilla, gula, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#EBD6A5'),
('Cokelat','Cita rasa cokelat yang kaya di setiap gigitan.','Roti empuk dengan rasa cokelat pekat, favorit untuk pencinta manis.',10000,50,'Tepung terigu, cokelat, gula, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#6B4330'),
('Keju','Gurih keju yang lumer dan mengenyangkan.','Perpaduan roti lembut dan keju gurih, pas untuk camilan atau bekal.',10000,50,'Tepung terigu, keju, mentega','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#E8B93F'),
('Pandan Butter','Wangi pandan berpadu butter yang gurih.','Roti beraroma pandan dengan sentuhan butter, lembut dan harum.',10000,50,'Tepung terigu, pandan, butter','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#9CBF7A'),
('Pandan Cokelat','Wangi pandan dipadu manisnya cokelat.','Kombinasi aroma pandan dan cokelat dalam roti yang empuk.',11000,50,'Tepung terigu, pandan, cokelat','[isi berat]','[isi lama simpan]','Gluten, susu, telur','#5E7A4F');
-- Migrasi minggu 3: bahan baku, resep, produksi harian, kanal penjualan.
-- Jalankan SEKALI pada database yang sudah ada:
--   mysql -u root < database/migrate_minggu3.sql

ALTER TABLE orders ADD COLUMN channel VARCHAR(20) NOT NULL DEFAULT 'website';

CREATE TABLE IF NOT EXISTS ingredients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  unit VARCHAR(20) NOT NULL DEFAULT 'gram',
  stock DECIMAL(12,2) NOT NULL DEFAULT 0,
  min_stock DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recipes (
  flavor_id INT NOT NULL,
  ingredient_id INT NOT NULL,
  qty DECIMAL(10,3) NOT NULL,
  PRIMARY KEY (flavor_id, ingredient_id),
  FOREIGN KEY (flavor_id) REFERENCES flavors(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  flavor_id INT NOT NULL,
  qty INT NOT NULL,
  note VARCHAR(255) DEFAULT '',
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at),
  FOREIGN KEY (flavor_id) REFERENCES flavors(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Catatan pemakaian bahan per pesanan (supaya stok bahan bisa dikembalikan tepat saat pesanan dibatalkan)
CREATE TABLE IF NOT EXISTS order_usage (
  order_id INT NOT NULL,
  ingredient_id INT NOT NULL,
  qty DECIMAL(12,3) NOT NULL,
  PRIMARY KEY (order_id, ingredient_id),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(id)
) ENGINE=InnoDB;

-- DATA CONTOH bahan baku & resep (angka perkiraan, ubah lewat Dasbor Admin > Bahan Baku / Resep)
INSERT IGNORE INTO ingredients (name, unit, stock, min_stock) VALUES
('Tepung terigu','gram',20000,3000),('Gula pasir','gram',5000,800),('Ragi instan','gram',500,80),
('Mentega','gram',4000,600),('Telur','butir',120,20),('Susu cair','ml',6000,1000),
('Pasta vanilla','ml',200,30),('Cokelat butir','gram',2500,400),('Keju parut','gram',3000,500),('Pasta pandan','ml',400,60);

-- resep khusus tiap rasa dulu, lalu bahan dasar untuk semua rasa (yang sudah ada tidak ditimpa)
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, 0.5 FROM flavors f JOIN ingredients i ON i.name='Pasta vanilla' WHERE f.name='Vanilla';
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, 12 FROM flavors f JOIN ingredients i ON i.name='Cokelat butir' WHERE f.name='Cokelat';
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, 12 FROM flavors f JOIN ingredients i ON i.name='Keju parut' WHERE f.name='Keju';
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, 2 FROM flavors f JOIN ingredients i ON i.name='Pasta pandan' WHERE f.name IN ('Pandan Butter','Pandan Cokelat');
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, 14 FROM flavors f JOIN ingredients i ON i.name='Mentega' WHERE f.name='Pandan Butter';
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, 8 FROM flavors f JOIN ingredients i ON i.name='Cokelat butir' WHERE f.name='Pandan Cokelat';
INSERT IGNORE INTO recipes (flavor_id, ingredient_id, qty)
SELECT f.id, i.id, CASE i.name WHEN 'Tepung terigu' THEN 55 WHEN 'Gula pasir' THEN 8 WHEN 'Ragi instan' THEN 1
  WHEN 'Mentega' THEN 8 WHEN 'Telur' THEN 0.25 WHEN 'Susu cair' THEN 12 END
FROM flavors f JOIN ingredients i ON i.name IN ('Tepung terigu','Gula pasir','Ragi instan','Mentega','Telur','Susu cair');
-- Memasang foto roti (file ada di folder uploads/) ke tiap rasa. Opsional dan aman diulang.
-- Tanpa SQL ini pun website memakai uploads/<nama-rasa>.jpg secara otomatis.
UPDATE flavors SET image='original.jpg'       WHERE name='Original'       AND (image IS NULL OR image='');
UPDATE flavors SET image='vanilla.jpg'        WHERE name='Vanilla'        AND (image IS NULL OR image='');
UPDATE flavors SET image='cokelat.jpg'        WHERE name='Cokelat'        AND (image IS NULL OR image='');
UPDATE flavors SET image='keju.jpg'           WHERE name='Keju'           AND (image IS NULL OR image='');
UPDATE flavors SET image='pandan-butter.jpg'  WHERE name='Pandan Butter'  AND (image IS NULL OR image='');
UPDATE flavors SET image='pandan-cokelat.jpg' WHERE name='Pandan Cokelat' AND (image IS NULL OR image='');
