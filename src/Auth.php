<?php
declare(strict_types=1);

/**
 * Autenticación, roles y control de acceso (RNF-04).
 */
final class Auth
{
    /** Intenta iniciar sesión. Devuelve ['ok' => bool, 'motivo' => string]. */
    public static function attempt(string $email, string $password): array
    {
        $pdo = Database::pdo();

        $fila = Database::one(
            'SELECT * FROM login_intentos WHERE email = ? LIMIT 1',
            [$email]
        );

        if ($fila && $fila['bloqueado_hasta'] !== null && strtotime((string)$fila['bloqueado_hasta']) > time()) {
            $minutos = (int)ceil((strtotime((string)$fila['bloqueado_hasta']) - time()) / 60);
            return ['ok' => false, 'motivo' => 'bloqueado', 'minutos' => $minutos];
        }

        $usuario = Database::one(
            'SELECT * FROM usuarios WHERE email = ? AND activo = 1 LIMIT 1',
            [$email]
        );

        $valido = $usuario !== null && password_verify($password, (string)$usuario['password_hash']);

        if (!$valido) {
            self::registrarFallo($email, $fila);
            return ['ok' => false, 'motivo' => 'credenciales'];
        }

        self::limpiarIntentos($email);

        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'    => (int)$usuario['id_usuario'],
            'nombre'=> (string)$usuario['nombre'],
            'email' => (string)$usuario['email'],
            'rol'   => (string)$usuario['rol'],
        ];

        // El negocio del usuario: es propietario (negocios.id_usuario) o está
        // vinculado a él desde el panel (usuarios.id_negocio).
        $idVinculado = isset($usuario['id_negocio']) && $usuario['id_negocio'] !== null
            ? (int)$usuario['id_negocio']
            : 0;

        $negocio = Database::one(
            'SELECT id_negocio, nombre, slug FROM negocios WHERE id_usuario = ? OR id_negocio = ? LIMIT 1',
            [(int)$usuario['id_usuario'], $idVinculado]
        );
        $_SESSION['negocio'] = $negocio ? [
            'id'     => (int)$negocio['id_negocio'],
            'nombre' => (string)$negocio['nombre'],
            'slug'   => (string)$negocio['slug'],
        ] : null;

        return ['ok' => true];
    }

    private static function registrarFallo(string $email, ?array $fila): void
    {
        $intentos = $fila ? (int)$fila['intentos'] + 1 : 1;
        $bloqueo  = $intentos >= LOGIN_MAX_INTENTOS
            ? date('Y-m-d H:i:s', time() + LOGIN_BLOQUEO_MIN * 60)
            : null;

        if ($fila) {
            Database::run(
                'UPDATE login_intentos SET intentos = ?, ultimo_intento = NOW(), bloqueado_hasta = ? WHERE email = ?',
                [$intentos, $bloqueo, $email]
            );
        } else {
            Database::run(
                'INSERT INTO login_intentos (email, intentos, ultimo_intento, bloqueado_hasta) VALUES (?, ?, NOW(), ?)',
                [$email, $intentos, $bloqueo]
            );
        }
    }

    private static function limpiarIntentos(string $email): void
    {
        Database::run('DELETE FROM login_intentos WHERE email = ?', [$email]);
    }

    public static function check(): bool
    {
        return isset($_SESSION['usuario']);
    }

    public static function user(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    public static function negocioId(): ?int
    {
        return isset($_SESSION['negocio']['id']) ? (int)$_SESSION['negocio']['id'] : null;
    }

    public static function negocio(): ?array
    {
        return $_SESSION['negocio'] ?? null;
    }

    /** Exige sesión iniciada para el panel de administración. */
    public static function requireAdmin(): void
    {
        if (!self::check() || self::user()['rol'] !== 'admin') {
            flash('error', 'Inicia sesión para acceder al panel de administración.');
            redirect('login');
        }
        if (self::negocioId() === null) {
            flash('error', 'Tu cuenta todavía no tiene un negocio asociado.');
            redirect('registro');
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
