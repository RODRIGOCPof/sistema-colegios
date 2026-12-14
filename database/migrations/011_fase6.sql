-- =====================================================================
-- Migración Fase 6 — Recordatorios de morosidad y panel de monitoreo
-- =====================================================================

-- Control de anti-spam: un recordatorio por apoderado/periodo cada N días.
CREATE TABLE IF NOT EXISTS recordatorio_envios (
    colegio_id INT NOT NULL,
    apoderado_id INT NOT NULL,
    periodo_id INT NOT NULL,
    ultimo_envio DATE NOT NULL,
    PRIMARY KEY (colegio_id, apoderado_id, periodo_id),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (apoderado_id) REFERENCES apoderados(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nuevo módulo del panel (81) y permisos para roles de gestión.
INSERT INTO modulos (clave, nombre, descripcion, color, ruta, orden, activo)
VALUES ('monitoreo', 'Monitoreo', 'Estado del sistema y eventos en tiempo real', '#0EA5E9', 'index.php?r=monitoreo', 81, 1)
ON DUPLICATE KEY UPDATE ruta = VALUES(ruta), activo = 1;

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT 'superadmin', id FROM modulos WHERE clave = 'monitoreo';
INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT 'director', id FROM modulos WHERE clave = 'monitoreo';
