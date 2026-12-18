CREATE TABLE IF NOT EXISTS billing_runs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_key VARCHAR(80) NOT NULL UNIQUE,
  billing_mode ENUM('fixed_monthly','calendar','anniversary') NOT NULL,
  period_label VARCHAR(20) NOT NULL,
  status ENUM('running','completed','failed') NOT NULL DEFAULT 'running',
  invoices_created INT UNSIGNED NOT NULL DEFAULT 0,
  invoices_skipped INT UNSIGNED NOT NULL DEFAULT 0,
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  error_message VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  started_at DATETIME NOT NULL,
  finished_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  connection_id BIGINT UNSIGNED NULL,
  billing_run_id BIGINT UNSIGNED NULL,
  billing_mode ENUM('fixed_monthly','calendar','anniversary') NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  subtotal DECIMAL(14,2) NOT NULL,
  discount_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(14,2) NOT NULL,
  amount_paid DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  amount_credited DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  previous_due_snapshot DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('issued','partially_paid','paid','overdue','void','written_off') NOT NULL DEFAULT 'issued',
  journal_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invoice_period (customer_id, connection_id, period_start, period_end),
  INDEX idx_inv_status (status, due_date),
  INDEX idx_inv_customer (customer_id, status),
  CONSTRAINT chk_inv_total CHECK (total = subtotal - discount_total + tax_total),
  CONSTRAINT chk_inv_paid CHECK (amount_paid >= 0 AND amount_credited >= 0),
  CONSTRAINT fk_inv_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_inv_conn FOREIGN KEY (connection_id) REFERENCES connections(id) ON DELETE SET NULL,
  CONSTRAINT fk_inv_run FOREIGN KEY (billing_run_id) REFERENCES billing_runs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  item_type ENUM('subscription','proration','installation','equipment','late_fee','other') NOT NULL,
  description VARCHAR(255) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  unit_price DECIMAL(14,2) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  period_start DATE NULL,
  period_end DATE NULL,
  CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  reseller_id BIGINT UNSIGNED NULL,
  method ENUM('cash','bkash','nagad','rocket','bank','card','reseller_wallet') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reference VARCHAR(100) NULL,
  gateway_txn_id VARCHAR(100) NULL,
  idempotency_key CHAR(64) NOT NULL UNIQUE,
  received_at DATETIME NOT NULL,
  received_by BIGINT UNSIGNED NULL,
  status ENUM('completed','reversed') NOT NULL DEFAULT 'completed',
  notes VARCHAR(255) NULL,
  journal_entry_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gateway_txn (method, gateway_txn_id),
  INDEX idx_pay_customer (customer_id, received_at),
  CONSTRAINT chk_pay_amount CHECK (amount > 0),
  CONSTRAINT fk_pay_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_allocations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  allocation_type ENUM('invoice','advance') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reverses_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_alloc_invoice (invoice_id),
  CONSTRAINT chk_alloc_target CHECK ((allocation_type = 'invoice' AND invoice_id IS NOT NULL) OR (allocation_type = 'advance' AND invoice_id IS NULL)),
  CONSTRAINT fk_alloc_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT fk_alloc_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id),
  CONSTRAINT fk_alloc_reverses FOREIGN KEY (reverses_id) REFERENCES payment_allocations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  adjustment_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  invoice_id BIGINT UNSIGNED NULL,
  adjustment_type ENUM('credit_note','debit_note') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  journal_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_adj_amount CHECK (amount > 0),
  CONSTRAINT fk_adj_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_adj_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refunds (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  refund_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  payment_id BIGINT UNSIGNED NULL,
  amount DECIMAL(14,2) NOT NULL,
  method ENUM('cash','bkash','nagad','rocket','bank','card') NOT NULL,
  reference VARCHAR(100) NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('requested','approved','paid','rejected') NOT NULL DEFAULT 'requested',
  requested_by BIGINT UNSIGNED NULL,
  approved_by BIGINT UNSIGNED NULL,
  journal_entry_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  CONSTRAINT chk_refund_amount CHECK (amount > 0),
  CONSTRAINT fk_refund_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_refund_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_wallets (
  customer_id BIGINT UNSIGNED PRIMARY KEY,
  advance_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_wallet_nonneg CHECK (advance_balance >= 0),
  CONSTRAINT fk_wallet_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  direction ENUM('credit','debit') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  balance_after DECIMAL(14,2) NOT NULL,
  reason ENUM('advance_payment','invoice_settlement','refund','credit_note','correction') NOT NULL,
  ref_type VARCHAR(30) NULL,
  ref_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_wt_customer (customer_id, id),
  CONSTRAINT chk_wt_amount CHECK (amount > 0),
  CONSTRAINT fk_wt_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reseller_wallet_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reseller_id BIGINT UNSIGNED NOT NULL,
  direction ENUM('credit','debit') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  balance_after DECIMAL(14,2) NOT NULL,
  reason ENUM('topup','customer_payment','commission','refund','correction') NOT NULL,
  ref_type VARCHAR(30) NULL,
  ref_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_rwt_amount CHECK (amount > 0),
  CONSTRAINT fk_rwt_reseller FOREIGN KEY (reseller_id) REFERENCES resellers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
