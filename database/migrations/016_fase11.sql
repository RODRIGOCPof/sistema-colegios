-- =====================================================================
-- Migración Fase 11 — Facturación electrónica (emisión, firma y anulación)
-- =====================================================================

CREATE TABLE IF NOT EXISTS facturacion_series (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    tipo ENUM('boleta', 'factura') NOT NULL,
    serie VARCHAR(10) NOT NULL,
    correlativo INT NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_serie_colegio_tipo_serie (colegio_id, tipo, serie),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comprobantes_electronicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    serie_id INT NOT NULL,
    pago_id INT NOT NULL,
    tipo ENUM('boleta', 'factura') NOT NULL,
    serie VARCHAR(10) NOT NULL,
    correlativo INT NOT NULL,
    numero VARCHAR(25) NOT NULL,
    cliente_documento VARCHAR(15) NOT NULL,
    cliente_nombre VARCHAR(150) NOT NULL,
    fecha_emision DATE NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    moneda CHAR(3) NOT NULL DEFAULT 'PEN',
    estado ENUM('emitido', 'anulado') NOT NULL DEFAULT 'emitido',
    firma CHAR(64) NOT NULL,
    proveedor ENUM('simulado') NOT NULL DEFAULT 'simulado',
    respuesta VARCHAR(120) NULL,
    anulado_por INT NULL,
    anulado_en TIMESTAMP NULL,
    motivo_anulacion VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_factura_numero (colegio_id, tipo, serie, correlativo),
    UNIQUE KEY uk_factura_pago (pago_id),
    INDEX idx_factura_colegio_fecha (colegio_id, fecha_emision),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (serie_id) REFERENCES facturacion_series(id) ON DELETE RESTRICT,
    FOREIGN KEY (pago_id) REFERENCES pagos(id) ON DELETE RESTRICT,
    FOREIGN KEY (anulado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Series iniciales por colegio (idempotente).
INSERT INTO facturacion_series (colegio_id, tipo, serie, correlativo)
SELECT c.id, 'boleta', 'B001', 0 FROM colegios c
WHERE NOT EXISTS (
    SELECT 1 FROM facturacion_series s
    WHERE s.colegio_id = c.id AND s.tipo = 'boleta' AND s.serie = 'B001'
);

INSERT INTO facturacion_series (colegio_id, tipo, serie, correlativo)
SELECT c.id, 'factura', 'F001', 0 FROM colegios c
WHERE NOT EXISTS (
    SELECT 1 FROM facturacion_series s
    WHERE s.colegio_id = c.id AND s.tipo = 'factura' AND s.serie = 'F001'
);

UPDATE modulos SET ruta = 'index.php?r=facturacion' WHERE clave = 'facturacion';

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'facturacion';
