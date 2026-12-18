-- Phase 9: Usage accounting & walled garden
-- Tracks per-connection data usage within a billing cycle and enforces package data quotas.

CREATE TABLE IF NOT EXISTS usage_accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  connection_id BIGINT UNSIGNED NOT NULL,
  cycle_start DATE NOT NULL,
  cycle_end DATE NULL,
  bytes_in BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bytes_out BIGINT UNSIGNED NOT NULL DEFAULT 0,
  quota_mb BIGINT UNSIGNED NULL,
  quota_exceeded TINYINT(1) NOT NULL DEFAULT 0,
  auto_suspended TINYINT(1) NOT NULL DEFAULT 0,
  last_reconciled_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usage_connection_cycle (connection_id, cycle_start),
  INDEX idx_usage_connection (connection_id),
  INDEX idx_usage_cycle (cycle_start, cycle_end),
  CONSTRAINT fk_usage_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usage_alerts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  connection_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  threshold_percent TINYINT UNSIGNED NOT NULL,
  sent_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_alerts_connection (connection_id),
  INDEX idx_alerts_customer (customer_id, sent_at),
  CONSTRAINT fk_alert_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE CASCADE,
  CONSTRAINT fk_alert_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings defaulted in Seeder: usage.auto_suspend, usage.alert_threshold_percent
