-- @split
CREATE TRIGGER trg_jl_no_update BEFORE UPDATE ON journal_lines FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'journal_lines are append-only'
-- @split
CREATE TRIGGER trg_jl_no_delete BEFORE DELETE ON journal_lines FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'journal_lines are append-only'
-- @split
CREATE TRIGGER trg_je_no_delete BEFORE DELETE ON journal_entries FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'journal_entries cannot be deleted'
-- @split
CREATE TRIGGER trg_je_immutable BEFORE UPDATE ON journal_entries FOR EACH ROW BEGIN IF NEW.total_debit <> OLD.total_debit OR NEW.total_credit <> OLD.total_credit OR NEW.entry_date <> OLD.entry_date OR NEW.source_id <> OLD.source_id THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'journal_entries are immutable'; END IF; END
-- @split
CREATE TRIGGER trg_pay_no_delete BEFORE DELETE ON payments FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'payments cannot be deleted'
-- @split
CREATE TRIGGER trg_pay_immutable BEFORE UPDATE ON payments FOR EACH ROW BEGIN IF NEW.amount <> OLD.amount OR NEW.customer_id <> OLD.customer_id OR NEW.method <> OLD.method OR NEW.idempotency_key <> OLD.idempotency_key THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'payment core fields are immutable'; END IF; END
-- @split
CREATE TRIGGER trg_alloc_no_update BEFORE UPDATE ON payment_allocations FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'payment_allocations are append-only'
-- @split
CREATE TRIGGER trg_alloc_no_delete BEFORE DELETE ON payment_allocations FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'payment_allocations are append-only'
-- @split
CREATE TRIGGER trg_wt_no_update BEFORE UPDATE ON wallet_transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'wallet_transactions are append-only'
-- @split
CREATE TRIGGER trg_wt_no_delete BEFORE DELETE ON wallet_transactions FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'wallet_transactions are append-only'
-- @split
CREATE TRIGGER trg_adj_no_update BEFORE UPDATE ON adjustments FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'adjustments are append-only'
-- @split
CREATE TRIGGER trg_adj_no_delete BEFORE DELETE ON adjustments FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'adjustments are append-only'
-- @split
CREATE TRIGGER trg_inv_no_delete BEFORE DELETE ON invoices FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'invoices cannot be deleted'
-- @split
CREATE TRIGGER trg_inv_immutable BEFORE UPDATE ON invoices FOR EACH ROW BEGIN IF NEW.total <> OLD.total OR NEW.subtotal <> OLD.subtotal OR NEW.customer_id <> OLD.customer_id OR NEW.invoice_no <> OLD.invoice_no THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'invoice amounts are immutable, issue a credit or debit note'; END IF; END
-- @split
CREATE TRIGGER trg_item_no_update BEFORE UPDATE ON invoice_items FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'invoice_items are immutable'
-- @split
CREATE TRIGGER trg_item_no_delete BEFORE DELETE ON invoice_items FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'invoice_items are immutable'
-- @split
CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs are append-only'
-- @split
CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs are append-only'
