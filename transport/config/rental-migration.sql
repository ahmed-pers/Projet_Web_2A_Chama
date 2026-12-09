-- Run once against the fixmycity database to enable vehicle rentals.
USE fixmycity;

CREATE TABLE IF NOT EXISTS vehicle_rental (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vehicle_id INT NOT NULL,
  user_id INT NOT NULL,
  rented_at DATETIME NULL,
  due_at DATETIME NULL,
  rental_days SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  returned_at DATETIME NULL,
  status ENUM('pending_payment','active','returned','cancelled') NOT NULL DEFAULT 'pending_payment',
  payment_status ENUM('unpaid','demo_paid') NOT NULL DEFAULT 'unpaid',
  amount_paid DECIMAL(10,2) NULL,
  payer_name VARCHAR(100) NULL,
  payer_phone VARCHAR(20) NULL,
  payment_reference VARCHAR(40) NULL,
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_vehicle_rental_status_due (status, due_at),
  KEY idx_vehicle_rental_user_status (user_id, status),
  CONSTRAINT fk_vehicle_rental_vehicle FOREIGN KEY (vehicle_id)
    REFERENCES rental_vehicle(id) ON DELETE CASCADE,
  CONSTRAINT fk_vehicle_rental_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
