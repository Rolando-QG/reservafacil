-- ============================================================
-- ReservaFácil - Migración incremental (NO elimina datos)
-- Ejecutar una sola vez sobre una base `reservafacil` existente:
--   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 ^
--     -e "source C:/xampp/htdocs/reservafacil/database/upgrade.sql"
-- Instalaciones nuevas usan directamente schema.sql (ya incluye estos cambios).
-- ============================================================
USE reservafacil;

-- 1) Los usuarios creados desde el panel quedan vinculados al mismo negocio.
--    El propietario sigue identificado en negocios.id_usuario (sin cambios).
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = 'reservafacil'
                   AND TABLE_NAME   = 'usuarios'
                   AND COLUMN_NAME  = 'id_negocio');
SET @sql := IF(@existe = 0,
  'ALTER TABLE usuarios ADD COLUMN id_negocio INT NULL AFTER rol,
                         ADD CONSTRAINT fk_usuario_negocio
                           FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE SET NULL',
  'SELECT ''usuarios.id_negocio ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Parámetros de negocio editables desde el panel (Configuración).
CREATE TABLE IF NOT EXISTS ajustes (
  clave VARCHAR(40)  PRIMARY KEY,
  valor VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO ajustes (clave, valor) VALUES
  ('reserva_max_dias', '60'),   -- horizonte de reserva en días
  ('slot_minutos',     '30');   -- rejilla de horas del portal

-- 3) Relación de los usuarios existentes con su negocio (si no la tienen).
UPDATE usuarios u
   JOIN negocios n ON n.id_usuario = u.id_usuario
   SET u.id_negocio = n.id_negocio
 WHERE u.id_negocio IS NULL;
