<?php
declare(strict_types=1);

/** Construye una URL relativa dentro del proyecto (soporta subcarpeta). */
function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

/** Escapa la salida para evitar XSS. */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirecciona y detiene la ejecución. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Responde JSON (API REST). */
function json_out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Guarda un mensaje flash para la siguiente petición. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Devuelve y limpia los mensajes flash pendientes. */
function pull_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/** Recuerda los datos del último formulario con errores. */
function remember_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    $value = $_SESSION['old'][$key] ?? $default;
    unset($_SESSION['old'][$key]);
    return (string)$value;
}

/** Token CSRF de la sesión. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    $token = (string)($_POST['_csrf'] ?? '');
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('La sesión expiró. Vuelve atrás y recarga el formulario.');
    }
}

/** Determina si la petición llegó por AJAX (fetch/XHR). */
function is_ajax(): bool
{
    return strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}

/** Fecha actual en la zona del proyecto (YYYY-MM-DD). */
function hoy(): string
{
    return date('Y-m-d');
}

/** Nombre legible del día de la semana (0 = lunes ... 6 = domingo). */
function nombre_dia(int $dia): string
{
    return ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'][$dia] ?? '';
}

/** Formatea YYYY-MM-DD como "jue 19 nov". */
function fecha_corta(string $fecha): string
{
    $ts = strtotime($fecha);
    if ($ts === false) {
        return $fecha;
    }
    $dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun',
              'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    return sprintf(
        '%s %d %s',
        $dias[(int)date('w', $ts)],
        (int)date('j', $ts),
        $meses[(int)date('n', $ts) - 1]
    );
}

/** Formatea una hora "HH:MM:SS" o un DATETIME "YYYY-MM-DD HH:MM:SS" como HH:MM. */
function hora(?string $valor): string
{
    if ($valor === null || $valor === '') {
        return '';
    }
    $pos = strpos($valor, ' ');
    if ($pos !== false) {
        $valor = substr($valor, $pos + 1);
    }
    return substr($valor, 0, 5);
}

/** Monto en soles con dos decimales. */
function soles(float|string $monto): string
{
    return 'S/ ' . number_format((float)$monto, 2, '.', ',');
}

/**
 * Parámetros editables desde el panel (tabla `ajustes`).
 * Si la tabla no existe (instalación anterior) se cae en las constantes de config.php.
 */
function ajustes(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (Database::all('SELECT clave, valor FROM ajustes') as $fila) {
                $cache[(string)$fila['clave']] = (string)$fila['valor'];
            }
        } catch (Throwable $e) {
            // Sin tabla de ajustes: se conservan los valores por defecto.
        }
    }
    return $cache;
}

/** Lee un ajuste de texto con valor por defecto. */
function ajuste(string $clave, string $defecto): string
{
    $valor = ajustes()[$clave] ?? '';
    return $valor === '' ? $defecto : $valor;
}

/** Lee un ajuste numérico con valor por defecto. */
function ajuste_int(string $clave, int $defecto): int
{
    $valor = ajuste($clave, (string)$defecto);
    return ctype_digit(trim($valor)) ? (int)trim($valor) : $defecto;
}

/** Fecha larga en español: "jueves 19 de noviembre de 2026". */
function fecha_larga(string $fecha): string
{
    $ts = strtotime($fecha);
    if ($ts === false) {
        return $fecha;
    }
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
              'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return sprintf(
        '%s %d de %s de %d',
        $dias[(int)date('w', $ts)],
        (int)date('j', $ts),
        $meses[(int)date('n', $ts) - 1],
        (int)date('Y', $ts)
    );
}
