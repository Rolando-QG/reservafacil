<?php
declare(strict_types=1);

/** Panel de administración del negocio (HU-001, HU-002, HU-003, HU-004). */
final class AdminController
{
    private static function negocio(): array
    {
        Auth::requireAdmin();
        $negocio = Database::one(
            'SELECT * FROM negocios WHERE id_negocio = ?',
            [Auth::negocioId()]
        );
        if ($negocio === null) {
            flash('error', 'No se encontró tu negocio.');
            redirect('login');
        }
        return $negocio;
    }

    // ---------------------------------------------------------- Dashboard
    public static function dashboard(): void
    {
        $negocio = self::negocio();
        $id = (int)$negocio['id_negocio'];
        $hoy = hoy();

        $citasHoy = (int)Database::scalar(
            "SELECT COUNT(*) FROM citas
              WHERE id_negocio = ? AND DATE(fecha_hora_inicio) = ?
                AND estado IN ('confirmada','atendida')",
            [$id, $hoy]
        );

        $ayer = date('Y-m-d', strtotime('-1 day'));
        $citasAyer = (int)Database::scalar(
            "SELECT COUNT(*) FROM citas
              WHERE id_negocio = ? AND DATE(fecha_hora_inicio) = ?
                AND estado IN ('confirmada','atendida')",
            [$id, $ayer]
        );

        $pendientes = (int)Database::scalar(
            "SELECT COUNT(*) FROM citas WHERE id_negocio = ? AND estado = 'confirmada'
                AND fecha_hora_inicio >= NOW()",
            [$id]
        );

        $totalServicios = (int)Database::scalar(
            'SELECT COUNT(*) FROM servicios WHERE id_negocio = ?', [$id]
        );
        $activos = (int)Database::scalar(
            'SELECT COUNT(*) FROM servicios WHERE id_negocio = ? AND activo = 1', [$id]
        );

        // Ocupación de la semana: horas citadas / horas de atención de la semana en curso.
        $lunes = date('Y-m-d', strtotime('monday this week'));
        $domingo = date('Y-m-d', strtotime('sunday this week'));

        $horasCitadas = (float)Database::scalar(
            "SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, fecha_hora_inicio, fecha_hora_fin)), 0)
               FROM citas
              WHERE id_negocio = ?
                AND fecha_hora_inicio >= ? AND fecha_hora_inicio < DATE_ADD(?, INTERVAL 1 DAY)
                AND estado IN ('confirmada','atendida')",
            [$id, $lunes, $domingo]
        );

        $horasAtencion = 0.0;
        for ($i = 0; $i < 7; $i++) {
            $dia = date('w', strtotime($lunes . " +$i days"));   // 0=domingo
            $semana = $dia === 0 ? 6 : $dia - 1;                 // 0=lunes
            $horasAtencion += (float)Database::scalar(
                'SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, hora_inicio, hora_fin)), 0)
                   FROM horarios_atencion WHERE id_negocio = ? AND dia_semana = ?',
                [$id, $semana]
            );
        }
        $ocupacion = $horasAtencion > 0
            ? (int)round(($horasCitadas / $horasAtencion) * 100)
            : 0;

        // Agenda semanal (lunes a viernes de la semana actual).
        $agenda = [];
        for ($i = 0; $i < 5; $i++) {
            $fecha = date('Y-m-d', strtotime($lunes . " +$i days"));
            $agenda[$fecha] = Database::all(
                "SELECT c.id_cita, c.fecha_hora_inicio, c.fecha_hora_fin, c.estado,
                        s.nombre AS servicio, s.precio, cl.nombre AS cliente
                   FROM citas c
                   JOIN servicios s  ON s.id_servicio = c.id_servicio
                   JOIN clientes  cl ON cl.id_cliente  = c.id_cliente
                  WHERE c.id_negocio = ? AND DATE(c.fecha_hora_inicio) = ?
                  ORDER BY c.fecha_hora_inicio",
                [$id, $fecha]
            );
        }

        $ultimas = Database::all(
            "SELECT c.fecha_hora_inicio, c.estado, s.nombre AS servicio, cl.nombre AS cliente
               FROM citas c
               JOIN servicios s  ON s.id_servicio = c.id_servicio
               JOIN clientes  cl ON cl.id_cliente  = c.id_cliente
              WHERE c.id_negocio = ?
              ORDER BY c.creado_en DESC LIMIT 6",
            [$id]
        );

        View::render('admin/dashboard', [
            'titulo'        => 'Dashboard',
            'negocio'       => $negocio,
            'citasHoy'      => $citasHoy,
            'deltaHoy'      => $citasHoy - $citasAyer,
            'pendientes'    => $pendientes,
            'activos'       => $activos,
            'totalServicios'=> $totalServicios,
            'ocupacion'     => $ocupacion,
            'agenda'        => $agenda,
            'lunes'         => $lunes,
            'ultimas'       => $ultimas,
        ]);
    }

    // ----------------------------------------------------------- Servicios
    public static function servicios(): void
    {
        $negocio = self::negocio();
        $id = (int)$negocio['id_negocio'];

        $servicios = Database::all(
            'SELECT * FROM servicios WHERE id_negocio = ? ORDER BY activo DESC, nombre',
            [$id]
        );
        $activos = (int)Database::scalar(
            'SELECT COUNT(*) FROM servicios WHERE id_negocio = ? AND activo = 1', [$id]
        );

        View::render('admin/servicios', [
            'titulo'     => 'Servicios',
            'negocio'    => $negocio,
            'servicios'  => $servicios,
            'activos'    => $activos,
            'editando'   => null,
        ]);
    }

    /** Crea o actualiza un servicio (HU-002). */
    public static function guardarServicio(?int $id = null): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $data = [
            'nombre'       => trim((string)($_POST['nombre'] ?? '')),
            'duracion_min' => trim((string)($_POST['duracion_min'] ?? '')),
            'precio'       => str_replace(',', '.', trim((string)($_POST['precio'] ?? ''))),
            'descripcion'  => trim((string)($_POST['descripcion'] ?? '')),
            'activo'       => isset($_POST['activo']) ? 1 : 0,
        ];

