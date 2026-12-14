-- =====================================================================
-- Migración Fase 10 — Presupuesto por partidas y control de ejecución
-- =====================================================================

CREATE TABLE IF NOT EXISTS presupuestos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255) NULL,
    estado ENUM('borrador', 'aprobado', 'cerrado') NOT NULL DEFAULT 'borrador',
    aprobado_por INT NULL,
    aprobado_en TIMESTAMP NULL,
    cerrado_en TIMESTAMP NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_presupuesto_colegio_periodo_nombre (colegio_id, periodo_id, nombre),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE,
    FOREIGN KEY (aprobado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS presupuesto_partidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    presupuesto_id INT NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    monto_aprobado DECIMAL(10,2) NOT NULL,
    notas VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_partida_presupuesto_categoria (presupuesto_id, categoria),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE modulos SET ruta = 'index.php?r=presupuesto' WHERE clave = 'presupuesto';

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'presupuesto';
