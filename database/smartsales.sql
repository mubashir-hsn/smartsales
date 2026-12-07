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

-- 3. 30 Products (Varied margins to demonstrate DSS margin & profit analytics)
INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `cost_price`, `selling_price`) VALUES
(1, 1, 'ProBook 15 Laptop', '15.6-inch business laptop, 16GB RAM, 512GB SSD', 620.00, 899.00),
(2, 1, 'UltraView 27" 4K Monitor', 'IPS UHD display with USB-C power delivery', 260.00, 399.00),
(3, 1, 'TabSlate Pro 11"', 'Lightweight business tablet with stylus support', 310.00, 449.00),
(4, 1, 'WorkStation Mini PC', 'Compact desktop tower for office deployments', 410.00, 579.00),
(5, 1, 'LaserJet Pro Printer', 'High-speed monochrome duplex office printer', 195.00, 225.00),
(6, 2, 'A4 Premium Copy Paper (Case)', '5000 sheets 80gsm bright white paper', 28.00, 42.00),
(7, 2, 'Executive Gel Pen Pack (24)', 'Smooth-flow black & blue business pens', 12.00, 24.00),
(8, 2, 'Hardcover Ledger Notebook', 'A4 ruled accounting & meeting notebook', 7.50, 16.00),
(9, 2, 'Toner Cartridge Black XL', 'High-yield laser toner for enterprise printers', 64.00, 72.00),
(10, 2, 'Desk Organizer Mesh Set', '6-piece steel mesh stationery organizer', 14.00, 29.00),
(11, 3, 'ErgoMesh Task Chair', 'Breathable lumbar-support office chair', 145.00, 249.00),
(12, 3, 'Motorized Standing Desk', 'Dual-motor height-adjustable 60" desk', 290.00, 469.00),
(13, 3, 'Executive Leather Chair', 'High-back padded conference & executive chair', 210.00, 349.00),
(14, 3, 'Mobile 3-Drawer Pedestal', 'Lockable steel under-desk filing cabinet', 88.00, 145.00),
(15, 3, 'Acoustic Desk Divider', 'Sound-absorbing felt workstation panel', 45.00, 79.00),
(16, 4, 'Wi-Fi 6 Enterprise Router', 'Dual-band high-capacity business router', 110.00, 189.00),
(17, 4, '24-Port Gigabit Switch', 'Managed rackmount PoE+ network switch', 165.00, 269.00),
(18, 4, 'Mesh Access Point Pro', 'Ceiling-mounted business Wi-Fi access point', 82.00, 139.00),
(19, 4, 'Cat6 Ethernet Patch Pack (10)', '10ft shielded gigabit patch cables', 22.00, 39.00),
(20, 4, '5G Business Backup Modem', 'Failover LTE/5G cellular router', 140.00, 162.00),
(21, 5, 'Mechanical Wireless Keyboard', 'Tactile low-profile multi-device keyboard', 48.00, 89.00),
(22, 5, 'Ergonomic Vertical Mouse', 'Wireless precision mouse for wrist comfort', 24.00, 49.00),
(23, 5, '1080p Pro Conference Webcam', 'Auto-focus HD webcam with dual mics', 38.00, 75.00),
(24, 5, 'ANC Office Headset', 'Active noise-cancelling USB-C headset', 62.00, 119.00),
(25, 5, 'USB-C 11-in-1 Dock', 'Dual HDMI, Ethernet, and 100W PD hub', 42.00, 79.00),
(26, 6, 'CloudSuite Business (1 Yr)', 'Annual productivity & email license per seat', 45.00, 115.00),
(27, 6, 'Endpoint Security Pro (1 Yr)', 'Enterprise antivirus & EDR annual license', 22.00, 65.00),
(28, 6, 'PDF Editor Team License', 'Annual PDF creation & e-signature seat', 35.00, 89.00),
(29, 6, 'Cloud Backup 2TB Plan', 'Automated encrypted business backup plan', 50.00, 120.00),
(30, 6, 'ProjectTrack SaaS Seat', 'Annual team task & timeline tracking license', 30.00, 78.00);

