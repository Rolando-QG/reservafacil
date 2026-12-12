-- ============================================================
-- ReservaFácil - Esquema de base de datos (3FN) + datos de prueba
-- Mismo modelo descrito en el PA02 (sección 3)
-- ============================================================
DROP DATABASE IF EXISTS reservafacil;
CREATE DATABASE reservafacil CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reservafacil;

-- ------------------------------------------------------------
-- 1. usuarios (administradores de negocios)
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id_usuario    INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(80)  NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol           ENUM('admin','cliente') NOT NULL DEFAULT 'admin',
  id_negocio    INT NULL,               -- usuarios adicionales del mismo negocio
  activo        TINYINT(1)   NOT NULL DEFAULT 1,
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. negocios
-- ------------------------------------------------------------
CREATE TABLE negocios (
  id_negocio  INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario  INT NOT NULL,
  nombre      VARCHAR(80)  NOT NULL,
  slug        VARCHAR(90)  NOT NULL UNIQUE,
  descripcion VARCHAR(250) NULL,
  direccion   VARCHAR(120) NULL,
  telefono    VARCHAR(20)  NULL,
  email       VARCHAR(100) NULL,
  creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_negocio_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. clientes (tabla auxiliar para eliminar la dependencia
--    transitiva cita -> datos del cliente)
-- ------------------------------------------------------------
CREATE TABLE clientes (
  id_cliente INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(80)  NOT NULL,
  email      VARCHAR(100) NOT NULL UNIQUE,
  telefono   VARCHAR(20)  NOT NULL,
  creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. servicios
-- ------------------------------------------------------------
CREATE TABLE servicios (
  id_servicio   INT AUTO_INCREMENT PRIMARY KEY,
  id_negocio    INT NOT NULL,
  nombre        VARCHAR(80)   NOT NULL,
  descripcion   VARCHAR(250)  NULL,
  duracion_min  SMALLINT      NOT NULL,
  precio        DECIMAL(8,2)  NOT NULL,
  activo        TINYINT(1)    NOT NULL DEFAULT 1,
  creado_en     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_servicio_negocio FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE,
  UNIQUE KEY uq_servicio (id_negocio, nombre)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. horarios_atencion (0 = lunes ... 6 = domingo)
--    La pausa 13:00-14:00 se modela con dos filas por día
-- ------------------------------------------------------------
CREATE TABLE horarios_atencion (
  id_horario    INT AUTO_INCREMENT PRIMARY KEY,
  id_negocio    INT NOT NULL,
  dia_semana    TINYINT NOT NULL,          -- 0 lunes .. 6 domingo
  hora_inicio   TIME NOT NULL,
  hora_fin      TIME NOT NULL,
  CONSTRAINT fk_horario_negocio FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE,
  UNIQUE KEY uq_horario (id_negocio, dia_semana, hora_inicio),
  CONSTRAINT chk_rango CHECK (hora_fin > hora_inicio)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. bloqueos (feriados, descansos puntuales)
-- ------------------------------------------------------------
CREATE TABLE bloqueos (
  id_bloqueo    INT AUTO_INCREMENT PRIMARY KEY,
  id_negocio    INT NOT NULL,
  titulo        VARCHAR(80) NOT NULL,
  fecha_inicio  DATETIME NOT NULL,
  fecha_fin     DATETIME NOT NULL,
  CONSTRAINT fk_bloqueo_negocio FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. citas
-- ------------------------------------------------------------
CREATE TABLE citas (
  id_cita           INT AUTO_INCREMENT PRIMARY KEY,
  id_negocio        INT NOT NULL,
  id_servicio       INT NOT NULL,
  id_cliente        INT NOT NULL,
  fecha_hora_inicio DATETIME NOT NULL,
  fecha_hora_fin    DATETIME NOT NULL,
  estado            ENUM('confirmada','atendida','cancelada','no_asistida') NOT NULL DEFAULT 'confirmada',
  nota              VARCHAR(250) NULL,
  creado_en         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cita_negocio  FOREIGN KEY (id_negocio)  REFERENCES negocios(id_negocio),
  CONSTRAINT fk_cita_servicio FOREIGN KEY (id_servicio) REFERENCES servicios(id_servicio),
  CONSTRAINT fk_cita_cliente  FOREIGN KEY (id_cliente)  REFERENCES clientes(id_cliente),
  KEY idx_cita_negocio_fecha (id_negocio, fecha_hora_inicio),
  CONSTRAINT chk_fin CHECK (fecha_hora_fin > fecha_hora_inicio)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. login_intentos (control de bloqueo por intentos fallidos)
-- ------------------------------------------------------------
CREATE TABLE login_intentos (
  email            VARCHAR(100) PRIMARY KEY,
  intentos         SMALLINT NOT NULL DEFAULT 0,
  ultimo_intento   DATETIME NULL,
  bloqueado_hasta  DATETIME NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. ajustes (parámetros editables desde el panel de configuración)
-- ------------------------------------------------------------
CREATE TABLE ajustes (
  clave VARCHAR(40)  PRIMARY KEY,
  valor VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

INSERT INTO ajustes (clave, valor) VALUES
  ('reserva_max_dias', '60'),
  ('slot_minutos',     '30');

-- Relación entre usuarios adicionales y el negocio al que pertenecen
ALTER TABLE usuarios
  ADD CONSTRAINT fk_usuario_negocio FOREIGN KEY (id_negocio) REFERENCES negocios(id_negocio) ON DELETE SET NULL;

-- ============================================================
-- DATOS DE PRUEBA
-- ============================================================
-- Contraseña de prueba: Admin1234
INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES
('Mery Quintana Sánchez', 'admin@barberia.pe', '$2y$10$/JXddRC1urqgv1GWtcRbm.N5ZGdQIJSofp.eZzZb0OEuxd6BLtQuK', 'admin');

INSERT INTO negocios (id_usuario, nombre, slug, descripcion, direccion, telefono, email) VALUES
(1, 'Barbería El Corte', 'barberia-el-corte',
 'Barbería de caballeros con más de 10 años de experiencia. Cortes, barbas y tratamientos.',
 'Av. Los Olivos 123, Trujillo', '987654321', 'contacto@barberiaelcorte.pe');

-- El propietario queda vinculado a su negocio (los usuarios del panel usan esta misma columna)
UPDATE usuarios SET id_negocio = 1 WHERE id_usuario = 1;

INSERT INTO servicios (id_negocio, nombre, descripcion, duracion_min, precio, activo) VALUES
(1, 'Corte de caballero', 'Corte clásico o moderno con acabado y peinado', 30, 25.00, 1),
(1, 'Barba y diseño',     'Perfilado y diseño de barba con toalla caliente',  15, 15.00, 1),
(1, 'Corte infantil',     'Corte para niños de hasta 12 años',                25, 20.00, 1),
(1, 'Afeitado clásico',   'Afeitado tradicional con navaja',                  20, 18.00, 0),
(1, 'Lavado y peinado',   'Lavado, masaje capilar y peinado',                 20, 12.00, 1);

-- Horarios: lun-vie 09:00-13:00 y 14:00-18:00 ; sáb 09:00-11:00
INSERT INTO horarios_atencion (id_negocio, dia_semana, hora_inicio, hora_fin) VALUES
(1, 0, '09:00:00', '13:00:00'), (1, 0, '14:00:00', '18:00:00'),
(1, 1, '09:00:00', '13:00:00'), (1, 1, '14:00:00', '18:00:00'),
(1, 2, '09:00:00', '13:00:00'), (1, 2, '14:00:00', '18:00:00'),
(1, 3, '09:00:00', '13:00:00'), (1, 3, '14:00:00', '18:00:00'),
(1, 4, '09:00:00', '13:00:00'), (1, 4, '14:00:00', '18:00:00'),
(1, 5, '09:00:00', '11:00:00');

INSERT INTO clientes (nombre, email, telefono) VALUES
('Juan Pérez',      'juan@correo.com',   '987654321'),
('Carlos Medina',   'carlos@correo.com', '911222333'),
('Luis Rojas',      'luis@correo.com',   '944555666'),
('Andrés Torres',   'andres@correo.com', '977888999');

INSERT INTO citas (id_negocio, id_servicio, id_cliente, fecha_hora_inicio, fecha_hora_fin, estado) VALUES
(1, 1, 1, '2026-11-16 09:00:00', '2026-11-16 09:30:00', 'confirmada'),
(1, 2, 2, '2026-11-16 11:30:00', '2026-11-16 11:45:00', 'atendida'),
(1, 1, 3, '2026-11-17 09:30:00', '2026-11-17 10:00:00', 'confirmada'),
(1, 4, 4, '2026-11-17 13:00:00', '2026-11-17 13:20:00', 'cancelada'),
(1, 3, 1, '2026-11-18 10:00:00', '2026-11-18 10:25:00', 'confirmada'),
(1, 1, 2, '2026-11-19 09:00:00', '2026-11-19 09:30:00', 'confirmada'),
(1, 5, 3, '2026-11-19 12:00:00', '2026-11-19 12:20:00', 'no_asistida'),
(1, 2, 4, '2026-11-19 15:00:00', '2026-11-19 15:15:00', 'confirmada'),
(1, 1, 1, '2026-11-20 10:30:00', '2026-11-20 11:00:00', 'confirmada'),
(1, 3, 2, '2026-11-20 14:00:00', '2026-11-20 14:25:00', 'confirmada');
