-- Run once against the fixmycity database to enable exact fleet map pins.
USE fixmycity;

ALTER TABLE rental_vehicle
  ADD COLUMN latitude DECIMAL(10,7) NULL AFTER price_per_day,
  ADD COLUMN longitude DECIMAL(10,7) NULL AFTER latitude;
