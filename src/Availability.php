<?php
declare(strict_types=1);

/**
 * Reglas de negocio de la disponibilidad y de las citas.
 * Es el corazón de las HU-005 (ver disponibilidad) y HU-006 (reservar cita).
 */
final class Availability
{
    /** Día de la semana con 0 = lunes ... 6 = domingo (formato MySQL WEEKDAY). */
    public static function diaSemana(string $fecha): int
    {
        return (int)(new DateTime($fecha))->format('N') - 1;
    }

    /** Bloques de atención de un negocio para una fecha concreta. */
    public static function horariosDelDia(int $negocio, string $fecha): array
    {
        return Database::all(
            'SELECT hora_inicio, hora_fin
               FROM horarios_atencion
              WHERE id_negocio = ? AND dia_semana = ?
              ORDER BY hora_inicio',
            [$negocio, self::diaSemana($fecha)]
        );
    }

    /** ¿Existe alguna cita confirmada que se cruce con el rango? */
    public static function solapa(int $negocio, int $inicioTs, int $finTs, ?int $excluirCita = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM citas
                 WHERE id_negocio = ?
                   AND estado IN (\'confirmada\', \'atendida\')
                   AND fecha_hora_inicio < ?
                   AND fecha_hora_fin > ?';
        $params = [$negocio, date('Y-m-d H:i:s', $finTs), date('Y-m-d H:i:s', $inicioTs)];

        if ($excluirCita !== null) {
            $sql .= ' AND id_cita <> ?';
            $params[] = $excluirCita;
        }

        return (int)Database::scalar($sql, $params) > 0;
    }

    /** ¿El rango cae dentro de un bloqueo (feriado, descanso)? */
    public static function bloqueado(int $negocio, int $inicioTs, int $finTs): bool
    {
        return (int)Database::scalar(
            'SELECT COUNT(*) FROM bloqueos
              WHERE id_negocio = ?
                AND fecha_inicio < ?
                AND fecha_fin > ?',
            [$negocio, date('Y-m-d H:i:s', $finTs), date('Y-m-d H:i:s', $inicioTs)]
        ) > 0;
    }

    /** ¿El rango completo cabe dentro de un solo bloque de atención del día? */
    public static function dentroDeHorario(int $negocio, int $inicioTs, int $finTs): bool
    {
        foreach (self::horariosDelDia($negocio, date('Y-m-d', $inicioTs)) as $bloque) {
            $bIni = strtotime(date('Y-m-d', $inicioTs) . ' ' . $bloque['hora_inicio']);
            $bFin = strtotime(date('Y-m-d', $inicioTs) . ' ' . $bloque['hora_fin']);
            if ($inicioTs >= $bIni && $finTs <= $bFin) {
                return true;
            }
        }
        return false;
    }

    /**
     * Horas libres para un servicio en una fecha (rejilla de 30 minutos).
     * Excluye: horas pasadas, solapes de citas, bloqueos y horarios fuera de atención.
     */
    public static function horasDisponibles(int $negocio, int $servicio, string $fecha, ?int $excluirCita = null): array
    {
        $serv = Database::one(
            'SELECT duracion_min FROM servicios WHERE id_servicio = ? AND id_negocio = ? AND activo = 1',
            [$servicio, $negocio]
        );
        if ($serv === null) {
            return [];
        }

        $duracion = (int)$serv['duracion_min'];
        $ahora = time();
        $rejilla = ajuste_int('slot_minutos', SLOT_MINUTES) * 60;
        $libres = [];

        foreach (self::horariosDelDia($negocio, $fecha) as $bloque) {
            $ini = strtotime($fecha . ' ' . $bloque['hora_inicio']);
            $fin = strtotime($fecha . ' ' . $bloque['hora_fin']);

            for ($t = $ini; $t + $duracion * 60 <= $fin; $t += $rejilla) {
                $finCita = $t + $duracion * 60;
                if ($t < $ahora) {
                    continue;
                }
                if (self::solapa($negocio, $t, $finCita, $excluirCita)) {
                    continue;
                }
                if (self::bloqueado($negocio, $t, $finCita)) {
                    continue;
                }
                $libres[] = date('H:i', $t);
            }
        }

        return array_values(array_unique($libres));
    }

    /**
     * Registra una cita validando horario, solape y bloqueo dentro de una transacción.
     * Devuelve ['ok' => bool, 'mensaje' => string, 'codigo' => string?].
     */
    public static function crear(int $negocio, int $servicio, string $inicio, array $cliente, ?int $excluirCita = null): array
    {
        $serv = Database::one(
            'SELECT duracion_min FROM servicios WHERE id_servicio = ? AND id_negocio = ? AND activo = 1',
            [$servicio, $negocio]
        );
        if ($serv === null) {
            return ['ok' => false, 'mensaje' => 'El servicio elegido ya no está disponible.'];
        }

        $inicioTs = strtotime($inicio);
        if ($inicioTs === false) {
            return ['ok' => false, 'mensaje' => 'La fecha y hora no son válidas.'];
        }
        $finTs = $inicioTs + (int)$serv['duracion_min'] * 60;

        if (!self::dentroDeHorario($negocio, $inicioTs, $finTs)) {
            return ['ok' => false, 'mensaje' => 'La fecha está fuera del horario de atención.'];
        }
        if (self::bloqueado($negocio, $inicioTs, $finTs)) {
            return ['ok' => false, 'mensaje' => 'Ese horario está bloqueado por el negocio. Elige otro.'];
        }

        return Database::transaction(function (PDO $pdo) use ($negocio, $servicio, $inicioTs, $finTs, $cliente, $excluirCita) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM citas
                  WHERE id_negocio = ?
                    AND estado IN (\'confirmada\', \'atendida\')
                    AND fecha_hora_inicio < ?
                    AND fecha_hora_fin > ?'
            );
            $stmt->execute([
                $negocio,
                date('Y-m-d H:i:s', $finTs),
                date('Y-m-d H:i:s', $inicioTs),
            ]);
            if ((int)$stmt->fetchColumn() > 0) {
                return ['ok' => false, 'mensaje' => 'Ese horario acaba de ser reservado. Elige otro.'];
            }

            $cStmt = $pdo->prepare('SELECT id_cliente FROM clientes WHERE email = ? LIMIT 1');
            $cStmt->execute([$cliente['email']]);
            $idCliente = $cStmt->fetchColumn();

            if (!$idCliente) {
                $iStmt = $pdo->prepare('INSERT INTO clientes (nombre, email, telefono) VALUES (?, ?, ?)');
                $iStmt->execute([$cliente['nombre'], $cliente['email'], $cliente['telefono']]);
                $idCliente = (int)$pdo->lastInsertId();
            } else {
                $uStmt = $pdo->prepare('UPDATE clientes SET nombre = ?, telefono = ? WHERE id_cliente = ?');
                $uStmt->execute([$cliente['nombre'], $cliente['telefono'], $idCliente]);
            }

            $iCita = $pdo->prepare(
                'INSERT INTO citas (id_negocio, id_servicio, id_cliente, fecha_hora_inicio, fecha_hora_fin, estado)
                 VALUES (?, ?, ?, ?, ?, \'confirmada\')'
            );
            $iCita->execute([
                $negocio,
                $servicio,
                (int)$idCliente,
                date('Y-m-d H:i:s', $inicioTs),
                date('Y-m-d H:i:s', $finTs),
            ]);
            $idCita = (int)$pdo->lastInsertId();

            return [
                'ok'      => true,
                'mensaje' => 'Reserva confirmada. Hemos enviado los detalles a tu correo.',
                'codigo'  => sprintf('RSV-%s-%05d', date('Y'), $idCita),
                'id'      => $idCita,
            ];
        });
    }

    /** Detalle completo de una cita por su código (para la pantalla de confirmación). */
    public static function porCodigo(string $codigo): ?array
    {
        return Database::one(
            "SELECT c.*, s.nombre AS servicio, s.duracion_min, s.precio,
                    cl.nombre AS cliente, cl.email AS cliente_email, cl.telefono AS cliente_telefono,
                    n.nombre AS negocio, n.slug, n.direccion, n.telefono AS negocio_telefono
               FROM citas c
               JOIN servicios s  ON s.id_servicio = c.id_servicio
               JOIN clientes  cl ON cl.id_cliente  = c.id_cliente
               JOIN negocios  n  ON n.id_negocio   = c.id_negocio
              WHERE CONCAT('RSV-', YEAR(c.creado_en), '-', LPAD(c.id_cita, 5, '0')) = ?
              LIMIT 1",
            [$codigo]
        );
    }
}
