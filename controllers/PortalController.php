<?php
declare(strict_types=1);

/** Portal público de reservas del cliente (HU-005 y HU-006). */
final class PortalController
{
    /** Portada: redirige al primer negocio publicado (o a la bienvenida). */
    public static function inicio(): void
    {
        $negocio = Database::one('SELECT slug FROM negocios ORDER BY id_negocio LIMIT 1');
        if ($negocio === null) {
            View::share('negocioPortal', APP_NAME);
            View::share('negocioInfo', 'Todavía no hay negocios publicados');
            View::render('portal/bienvenida', ['titulo' => 'Bienvenido a ReservaFácil']);
            return;
        }
        redirect('negocio/' . $negocio['slug']);
    }

    /** Pantalla de reserva: servicios, calendario, horas y datos del cliente. */
    public static function negocio(string $slug): void
    {
        $negocio = Database::one('SELECT * FROM negocios WHERE slug = ?', [$slug]);
        if ($negocio === null) {
            http_response_code(404);
            View::render('error/404', ['titulo' => 'Negocio no encontrado']);
            return;
        }

        $idNegocio = (int)$negocio['id_negocio'];

        $servicios = Database::all(
            'SELECT id_servicio, nombre, descripcion, duracion_min, precio
               FROM servicios
              WHERE id_negocio = ? AND activo = 1
              ORDER BY nombre',
            [$idNegocio]
        );

        // Días del horizonte de reserva con al menos un bloque de atención.
        $hoy       = new DateTime(hoy());
        $horizonte = (clone $hoy)->modify('+' . ajuste_int('reserva_max_dias', RESERVA_MAX_DIAS) . ' days');
        $dias      = Database::all(
            'SELECT DISTINCT dia_semana FROM horarios_atencion WHERE id_negocio = ?',
            [$idNegocio]
        );
        $diasAtencion = array_map(static fn($r) => (int)$r['dia_semana'], $dias);

        $bloqueos = Database::all(
            'SELECT DATE(fecha_inicio) AS d1, DATE(fecha_fin) AS d2 FROM bloqueos WHERE id_negocio = ?',
            [$idNegocio]
        );

        // Calendario: meses visibles desde hoy hasta el horizonte.
        $meses = [];
        $cursor = new DateTime('first day of this month', new DateTimeZone(APP_TIMEZONE));
        $cursor->setDate((int)$hoy->format('Y'), (int)$hoy->format('n'), 1);
        while ($cursor <= $horizonte) {
            $meses[] = self::mes($cursor, $hoy, $horizonte, $diasAtencion, $bloqueos, $idNegocio);
            $cursor = (clone $cursor)->modify('first day of next month');
        }

        // Hoy: primer servicio como preselección (preferimos el más representativo).
        $primero = $servicios[0] ?? null;
        foreach ($servicios as $s) {
            if ($s['nombre'] === 'Corte de caballero') {
                $primero = $s;
                break;
            }
        }

        $diaHoy = Availability::diaSemana(hoy());
        $hoyBloques = Database::all(
            'SELECT TIME_FORMAT(hora_inicio, "%H:%i") AS ini, TIME_FORMAT(hora_fin, "%H:%i") AS fin
               FROM horarios_atencion WHERE id_negocio = ? AND dia_semana = ? ORDER BY hora_inicio',
            [$idNegocio, $diaHoy]
        );
        $info = trim(($negocio['direccion'] ?? '') . '  ·  ' . ($negocio['telefono'] ?? ''), '  ·');
        $info .= $hoyBloques !== []
            ? '  ·  Hoy atendemos ' . $hoyBloques[0]['ini'] . ' – ' . $hoyBloques[count($hoyBloques) - 1]['fin']
            : '  ·  Hoy no atendemos';

        View::share('negocioPortal', (string)$negocio['nombre']);
        View::share('negocioInfo', $info);

        View::render('portal/negocio', [
            'titulo'   => 'Reservar cita — ' . $negocio['nombre'],
            'negocio'  => $negocio,
            'servicios'=> $servicios,
            'meses'    => $meses,
            'primero'  => $primero,
        ]);
    }

    /** Construye un mes del calendario con el estado de cada día. */
    private static function mes(
        DateTime $mes,
        DateTime $hoy,
        DateTime $horizonte,
        array $diasAtencion,
        array $bloqueos,
        int $idNegocio
    ): array {
        $zona = new DateTimeZone(APP_TIMEZONE);
        $primerDia = (clone $mes)->setTime(0, 0);
        $ultimoDia = (clone $mes)->modify('last day of this month')->setTime(23, 59, 59);

        $total = (int)$mes->format('t');
        $offset = ((int)$primerDia->format('N') + 6) % 7; // 0 = lunes

        $celdas = array_fill(0, $offset, null);

        for ($dia = 1; $dia <= $total; $dia++) {
            $fecha = sprintf('%s-%02d', $mes->format('Y-m'), $dia);
            $ts = (new DateTime($fecha, $zona))->getTimestamp();
            $semana = (int)(new DateTime($fecha, $zona))->format('N') - 1;

            $disponible = true;
            $motivo = '';

            if (new DateTime($fecha, $zona) < (clone $hoy)->setTime(0, 0)) {
                $disponible = false;
                $motivo = 'Fecha pasada';
            } elseif ($ts > $horizonte->getTimestamp()) {
                $disponible = false;
                $motivo = 'Fuera del horizonte de reserva';
            } elseif (!in_array($semana, $diasAtencion, true)) {
                $disponible = false;
                $motivo = 'Día sin atención';
            }

            if ($disponible) {
                foreach ($bloqueos as $b) {
                    if ($fecha >= $b['d1'] && $fecha <= $b['d2']) {
                        $disponible = false;
                        $motivo = 'Día bloqueado';
                        break;
                    }
                }
            }

            // Día disponible pero sin horas libres (agenda llena) se deshabilita.
            if ($disponible) {
                $libras = Database::scalar(
                    'SELECT COUNT(*) FROM horarios_atencion WHERE id_negocio = ? AND dia_semana = ?',
                    [$idNegocio, $semana]
                );
                if ((int)$libras === 0) {
                    $disponible = false;
                    $motivo = 'Sin atención';
                }
            }

            $celdas[] = [
                'dia'         => $dia,
                'fecha'       => $fecha,
                'disponible'  => $disponible,
                'motivo'      => $motivo,
                'hoy'         => $fecha === $hoy->format('Y-m-d'),
                'pasado'      => new DateTime($fecha, $zona) < (clone $hoy)->setTime(0, 0),
                'despues'     => $ts > $horizonte->getTimestamp(),
            ];
        }

        while (count($celdas) % 7 !== 0) {
            $celdas[] = null;
        }

        $mesesNombres = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return [
            'nombre' => $mesesNombres[(int)$mes->format('n')] . ' ' . $mes->format('Y'),
            'celdas' => $celdas,
            'semana' => ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sá', 'Do'],
        ];
    }

