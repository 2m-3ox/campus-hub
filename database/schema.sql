-- Campus Hub database schema and demo data
-- Import this file into an empty MySQL / MariaDB database (phpMyAdmin > Import).

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    role        ENUM('student','admin') NOT NULL DEFAULT 'student',
    profile_pic VARCHAR(255)  NOT NULL DEFAULT '',
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rooms (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    image      VARCHAR(255) NOT NULL DEFAULT '',
    location   VARCHAR(150) NOT NULL DEFAULT '',
    capacity   INT          NOT NULL DEFAULT 30,
    status     ENUM('available','unavailable') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    room_id    INT          NOT NULL,
    date       DATE         NOT NULL,
    start_time TIME         NOT NULL,
    end_time   TIME         NOT NULL,
    purpose    VARCHAR(255) NOT NULL DEFAULT '',
    status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    seen       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_room_date (room_id, date),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reports (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    title       VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT         NOT NULL,
    image       VARCHAR(255) NOT NULL DEFAULT '',
    status      ENUM('open','pending','resolved') NOT NULL DEFAULT 'open',
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS feedback (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    subject    VARCHAR(255) NOT NULL DEFAULT '',
    message    TEXT         NOT NULL,
    image      VARCHAR(255) NOT NULL DEFAULT '',
    rating     TINYINT      NOT NULL DEFAULT 5,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempted_at),
    INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NULL,
    action     VARCHAR(50)  NOT NULL,
    details    VARCHAR(255) NOT NULL DEFAULT '',
    ip         VARCHAR(45)  NOT NULL DEFAULT '',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demo accounts (change or delete these after deploying):
--   admin@campushub.demo   / Admin@2026
--   student@campushub.demo / Student@2026
INSERT INTO users (name, email, password, role) VALUES
('Campus Admin', 'admin@campushub.demo', '$2y$10$00QMcW23iZ.onJ81cP7/tOyK3AsTGi.fEHDawP8aZkexjYTcOjVre', 'admin'),
('Demo Student', 'student@campushub.demo', '$2y$10$C1LIUOjtUL2FP9SnbbZpveaEyf9ZXVyiBKsGOP2xnpl38Muz2Clbe', 'student');

INSERT INTO rooms (name, image, location, capacity) VALUES
('Tower Block - Room 101',            'assets/room_pics/room_1.svg', 'Tower Block',    30),
('Academic Block - Room R101',        'assets/room_pics/room_2.svg', 'Academic Block', 30),
('Library - Level UG - group pod 1',  'assets/room_pics/room_3.svg', 'Library',        30),
('Academic Block - Level 1 - R101',   'assets/room_pics/room_4.svg', 'Academic Block', 30),
('Academic Block - Level 2 - R201',   'assets/room_pics/room_5.svg', 'Academic Block', 30),
('Tower Block - Level 1 - T101',      'assets/room_pics/room_6.svg', 'Tower Block',    30),
('Tower Block - Level 2 - T201',      'assets/room_pics/room_7.svg', 'Tower Block',    30),
('Library - Level UG - Group Pod 2',  'assets/room_pics/room_8.svg', 'Library',        30),
('Library - Level UG - Meeting Room', 'assets/room_pics/room_9.svg', 'Library',        30);
