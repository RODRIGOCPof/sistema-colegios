-- =====================================================================
-- Migración Fase 3 — Asistencia QR + tiempo real
-- Aplicar: mysql -u USUARIO -p BD < database/migrations/003_fase3.sql
-- (Las instalaciones nuevas ya traen esto en schema.sql)
-- =====================================================================

-- ALTER condicional (MySQL no soporta ADD COLUMN IF NOT EXISTS)
SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'colegios' AND column_name = 'api_token');
SET @sql := IF(@col = 0,
    'ALTER TABLE colegios ADD COLUMN api_token CHAR(64) NULL UNIQUE AFTER subdominio',
    'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

UPDATE colegios SET api_token = SHA2(CONCAT(id, '-', subdominio, '-', RAND()), 256)
WHERE api_token IS NULL;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'asistencias' AND column_name = 'usuario_id');
SET @sql := IF(@col = 0,
    'ALTER TABLE asistencias ADD COLUMN usuario_id INT NULL AFTER observacion',
    'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS asistencia_config (
    colegio_id INT PRIMARY KEY,
    hora_limite TIME NOT NULL DEFAULT '08:00:00',
    tolerancia_minutos INT NOT NULL DEFAULT 10,
    notificar TINYINT(1) DEFAULT 1,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO asistencia_config (colegio_id, hora_limite, tolerancia_minutos, notificar)
SELECT id, '08:00:00', 10, 1 FROM colegios
WHERE NOT EXISTS (SELECT 1 FROM asistencia_config ac WHERE ac.colegio_id = colegios.id);

UPDATE modulos SET ruta = 'index.php?r=asistencia' WHERE clave = 'asistencia_alumnos';
UPDATE modulos SET ruta = 'index.php?r=asistencia/porteria' WHERE clave IN ('qr_asistencia','control_ingreso');
UPDATE modulos SET ruta = 'index.php?r=asistencia/carnets' WHERE clave IN ('config_carnes','imprimir_carnes');
