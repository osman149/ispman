CREATE TABLE IF NOT EXISTS agents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  token_prefix CHAR(8) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  allowed_ips VARCHAR(255) NULL,
  agent_version VARCHAR(20) NULL,
  last_seen_at DATETIME NULL,
  last_seen_ip VARCHAR(45) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_agent_prefix (token_prefix)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS routers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  agent_id INT UNSIGNED NULL,
  lan_host VARCHAR(120) NOT NULL,
  api_port SMALLINT UNSIGNED NOT NULL DEFAULT 8728,
  api_ssl TINYINT(1) NOT NULL DEFAULT 0,
  ros_version ENUM('6','7','unknown') NOT NULL DEFAULT 'unknown',
  credential_mode ENUM('agent_local','stored_encrypted') NOT NULL DEFAULT 'agent_local',
  api_username VARCHAR(80) NULL,
  api_password_enc TEXT NULL,
  location VARCHAR(150) NULL,
  supports_pppoe TINYINT(1) NOT NULL DEFAULT 1,
  supports_hotspot TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('unknown','online','offline','degraded') NOT NULL DEFAULT 'unknown',
  integration_tested_at DATETIME NULL,
  auto_ops_enabled TINYINT(1) NOT NULL DEFAULT 0,
  last_seen_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_router_agent FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS router_health_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  cpu_load TINYINT UNSIGNED NULL,
  free_memory_mb INT UNSIGNED NULL,
  uptime_seconds BIGINT UNSIGNED NULL,
  active_pppoe INT UNSIGNED NULL,
  active_hotspot INT UNSIGNED NULL,
  temperature_c TINYINT NULL,
  reachable TINYINT(1) NOT NULL DEFAULT 1,
  recorded_at DATETIME NOT NULL,
  INDEX idx_health_router (router_id, recorded_at),
  CONSTRAINT fk_health_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS connections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  package_id INT UNSIGNED NOT NULL,
  router_id INT UNSIGNED NOT NULL,
  auth_type ENUM('pppoe','hotspot') NOT NULL DEFAULT 'pppoe',
  username VARCHAR(80) NOT NULL,
  password_enc TEXT NOT NULL,
  static_ip VARCHAR(45) NULL,
  mac_address VARCHAR(17) NULL,
  status ENUM('pending','active','suspended','disabled') NOT NULL DEFAULT 'pending',
  provision_state ENUM('pending','synced','failed','not_required') NOT NULL DEFAULT 'pending',
  last_synced_at DATETIME NULL,
  activated_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conn_router_user (router_id, username),
  INDEX idx_conn_customer (customer_id),
  INDEX idx_conn_package (package_id),
  CONSTRAINT fk_conn_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_conn_package FOREIGN KEY (package_id) REFERENCES packages(id),
  CONSTRAINT fk_conn_router FOREIGN KEY (router_id) REFERENCES routers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS installations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  technician_id BIGINT UNSIGNED NULL,
  scheduled_at DATETIME NULL,
  completed_at DATETIME NULL,
  status ENUM('scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  installation_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cable_meters SMALLINT UNSIGNED NULL,
  onu_serial VARCHAR(60) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_inst_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_inst_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE SET NULL,
  CONSTRAINT fk_inst_tech FOREIGN KEY (technician_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS network_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  job_type ENUM('test_connection','health_check','sync_profiles','provision','update_rate','suspend','reactivate','remove','disconnect_session','collect_sessions') NOT NULL,
  payload LONGTEXT NULL,
  status ENUM('queued','leased','succeeded','failed','cancelled','dead') NOT NULL DEFAULT 'queued',
  priority TINYINT UNSIGNED NOT NULL DEFAULT 5,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 5,
  lease_token CHAR(32) NULL,
  leased_by INT UNSIGNED NULL,
  leased_until DATETIME NULL,
  run_after DATETIME NOT NULL,
  result LONGTEXT NULL,
  last_error VARCHAR(500) NULL,
  idempotency_key CHAR(64) NULL UNIQUE,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  INDEX idx_jobs_poll (status, run_after, priority),
  INDEX idx_jobs_router (router_id, status),
  CONSTRAINT fk_job_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS active_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  username VARCHAR(80) NOT NULL,
  auth_type ENUM('pppoe','hotspot') NOT NULL,
  ip_address VARCHAR(45) NULL,
  mac_address VARCHAR(17) NULL,
  uptime_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bytes_in BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bytes_out BIGINT UNSIGNED NOT NULL DEFAULT 0,
  started_at DATETIME NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_session (router_id, username, auth_type),
  CONSTRAINT fk_sess_router FOREIGN KEY (router_id) REFERENCES routers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS session_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  router_id INT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  username VARCHAR(80) NOT NULL,
  ip_address VARCHAR(45) NULL,
  started_at DATETIME NOT NULL,
  ended_at DATETIME NULL,
  bytes_in BIGINT UNSIGNED NOT NULL DEFAULT 0,
  bytes_out BIGINT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_sh_conn (connection_id, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hotspot_vouchers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  batch_ref VARCHAR(40) NOT NULL,
  package_id INT UNSIGNED NOT NULL,
  router_id INT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL UNIQUE,
  password_enc TEXT NOT NULL,
  status ENUM('unused','sold','active','expired','void') NOT NULL DEFAULT 'unused',
  sold_by BIGINT UNSIGNED NULL,
  sold_at DATETIME NULL,
  activated_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vch_pkg FOREIGN KEY (package_id) REFERENCES packages(id),
  CONSTRAINT fk_vch_router FOREIGN KEY (router_id) REFERENCES routers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
