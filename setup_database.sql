CREATE DATABASE IF NOT EXISTS autoankauf_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autoankauf_db;

CREATE TABLE IF NOT EXISTS login1 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    db_name VARCHAR(100) NOT NULL UNIQUE,
    db_password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) DEFAULT '',
    email VARCHAR(255) DEFAULT '',
    phone VARCHAR(50) DEFAULT '',
    city VARCHAR(100) DEFAULT '',
    brand VARCHAR(100) DEFAULT '',
    model VARCHAR(100) DEFAULT '',
    year INT DEFAULT 0,
    km INT DEFAULT 0,
    fuel VARCHAR(50) DEFAULT '',
    gear VARCHAR(50) DEFAULT '',
    doors INT DEFAULT 0,
    color VARCHAR(50) DEFAULT '',
    price VARCHAR(50) DEFAULT '',
    extra TEXT DEFAULT '',
    lat DECIMAL(10, 8) DEFAULT 0.0,
    lng DECIMAL(11, 8) DEFAULT 0.0,
    maplink VARCHAR(500) DEFAULT '',
    image_path VARCHAR(500) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS request_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES customer_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO customer_requests (name, email, phone, city, brand, model, year, km, fuel, gear, doors, color, price, extra) VALUES 
('Max Mustermann', 'max@example.com', '+49 123 456789', 'Berlin', 'Mercedes', 'C-Class', 2018, 45000, 'Benzin', 'Automatik', 4, 'Schwarz', '25000', 'Voll ausgestattet, Unfallfrei'),
('Anna Schmidt', 'anna@example.com', '+49 987 654321', 'München', 'BMW', '3er', 2019, 32000, 'Diesel', 'Manuell', 4, 'Weiß', '28000', 'Gepflegter Zustand');