-- 4. 5 Regions
INSERT INTO `regions` (`id`, `name`, `city`) VALUES
(1, 'Northeast', 'New York'),
(2, 'West Coast', 'San Francisco'),
(3, 'Midwest', 'Chicago'),
(4, 'South', 'Austin'),
(5, 'New England', 'Boston');

-- 5. 50 Customers distributed across the 5 Regions
INSERT INTO `customers` (`id`, `region_id`, `name`, `email`, `phone`, `address`) VALUES
(1, 1, 'Apex Financial Group', 'procurement@apexfin.com', '212-555-0101', '350 Park Ave, New York, NY'),
(2, 1, 'Hudson Media Labs', 'ops@hudsonmedia.io', '212-555-0102', '120 Broadway, New York, NY'),
(3, 1, 'Metro Logistics Corp', 'supply@metrolog.com', '212-555-0103', '45 Wall St, New York, NY'),
(4, 1, 'Empire Health Partners', 'it@empirehealth.org', '212-555-0104', '88 Lexington Ave, New York, NY'),
(5, 1, 'Gotham Legal LLP', 'admin@gothamlegal.com', '212-555-0105', '200 Vesey St, New York, NY'),
(6, 1, 'Beacon Retail Systems', 'buy@beaconretail.com', '212-555-0106', '55 Water St, New York, NY'),
(7, 1, 'Manhattan Design Co', 'studio@mdesign.com', '212-555-0107', '140 W 57th St, New York, NY'),
(8, 1, 'EastSide Ventures', 'team@eastsidevc.com', '212-555-0108', '750 3rd Ave, New York, NY'),
(9, 1, 'Liberty Cloud Tech', 'orders@libertycloud.com', '212-555-0109', '111 8th Ave, New York, NY'),
(10, 1, 'TriState Consulting', 'finance@tristate.com', '212-555-0110', '250 Greenwich St, New York, NY'),
(11, 1, 'Broadway Analytics', 'hello@broadwayai.com', '212-555-0111', '1540 Broadway, New York, NY'),
(12, 1, 'Skyline Architecture', 'office@skylinearch.com', '212-555-0112', '30 Rockefeller Plz, New York, NY'),

(13, 2, 'Pacific AI Solutions', 'it@pacificai.com', '415-555-0201', '500 Howard St, San Francisco, CA'),
(14, 2, 'Golden Gate BioTech', 'labs@ggbiotech.com', '415-555-0202', '185 Berry St, San Francisco, CA'),
(15, 2, 'BayArea FinTech', 'ops@bayfintech.com', '415-555-0203', '101 California St, San Francisco, CA'),
(16, 2, 'Redwood Software Inc', 'buy@redwoodsoft.com', '415-555-0204', '345 Spear St, San Francisco, CA'),
(17, 2, 'Sierra Cloud Systems', 'infra@sierracloud.io', '415-555-0205', '525 Market St, San Francisco, CA'),
(18, 2, 'FogCity Marketing', 'studio@fogcity.co', '415-555-0206', '221 Main St, San Francisco, CA'),
(19, 2, 'Presidio Security', 'sec@presidiosec.com', '415-555-0207', '1 Letterman Dr, San Francisco, CA'),
(20, 2, 'Marin Data Works', 'team@marindata.com', '415-555-0208', '400 Montgomery St, San Francisco, CA'),
(21, 2, 'Vanguard Robotics', 'parts@vanguardbot.com', '415-555-0209', '680 Folsom St, San Francisco, CA'),
(22, 2, 'Sequoia Digital', 'admin@sequoiadig.com', '415-555-0210', '795 Folsom St, San Francisco, CA'),
(23, 2, 'NobHill Ventures', 'ops@nobhillvc.com', '415-555-0211', '600 California St, San Francisco, CA'),

