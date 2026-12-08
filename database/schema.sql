-- Base de datos inicial de CoreSound (MySQL/MariaDB).
CREATE DATABASE IF NOT EXISTS coresound
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE coresound;

-- Usuarios; las contraseñas se guardan usando password_hash() desde PHP.
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catálogo administrable mediante la API PHP.
CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT '../ImagesWeb/producto1.png',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Mensajes recibidos desde el formulario de soporte.
CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    sender_email VARCHAR(254) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Datos iniciales para demostrar el catálogo; se insertan una sola vez.
INSERT INTO products (name, description, price, image_path)
SELECT 'Studio Reference', 'Sonido equilibrado para escucha y trabajo de estudio.', 129.00, '../ImagesWeb/producto1.png'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Studio Reference');
INSERT INTO products (name, description, price, image_path)
SELECT 'Monitor One', 'Monitorización cómoda con respuesta detallada.', 189.00, '../ImagesWeb/producto1.png'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Monitor One');
INSERT INTO products (name, description, price, image_path)
SELECT 'Creator System', 'Equipo de audio para grabación doméstica y creación.', 249.00, '../ImagesWeb/producto1.png'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Creator System');
