<?php
declare(strict_types=1);

/** API REST consumida por el frontend del portal (horas libres). */
final class ApiController
{
    /**
     * GET /api/disponibilidad?negocio=slug&servicio=ID&fecha=YYYY-MM-DD
     * Devuelve las horas libres de la fecha para el servicio indicado.
     */
    public static function disponibilidad(): void
    {
        $slug      = trim((string)($_GET['negocio'] ?? ''));
        $idServicio = (int)($_GET['servicio'] ?? 0);
        $fecha     = trim((string)($_GET['fecha'] ?? ''));

        $negocio = Database::one('SELECT id_negocio FROM negocios WHERE slug = ?', [$slug]);
        if ($negocio === null) {
            json_out(['ok' => false, 'mensaje' => 'Negocio no encontrado.'], 404);
        }

        $v = Validator::make(['fecha' => $fecha])
            ->required('fecha', 'La fecha')
            ->fechaDisponible('fecha', 'La fecha');

        if ($v->fails()) {
            json_out(['ok' => false, 'mensaje' => $v->first()], 422);
        }

        $idNegocio = (int)$negocio['id_negocio'];

        if ($idServicio <= 0 || Database::scalar(
            'SELECT COUNT(*) FROM servicios WHERE id_servicio = ? AND id_negocio = ? AND activo = 1',
            [$idServicio, $idNegocio]
        ) == 0) {
            json_out(['ok' => false, 'mensaje' => 'Selecciona un servicio válido.'], 422);
        }

        $horas = Availability::horasDisponibles($idNegocio, $idServicio, $fecha);

        $dia = Availability::diaSemana($fecha);
        $bloques = Database::all(
            'SELECT TIME_FORMAT(hora_inicio, "%H:%i") AS ini, TIME_FORMAT(hora_fin, "%H:%i") AS fin
               FROM horarios_atencion WHERE id_negocio = ? AND dia_semana = ? ORDER BY hora_inicio',
            [$idNegocio, $dia]
        );

        json_out([
            'ok'      => true,
            'fecha'   => $fecha,
            'dia'     => nombre_dia($dia),
            'bloques' => $bloques,
            'horas'   => $horas,
            'total'   => count($horas),
        ]);
    }
}
