-- @split
DROP TRIGGER IF EXISTS trg_adj_no_update
-- @split
CREATE TRIGGER trg_adj_immutable BEFORE UPDATE ON adjustments FOR EACH ROW BEGIN IF NOT (OLD.journal_entry_id IS NULL AND NEW.journal_entry_id IS NOT NULL AND NEW.amount = OLD.amount AND NEW.customer_id = OLD.customer_id AND NEW.adjustment_type = OLD.adjustment_type AND NEW.adjustment_no = OLD.adjustment_no) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'adjustments are append-only (journal link may be set once)'; END IF; END
-- @split
CREATE TRIGGER trg_aa_immutable BEFORE UPDATE ON advance_applications FOR EACH ROW BEGIN IF NOT (OLD.journal_entry_id IS NULL AND NEW.journal_entry_id IS NOT NULL AND NEW.amount = OLD.amount AND NEW.invoice_id = OLD.invoice_id AND NEW.customer_id = OLD.customer_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'advance_applications are append-only (journal link may be set once)'; END IF; END
-- @split
CREATE TRIGGER trg_aa_no_delete BEFORE DELETE ON advance_applications FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'advance_applications are append-only'
-- @split
CREATE TRIGGER trg_refund_no_delete BEFORE DELETE ON refunds FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'refunds cannot be deleted'
-- @split
CREATE TRIGGER trg_refund_immutable BEFORE UPDATE ON refunds FOR EACH ROW BEGIN IF NEW.amount <> OLD.amount OR NEW.customer_id <> OLD.customer_id OR NEW.method <> OLD.method OR (OLD.status IN ('paid','rejected') AND NEW.status <> OLD.status) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'refund core fields are immutable and final states cannot change'; END IF; END
