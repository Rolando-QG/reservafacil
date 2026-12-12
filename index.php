<?php
declare(strict_types=1);

/**
 * ReservaFácil - Front controller (router único)
 * Arquitectura en 3 capas:
 *   Presentación -> views/  |  Aplicación -> controllers/  |  Datos -> src/ + MySQL
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');

require __DIR__ . '/config.php';
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/helpers.php';
require __DIR__ . '/src/View.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validator.php';
require __DIR__ . '/src/Availability.php';

date_default_timezone_set(APP_TIMEZONE);
mb_internal_encoding('UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$controllerPath = __DIR__ . '/controllers/';
foreach (['AuthController', 'PortalController', 'AdminController', 'ApiController'] as $c) {
    require_once $controllerPath . $c . '.php';
}

/** Ruta solicitada sin BASE_PATH ni barras sobrantes. */
$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$ruta = rawurldecode($ruta);
if (BASE_PATH !== '' && str_starts_with($ruta, BASE_PATH)) {
    $ruta = substr($ruta, strlen(BASE_PATH));
}
// Se ignora el script de entrada: /reservafacil/index.php y /reservafacil/index.php/login
// deben resolver a / y /login (evita el 404 al entrar por index.php).
$ruta = preg_replace('#^/?index\.php(?=/|$)#', '', $ruta) ?? $ruta;
$ruta = '/' . trim($ruta, '/');
if ($ruta !== '/') {
    $ruta = rtrim($ruta, '/');
}

$metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    // ------------------------------ Públicas ------------------------------
    if ($ruta === '/' && $metodo === 'GET') {
        PortalController::inicio();
        return;
    }

    if ($ruta === '/login') {
        if ($metodo === 'POST') {
            AuthController::ingresar();
        }
        AuthController::formulario();
        return;
    }

    if ($ruta === '/registro') {
        if ($metodo === 'POST') {
            AuthController::registrar();
        }
        AuthController::formRegistro();
        return;
    }

    if ($ruta === '/logout' && $metodo === 'GET') {
        AuthController::salir();
        return;
    }

    // ------------------------------ Portal -------------------------------
    if (preg_match('#^/negocio/([a-z0-9\-]+)$#', $ruta, $m) && $metodo === 'GET') {
        PortalController::negocio($m[1]);
        return;
    }

    if ($ruta === '/reserva' && $metodo === 'POST') {
        PortalController::crear();
        return;
    }

    if (preg_match('#^/reserva/confirmacion/([A-Za-z0-9\-]+)$#', $ruta, $m) && $metodo === 'GET') {
        PortalController::confirmacion($m[1]);
        return;
    }

    // -------------------------------- API --------------------------------
    if ($ruta === '/api/disponibilidad' && $metodo === 'GET') {
        ApiController::disponibilidad();
        return;
    }

    // --------------------------- Administración --------------------------
    if ($ruta === '/admin' && $metodo === 'GET') {
        AdminController::dashboard();
        return;
    }

    if ($ruta === '/admin/servicios') {
        if ($metodo === 'POST') {
            AdminController::guardarServicio();
        }
        AdminController::servicios();
        return;
    }

    if (preg_match('#^/admin/servicios/(\d+)/(editar|eliminar)$#', $ruta, $m)) {
        $id  = (int)$m[1];
        $acc = $m[2];
        if ($acc === 'editar' && $metodo === 'POST') {
            AdminController::guardarServicio($id);
            return;
        }
        if ($acc === 'eliminar' && $metodo === 'POST') {
            AdminController::eliminarServicio($id);
            return;
        }
        redirect('admin/servicios');
        return;
    }

    if ($ruta === '/admin/disponibilidad') {
        if ($metodo === 'POST') {
            AdminController::guardarDisponibilidad();
        }
        AdminController::disponibilidad();
        return;
    }

    if ($ruta === '/admin/citas') {
        if ($metodo === 'POST') {
            AdminController::cambiarEstadoCita();
        }
        AdminController::citas();
        return;
    }

    if ($ruta === '/admin/usuarios') {
        if ($metodo === 'POST') {
            AdminController::guardarUsuario();
        }
        AdminController::usuarios();
        return;
    }

    if (preg_match('#^/admin/usuarios/(\d+)/(editar|password|alternar|eliminar)$#', $ruta, $m) && $metodo === 'POST') {
        $id = (int)$m[1];
        match ($m[2]) {
            'editar'   => AdminController::guardarUsuario($id),
            'password' => AdminController::passwordUsuario($id),
            'alternar' => AdminController::alternarUsuario($id),
            'eliminar' => AdminController::eliminarUsuario($id),
        };
        return;
    }

    if ($ruta === '/admin/reportes' && $metodo === 'GET') {
        AdminController::reportes();
        return;
    }

    if ($ruta === '/admin/reportes/citas.csv' && $metodo === 'GET') {
        AdminController::exportarCitas();
        return;
    }

    if ($ruta === '/admin/configuracion') {
        if ($metodo === 'POST') {
            AdminController::guardarConfiguracion();
        }
        AdminController::configuracion();
        return;
    }

    if ($ruta === '/admin/bloqueos' && $metodo === 'POST') {
        AdminController::guardarBloqueo();
        return;
    }

    if (preg_match('#^/admin/bloqueos/(\d+)/eliminar$#', $ruta, $m) && $metodo === 'POST') {
        AdminController::eliminarBloqueo((int)$m[1]);
        return;
    }

    // ----------------------------- 404 -----------------------------------
    http_response_code(404);
    View::render('error/404', ['titulo' => 'Página no encontrada']);
} catch (Throwable $e) {
    error_log('[ReservaFácil] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (is_ajax()) {
        json_out(['ok' => false, 'mensaje' => 'Ocurrió un error inesperado. Intenta nuevamente.'], 500);
    }
    View::render('error/500', ['titulo' => 'Error del servidor', 'detalle' => $e->getMessage()]);
}
