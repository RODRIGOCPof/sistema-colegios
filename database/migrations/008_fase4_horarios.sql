-- =====================================================================
-- Migración Fase 4 (Módulo Horarios)
-- =====================================================================

CREATE TABLE IF NOT EXISTS horarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    curso_docente_id INT NOT NULL,
    dia_semana TINYINT UNSIGNED NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    aula VARCHAR(50) NULL,
    INDEX idx_horario_busqueda (colegio_id, dia_semana, hora_inicio, hora_fin),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (curso_docente_id) REFERENCES curso_docente(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE modulos SET ruta = 'index.php?r=horarios' WHERE clave = 'horarios';

-- Carga académica y horario de ejemplo solo si todavía no existen en colegio 1
INSERT INTO curso_docente (colegio_id, periodo_id, grado_seccion_id, curso_id, docente_id, horas_semana)
SELECT 1, p.id, gs.id, c.id, d.id, 6
FROM periodos_escolares p
JOIN grados_secciones gs ON gs.colegio_id = 1 AND gs.periodo_id = p.id
JOIN cursos c ON c.colegio_id = 1 AND c.codigo = 'MAT'
JOIN docentes d ON d.colegio_id = 1 AND d.dni = '42000001'
WHERE p.colegio_id = 1 AND p.activo = 1
  AND NOT EXISTS (SELECT 1 FROM curso_docente WHERE colegio_id = 1)
ORDER BY gs.id LIMIT 1;

INSERT INTO curso_docente (colegio_id, periodo_id, grado_seccion_id, curso_id, docente_id, horas_semana)
SELECT 1, p.id, gs.id, c.id, d.id, 5
FROM periodos_escolares p
JOIN grados_secciones gs ON gs.colegio_id = 1 AND gs.periodo_id = p.id
JOIN cursos c ON c.colegio_id = 1 AND c.codigo = 'COM'
JOIN docentes d ON d.colegio_id = 1 AND d.dni = '42000002'
WHERE p.colegio_id = 1 AND p.activo = 1
  AND NOT EXISTS (SELECT 1 FROM curso_docente cd WHERE cd.colegio_id = 1 AND cd.curso_id = c.id)
ORDER BY gs.id LIMIT 1;

INSERT INTO horarios (colegio_id, curso_docente_id, dia_semana, hora_inicio, hora_fin, aula)
SELECT 1, cd.id, 1, '08:00:00', '09:30:00', 'Aula 101'
FROM curso_docente cd
JOIN cursos c ON c.id = cd.curso_id AND c.codigo = 'MAT'
WHERE cd.colegio_id = 1
  AND NOT EXISTS (SELECT 1 FROM horarios WHERE colegio_id = 1)
LIMIT 1;

INSERT INTO horarios (colegio_id, curso_docente_id, dia_semana, hora_inicio, hora_fin, aula)
SELECT 1, cd.id, 2, '09:45:00', '11:15:00', 'Aula 101'
FROM curso_docente cd
JOIN cursos c ON c.id = cd.curso_id AND c.codigo = 'COM'
WHERE cd.colegio_id = 1
  AND NOT EXISTS (SELECT 1 FROM horarios WHERE colegio_id = 1 AND dia_semana = 2)
LIMIT 1;
