CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  failed TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS slots (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slot_date DATE NOT NULL,
  slot_time TIME NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_slot (slot_date, slot_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slot_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  company VARCHAR(150) NOT NULL,
  phone VARCHAR(16) NOT NULL,
  email VARCHAR(150) NULL,
  mode ENUM('online','offline') NOT NULL,
  status ENUM('pending','approved','rejected','released','cancelled') NOT NULL DEFAULT 'pending',
  google_event_id VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  -- Holds the slot id only while the booking is live, so one slot can have only one live booking.
  active_slot INT UNSIGNED AS (IF(status IN ('pending','approved'), slot_id, NULL)) VIRTUAL,
  UNIQUE KEY uq_active (active_slot),
  KEY idx_phone (phone),
  FOREIGN KEY (slot_id) REFERENCES slots(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
