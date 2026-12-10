<?php
declare(strict_types=1);

/**
 * ReservaFácil - Configuración general del sistema
 * Arquitectura en 3 capas: Presentación (vistas) | Aplicación (controladores) | Datos (MySQL)
 */

define('APP_NAME', 'ReservaFácil');
define('APP_TAGLINE', 'Sistema web de gestión de citas y turnos para pequeños negocios de servicios');
define('APP_TIMEZONE', 'America/Lima');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'reservafacil');
define('DB_USER', 'root');
define('DB_PASS', '');

// Ruta base detectada automáticamente: /reservafacil
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

// Parámetros de negocio
define('SLOT_MINUTES', 30);          // intervalo de la rejilla de horas
define('RESERVA_MAX_DIAS', 60);      // horizonte de reserva en días (matriz de validación)
define('LOGIN_MAX_INTENTOS', 5);     // RNF-04: bloqueo tras 5 intentos
define('LOGIN_BLOQUEO_MIN', 15);
