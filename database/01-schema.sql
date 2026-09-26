USE fixflow;
CREATE TABLE users (
 user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(150) NOT NULL UNIQUE,
 display_name VARCHAR(100) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE locations (
 location_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 building VARCHAR(100) NOT NULL,
 floor VARCHAR(20) NOT NULL,
 room VARCHAR(50) NOT NULL,
 description VARCHAR(500) NOT NULL DEFAULT '',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_room (building, floor, room)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE equipment (
 equipment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 asset_code VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 type ENUM('projector','computer','aircon','furniture','network','other') NOT NULL,
 location_id INT UNSIGNED NOT NULL,
 status ENUM('working','broken','maintenance') NOT NULL DEFAULT 'working',
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (location_id) REFERENCES locations(location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE repair_requests (
 request_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 equipment_id INT UNSIGNED NOT NULL,
 title VARCHAR(150) NOT NULL,
 description TEXT NOT NULL,
 equipment_snapshot VARCHAR(200) NOT NULL,
 location_snapshot VARCHAR(200) NOT NULL,
 type_snapshot ENUM('projector','computer','aircon','furniture','network','other') NOT NULL,
 priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
 status ENUM('pending','in_progress','resolved','cancelled') NOT NULL DEFAULT 'pending',
 repair_result TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 resolved_at DATETIME NULL,
 deleted_at DATETIME NULL,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY (user_id) REFERENCES users(user_id),
 FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
 KEY user_status (user_id, deleted_at, status),
 KEY status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE attachments (
 attachment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_id INT UNSIGNED NOT NULL,
 original_name VARCHAR(255) NOT NULL,
 stored_name VARCHAR(80) NOT NULL UNIQUE,
 mime_type VARCHAR(40) NOT NULL,
 file_size INT UNSIGNED NOT NULL,
 uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (request_id) REFERENCES repair_requests(request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE activity_logs (
 log_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NULL,
 request_id INT UNSIGNED NULL,
 action VARCHAR(50) NOT NULL,
 detail VARCHAR(2000) NOT NULL DEFAULT '',
 username_attempt VARCHAR(50) NOT NULL DEFAULT '',
 ip_address VARCHAR(45) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(user_id),
 FOREIGN KEY (request_id) REFERENCES repair_requests(request_id),
 KEY login_window (username_attempt, ip_address, action, created_at),
 KEY request_history (request_id, log_id),
 KEY action_time (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
