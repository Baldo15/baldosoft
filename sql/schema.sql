-- ============================================================
--  Balosoft · Esquema de base de datos
--  Ejecutar en phpMyAdmin o en la consola de MySQL.
-- ============================================================

CREATE DATABASE IF NOT EXISTS balosoft
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE balosoft;

CREATE TABLE IF NOT EXISTS usuarios (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(120)  NOT NULL,
    usuario        VARCHAR(60)   NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    activo         TINYINT(1)    NOT NULL DEFAULT 1,
    ultimo_acceso  DATETIME      NULL,
    creado_en      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_usuario (usuario),
    UNIQUE KEY uk_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Usuario administrador por defecto.
-- Credenciales:  usuario = admin   /   contraseña = admin123
-- (El hash fue generado con password_hash() y PASSWORD_DEFAULT / bcrypt.)
-- ¡Cambia la contraseña después del primer inicio de sesión!
INSERT INTO usuarios (nombre, usuario, email, password_hash, activo)
VALUES (
    'Administrador',
    'admin',
    'admin@balosoft.local',
    '$2y$12$Up8TlM2Fjwlg6EvG4nM/x.bM6yLA6l7lbzoZs4fFb8CsccJutqBKS',
    1
)
ON DUPLICATE KEY UPDATE usuario = usuario;
