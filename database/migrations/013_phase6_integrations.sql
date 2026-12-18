CREATE TABLE IF NOT EXISTS integration_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel ENUM('sms','email','whatsapp') NOT NULL,
  event VARCHAR(60) NOT NULL,
  status ENUM('success','failed','skipped') NOT NULL DEFAULT 'success',
  recipient VARCHAR(190) NULL,
  subject VARCHAR(190) NULL,
  message TEXT NULL,
  response TEXT NULL,
  error_text VARCHAR(500) NULL,
  customer_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_il_channel (channel, created_at),
  INDEX idx_il_customer (customer_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE notification_queue MODIFY channel ENUM('sms','email','whatsapp') NOT NULL;
ALTER TABLE notification_templates MODIFY channel ENUM('sms','email','whatsapp') NOT NULL;

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
 ('notify.queue_sms', '0'),
 ('notify.queue_email', '0'),
 ('notify.queue_whatsapp', '0'),
 ('notify.sms_locale', 'en'),
 ('notify.email_locale', 'en'),
 ('notify.whatsapp_locale', 'en'),
 ('notify.sms_provider', 'generic'),
 ('notify.sms_gateway_url', ''),
 ('notify.sms_http_method', 'GET'),
 ('notify.sms_sender_id', ''),
 ('notify.sms_param_to', 'to'),
 ('notify.sms_param_message', 'message'),
 ('notify.sms_param_sender', 'sender'),
 ('notify.sms_extra_params', ''),
 ('notify.sms_timeout', '20'),
 ('notify.email_transport', 'smtp'),
 ('notify.smtp_host', ''),
 ('notify.smtp_port', '587'),
 ('notify.smtp_encryption', 'tls'),
 ('notify.smtp_username', ''),
 ('notify.smtp_timeout', '20'),
 ('notify.mail_from_address', ''),
 ('notify.mail_from_name', 'Baizid Online (BOL)'),
 ('notify.whatsapp_provider', 'meta'),
 ('notify.whatsapp_api_version', 'v20.0'),
 ('notify.whatsapp_phone_number_id', ''),
 ('notify.whatsapp_gateway_url', ''),
 ('notify.whatsapp_default_country_code', '880'),
 ('notify.whatsapp_timeout', '20');

INSERT IGNORE INTO notification_templates (template_key, channel, locale, subject, body) VALUES
 ('invoice_issued', 'email', 'en', 'BOL Invoice :invoice', 'Dear :name,\n\nYour BOL invoice :invoice for :amount is due on :due.\n\nThank you for choosing Baizid Online.'),
 ('invoice_issued', 'email', 'bn', 'BOL à¦‡à¦¨à¦­à¦¯à¦¼à§‡à¦¸ :invoice', 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name,\n\nà¦†à¦ªà¦¨à¦¾à¦° BOL à¦‡à¦¨à¦­à¦¯à¦¼à§‡à¦¸ :invoice (:amount) à¦ªà¦°à¦¿à¦¶à§‹à¦§à§‡à¦° à¦¶à§‡à¦· à¦¤à¦¾à¦°à¦¿à¦– :dueà¥¤\n\nBOL-à¦à¦° à¦¸à¦¾à¦¥à§‡ à¦¥à¦¾à¦•à¦¾à¦° à¦œà¦¨à§à¦¯ à¦§à¦¨à§à¦¯à¦¬à¦¾à¦¦à¥¤'),
 ('payment_received', 'email', 'en', 'Payment received - :receipt', 'Dear :name,\n\nWe received your payment of :amount. Receipt: :receipt.\n\nThank you.'),
 ('payment_received', 'email', 'bn', 'à¦ªà§‡à¦®à§‡à¦¨à§à¦Ÿ à¦ªà¦¾à¦“à¦¯à¦¼à¦¾ à¦—à§‡à¦›à§‡ - :receipt', 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name,\n\nà¦†à¦®à¦°à¦¾ à¦†à¦ªà¦¨à¦¾à¦° :amount à¦ªà§‡à¦®à§‡à¦¨à§à¦Ÿ à¦ªà§‡à¦¯à¦¼à§‡à¦›à¦¿à¥¤ à¦°à¦¶à¦¿à¦¦: :receiptà¥¤\n\nà¦§à¦¨à§à¦¯à¦¬à¦¾à¦¦à¥¤'),
 ('suspended', 'email', 'en', 'BOL connection suspended', 'Dear :name,\n\nYour BOL connection has been suspended due to unpaid dues of :amount. Please clear your dues to restore service.'),
 ('suspended', 'email', 'bn', 'BOL à¦¸à¦‚à¦¯à§‹à¦— à¦¸à§à¦¥à¦—à¦¿à¦¤', 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name,\n\nà¦¬à¦•à§‡à¦¯à¦¼à¦¾ :amount à¦¥à¦¾à¦•à¦¾à¦¯à¦¼ à¦†à¦ªà¦¨à¦¾à¦° BOL à¦¸à¦‚à¦¯à§‹à¦— à¦¸à§à¦¥à¦—à¦¿à¦¤ à¦•à¦°à¦¾ à¦¹à¦¯à¦¼à§‡à¦›à§‡à¥¤ à¦¸à§‡à¦¬à¦¾ à¦ªà§à¦¨à¦°à¦¾à¦¯à¦¼ à¦šà¦¾à¦²à§ à¦•à¦°à¦¤à§‡ à¦¬à¦•à§‡à¦¯à¦¼à¦¾ à¦ªà¦°à¦¿à¦¶à§‹à¦§ à¦•à¦°à§à¦¨à¥¤'),
 ('reactivated', 'email', 'en', 'BOL connection reactivated', 'Dear :name,\n\nYour BOL connection has been reactivated. Enjoy your internet service.'),
 ('reactivated', 'email', 'bn', 'BOL à¦¸à¦‚à¦¯à§‹à¦— à¦ªà§à¦¨à¦°à¦¾à¦¯à¦¼ à¦šà¦¾à¦²à§', 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name,\n\nà¦†à¦ªà¦¨à¦¾à¦° BOL à¦¸à¦‚à¦¯à§‹à¦— à¦†à¦¬à¦¾à¦° à¦šà¦¾à¦²à§ à¦•à¦°à¦¾ à¦¹à¦¯à¦¼à§‡à¦›à§‡à¥¤'),
 ('invoice_issued', 'whatsapp', 'en', NULL, 'Dear :name, your BOL invoice :invoice of :amount is due on :due. Thank you.'),
 ('invoice_issued', 'whatsapp', 'bn', NULL, 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name, à¦†à¦ªà¦¨à¦¾à¦° BOL à¦‡à¦¨à¦­à¦¯à¦¼à§‡à¦¸ :invoice (:amount) à¦ªà¦°à¦¿à¦¶à§‹à¦§à§‡à¦° à¦¶à§‡à¦· à¦¤à¦¾à¦°à¦¿à¦– :dueà¥¤ à¦§à¦¨à§à¦¯à¦¬à¦¾à¦¦à¥¤'),
 ('payment_received', 'whatsapp', 'en', NULL, 'Dear :name, we received :amount (receipt :receipt). Thank you for staying with BOL.'),
 ('payment_received', 'whatsapp', 'bn', NULL, 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name, à¦†à¦®à¦°à¦¾ :amount à¦ªà§‡à¦¯à¦¼à§‡à¦›à¦¿ (à¦°à¦¶à¦¿à¦¦ :receipt)à¥¤ BOL-à¦à¦° à¦¸à¦¾à¦¥à§‡ à¦¥à¦¾à¦•à¦¾à¦° à¦œà¦¨à§à¦¯ à¦§à¦¨à§à¦¯à¦¬à¦¾à¦¦à¥¤'),
 ('suspended', 'whatsapp', 'en', NULL, 'Dear :name, your BOL connection is suspended due to unpaid dues of :amount.'),
 ('suspended', 'whatsapp', 'bn', NULL, 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name, à¦¬à¦•à§‡à¦¯à¦¼à¦¾ :amount à¦¥à¦¾à¦•à¦¾à¦¯à¦¼ à¦†à¦ªà¦¨à¦¾à¦° BOL à¦¸à¦‚à¦¯à§‹à¦— à¦¬à¦¨à§à¦§ à¦•à¦°à¦¾ à¦¹à¦¯à¦¼à§‡à¦›à§‡à¥¤'),
 ('reactivated', 'whatsapp', 'en', NULL, 'Dear :name, your BOL connection has been reactivated.'),
 ('reactivated', 'whatsapp', 'bn', NULL, 'à¦ªà§à¦°à¦¿à¦¯à¦¼ :name, à¦†à¦ªà¦¨à¦¾à¦° BOL à¦¸à¦‚à¦¯à§‹à¦— à¦†à¦¬à¦¾à¦° à¦šà¦¾à¦²à§ à¦•à¦°à¦¾ à¦¹à¦¯à¦¼à§‡à¦›à§‡à¥¤');

