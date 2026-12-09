-- ============================================================================
-- SmartSales: Sales Analytics & Decision Support System (DSS)
-- Complete MySQL Schema & Realistic Sample Data
-- Import via phpMyAdmin (http://localhost/phpmyadmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `smartsales`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smartsales`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `recommendations`;
DROP TABLE IF EXISTS `sale_items`;
DROP TABLE IF EXISTS `sales`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `regions`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'manager') NOT NULL DEFAULT 'manager',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Categories Table
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Products Table
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `cost_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `selling_price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Regions Table
-- ----------------------------------------------------------------------------
CREATE TABLE `regions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_regions_name_city` (`name`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Customers Table
-- ----------------------------------------------------------------------------
CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `region_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NULL,
  `phone` VARCHAR(30) NULL,
  `address` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_region` (`region_id`),
  CONSTRAINT `fk_customers_region`
    FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Sales Table
-- ----------------------------------------------------------------------------
CREATE TABLE `sales` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `sale_date` DATE NOT NULL,
  `total_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_profit` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `status` ENUM('completed', 'cancelled') NOT NULL DEFAULT 'completed',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sales_date_status` (`sale_date`, `status`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_user` (`user_id`),
  CONSTRAINT `fk_sales_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_sales_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Sale Items Table (Snapshots cost & selling price at time of transaction)
-- ----------------------------------------------------------------------------
CREATE TABLE `sale_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `cost_price` DECIMAL(10, 2) NOT NULL,
  `selling_price` DECIMAL(10, 2) NOT NULL,
  `subtotal` DECIMAL(12, 2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sale_items_sale` (`sale_id`),
  KEY `idx_sale_items_product` (`product_id`),
  CONSTRAINT `fk_sale_items_sale`
    FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sale_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Recommendations Table (DSS Engine Output)
-- ----------------------------------------------------------------------------
CREATE TABLE `recommendations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'medium',
  `rule_key` VARCHAR(80) NOT NULL,
  `generated_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_recommendations_priority` (`priority`, `generated_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE DATA
-- ============================================================================

-- 1. Demo Users (passwords hashed automatically with PHP password_hash on first login)
--    Admin:   admin@smartsales.com   / Admin@123
--    Manager: manager@smartsales.com / Manager@123
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `is_active`) VALUES
(1, 'Hassan (Admin)', 'admin@smartsales.com', 'PENDING_HASH', 'admin', 1),
(2, 'Sarah (Manager)', 'manager@smartsales.com', 'PENDING_HASH', 'manager', 1);

-- 2. 6 Product Categories
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Electronics', 'Laptops, monitors, tablets, and core computing hardware'),
(2, 'Office Supplies', 'Everyday stationery, printing paper, and desk essentials'),
(3, 'Furniture', 'Ergonomic chairs, standing desks, and office workstations'),
(4, 'Networking', 'Routers, switches, access points, and connectivity gear'),
(5, 'Accessories', 'Keyboards, mice, webcams, headsets, and docking stations'),
(6, 'Software & Licenses', 'Productivity suites, security licenses, and cloud subscriptions');

-- 3. 30 Products (Prices in PKR; varied margins to demonstrate DSS margin & profit analytics)
INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `cost_price`, `selling_price`) VALUES
(1, 1, 'ProBook 15 Laptop', '15.6-inch business laptop, 16GB RAM, 512GB SSD', 175000.00, 245000.00),
(2, 1, 'UltraView 27" 4K Monitor', 'IPS UHD display with USB-C power delivery', 72000.00, 110000.00),
(3, 1, 'TabSlate Pro 11"', 'Lightweight business tablet with stylus support', 85000.00, 124000.00),
(4, 1, 'WorkStation Mini PC', 'Compact desktop tower for office deployments', 115000.00, 162000.00),
(5, 1, 'LaserJet Pro Printer', 'High-speed monochrome duplex office printer', 54000.00, 62000.00),
(6, 2, 'A4 Premium Copy Paper (Case)', '5000 sheets 80gsm bright white paper', 7800.00, 11500.00),
(7, 2, 'Executive Gel Pen Pack (24)', 'Smooth-flow black & blue business pens', 3200.00, 6500.00),
(8, 2, 'Hardcover Ledger Notebook', 'A4 ruled accounting & meeting notebook', 1800.00, 3900.00),
(9, 2, 'Toner Cartridge Black XL', 'High-yield laser toner for enterprise printers', 17500.00, 19800.00),
(10, 2, 'Desk Organizer Mesh Set', '6-piece steel mesh stationery organizer', 3800.00, 7900.00),
(11, 3, 'ErgoMesh Task Chair', 'Breathable lumbar-support office chair', 38000.00, 65000.00),
(12, 3, 'Motorized Standing Desk', 'Dual-motor height-adjustable 60" desk', 78000.00, 125000.00),
(13, 3, 'Executive Leather Chair', 'High-back padded conference & executive chair', 58000.00, 95000.00),
(14, 3, 'Mobile 3-Drawer Pedestal', 'Lockable steel under-desk filing cabinet', 24000.00, 39500.00),
(15, 3, 'Acoustic Desk Divider', 'Sound-absorbing felt workstation panel', 12500.00, 22000.00),
(16, 4, 'Wi-Fi 6 Enterprise Router', 'Dual-band high-capacity business router', 30000.00, 52000.00),
(17, 4, '24-Port Gigabit Switch', 'Managed rackmount PoE+ network switch', 46000.00, 75000.00),
(18, 4, 'Mesh Access Point Pro', 'Ceiling-mounted business Wi-Fi access point', 22500.00, 38500.00),
(19, 4, 'Cat6 Ethernet Patch Pack (10)', '10ft shielded gigabit patch cables', 6000.00, 10800.00),
(20, 4, '5G Business Backup Modem', 'Failover LTE/5G cellular router', 39000.00, 45000.00),
(21, 5, 'Mechanical Wireless Keyboard', 'Tactile low-profile multi-device keyboard', 13500.00, 24500.00),
(22, 5, 'Ergonomic Vertical Mouse', 'Wireless precision mouse for wrist comfort', 6500.00, 13500.00),
(23, 5, '1080p Pro Conference Webcam', 'Auto-focus HD webcam with dual mics', 10500.00, 20500.00),
(24, 5, 'ANC Office Headset', 'Active noise-cancelling USB-C headset', 17000.00, 32500.00),
(25, 5, 'USB-C 11-in-1 Dock', 'Dual HDMI, Ethernet, and 100W PD hub', 11500.00, 21500.00),
(26, 6, 'CloudSuite Business (1 Yr)', 'Annual productivity & email license per seat', 12500.00, 32000.00),
(27, 6, 'Endpoint Security Pro (1 Yr)', 'Enterprise antivirus & EDR annual license', 6000.00, 18000.00),
(28, 6, 'PDF Editor Team License', 'Annual PDF creation & e-signature seat', 9500.00, 24500.00),
(29, 6, 'Cloud Backup 2TB Plan', 'Automated encrypted business backup plan', 14000.00, 33500.00),
(30, 6, 'ProjectTrack SaaS Seat', 'Annual team task & timeline tracking license', 8500.00, 21500.00);

-- 4. 5 Regions (Pakistan)
INSERT INTO `regions` (`id`, `name`, `city`) VALUES
(1, 'Sindh', 'Karachi'),
(2, 'Central Punjab', 'Lahore'),
(3, 'Islamabad Capital', 'Islamabad'),
(4, 'Northern Punjab', 'Rawalpindi'),
(5, 'Khyber Pakhtunkhwa', 'Peshawar');

-- 5. 50 Customers distributed across the 5 Pakistani Regions
INSERT INTO `customers` (`id`, `region_id`, `name`, `email`, `phone`, `address`) VALUES
(1, 1, 'Habib Corporate Systems', 'procurement@habibcorp.pk', '021-35680101', 'I.I. Chundrigar Road, Karachi'),
(2, 1, 'Indus Media Labs', 'ops@indusmedia.pk', '021-34530102', 'Shahrah-e-Faisal, Block 6 PECHS, Karachi'),
(3, 1, 'PortQasim Logistics Ltd', 'supply@portqasimlog.pk', '021-35870103', 'Clifton Block 5, Karachi'),
(4, 1, 'Aga Care Health Partners', 'it@agacarehealth.pk', '021-35300104', 'DHA Phase 6, Bukhari Commercial, Karachi'),
(5, 1, 'Karachi Legal Associates', 'admin@khilegal.pk', '021-32630105', 'Saddar, Abdullah Haroon Road, Karachi'),
(6, 1, 'Sindh Retail Solutions', 'buy@sindhretail.pk', '021-34980106', 'Gulshan-e-Iqbal Block 13-D, Karachi'),
(7, 1, 'Clifton Design Studio', 'studio@cliftondesign.pk', '021-35830107', 'Khayaban-e-Ittehad, DHA Phase 2, Karachi'),
(8, 1, 'Crescent Ventures Pvt', 'team@crescentvc.pk', '021-35060108', 'Korangi Industrial Area Sector 15, Karachi'),
(9, 1, 'K-Cloud Technologies', 'orders@kcloudtech.pk', '021-34310109', 'Bahadurabad Char Minar Chowrangi, Karachi'),
(10, 1, 'Jinnah Financial Advisory', 'finance@jinnahfin.pk', '021-35650110', 'M.T. Khan Road, Karachi'),
(11, 1, 'Karachi Data Analytics', 'hello@khidata.pk', '021-36640111', 'North Nazimabad Block H, Karachi'),
(12, 1, 'SeaView Architecture', 'office@seaviewarch.pk', '021-35840112', 'SeaView Avenue, DHA Phase 5, Karachi'),

(13, 2, 'Lahore AI Solutions', 'it@lahoreai.pk', '042-35750201', 'MM Alam Road, Gulberg III, Lahore'),
(14, 2, 'Ravi BioTech Labs', 'labs@ravibiotech.pk', '042-35860202', 'Main Boulevard, Gulberg II, Lahore'),
(15, 2, 'Punjab FinTech Group', 'ops@punjabfintech.pk', '042-35710203', 'Liberty Market Roundabout, Lahore'),
(16, 2, 'Arfa Software House', 'buy@arfasoft.pk', '042-35970204', 'Ferozepur Road, Model Town, Lahore'),
(17, 2, 'Badshahi Cloud Systems', 'infra@badshahicloud.pk', '042-37180205', 'DHA Phase 5, Commercial Broadway, Lahore'),
(18, 2, 'Zaytoon Digital Agency', 'studio@zaytoondigital.pk', '042-35310206', 'Johar Town Block G-1, Lahore'),
(19, 2, 'Fortress Cyber Security', 'sec@fortresssec.pk', '042-36620207', 'Cantt, Aziz Bhatti Road, Lahore'),
(20, 2, 'Chenab Data Works', 'team@chenabdata.pk', '042-37580208', 'Jail Road, Shadman, Lahore'),
(21, 2, 'PakRobotics Engineering', 'parts@pakrobotics.pk', '042-35150209', 'Quaid-e-Azam Industrial Estate, Kot Lakhpat, Lahore'),
(22, 2, 'Shalimar Digital Media', 'admin@shalimardig.pk', '042-36360210', 'Mall Road, Charing Cross, Lahore'),
(23, 2, 'CanalView Ventures', 'ops@canalviewvc.pk', '042-35420211', 'Bahria Town Sector C, Lahore'),

(24, 3, 'Margalla Manufacturing', 'purchasing@margallamfg.pk', '051-4430301', 'Sector I-9/3 Industrial Area, Islamabad'),
(25, 3, 'Capital Assurance Group', 'it@capitalinsure.pk', '051-2800302', 'Jinnah Avenue, Blue Area, Islamabad'),
(26, 3, 'SilkRoute Freight Lines', 'fleet@silkroutefreight.pk', '051-2270303', 'Sector G-9 Markaz, Islamabad'),
(27, 3, 'Potohar Capital Partners', 'admin@potoharcap.pk', '051-2650304', 'Super Market, F-6 Markaz, Islamabad'),
(28, 3, 'GreenPak AgriTech', 'ops@greenpakag.pk', '051-2250305', 'Sector F-10 Markaz, Islamabad'),
(29, 3, 'Shifa Care Diagnostics', 'supply@shifadiag.pk', '051-8460306', 'Sector H-8/4, Islamabad'),
(30, 3, 'Centaurus Retail Hub', 'buy@centaurusretail.pk', '051-2700307', 'Jinnah Avenue, F-8, Islamabad'),
(31, 3, 'Islamabad Law Chambers', 'office@isblaw.pk', '051-2820308', 'F-7 Markaz, Jinnah Super, Islamabad'),
(32, 3, 'Federal Supply Co', 'orders@federalsup.pk', '051-4440309', 'Sector I-10/3, Islamabad'),
(33, 3, 'PakEdTech Foundation', 'it@pakedtech.edu.pk', '051-9260310', 'Sector H-9/1, Islamabad'),

(34, 4, 'Soan Energy Tech', 'it@soanenergy.pk', '051-5560401', 'The Mall, Saddar, Rawalpindi'),
(35, 4, 'Rawal Creative Studio', 'ops@rawalstudio.pk', '051-5700402', 'Chaklala Scheme III, Rawalpindi'),
(36, 4, 'Bahria Capital Group', 'admin@bahriacap.pk', '051-5730403', 'Bahria Town Phase 7, Rawalpindi'),
(37, 4, 'Pindi MedDevices', 'supply@pindimed.pk', '051-4840404', 'Murree Road, Shamsabad, Rawalpindi'),
(38, 4, 'Saddar Cloud Labs', 'team@saddarcloud.pk', '051-5510405', 'Bank Road, Saddar, Rawalpindi'),
(39, 4, 'GT Road Logistics', 'ops@gtroadlog.pk', '051-4920406', 'Peshawar Road, Westridge, Rawalpindi'),
(40, 4, 'KhyberSoft Systems', 'buy@khybersoft.pk', '051-4420407', 'Satellite Town Commercial Market, Rawalpindi'),
(41, 4, 'Potohar Solar Solutions', 'office@potoharsolar.pk', '051-5150408', 'Gulraiz Housing Scheme, Rawalpindi'),
(42, 4, 'Ayub Park Analytics', 'hello@ayubai.pk', '051-5480409', 'Adiala Road, Rawalpindi'),

(43, 5, 'Khyber BioLabs', 'labs@khyberbio.pk', '091-5840501', 'University Road, Peshawar'),
(44, 5, 'Peshawar Health Trust', 'it@peshawarhealth.pk', '091-5810502', 'Hayatabad Phase 5, Peshawar'),
(45, 5, 'Frontier Finance Corp', 'ops@frontierfin.pk', '091-5270503', 'Saddar Road, Peshawar Cantt'),
(46, 5, 'Sarhad Tech Solutions', 'buy@sarhadtech.pk', '091-5700504', 'Abdara Road, University Town, Peshawar'),
(47, 5, 'Gandhara Consulting', 'team@gandharacon.pk', '091-5850505', 'Hayatabad Phase 2, Peshawar'),
(48, 5, 'Abasin EdTech Group', 'supply@abasined.edu.pk', '091-5610506', 'Jamrud Road, Peshawar'),
(49, 5, 'BalaHisar Media Group', 'studio@balahisarmedia.pk', '091-2560507', 'Grand Trunk Road, Peshawar'),
(50, 5, 'NorthWest Robotics', 'parts@nwrobotics.pk', '091-5890508', 'Hayatabad Industrial Estate, Peshawar');

-- ============================================================================
-- 6. Seed 240 Realistic Sales Transactions + Line Items across the last 8 months
-- ============================================================================
DELIMITER $$

CREATE PROCEDURE `seed_smartsales_data`()
BEGIN
  DECLARE i INT DEFAULT 1;
  DECLARE v_sale_id INT;
  DECLARE v_cust_id INT;
  DECLARE v_user_id INT;
  DECLARE v_days_ago INT;
  DECLARE v_sale_date DATE;
  DECLARE v_status VARCHAR(20);
  DECLARE v_items_count INT;
  DECLARE j INT;
  DECLARE v_prod_id INT;
  DECLARE v_qty INT;
  DECLARE v_cost DECIMAL(10,2);
  DECLARE v_sell DECIMAL(10,2);
  DECLARE v_sub DECIMAL(12,2);
  DECLARE v_total_amt DECIMAL(12,2);
  DECLARE v_total_cost DECIMAL(12,2);

  WHILE i <= 240 DO
    -- Skew customer selection slightly so Sindh (Karachi) & Central Punjab (Lahore) have higher volume
    -- and Khyber Pakhtunkhwa (Peshawar) has lower volume (for realistic DSS regional insights)
    IF (i % 10) IN (1, 2, 3) THEN
      SET v_cust_id = 1 + (i % 12);          -- Sindh / Karachi (1..12)
    ELSEIF (i % 10) IN (4, 5, 6) THEN
      SET v_cust_id = 13 + (i % 11);         -- Central Punjab / Lahore (13..23)
    ELSEIF (i % 10) IN (7, 8) THEN
      SET v_cust_id = 24 + (i % 10);         -- Islamabad Capital (24..33)
    ELSEIF (i % 10) = 9 THEN
      SET v_cust_id = 34 + (i % 9);          -- Northern Punjab / Rawalpindi (34..42)
    ELSE
      SET v_cust_id = 43 + (i % 8);          -- Khyber Pakhtunkhwa / Peshawar (43..50)
    END IF;

    SET v_user_id = IF(i % 4 = 0, 2, 1);

    -- Distribute dates across the last 240 days with higher density in recent months
    SET v_days_ago = FLOOR(POW(RAND(), 1.35) * 235);
    SET v_sale_date = DATE_SUB(CURDATE(), INTERVAL v_days_ago DAY);

    -- ~5% cancelled orders to test exclusion from completed analytics
    SET v_status = IF(i % 20 = 0, 'cancelled', 'completed');

    INSERT INTO `sales` (`customer_id`, `user_id`, `sale_date`, `total_amount`, `total_cost`, `total_profit`, `status`)
    VALUES (v_cust_id, v_user_id, v_sale_date, 0.00, 0.00, 0.00, v_status);

    SET v_sale_id = LAST_INSERT_ID();
    SET v_items_count = 1 + (i % 3); -- 1 to 3 items per order
    SET v_total_amt = 0.00;
    SET v_total_cost = 0.00;
    SET j = 1;

    WHILE j <= v_items_count DO
      -- Pick products; bias toward popular items (1,2,11,12,21,26) and keep some low-volume
      IF j = 1 AND (i % 3 = 0) THEN
        SET v_prod_id = ELT(1 + (i % 6), 1, 2, 11, 12, 21, 26);
      ELSE
        SET v_prod_id = 1 + ((i * 7 + j * 3) % 30);
      END IF;

      -- Recent 30 days: simulate higher demand for Electronics & Software, lower for Printers (5) & Toner (9)
      IF v_days_ago <= 30 AND v_prod_id IN (5, 9) THEN
        SET v_prod_id = 26;
      END IF;

      SET v_qty = 1 + ((i + j) % 4);

      SELECT `cost_price`, `selling_price`
        INTO v_cost, v_sell
        FROM `products`
       WHERE `id` = v_prod_id;

      SET v_sub = ROUND(v_qty * v_sell, 2);

      INSERT INTO `sale_items` (`sale_id`, `product_id`, `quantity`, `cost_price`, `selling_price`, `subtotal`)
      VALUES (v_sale_id, v_prod_id, v_qty, v_cost, v_sell, v_sub);

      SET v_total_amt = v_total_amt + v_sub;
      SET v_total_cost = v_total_cost + ROUND(v_qty * v_cost, 2);
      SET j = j + 1;
    END WHILE;

    UPDATE `sales`
       SET `total_amount` = v_total_amt,
           `total_cost`   = v_total_cost,
           `total_profit` = ROUND(v_total_amt - v_total_cost, 2)
     WHERE `id` = v_sale_id;

    SET i = i + 1;
  END WHILE;
END$$

DELIMITER ;

CALL `seed_smartsales_data`();
DROP PROCEDURE `seed_smartsales_data`;
