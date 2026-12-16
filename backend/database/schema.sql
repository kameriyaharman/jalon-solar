-- Jalon Solar Energy — database schema (MySQL 5.7+ / MariaDB 10.3+)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(80) PRIMARY KEY,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dealers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_name VARCHAR(150) NOT NULL,
  owner_name VARCHAR(120) NULL,
  place VARCHAR(150) NULL,
  city VARCHAR(100) NULL,
  pincode VARCHAR(10) NULL,
  whatsapp VARCHAR(15) NOT NULL,
  gstin VARCHAR(20) NULL,
  lang ENUM('hi','en') NOT NULL DEFAULT 'hi',
  expected_sale VARCHAR(40) NULL,
  shop_photo VARCHAR(255) NULL,
  gst_certificate VARCHAR(255) NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  show_in_locator TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('pending','active','blocked','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dealer_status (status),
  KEY idx_dealer_pin (pincode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('admin','verifier','dealer','installer','customer') NOT NULL DEFAULT 'customer',
  name VARCHAR(120) NULL,
  mobile VARCHAR(15) NULL,
  email VARCHAR(150) NULL,
  password_hash VARCHAR(255) NULL,
  google_id VARCHAR(64) NULL,
  dealer_id INT UNSIGNED NULL,
  city VARCHAR(100) NULL,
  pincode VARCHAR(10) NULL,
  lang ENUM('hi','en') NOT NULL DEFAULT 'hi',
  property_type VARCHAR(40) NULL,
  monthly_bill VARCHAR(40) NULL,
  battery_info VARCHAR(60) NULL,
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_mobile (mobile),
  UNIQUE KEY uq_user_email (email),
  KEY idx_user_role (role),
  KEY idx_user_dealer (dealer_id),
  CONSTRAINT fk_user_dealer FOREIGN KEY (dealer_id) REFERENCES dealers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(15) NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_la_mobile (mobile, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otps (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(15) NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_otp_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  device VARCHAR(120) NULL,
  last_used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token (token_hash),
  CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL,
  name_en VARCHAR(100) NOT NULL,
  name_hi VARCHAR(100) NOT NULL,
  subtitle_en VARCHAR(150) NULL,
  subtitle_hi VARCHAR(150) NULL,
  image VARCHAR(255) NULL,
  sort INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_cat_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  slug VARCHAR(120) NOT NULL,
  sub_group VARCHAR(40) NULL,
  name_en VARCHAR(160) NOT NULL,
  name_hi VARCHAR(160) NULL,
  model VARCHAR(80) NULL,
  item_type VARCHAR(80) NULL COMMENT 'Item name used on warranty card e.g. Hybrid Solar Inverter',
  capacity VARCHAR(40) NULL,
  volt VARCHAR(40) NULL,
  serial_prefix VARCHAR(20) NULL,
  warranty_months INT NOT NULL DEFAULT 12,
  price DECIMAL(12,2) NULL,
  mrp DECIMAL(12,2) NULL,
  dealer_price DECIMAL(12,2) NULL,
  price_on_request TINYINT(1) NOT NULL DEFAULT 0,
  unit VARCHAR(20) NULL,
  tagline_en VARCHAR(160) NULL,
  tagline_hi VARCHAR(160) NULL,
  description_en TEXT NULL,
  description_hi TEXT NULL,
  battery_type VARCHAR(60) NULL,
  best_for VARCHAR(80) NULL,
  specs JSON NULL,
  features JSON NULL,
  badge VARCHAR(40) NULL,
  image VARCHAR(255) NULL,
  gallery JSON NULL,
  hsn VARCHAR(12) NULL,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  stock INT NOT NULL DEFAULT 100,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_bestseller TINYINT(1) NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_prod_slug (slug),
  KEY idx_prod_cat (category_id),
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Serial master (factory). Imported from Excel / CSV.
CREATE TABLE IF NOT EXISTS serials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  serial_no VARCHAR(60) NOT NULL,
  product_id INT UNSIGNED NULL,
  item VARCHAR(120) NULL,
  capacity VARCHAR(40) NULL,
  volt VARCHAR(40) NULL,
  batch VARCHAR(60) NULL,
  dealer_id INT UNSIGNED NULL,
  invoice_no VARCHAR(60) NULL,
  sold_at DATE NULL,
  status ENUM('in_stock','sold','registered') NOT NULL DEFAULT 'in_stock',
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_serial (serial_no),
  KEY idx_serial_product (product_id),
  CONSTRAINT fk_serial_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  CONSTRAINT fk_serial_dealer FOREIGN KEY (dealer_id) REFERENCES dealers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invalid_reasons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  label_en VARCHAR(200) NOT NULL,
  label_hi VARCHAR(200) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_reason_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Warranty registrations (the core of the CRM)
CREATE TABLE IF NOT EXISTS warranty_registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wr_no VARCHAR(20) NOT NULL,
  source ENUM('installer','dealer','customer','admin') NOT NULL DEFAULT 'installer',
  lang ENUM('hi','en') NOT NULL DEFAULT 'hi',
  serial_id INT UNSIGNED NULL,
  serial_no VARCHAR(60) NOT NULL,
  product_id INT UNSIGNED NULL,
  item_name VARCHAR(160) NOT NULL,
  capacity VARCHAR(40) NULL,
  volt VARCHAR(40) NULL,
  warranty_months INT NOT NULL DEFAULT 12,
  dealer_id INT UNSIGNED NULL,
  dealer_name_place VARCHAR(200) NULL,
  dealer_pincode VARCHAR(10) NULL,
  dealer_whatsapp VARCHAR(15) NULL,
  installer_id INT UNSIGNED NULL,
  submitted_by INT UNSIGNED NULL,
  customer_user_id INT UNSIGNED NULL,
  customer_name VARCHAR(120) NOT NULL,
  customer_address VARCHAR(255) NULL,
  customer_pincode VARCHAR(10) NULL,
  customer_whatsapp VARCHAR(15) NOT NULL,
  purchase_date DATE NULL,
  bill_photo VARCHAR(255) NULL,
  chk_acdb TINYINT(1) NOT NULL DEFAULT 0,
  chk_dcdb TINYINT(1) NOT NULL DEFAULT 0,
  chk_protector TINYINT(1) NOT NULL DEFAULT 0,
  chk_dc_mcb TINYINT(1) NOT NULL DEFAULT 0,
  chk_earthing TINYINT(1) NOT NULL DEFAULT 0,
  video_path VARCHAR(255) NULL,
  video_original_name VARCHAR(200) NULL,
  video_duration_sec INT NULL,
  video_size BIGINT NULL,
  video_timestamps JSON NULL,
  sn_check ENUM('valid','duplicate','not_in_master') NOT NULL DEFAULT 'valid',
  status ENUM('draft','pending','verified','invalid') NOT NULL DEFAULT 'draft',
  is_resubmission TINYINT(1) NOT NULL DEFAULT 0,
  resubmit_count INT NOT NULL DEFAULT 0,
  resubmit_allowed TINYINT(1) NOT NULL DEFAULT 1,
  invalid_reason_code VARCHAR(40) NULL,
  invalid_reason_en VARCHAR(255) NULL,
  invalid_reason_hi VARCHAR(255) NULL,
  verified_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  warranty_start DATE NULL,
  warranty_end DATE NULL,
  card_token CHAR(32) NULL,
  submitted_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wr_no (wr_no),
  KEY idx_wr_serial (serial_no),
  KEY idx_wr_status (status),
  KEY idx_wr_dealer (dealer_id),
  KEY idx_wr_installer (installer_id),
  KEY idx_wr_customer_wa (customer_whatsapp),
  KEY idx_wr_submitted (submitted_at),
  CONSTRAINT fk_wr_serial FOREIGN KEY (serial_id) REFERENCES serials(id) ON DELETE SET NULL,
  CONSTRAINT fk_wr_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  CONSTRAINT fk_wr_dealer FOREIGN KEY (dealer_id) REFERENCES dealers(id) ON DELETE SET NULL,
  CONSTRAINT fk_wr_installer FOREIGN KEY (installer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Full history per serial / registration (factory → dealer → install → verify → WhatsApp)
CREATE TABLE IF NOT EXISTS warranty_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wr_id INT UNSIGNED NULL,
  serial_no VARCHAR(60) NOT NULL,
  event VARCHAR(40) NOT NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_we_serial (serial_no),
  KEY idx_we_wr (wr_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Resumable video uploads
CREATE TABLE IF NOT EXISTS uploads (
  id CHAR(32) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  original_name VARCHAR(200) NULL,
  mime VARCHAR(80) NULL,
  total_size BIGINT NOT NULL,
  received BIGINT NOT NULL DEFAULT 0,
  duration_sec INT NULL,
  status ENUM('uploading','complete','used') NOT NULL DEFAULT 'uploading',
  final_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_upload_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS whatsapp_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tkey VARCHAR(40) NOT NULL,
  lang ENUM('hi','en') NOT NULL,
  meta_template_name VARCHAR(100) NULL,
  body TEXT NOT NULL,
  UNIQUE KEY uq_tpl (tkey, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS whatsapp_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wr_id INT UNSIGNED NULL,
  to_number VARCHAR(15) NOT NULL,
  to_name VARCHAR(150) NULL,
  recipient_type ENUM('customer','dealer','installer','other') NOT NULL DEFAULT 'customer',
  tkey VARCHAR(40) NULL,
  lang VARCHAR(10) NULL,
  body TEXT NULL,
  media_url VARCHAR(255) NULL,
  status ENUM('queued','sent','delivered','read','failed','not_configured') NOT NULL DEFAULT 'queued',
  provider_msg_id VARCHAR(120) NULL,
  error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_wa_wr (wr_id),
  KEY idx_wa_msg (provider_msg_id),
  KEY idx_wa_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Store ----------
CREATE TABLE IF NOT EXISTS addresses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  label VARCHAR(30) NULL,
  name VARCHAR(120) NOT NULL,
  mobile VARCHAR(15) NULL,
  line VARCHAR(255) NOT NULL,
  city VARCHAR(100) NULL,
  pincode VARCHAR(10) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wishlist (
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  CONSTRAINT fk_wl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wl_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no VARCHAR(20) NOT NULL,
  invoice_no VARCHAR(30) NULL,
  user_id INT UNSIGNED NOT NULL,
  is_dealer_order TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('placed','packed','shipped','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'placed',
  payment_method ENUM('upi','card','netbanking','emi','cod','credit') NOT NULL DEFAULT 'cod',
  payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  payment_ref VARCHAR(100) NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  delivery_charge DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  gstin VARCHAR(20) NULL,
  ship_name VARCHAR(120) NULL,
  ship_mobile VARCHAR(15) NULL,
  ship_address VARCHAR(255) NULL,
  ship_pincode VARCHAR(10) NULL,
  awb VARCHAR(60) NULL,
  expected_delivery VARCHAR(40) NULL,
  installation_slot VARCHAR(60) NULL,
  notes VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_no (order_no),
  KEY idx_order_user (user_id),
  CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  name VARCHAR(160) NOT NULL,
  hsn VARCHAR(12) NULL,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  unit_price DECIMAL(12,2) NOT NULL,
  qty INT NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  status VARCHAR(30) NOT NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_oe_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Service ----------
CREATE TABLE IF NOT EXISTS complaints (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_no VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NULL,
  wr_id INT UNSIGNED NULL,
  name VARCHAR(120) NULL,
  mobile VARCHAR(15) NOT NULL,
  serial_no VARCHAR(60) NULL,
  product_name VARCHAR(160) NULL,
  problem VARCHAR(160) NOT NULL,
  error_code VARCHAR(20) NULL,
  details TEXT NULL,
  media JSON NULL,
  visit_slot VARCHAR(60) NULL,
  status ENUM('registered','remote_check','technician_assigned','resolved','closed') NOT NULL DEFAULT 'registered',
  technician_name VARCHAR(100) NULL,
  technician_mobile VARCHAR(15) NULL,
  visit_at DATETIME NULL,
  report_issue VARCHAR(255) NULL,
  report_action VARCHAR(255) NULL,
  report_parts VARCHAR(255) NULL,
  charge DECIMAL(10,2) NULL,
  under_warranty TINYINT(1) NULL,
  rating TINYINT NULL,
  feedback VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ticket (ticket_no),
  KEY idx_c_serial (serial_no),
  KEY idx_c_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS complaint_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  complaint_id INT UNSIGNED NOT NULL,
  status VARCHAR(30) NOT NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ce_c FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_surveys (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  mobile VARCHAR(15) NOT NULL,
  address VARCHAR(255) NULL,
  pincode VARCHAR(10) NULL,
  monthly_bill VARCHAR(40) NULL,
  roof_space VARCHAR(40) NULL,
  roof_type VARCHAR(60) NULL,
  need VARCHAR(80) NULL,
  load_watts INT NULL,
  preferred_slot VARCHAR(80) NULL,
  status ENUM('new','scheduled','done','quoted','cancelled') NOT NULL DEFAULT 'new',
  notes VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quotations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  qt_no VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NULL,
  survey_id INT UNSIGNED NULL,
  customer_name VARCHAR(120) NOT NULL,
  mobile VARCHAR(15) NULL,
  items JSON NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  valid_until DATE NULL,
  status ENUM('sent','accepted','discuss','expired') NOT NULL DEFAULT 'sent',
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_qt (qt_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Dealer business ----------
CREATE TABLE IF NOT EXISTS ledger_entries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dealer_id INT UNSIGNED NOT NULL,
  entry_date DATE NOT NULL,
  type ENUM('invoice','payment','credit_note','opening') NOT NULL,
  ref VARCHAR(60) NULL,
  amount DECIMAL(12,2) NOT NULL COMMENT 'positive = dealer owes, negative = paid/credit',
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ledger_dealer (dealer_id),
  CONSTRAINT fk_ledger_dealer FOREIGN KEY (dealer_id) REFERENCES dealers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schemes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  target_amount DECIMAL(12,2) NOT NULL,
  bonus_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stores (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  address VARCHAR(255) NOT NULL,
  pincode VARCHAR(10) NULL,
  phone VARCHAR(20) NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS downloads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title_en VARCHAR(150) NOT NULL,
  title_hi VARCHAR(150) NULL,
  subtitle VARCHAR(150) NULL,
  file VARCHAR(255) NULL,
  dealer_only TINYINT(1) NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  mobile VARCHAR(15) NOT NULL,
  role VARCHAR(30) NULL,
  message TEXT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'contact',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  body VARCHAR(255) NULL,
  link VARCHAR(100) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
