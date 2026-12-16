-- Pasaje CoDi · esquema MySQL 8 / MariaDB 10.4+  (se aplica con: php app/migrate.php)

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  business_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL DEFAULT '',
  pass_hash VARCHAR(255) NOT NULL,
  pey_bank_id VARCHAR(40) NULL,
  pey_bank_status VARCHAR(20) NULL,
  clabe_last4 CHAR(4) NULL,
  bank_holder VARCHAR(120) NULL,
  google_sub VARCHAR(40) NULL UNIQUE,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Unidades de transporte (combi, camión, mototaxi, taxi colectivo…). Cada una tiene su QR fijo.
CREATE TABLE IF NOT EXISTS units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  code CHAR(12) NOT NULL UNIQUE,         -- público: va en la pegatina y en la página del pasajero
  driver_key CHAR(24) NOT NULL UNIQUE,   -- secreto: abre la pantalla del chofer sin contraseña
  name VARCHAR(80) NOT NULL,
  route VARCHAR(120) NOT NULL DEFAULT '',
  fare DECIMAL(8,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_sync_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  INDEX (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- QR CoDi fijos (sin vencimiento) de cada unidad. Si cambia la tarifa se crea uno nuevo y el anterior se retira.
CREATE TABLE IF NOT EXISTS unit_qrs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id INT UNSIGNED NOT NULL,
  qr_id VARCHAR(40) NOT NULL UNIQUE,
  qr_string TEXT NOT NULL,
  fare DECIMAL(8,2) NOT NULL,
  charged DECIMAL(8,2) NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  INDEX (unit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un pago confirmado por pey = un boleto
CREATE TABLE IF NOT EXISTS tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  tx_id VARCHAR(40) NOT NULL UNIQUE,
  fare DECIMAL(8,2) NOT NULL,
  paid DECIMAL(8,2) NOT NULL,
  paid_at DATETIME NOT NULL,
  INDEX (user_id, paid_at),
  INDEX (unit_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  at DATETIME NOT NULL,
  INDEX (ip, kind, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
