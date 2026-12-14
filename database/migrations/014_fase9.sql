-- =====================================================================
-- Migración Fase 9 — Gastos y caja chica (flujo de egresos)
-- =====================================================================

CREATE TABLE IF NOT EXISTS cajas_chicas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    responsable VARCHAR(120) NULL,
    fondo_inicial DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_caja_colegio_nombre (colegio_id, nombre),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gastos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    caja_chica_id INT NULL,
    usuario_id INT NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    descripcion VARCHAR(180) NOT NULL,
    proveedor VARCHAR(120) NULL,
    comprobante_tipo ENUM('boleta', 'factura', 'recibo', 'otro') NOT NULL DEFAULT 'boleta',
    comprobante_numero VARCHAR(40) NULL,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'yape_plin', 'transferencia', 'tarjeta') NOT NULL DEFAULT 'efectivo',
    fecha_gasto DATE NOT NULL,
    estado ENUM('registrado', 'anulado') NOT NULL DEFAULT 'registrado',
    anulado_por INT NULL,
    anulado_en TIMESTAMP NULL,
    motivo_anulacion VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_gasto_colegio_fecha (colegio_id, fecha_gasto),
    INDEX idx_gasto_colegio_estado (colegio_id, estado),
    INDEX idx_gasto_colegio_categoria (colegio_id, categoria),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE,
    FOREIGN KEY (caja_chica_id) REFERENCES cajas_chicas(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    FOREIGN KEY (anulado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caja_chica_movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    caja_chica_id INT NOT NULL,
    usuario_id INT NOT NULL,
    gasto_id INT NULL,
    tipo ENUM('ingreso', 'egreso') NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    descripcion VARCHAR(180) NOT NULL,
    fecha DATE NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_caja_mov_colegio_fecha (colegio_id, fecha),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (caja_chica_id) REFERENCES cajas_chicas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    FOREIGN KEY (gasto_id) REFERENCES gastos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Caja general por defecto para cada colegio existente.
INSERT INTO cajas_chicas (colegio_id, nombre, fondo_inicial)
SELECT c.id, 'Caja Chica General', 0.00
FROM colegios c
WHERE NOT EXISTS (
    SELECT 1 FROM cajas_chicas cc
    WHERE cc.colegio_id = c.id AND cc.nombre = 'Caja Chica General'
);

-- Rutas y permisos de los módulos 49 y 50.
UPDATE modulos SET ruta = 'index.php?r=gastos' WHERE clave = 'gastos';
UPDATE modulos SET ruta = 'index.php?r=caja_chica' WHERE clave = 'caja_chica';

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave IN ('gastos', 'caja_chica');
