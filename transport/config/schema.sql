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

CURRENT TIMESTAMP CURRENT TIMESTAMP
