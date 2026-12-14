-- =====================================================================
-- Migración Fase 5 — Portal del apoderado y notificaciones
-- =====================================================================

-- Vinculación opcional de un apoderado con una cuenta de usuario (rol apoderado).
SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'apoderados' AND column_name = 'usuario_id');
SET @sql := IF(@col = 0,
    'ALTER TABLE apoderados ADD COLUMN usuario_id INT NULL AFTER email',
    'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @idx := (SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'apoderados' AND index_name = 'uk_apoderado_usuario');
SET @sql := IF(@idx = 0,
    'CREATE UNIQUE INDEX uk_apoderado_usuario ON apoderados (colegio_id, usuario_id)',
    'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    apoderado_id INT NULL,
    alumno_id INT NULL,
    tipo ENUM('asistencia', 'pago', 'aviso', 'morosidad') NOT NULL DEFAULT 'aviso',
    titulo VARCHAR(120) NOT NULL,
    mensaje TEXT NOT NULL,
    canal ENUM('whatsapp', 'webhook', 'interno') NOT NULL DEFAULT 'whatsapp',
    estado ENUM('pendiente', 'enviado', 'fallido') NOT NULL DEFAULT 'pendiente',
    enviado_en TIMESTAMP NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (apoderado_id) REFERENCES apoderados(id) ON DELETE SET NULL,
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE modulos SET ruta = 'index.php?r=portal'         WHERE clave = 'portal_apoderados';
UPDATE modulos SET ruta = 'index.php?r=notificaciones' WHERE clave = 'notificaciones';
