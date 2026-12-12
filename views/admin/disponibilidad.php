<?php
/**
 * Disponibilidad semanal (HU-003).
 * Matriz de días (0–6) × horas; el servidor agrupa las horas consecutivas en bloques.
 */
$dias = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
$lunesSemana = new DateTime('monday this week');
$fechasSemana = [];
for ($i = 0; $i < 7; $i++) {
    $fechasSemana[] = (int)(clone $lunesSemana)->modify("+$i days")->format('j');
}

// Rango visible de la matriz (desde el inicio más temprano hasta el fin más tardío).
$minIni = '09:00';
$maxFin = '18:00';
if ($horarios) {
    $minIni = min(array_column($horarios, 'ini'));
    $maxFin = max(array_column($horarios, 'fin'));
}
$filas = [];
for ($t = strtotime($minIni); $t < strtotime($maxFin); $t += 3600) {
    $filas[] = date('H:i', $t);
}

$marcadas = array_fill(0, 7, []);
foreach ($horarios as $h) {
    for ($t = strtotime($h['ini']); $t < strtotime($h['fin']); $t += 3600) {
        $marcadas[(int)$h['dia_semana']][date('H:i', $t)] = true;
    }
}

$apertura = $minIni;
$cierre = $maxFin;
$pausaIni = '';
$pausaFin = '';
if (count($horarios) >= 2) {
    $porDia = [];
    foreach ($horarios as $h) {
        $porDia[(int)$h['dia_semana']][] = $h;
    }
    foreach ($porDia as $lista) {
        if (count($lista) >= 2 && $lista[0]['fin'] < $lista[1]['ini']) {
            $pausaIni = $lista[0]['fin'];
            $pausaFin = $lista[1]['ini'];
            $apertura = $lista[0]['ini'];
            $cierre = $lista[count($lista) - 1]['fin'];
            break;
        }
    }
}
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Disponibilidad semanal</h1>
        <p class="page-sub">Define los días y horas en los que tus clientes podrán reservar.</p>
    </div>
</div>

<form method="post" action="<?= url('admin/disponibilidad') ?>" id="form-disponibilidad">
    <?= csrf_field() ?>

    <div class="disp-grid">
        <div class="panel">
            <div class="panel-head">
                <h2 class="panel-title">Matriz de atención</h2>
                <span class="panel-meta">Marca las horas en las que atiendes</span>
            </div>

            <div class="matriz-scroll">
                <table class="matriz" id="matriz">
                    <thead>
                        <tr>
                            <th class="matiz-hora">Hora</th>
                            <?php foreach ($dias as $i => $d): ?>
                                <th><?= $d ?><small><?= $fechasSemana[$i] ?></small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $horaFila): ?>
                        <tr>
                            <th class="matiz-hora"><?= $horaFila ?></th>
                            <?php foreach ($dias as $d => $nombreDia): ?>
                                <td>
                                    <label class="celda<?= isset($marcadas[$d][$horaFila]) ? ' is-on' : '' ?>">
                                        <input type="checkbox" name="slots[<?= $d ?>][<?= $horaFila ?>]" value="1"
                                               <?= isset($marcadas[$d][$horaFila]) ? 'checked' : '' ?>>
                                        <span class="tick" aria-hidden="true"></span>
                                    </label>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="quick-actions">
                <button class="link" type="button" data-accion="dia-activo">Marcar horas de la tarde</button>
                <span class="sep">·</span>
                <button class="link" type="button" data-accion="copiar-lunes">Copiar lunes a todos los días</button>
                <span class="sep">·</span>
                <button class="link" type="button" data-accion="limpiar">Limpiar selección</button>
            </div>

            <p class="legend">
                Atiendes de lunes a viernes con pausa de 13:00 a 14:00 y sábados en la mañana:
                es la configuración por defecto. Cambia lo que necesites y guarda.
            </p>
        </div>

        <div class="panel panel-side">
            <div class="panel-head">
                <h2 class="panel-title">Horario general</h2>
            </div>

            <div class="grid-2">
                <label class="field">
                    <span class="field-label">Hora de apertura <b>*</b></span>
                    <input class="input" type="time" name="desde" id="f-desde" value="<?= e($apertura) ?>" required>
                </label>
                <label class="field">
                    <span class="field-label">Hora de cierre <b>*</b></span>
                    <input class="input" type="time" name="hasta" id="f-hasta" value="<?= e($cierre) ?>" required>
                </label>
            </div>

            <div class="grid-2">
                <label class="field">
                    <span class="field-label">Pausa desde</span>
                    <input class="input" type="time" name="pausa_ini" id="f-pausa-ini" value="<?= e($pausaIni) ?>">
                </label>
                <label class="field">
                    <span class="field-label">Pausa hasta</span>
                    <input class="input" type="time" name="pausa_fin" id="f-pausa-fin" value="<?= e($pausaFin) ?>">
                </label>
            </div>

            <button class="btn btn-outline btn-block" type="button" data-accion="aplicar">
                Aplicar horario a la matriz
            </button>

            <div class="resumen" id="resumen-disp"></div>

            <button class="btn btn-primary btn-block" type="submit">Guardar disponibilidad</button>

            <p class="side-note">Los días bloqueados (feriados, vacaciones) se configuran más abajo.</p>
        </div>
    </div>
</form>

<!-- ------------------------------------------------- Bloqueos / feriados -->
<div class="panel panel-bloqueos">
    <div class="panel-head">
        <h2 class="panel-title">Días bloqueados</h2>
        <span class="panel-meta">feriados, vacaciones o descansos: esos días no aceptan reservas</span>
    </div>

    <form method="post" action="<?= url('admin/bloqueos') ?>" class="form form-bloqueo">
        <?= csrf_field() ?>
        <div class="grid-bloqueo">
            <label class="field">
                <span class="field-label">Motivo <b>*</b></span>
                <input class="input" type="text" name="titulo" maxlength="80" required
                       placeholder="Ej. Fiestas patrias"
                       value="<?= e(old('titulo')) ?>">
            </label>
            <label class="field">
                <span class="field-label">Desde <b>*</b></span>
                <input class="input" type="date" name="fecha_desde" required
                       value="<?= e(old('fecha_desde')) ?>">
            </label>
            <label class="field">
                <span class="field-label">Hasta <b>*</b></span>
                <input class="input" type="date" name="fecha_fin" required
                       value="<?= e(old('fecha_fin')) ?>">
            </label>
            <div class="campo-accion">
                <button class="btn btn-primary" type="submit">Bloquear días</button>
            </div>
        </div>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Motivo</th>
                <th>Desde</th>
                <th>Hasta</th>
                <th class="col-acc">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$bloqueos): ?>
                <tr><td colspan="4" class="table-empty">No hay días bloqueados. Tu agenda está abierta todo el año.</td></tr>
            <?php endif; ?>
            <?php foreach ($bloqueos as $b): ?>
            <tr>
                <td><strong class="cell-nombre"><?= e($b['titulo']) ?></strong></td>
                <td><?= e(fecha_corta((string)$b['desde'])) ?></td>
                <td><?= e(fecha_corta((string)$b['hasta'])) ?></td>
                <td class="col-acc">
                    <form class="form-inline" method="post" action="<?= url('admin/bloqueos/' . (int)$b['id_bloqueo'] . '/eliminar') ?>"
                          data-confirmar="¿Eliminar el bloqueo “<?= e($b['titulo']) ?>”?">
                        <?= csrf_field() ?>
                        <button class="link link-red" type="submit">Eliminar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