        $v = Validator::make($data)
            ->required('nombre', 'El nombre del servicio')
            ->length('nombre', 'El nombre del servicio', 3, 80)
            ->required('duracion_min', 'La duración')
            ->duracion('duracion_min', 'duracion')
            ->required('precio', 'El precio')
            ->precio('precio', 'El precio')
            ->length('descripcion', 'La descripción', 0, 250);

        if ($v->fails()) {
            if (is_ajax()) {
                json_out(['ok' => false, 'errores' => $v->errors()], 422);
            }
            remember_old($_POST);
            flash('error', $v->first());
            redirect('admin/servicios');
        }

        $duplicado = Database::one(
            'SELECT id_servicio FROM servicios WHERE id_negocio = ? AND nombre = ?' . ($id ? ' AND id_servicio <> ?' : ''),
            $id ? [$nid, $data['nombre'], $id] : [$nid, $data['nombre']]
        );
        if ($duplicado !== null) {
            $msg = 'Ya tienes un servicio con ese nombre.';
            if (is_ajax()) {
                json_out(['ok' => false, 'errores' => ['nombre' => $msg]], 422);
            }
            flash('error', $msg);
            redirect('admin/servicios');
        }

        if ($id) {
            Database::run(
                'UPDATE servicios SET nombre = ?, duracion_min = ?, precio = ?, descripcion = ?, activo = ?
                  WHERE id_servicio = ? AND id_negocio = ?',
                [$data['nombre'], (int)$data['duracion_min'], $data['precio'], $data['descripcion'], $data['activo'], $id, $nid]
            );
            $msg = 'Servicio actualizado correctamente.';
        } else {
            Database::run(
                'INSERT INTO servicios (id_negocio, nombre, duracion_min, precio, descripcion, activo)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$nid, $data['nombre'], (int)$data['duracion_min'], $data['precio'], $data['descripcion'], $data['activo']]
            );
            $msg = 'Servicio creado correctamente.';
        }

