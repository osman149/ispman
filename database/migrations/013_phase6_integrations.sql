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
 ('invoice_issued', 'email', 'bn', 'BOL ইনভয়েস :invoice', 'প্রিয় :name,\n\nআপনার BOL ইনভয়েস :invoice (:amount) পরিশোধের শেষ তারিখ :due।\n\nBOL-এর সাথে থাকার জন্য ধন্যবাদ।'),
 ('payment_received', 'email', 'en', 'Payment received - :receipt', 'Dear :name,\n\nWe received your payment of :amount. Receipt: :receipt.\n\nThank you.'),
 ('payment_received', 'email', 'bn', 'পেমেন্ট পাওয়া গেছে - :receipt', 'প্রিয় :name,\n\nআমরা আপনার :amount পেমেন্ট পেয়েছি। রশিদ: :receipt।\n\nধন্যবাদ।'),
 ('suspended', 'email', 'en', 'BOL connection suspended', 'Dear :name,\n\nYour BOL connection has been suspended due to unpaid dues of :amount. Please clear your dues to restore service.'),
 ('suspended', 'email', 'bn', 'BOL সংযোগ স্থগিত', 'প্রিয় :name,\n\nবকেয়া :amount থাকায় আপনার BOL সংযোগ স্থগিত করা হয়েছে। সেবা পুনরায় চালু করতে বকেয়া পরিশোধ করুন।'),
 ('reactivated', 'email', 'en', 'BOL connection reactivated', 'Dear :name,\n\nYour BOL connection has been reactivated. Enjoy your internet service.'),
 ('reactivated', 'email', 'bn', 'BOL সংযোগ পুনরায় চালু', 'প্রিয় :name,\n\nআপনার BOL সংযোগ আবার চালু করা হয়েছে।'),
 ('invoice_issued', 'whatsapp', 'en', NULL, 'Dear :name, your BOL invoice :invoice of :amount is due on :due. Thank you.'),
 ('invoice_issued', 'whatsapp', 'bn', NULL, 'প্রিয় :name, আপনার BOL ইনভয়েস :invoice (:amount) পরিশোধের শেষ তারিখ :due। ধন্যবাদ।'),
 ('payment_received', 'whatsapp', 'en', NULL, 'Dear :name, we received :amount (receipt :receipt). Thank you for staying with BOL.'),
 ('payment_received', 'whatsapp', 'bn', NULL, 'প্রিয় :name, আমরা :amount পেয়েছি (রশিদ :receipt)। BOL-এর সাথে থাকার জন্য ধন্যবাদ।'),
 ('suspended', 'whatsapp', 'en', NULL, 'Dear :name, your BOL connection is suspended due to unpaid dues of :amount.'),
 ('suspended', 'whatsapp', 'bn', NULL, 'প্রিয় :name, বকেয়া :amount থাকায় আপনার BOL সংযোগ বন্ধ করা হয়েছে।'),
 ('reactivated', 'whatsapp', 'en', NULL, 'Dear :name, your BOL connection has been reactivated.'),
 ('reactivated', 'whatsapp', 'bn', NULL, 'প্রিয় :name, আপনার BOL সংযোগ আবার চালু করা হয়েছে।');

