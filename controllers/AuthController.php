<?php
declare(strict_types=1);

/** Autenticación: inicio de sesión, registro de cuenta + negocio y cierre de sesión. */
final class AuthController
{
    public static function formulario(): void
    {
        if (Auth::check()) {
            redirect('admin');
        }
        View::render('auth/login', ['titulo' => 'Iniciar sesión']);
    }

    public static function ingresar(): void
    {
        verify_csrf();

        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $v = Validator::make(['email' => $email, 'password' => $password])
            ->required('email', 'El correo electrónico')
            ->email('email', 'El correo electrónico')
            ->required('password', 'La contraseña');

        if ($v->fails()) {
            flash('error', $v->first());
            redirect('login');
        }

        $resultado = Auth::attempt($email, $password);

        if (!$resultado['ok']) {
            if ($resultado['motivo'] === 'bloqueado') {
                flash('error', sprintf(
                    'Cuenta bloqueada tras %d intentos fallidos. Vuelve a intentar en %d minuto(s).',
                    LOGIN_MAX_INTENTOS,
                    $resultado['minutos']
                ));
            } else {
                flash('error', 'Correo o contraseña incorrectos. Verifica tus datos.');
            }
            redirect('login');
        }

        flash('success', 'Bienvenido(a) al panel de ReservaFácil.');
        redirect('admin');
    }

    public static function formRegistro(): void
    {
        if (Auth::check()) {
            redirect('admin');
        }
        View::render('auth/registro', ['titulo' => 'Crear cuenta']);
    }

    public static function registrar(): void
    {
        verify_csrf();

        $data = [
            'nombre'         => trim((string)($_POST['nombre'] ?? '')),
            'email'          => trim((string)($_POST['email'] ?? '')),
            'password'       => (string)($_POST['password'] ?? ''),
            'password2'      => (string)($_POST['password2'] ?? ''),
            'negocio'        => trim((string)($_POST['negocio'] ?? '')),
            'telefono'       => preg_replace('/\D+/', '', (string)($_POST['telefono'] ?? '')) ?? '',
        ];

        $v = Validator::make($data)
            ->required('nombre', 'Tu nombre completo')
            ->soloLetras('nombre', 'nombre completo')
            ->length('nombre', 'Tu nombre completo', 3, 80)
            ->required('email', 'El correo electrónico')
            ->email('email', 'El correo electrónico')
            ->required('password', 'La contraseña')
            ->required('negocio', 'El nombre del negocio')
            ->length('negocio', 'El nombre del negocio', 3, 80)
            ->required('telefono', 'El teléfono de contacto')
            ->telefono('telefono', 'El teléfono');

        if ($data['password'] !== '' && (
            strlen($data['password']) < 8
            || !preg_match('/[A-Z]/', $data['password'])
            || !preg_match('/\d/', $data['password'])
        )) {
            $v->fail('password', 'La contraseña debe tener mínimo 8 caracteres, una mayúscula y un número.');
        }

        if ($data['password'] !== $data['password2']) {
            $v->fail('password2', 'Las contraseñas no coinciden.');
        }

        if ($v->fails()) {
            remember_old($data);
            flash('error', $v->first());
            redirect('registro');
        }

        if (Database::scalar('SELECT COUNT(*) FROM usuarios WHERE email = ?', [$data['email']]) > 0) {
            remember_old($data);
            flash('error', 'Ya existe una cuenta con ese correo electrónico.');
            redirect('registro');
        }

        $slug = self::slugify($data['negocio']);
        $n = 2;
        $slugBase = $slug;
        while (Database::scalar('SELECT COUNT(*) FROM negocios WHERE slug = ?', [$slug]) > 0) {
            $slug = $slugBase . '-' . $n++;
        }

        Database::transaction(function (PDO $pdo) use ($data, $slug) {
            $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (?, ?, ?, ?)')
                ->execute([$data['nombre'], $data['email'], password_hash($data['password'], PASSWORD_BCRYPT), 'admin']);

            $idUsuario = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO negocios (id_usuario, nombre, slug, telefono) VALUES (?, ?, ?, ?)')
                ->execute([$idUsuario, $data['negocio'], $slug, $data['telefono']]);

            // El propietario queda vinculado a su propio negocio (usuarios.id_negocio)
            $pdo->prepare('UPDATE usuarios SET id_negocio = ? WHERE id_usuario = ?')
                ->execute([(int)$pdo->lastInsertId(), $idUsuario]);
        });

        flash('success', 'Cuenta creada. Ahora inicia sesión para configurar tu negocio.');
        redirect('login');
    }

    public static function salir(): void
    {
        Auth::logout();
        session_start();
        flash('success', 'Sesión cerrada correctamente.');
        redirect('login');
    }

    /** Genera un slug amigable (Barbería El Corte -> barberia-el-corte). */
    public static function slugify(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $tabla = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n', 'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o',
        ];
        $texto = strtr($texto, $tabla);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';
        return trim($texto, '-') ?: 'negocio';
    }
}
