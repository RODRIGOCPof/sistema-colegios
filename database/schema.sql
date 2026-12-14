-- =====================================================================
-- SISTEMA ESCOLAR MULTI-TENANT - Schema inicial (MySQL / MariaDB)
-- Importar: mysql -u USUARIO -p NOMBRE_BD < database/schema.sql
-- Crear BD manualmente si se desea:
-- CREATE DATABASE IF NOT EXISTS sistema_escolar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- =====================================================================

-- 1. Colegios (Multi-tenant)
CREATE TABLE IF NOT EXISTS colegios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    ruc VARCHAR(15) NULL,
    subdominio VARCHAR(60) UNIQUE NOT NULL,
    api_token CHAR(64) NULL UNIQUE,  -- Token HMAC para lectores QR externos
    logo_url VARCHAR(255) NULL,
    estado ENUM('activo', 'suspendido') DEFAULT 'activo',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Años / Periodos Escolares
CREATE TABLE IF NOT EXISTS periodos_escolares (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    anio YEAR NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Usuarios y Roles del Sistema
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('superadmin', 'director', 'secretaria', 'tesoreria', 'docente', 'apoderado') NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_colegio_email (colegio_id, email),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Estructura Académica: Niveles, Grados y Secciones
CREATE TABLE IF NOT EXISTS niveles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grados_secciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    nivel_id INT NOT NULL,
    grado VARCHAR(30) NOT NULL,
    seccion VARCHAR(10) NOT NULL,
    vacantes INT DEFAULT 30,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE,
    FOREIGN KEY (nivel_id) REFERENCES niveles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Alumnos y Apoderados
CREATE TABLE IF NOT EXISTS alumnos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    dni VARCHAR(15) NOT NULL,
    codigo_carnet VARCHAR(30) NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    fecha_nacimiento DATE NULL,
    sexo ENUM('M', 'F') NULL,
    foto_url VARCHAR(255) NULL,
    estado ENUM('activo', 'retirado', 'trasladado') DEFAULT 'activo',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_colegio_dni (colegio_id, dni),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS apoderados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    dni VARCHAR(15) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    telefono_whatsapp VARCHAR(20) NULL,
    email VARCHAR(120) NULL,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alumno_apoderado (
    alumno_id INT NOT NULL,
    apoderado_id INT NOT NULL,
    parentesco VARCHAR(30) NOT NULL,
    es_responsable_pago TINYINT(1) DEFAULT 1,
    PRIMARY KEY (alumno_id, apoderado_id),
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
    FOREIGN KEY (apoderado_id) REFERENCES apoderados(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Matrículas
CREATE TABLE IF NOT EXISTS matriculas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    alumno_id INT NOT NULL,
    grado_seccion_id INT NOT NULL,
    fecha_matricula DATE NOT NULL,
    condicion ENUM('nuevo', 'promovido', 'repitente', 'traslado') DEFAULT 'nuevo',
    estado ENUM('vigente', 'anulada') DEFAULT 'vigente',
    UNIQUE KEY uk_matricula_periodo (periodo_id, alumno_id),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE,
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
    FOREIGN KEY (grado_seccion_id) REFERENCES grados_secciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6b. Becas y descuentos (aplicados al generar pensiones)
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

-- 7. Pensiones y Pagos (Tesorería)
CREATE TABLE IF NOT EXISTS conceptos_pago (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    fecha_vencimiento DATE NULL,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cuentas_por_cobrar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    matricula_id INT NOT NULL,
    concepto_id INT NOT NULL,
    monto_original DECIMAL(10,2) NOT NULL,
    descuento_beca DECIMAL(10,2) DEFAULT 0.00,
    monto_final DECIMAL(10,2) NOT NULL,
    estado ENUM('pendiente', 'parcial', 'pagado', 'exonerado') DEFAULT 'pendiente',
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE CASCADE,
    FOREIGN KEY (concepto_id) REFERENCES conceptos_pago(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    cuenta_id INT NOT NULL,
    usuario_id INT NOT NULL,
    monto_pagado DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'yape_plin', 'transferencia', 'tarjeta') NOT NULL,
    numero_operacion VARCHAR(50) NULL,
    fecha_pago DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (cuenta_id) REFERENCES cuentas_por_cobrar(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Asistencias (Conectado con lector QR en Node.js)
CREATE TABLE IF NOT EXISTS asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    matricula_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora_ingreso TIME NULL,
    estado ENUM('puntual', 'tardanza', 'falta', 'justificada') NOT NULL,
    observacion VARCHAR(200) NULL,
    usuario_id INT NULL,  -- Quien registró el ingreso (web/lector)
    UNIQUE KEY uk_asistencia_dia (matricula_id, fecha),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reglas de puntualidad y notificaciones por colegio
CREATE TABLE IF NOT EXISTS asistencia_config (
    colegio_id INT PRIMARY KEY,
    hora_limite TIME NOT NULL DEFAULT '08:00:00',
    tolerancia_minutos INT NOT NULL DEFAULT 10,
    notificar TINYINT(1) DEFAULT 1,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8b. Docentes, Cursos y Carga Académica (Fase 4)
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

-- =====================================================================
-- 9. CATÁLOGO DE MÓDULOS Y RBAC (nuevo, alimenta el Panel de Módulos)
-- =====================================================================
CREATE TABLE IF NOT EXISTS modulos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(60) UNIQUE NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(160) NULL,
    color VARCHAR(9) NOT NULL DEFAULT '#3B82F6',
    ruta VARCHAR(120) NULL,           -- NULL = módulo en construcción
    orden INT NOT NULL DEFAULT 0,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rol_modulo (
    rol ENUM('superadmin', 'director', 'secretaria', 'tesoreria', 'docente', 'apoderado') NOT NULL,
    modulo_id INT NOT NULL,
    PRIMARY KEY (rol, modulo_id),
    FOREIGN KEY (modulo_id) REFERENCES modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 10. DATOS INICIALES
-- =====================================================================
INSERT INTO colegios (nombre, ruc, subdominio, api_token, estado)
VALUES ('Colegio Demo', '20123456789', 'demo', SHA2(CONCAT('demo-', RAND()), 256), 'activo');

INSERT INTO asistencia_config (colegio_id, hora_limite, tolerancia_minutos, notificar)
VALUES (1, '08:00:00', 10, 1);

INSERT INTO periodos_escolares (colegio_id, anio, nombre, activo)
VALUES (1, YEAR(CURDATE()), CONCAT('Año Lectivo ', YEAR(CURDATE())), 1);

INSERT INTO niveles (colegio_id, nombre) VALUES
(1, 'Inicial'), (1, 'Primaria'), (1, 'Secundaria');

-- Usuario administrador: admin@demo.local / admin123
INSERT INTO usuarios (colegio_id, nombres, apellidos, email, password_hash, rol, activo)
VALUES (1, 'Admin', 'Principal', 'admin@demo.local',
        '$2y$12$fyDSv2PKIQAPFgAuwgcWJ.G3yv1ETQ0hHCaMUBGUxEihRBIfGDrQa',
        'superadmin', 1);

-- Catálogo de 80 módulos
INSERT INTO modulos (clave, nombre, descripcion, color, orden) VALUES
('inscripcion','Inscripción','Gestión completa de estudiantes y fichas','#3B82F6',1),
('matriculados','Matriculados','Registro de matrículas del periodo','#10B981',2),
('pagos','Pagos','Control de cobros y estados financieros','#EF4444',3),
('reportes','Reportes','Generación de informes y estadísticas','#DC2626',4),
('asistencia_alumnos','Asistencias de Alumnos','Registro y control de la asistencia','#8B5CF6',5),
('docentes','Docentes','Registro de nuevos docentes en el sistema','#0EA5E9',6),
('cursos_docentes','Cursos y Docentes','Gestión de cursos y asignación de docentes','#F97316',7),
('horarios','Horarios','Organización y consulta de los horarios','#14B8A6',8),
('agenda_virtual','Agenda Virtual','Calendario de actividades y eventos','#6366F1',9),
('notificaciones','Notificaciones','Envío y gestión de avisos para apoderados','#84CC16',10),
('config_carnes','Configuración de Carnés','Generación e impresión de carnéts','#A855F7',11),
('usuarios','Usuarios','Administración de cuentas y permisos','#3B82F6',12),
('sedes','Sedes','Locales de la institución y sus ambientes','#2563EB',13),
('mesa_partes','Mesa de Partes','Gestión de documentos y trámites','#059669',14),
('oferta_laboral','Oferta laboral','Publicación y gestión de oportunidades','#D97706',15),
('crm_comercial','CRM Comercial','Seguimiento comercial y gestión','#DB2777',16),
('ceremonias_grado','Ceremonias de Grado','Organización y registro de ceremonias','#F59E0B',17),
('becas','Becas','Gestión de becas integrales para estudiantes','#2DD4BF',18),
('semibecas','Semi Becas','Gestión de descuentos por mérito','#EAB308',19),
('disenador_certificados','Diseñador de Certificados','Personalización de certificados y diplomas','#EA580C',20),
('chatbot_ia','Chat Bot IA','Asistente virtual con inteligencia artificial','#65A30D',21),
('imprimir_carnes','Imprimir Carné en masa','Generación e impresión masiva de carnéts','#3B82F6',22),
('pizarra_interactiva','Pizarra Interactiva','Acceso y gestión de pizarras digitales','#06B6D4',23),
('bloqueador_celulares','Bloqueador de Celulares','Control y restricción del uso de celulares','#64748B',24),
('vacaciones_utiles','Vacaciones Útiles','Inscripción y programación de talleres','#EAB308',25),
('transmisiones_vivo','Transmisiones en Vivo','Transmisión en vivo de eventos escolares','#DB2777',26),
('entrega_accesorios','Entrega de Accesorios','Control de entrega de uniformes e implementos','#22C55E',27),
('cursos','Cursos','Registro y administración de cursos','#C084FC',28),
('modulos_semestres','Módulos o Semestres','Organización académica por módulos','#4ADE80',29),
('traslados','Traslados','Gestión de traslados de alumnos','#F472B6',30),
('examen_ingreso','Examen de Ingreso','Gestión y aplicación de exámenes de ingreso','#10B981',31),
('carreras_grados','Carreras / Grados','Gestión de carreras y grados académicos','#818CF8',32),
('descargar_videos','Descargar videos','Descarga de videos desde enlaces','#DC2626',33),
('control_pdf','Control de PDF','Separar un PDF por hojas o una en una','#B91C1C',34),
('nivel_academico','Nivel Académico','Agregar y editar los niveles académicos','#A78BFA',35),
('bitacora','Bitácora','Auditoría: quién creó, cambió o eliminó','#94A3B8',36),
('alumnos','Alumnos','Fichas y datos de todos los estudiantes','#3B82F6',37),
('apoderados','Apoderados','Registro de padres y tutores','#0EA5E9',38),
('notas','Notas','Registro y cálculo de calificaciones','#8B5CF6',39),
('boletines','Boletines de Notas','Generación de boletines por periodo','#6366F1',40),
('evaluaciones','Evaluaciones','Pruebas, exámenes y rubros de evaluación','#7C3AED',41),
('tareas','Tareas','Asignación y entrega de tareas','#2563EB',42),
('asistencia_docentes','Asistencia de Docentes','Control de asistencia del personal docente','#14B8A6',43),
('planilla','Planilla de Sueldos','Cálculo de sueldos y descuentos','#059669',44),
('contratos','Contratos','Gestión de contratos del personal','#0891B2',45),
('compras','Compras','Órdenes de compra y recepciones','#F97316',46),
('proveedores','Proveedores','Registro de proveedores y contactos','#D97706',47),
('inventario','Inventario','Control de bienes y materiales','#0D9488',48),
('gastos','Gastos','Registro y control de egresos','#EF4444',49),
('caja_chica','Caja Chica','Gestión de fondos menores','#F59E0B',50),
('facturacion','Facturación Electrónica','Emisión y consulta de comprobantes','#3B82F6',51),
('presupuesto','Presupuesto','Planificación presupuestaria anual','#16A34A',52),
('biblioteca','Biblioteca','Préstamo de libros y control de ejemplares','#CA8A04',53),
('eventos','Eventos','Programación y registro de eventos','#DB2777',54),
('calendario_academico','Calendario Académico','Fechas importantes del año lectivo','#4F46E5',55),
('mensajeria','Mensajería Interna','Comunicación entre áreas y docentes','#0EA5E9',56),
('foro_academico','Foro Académico','Espacios de discusión por curso','#7C3AED',57),
('encuestas','Encuestas','Cuestionarios y resultados','#65A30D',58),
('tickets','Tickets de Soporte','Solicitudes y soporte técnico','#64748B',59),
('soporte','Centro de Ayuda','Documentación y guías del sistema','#475569',60),
('portal_apoderados','Portal de Apoderados','Acceso de familias a notas y pagos','#22C55E',61),
('portal_alumnos','Portal de Alumnos','Acceso de estudiantes a sus datos','#3B82F6',62),
('portal_docentes','Portal de Docentes','Acceso docente a cursos y notas','#8B5CF6',63),
('app_movil','App Móvil','Configuración de la aplicación móvil','#0EA5E9',64),
('qr_asistencia','QR de Asistencia','Lectura de carnets QR en tiempo real','#8B5CF6',65),
('control_ingreso','Control de Ingreso','Portería y registro de ingresos','#14B8A6',66),
('salidas_permisos','Salidas y Permisos','Autorización de salidas de alumnos','#F97316',67),
('salud','Salud y Enfermería','Registro médico y atenciones','#EF4444',68),
('vacunas','Vacunas','Control de esquemas de vacunación','#22C55E',69),
('seguros','Seguros','Pólizas y cobertura de estudiantes','#0284C7',70),
('transporte','Transporte','Gestión del servicio de transporte','#EA580C',71),
('rutas_bus','Rutas de Bus','Rutas, paraderos y asignación','#D97706',72),
('comedor','Comedor','Control de menús y servicios de comida','#84CC16',73),
('uniformes','Uniformes','Control de uniformes y tallas','#A855F7',74),
('actividades_extra','Actividades Extracurriculares','Clubes, talleres y deportes','#EC4899',75),
('libro_matricula','Libro de Matrícula','Registro oficial de matrículas','#2563EB',76),
('graduados','Registro de Graduados','Histórico de egresados por periodo','#F59E0B',77),
('roles_permisos','Roles y Permisos','Administración de RBAC por módulo','#6366F1',78),
('respaldos','Respaldos','Copias de seguridad y restauración','#0F766E',79),
('configuracion','Configuración General','Parámetros globales del sistema','#94A3B8',80);

-- Permisos por rol (superadmin ve todo)
INSERT INTO rol_modulo (rol, modulo_id) SELECT 'superadmin', id FROM modulos WHERE activo = 1;

INSERT INTO rol_modulo (rol, modulo_id) SELECT 'director', id FROM modulos WHERE clave IN
('inscripcion','matriculados','pagos','reportes','asistencia_alumnos','docentes','cursos_docentes',
'horarios','agenda_virtual','notificaciones','config_carnes','usuarios','sedes','mesa_partes',
'ceremonias_grado','becas','semibecas','disenador_certificados','imprimir_carnes','transmisiones_vivo',
'cursos','modulos_semestres','traslados','examen_ingreso','carreras_grados','nivel_academico',
'bitacora','alumnos','apoderados','notas','boletines','evaluaciones','eventos','calendario_academico',
'qr_asistencia','control_ingreso','graduados');

INSERT INTO rol_modulo (rol, modulo_id) SELECT 'secretaria', id FROM modulos WHERE clave IN
('inscripcion','matriculados','pagos','asistencia_alumnos','notificaciones','config_carnes',
'mesa_partes','imprimir_carnes','traslados','alumnos','apoderados','boletines','calendario_academico',
'control_ingreso','libro_matricula','examen_ingreso');

INSERT INTO rol_modulo (rol, modulo_id) SELECT 'tesoreria', id FROM modulos WHERE clave IN
('pagos','reportes','becas','semibecas','facturacion','gastos','caja_chica','presupuesto','notificaciones');

INSERT INTO rol_modulo (rol, modulo_id) SELECT 'docente', id FROM modulos WHERE clave IN
('asistencia_alumnos','docentes','cursos_docentes','horarios','agenda_virtual','notificaciones',
'pizarra_interactiva','tareas','evaluaciones','notas','boletines','foro_academico','mensajeria',
'portal_docentes','qr_asistencia','actividades_extra');

INSERT INTO rol_modulo (rol, modulo_id) SELECT 'apoderado', id FROM modulos WHERE clave IN
('notificaciones','pagos','calendario_academico','portal_apoderados','mensajeria','boletines');

-- Datos de ejemplo para la Fase 2 (estructura académica y conceptos)
INSERT INTO grados_secciones (colegio_id, periodo_id, nivel_id, grado, seccion, vacantes) VALUES
(1, 1, 1, 'Inicial 3', 'A', 25),
(1, 1, 2, '1ro', 'A', 30),
(1, 1, 2, '2do', 'A', 30),
(1, 1, 2, '3ro', 'B', 30),
(1, 1, 3, '1ro', 'A', 35),
(1, 1, 3, '4to', 'A', 35);

INSERT INTO conceptos_pago (colegio_id, periodo_id, nombre, monto, fecha_vencimiento) VALUES
(1, 1, CONCAT('Matrícula ', YEAR(CURDATE())), 350.00, CURDATE()),
(1, 1, CONCAT('Pensión ', MONTHNAME(CURDATE())), 250.00, CURDATE());

-- Módulos ya implementados en la Fase 2: sus tarjetas navegan a una ruta real.
UPDATE modulos SET ruta = 'index.php?r=inscripcion'     WHERE clave = 'inscripcion';
UPDATE modulos SET ruta = 'index.php?r=inscripcion'     WHERE clave = 'alumnos';
UPDATE modulos SET ruta = 'index.php?r=matriculas'      WHERE clave = 'matriculados';
UPDATE modulos SET ruta = 'index.php?r=cuentas'         WHERE clave = 'pagos';
UPDATE modulos SET ruta = 'index.php?r=academico'       WHERE clave = 'nivel_academico';
UPDATE modulos SET ruta = 'index.php?r=academico'       WHERE clave = 'carreras_grados';
UPDATE modulos SET ruta = 'index.php?r=cursos/asignacion' WHERE clave = 'cursos_docentes';
UPDATE modulos SET ruta = 'index.php?r=becas'           WHERE clave = 'becas';
UPDATE modulos SET ruta = 'index.php?r=becas'           WHERE clave = 'semibecas';
UPDATE modulos SET ruta = 'index.php?r=matriculas'      WHERE clave = 'libro_matricula';

-- Módulos de la Fase 3: asistencia QR, portería y carnéts.
UPDATE modulos SET ruta = 'index.php?r=asistencia'      WHERE clave = 'asistencia_alumnos';
UPDATE modulos SET ruta = 'index.php?r=asistencia/porteria' WHERE clave IN ('qr_asistencia','control_ingreso');
UPDATE modulos SET ruta = 'index.php?r=asistencia/carnets'  WHERE clave IN ('config_carnes','imprimir_carnes');

-- Módulos de la Fase 4: administración y reportes.
UPDATE modulos SET ruta = 'index.php?r=usuarios'        WHERE clave = 'usuarios';
UPDATE modulos SET ruta = 'index.php?r=roles'           WHERE clave = 'roles_permisos';
UPDATE modulos SET ruta = 'index.php?r=docentes'        WHERE clave = 'docentes';
UPDATE modulos SET ruta = 'index.php?r=cursos'          WHERE clave = 'cursos';
UPDATE modulos SET ruta = 'index.php?r=reportes'        WHERE clave = 'reportes';
UPDATE modulos SET ruta = 'index.php?r=horarios'        WHERE clave = 'horarios';

INSERT INTO cursos (colegio_id, nivel_id, codigo, nombre, area, activo) VALUES
(1, NULL, 'MAT', 'Matemática', 'Ciencias', 1),
(1, NULL, 'COM', 'Comunicación', 'Humanidades', 1),
(1, NULL, 'CYT', 'Ciencia y Tecnología', 'Ciencias', 1),
(1, NULL, 'PSO', 'Personal Social', 'Humanidades', 1),
(1, NULL, 'ING', 'Inglés', 'Idiomas', 1),
(1, NULL, 'EFI', 'Educación Física', 'Deportes', 1);

-- Evaluaciones y calificaciones (Fase 4)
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
UPDATE modulos SET ruta = 'index.php?r=boletines'    WHERE clave IN ('boletines','disenador_certificados');

-- Fase 5: portal del apoderado y notificaciones
ALTER TABLE apoderados ADD COLUMN usuario_id INT NULL AFTER email;
CREATE UNIQUE INDEX uk_apoderado_usuario ON apoderados (colegio_id, usuario_id);

CREATE TABLE IF NOT EXISTS notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    apoderado_id INT NULL,
    alumno_id INT NULL,
    tipo ENUM('asistencia', 'pago', 'aviso', 'morosidad', 'vencimiento') NOT NULL DEFAULT 'aviso',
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

-- Fase 6: recordatorios y monitoreo
CREATE TABLE IF NOT EXISTS recordatorio_envios (
    colegio_id INT NOT NULL,
    apoderado_id INT NOT NULL,
    periodo_id INT NOT NULL,
    tipo ENUM('morosidad', 'vencimiento') NOT NULL DEFAULT 'morosidad',
    ultimo_envio DATE NOT NULL,
    PRIMARY KEY (colegio_id, apoderado_id, periodo_id, tipo),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (apoderado_id) REFERENCES apoderados(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO modulos (clave, nombre, descripcion, color, ruta, orden, activo)
VALUES ('monitoreo', 'Monitoreo', 'Estado del sistema y eventos en tiempo real', '#0EA5E9', 'index.php?r=monitoreo', 81, 1)
ON DUPLICATE KEY UPDATE ruta = VALUES(ruta), activo = 1;

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT 'superadmin', id FROM modulos WHERE clave = 'monitoreo';
INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT 'director', id FROM modulos WHERE clave = 'monitoreo';

-- Fase 7
UPDATE modulos SET ruta = 'index.php?r=comprobantes' WHERE clave = 'control_pdf';
INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'director' AS rol UNION ALL SELECT 'secretaria' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'control_pdf';

-- Fase 8: conciliación de pagos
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

INSERT INTO modulos (clave, nombre, descripcion, color, ruta, orden, activo)
VALUES ('conciliacion', 'Conciliación', 'Detección de pagos duplicados e inconsistencias',
        '#0EA5E9', 'index.php?r=conciliacion', 82, 1)
ON DUPLICATE KEY UPDATE ruta = VALUES(ruta), activo = 1;

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'conciliacion';

-- Fase 9: gastos y caja chica
CREATE TABLE IF NOT EXISTS cajas_chicas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    responsable VARCHAR(120) NULL,
    fondo_inicial DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_caja_colegio_nombre (colegio_id, nombre),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gastos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    periodo_id INT NOT NULL,
    caja_chica_id INT NULL,
    usuario_id INT NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    descripcion VARCHAR(180) NOT NULL,
    proveedor VARCHAR(120) NULL,
    comprobante_tipo ENUM('boleta', 'factura', 'recibo', 'otro') NOT NULL DEFAULT 'boleta',
    comprobante_numero VARCHAR(40) NULL,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'yape_plin', 'transferencia', 'tarjeta') NOT NULL DEFAULT 'efectivo',
    fecha_gasto DATE NOT NULL,
    estado ENUM('registrado', 'anulado') NOT NULL DEFAULT 'registrado',
    anulado_por INT NULL,
    anulado_en TIMESTAMP NULL,
    motivo_anulacion VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_gasto_colegio_fecha (colegio_id, fecha_gasto),
    INDEX idx_gasto_colegio_estado (colegio_id, estado),
    INDEX idx_gasto_colegio_categoria (colegio_id, categoria),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (periodo_id) REFERENCES periodos_escolares(id) ON DELETE CASCADE,
    FOREIGN KEY (caja_chica_id) REFERENCES cajas_chicas(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    FOREIGN KEY (anulado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caja_chica_movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    caja_chica_id INT NOT NULL,
    usuario_id INT NOT NULL,
    gasto_id INT NULL,
    tipo ENUM('ingreso', 'egreso') NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    descripcion VARCHAR(180) NOT NULL,
    fecha DATE NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_caja_mov_colegio_fecha (colegio_id, fecha),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (caja_chica_id) REFERENCES cajas_chicas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    FOREIGN KEY (gasto_id) REFERENCES gastos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO cajas_chicas (colegio_id, nombre, fondo_inicial)
SELECT c.id, 'Caja Chica General', 0.00
FROM colegios c
WHERE NOT EXISTS (
    SELECT 1 FROM cajas_chicas cc
    WHERE cc.colegio_id = c.id AND cc.nombre = 'Caja Chica General'
);

UPDATE modulos SET ruta = 'index.php?r=gastos' WHERE clave = 'gastos';
UPDATE modulos SET ruta = 'index.php?r=caja_chica' WHERE clave = 'caja_chica';

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave IN ('gastos', 'caja_chica');

-- Fase 10: presupuesto por partidas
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

-- Fase 11: facturación electrónica
CREATE TABLE IF NOT EXISTS facturacion_series (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    tipo ENUM('boleta', 'factura') NOT NULL,
    serie VARCHAR(10) NOT NULL,
    correlativo INT NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_serie_colegio_tipo_serie (colegio_id, tipo, serie),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comprobantes_electronicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    serie_id INT NOT NULL,
    pago_id INT NOT NULL,
    tipo ENUM('boleta', 'factura') NOT NULL,
    serie VARCHAR(10) NOT NULL,
    correlativo INT NOT NULL,
    numero VARCHAR(25) NOT NULL,
    cliente_documento VARCHAR(15) NOT NULL,
    cliente_nombre VARCHAR(150) NOT NULL,
    fecha_emision DATE NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    moneda CHAR(3) NOT NULL DEFAULT 'PEN',
    estado ENUM('emitido', 'anulado') NOT NULL DEFAULT 'emitido',
    firma CHAR(64) NOT NULL,
    proveedor ENUM('simulado') NOT NULL DEFAULT 'simulado',
    respuesta VARCHAR(120) NULL,
    anulado_por INT NULL,
    anulado_en TIMESTAMP NULL,
    motivo_anulacion VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_factura_numero (colegio_id, tipo, serie, correlativo),
    UNIQUE KEY uk_factura_pago (pago_id),
    INDEX idx_factura_colegio_fecha (colegio_id, fecha_emision),
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    FOREIGN KEY (serie_id) REFERENCES facturacion_series(id) ON DELETE RESTRICT,
    FOREIGN KEY (pago_id) REFERENCES pagos(id) ON DELETE RESTRICT,
    FOREIGN KEY (anulado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO facturacion_series (colegio_id, tipo, serie, correlativo)
SELECT c.id, 'boleta', 'B001', 0 FROM colegios c
WHERE NOT EXISTS (
    SELECT 1 FROM facturacion_series s
    WHERE s.colegio_id = c.id AND s.tipo = 'boleta' AND s.serie = 'B001'
);

INSERT INTO facturacion_series (colegio_id, tipo, serie, correlativo)
SELECT c.id, 'factura', 'F001', 0 FROM colegios c
WHERE NOT EXISTS (
    SELECT 1 FROM facturacion_series s
    WHERE s.colegio_id = c.id AND s.tipo = 'factura' AND s.serie = 'F001'
);

UPDATE modulos SET ruta = 'index.php?r=facturacion' WHERE clave = 'facturacion';

INSERT IGNORE INTO rol_modulo (rol, modulo_id)
SELECT r.rol, m.id FROM modulos m
CROSS JOIN (SELECT 'superadmin' AS rol UNION ALL SELECT 'director' UNION ALL SELECT 'tesoreria') r
WHERE m.clave = 'facturacion';
