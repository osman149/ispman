-- Phase 9: extend suspension_reason ENUM to support quota_exceeded
ALTER TABLE customers MODIFY COLUMN suspension_reason ENUM('manual','nonpayment','quota_exceeded') NULL AFTER status;
