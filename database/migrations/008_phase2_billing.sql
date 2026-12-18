CREATE TABLE IF NOT EXISTS advance_applications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reverses_id BIGINT UNSIGNED NULL,
  reason ENUM('auto_apply','unapply_void','credit_note_excess') NOT NULL DEFAULT 'auto_apply',
  journal_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_aa_invoice (invoice_id),
  INDEX idx_aa_customer (customer_id),
  CONSTRAINT chk_aa_amount CHECK (amount <> 0),
  CONSTRAINT fk_aa_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_aa_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id),
  CONSTRAINT fk_aa_reverses FOREIGN KEY (reverses_id) REFERENCES advance_applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO accounts (code, name, account_type, is_system) VALUES ('2400', 'VAT / Tax Payable', 'liability', 1);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
 ('billing.auto_apply_advance', '1'), ('billing.auto_suspend_enabled', '1'), ('billing.invoice_footer', 'Thank you for choosing Baizid Online.'),
 ('billing.payment_instructions', ''), ('notify.queue_sms', '0');

ALTER TABLE billing_runs MODIFY billing_mode ENUM('fixed_monthly','calendar','anniversary','all') NOT NULL;

ALTER TABLE customers ADD COLUMN suspension_reason ENUM('manual','nonpayment') NULL AFTER status
