-- =====================================================================
-- Migración Fase 4 (Módulo Notas): evaluaciones, calificaciones y boletines
-- =====================================================================

CREATE TABLE IF NOT EXISTS evaluaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    curso_docente_id INT NOT NULL,
    bimestre TINYINT UNSIGNED NOT NULL,
    titulo VARCHAR(120) NOT NULL,
    peso DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    fecha DATE NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (curso_docente_id) REFERENCES curso_docente(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    evaluacion_id INT NOT NULL,
    matricula_id INT NOT NULL,
    nota DECIMAL(5,2) NOT NULL,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_nota (evaluacion_id, matricula_id),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluacion_id) REFERENCES evaluaciones(id) ON DELETE CASCADE,
    FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE modulos SET ruta = 'index.php?r=evaluaciones' WHERE clave = 'evaluaciones';
UPDATE modulos SET ruta = 'index.php?r=notas'        WHERE clave = 'notas';
UPDATE modulos SET ruta = 'index.php?r=boletines'    WHERE clave = 'boletines';
UPDATE modulos SET ruta = 'index.php?r=boletines'    WHERE clave = 'disenador_certificados';
