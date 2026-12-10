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

        View::render('admin/disponibilidad', [
            'titulo'  => 'Disponibilidad',
            'negocio' => $negocio,
            'matriz'  => $matriz,
            'horarios'=> $horarios,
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
}
