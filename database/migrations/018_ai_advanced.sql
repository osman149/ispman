-- Phase 5 Extended: Advanced AI-Assisted ISP Management Engine
-- Adds tables for provider management, usage logging, predictions, alerts,
-- automation rules, approval workflows, and AI audit trail.
-- All tables are additive; no existing tables are modified.

-- AI Providers (configurable provider endpoints)
CREATE TABLE IF NOT EXISTS ai_providers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  base_url VARCHAR(255) NULL,
  is_builtin TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  supports_models TINYINT(1) NOT NULL DEFAULT 1,
  default_model VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO ai_providers (slug, name, base_url, is_builtin, is_active, supports_models, default_model) VALUES
  ('openai',     'OpenAI',              'https://api.openai.com/v1',           1, 1, 1, 'gpt-4o-mini'),
  ('claude',     'Anthropic Claude',    'https://api.anthropic.com/v1',        1, 1, 1, 'claude-3-5-sonnet-latest'),
  ('gemini',     'Google Gemini',       'https://generativelanguage.googleapis.com/v1beta', 1, 1, 1, 'gemini-1.5-flash'),
  ('openrouter', 'OpenRouter',          'https://openrouter.ai/api/v1',        1, 1, 1, 'openai/gpt-4o-mini'),
  ('groq',       'Groq',                'https://api.groq.com/openai/v1',      1, 1, 1, 'llama-3.1-8b-instant'),
  ('custom',     'Custom OpenAI-Compatible', NULL,                              1, 1, 1, NULL);

-- AI Settings (per-installation AI configuration; extends settings table)
CREATE TABLE IF NOT EXISTS ai_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value LONGTEXT NULL,
  is_encrypted TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Usage Logs (token usage, cost, request/response metadata with redaction)
CREATE TABLE IF NOT EXISTS ai_usage_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  provider VARCHAR(40) NOT NULL,
  model VARCHAR(100) NULL,
  endpoint VARCHAR(100) NULL,
  prompt_tokens INT UNSIGNED NULL,
  completion_tokens INT UNSIGNED NULL,
  total_tokens INT UNSIGNED NULL,
  cost_usd DECIMAL(10,6) NULL,
  latency_ms INT UNSIGNED NULL,
  status ENUM('success','error','fallback') NOT NULL DEFAULT 'success',
  error_message VARCHAR(500) NULL,
  request_snippet VARCHAR(255) NULL,
  response_snippet VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_usage_user (user_id, created_at),
  INDEX idx_usage_provider (provider, created_at),
  CONSTRAINT fk_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Insights (generated insights from data analysis)