(24, 3, 'Lakefront Manufacturing', 'purchasing@lakefrontmfg.com', '312-555-0301', '233 S Wacker Dr, Chicago, IL'),
(25, 3, 'WindyCity Insurance', 'it@windyinsure.com', '312-555-0302', '155 N Wacker Dr, Chicago, IL'),
(26, 3, 'Midwest Freight Lines', 'fleet@mwfreight.com', '312-555-0303', '300 N LaSalle St, Chicago, IL'),
(27, 3, 'Dearborn Capital', 'admin@dearborncap.com', '312-555-0304', '1 N Dearborn St, Chicago, IL'),
(28, 3, 'Prairie AgriTech', 'ops@prairieag.com', '312-555-0305', '401 N Michigan Ave, Chicago, IL'),
(29, 3, 'Loop Healthcare', 'supply@loophealth.org', '312-555-0306', '225 W Wacker Dr, Chicago, IL'),
(30, 3, 'GreatLakes Retail', 'buy@greatlakes.com', '312-555-0307', '875 N Michigan Ave, Chicago, IL'),
(31, 3, 'Lincoln Park Legal', 'office@lplegal.com', '312-555-0308', '70 W Madison St, Chicago, IL'),
(32, 3, 'Heartland Supply Co', 'orders@heartlandsup.com', '312-555-0309', '500 W Monroe St, Chicago, IL'),
(33, 3, 'Chicago EdTech Group', 'it@chiedtech.edu', '312-555-0310', '200 E Randolph St, Chicago, IL'),

(34, 4, 'LoneStar Energy Tech', 'it@lonestartech.com', '512-555-0401', '600 Congress Ave, Austin, TX'),
(35, 4, 'SiliconHills Studio', 'ops@siliconhills.io', '512-555-0402', '301 W 2nd St, Austin, TX'),
(36, 4, 'Barton Creek Capital', 'admin@bartoncreek.com', '512-555-0403', '401 Congress Ave, Austin, TX'),
(37, 4, 'Austin MedDevices', 'supply@austinmed.com', '512-555-0404', '816 Congress Ave, Austin, TX'),
(38, 4, 'Travis Cloud Labs', 'team@traviscloud.com', '512-555-0405', '500 W 2nd St, Austin, TX'),
(39, 4, 'Bluebonnet Logistics', 'ops@bluebonnetlog.com', '512-555-0406', '100 Congress Ave, Austin, TX'),
(40, 4, 'RedRiver Software', 'buy@redriversoft.com', '512-555-0407', '701 Brazos St, Austin, TX'),
(41, 4, 'HillCountry Solar', 'office@hcsolar.com', '512-555-0408', '206 E 9th St, Austin, TX'),
(42, 4, 'Zilker Analytics', 'hello@zilkerai.com', '512-555-0409', '111 Congress Ave, Austin, TX'),

(43, 5, 'BeaconHill BioLabs', 'labs@beaconbio.com', '617-555-0501', '100 Federal St, Boston, MA'),
(44, 5, 'CharlesRiver Health', 'it@charleshealth.org', '617-555-0502', '200 Clarendon St, Boston, MA'),
(45, 5, 'HarborView Finance', 'ops@harborfin.com', '617-555-0503', '125 High St, Boston, MA'),
(46, 5, 'Cambridge Quantum', 'buy@cambridgeq.io', '617-555-0504', '1 Main St, Boston, MA'),
(47, 5, 'BackBay Consulting', 'team@backbaycon.com', '617-555-0505', '800 Boylston St, Boston, MA'),
(48, 5, 'Commonwealth Ed', 'supply@commoned.edu', '617-555-0506', '50 Milk St, Boston, MA'),
(49, 5, 'Fenway Media Group', 'studio@fenwaymedia.com', '617-555-0507', '60 State St, Boston, MA'),
(50, 5, 'NewEngland Robotics', 'parts@nerobotics.com', '617-555-0508', '28 State St, Boston, MA');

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
    -- Skew customer selection slightly so Northeast & West Coast have higher volume
    -- and New England has lower volume (for realistic DSS regional insights)
    IF (i % 10) IN (1, 2, 3) THEN
      SET v_cust_id = 1 + (i % 12);          -- Northeast (1..12)
    ELSEIF (i % 10) IN (4, 5, 6) THEN
      SET v_cust_id = 13 + (i % 11);         -- West Coast (13..23)
    ELSEIF (i % 10) IN (7, 8) THEN
      SET v_cust_id = 24 + (i % 10);         -- Midwest (24..33)
    ELSEIF (i % 10) = 9 THEN
      SET v_cust_id = 34 + (i % 9);          -- South (34..42)
    ELSE
      SET v_cust_id = 43 + (i % 8);          -- New England (43..50)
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
