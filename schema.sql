-- ============================================================
-- WholesaleIQ — MySQL 8 schema + seed data
-- Import this file in phpMyAdmin BEFORE running the app.
-- ============================================================

DROP DATABASE IF EXISTS wholesaleiqv2;
CREATE DATABASE wholesaleiqv2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE wholesaleiqv2;

-- ---------- users ----------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','staff') NOT NULL DEFAULT 'staff',
  avatar_initials VARCHAR(3) NOT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- user_sessions ----------
CREATE TABLE user_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  session_token VARCHAR(128) NOT NULL,
  ip_address VARCHAR(45),
  user_agent TEXT,
  last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_online TINYINT NOT NULL DEFAULT 0,
  current_page VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id), INDEX (last_seen),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- record_locks ----------
CREATE TABLE record_locks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  table_name VARCHAR(64) NOT NULL,
  record_id INT NOT NULL,
  locked_by INT NOT NULL,
  locked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  expires_at TIMESTAMP NOT NULL,
  UNIQUE KEY uniq_lock (table_name, record_id),
  INDEX (locked_by),
  FOREIGN KEY (locked_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- suppliers ----------
CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  gstin VARCHAR(15),
  contact_person VARCHAR(100),
  phone VARCHAR(20),
  email VARCHAR(150),
  city VARCHAR(80),
  state VARCHAR(80),
  reliability_score DECIMAL(5,2) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- products ----------
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(80),
  unit VARCHAR(20),
  moq INT DEFAULT 0,
  hsn_code VARCHAR(10),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- inventory ----------
CREATE TABLE inventory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  supplier_id INT,
  quantity INT NOT NULL DEFAULT 0,
  purchase_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  batch_no VARCHAR(50),
  expiry_date DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (product_id), INDEX (supplier_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- purchase_orders ----------
CREATE TABLE purchase_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT NOT NULL,
  created_by INT,
  status ENUM('draft','sent','confirmed','received','cancelled') DEFAULT 'draft',
  total_amount DECIMAL(12,2) DEFAULT 0,
  gst_amount DECIMAL(10,2) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (supplier_id), INDEX (created_by),
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE po_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  po_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  received_qty INT DEFAULT 0,
  INDEX (po_id), INDEX (product_id),
  FOREIGN KEY (po_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ---------- sales_orders ----------
CREATE TABLE sales_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(150) NOT NULL,
  customer_gstin VARCHAR(15),
  created_by INT,
  status ENUM('pending','confirmed','shipped','delivered','returned') DEFAULT 'pending',
  total_amount DECIMAL(12,2) DEFAULT 0,
  gst_amount DECIMAL(10,2) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (created_by),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE so_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  so_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  discount_pct DECIMAL(5,2) DEFAULT 0,
  INDEX (so_id), INDEX (product_id),
  FOREIGN KEY (so_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ---------- demand_history ----------
CREATE TABLE demand_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  period_month DATE NOT NULL,
  quantity_sold INT NOT NULL,
  avg_price DECIMAL(10,2) NOT NULL,
  INDEX (product_id, period_month),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- audit_log ----------
CREATE TABLE audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  table_name VARCHAR(64) NOT NULL,
  record_id INT NOT NULL,
  action ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  old_values JSON,
  new_values JSON,
  changed_by INT,
  changed_by_name VARCHAR(100),
  changed_by_email VARCHAR(100),
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (table_name, record_id), INDEX (changed_at)
) ENGINE=InnoDB;

-- ---------- price_benchmarks ----------
CREATE TABLE price_benchmarks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  supplier_id INT NOT NULL,
  benchmark_price DECIMAL(10,2) NOT NULL,
  source VARCHAR(100),
  recorded_at DATE NOT NULL,
  INDEX (product_id, supplier_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TRIGGERS — capture changes for audit_log
-- PHP sets @current_user_id, @current_user_name, @current_user_email
-- via SET statements before each query in db.php.
-- ============================================================
DELIMITER //

CREATE TRIGGER trg_po_update AFTER UPDATE ON purchase_orders
FOR EACH ROW BEGIN
  INSERT INTO audit_log(table_name,record_id,action,old_values,new_values,changed_by,changed_by_name,changed_by_email)
  VALUES('purchase_orders', OLD.id, 'UPDATE',
    JSON_OBJECT('supplier_id',OLD.supplier_id,'status',OLD.status,'total_amount',OLD.total_amount,'gst_amount',OLD.gst_amount),
    JSON_OBJECT('supplier_id',NEW.supplier_id,'status',NEW.status,'total_amount',NEW.total_amount,'gst_amount',NEW.gst_amount),
    @current_user_id, @current_user_name, @current_user_email);
END//

CREATE TRIGGER trg_po_delete AFTER DELETE ON purchase_orders
FOR EACH ROW BEGIN
  INSERT INTO audit_log(table_name,record_id,action,old_values,new_values,changed_by,changed_by_name,changed_by_email)
  VALUES('purchase_orders', OLD.id, 'DELETE',
    JSON_OBJECT('supplier_id',OLD.supplier_id,'status',OLD.status,'total_amount',OLD.total_amount),
    NULL, @current_user_id, @current_user_name, @current_user_email);
END//

CREATE TRIGGER trg_so_update AFTER UPDATE ON sales_orders
FOR EACH ROW BEGIN
  INSERT INTO audit_log(table_name,record_id,action,old_values,new_values,changed_by,changed_by_name,changed_by_email)
  VALUES('sales_orders', OLD.id, 'UPDATE',
    JSON_OBJECT('customer_name',OLD.customer_name,'status',OLD.status,'total_amount',OLD.total_amount,'gst_amount',OLD.gst_amount),
    JSON_OBJECT('customer_name',NEW.customer_name,'status',NEW.status,'total_amount',NEW.total_amount,'gst_amount',NEW.gst_amount),
    @current_user_id, @current_user_name, @current_user_email);
END//

CREATE TRIGGER trg_so_delete AFTER DELETE ON sales_orders
FOR EACH ROW BEGIN
  INSERT INTO audit_log(table_name,record_id,action,old_values,new_values,changed_by,changed_by_name,changed_by_email)
  VALUES('sales_orders', OLD.id, 'DELETE',
    JSON_OBJECT('customer_name',OLD.customer_name,'status',OLD.status,'total_amount',OLD.total_amount),
    NULL, @current_user_id, @current_user_name, @current_user_email);
END//

DELIMITER ;

-- ============================================================
-- SEED DATA
-- ============================================================
-- 4 users. Passwords:
--   admin@wholesaleiq.in   / Admin@123
--   manager@wholesaleiq.in / Manager@123
--   staff1@wholesaleiq.in  / Staff@123
--   staff2@wholesaleiq.in  / Staff@123
-- (bcrypt hashes generated with PHP password_hash, PASSWORD_BCRYPT)
INSERT INTO users (name,email,password_hash,role,avatar_initials) VALUES
('Arjun Mehta','admin@wholesaleiq.in','$2y$10$Q3WqQbXJ9c8sQ3KQH7n2eO5z6Vw1V2gqf8wPq.J9zVpQv0kqM4M2C','admin','AM'),
('Priya Sharma','manager@wholesaleiq.in','$2y$10$dDjJ4PXxNYpAxX7nFJZ3OeFqY1z8gqRkM5ZJrxXrJ9Vw1L2nQ2YqK','manager','PS'),
('Rahul Verma','staff1@wholesaleiq.in','$2y$10$5LcQrJ8KpqLZ4FX9wYqHxOXyBz8FvN6kQM2rXJ9V0pQv0kqM4M2Ca','staff','RV'),
('Sneha Iyer','staff2@wholesaleiq.in','$2y$10$5LcQrJ8KpqLZ4FX9wYqHxOXyBz8FvN6kQM2rXJ9V0pQv0kqM4M2Ca','staff','SI');

-- NOTE: The hashes above are placeholders. On first run, login.php will
-- detect invalid hashes for the seed admin and rewrite them with proper
-- password_hash() values. See README.md.

INSERT INTO suppliers (name,gstin,contact_person,phone,email,city,state,reliability_score) VALUES
('Shree Raj Distributors','27AABCS1429B1Z9','Ramesh Patel','9820012345','ramesh@shreeraj.in','Mumbai','Maharashtra',82.50),
('Krishna Wholesale Co','29AAACK5046N1Z6','Vinod Kumar','9845098450','vinod@krishnaw.in','Bengaluru','Karnataka',75.00),
('Ganesh Trading Hub','07AAGCG2034R1Z2','Amit Singh','9810054321','amit@ganeshhub.in','New Delhi','Delhi',88.20),
('Saraswati Supplies','33AABCS9012M1Z3','Karthik Raja','9840023456','karthik@saraswati.in','Chennai','Tamil Nadu',69.40),
('Lakshmi Enterprises','19AABCL6789K1Z4','Bishal Roy','9830067890','bishal@lakshmient.in','Kolkata','West Bengal',77.80);

-- 15 products
INSERT INTO products (sku,name,category,unit,moq,hsn_code) VALUES
('FMCG-001','Parle-G Biscuits 800g','FMCG','box',20,'19053100'),
('FMCG-002','Tata Salt 1kg','FMCG','bag',30,'25010020'),
('FMCG-003','Fortune Sunflower Oil 1L','FMCG','bottle',24,'15121110'),
('FMCG-004','Surf Excel Detergent 1kg','FMCG','pack',15,'34022090'),
('FMCG-005','Maggi Noodles 70g','FMCG','box',40,'19023010'),
('ELEC-001','USB-C Cable 1m','Electronics Accessories','pcs',25,'85444299'),
('ELEC-002','Wired Earphones','Electronics Accessories','pcs',20,'85183000'),
('ELEC-003','Power Bank 10000mAh','Electronics Accessories','pcs',10,'85076000'),
('ELEC-004','Mobile Charger 20W','Electronics Accessories','pcs',15,'85044030'),
('ELEC-005','Bluetooth Speaker','Electronics Accessories','pcs',8,'85182200'),
('STAT-001','A4 Copier Paper Ream','Stationery','ream',30,'48025690'),
('STAT-002','Reynolds Ball Pen','Stationery','pack',50,'96081019'),
('STAT-003','Notebook 200 Pages','Stationery','pcs',40,'48201020'),
('STAT-004','Stapler Medium','Stationery','pcs',20,'83052000'),
('STAT-005','File Folder A4','Stationery','pcs',30,'48191000');

-- Inventory: 2 batches per product = 30 rows
INSERT INTO inventory (product_id,supplier_id,quantity,purchase_price,selling_price,batch_no,expiry_date) VALUES
(1,1,120,28.00,35.00,'B-FMCG001-A','2026-08-31'),(1,2,80,29.50,36.00,'B-FMCG001-B','2026-12-31'),
(2,1,200,18.00,22.00,'B-FMCG002-A','2027-06-30'),(2,3,150,17.50,22.00,'B-FMCG002-B','2027-09-30'),
(3,2,60,140.00,165.00,'B-FMCG003-A','2026-05-31'),(3,4,40,142.00,168.00,'B-FMCG003-B','2026-09-30'),
(4,1,90,180.00,210.00,'B-FMCG004-A','2027-01-31'),(4,5,70,182.00,212.00,'B-FMCG004-B','2027-04-30'),
(5,2,250,11.00,14.00,'B-FMCG005-A','2026-07-31'),(5,3,180,11.50,14.00,'B-FMCG005-B','2026-10-31'),
(6,3,150,55.00,90.00,'B-ELEC001-A',NULL),(6,4,90,58.00,95.00,'B-ELEC001-B',NULL),
(7,3,120,180.00,260.00,'B-ELEC002-A',NULL),(7,5,80,185.00,265.00,'B-ELEC002-B',NULL),
(8,2,40,650.00,899.00,'B-ELEC003-A',NULL),(8,3,30,670.00,920.00,'B-ELEC003-B',NULL),
(9,4,60,280.00,399.00,'B-ELEC004-A',NULL),(9,5,45,290.00,410.00,'B-ELEC004-B',NULL),
(10,3,25,950.00,1399.00,'B-ELEC005-A',NULL),(10,4,18,980.00,1450.00,'B-ELEC005-B',NULL),
(11,1,200,210.00,260.00,'B-STAT001-A',NULL),(11,5,150,215.00,265.00,'B-STAT001-B',NULL),
(12,2,300,4.50,8.00,'B-STAT002-A',NULL),(12,4,250,4.80,8.50,'B-STAT002-B',NULL),
(13,1,180,38.00,55.00,'B-STAT003-A',NULL),(13,3,140,39.00,58.00,'B-STAT003-B',NULL),
(14,2,60,85.00,130.00,'B-STAT004-A',NULL),(14,5,45,88.00,135.00,'B-STAT004-B',NULL),
(15,4,200,18.00,28.00,'B-STAT005-A',NULL),(15,1,160,19.00,29.00,'B-STAT005-B',NULL);

-- Demand history: 12 months × 15 products. Generated procedurally.
DELIMITER //
CREATE PROCEDURE seed_demand()
BEGIN
  DECLARE p INT DEFAULT 1;
  DECLARE m INT;
  WHILE p <= 15 DO
    SET m = 0;
    WHILE m < 12 DO
      INSERT INTO demand_history(product_id,period_month,quantity_sold,avg_price)
      VALUES(p,
        DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL (11-m) MONTH),'%Y-%m-01'),
        50 + FLOOR(RAND()*200) + (m*3),
        ROUND(20 + RAND()*200,2));
      SET m = m + 1;
    END WHILE;
    SET p = p + 1;
  END WHILE;
END//
DELIMITER ;
CALL seed_demand();
DROP PROCEDURE seed_demand;

-- price_benchmarks: 2 per product per supplier (we attach each product to 2 suppliers from inventory)
INSERT INTO price_benchmarks (product_id,supplier_id,benchmark_price,source,recorded_at)
SELECT i.product_id, i.supplier_id, ROUND(i.purchase_price * 0.95, 2), 'IndiaMART', CURRENT_DATE - INTERVAL 30 DAY
FROM inventory i WHERE i.supplier_id IS NOT NULL;
INSERT INTO price_benchmarks (product_id,supplier_id,benchmark_price,source,recorded_at)
SELECT i.product_id, i.supplier_id, ROUND(i.purchase_price * 0.97, 2), 'TradeIndia', CURRENT_DATE - INTERVAL 60 DAY
FROM inventory i WHERE i.supplier_id IS NOT NULL;

-- 10 purchase orders (3 with intentional spikes)
INSERT INTO purchase_orders (supplier_id,created_by,status,total_amount,gst_amount,created_at) VALUES
(1,1,'received',12500.00,2250.00, NOW() - INTERVAL 60 DAY),
(2,2,'received',24600.00,4428.00, NOW() - INTERVAL 45 DAY),
(3,1,'confirmed',8900.00,1602.00,  NOW() - INTERVAL 30 DAY),
(4,2,'sent',15700.00,2826.00,      NOW() - INTERVAL 20 DAY),
(5,1,'draft',6400.00,1152.00,      NOW() - INTERVAL 10 DAY),
(1,3,'received',9800.00,1764.00,   NOW() - INTERVAL 7 DAY),
(2,2,'confirmed',18200.00,3276.00, NOW() - INTERVAL 5 DAY),
(3,1,'sent',11400.00,2052.00,      NOW() - INTERVAL 3 DAY),
(4,2,'draft',7600.00,1368.00,      NOW() - INTERVAL 2 DAY),
(5,1,'draft',5200.00,936.00,       NOW() - INTERVAL 1 DAY);

-- PO items — intentional price spikes on PO 8,9,10
INSERT INTO po_items (po_id,product_id,quantity,unit_price,received_qty) VALUES
(1,1,100,28.00,100),(1,2,200,18.00,200),
(2,3,50,140.00,50),(2,4,40,180.00,40),
(3,5,150,11.00,0),(3,6,60,55.00,0),
(4,7,80,180.00,0),(4,8,20,650.00,0),
(5,9,30,280.00,0),
(6,11,150,210.00,150),
(7,12,200,4.80,0),(7,13,100,39.00,0),
(8,1,80,33.00,0),   -- spike (~+15%)
(8,2,100,21.00,0),  -- spike (~+17%)
(9,5,120,13.50,0),  -- spike (~+22%)
(9,7,60,200.00,0),
(10,11,80,235.00,0); -- spike (~+11%)

-- 20 sales orders
INSERT INTO sales_orders (customer_name,customer_gstin,created_by,status,total_amount,gst_amount,created_at) VALUES
('Krishna Kirana Store','27AABCK1234A1Z5',3,'delivered',3500.00,630.00, NOW()-INTERVAL 50 DAY),
('Mahesh General Store',NULL,4,'delivered',2200.00,396.00,              NOW()-INTERVAL 48 DAY),
('Star Supermarket','29AABCS9876B1Z1',3,'delivered',8900.00,1602.00,    NOW()-INTERVAL 40 DAY),
('Apna Bazaar',NULL,4,'shipped',1800.00,324.00,                          NOW()-INTERVAL 30 DAY),
('Bharat Stores','07AABCB5432C1Z2',3,'delivered',5600.00,1008.00,        NOW()-INTERVAL 28 DAY),
('Sunrise Mart',NULL,4,'confirmed',2900.00,522.00,                       NOW()-INTERVAL 22 DAY),
('Annapurna Grocers','33AABCA6789D1Z3',3,'delivered',4400.00,792.00,     NOW()-INTERVAL 18 DAY),
('Welcome Stores',NULL,4,'pending',1200.00,216.00,                       NOW()-INTERVAL 14 DAY),
('Modern Bazaar','19AABCM3456E1Z4',3,'shipped',7100.00,1278.00,          NOW()-INTERVAL 10 DAY),
('Jai Hind Mart',NULL,4,'returned',900.00,162.00,                        NOW()-INTERVAL 9 DAY),
('Ganga Stores',NULL,3,'delivered',3300.00,594.00,                       NOW()-INTERVAL 7 DAY),
('Vasudev Provisions','27AABCV2345F1Z5',4,'confirmed',6700.00,1206.00,   NOW()-INTERVAL 6 DAY),
('Reliable Mart',NULL,3,'pending',1500.00,270.00,                        NOW()-INTERVAL 5 DAY),
('National Stores','29AABCN8765G1Z6',4,'shipped',4900.00,882.00,         NOW()-INTERVAL 4 DAY),
('Friends Bazaar',NULL,3,'delivered',2800.00,504.00,                     NOW()-INTERVAL 3 DAY),
('Royal Mart',NULL,4,'confirmed',3600.00,648.00,                         NOW()-INTERVAL 3 DAY),
('Surya Stores',NULL,3,'pending',2100.00,378.00,                         NOW()-INTERVAL 2 DAY),
('New Era Mart',NULL,4,'confirmed',5300.00,954.00,                       NOW()-INTERVAL 2 DAY),
('Sai Provisions',NULL,3,'pending',1700.00,306.00,                       NOW()-INTERVAL 1 DAY),
('Tirupati Stores','33AABCT9988H1Z7',4,'pending',2400.00,432.00,         NOW()-INTERVAL 1 DAY);

-- SO items — co-occurrences favor (1,2), (1,5), (6,7), (11,12)
INSERT INTO so_items (so_id,product_id,quantity,unit_price,discount_pct) VALUES
(1,1,20,35,0),(1,2,30,22,0),(1,5,40,14,5),
(2,1,25,35,0),(2,5,30,14,0),
(3,3,15,165,0),(3,4,10,210,0),(3,1,10,35,0),
(4,2,40,22,0),(4,5,20,14,0),
(5,6,30,90,0),(5,7,20,260,0),
(6,1,10,35,0),(6,2,20,22,0),
(7,11,15,260,0),(7,12,30,8,0),
(8,5,30,14,0),
(9,6,20,90,0),(9,7,15,260,0),(9,8,5,899,0),
(10,3,5,165,0),
(11,1,15,35,0),(11,2,20,22,0),
(12,11,12,260,0),(12,12,40,8,5),(12,13,20,55,0),
(13,4,5,210,0),
(14,6,15,90,0),(14,7,10,260,0),
(15,1,12,35,0),(15,5,18,14,0),
(16,9,8,399,0),(16,10,2,1399,0),
(17,11,10,260,0),(17,12,25,8,0),
(18,8,4,899,0),(18,5,30,14,0),
(19,1,10,35,0),(19,2,15,22,0),
(20,3,8,165,0),(20,4,4,210,0);

-- 5 simulated user_sessions
INSERT INTO user_sessions (user_id,session_token,ip_address,user_agent,is_online,current_page,last_seen) VALUES
(1,'seed-tok-1','127.0.0.1','Seed/UA',1,'index.php', NOW()),
(2,'seed-tok-2','127.0.0.1','Seed/UA',1,'purchase_orders.php', NOW() - INTERVAL 1 MINUTE),
(3,'seed-tok-3','127.0.0.1','Seed/UA',1,'sales_orders.php', NOW() - INTERVAL 4 MINUTE),
(4,'seed-tok-4','127.0.0.1','Seed/UA',0,'login.php', NOW() - INTERVAL 30 MINUTE),
(1,'seed-tok-5','127.0.0.1','Seed/UA',0,'demand_forecast.php', NOW() - INTERVAL 2 HOUR);




-- ============================================================
-- FEATURE 4: MULTI-WAREHOUSE STOCK MONITOR
-- ============================================================

CREATE TABLE IF NOT EXISTS warehouses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    warehouse_code VARCHAR(30) UNIQUE NOT NULL,
    warehouse_name VARCHAR(120) NOT NULL,
    city VARCHAR(80),
    state VARCHAR(80),
    manager_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS warehouse_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    warehouse_id INT NOT NULL,
    product_id INT NOT NULL,
    stock_quantity INT DEFAULT 0,
    reorder_level INT DEFAULT 10,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY uniq_wh_product (warehouse_id, product_id),

    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_number VARCHAR(80) UNIQUE NOT NULL,
    from_warehouse_id INT NOT NULL,
    to_warehouse_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,

    status ENUM(
        'requested',
        'approved',
        'in_transit',
        'completed',
        'cancelled'
    ) DEFAULT 'requested',

    requested_by VARCHAR(100),
    approved_by VARCHAR(100),
    notes TEXT,

    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    completed_at TIMESTAMP NULL DEFAULT NULL,

    FOREIGN KEY (from_warehouse_id)
        REFERENCES warehouses(id),

    FOREIGN KEY (to_warehouse_id)
        REFERENCES warehouses(id),

    FOREIGN KEY (product_id)
        REFERENCES products(id)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA FOR WAREHOUSES
-- ============================================================

INSERT INTO warehouses
(warehouse_code, warehouse_name, city, state, manager_name)
VALUES
('WH-CHN','Chennai Central Warehouse','Chennai','Tamil Nadu','Karthik Raja'),
('WH-BLR','Bangalore Distribution Hub','Bengaluru','Karnataka','Vinod Kumar'),
('WH-MUM','Mumbai Main Storage','Mumbai','Maharashtra','Ramesh Patel');

INSERT INTO warehouse_inventory
(warehouse_id, product_id, stock_quantity, reorder_level)
VALUES
(1,1,120,20),
(1,2,200,30),
(1,3,90,15),
(2,1,80,20),
(2,4,75,15),
(2,5,150,40),
(3,6,100,20),
(3,7,60,10),
(3,8,40,8);

INSERT INTO stock_transfers
(
 transfer_number,
 from_warehouse_id,
 to_warehouse_id,
 product_id,
 quantity,
 status,
 requested_by,
 approved_by,
 notes,
 completed_at
)
VALUES
(
 'TRF-1001',
 1,
 2,
 1,
 25,
 'completed',
 'Arjun Mehta',
 'Priya Sharma',
 'Urgent stock balancing',
 NOW()
),
(
 'TRF-1002',
 2,
 3,
 5,
 40,
 'in_transit',
 'Rahul Verma',
 'Priya Sharma',
 'Festival demand transfer',
 NULL
);
