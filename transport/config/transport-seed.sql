-- Default MyBledi Transport shops and vehicles (plain SQL, idempotent).
USE fixmycity;

INSERT IGNORE INTO transport_shop (name, city, address, phone, hours, latitude, longitude) VALUES
('Tunis Centre', 'Tunis', '12 Avenue Habib Bourguiba, 1000 Tunis', '+216 71 320 410', '08:00 - 20:00', 36.8008000, 10.1800000),
('La Marsa', 'Tunis', '24 Avenue Abdelhamid El Kadhi, 2070 La Marsa', '+216 71 740 215', '08:30 - 20:30', 36.8782000, 10.3247000),
('Sousse', 'Sousse', '8 Rue de la Corniche, 4000 Sousse', '+216 73 225 880', '08:00 - 19:30', 35.8256000, 10.6369000),
('Sfax', 'Sfax', '5 Avenue Farhat Hached, 3000 Sfax', '+216 74 440 190', '08:00 - 19:00', 34.7406000, 10.7603000),
('Hammamet', 'Nabeul', '17 Avenue de la Liberté, 8050 Hammamet', '+216 72 280 650', '09:00 - 20:00', 36.4000000, 10.6167000);

INSERT INTO rental_vehicle (name, type, location, details, price_per_day, latitude, longitude, status)
SELECT seed.name, seed.type, seed.location, seed.details, seed.price_per_day, seed.latitude, seed.longitude, 'available'
FROM (
  SELECT 'City Compact 208' AS name, 'Car' AS type, 'Tunis Centre' AS location, 'Air conditioning, 5 seats, manual gearbox, ideal for the medina and business trips.' AS details, 95.00 AS price_per_day, 36.8008000 AS latitude, 10.1800000 AS longitude
  UNION ALL SELECT 'Tunis Family SUV', 'SUV', 'Tunis Centre', 'Spacious 7-seater SUV with GPS and boot space for weekend trips.', 155.00, 36.8008000, 10.1800000
  UNION ALL SELECT 'Vespa Primavera', 'Scooter', 'Tunis Centre', 'Agile 125cc scooter with helmet included, perfect for city traffic.', 48.00, 36.8008000, 10.1800000
  UNION ALL SELECT 'La Marsa Beach Cruiser', 'Bicycle', 'La Marsa', 'Comfortable 7-speed city bike with basket and lock, built for the corniche.', 25.00, 36.8782000, 10.3247000
  UNION ALL SELECT 'Marsa Cabriolet', 'Car', 'La Marsa', 'Open-top convertible for a scenic drive along the coast.', 175.00, 36.8782000, 10.3247000
  UNION ALL SELECT 'Coastal Van 9P', 'Van', 'La Marsa', '9-seat passenger van for group outings and airport transfers.', 165.00, 36.8782000, 10.3247000
  UNION ALL SELECT 'Yamaha X-Max 300', 'Scooter', 'La Marsa', 'Comfortable touring scooter with top box and two helmets.', 65.00, 36.8782000, 10.3247000
  UNION ALL SELECT 'Sousse City Car', 'Car', 'Sousse', 'Economical 4-seat hatchback, low fuel use and easy parking.', 80.00, 35.8256000, 10.6369000
  UNION ALL SELECT 'Corniche Mountain Bike', 'Bicycle', 'Sousse', '21-speed mountain bike with helmet and rear rack.', 28.00, 35.8256000, 10.6369000
  UNION ALL SELECT 'Honda PCX 125', 'Scooter', 'Sousse', 'Modern fuel-efficient scooter with USB charge port.', 52.00, 35.8256000, 10.6369000
  UNION ALL SELECT 'Sousse Surf Van', 'Van', 'Sousse', 'High-roof cargo van with roof rails for boards and gear.', 140.00, 35.8256000, 10.6369000
  UNION ALL SELECT 'Sfax Compact Sedan', 'Car', 'Sfax', 'Reliable air-conditioned sedan with automatic transmission.', 100.00, 34.7406000, 10.7603000
  UNION ALL SELECT 'Sfax Adventure SUV', 'SUV', 'Sfax', '4x4 SUV with roof rack, ideal for desert and southern roads.', 160.00, 34.7406000, 10.7603000
  UNION ALL SELECT 'Sfax Street Bike', 'Motorcycle', 'Sfax', 'Lightweight 250cc motorcycle with helmet and jacket available.', 70.00, 34.7406000, 10.7603000
  UNION ALL SELECT 'Hammamet Family Car', 'Car', 'Hammamet', 'Roomy 5-seat estate car with child seat on request.', 90.00, 36.4000000, 10.6167000
  UNION ALL SELECT 'Hammamet E-Bike', 'Bicycle', 'Hammamet', 'Electric city bike with 45 km range and integrated lock.', 38.00, 36.4000000, 10.6167000
  UNION ALL SELECT 'Hammamet weekend SUV', 'SUV', 'Hammamet', 'Automatic SUV with leather seats, cruise control and parking sensors.', 150.00, 36.4000000, 10.6167000
  UNION ALL SELECT 'Hammamet Delivery Van', 'Van', 'Hammamet', 'Compact panel van with 3 m3 load space for local moves.', 120.00, 36.4000000, 10.6167000
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM rental_vehicle);
