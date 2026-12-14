-- =====================================================================
-- Migración Fase 4 (Módulo Usuarios)
-- Habilita la ruta del módulo 'usuarios' en el Panel de Módulos.
-- =====================================================================

UPDATE modulos SET ruta = 'index.php?r=usuarios' WHERE clave = 'usuarios';
