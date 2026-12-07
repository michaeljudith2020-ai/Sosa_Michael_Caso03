-- Importar una vez en una instalacion limpia.
SET NAMES utf8mb4;
SET time_zone = '-05:00';
CREATE DATABASE IF NOT EXISTS caso03_almacen_michael CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE caso03_almacen_michael;

CREATE TABLE cuentas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(32) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL,
    rol ENUM('solicitante','almacenero') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE insumos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(16) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    stock INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitante_id INT UNSIGNED NOT NULL,
    area VARCHAR(80) NOT NULL,
    estado ENUM('pendiente','confirmado') NOT NULL DEFAULT 'pendiente',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmado_en DATETIME NULL,
    confirmado_por INT UNSIGNED NULL,
    FOREIGN KEY (solicitante_id) REFERENCES cuentas(id),
    FOREIGN KEY (confirmado_por) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_pedido (
    pedido_id INT UNSIGNED NOT NULL,
    insumo_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    PRIMARY KEY (pedido_id, insumo_id),
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    FOREIGN KEY (insumo_id) REFERENCES insumos(id),
    CHECK (cantidad > 0)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    insumo_id INT UNSIGNED NOT NULL,
    pedido_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    saldo_anterior INT UNSIGNED NOT NULL,
    saldo_final INT UNSIGNED NOT NULL,
    registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_salida_insumo (pedido_id, insumo_id),
    KEY ix_kardex (insumo_id, id),
    FOREIGN KEY (insumo_id) REFERENCES insumos(id),
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
    CHECK (cantidad > 0 AND saldo_anterior >= cantidad AND saldo_final = saldo_anterior - cantidad)
) ENGINE=InnoDB;

INSERT INTO cuentas (usuario,nombre,clave_hash,rol) VALUES
('solicitante','Lucia Ramos','$2y$12$/Uo85Ih2We1R7ym9HKN8o.75FCGPlnwsFsj2KVr.RA1qXN0rZeJMW','solicitante'),
('almacenero','Mario Torres','$2y$12$/Uo85Ih2We1R7ym9HKN8o.75FCGPlnwsFsj2KVr.RA1qXN0rZeJMW','almacenero'),
('solicitante2','Paula Soto','$2y$12$/Uo85Ih2We1R7ym9HKN8o.75FCGPlnwsFsj2KVr.RA1qXN0rZeJMW','solicitante');

INSERT INTO insumos (codigo,nombre,stock) VALUES
('C-01','Cuadernos',8),
('CT-04','Cinta adhesiva',2);
