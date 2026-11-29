USE cwms;

START TRANSACTION;

INSERT INTO services (service_id, name, price, duration_minutes) VALUES
    (1, 'Basic Wash', 7500.00, 15),
    (2, 'Standard Wash', 15000.00, 25),
    (3, 'Deluxe Wash', 25000.00, 45),
    (4, 'Full Detail', 35000.00, 90);