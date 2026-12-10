USE online_carpooling_system;
-- Demo users use the password: password (change immediately for real deployment).
INSERT INTO users(username,email,password_hash,role,phone) VALUES
('Aline Driver','aline@example.com','$2y$12$osQBl8cgMW5h4PmR3ekHteV0BYODmgIveL4C1oWanhuv3ZLwMzL9i','driver','0788000001'),
('Jean Passenger','jean@example.com','$2y$12$osQBl8cgMW5h4PmR3ekHteV0BYODmgIveL4C1oWanhuv3ZLwMzL9i','passenger','0788000002'),
('Demo Admin','admin@example.com','$2y$12$osQBl8cgMW5h4PmR3ekHteV0BYODmgIveL4C1oWanhuv3ZLwMzL9i','admin','0788000003');
INSERT INTO trips(driver_id,origin,destination,departure_time,seats_available,fare,description,status) VALUES
(1,'Kigali','Huye',DATE_ADD(NOW(),INTERVAL 2 DAY),3,5000,'Comfortable ride via Muhanga.','open'),
(1,'Kigali','Musanze',DATE_ADD(NOW(),INTERVAL 1 DAY),2,4000,'Morning departure.','open');
