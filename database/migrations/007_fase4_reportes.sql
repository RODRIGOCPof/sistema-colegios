-- =====================================================================
-- Migración Fase 4 (Módulo Reportes)
-- Habilita la ruta del módulo 'reportes' en el Panel de Módulos.
-- =====================================================================

UPDATE modulos SET ruta = 'index.php?r=reportes' WHERE clave = 'reportes';