        if (is_ajax()) {
            json_out(['ok' => true, 'mensaje' => $msg]);
        }
        flash('success', $msg);
        redirect('admin/servicios');
    }

    /** Desactiva/elimina un servicio (HU-002). */
    public static function eliminarServicio(int $id): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $tieneCitas = (int)Database::scalar(
            'SELECT COUNT(*) FROM citas WHERE id_servicio = ? AND id_negocio = ?
                AND estado IN (\'confirmada\',\'atendida\') AND fecha_hora_inicio >= NOW()',
            [$id, $nid]
        ) > 0;

        if ($tieneCitas) {
            flash('error', 'No puedes eliminar un servicio con citas futuras. Desactívalo en su lugar.');
            redirect('admin/servicios');
        }

        Database::run('DELETE FROM servicios WHERE id_servicio = ? AND id_negocio = ?', [$id, $nid]);
        flash('success', 'Servicio eliminado correctamente.');
        redirect('admin/servicios');
    }

    // ------------------------------------------------------ Disponibilidad
    public static function disponibilidad(): void
    {
        $negocio = self::negocio();
        $id = (int)$negocio['id_negocio'];

        $horarios = Database::all(
            'SELECT dia_semana, TIME_FORMAT(hora_inicio, "%H:%i") AS ini, TIME_FORMAT(hora_fin, "%H:%i") AS fin
               FROM horarios_atencion WHERE id_negocio = ? ORDER BY dia_semana, hora_inicio',
            [$id]
        );

        $matriz = array_fill(0, 7, []);
        foreach ($horarios as $h) {
            $matriz[(int)$h['dia_semana']][] = [$h['ini'], $h['fin']];
        }

        $bloqueos = Database::all(
            'SELECT id_bloqueo, titulo,
                    DATE(fecha_inicio) AS desde, DATE(fecha_fin) AS hasta
               FROM bloqueos
              WHERE id_negocio = ?
              ORDER BY fecha_inicio',
            [$id]
        );

        View::render('admin/disponibilidad', [
            'titulo'   => 'Disponibilidad',
            'negocio'  => $negocio,
            'matriz'   => $matriz,
            'horarios' => $horarios,
            'bloqueos' => $bloqueos,
        ]);
    }

    /** Guarda la disponibilidad semanal (HU-003) a partir de la matriz de horas. */
    public static function guardarDisponibilidad(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        // Horario general usado por el atajo "Aplicar a todos los días".
        $desde = trim((string)($_POST['desde'] ?? '09:00'));
        $hasta = trim((string)($_POST['hasta'] ?? '18:00'));
        $pausaIni = trim((string)($_POST['pausa_ini'] ?? ''));
        $pausaFin = trim((string)($_POST['pausa_fin'] ?? ''));

        // Matriz enviada por la vista: slots[dia][HH:MM] = 1
        $slots = (array)($_POST['slots'] ?? []);

        $v = Validator::make([
            'desde' => $desde, 'hasta' => $hasta,
            'pausa_ini' => $pausaIni, 'pausa_fin' => $pausaFin,
        ])
            ->required('desde', 'La hora de apertura')
            ->hora('desde', 'hora de apertura')
            ->required('hasta', 'La hora de cierre')
            ->hora('hasta', 'hora de cierre');

        if ($desde !== '' && $hasta !== '' && $hasta <= $desde) {
            $v->fail('hasta', 'La hora de cierre debe ser posterior a la de inicio.');
        }

        if (($pausaIni === '') !== ($pausaFin === '')) {
            $v->fail('pausa_ini', 'Completa ambas horas de la pausa o déjalas vacías.');
        } elseif ($pausaIni !== '') {
            $v->hora('pausa_ini', 'hora de pausa')->hora('pausa_fin', 'hora de pausa');
            if ($pausaIni < $desde || $pausaFin > $hasta || $pausaFin <= $pausaIni) {
                $v->fail('pausa_ini', 'La pausa debe estar dentro del horario de atención.');
            }
        }

        // Convierte la matriz en bloques por día (agrupando horas consecutivas).
        $bloques = [];
        foreach ($slots as $dia => $marcas) {
            $dia = (int)$dia;
            if ($dia < 0 || $dia > 6 || !is_array($marcas)) {
                continue;
            }
            $horas = [];
            foreach ($marcas as $hh => $on) {
                if ($on && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$hh)) {
                    $horas[] = (string)$hh;
                }
            }
            sort($horas);
            if (!$horas) {
                continue;
            }

            $inicio = $horas[0];
            $anterior = $horas[0];
            for ($i = 1; $i < count($horas); $i++) {
                $esperado = date('H:i', strtotime($anterior . ' +1 hour'));
                if ($horas[$i] !== $esperado) {
                    $bloques[$dia][] = [$inicio, $esperado];
                    $inicio = $horas[$i];
                }
                $anterior = $horas[$i];
            }
            $bloques[$dia][] = [$inicio, date('H:i', strtotime($anterior . ' +1 hour'))];
        }

        if ($bloques === []) {
            $v->fail('slots', 'Selecciona al menos un día y una hora de atención.');
        }

        if ($v->fails()) {
            remember_old($_POST);
            flash('error', $v->first());
            redirect('admin/disponibilidad');
        }

        Database::transaction(function (PDO $pdo) use ($nid, $bloques) {
            $pdo->prepare('DELETE FROM horarios_atencion WHERE id_negocio = ?')->execute([$nid]);
            $stmt = $pdo->prepare(
                'INSERT INTO horarios_atencion (id_negocio, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)'
            );
            foreach ($bloques as $dia => $rangos) {
                foreach ($rangos as [$ini, $fin]) {
                    $stmt->execute([$nid, $dia, $ini . ':00', $fin . ':00']);
                }
            }
        });

        flash('success', 'Disponibilidad actualizada. Los clientes ya ven las nuevas horas.');
        redirect('admin/disponibilidad');
    }

    // ---------------------------------------------------------------- Citas
    public static function citas(): void
    {
        $negocio = self::negocio();
        $id = (int)$negocio['id_negocio'];

        $filtro = (string)($_GET['estado'] ?? '');
        $busqueda = trim((string)($_GET['q'] ?? ''));

        $sql = 'SELECT c.*, s.nombre AS servicio, s.precio, cl.nombre AS cliente,
                       cl.email AS cliente_email, cl.telefono AS cliente_telefono
                  FROM citas c
                  JOIN servicios s  ON s.id_servicio = c.id_servicio
                  JOIN clientes  cl ON cl.id_cliente  = c.id_cliente
                 WHERE c.id_negocio = ?';
        $params = [$id];

        if ($filtro !== '' && in_array($filtro, ['confirmada', 'atendida', 'cancelada', 'no_asistida'], true)) {
            $sql .= ' AND c.estado = ?';
            $params[] = $filtro;
        }
        if ($busqueda !== '') {
            $sql .= ' AND (cl.nombre LIKE ? OR cl.email LIKE ? OR s.nombre LIKE ?)';
            $like = '%' . $busqueda . '%';
            array_push($params, $like, $like, $like);
        }
        $sql .= ' ORDER BY c.fecha_hora_inicio DESC LIMIT 200';

        $citas = Database::all($sql, $params);

        $conteos = [];
        foreach (['confirmada', 'atendida', 'cancelada', 'no_asistida'] as $est) {
            $conteos[$est] = (int)Database::scalar(
                'SELECT COUNT(*) FROM citas WHERE id_negocio = ? AND estado = ?',
                [$id, $est]
            );
        }

        View::render('admin/citas', [
            'titulo'   => 'Citas',
            'negocio'  => $negocio,
            'citas'    => $citas,
            'conteos'  => $conteos,
            'filtro'   => $filtro,
            'busqueda' => $busqueda,
        ]);
    }

    /** Cambia el estado de una cita (HU-004). */
    public static function cambiarEstadoCita(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $id = (int)($_POST['id_cita'] ?? 0);
        $estado = (string)($_POST['estado'] ?? '');
        $permitidos = ['confirmada', 'atendida', 'cancelada', 'no_asistida'];

        if ($id <= 0 || !in_array($estado, $permitidos, true)) {
            flash('error', 'Datos inválidos para actualizar la cita.');
            redirect('admin/citas');
        }

        $existe = Database::scalar(
            'SELECT COUNT(*) FROM citas WHERE id_cita = ? AND id_negocio = ?',
            [$id, $nid]
        );
        if (!(int)$existe) {
            flash('error', 'La cita solicitada no existe.');
            redirect('admin/citas');
        }

        Database::run('UPDATE citas SET estado = ? WHERE id_cita = ? AND id_negocio = ?', [$estado, $id, $nid]);

        if (is_ajax()) {
            json_out(['ok' => true, 'mensaje' => 'Estado actualizado.']);
        }
        flash('success', 'Estado de la cita actualizado.');
        redirect('admin/citas');
    }

    // -------------------------------------------------------------- Usuarios
    /** Id del propietario del negocio (cuenta que lo creó). */
    private static function propietarioId(int $negocio): int
    {
        return (int)Database::scalar('SELECT id_usuario FROM negocios WHERE id_negocio = ?', [$negocio]);
    }

    /** Usuarios con acceso al panel: el propietario + los vinculados al negocio. */
    private static function listaUsuarios(int $negocio): array
    {
        $dueno = self::propietarioId($negocio);
        $lista = Database::all(
            'SELECT id_usuario, nombre, email, rol, activo, creado_en, id_negocio
               FROM usuarios
              WHERE id_usuario = ? OR id_negocio = ?
              ORDER BY (id_usuario = ?) DESC, nombre',
            [$dueno, $negocio, $dueno]
        );
        foreach ($lista as &$u) {
            $u['es_dueno'] = (int)$u['id_usuario'] === $dueno;
        }
        unset($u);
        return $lista;
    }

    /** Cuenta activas con acceso al panel del negocio. */
    private static function administradoresActivos(int $negocio): int
    {
        $dueno = self::propietarioId($negocio);
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM usuarios
              WHERE rol = \'admin\' AND activo = 1 AND (id_usuario = ? OR id_negocio = ?)',
            [$dueno, $negocio]
        );
    }

    /** Usuario del negocio o null (evita editar cuentas de otros negocios). */
    private static function usuarioDelNegocio(int $id, int $negocio): ?array
    {
        $dueno = self::propietarioId($negocio);
        return Database::one(
            'SELECT * FROM usuarios WHERE id_usuario = ? AND (id_usuario = ? OR id_negocio = ?)',
            [$id, $dueno, $negocio]
        );
    }

    public static function usuarios(): void
    {
        $negocio = self::negocio();
        $id = (int)$negocio['id_negocio'];
        $lista = self::listaUsuarios($id);

        $editando = null;
        if (isset($_GET['editar'])) {
            foreach ($lista as $u) {
                if ((int)$u['id_usuario'] === (int)$_GET['editar']) {
                    $editando = $u;
                    break;
                }
            }
        }
        $nuevo = isset($_GET['nuevo']);

        $passwordId = 0;
        $passwordNombre = '';
        if (isset($_GET['password'])) {
            foreach ($lista as $u) {
                if ((int)$u['id_usuario'] === (int)$_GET['password']) {
                    $passwordId = (int)$u['id_usuario'];
                    $passwordNombre = (string)$u['nombre'];
                    break;
                }
            }
        }

        View::render('admin/usuarios', [
            'titulo'         => 'Usuarios',
            'negocio'        => $negocio,
            'usuarios'       => $lista,
            'editando'       => $editando,
            'nuevo'          => $nuevo,
            'duenoId'        => self::propietarioId($id),
            'yoId'           => (int)(Auth::user()['id'] ?? 0),
            'passwordId'     => $passwordId,
            'passwordNombre' => $passwordNombre,
        ]);
    }

    /** Crea o actualiza un usuario del negocio. */
    public static function guardarUsuario(?int $id = null): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $destino = 'admin/usuarios' . ($id ? '?editar=' . $id : '?nuevo=1');

        $data = [
            'nombre'    => trim((string)($_POST['nombre'] ?? '')),
            'email'     => trim((string)($_POST['email'] ?? '')),
            'password'  => (string)($_POST['password'] ?? ''),
            'password2' => (string)($_POST['password2'] ?? ''),
            'activo'    => isset($_POST['activo']) ? 1 : 0,
        ];

        $v = Validator::make($data)
            ->required('nombre', 'El nombre')
            ->pattern('nombre', 'El nombre', '/^[A-Za-zÁÉÍÓÚÑáéíóúñ .\'-]{3,80}$/',
                'Ingresa un nombre válido (letras,3 a 80 caracteres).')
            ->required('email', 'El correo electrónico')
            ->email('email', 'El correo electrónico');

        $objetivo = $id !== null ? self::usuarioDelNegocio($id, $nid) : null;
        if ($id !== null && $objetivo === null) {
            flash('error', 'El usuario solicitado no existe o no pertenece a tu negocio.');
            redirect('admin/usuarios');
        }

        $esNuevo = $objetivo === null;
        $claveNueva = $data['password'] !== '';
        $esDueno = $objetivo !== null && (int)$objetivo['id_usuario'] === self::propietarioId($nid);

        if ($esNuevo || $claveNueva) {
            if ($data['password'] === '') {
                $v->fail('password', 'La contraseña es obligatoria.');
            } elseif (strlen($data['password']) < 8
                || !preg_match('/[A-Z]/', $data['password'])
                || !preg_match('/\d/', $data['password'])) {
                $v->fail('password', 'La contraseña debe tener mínimo 8 caracteres, una mayúscula y un número.');
            }
            if ($data['password'] !== $data['password2']) {
                $v->fail('password2', 'Las contraseñas no coinciden.');
            }
        }

        if (!$esNuevo && !$data['activo'] && (int)$objetivo['id_usuario'] === (int)(Auth::user()['id'])) {
            $v->fail('activo', 'No puedes desactivar tu propia cuenta.');
        }
        if (!$esNuevo && !$data['activo'] && $esDueno) {
            $v->fail('activo', 'No puedes desactivar la cuenta del propietario del negocio.');
        }
        if (!$esNuevo && !$data['activo'] && (bool)$objetivo['activo']
            && (string)$objetivo['rol'] === 'admin'
            && self::administradoresActivos($nid) <= 1) {
            $v->fail('activo', 'Debe quedar al menos una cuenta activa con acceso al panel.');
        }

        if ($v->fails()) {
            remember_old($data);
            flash('error', $v->first());
            redirect($destino);
        }

        $duplicado = Database::one(
            'SELECT id_usuario FROM usuarios WHERE email = ?' . ($id ? ' AND id_usuario <> ?' : ''),
            $id ? [$data['email'], $id] : [$data['email']]
        );
        if ($duplicado !== null) {
            remember_old($data);
            flash('error', 'Ya existe una cuenta con ese correo electrónico.');
            redirect($destino);
        }

        if (!$esNuevo) {
            Database::run(
                'UPDATE usuarios SET nombre = ?, email = ?, activo = ? WHERE id_usuario = ? AND (id_usuario = ? OR id_negocio = ?)',
                [$data['nombre'], $data['email'], $data['activo'], $id, self::propietarioId($nid), $nid]
            );
            if ($claveNueva) {
                Database::run('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?',
                    [password_hash($data['password'], PASSWORD_BCRYPT), $id]);
            }
            $msg = 'Usuario actualizado correctamente.';
        } else {
            Database::run(
                'INSERT INTO usuarios (nombre, email, password_hash, rol, id_negocio, activo) VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $data['nombre'],
                    $data['email'],
                    password_hash($data['password'], PASSWORD_BCRYPT),
                    'admin',
                    $nid,
                    $data['activo'],
                ]
            );
            $msg = 'Usuario creado. Ya puede iniciar sesión con su correo y contraseña.';
        }

        flash('success', $msg);
        redirect('admin/usuarios');
    }

    /** Restablece la contraseña de un usuario del negocio. */
    public static function passwordUsuario(int $id): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $objetivo = self::usuarioDelNegocio($id, $nid);
        if ($objetivo === null) {
            flash('error', 'El usuario solicitado no existe.');
            redirect('admin/usuarios');
        }

        $data = [
            'password'  => (string)($_POST['password'] ?? ''),
            'password2' => (string)($_POST['password2'] ?? ''),
        ];

        $v = Validator::make($data)
            ->required('password', 'La contraseña');

        if ($data['password'] !== '' && (strlen($data['password']) < 8
            || !preg_match('/[A-Z]/', $data['password'])
            || !preg_match('/\d/', $data['password']))) {
            $v->fail('password', 'La contraseña debe tener mínimo 8 caracteres, una mayúscula y un número.');
        }
        if ($data['password'] !== $data['password2']) {
            $v->fail('password2', 'Las contraseñas no coinciden.');
        }

        if ($v->fails()) {
            remember_old($data);
            flash('error', $v->first());
            redirect('admin/usuarios?password=' . $id);
        }

        Database::run('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?',
            [password_hash($data['password'], PASSWORD_BCRYPT), $id]);

        flash('success', 'Contraseña restablecida para ' . $objetivo['nombre'] . '.');
        redirect('admin/usuarios');
    }

    /** Activa o desactiva una cuenta. */
    public static function alternarUsuario(int $id): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $objetivo = self::usuarioDelNegocio($id, $nid);
        if ($objetivo === null) {
            flash('error', 'El usuario solicitado no existe.');
            redirect('admin/usuarios');
        }

        $quedaraActivo = !(bool)$objetivo['activo'];
        $esDueno = (int)$objetivo['id_usuario'] === self::propietarioId($nid);

        if ($quedaraActivo === false) {
            if ($id === (int)(Auth::user()['id'])) {
                flash('error', 'No puedes desactivar tu propia cuenta.');
                redirect('admin/usuarios');
            }
            if ($esDueno) {
                flash('error', 'No puedes desactivar la cuenta del propietario del negocio.');
                redirect('admin/usuarios');
            }
            if ((string)$objetivo['rol'] === 'admin' && self::administradoresActivos($nid) <= 1) {
                flash('error', 'Debe quedar al menos una cuenta activa con acceso al panel.');
                redirect('admin/usuarios');
            }
        }

        Database::run('UPDATE usuarios SET activo = ? WHERE id_usuario = ?', [$quedaraActivo ? 1 : 0, $id]);
        flash('success', $quedaraActivo
            ? 'Cuenta activada. Ya puede iniciar sesión.'
            : 'Cuenta desactivada. No podrá iniciar sesión.');
        redirect('admin/usuarios');
    }

    /** Elimina una cuenta que no tiene datos propios asociados. */
    public static function eliminarUsuario(int $id): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $objetivo = self::usuarioDelNegocio($id, $nid);
        if ($objetivo === null) {
            flash('error', 'El usuario solicitado no existe.');
            redirect('admin/usuarios');
        }
        if ($id === (int)(Auth::user()['id'])) {
            flash('error', 'No puedes eliminar tu propia cuenta.');
            redirect('admin/usuarios');
        }
        if ((int)$objetivo['id_usuario'] === self::propietarioId($nid)) {
            flash('error', 'La cuenta del propietario no se puede eliminar. Puedes desactivarla.');
            redirect('admin/usuarios');
        }
        if ((string)$objetivo['rol'] === 'admin' && self::administradoresActivos($nid) <= 1) {
            flash('error', 'Debe quedar al menos una cuenta activa con acceso al panel.');
            redirect('admin/usuarios');
        }

        Database::run('DELETE FROM usuarios WHERE id_usuario = ? AND (id_usuario = ? OR id_negocio = ?)',
            [$id, self::propietarioId($nid), $nid]);

        flash('success', 'Usuario eliminado correctamente.');
        redirect('admin/usuarios');
    }

    // -------------------------------------------------------------- Reportes
    /** Rango de fechas del reporte (desde/hasta) con valores por defecto seguros. */
    private static function rangoReporte(): array
    {
        $esFecha = static fn(string $f): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) === 1
            && DateTime::createFromFormat('Y-m-d', $f)?->format('Y-m-d') === $f;

        $desde = trim((string)($_GET['desde'] ?? ''));
        $hasta = trim((string)($_GET['hasta'] ?? ''));

        // Por defecto: los últimos 30 días (mismo rango que el atajo "30 días").
        if (!$esFecha($desde)) {
            $desde = date('Y-m-d', strtotime('-29 days'));
        }
        if (!$esFecha($hasta)) {
            $hasta = hoy();
        }
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        // Máximo un año por consulta para mantener el reporte ligero.
        $limite = date('Y-m-d', strtotime($hasta . ' -365 days'));
        if ($desde < $limite) {
            $desde = $limite;
        }
        return [$desde, $hasta];
    }

    /** Ventana [desde, hasta+1 día) para comparar contra DATETIME. */
    private static function ventana(string $desde, string $hasta): array
    {
        return [$desde, date('Y-m-d', strtotime($hasta . ' +1 day'))];
    }

    public static function reportes(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        [$desde, $hasta] = self::rangoReporte();
        [$ini, $fin] = self::ventana($desde, $hasta);

        $estados = ['confirmada' => 0, 'atendida' => 0, 'cancelada' => 0, 'no_asistida' => 0];
        foreach (Database::all(
            'SELECT estado, COUNT(*) AS c FROM citas
              WHERE id_negocio = ? AND fecha_hora_inicio >= ? AND fecha_hora_inicio < ?
              GROUP BY estado',
            [$nid, $ini, $fin]
        ) as $fila) {
            $estados[(string)$fila['estado']] = (int)$fila['c'];
        }
        $total = array_sum($estados);

        $ingresos = (float)Database::scalar(
            "SELECT COALESCE(SUM(s.precio), 0)
               FROM citas c JOIN servicios s ON s.id_servicio = c.id_servicio
              WHERE c.id_negocio = ? AND c.estado = 'atendida'
                AND c.fecha_hora_inicio >= ? AND c.fecha_hora_inicio < ?",
            [$nid, $ini, $fin]
        );

        $minutosAtendidos = (int)Database::scalar(
            "SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, c.fecha_hora_inicio, c.fecha_hora_fin)), 0)
               FROM citas c
              WHERE c.id_negocio = ? AND c.estado = 'atendida'
                AND c.fecha_hora_inicio >= ? AND c.fecha_hora_inicio < ?",
            [$nid, $ini, $fin]
        );

        $clientesUnicos = (int)Database::scalar(
            'SELECT COUNT(DISTINCT id_cliente) FROM citas
              WHERE id_negocio = ? AND fecha_hora_inicio >= ? AND fecha_hora_inicio < ?',
            [$nid, $ini, $fin]
        );

        $nuevosClientes = (int)Database::scalar(
            'SELECT COUNT(*) FROM clientes
              WHERE creado_en >= ? AND creado_en < ?',
            [$ini, $fin]
        );

        $asistencia = ($estados['atendida'] + $estados['no_asistida']) > 0
            ? (int)round($estados['atendida'] / ($estados['atendida'] + $estados['no_asistida']) * 100)
            : 0;

        // Serie para el gráfico: por día (hasta 2 meses) o por mes.
        $diasRango = (int)((strtotime($hasta) - strtotime($desde)) / 86400) + 1;
        $porMes = $diasRango > 62;

        $serieBruta = Database::all(
            'SELECT DATE(fecha_hora_inicio) AS dia, COUNT(*) AS c
               FROM citas
              WHERE id_negocio = ? AND fecha_hora_inicio >= ? AND fecha_hora_inicio < ?
              GROUP BY DATE(fecha_hora_inicio)
              ORDER BY dia',
            [$nid, $ini, $fin]
        );
        $acumulado = [];
        foreach ($serieBruta as $fila) {
            $clave = $porMes ? substr((string)$fila['dia'], 0, 7) : (string)$fila['dia'];
            $acumulado[$clave] = ($acumulado[$clave] ?? 0) + (int)$fila['c'];
        }

        $serie = [];
        if ($porMes) {
            $cursor = new DateTime(substr($desde, 0, 7) . '-01');
            $finMes = new DateTime(substr($hasta, 0, 7) . '-01');
            while ($cursor <= $finMes) {
                $clave = $cursor->format('Y-m');
                $serie[] = [
                    'etiqueta' => $cursor->format('m/y'),
                    'titulo'   => ucfirst($cursor->format('F Y')),
                    'valor'    => $acumulado[$clave] ?? 0,
                ];
                $cursor->modify('first day of next month');
            }
        } else {
            $cursor = new DateTime($desde);
            $finDia = new DateTime($hasta);
            while ($cursor <= $finDia) {
                $clave = $cursor->format('Y-m-d');
                $serie[] = [
                    'etiqueta' => $cursor->format('d'),          // etiqueta corta: cabe en el eje
                    'titulo'   => fecha_corta($clave),           // texto completo en el tooltip
                    'valor'    => $acumulado[$clave] ?? 0,
                ];
                $cursor->modify('+1 day');
            }
        }
        $maxSerie = $serie === [] ? 0 : max(array_column($serie, 'valor'));

        $servicios = Database::all(
            "SELECT s.nombre AS servicio,
                    COUNT(*) AS total,
                    SUM(c.estado = 'atendida') AS atendidas,
                    COALESCE(SUM(CASE WHEN c.estado = 'atendida' THEN s.precio END), 0) AS ingreso
               FROM citas c JOIN servicios s ON s.id_servicio = c.id_servicio
              WHERE c.id_negocio = ? AND c.fecha_hora_inicio >= ? AND c.fecha_hora_inicio < ?
              GROUP BY s.id_servicio, s.nombre
              ORDER BY total DESC, servicio
              LIMIT 15",
            [$nid, $ini, $fin]
        );

        $topClientes = Database::all(
            'SELECT cl.nombre AS cliente, cl.email AS email,
                    COUNT(*) AS citas, MAX(c.fecha_hora_inicio) AS ultima
               FROM citas c JOIN clientes cl ON cl.id_cliente = c.id_cliente
              WHERE c.id_negocio = ? AND c.fecha_hora_inicio >= ? AND c.fecha_hora_inicio < ?
              GROUP BY c.id_cliente, cl.nombre, cl.email
              ORDER BY citas DESC, cliente
              LIMIT 10',
            [$nid, $ini, $fin]
        );

        $resumenDiario = Database::all(
            'SELECT DATE(fecha_hora_inicio) AS dia, COUNT(*) AS c
               FROM citas
              WHERE id_negocio = ? AND fecha_hora_inicio >= ? AND fecha_hora_inicio < ?
              GROUP BY DATE(fecha_hora_inicio)
              ORDER BY c DESC, dia
              LIMIT 5',
            [$nid, $ini, $fin]
        );

        View::render('admin/reportes', [
            'titulo'        => 'Reportes',
            'negocio'       => $negocio,
            'desde'         => $desde,
            'hasta'         => $hasta,
            'estados'       => $estados,
            'total'         => $total,
            'ingresos'      => $ingresos,
            'minutos'       => $minutosAtendidos,
            'clientes'      => $clientesUnicos,
            'nuevos'        => $nuevosClientes,
            'asistencia'    => $asistencia,
            'serie'         => $serie,
            'maxSerie'      => $maxSerie,
            'porMes'        => $porMes,
            'servicios'     => $servicios,
            'topClientes'   => $topClientes,
            'resumenDiario' => $resumenDiario,
        ]);
    }

    /** GET /admin/reportes/citas.csv — exporta las citas del rango en CSV. */
    public static function exportarCitas(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        [$desde, $hasta] = self::rangoReporte();
        [$ini, $fin] = self::ventana($desde, $hasta);

        $citas = Database::all(
            "SELECT CONCAT('RSV-', YEAR(c.creado_en), '-', LPAD(c.id_cita, 5, '0')) AS codigo,
                    c.fecha_hora_inicio, c.fecha_hora_fin, c.estado,
                    cl.nombre AS cliente, cl.email, cl.telefono,
                    s.nombre AS servicio, s.precio
               FROM citas c
               JOIN servicios s  ON s.id_servicio = c.id_servicio
               JOIN clientes  cl ON cl.id_cliente  = c.id_cliente
              WHERE c.id_negocio = ? AND c.fecha_hora_inicio >= ? AND c.fecha_hora_inicio < ?
              ORDER BY c.fecha_hora_inicio",
            [$nid, $ini, $fin]
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="citas_' . $desde . '_' . $hasta . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel abra acentos
        fputcsv($salida, [
            'Código', 'Fecha', 'Hora inicio', 'Hora fin', 'Cliente', 'Correo', 'Teléfono',
            'Servicio', 'Precio', 'Estado',
        ], ';');
        foreach ($citas as $c) {
            fputcsv($salida, [
                $c['codigo'],
                substr((string)$c['fecha_hora_inicio'], 0, 10),
                substr((string)$c['fecha_hora_inicio'], 11, 5),
                substr((string)$c['fecha_hora_fin'], 11, 5),
                $c['cliente'],
                $c['email'],
                $c['telefono'],
                $c['servicio'],
                number_format((float)$c['precio'], 2, '.', ''),
                $c['estado'],
            ], ';');
        }
        fclose($salida);
        exit;
    }

    // ---------------------------------------------------------- Configuración
    public static function configuracion(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        $usuario = Database::one('SELECT * FROM usuarios WHERE id_usuario = ?', [(int)Auth::user()['id']]);

        View::render('admin/configuracion', [
            'titulo'   => 'Configuración',
            'negocio'  => $negocio,
            'usuario'  => $usuario,
            'dias'     => ajuste_int('reserva_max_dias', RESERVA_MAX_DIAS),
            'rejilla'  => ajuste_int('slot_minutos', SLOT_MINUTES),
            'duenoId'  => self::propietarioId($nid),
            'yoId'     => (int)(Auth::user()['id'] ?? 0),
        ]);
    }

    /** POST /admin/configuracion — guarda la sección indicada en `seccion`. */
    public static function guardarConfiguracion(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $seccion = (string)($_POST['seccion'] ?? '');

        if ($seccion === 'negocio') {
            self::guardarDatosNegocio($negocio, $nid);
        } elseif ($seccion === 'cuenta') {
            self::guardarCuenta();
        } elseif ($seccion === 'password') {
            self::guardarPasswordPropia();
        } elseif ($seccion === 'ajustes') {
            self::guardarAjustes();
        } else {
            flash('error', 'Sección de configuración no reconocida.');
            redirect('admin/configuracion');
        }
    }

    private static function guardarDatosNegocio(array $negocio, int $nid): void
    {
        $data = [
            'nombre'      => trim((string)($_POST['nombre'] ?? '')),
            'slug'        => strtolower(trim((string)($_POST['slug'] ?? ''))),
            'descripcion' => trim((string)($_POST['descripcion'] ?? '')),
            'direccion'   => trim((string)($_POST['direccion'] ?? '')),
            'telefono'    => trim((string)($_POST['telefono'] ?? '')),
            'email'       => trim((string)($_POST['email'] ?? '')),
        ];

        $v = Validator::make($data)
            ->required('nombre', 'El nombre del negocio')
            ->length('nombre', 'El nombre del negocio', 3, 80)
            ->required('slug', 'La dirección del portal')
            ->pattern('slug', 'La dirección del portal', '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                'Usa solo letras minúsculas, números y guiones (ej. barberia-el-corte).')
            ->length('slug', 'La dirección del portal', 3, 90)
            ->length('descripcion', 'La descripción', 0, 250)
            ->length('direccion', 'La dirección', 0, 120);

        if ($data['telefono'] !== '' && preg_match('/^[0-9+\s\-()]{6,20}$/', $data['telefono']) !== 1) {
            $v->fail('telefono', 'Ingresa un teléfono válido (máximo 20 caracteres).');
        }
        if ($data['email'] !== '') {
            $v->email('email', 'El correo del negocio');
        }

        $duplicado = Database::one(
            'SELECT id_negocio FROM negocios WHERE slug = ? AND id_negocio <> ?',
            [$data['slug'], $nid]
        );
        if ($duplicado !== null) {
            $v->fail('slug', 'Esa dirección ya está en uso. Elige otra.');
        }

        if ($v->fails()) {
            remember_old($data);
            flash('error', $v->first());
            redirect('admin/configuracion');
        }

        Database::run(
            'UPDATE negocios SET nombre = ?, slug = ?, descripcion = ?, direccion = ?, telefono = ?, email = ?
              WHERE id_negocio = ?',
            [$data['nombre'], $data['slug'], $data['descripcion'], $data['direccion'],
             $data['telefono'], $data['email'], $nid]
        );

        // La sesión conserva el slug actualizado para el enlace del portal.
        if (isset($_SESSION['negocio'])) {
            $_SESSION['negocio']['nombre'] = $data['nombre'];
            $_SESSION['negocio']['slug'] = $data['slug'];
        }

        flash('success', 'Datos del negocio actualizados.');
        redirect('admin/configuracion');
    }

    private static function guardarCuenta(): void
    {
        $yoId = (int)Auth::user()['id'];

        $data = [
            'nombre' => trim((string)($_POST['nombre'] ?? '')),
            'email'  => trim((string)($_POST['email'] ?? '')),
        ];

        $v = Validator::make($data)
            ->required('nombre', 'Tu nombre')
            ->pattern('nombre', 'Tu nombre', '/^[A-Za-zÁÉÍÓÚÑáéíóúñ .\'-]{3,80}$/',
                'Ingresa un nombre válido (letras, 3 a 80 caracteres).')
            ->required('email', 'El correo electrónico')
            ->email('email', 'El correo electrónico');

        $duplicado = Database::one(
            'SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario <> ?',
            [$data['email'], $yoId]
        );
        if ($duplicado !== null) {
            $v->fail('email', 'Ya existe otra cuenta con ese correo electrónico.');
        }

        if ($v->fails()) {
            remember_old(['cuenta_nombre' => $data['nombre'], 'cuenta_email' => $data['email']]);
            flash('error', $v->first());
            redirect('admin/configuracion');
        }

        Database::run('UPDATE usuarios SET nombre = ?, email = ? WHERE id_usuario = ?',
            [$data['nombre'], $data['email'], $yoId]);

        $_SESSION['usuario']['nombre'] = $data['nombre'];
        $_SESSION['usuario']['email'] = $data['email'];

        flash('success', 'Tu cuenta fue actualizada.');
        redirect('admin/configuracion');
    }

    private static function guardarPasswordPropia(): void
    {
        $yoId = (int)Auth::user()['id'];

        $data = [
            'actual'    => (string)($_POST['actual'] ?? ''),
            'password'  => (string)($_POST['password'] ?? ''),
            'password2' => (string)($_POST['password2'] ?? ''),
        ];

        $usuario = Database::one('SELECT password_hash FROM usuarios WHERE id_usuario = ?', [$yoId]);
        $v = Validator::make($data)->required('actual', 'Tu contraseña actual');

        if ($usuario !== null && $data['actual'] !== '' && !password_verify($data['actual'], (string)$usuario['password_hash'])) {
            $v->fail('actual', 'La contraseña actual no es correcta.');
        }
        if ($data['password'] === '') {
            $v->fail('password', 'La nueva contraseña es obligatoria.');
        } elseif (strlen($data['password']) < 8
            || !preg_match('/[A-Z]/', $data['password'])
            || !preg_match('/\d/', $data['password'])) {
            $v->fail('password', 'La contraseña debe tener mínimo 8 caracteres, una mayúscula y un número.');
        }
        if ($data['password'] !== $data['password2']) {
            $v->fail('password2', 'Las contraseñas no coinciden.');
        }

        if ($v->fails()) {
            remember_old($data);
            flash('error', $v->first());
            redirect('admin/configuracion');
        }

        Database::run('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?',
            [password_hash($data['password'], PASSWORD_BCRYPT), $yoId]);

        flash('success', 'Contraseña actualizada. Usa la nueva en tu próximo inicio de sesión.');
        redirect('admin/configuracion');
    }

    private static function guardarAjustes(): void
    {
        $dias    = trim((string)($_POST['reserva_max_dias'] ?? ''));
        $rejilla = trim((string)($_POST['slot_minutos'] ?? ''));

        if (!ctype_digit($dias) || (int)$dias < 7 || (int)$dias > 365) {
            flash('error', 'El horizonte de reserva debe estar entre 7 y 365 días.');
            redirect('admin/configuracion');
        }
        if (!in_array($rejilla, ['10', '15', '30', '45', '60'], true)) {
            flash('error', 'El intervalo de horas debe ser 10, 15, 30, 45 o 60 minutos.');
            redirect('admin/configuracion');
        }

        Database::run(
            'INSERT INTO ajustes (clave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            ['reserva_max_dias', (string)(int)$dias]
        );
        Database::run(
            'INSERT INTO ajustes (clave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            ['slot_minutos', $rejilla]
        );

        flash('success', 'Parámetros de reserva actualizados. Ya se aplican al portal.');
        redirect('admin/configuracion');
    }

    // -------------------------------------------------------------- Bloqueos
    /** POST /admin/bloqueos — crea un bloqueo (feriado, descanso, vacaciones). */
    public static function guardarBloqueo(): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $desde  = trim((string)($_POST['fecha_desde'] ?? ''));
        $hasta  = trim((string)($_POST['fecha_fin'] ?? ''));

        $esFecha = static fn(string $f): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) === 1
            && DateTime::createFromFormat('Y-m-d', $f)?->format('Y-m-d') === $f;

        $v = Validator::make(['titulo' => $titulo])
            ->required('titulo', 'El motivo del bloqueo')
            ->length('titulo', 'El motivo del bloqueo', 3, 80);

        if (!$esFecha($desde)) {
            $v->fail('fecha_desde', 'Selecciona la fecha de inicio.');
        }
        if (!$esFecha($hasta)) {
            $v->fail('fecha_fin', 'Selecciona la fecha de fin.');
        }
        if ($esFecha($desde) && $esFecha($hasta) && $hasta < $desde) {
            $v->fail('fecha_fin', 'La fecha de fin no puede ser anterior a la de inicio.');
        }

        if ($v->fails()) {
            remember_old(['titulo' => $titulo, 'fecha_desde' => $desde, 'fecha_fin' => $hasta]);
            flash('error', $v->first());
            redirect('admin/disponibilidad');
        }

        Database::run(
            'INSERT INTO bloqueos (id_negocio, titulo, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?)',
            [$nid, $titulo, $desde . ' 00:00:00', $hasta . ' 23:59:59']
        );

        flash('success', 'Bloqueo registrado. Esos días ya no aceptan reservas.');
        redirect('admin/disponibilidad');
    }

    /** POST /admin/bloqueos/{id}/eliminar */
    public static function eliminarBloqueo(int $id): void
    {
        $negocio = self::negocio();
        $nid = (int)$negocio['id_negocio'];
        verify_csrf();

        $borrados = Database::run('DELETE FROM bloqueos WHERE id_bloqueo = ? AND id_negocio = ?', [$id, $nid]);
        flash($borrados > 0 ? 'success' : 'error',
            $borrados > 0 ? 'Bloqueo eliminado.' : 'El bloqueo solicitado no existe.');
        redirect('admin/disponibilidad');
    }
}
