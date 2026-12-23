-- Run this in phpMyAdmin (database fixmycity) if you already imported fixmycity.sql:
-- sets the back office password of admin1@example.com to the numeric password 123456
UPDATE users SET password = '$2y$10$x2i9s2.JkJdH94fiwdODIOkKjl.5nnH8y09RxKhVFLkpRkoGDTuZ.' WHERE email = 'admin1@example.com' AND role = 'admin';
