USE fixmycity;

ETABLE IF NOT EXISTS rental_vehicle (

id INT AUTO INCREMENT PRIMARY KEY

name VARCHAR(100) NOT NULL,

type ENUM(Car', 'SUV', 'Van', 'Motorcycle', 'Scooter', 'Bicycle') NOT NULL,

location VARCHAR(100) NOT NULL,

details VARCHAR(255) NULL,

price_per_day DECIMAL(10,2) NULL,

status ENUM('available', 'rented', 'maintenance')

NULL available',

created at TIMESTAMP NULL

CURRENT TIMESTAMP

I

) ENGINE=InnoDB:

ticket (

id INT AUTO INCREMENT

subject VARCHAR(150) NULL,

description TEXT NULL,

status ENUM('open', 'in_progress', 'resolved', 'closed' NULL 'open', NULL 'normal',

priority ENUM('low', 'normal', 'high', 'urgent') created at TIMESTAMP NULL CURRENT TIMESTAMP,

updated at TIMESTAMP NULL

) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ticket (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

