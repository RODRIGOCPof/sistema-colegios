-- =====================================================================
-- Migración Fase 2 — Solo si ya instalaste la Fase 1.
-- Aplicar: mysql -u USUARIO -p BD < database/migrations/002_fase2.sql
-- (Las instalaciones nuevas ya traen esto dentro de schema.sql)
-- =====================================================================

CREATE TABLE IF NOT EXISTS becas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    tipo ENUM('porcentaje', 'fijo') NOT NULL DEFAULT 'porcentaje',
    valor DECIMAL(10,2) NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alumno_beca (
    alumno_id INT NOT NULL,
    beca_id INT NOT NULL,
    periodo_id INT NOT NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    PRIMARY KEY (alumno_id, beca_id, periodo_id),
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
    FOREIGN KEY (beca_id) REFERENCES becas(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE modulos SET ruta = 'index.php?r=inscripcion' WHERE clave IN ('inscripcion','alumnos');
UPDATE modulos SET ruta = 'index.php?r=matriculas'  WHERE clave IN ('matriculados','libro_matricula');
UPDATE modulos SET ruta = 'index.php?r=cuentas'     WHERE clave = 'pagos';
UPDATE modulos SET ruta = 'index.php?r=academico'   WHERE clave IN ('nivel_academico','carreras_grados','cursos_docentes');
UPDATE modulos SET ruta = 'index.php?r=becas'       WHERE clave IN ('becas','semibecas');

-- Estructura académica de ejemplo (solo si aún no hay grados/secciones).
INSERT INTO grados_secciones (colegio_id, periodo_id, nivel_id, grado, seccion, vacantes)
SELECT tmp.* FROM (
    SELECT 1 AS c, 1 AS p, 1 AS n, 'Inicial 3' AS g, 'A' AS s, 25 AS v UNION ALL
    SELECT 1, 1, 2, '1ro', 'A', 30 UNION ALL
    SELECT 1, 1, 2, '2do', 'A', 30 UNION ALL
    SELECT 1, 1, 2, '3ro', 'B', 30 UNION ALL
    SELECT 1, 1, 3, '1ro', 'A', 35 UNION ALL
    SELECT 1, 1, 3, '4to', 'A', 35
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM grados_secciones WHERE colegio_id = 1);

-- Conceptos de cobro de ejemplo (solo si aún no hay conceptos).
INSERT INTO conceptos_pago (colegio_id, periodo_id, nombre, monto, fecha_vencimiento)
SELECT 1, 1, CONCAT('Matrícula ', YEAR(CURDATE())), 350.00, CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM conceptos_pago WHERE colegio_id = 1);
INSERT INTO conceptos_pago (colegio_id, periodo_id, nombre, monto, fecha_vencimiento)
SELECT 1, 1, CONCAT('Pensión ', MONTHNAME(CURDATE())), 250.00, CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM conceptos_pago WHERE colegio_id = 1 AND nombre LIKE 'Pensión%');
