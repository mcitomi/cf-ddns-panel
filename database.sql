-- CREATE DATABASE cf_dns_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cf_dns_db;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(20) NOT NULL UNIQUE
);

INSERT INTO roles (role_name) VALUES ('owner'), ('admin'), ('user');

CREATE TABLE user_statuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    status_name VARCHAR(20) NOT NULL UNIQUE
);

INSERT INTO user_statuses (status_name) VALUES ('active'), ('banned'), ('expired'), ('pending');

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    cf_api_token VARCHAR(255) NOT NULL DEFAULT '',
    role_id INT NOT NULL,
    status_id INT NOT NULL,
    expires_at DATETIME NULL, -- exp datum
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (status_id) REFERENCES user_statuses(id)
);

CREATE TABLE dns_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(10) NOT NULL UNIQUE
);
INSERT INTO dns_types (type_name) VALUES ('A'), ('AAAA'), ('CNAME'), ('MX'), ('TXT');

CREATE TABLE zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    domain_name VARCHAR(255) NOT NULL,
    cf_zone_id VARCHAR(100) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE dns_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_id INT NOT NULL,
    type_id INT NOT NULL,
    record_name VARCHAR(255) NOT NULL,
    cf_record_id VARCHAR(100) NOT NULL,
    is_active TINYINT(1) DEFAULT 0,
    last_known_ip VARCHAR(45),
    is_proxied TINYINT(1) DEFAULT 0,
    FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE CASCADE,
    FOREIGN KEY (type_id) REFERENCES dns_types(id)
);

CREATE TABLE update_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_id INT NOT NULL,
    old_ip VARCHAR(45),
    new_ip VARCHAR(45),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_success TINYINT(1) DEFAULT 1,
    error_message TEXT,
    FOREIGN KEY (record_id) REFERENCES dns_records(id) ON DELETE CASCADE
);