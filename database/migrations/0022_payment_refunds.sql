-- Phase 6: auditable and idempotent payment refunds.
CREATE TABLE IF NOT EXISTS payment_refunds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    invoice_id INT NOT NULL,
    payment_id INT NOT NULL,
    request_key CHAR(64) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    refund_date DATE NOT NULL,
    method VARCHAR(50) NULL,
    reason VARCHAR(500) NOT NULL,
    processed_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payment_refund_request (school_id, request_key),
    INDEX idx_refunds_payment (school_id, payment_id),
    INDEX idx_refunds_invoice_date (school_id, invoice_id, refund_date),
    CONSTRAINT fk_refunds_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    CONSTRAINT fk_refunds_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_refunds_processed_by FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
