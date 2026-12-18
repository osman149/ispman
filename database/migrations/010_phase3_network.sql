INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
 ('network.lease_seconds', '120'), ('network.offline_after_seconds', '300'), ('network.job_max_attempts', '5'),
 ('network.retention_health_days', '14'), ('network.retention_session_days', '90'), ('network.retention_jobs_days', '30');

ALTER TABLE network_jobs ADD COLUMN spec_hash CHAR(64) NULL AFTER idempotency_key, ADD INDEX idx_jobs_conn (connection_id, status);

ALTER TABLE routers ADD COLUMN offline_notified_at DATETIME NULL AFTER last_seen_at
