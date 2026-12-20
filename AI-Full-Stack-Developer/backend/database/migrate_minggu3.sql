-- Migrasi minggu 3: bahan baku, resep, produksi harian, kanal penjualan.
-- Jalankan SEKALI pada database yang sudah ada:
--   mysql -u root < database/migrate_minggu3.sql
USE baker_old_cipendawa;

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
