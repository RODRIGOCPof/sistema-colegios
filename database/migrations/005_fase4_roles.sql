-- =====================================================================
-- Migración Fase 4 (Módulo Roles y Permisos)
-- Habilita la ruta del módulo 'roles_permisos' en el Panel de Módulos.
-- =====================================================================

UPDATE modulos SET ruta = 'index.php?r=roles' WHERE clave = 'roles_permisos';
