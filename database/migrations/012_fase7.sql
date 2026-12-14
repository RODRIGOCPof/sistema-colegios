-- =====================================================================
-- Migración Fase 7 — Avisos por vencimiento y comprobantes PDF
-- =====================================================================

-- El historial debe soportar el nuevo tipo "vencimiento".
ALTER TABLE notificaciones
    MODIFY COLUMN tipo ENUM('asistencia', 'pago', 'aviso', 'morosidad', 'vencimiento')
    NOT NULL DEFAULT 'aviso';

-- Tipo de recordatorio: morosidad (saldo) o vencimiento (fecha).
SET @col := (SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'recordatorio_envios' AND column_name = 'tipo');
SET @sql := IF(@col = 0,
    'ALTER TABLE recordatorio_envios ADD COLUMN tipo ENUM("morosidad","vencimiento") NOT NULL DEFAULT "morosidad" AFTER periodo_id',
    'SELECT 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

ALTER TABLE recordatorio_envios
    MODIFY COLUMN tipo ENUM('morosidad', 'vencimiento') NOT NULL DEFAULT 'morosidad';

-- La llave primaria incluye el tipo para no mezclar ambos recordatorios.
ALTER TABLE recordatorio_envios DROP PRIMARY KEY,
    ADD PRIMARY KEY (colegio_id, apoderado_id, periodo_id, tipo);

-- Módulo "Control de PDF" apunta a los comprobantes.
UPDATE modulos SET ruta = 'index.php?r=comprobantes' WHERE clave = 'control_pdf';

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'director' AS rol UNION ALL SELECT 'secretaria' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'control_pdf';
