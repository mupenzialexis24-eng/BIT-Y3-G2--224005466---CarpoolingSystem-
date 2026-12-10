CREATE DATABASE IF NOT EXISTS online_carpooling_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE online_carpooling_system;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS payments; DROP TABLE IF EXISTS bookings; DROP TABLE IF EXISTS trips; DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE users (
 user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(60) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('driver','passenger','admin') NOT NULL DEFAULT 'passenger',
 phone VARCHAR(30) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE trips (
 trip_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 driver_id INT UNSIGNED NOT NULL,
 origin VARCHAR(120) NOT NULL,
 destination VARCHAR(120) NOT NULL,
 departure_time DATETIME NOT NULL,
 seats_available TINYINT UNSIGNED NOT NULL,
 fare DECIMAL(10,2) NOT NULL,
 description VARCHAR(500) NULL,
 status ENUM('open','full','cancelled','completed') NOT NULL DEFAULT 'open',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_trips_driver FOREIGN KEY(driver_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
 INDEX idx_trip_route_time(origin,destination,departure_time), INDEX idx_trip_status(status)
) ENGINE=InnoDB;
CREATE TABLE bookings (
 booking_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 trip_id INT UNSIGNED NOT NULL,
 passenger_id INT UNSIGNED NOT NULL,
 seats_booked TINYINT UNSIGNED NOT NULL,
 status ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
 booked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_booking_trip FOREIGN KEY(trip_id) REFERENCES trips(trip_id) ON DELETE RESTRICT ON UPDATE CASCADE,
 CONSTRAINT fk_booking_passenger FOREIGN KEY(passenger_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
 UNIQUE KEY uq_trip_passenger(trip_id,passenger_id)
) ENGINE=InnoDB;
CREATE TABLE payments (
 payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id INT UNSIGNED NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 method ENUM('cash','mobile_money','card','bank') NOT NULL,
 status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
 paid_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_booking FOREIGN KEY(booking_id) REFERENCES bookings(booking_id) ON DELETE RESTRICT ON UPDATE CASCADE,
 UNIQUE KEY uq_payment_booking(booking_id)
) ENGINE=InnoDB;
