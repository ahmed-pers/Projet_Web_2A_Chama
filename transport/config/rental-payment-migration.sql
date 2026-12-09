-- Run once after rental-migration.sql on databases that already have vehicle_rental.
USE fixmycity;

ALTER TABLE vehicle_rental
  MODIFY rented_at DATETIME NULL,
  MODIFY due_at DATETIME NULL,
  MODIFY status ENUM('pending_payment','active','returned','cancelled') NOT NULL DEFAULT 'pending_payment',
  ADD COLUMN rental_days SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER due_at,
  ADD COLUMN payment_status ENUM('unpaid','demo_paid') NOT NULL DEFAULT 'unpaid' AFTER status,
  ADD COLUMN amount_paid DECIMAL(10,2) NULL AFTER payment_status,
  ADD COLUMN payer_name VARCHAR(100) NULL AFTER amount_paid,
  ADD COLUMN payer_phone VARCHAR(20) NULL AFTER payer_name,
  ADD COLUMN payment_reference VARCHAR(40) NULL AFTER payer_phone,
  ADD COLUMN paid_at DATETIME NULL AFTER payment_reference;

-- Existing rentals came from the pre-checkout demo flow; label them as demo-paid
-- so they retain a valid receipt and countdown without implying a real charge.
UPDATE vehicle_rental r
JOIN rental_vehicle v ON v.id = r.vehicle_id
JOIN users u ON u.id = r.user_id
SET r.payment_status = 'demo_paid',
    r.amount_paid = ROUND(v.price_per_day * GREATEST(1, TIMESTAMPDIFF(DAY, r.rented_at, r.due_at)), 2),
    r.payer_name = u.username,
    r.payer_phone = 'DEMO ONLY',
    r.payment_reference = CONCAT('D17-DEMO-OLD-', r.id),
    r.paid_at = COALESCE(r.rented_at, r.created_at)
WHERE r.status = 'active';
