-- Base de datos del Pokémon Lab (laboratorio 6)
-- El sitio crea la base, la tabla y el usuario de prueba solo si no existen, así que importar este archivo es opcional.
-- Sirve para revisar el esquema o para crearlo a mano desde phpMyAdmin (pestaña Importar o SQL).

CREATE DATABASE IF NOT EXISTS pokemon_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pokemon_lab;

-- Los campos de la guía (nombre, apellido y teléfono) más el usuario y la contraseña para iniciar sesión.
-- La contraseña se guarda cifrada con password_hash, por eso necesita 255 caracteres.
CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    telefono VARCHAR(10) NOT NULL,
    usuario VARCHAR(30) NOT NULL,
    clave VARCHAR(255) NOT NULL,
    creado_en DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY usuario_unico (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuario de prueba: test / test
INSERT IGNORE INTO usuarios (nombre, apellido, telefono, usuario, clave, creado_en) VALUES
    ('Ash', 'Ketchum', '60000000', 'test', '$2y$12$4hrZbCFF/.O0iWoMBTSiJ.5G/XS3hYkvHDD25zYjaYTwpWSlR7Y0S', NOW());
