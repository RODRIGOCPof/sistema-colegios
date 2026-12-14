-- =====================================================================
-- Migración Fase 8 — Conciliación de pagos y reportes de cobranza
-- =====================================================================

-- Revisión de anomalías detectadas (pagos duplicados, sobrepagos, etc.).
CREATE TABLE IF NOT EXISTS conciliacion_revisiones (
    colegio_id INT NOT NULL,
    clave CHAR(40) NOT NULL,
    tipo VARCHAR(30) NOT NULL,
    revisado_por INT NULL,
    revisado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nota VARCHAR(255) NULL,
    PRIMARY KEY (colegio_id, clave),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (revisado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo 82: Conciliación.
INSERT INTO modulos (clave, nombre, descripcion, color, ruta, orden, activo)
VALUES ('conciliacion', 'Conciliación', 'Detección de pagos duplicados e inconsistencias',
        '#0EA5E9', 'index.php?r=conciliacion', 82, 1)
ON DUPLICATE KEY UPDATE ruta = VALUES(ruta), activo = 1;

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'conciliacion';

-- Los reportes de cobranza usan el módulo «Reportes» ya existente.
