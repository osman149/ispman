CREATE TABLE IF NOT EXISTS areas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  name_bn VARCHAR(100) NULL,
  district VARCHAR(80) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_area_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS packages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  auth_type ENUM('pppoe','hotspot') NOT NULL DEFAULT 'pppoe',
  download_kbps INT UNSIGNED NOT NULL,
  upload_kbps INT UNSIGNED NOT NULL,
  burst_download_kbps INT UNSIGNED NULL,
  burst_upload_kbps INT UNSIGNED NULL,
  burst_threshold_percent TINYINT UNSIGNED NULL,
  burst_time_seconds SMALLINT UNSIGNED NULL,
  price DECIMAL(12,2) NOT NULL,
  reseller_price DECIMAL(12,2) NULL,
  validity_days SMALLINT UNSIGNED NULL,
  data_quota_mb BIGINT UNSIGNED NULL,
  session_timeout_minutes INT UNSIGNED NULL,
  shared_users TINYINT UNSIGNED NOT NULL DEFAULT 1,
  mikrotik_profile VARCHAR(80) NOT NULL,
  address_pool VARCHAR(80) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_pkg_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_code VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  father_name VARCHAR(150) NULL,
  phone VARCHAR(20) NOT NULL,
  alt_phone VARCHAR(20) NULL,
  email VARCHAR(150) NULL,
  nid_number VARCHAR(30) NULL,
  address VARCHAR(500) NOT NULL,
  area_id INT UNSIGNED NULL,
  reseller_id BIGINT UNSIGNED NULL,
  status ENUM('prospect','pending_install','active','suspended','disconnected') NOT NULL DEFAULT 'pending_install',
  billing_mode ENUM('fixed_monthly','calendar','anniversary') NOT NULL DEFAULT 'calendar',
  billing_day TINYINT UNSIGNED NULL,
  anniversary_date DATE NULL,
  grace_days TINYINT UNSIGNED NOT NULL DEFAULT 5,
  auto_suspend TINYINT(1) NOT NULL DEFAULT 1,
  portal_password_hash VARCHAR(255) NULL,
  registered_at DATE NOT NULL,
  notes TEXT NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  INDEX idx_cust_phone (phone),
  INDEX idx_cust_status (status, deleted_at),
  INDEX idx_cust_area (area_id),
  INDEX idx_cust_reseller (reseller_id),
  CONSTRAINT fk_cust_area FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE SET NULL,
  CONSTRAINT fk_cust_reseller FOREIGN KEY (reseller_id) REFERENCES resellers(id) ON DELETE SET NULL,
  CONSTRAINT fk_cust_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_documents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  doc_type ENUM('nid','photo','agreement','other') NOT NULL DEFAULT 'other',
  file_name VARCHAR(190) NOT NULL,
  stored_path VARCHAR(255) NOT NULL,
  mime_type VARCHAR(80) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  uploaded_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_doc_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