CREATE TABLE IF NOT EXISTS ai_insights (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category ENUM('network','billing','customer','revenue','maintenance','security') NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  severity ENUM('info','low','medium','high','critical') NOT NULL DEFAULT 'low',
  confidence TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100 percent',
  evidence LONGTEXT NULL,
  source_data LONGTEXT NULL,
  recommended_action TEXT NULL,
  is_resolved TINYINT(1) NOT NULL DEFAULT 0,
  resolved_at DATETIME NULL,
  resolved_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_insights_category (category, created_at),
  INDEX idx_insights_severity (severity, is_resolved),
  CONSTRAINT fk_insights_resolved_by FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Alerts (actionable alerts derived from insights/anomalies)
CREATE TABLE IF NOT EXISTS ai_alerts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  insight_id BIGINT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  severity ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  status ENUM('open','acknowledged','resolved','dismissed') NOT NULL DEFAULT 'open',
  acknowledged_by BIGINT UNSIGNED NULL,
  acknowledged_at DATETIME NULL,
  resolved_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_alerts_status (status, created_at),
  INDEX idx_alerts_insight (insight_id),
  CONSTRAINT fk_alert_insight FOREIGN KEY (insight_id) REFERENCES ai_insights(id) ON DELETE SET NULL,
  CONSTRAINT fk_alert_ack FOREIGN KEY (acknowledged_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Predictions (stored predictions with confidence + evidence)
CREATE TABLE IF NOT EXISTS ai_predictions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category ENUM('revenue','churn','network','capacity','payment') NOT NULL,
  target_id BIGINT UNSIGNED NULL COMMENT 'router_id, customer_id, etc.',
  target_type VARCHAR(40) NULL,
  prediction_value VARCHAR(200) NULL,
  confidence TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100 percent',
  horizon_days INT UNSIGNED NULL,
  evidence LONGTEXT NULL,
  model_used VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  evaluated_at DATETIME NULL,
  actual_value VARCHAR(200) NULL,
  accuracy TINYINT UNSIGNED NULL,
  INDEX idx_predictions_category (category, created_at),
  INDEX idx_predictions_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Automation Rules (configurable auto-actions requiring approval)
CREATE TABLE IF NOT EXISTS ai_automation_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  category ENUM('billing_reminder','payment_followup','incident_notification','network_anomaly','daily_summary','weekly_report','monthly_report') NOT NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 0,
  requires_approval TINYINT(1) NOT NULL DEFAULT 1,
  cron_expression VARCHAR(60) NOT NULL DEFAULT '0 8 * * *' COMMENT 'cPanel cron schedule',
  conditions LONGTEXT NULL COMMENT 'JSON rule conditions',
  actions LONGTEXT NULL COMMENT 'JSON rule actions',
  created_by BIGINT UNSIGNED NULL,
  updated_by BIGINT UNSIGNED NULL,
  last_run_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rules_category (category, is_enabled),
  CONSTRAINT fk_rule_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_rule_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Approval Requests (workflow for destructive/business-critical AI actions)
CREATE TABLE IF NOT EXISTS ai_approval_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rule_id INT UNSIGNED NULL,
  action_type VARCHAR(60) NOT NULL,
  target_type VARCHAR(40) NULL,
  target_id BIGINT UNSIGNED NULL,
  payload LONGTEXT NULL COMMENT 'JSON action payload',
  requested_by BIGINT UNSIGNED NULL,
  approved_by BIGINT UNSIGNED NULL,
  status ENUM('pending','approved','rejected','expired') NOT NULL DEFAULT 'pending',
  reason TEXT NULL,
  requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  INDEX idx_approval_status (status, requested_at),
  INDEX idx_approval_rule (rule_id),
  CONSTRAINT fk_approval_rule FOREIGN KEY (rule_id) REFERENCES ai_automation_rules(id) ON DELETE SET NULL,
  CONSTRAINT fk_approval_requested FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_approval_approved FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI Audit Logs (immutable audit trail for all AI operations)
CREATE TABLE IF NOT EXISTS ai_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(60) NULL,
  entity_id BIGINT UNSIGNED NULL,
  old_values LONGTEXT NULL,
  new_values LONGTEXT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_user (user_id, created_at),
  INDEX idx_audit_action (action, created_at),
  INDEX idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default automation rules (disabled by default; admin enables)
INSERT IGNORE INTO ai_automation_rules (name, description, category, is_enabled, requires_approval, cron_expression, conditions, actions, created_by) VALUES
  ('Daily Operational Summary', 'Send daily summary of revenue, customers, network health and anomalies each morning.', 'daily_summary', 0, 0, '0 8 * * *', '{}', '{"channels":["dashboard","notification"]}', NULL),
  ('Weekly Management Report', 'Generate weekly business performance report every Monday.', 'weekly_report', 0, 0, '0 9 * * 1', '{}', '{"channels":["dashboard","email"]}', NULL),
  ('Monthly Business Performance', 'Generate monthly revenue intelligence and network health report.', 'monthly_report', 0, 0, '0 9 1 * *', '{}', '{"channels":["dashboard","email","pdf"]}', NULL),
  ('Billing Reminder', 'Send intelligent billing reminders to customers with upcoming or overdue dues.', 'billing_reminder', 0, 1, '0 10 * * *', '{"overdue_days_gt": 0}', '{"channel":"notification","template":"payment_reminder"}', NULL),
  ('Network Anomaly Alert', 'Alert on router outages, high CPU, overheating, repeated job failures.', 'network_anomaly', 0, 0, '*/15 * * * *', '{"severity":["high","medium"]}', '{"channel":"notification","escalate":true}', NULL);

-- AI Usage Quotas (for rate limiting and cost tracking)
CREATE TABLE IF NOT EXISTS ai_usage_quotas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  provider VARCHAR(40) NOT NULL,
  date DATE NOT NULL,
  month CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  tokens_used INT UNSIGNED NOT NULL DEFAULT 0,
  cost_usd DECIMAL(10,6) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_quota_user_date (user_id, date),
  INDEX idx_quota_user_month (user_id, month),
  CONSTRAINT fk_quota_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed built-in AI provider config into settings (overrides from migration 012)
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('ai.provider', 'openai'),
  ('ai.model', ''),
  ('ai.temperature', '0.3'),
  ('ai.max_tokens', '800'),
  ('ai.base_url', ''),
  ('ai.rate_limits', '{"requests_per_minute":20,"requests_per_hour":100,"requests_per_day":500,"tokens_per_day":100000,"tokens_per_month":1000000,"cost_usd_per_day":5.00,"cost_usd_per_month":50.00}');
