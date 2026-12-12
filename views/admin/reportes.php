<?php
/**
 * Reportes del negocio: rendimiento por período, servicios, clientes y exportación CSV.
 * $desde / $hasta llegan ya validados desde AdminController::rangoReporte().
 */
$totalesEstado = [
    'atendida'    => ['Atendidas', 'verde'],
    'confirmada'  => ['Confirmadas', 'azul'],
    'cancelada'   => ['Canceladas', 'gris'],
    'no_asistida' => ['No asistidas', 'ambar'],
];
$paso = max(1, (int)ceil(count($serie) / 12));
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Reportes</h1>
        <p class="page-sub">
            <?= e($negocio['nombre']) ?> · del <b><?= e(fecha_corta($desde)) ?></b>
            al <b><?= e(fecha_corta($hasta)) ?></b>
        </p>
    </div>
    <form class="page-actions" method="get" action="<?= url('admin/reportes') ?>">
        <label class="field-inline">
            <span>Desde</span>
            <input class="input input-mini" type="date" name="desde" value="<?= e($desde) ?>" required>
        </label>
        <label class="field-inline">
            <span>Hasta</span>
            <input class="input input-mini" type="date" name="hasta" value="<?= e($hasta) ?>" required>
        </label>
        <button class="btn btn-outline btn-sm" type="submit">Aplicar</button>
        <a class="btn btn-primary btn-sm" href="<?= url('admin/reportes/citas.csv?desde=' . e($desde) . '&hasta=' . e($hasta)) ?>">
            Exportar CSV
        </a>
    </form>
</div>

<div class="chips">
    <?php
    $atajos = [
        'Hoy'       => [hoy(), hoy()],
        '7 días'    => [date('Y-m-d', strtotime('-6 days')), hoy()],
        '30 días'   => [date('Y-m-d', strtotime('-29 days')), hoy()],
        'Este mes'  => [date('Y-m-d', strtotime('first day of this month')), hoy()],
        'Este año'  => [date('Y') . '-01-01', hoy()],
    ];
    foreach ($atajos as $texto => [$d, $h]): ?>
        <a class="chip<?= ($d === $desde && $h === $hasta) ? ' is-active' : '' ?>"
           href="<?= url('admin/reportes?desde=' . $d . '&hasta=' . $h) ?>"><?= e($texto) ?></a>
    <?php endforeach; ?>
</div>

<div class="kpis">
    <div class="kpi">
        <span class="kpi-label">Citas en el período</span>
        <span class="kpi-value kpi-blue"><?= (int)$total ?></span>
        <span class="kpi-foot"><?= (int)$estados['confirmada'] ?> confirmadas</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Ingresos atendidos</span>
        <span class="kpi-value kpi-green"><?= soles($ingresos) ?></span>
        <span class="kpi-foot"><?= (int)$estados['atendida'] ?> citas atendidas</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Clientes atendidos</span>
        <span class="kpi-value kpi-blue"><?= (int)$clientes ?></span>
        <span class="kpi-foot"><?= (int)$nuevos ?> nuevos en el período</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Tasa de asistencia</span>
        <span class="kpi-value kpi-amber"><?= (int)$asistencia ?> %</span>
        <span class="kpi-foot">atendidas vs. no asistidas</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Citas por <?= $porMes ? 'mes' : 'día' ?></h2>
        <span class="panel-meta">Máximo <?= (int)$maxSerie ?> citas · <?= (int)$minutos ?> minutos atendidos</span>
    </div>

    <?php if (!$serie || $total === 0): ?>
        <p class="table-empty">No hay citas registradas en este período.</p>
    <?php else: ?>
        <div class="barras">
            <?php foreach ($serie as $i => $punto):
                $alto = $maxSerie > 0 ? max(3, (int)round($punto['valor'] / $maxSerie * 100)) : 3;
            ?>
                <div class="barra-col" title="<?= e($punto['titulo'] ?? $punto['etiqueta']) ?> · <?= (int)$punto['valor'] ?> cita(s)">
                    <div class="barra-track">
                        <span class="barra<?= $punto['valor'] === 0 ? ' is-empty' : '' ?>" style="height:<?= $alto ?>%"></span>
                    </div>
                    <span class="barra-label"><?= ($i % $paso === 0) ? e($punto['etiqueta']) : '' ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="leyenda">
        <?php foreach ($totalesEstado as $est => [$texto, $color]): ?>
            <span><i class="punto punto-<?= $color ?>"></i><?= $texto ?>: <b><?= (int)$estados[$est] ?></b></span>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel-grid">
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Servicios más solicitados</h2>
            <span class="panel-meta">ingresos de citas atendidas</span>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Servicio</th>
                    <th class="col-num">Citas</th>
                    <th class="col-num">Atendidas</th>
                    <th class="col-num">Ingresos</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$servicios): ?>
                    <tr><td colspan="4" class="table-empty">Sin datos en el período.</td></tr>
                <?php endif; ?>
                <?php foreach ($servicios as $s): ?>
                <tr>
                    <td><strong class="cell-nombre"><?= e($s['servicio']) ?></strong></td>
                    <td class="col-num"><?= (int)$s['total'] ?></td>
                    <td class="col-num"><?= (int)$s['atendidas'] ?></td>
                    <td class="col-num"><?= soles((float)$s['ingreso']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Clientes frecuentes</h2>
            <span class="panel-meta">top 10 del período</span>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th class="col-num">Citas</th>
                    <th class="col-num">Última</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$topClientes): ?>
                    <tr><td colspan="3" class="table-empty">Sin datos en el período.</td></tr>
                <?php endif; ?>
                <?php foreach ($topClientes as $c): ?>
                <tr>
                    <td>
                        <strong class="cell-nombre"><?= e($c['cliente']) ?></strong>
                        <small class="cell-desc"><?= e($c['email']) ?></small>
                    </td>
                    <td class="col-num"><?= (int)$c['citas'] ?></td>
                    <td class="col-num"><?= e(fecha_corta(substr((string)$c['ultima'], 0, 10))) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Días con más reservas</h2>
        <a class="panel-link" href="<?= url('admin/citas') ?>">Ver todas las citas</a>
    </div>
    <table class="table">
        <thead>
            <tr><th>Fecha</th><th class="col-num">Citas</th><th>Ocupación</th></tr>
        </thead>
        <tbody>
            <?php if (!$resumenDiario): ?>
                <tr><td colspan="3" class="table-empty">Sin datos en el período.</td></tr>
            <?php endif; ?>
            <?php
            $maxDia = $resumenDiario === [] ? 0 : max(array_map(static fn($r) => (int)$r['c'], $resumenDiario));
            foreach ($resumenDiario as $dia): ?>
            <tr>
                <td><strong><?= e(nombre_dia((int)(new DateTime((string)$dia['dia']))->format('N') - 1)) ?></strong>
                    · <?= e(fecha_corta((string)$dia['dia'])) ?></td>
                <td class="col-num"><?= (int)$dia['c'] ?></td>
                <td>
                    <div class="mini-barra">
                        <span style="width:<?= $maxDia > 0 ? max(4, (int)round((int)$dia['c'] / $maxDia * 100)) : 0 ?>%"></span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
