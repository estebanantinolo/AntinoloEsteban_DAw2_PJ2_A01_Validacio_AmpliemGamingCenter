CREATE DATABASE IF NOT EXISTS gaming_center_pj2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gaming_center_pj2;

CREATE TABLE IF NOT EXISTS gamemasters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nom VARCHAR(50) NOT NULL,
  cognom VARCHAR(50) NOT NULL,
  rol ENUM('administrador','gamemaster','gerente','mantenimiento') NOT NULL DEFAULT 'gamemaster'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(30) NOT NULL UNIQUE,
  tipus ENUM('PC Standard','Simuladors/Consoles','VIP') NOT NULL,
  imagen VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS moduls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sala_id INT NOT NULL,
  nom VARCHAR(40) NOT NULL,
  tipus VARCHAR(40) NOT NULL,
  capacitat TINYINT UNSIGNED NOT NULL CHECK (capacitat > 0),
  FOREIGN KEY (sala_id) REFERENCES sales(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS llocs_joc (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  modul_id INT NULL,
  estado ENUM('operativo','averiado') NOT NULL DEFAULT 'operativo',
  FOREIGN KEY (modul_id) REFERENCES moduls(id) ON DELETE SET NULL,
  INDEX idx_modul_estado (modul_id, estado)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ocupacions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  modul_id INT NOT NULL,
  gamemaster_id INT NULL,
  num_jugadors TINYINT UNSIGNED NOT NULL,
  data_inici DATETIME NOT NULL,
  data_fi DATETIME NULL,
  -- NUB: guardamos las cancelaciones sin borrar el registro de la reserva.
  estado ENUM('reservada','ocupada','finalizada','cancelada') NOT NULL DEFAULT 'ocupada',
  FOREIGN KEY (modul_id) REFERENCES moduls(id),
  FOREIGN KEY (gamemaster_id) REFERENCES gamemasters(id) ON DELETE SET NULL,
  INDEX idx_modul_interval (modul_id, data_inici, data_fi, estado),
  INDEX idx_gamemaster_estado (gamemaster_id, estado)
) ENGINE=InnoDB;

INSERT IGNORE INTO gamemasters (id, username, password, nom, cognom, rol) VALUES
  (1, 'admin', '$2y$10$Zf2Su1UttAqipOjEvmRQhOJ8X4N3TNBQeQmj6ib/dHHcV8uxx5T6O', 'Esteban', 'Administrador', 'administrador'),
  (2, 'nil', '$2y$10$Zf2Su1UttAqipOjEvmRQhOJ8X4N3TNBQeQmj6ib/dHHcV8uxx5T6O', 'Nil', 'Demo', 'gamemaster'),
  (3, 'ivan', '$2y$10$Zf2Su1UttAqipOjEvmRQhOJ8X4N3TNBQeQmj6ib/dHHcV8uxx5T6O', 'Ivan', 'Demo', 'gerente'),
  (4, 'mantenimiento', '$2y$10$Zf2Su1UttAqipOjEvmRQhOJ8X4N3TNBQeQmj6ib/dHHcV8uxx5T6O', 'Personal', 'Mantenimiento', 'mantenimiento');

UPDATE gamemasters
SET password = '$2y$10$Zf2Su1UttAqipOjEvmRQhOJ8X4N3TNBQeQmj6ib/dHHcV8uxx5T6O'
WHERE username IN ('admin', 'nil', 'ivan', 'mantenimiento');

INSERT IGNORE INTO sales (id, nom, tipus, imagen) VALUES
  (1, 'Sala Pikachu', 'PC Standard', 'assets/hoenn.png'),
  (2, 'Sala Bulbasaur', 'PC Standard', NULL),
  (3, 'Sala Charmander', 'PC Standard', NULL),
  (4, 'Sala Squirtle', 'PC Standard', NULL),
  (5, 'Sala Gengar', 'Simuladors/Consoles', NULL),
  (6, 'Sala Eevee', 'Simuladors/Consoles', NULL),
  (7, 'Sala Snorlax', 'Simuladors/Consoles', NULL),
  (8, 'Sala Mewtwo', 'VIP', NULL),
  (9, 'Sala Rayquaza', 'VIP', NULL);

INSERT IGNORE INTO moduls (id, sala_id, nom, tipus, capacitat) VALUES
  (1, 1, 'PC-01 a PC-05', 'Squad / eSports', 5), (2, 1, 'PC-06 a PC-07', 'Duo', 2),
  (3, 1, 'PC-08 a PC-09', 'Duo', 2), (4, 2, 'PC-10 a PC-14', 'Squad / eSports', 5),
  (5, 2, 'PC-15 a PC-16', 'Duo', 2), (6, 2, 'PC-17 a PC-18', 'Duo', 2),
  (7, 3, 'PC-19 a PC-23', 'Squad / eSports', 5), (8, 3, 'PC-24 a PC-25', 'Duo', 2),
  (9, 3, 'PC-26 a PC-27', 'Duo', 2), (10, 3, 'PC-28', 'Solo', 1),
  (11, 3, 'PC-29', 'Solo', 1), (12, 4, 'PC-30 a PC-34', 'Squad / eSports', 5),
  (13, 4, 'PC-35 a PC-36', 'Duo', 2), (14, 4, 'PC-37 a PC-38', 'Duo', 2),
  (15, 4, 'PC-39', 'Solo', 1), (16, 4, 'PC-40', 'Solo', 1),
  (17, 5, 'MND-01 a MND-04', 'Party / Consola', 4), (18, 5, 'SIM-01 a SIM-02', 'Duo', 2),
  (19, 5, 'SIM-03 a SIM-04', 'Duo', 2), (20, 5, 'SIM-05', 'Solo', 1),
  (21, 5, 'SIM-06', 'Solo', 1), (22, 6, 'MND-05 a MND-08', 'Party / Consola', 4),
  (23, 6, 'VR-01 a VR-02', 'Duo VR', 2), (24, 6, 'VR-03 a VR-04', 'Duo VR', 2),
  (25, 6, 'VR-05', 'Solo VR', 1), (26, 6, 'VR-06', 'Solo VR', 1),
  (27, 7, 'MND-09 a MND-12', 'Party / Consola', 4), (28, 7, 'SIM-07 a SIM-08', 'Duo', 2),
  (29, 7, 'SIM-09 a SIM-10', 'Duo', 2), (30, 7, 'SIM-11', 'Solo', 1),
  (31, 7, 'SIM-12', 'Solo', 1), (32, 8, 'VIP-01 a VIP-05', 'Squad / eSports VIP', 5),
  (33, 8, 'VIP-06 a VIP-07', 'Duo VIP', 2), (34, 8, 'VIP-08 a VIP-09', 'Duo VIP', 2),
  (35, 9, 'VIP-10 a VIP-14', 'Squad / eSports VIP', 5), (36, 9, 'VIP-15 a VIP-16', 'Duo VIP', 2),
  (37, 9, 'VIP-17 a VIP-18', 'Duo VIP', 2);

INSERT IGNORE INTO llocs_joc (codigo) VALUES
('PC-01'),('PC-02'),('PC-03'),('PC-04'),('PC-05'),('PC-06'),('PC-07'),('PC-08'),('PC-09'),('PC-10'),
('PC-11'),('PC-12'),('PC-13'),('PC-14'),('PC-15'),('PC-16'),('PC-17'),('PC-18'),('PC-19'),('PC-20'),
('PC-21'),('PC-22'),('PC-23'),('PC-24'),('PC-25'),('PC-26'),('PC-27'),('PC-28'),('PC-29'),('PC-30'),
('PC-31'),('PC-32'),('PC-33'),('PC-34'),('PC-35'),('PC-36'),('PC-37'),('PC-38'),('PC-39'),('PC-40'),('PC-41'),
('MND-01'),('MND-02'),('MND-03'),('MND-04'),('MND-05'),('MND-06'),('MND-07'),('MND-08'),('MND-09'),('MND-10'),('MND-11'),('MND-12'),
('SIM-01'),('SIM-02'),('SIM-03'),('SIM-04'),('SIM-05'),('SIM-06'),('SIM-07'),('SIM-08'),('SIM-09'),('SIM-10'),('SIM-11'),('SIM-12'),
('VR-01'),('VR-02'),('VR-03'),('VR-04'),('VR-05'),('VR-06'),
('VIP-01'),('VIP-02'),('VIP-03'),('VIP-04'),('VIP-05'),('VIP-06'),('VIP-07'),('VIP-08'),('VIP-09'),('VIP-10'),
('VIP-11'),('VIP-12'),('VIP-13'),('VIP-14'),('VIP-15'),('VIP-16'),('VIP-17'),('VIP-18');

-- aqui assignem els llocs inventariats als moduls inicials
UPDATE llocs_joc SET modul_id = 1 WHERE codigo BETWEEN 'PC-01' AND 'PC-05';
UPDATE llocs_joc SET modul_id = 2 WHERE codigo BETWEEN 'PC-06' AND 'PC-07';
UPDATE llocs_joc SET modul_id = 3 WHERE codigo BETWEEN 'PC-08' AND 'PC-09';
UPDATE llocs_joc SET modul_id = 4 WHERE codigo BETWEEN 'PC-10' AND 'PC-14';
UPDATE llocs_joc SET modul_id = 5 WHERE codigo BETWEEN 'PC-15' AND 'PC-16';
UPDATE llocs_joc SET modul_id = 6 WHERE codigo BETWEEN 'PC-17' AND 'PC-18';
UPDATE llocs_joc SET modul_id = 7 WHERE codigo BETWEEN 'PC-19' AND 'PC-23';
UPDATE llocs_joc SET modul_id = 8 WHERE codigo BETWEEN 'PC-24' AND 'PC-25';
UPDATE llocs_joc SET modul_id = 9 WHERE codigo BETWEEN 'PC-26' AND 'PC-27';
UPDATE llocs_joc SET modul_id = 10 WHERE codigo = 'PC-28';
UPDATE llocs_joc SET modul_id = 11 WHERE codigo = 'PC-29';
UPDATE llocs_joc SET modul_id = 12 WHERE codigo BETWEEN 'PC-30' AND 'PC-34';
UPDATE llocs_joc SET modul_id = 13 WHERE codigo BETWEEN 'PC-35' AND 'PC-36';
UPDATE llocs_joc SET modul_id = 14 WHERE codigo BETWEEN 'PC-37' AND 'PC-38';
UPDATE llocs_joc SET modul_id = 15 WHERE codigo = 'PC-39';
UPDATE llocs_joc SET modul_id = 16 WHERE codigo = 'PC-40';
UPDATE llocs_joc SET modul_id = 17 WHERE codigo BETWEEN 'MND-01' AND 'MND-04';
UPDATE llocs_joc SET modul_id = 22 WHERE codigo BETWEEN 'MND-05' AND 'MND-08';
UPDATE llocs_joc SET modul_id = 27 WHERE codigo BETWEEN 'MND-09' AND 'MND-12';
UPDATE llocs_joc SET modul_id = 18 WHERE codigo BETWEEN 'SIM-01' AND 'SIM-02';
UPDATE llocs_joc SET modul_id = 19 WHERE codigo BETWEEN 'SIM-03' AND 'SIM-04';
UPDATE llocs_joc SET modul_id = 20 WHERE codigo = 'SIM-05';
UPDATE llocs_joc SET modul_id = 21 WHERE codigo = 'SIM-06';
UPDATE llocs_joc SET modul_id = 28 WHERE codigo BETWEEN 'SIM-07' AND 'SIM-08';
UPDATE llocs_joc SET modul_id = 29 WHERE codigo BETWEEN 'SIM-09' AND 'SIM-10';
UPDATE llocs_joc SET modul_id = 30 WHERE codigo = 'SIM-11';
UPDATE llocs_joc SET modul_id = 31 WHERE codigo = 'SIM-12';
UPDATE llocs_joc SET modul_id = 23 WHERE codigo BETWEEN 'VR-01' AND 'VR-02';
UPDATE llocs_joc SET modul_id = 24 WHERE codigo BETWEEN 'VR-03' AND 'VR-04';
UPDATE llocs_joc SET modul_id = 25 WHERE codigo = 'VR-05';
UPDATE llocs_joc SET modul_id = 26 WHERE codigo = 'VR-06';
UPDATE llocs_joc SET modul_id = 32 WHERE codigo BETWEEN 'VIP-01' AND 'VIP-05';
UPDATE llocs_joc SET modul_id = 33 WHERE codigo BETWEEN 'VIP-06' AND 'VIP-07';
UPDATE llocs_joc SET modul_id = 34 WHERE codigo BETWEEN 'VIP-08' AND 'VIP-09';
UPDATE llocs_joc SET modul_id = 35 WHERE codigo BETWEEN 'VIP-10' AND 'VIP-14';
UPDATE llocs_joc SET modul_id = 36 WHERE codigo BETWEEN 'VIP-15' AND 'VIP-16';
UPDATE llocs_joc SET modul_id = 37 WHERE codigo BETWEEN 'VIP-17' AND 'VIP-18';
UPDATE llocs_joc SET estado = 'averiado', modul_id = NULL WHERE codigo = 'PC-40';

-- dades de prova per mostrar ocupacions acabadas, en curso y reservadas
INSERT IGNORE INTO ocupacions (id, modul_id, gamemaster_id, num_jugadors, data_inici, data_fi, estado) VALUES
(1, 1, 2, 4, DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY) + INTERVAL 2 HOUR, 'finalizada'),
(2, 5, 3, 2, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 90 MINUTE, 'finalizada'),
(3, 17, 2, 3, DATE_SUB(NOW(), INTERVAL 25 MINUTE), NULL, 'ocupada'),
(4, 32, 2, 4, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY) + INTERVAL 2 HOUR, 'reservada'),
(5, 23, 3, 2, DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY) + INTERVAL 90 MINUTE, 'reservada');