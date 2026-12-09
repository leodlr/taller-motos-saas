-- ============================================================================
-- Proyecto: Plataforma SaaS Multi-Taller de Control de Órdenes de Trabajo e
--           Inventario de Repuestos para Talleres de Motos (versión 3)
-- Institución: Universidad Autónoma Juan Misael Saracho (UAJMS) — Taller I
-- Motor: MySQL 8.x / MariaDB 10.4+ (InnoDB, utf8mb4_unicode_ci) — 3FN
--
-- ARQUITECTURA MULTI-TENANT (una sola base de datos, aislamiento por taller):
--   * `talleres` es el inquilino (tenant). Cada taller tiene su propia copia lógica
--     de la aplicación: usuarios, clientes, motos, repuestos, órdenes, cobros y caja.
--   * Toda tabla de negocio lleva `id_taller` y las claves únicas (CI, placa, código,
--     username, correlativos) son únicas POR TALLER, no globales.
--   * Las relaciones entre tablas usan claves foráneas compuestas (id_taller, id_x),
--     por lo que la propia base de datos impide mezclar datos de talleres distintos.
--
-- BASE DE DATOS INDEPENDIENTE de la versión 1 (taller_motos_db): no se combinan.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS taller_saas_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE taller_saas_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS movimientos_caja;
DROP TABLE IF EXISTS cobros;
DROP TABLE IF EXISTS solicitudes_repuestos;
DROP TABLE IF EXISTS detalle_repuestos;
DROP TABLE IF EXISTS ordenes_trabajo;
DROP TABLE IF EXISTS repuestos;
DROP TABLE IF EXISTS motos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS talleres;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 0. TABLA: talleres (inquilino / empresa)
-- ============================================================================
CREATE TABLE talleres (
    id_taller INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    slug VARCHAR(40) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_talleres_slug UNIQUE (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 1. TABLA: usuarios (ADMIN y MECANICO de cada taller + datos extra del personal)
-- ============================================================================
CREATE TABLE usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('ADMIN', 'MECANICO') NOT NULL DEFAULT 'MECANICO',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ci VARCHAR(20) NULL,
    telefono VARCHAR(25) NULL,
    direccion VARCHAR(200) NULL,
    fecha_nacimiento DATE NULL,
    email VARCHAR(100) NULL,
    especialidad VARCHAR(80) NULL,
    fecha_contratacion DATE NULL,
    foto VARCHAR(255) NULL,
    CONSTRAINT uq_usuarios_taller_username UNIQUE (id_taller, username),
    CONSTRAINT uq_usuarios_taller_ci UNIQUE (id_taller, ci),
    CONSTRAINT uq_usuarios_taller_id UNIQUE (id_taller, id_usuario),
    CONSTRAINT fk_usuarios_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. TABLA: clientes
-- ============================================================================
CREATE TABLE clientes (
    id_cliente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    ci VARCHAR(20) NOT NULL,
    nombre_completo VARCHAR(120) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_clientes_taller_ci UNIQUE (id_taller, ci),
    CONSTRAINT uq_clientes_taller_id UNIQUE (id_taller, id_cliente),
    CONSTRAINT fk_clientes_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. TABLA: motos
-- ============================================================================
CREATE TABLE motos (
    id_moto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    id_cliente INT UNSIGNED NOT NULL,
    placa VARCHAR(15) NOT NULL,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(60) NOT NULL,
    anio SMALLINT UNSIGNED NOT NULL,
    color VARCHAR(30) NOT NULL,
    foto VARCHAR(255) NULL,
    CONSTRAINT uq_motos_taller_placa UNIQUE (id_taller, placa),
    CONSTRAINT uq_motos_taller_id UNIQUE (id_taller, id_moto),
    CONSTRAINT fk_motos_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_motos_cliente FOREIGN KEY (id_taller, id_cliente)
        REFERENCES clientes (id_taller, id_cliente) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TABLA: repuestos
-- ============================================================================
CREATE TABLE repuestos (
    id_repuesto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    codigo VARCHAR(30) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    foto VARCHAR(255) NULL,
    CONSTRAINT uq_repuestos_taller_codigo UNIQUE (id_taller, codigo),
    CONSTRAINT uq_repuestos_taller_id UNIQUE (id_taller, id_repuesto),
    CONSTRAINT chk_repuestos_precio CHECK (precio_unitario >= 0),
    CONSTRAINT chk_repuestos_stock CHECK (stock_actual >= 0),
    CONSTRAINT chk_repuestos_minimo CHECK (stock_minimo >= 0),
    CONSTRAINT fk_repuestos_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. TABLA: ordenes_trabajo (correlativo OT-AAAA-NNNN independiente por taller)
-- ============================================================================
CREATE TABLE ordenes_trabajo (
    id_orden INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    codigo_correlativo VARCHAR(20) NOT NULL,
    id_moto INT UNSIGNED NOT NULL,
    id_mecanico INT UNSIGNED NOT NULL,
    fecha_ingreso DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega DATETIME NULL,
    falla_reportada TEXT NOT NULL,
    diagnostico TEXT NULL,
    costo_mano_obra DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    estado ENUM('Recibida', 'En diagnóstico', 'En reparación', 'Lista para entrega', 'Entregada')
        NOT NULL DEFAULT 'Recibida',
    CONSTRAINT uq_ordenes_taller_correlativo UNIQUE (id_taller, codigo_correlativo),
    CONSTRAINT uq_ordenes_taller_id UNIQUE (id_taller, id_orden),
    CONSTRAINT chk_ordenes_mano_obra CHECK (costo_mano_obra >= 0),
    CONSTRAINT chk_ordenes_total CHECK (total >= 0),
    CONSTRAINT fk_ordenes_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ordenes_moto FOREIGN KEY (id_taller, id_moto)
        REFERENCES motos (id_taller, id_moto) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ordenes_mecanico FOREIGN KEY (id_taller, id_mecanico)
        REFERENCES usuarios (id_taller, id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_ordenes_taller_estado (id_taller, estado),
    INDEX idx_ordenes_taller_fecha (id_taller, fecha_ingreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. TABLA: detalle_repuestos (el taller se hereda de la orden: id_orden -> id_taller)
-- ============================================================================
CREATE TABLE detalle_repuestos (
    id_detalle INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_orden INT UNSIGNED NOT NULL,
    id_repuesto INT UNSIGNED NOT NULL,
    cantidad INT NOT NULL,
    precio_aplicado DECIMAL(10, 2) NOT NULL,
    CONSTRAINT chk_detalle_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_precio CHECK (precio_aplicado >= 0),
    CONSTRAINT fk_detalle_orden FOREIGN KEY (id_orden)
        REFERENCES ordenes_trabajo (id_orden) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalle_repuesto FOREIGN KEY (id_repuesto)
        REFERENCES repuestos (id_repuesto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. TABLA: solicitudes_repuestos (buzón: el mecánico solicita, el admin atiende)
-- ============================================================================
CREATE TABLE solicitudes_repuestos (
    id_solicitud INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    id_mecanico INT UNSIGNED NOT NULL,
    id_orden INT UNSIGNED NULL,
    id_repuesto INT UNSIGNED NULL,
    descripcion VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL,
    nota VARCHAR(255) NULL,
    estado ENUM('Pendiente', 'Atendida', 'Rechazada') NOT NULL DEFAULT 'Pendiente',
    respuesta VARCHAR(255) NULL,
    fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_respuesta DATETIME NULL,
    CONSTRAINT chk_solicitud_cantidad CHECK (cantidad > 0),
    CONSTRAINT fk_solicitud_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_solicitud_mecanico FOREIGN KEY (id_taller, id_mecanico)
        REFERENCES usuarios (id_taller, id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_solicitud_orden FOREIGN KEY (id_orden)
        REFERENCES ordenes_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_solicitud_repuesto FOREIGN KEY (id_repuesto)
        REFERENCES repuestos (id_repuesto) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_solicitudes_taller_estado (id_taller, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. TABLA: cobros (cobro confirmado por el ADMIN al entregar; recibo REC-AAAA-NNNN por taller)
-- ============================================================================
CREATE TABLE cobros (
    id_cobro INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    codigo_recibo VARCHAR(20) NOT NULL,
    id_orden INT UNSIGNED NOT NULL,
    id_admin INT UNSIGNED NOT NULL,
    metodo ENUM('EFECTIVO', 'QR') NOT NULL,
    referencia VARCHAR(100) NULL,
    monto DECIMAL(10, 2) NOT NULL,
    fecha_cobro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_cobros_taller_recibo UNIQUE (id_taller, codigo_recibo),
    CONSTRAINT uq_cobros_orden UNIQUE (id_orden),
    CONSTRAINT chk_cobros_monto CHECK (monto >= 0),
    CONSTRAINT fk_cobros_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cobros_orden FOREIGN KEY (id_taller, id_orden)
        REFERENCES ordenes_trabajo (id_taller, id_orden) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cobros_admin FOREIGN KEY (id_taller, id_admin)
        REFERENCES usuarios (id_taller, id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_cobros_taller_fecha (id_taller, fecha_cobro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. TABLA: movimientos_caja (ingresos y egresos, siempre confirmados por el ADMIN)
-- ============================================================================
CREATE TABLE movimientos_caja (
    id_movimiento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_taller INT UNSIGNED NOT NULL,
    tipo ENUM('INGRESO', 'EGRESO') NOT NULL,
    metodo ENUM('EFECTIVO', 'QR') NOT NULL,
    concepto VARCHAR(150) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_cobro INT UNSIGNED NULL,
    id_usuario INT UNSIGNED NOT NULL,
    CONSTRAINT uq_movimientos_cobro UNIQUE (id_cobro),
    CONSTRAINT chk_movimientos_monto CHECK (monto > 0),
    CONSTRAINT fk_movimientos_taller FOREIGN KEY (id_taller)
        REFERENCES talleres (id_taller) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_cobro FOREIGN KEY (id_cobro)
        REFERENCES cobros (id_cobro) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_usuario FOREIGN KEY (id_taller, id_usuario)
        REFERENCES usuarios (id_taller, id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_movimientos_taller_fecha (id_taller, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS DE DEMOSTRACIÓN: taller "demo" (id_taller = 1)
--   Los talleres que se registren desde el portal arrancan LIMPIOS (solo su ADMIN).
--   Credenciales del taller demo (enlace: index.php?r=login&t=demo):
--     admin     -> admin123
--     mecanico1 / mecanico2 -> mecanico123
-- ============================================================================

INSERT INTO talleres (id_taller, nombre, slug, activo, fecha_registro) VALUES
(1, 'Taller Demo Motos', 'demo', 1, '2026-10-01 08:00:00');

INSERT INTO usuarios (id_taller, nombre, username, password_hash, rol, activo, ci, telefono, direccion, fecha_nacimiento, email, especialidad, fecha_contratacion) VALUES
(1, 'Administrador del Taller', 'admin', '$2y$10$jHtYJeb9ZCL4wRe5Qd4JuOUIKy5ywA0TCx9IcpSUdmkVjXVkejFrm', 'ADMIN', 1,
    '4521876', '72000001', 'Av. Las Américas #123, Zona Central', '1985-03-14', 'admin@tallerdemo.bo', 'Administración y atención al cliente', '2020-01-10'),
(1, 'Carlos Mendoza', 'mecanico1', '$2y$10$e.wkjGg2QF/BWxZPdJ4zv.hWrqzLUVedIxZpWNgbni0Ajd6Qv1HVW', 'MECANICO', 1,
    '6123450', '71234567', 'Calle Bolívar #45, Barrio Petrolero', '1992-07-21', 'carlos.mendoza@tallerdemo.bo', 'Motores y transmisión', '2022-02-01'),
(1, 'Luis Fernández', 'mecanico2', '$2y$10$e.wkjGg2QF/BWxZPdJ4zv.hWrqzLUVedIxZpWNgbni0Ajd6Qv1HVW', 'MECANICO', 1,
    '7345612', '76543210', 'Av. Circunvalación #890, Barrio Norte', '1996-11-05', 'luis.fernandez@tallerdemo.bo', 'Sistema eléctrico y frenos', '2023-06-15');

INSERT INTO clientes (id_taller, ci, nombre_completo, telefono, fecha_registro) VALUES
(1, '7145820', 'Juan Carlos Rojas', '72914501', '2026-10-12 09:15:00'),
(1, '5823411', 'María Elena Paredes', '71893210', '2026-10-20 14:30:00'),
(1, '6490123', 'Roberto Arce Mamani', '76120455', '2026-11-03 10:05:00'),
(1, '8312456', 'Diego Armando Soto', '74509812', '2026-11-15 16:40:00');

INSERT INTO motos (id_taller, id_cliente, placa, marca, modelo, anio, color) VALUES
(1, 1, '4821-ABC', 'Honda', 'CG 150 Titan', 2021, 'Rojo'),
(1, 2, '5310-TJA', 'Yamaha', 'YBR 125Z', 2022, 'Azul'),
(1, 3, '3904-KLP', 'Suzuki', 'GN 125', 2020, 'Negro'),
(1, 4, '6122-YCB', 'Bajaj', 'Boxer BM 150', 2023, 'Negro/Gris'),
(1, 1, '5190-MTR', 'Haojue', 'NK 150', 2024, 'Blanco');

-- Incluye repuestos en stock normal y en stock crítico (stock_actual <= stock_minimo)
INSERT INTO repuestos (id_taller, codigo, nombre, precio_unitario, stock_actual, stock_minimo) VALUES
(1, 'REP-001', 'Aceite de Motor 4T 20W-50 (1L)', 55.00, 18, 6),
(1, 'REP-002', 'Bujía NGK DPR8EA-9', 28.00, 4, 5),
(1, 'REP-003', 'Kit de Arrastre Completo 150cc', 165.00, 3, 3),
(1, 'REP-004', 'Pastillas de Freno Delantero', 45.00, 12, 4),
(1, 'REP-005', 'Filtro de Aire Estándar', 35.00, 2, 5),
(1, 'REP-006', 'Cámara Reforzada Aro 18', 40.00, 9, 4),
(1, 'REP-007', 'Cable de Embrague Universal', 30.00, 1, 4),
(1, 'REP-008', 'Foco Halógeno Faro Delantero 12V', 25.00, 10, 3);

INSERT INTO ordenes_trabajo (
    id_taller, codigo_correlativo, id_moto, id_mecanico, fecha_ingreso, fecha_entrega,
    falla_reportada, diagnostico, costo_mano_obra, total, estado
) VALUES
(1, 'OT-2026-0001', 1, 2, '2026-11-10 08:45:00', '2026-11-10 15:20:00',
    'Mantenimiento preventivo general y ruido en la cadena de transmisión.',
    'Cambio de aceite 20W-50, reemplazo de kit de arrastre y tensado de cadena.',
    80.00, 300.00, 'Entregada'),
(1, 'OT-2026-0002', 2, 3, '2026-11-14 09:30:00', '2026-11-14 17:00:00',
    'Freno delantero largo y dificultad al encender en frío.',
    'Cambio de pastillas delanteras, reemplazo de bujía NGK y limpieza de carburador.',
    70.00, 143.00, 'Entregada'),
(1, 'OT-2026-0003', 3, 2, '2026-11-22 10:15:00', NULL,
    'Pérdida de potencia en subida y cable de embrague duro.',
    'Filtro de aire obstruido y cable de embrague deshilachado. En proceso de cambio.',
    60.00, 125.00, 'En reparación'),
(1, 'OT-2026-0004', 4, 3, '2026-11-24 08:30:00', NULL,
    'Pinchazo en rueda trasera y foco delantero quemado.',
    NULL, 0.00, 0.00, 'Recibida');

-- Los subtotales coinciden exactamente con ordenes_trabajo.total
INSERT INTO detalle_repuestos (id_orden, id_repuesto, cantidad, precio_aplicado) VALUES
(1, 1, 1, 55.00),
(1, 3, 1, 165.00),
(2, 4, 1, 45.00),
(2, 2, 1, 28.00),
(3, 5, 1, 35.00),
(3, 7, 1, 30.00);

-- Cobros de las dos órdenes entregadas (recibos independientes por taller) y su ingreso en caja
INSERT INTO cobros (id_taller, codigo_recibo, id_orden, id_admin, metodo, referencia, monto, fecha_cobro) VALUES
(1, 'REC-2026-0001', 1, 1, 'EFECTIVO', NULL, 300.00, '2026-11-10 15:20:00'),
(1, 'REC-2026-0002', 2, 1, 'QR', 'TX-20261114-0007', 143.00, '2026-11-14 17:00:00');

INSERT INTO movimientos_caja (id_taller, tipo, metodo, concepto, monto, fecha, id_cobro, id_usuario) VALUES
(1, 'INGRESO', 'EFECTIVO', 'Cobro OT-2026-0001 (REC-2026-0001)', 300.00, '2026-11-10 15:20:00', 1, 1),
(1, 'EGRESO',  'EFECTIVO', 'Compra de lubricantes y paños', 120.00, '2026-11-12 10:30:00', NULL, 1),
(1, 'INGRESO', 'QR',       'Cobro OT-2026-0002 (REC-2026-0002)', 143.00, '2026-11-14 17:00:00', 2, 1);
