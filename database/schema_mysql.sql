-- ServiTech - Esquema MySQL 8 / MariaDB 10.4+ (XAMPP)
-- Importar con phpMyAdmin o:  mysql -u root < database/schema_mysql.sql
CREATE DATABASE IF NOT EXISTS servitech CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE servitech;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    rol ENUM('administrador','empleado','cliente') NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    token_recuperacion CHAR(64) NULL,
    token_expira DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    identificacion VARCHAR(20) NOT NULL UNIQUE,
    telefono VARCHAR(20) NOT NULL,
    correo VARCHAR(150) NULL,
    direccion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_clientes_nombre (nombre),
    INDEX idx_clientes_telefono (telefono),
    CONSTRAINT fk_clientes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE empleados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    especialidad VARCHAR(150) NOT NULL,
    telefono VARCHAR(20) NULL,
    estado ENUM('Disponible','Ocupado','Inactivo') NOT NULL DEFAULT 'Disponible',
    CONSTRAINT fk_empleados_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE servicios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    descripcion VARCHAR(500) NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE solicitudes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT UNSIGNED NOT NULL,
    servicio_id INT UNSIGNED NOT NULL,
    empleado_id INT UNSIGNED NULL,
    fecha DATETIME NOT NULL,
    descripcion TEXT NOT NULL,
    estado ENUM('Pendiente','En proceso','En espera','Finalizada') NOT NULL DEFAULT 'Pendiente',
    prioridad ENUM('Baja','Media','Alta','Urgente') NOT NULL DEFAULT 'Media',
    canal ENUM('Llamada','Mensaje','Presencial','Web') NOT NULL DEFAULT 'Web',
    INDEX idx_solicitudes_estado (estado),
    INDEX idx_solicitudes_cliente (cliente_id),
    INDEX idx_solicitudes_empleado (empleado_id),
    CONSTRAINT fk_sol_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_sol_servicio FOREIGN KEY (servicio_id) REFERENCES servicios(id) ON DELETE RESTRICT,
    CONSTRAINT fk_sol_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE historial (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NULL,
    estado_anterior VARCHAR(20) NULL,
    estado_nuevo VARCHAR(20) NOT NULL,
    comentario VARCHAR(500) NULL,
    fecha DATETIME NOT NULL,
    INDEX idx_historial_solicitud (solicitud_id),
    CONSTRAINT fk_hist_solicitud FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
    CONSTRAINT fk_hist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;
