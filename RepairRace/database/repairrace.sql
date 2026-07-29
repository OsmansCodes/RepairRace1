-- RepairRace — simple schema
-- Customer posts a repair job (with photo/video + map location) -> verified technicians bid
-- (service cost, optional transport cost) -> customer picks one -> technician completes it ->
-- customer may leave an optional rating. Admin can verify technicians, manage users and requests.

DROP DATABASE IF EXISTS repairrace;
CREATE DATABASE repairrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE repairrace;

-- ------------------------------------------------------------------
-- Users (customers, technicians, admin)
-- ------------------------------------------------------------------
CREATE TABLE users (
    user_id       INT PRIMARY KEY AUTO_INCREMENT,
    first_name    VARCHAR(50) NOT NULL,
    last_name     VARCHAR(50) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone         VARCHAR(20),
    user_type     ENUM('customer', 'technician', 'admin') NOT NULL DEFAULT 'customer',
    status        ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------------
-- Extra profile fields for technicians, incl. admin verification
-- ------------------------------------------------------------------
CREATE TABLE technician_profiles (
    technician_id     INT PRIMARY KEY,
    specialization    VARCHAR(100) NOT NULL,
    experience_years  INT NOT NULL DEFAULT 0,
    bio               TEXT,
    is_verified       TINYINT(1) NOT NULL DEFAULT 0,
    verification_note VARCHAR(255) DEFAULT NULL,
    rating            DECIMAL(3,2) NOT NULL DEFAULT 0,
    total_reviews     INT NOT NULL DEFAULT 0,
    completed_jobs    INT NOT NULL DEFAULT 0,
    FOREIGN KEY (technician_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------------
-- Device categories a customer can pick from
-- ------------------------------------------------------------------
CREATE TABLE device_types (
    id   INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE
);

-- ------------------------------------------------------------------
-- Repair requests posted by customers
-- ------------------------------------------------------------------
CREATE TABLE repair_requests (
    request_id             INT PRIMARY KEY AUTO_INCREMENT,
    customer_id             INT NOT NULL,
    device_type             VARCHAR(50) NOT NULL,
    issue_description        TEXT NOT NULL,
    address                  VARCHAR(255),
    latitude                 DECIMAL(10,7),
    longitude                DECIMAL(10,7),
    urgency                  ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    status                   ENUM('open', 'assigned', 'completed', 'cancelled') NOT NULL DEFAULT 'open',
    assigned_technician_id   INT DEFAULT NULL,
    assigned_bid_id          INT DEFAULT NULL,
    completed_at             TIMESTAMP NULL DEFAULT NULL,
    created_at               TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(user_id),
    FOREIGN KEY (assigned_technician_id) REFERENCES users(user_id)
);

-- ------------------------------------------------------------------
-- Photos / videos attached to a request
-- ------------------------------------------------------------------
CREATE TABLE request_media (
    media_id    INT PRIMARY KEY AUTO_INCREMENT,
    request_id  INT NOT NULL,
    media_type  ENUM('photo', 'video') NOT NULL,
    file_path   VARCHAR(255) NOT NULL,
    FOREIGN KEY (request_id) REFERENCES repair_requests(request_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------------
-- Technician bids — service cost, and an optional transport cost
-- ------------------------------------------------------------------
CREATE TABLE bids (
    bid_id              INT PRIMARY KEY AUTO_INCREMENT,
    request_id          INT NOT NULL,
    technician_id       INT NOT NULL,
    service_cost        DECIMAL(10,2) NOT NULL,
    includes_transport  TINYINT(1) NOT NULL DEFAULT 0,
    transport_cost      DECIMAL(10,2) NOT NULL DEFAULT 0,
    estimated_time       VARCHAR(50) NOT NULL,
    message              TEXT,
    status               ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
    created_at            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES repair_requests(request_id) ON DELETE CASCADE,
    FOREIGN KEY (technician_id) REFERENCES users(user_id),
    UNIQUE KEY one_bid_per_technician (request_id, technician_id)
);

-- ------------------------------------------------------------------
-- Optional customer rating after a job is completed
-- ------------------------------------------------------------------
CREATE TABLE reviews (
    review_id      INT PRIMARY KEY AUTO_INCREMENT,
    request_id     INT NOT NULL UNIQUE,
    customer_id    INT NOT NULL,
    technician_id  INT NOT NULL,
    rating         TINYINT NOT NULL,
    comment        TEXT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES repair_requests(request_id),
    FOREIGN KEY (customer_id) REFERENCES users(user_id),
    FOREIGN KEY (technician_id) REFERENCES users(user_id)
);

-- ------------------------------------------------------------------
-- Seed data
-- Every seeded account uses the password: password123
-- ------------------------------------------------------------------
INSERT INTO device_types (name) VALUES
    ('Smartphone'), ('Laptop'), ('Desktop'), ('TV'),
    ('Refrigerator'), ('Air Conditioner'), ('Washing Machine'), ('Printer'), ('Other');

INSERT INTO users (first_name, last_name, email, password_hash, phone, user_type, status) VALUES
    ('Platform', 'Admin', 'admin@repairrace.com', '$2y$10$poZNXb8L/1wyf1PkOSpR1OvHN/FB2BJyK/Q41qakL0uZz2Br6G5kO', '01700000000', 'admin', 'active'),
    ('Osman', 'Ahmed', 'osman@example.com', '$2y$10$poZNXb8L/1wyf1PkOSpR1OvHN/FB2BJyK/Q41qakL0uZz2Br6G5kO', '01711111111', 'customer', 'active'),
    ('Nadia', 'Islam', 'nadia@example.com', '$2y$10$poZNXb8L/1wyf1PkOSpR1OvHN/FB2BJyK/Q41qakL0uZz2Br6G5kO', '01722222222', 'customer', 'active'),
    ('Rahim', 'Uddin', 'rahim@example.com', '$2y$10$poZNXb8L/1wyf1PkOSpR1OvHN/FB2BJyK/Q41qakL0uZz2Br6G5kO', '01733333333', 'technician', 'active'),
    ('Karim', 'Sheikh', 'karim@example.com', '$2y$10$poZNXb8L/1wyf1PkOSpR1OvHN/FB2BJyK/Q41qakL0uZz2Br6G5kO', '01744444444', 'technician', 'active'),
    ('Bilal', 'Kabir', 'bilal@example.com', '$2y$10$poZNXb8L/1wyf1PkOSpR1OvHN/FB2BJyK/Q41qakL0uZz2Br6G5kO', '01755555555', 'technician', 'active');

INSERT INTO technician_profiles (technician_id, specialization, experience_years, bio, is_verified, rating, total_reviews, completed_jobs) VALUES
    (4, 'Smartphone & Laptop Repair', 8, 'Certified repair technician covering phones and laptops across the city.', 1, 4.9, 12, 34),
    (5, 'AC & Refrigerator Repair', 6, 'AC and refrigerator specialist, same-day service.', 1, 4.7, 8, 21),
    (6, 'Smartphone Repair', 1, 'New technician getting started on RepairRace.', 0, 0.00, 0, 0);

INSERT INTO repair_requests (customer_id, device_type, issue_description, address, latitude, longitude, urgency, status) VALUES
    (2, 'Smartphone', 'Screen cracked and the touch panel does not respond in the bottom third.', 'Gulshan-2, Dhaka', 23.7925, 90.4078, 'High', 'open'),
    (2, 'Refrigerator', 'Making a loud buzzing noise and not cooling properly.', 'Gulshan-2, Dhaka', 23.7925, 90.4078, 'Medium', 'open');

INSERT INTO bids (request_id, technician_id, service_cost, includes_transport, transport_cost, estimated_time, message, status) VALUES
    (1, 4, 1800.00, 1, 150.00, 'Within 30 minutes', 'I carry screens for this model on hand, can fix on site.', 'pending'),
    (1, 5, 1600.00, 0, 0.00, 'Tomorrow morning', 'Drop it at my shop and I will have it ready same day.', 'pending');