    /** Registra la cita (HU-006) y redirige a la confirmación. */
    public static function crear(): void
    {
        verify_csrf();

        $slug     = trim((string)($_POST['negocio'] ?? ''));
        $idServicio = (int)($_POST['servicio'] ?? 0);
        $fecha    = trim((string)($_POST['fecha'] ?? ''));
        $hora     = trim((string)($_POST['hora'] ?? ''));
        $cliente  = [
            'nombre'   => trim((string)($_POST['nombre'] ?? '')),
            'email'    => trim((string)($_POST['email'] ?? '')),
            'telefono' => preg_replace('/\D+/', '', (string)($_POST['telefono'] ?? '')) ?? '',
        ];

        $negocio = Database::one('SELECT id_negocio FROM negocios WHERE slug = ?', [$slug]);
        if ($negocio === null) {
            flash('error', 'El negocio seleccionado no existe.');
            redirect('');
        }
        $idNegocio = (int)$negocio['id_negocio'];

        $v = Validator::make($cliente + ['fecha' => $fecha, 'hora' => $hora])
            ->required('nombre', 'Tu nombre completo')
            ->soloLetras('nombre', 'nombre completo')
            ->length('nombre', 'Tu nombre completo', 3, 80)
            ->required('email', 'El correo electrónico')
            ->email('email', 'El correo electrónico')
            ->required('telefono', 'Tu celular')
            ->telefono('telefono', 'celular')
            ->required('fecha', 'La fecha')
            ->fechaDisponible('fecha', 'La fecha')
            ->required('hora', 'La hora')
            ->pattern('hora', 'La hora', '/^([01]\d|2[0-3]):[0-5]\d$/', 'Selecciona una hora válida.');

        if ($idServicio <= 0) {
            $v->fail('servicio', 'Selecciona un servicio para continuar.');
        } elseif (Database::scalar(
            'SELECT COUNT(*) FROM servicios WHERE id_servicio = ? AND id_negocio = ? AND activo = 1',
            [$idServicio, $idNegocio]
        ) == 0) {
            $v->fail('servicio', 'El servicio elegido ya no está disponible.');
        }

        if (!isset($_POST['acepta'])) {
            $v->fail('acepta', 'Debes aceptar los términos y el tratamiento de tus datos.');
        }

        if ($v->fails()) {
            remember_old($_POST);
            flash('error', $v->first());
            redirect('negocio/' . $slug);
        }

        $inicio = $fecha . ' ' . $hora . ':00';
        $res = Availability::crear($idNegocio, $idServicio, $inicio, $cliente);

        if (!$res['ok']) {
            flash('error', $res['mensaje']);
            redirect('negocio/' . $slug);
        }

        flash('success', 'Tu cita fue registrada correctamente.');
        redirect('reserva/confirmacion/' . $res['codigo']);
    }

    /** Confirmación con el código RSV (HU-007). */
    public static function confirmacion(string $codigo): void
    {
        $cita = Availability::porCodigo($codigo);
        if ($cita === null) {
            http_response_code(404);
            View::render('error/404', ['titulo' => 'Reserva no encontrada']);
            return;
        }

        $recordatorio = date('d M, H:i', strtotime((string)$cita['fecha_hora_inicio'] . ' -1 day'));

        View::share('negocioPortal', (string)$cita['negocio']);
        $info = trim(($cita['direccion'] ?? '') . '  ·  ' . ($cita['negocio_telefono'] ?? ''), '  ·');
        $hoyBloques = Database::all(
            'SELECT TIME_FORMAT(hora_inicio, "%H:%i") AS ini, TIME_FORMAT(hora_fin, "%H:%i") AS fin
               FROM horarios_atencion WHERE id_negocio = ? AND dia_semana = ? ORDER BY hora_inicio',
            [(int)$cita['id_negocio'], Availability::diaSemana(hoy())]
        );
        if ($hoyBloques !== []) {
            $info .= '  ·  Hoy atendemos ' . $hoyBloques[0]['ini'] . ' – ' . $hoyBloques[count($hoyBloques) - 1]['fin'];
        }
        View::share('negocioInfo', $info);

        View::render('portal/confirmacion', [
            'titulo'      => 'Reserva confirmada',
            'cita'        => $cita,
            'codigo'      => $codigo,
            'recordatorio'=> $recordatorio,
        ]);
    }
}
