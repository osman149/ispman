-- Phase 10: MikroTik Direct API Integration
-- Direct PHP-to-MikroTik API-SSL management (no Network Agent)

-- Router interfaces for traffic monitoring
CREATE TABLE IF NOT EXISTS router_interfaces (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  type VARCHAR(30) NULL,
  running TINYINT(1) NOT NULL DEFAULT 0,
  disabled TINYINT(1) NOT NULL DEFAULT 0,
  rx_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tx_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  rx_packets BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tx_packets BIGINT UNSIGNED NOT NULL DEFAULT 0,
  rx_drops BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tx_drops BIGINT UNSIGNED NOT NULL DEFAULT 0,
  link_downs BIGINT UNSIGNED NOT NULL DEFAULT 0,
  last_seen_mac VARCHAR(17) NULL,
  comment VARCHAR(255) NULL,
  recorded_at DATETIME NOT NULL,
  INDEX idx_iface_router (router_id, recorded_at),
  CONSTRAINT fk_iface_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PPP / Hotspot profile templates synced to routers
CREATE TABLE IF NOT EXISTS network_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  package_id INT UNSIGNED NULL,
  router_id INT UNSIGNED NULL,
  name VARCHAR(80) NOT NULL,
  auth_type ENUM('pppoe','hotspot','both') NOT NULL DEFAULT 'pppoe',
  rate_limit_rx BIGINT UNSIGNED NULL COMMENT 'kbps download',
  rate_limit_tx BIGINT UNSIGNED NULL COMMENT 'kbps upload',
  rate_limit_rx_burst BIGINT UNSIGNED NULL,
  rate_limit_tx_burst BIGINT UNSIGNED NULL,
  uptime_limit_seconds INT UNSIGNED NULL,
  data_limit_mb BIGINT UNSIGNED NULL,
  local_address VARCHAR(45) NULL,
  remote_address VARCHAR(45) NULL,
  use_mppe TINYINT(1) NOT NULL DEFAULT 0,
  only_one TINYINT(1) NOT NULL DEFAULT 0,
  comment VARCHAR(255) NULL,
  synced_at DATETIME NULL,
  sync_error VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_profile_router_name (router_id, name, auth_type),
  INDEX idx_profile_package (package_id),
  INDEX idx_profile_router (router_id),
  CONSTRAINT fk_profile_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL,
  CONSTRAINT fk_profile_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Synced subscriber sessions from routers (two-way reconciliation)
CREATE TABLE IF NOT EXISTS network_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  username VARCHAR(80) NOT NULL,
  auth_type ENUM('pppoe','hotspot') NOT NULL,
  service VARCHAR(30) NULL,
  caller_id VARCHAR(17) NULL,
  ip_address VARCHAR(45) NULL,
  mac_address VARCHAR(17) NULL,
  uptime_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bytes_in BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bytes_out BIGINT UNSIGNED NOT NULL DEFAULT 0,
  encoding VARCHAR(30) NULL,
  realm VARCHAR(80) NULL,
  session_id VARCHAR(64) NULL,
  synced_at DATETIME NOT NULL,
  INDEX idx_net_session_router (router_id, synced_at),
  INDEX idx_net_session_conn (connection_id),
  INDEX idx_net_session_user (username),
  CONSTRAINT fk_nsess_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE,
  CONSTRAINT fk_nsess_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reconciliation reports (application vs router state)
CREATE TABLE IF NOT EXISTS network_reconciliation_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  check_type ENUM('missing_on_router','extra_on_router','profile_mismatch','state_mismatch','duplicate_username','router_assignment_mismatch') NOT NULL,
  username VARCHAR(80) NULL,
  connection_id BIGINT UNSIGNED NULL,
  app_value TEXT NULL,
  router_value TEXT NULL,
  severity ENUM('info','warning','critical') NOT NULL DEFAULT 'warning',
  reviewed TINYINT(1) NOT NULL DEFAULT 0,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_recon_router (router_id, created_at),
  INDEX idx_recon_reviewed (reviewed),
  CONSTRAINT fk_recon_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE,
  CONSTRAINT fk_recon_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sync operation history for audit and debugging
CREATE TABLE IF NOT EXISTS network_sync_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  operation ENUM('provision','update_rate','suspend','reactivate','remove','disconnect_session','sync_profiles','health_check','collect_sessions','test_connection') NOT NULL,
  payload TEXT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  error_message VARCHAR(1000) NULL,
  router_response TEXT NULL,
  executed_by BIGINT UNSIGNED NULL,
  executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sync_router (router_id, executed_at),
  INDEX idx_sync_conn (connection_id),
  CONSTRAINT fk_sync_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE,
  CONSTRAINT fk_sync_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extend routers table with direct-API fields
ALTER TABLE routers ADD COLUMN api_timeout SMALLINT UNSIGNED NOT NULL DEFAULT 10 AFTER api_port;
ALTER TABLE routers ADD COLUMN command_timeout SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER api_timeout;
ALTER TABLE routers ADD COLUMN certificate_fingerprint VARCHAR(128) NULL AFTER command_timeout;
ALTER TABLE routers ADD COLUMN direct_api_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER certificate_fingerprint;
ALTER TABLE routers ADD COLUMN last_direct_sync_at DATETIME NULL AFTER last_seen_at;
ALTER TABLE routers ADD COLUMN direct_api_error VARCHAR(500) NULL AFTER last_direct_sync_at;

-- Extend network_jobs with idempotency and direct-api support (if columns missing)
-- idempotency_key already exists in 003_network.sql; ensure spec_hash exists
SET @spec_hash_exists := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'network_jobs' AND column_name = 'spec_hash'
);
SET @sql = IF(@spec_hash_exists = 0,
  'ALTER TABLE network_jobs ADD COLUMN spec_hash CHAR(64) NULL AFTER idempotency_key, ADD INDEX idx_jobs_spec (spec_hash)',
  'SELECT "spec_hash column exists" AS msg');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Extend connections with MikroTik-specific fields
ALTER TABLE connections ADD COLUMN mikrotik_profile VARCHAR(80) NULL AFTER provision_state;
ALTER TABLE connections ADD COLUMN direct_api_last_error VARCHAR(500) NULL AFTER mikrotik_profile;
ALTER TABLE connections ADD COLUMN direct_api_synced_at DATETIME NULL AFTER direct_api_last_error;
