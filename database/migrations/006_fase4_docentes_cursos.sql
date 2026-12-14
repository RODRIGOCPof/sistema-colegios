-- =====================================================================
-- Migración Fase 4 (Docentes, Cursos y Carga Académica)
-- =====================================================================

CREATE TABLE IF NOT EXISTS docentes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    usuario_id INT NULL,
    dni VARCHAR(15) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    especialidad VARCHAR(100) NULL,
    telefono VARCHAR(20) NULL,
    email VARCHAR(120) NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_docente_colegio_dni (colegio_id, dni),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cursos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    nivel_id INT NULL,
    codigo VARCHAR(20) NULL,
    nombre VARCHAR(100) NOT NULL,
    area VARCHAR(80) NULL,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (nivel_id) REFERENCES niveles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS curso_docente (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    grado_seccion_id INT NOT NULL,
    curso_id INT NOT NULL,
    docente_id INT NOT NULL,
    horas_semana TINYINT UNSIGNED NOT NULL DEFAULT 2,
    UNIQUE KEY uk_curso_seccion (periodo_id, grado_seccion_id, curso_id),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE,
    FOREIGN KEY (grado_seccion_id) REFERENCES grados_secciones(id) ON DELETE CASCADE,
    FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    FOREIGN KEY (docente_id) REFERENCES docentes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE modulos SET ruta = 'index.php?r=docentes'          WHERE clave = 'docentes';
UPDATE modulos SET ruta = 'index.php?r=cursos'            WHERE clave = 'cursos';
UPDATE modulos SET ruta = 'index.php?r=cursos/asignacion' WHERE clave = 'cursos_docentes';

INSERT INTO cursos (colegio_id, nivel_id, codigo, nombre, area, activo)
SELECT tmp.* FROM (
    SELECT 1 AS c, NULL AS n, 'MAT' AS cod, 'Matemática' AS nom, 'Ciencias' AS area, 1 AS act UNION ALL
    SELECT 1, NULL, 'COM', 'Comunicación', 'Humanidades', 1 UNION ALL
    SELECT 1, NULL, 'CYT', 'Ciencia y Tecnología', 'Ciencias', 1 UNION ALL
    SELECT 1, NULL, 'PSO', 'Personal Social', 'Humanidades', 1 UNION ALL
    SELECT 1, NULL, 'ING', 'Inglés', 'Idiomas', 1 UNION ALL
    SELECT 1, NULL, 'EFI', 'Educación Física', 'Deportes', 1
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM cursos WHERE colegio_id = 1);

INSERT INTO docentes (colegio_id, dni, nombres, apellidos, especialidad, telefono, email, estado)
SELECT tmp.* FROM (
    SELECT 1 AS c, '42000001' AS dni, 'Andrea' AS nom, 'Valverde Quispe' AS ape, 'Matemática' AS esp, '987111222' AS tel, 'andrea.valverde@demo.local' AS em, 'activo' AS est UNION ALL
    SELECT 1, '42000002', 'Luis', 'Mendoza Salazar', 'Comunicación', '987333444', 'luis.mendoza@demo.local', 'activo'
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM docentes WHERE colegio_id = 1);
