<?php /** Dashboard del panel (HU-001). */ ?>
<div class="page-head">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-sub">Resumen de <?= e($negocio['nombre']) ?> · <?= e(fecha_corta(hoy())) ?></p>
    </div>
    <a class="btn btn-primary" href="<?= url('admin/servicios') ?>">+ Nuevo servicio</a>
</div>

<div class="kpis">
    <div class="kpi">
        <span class="kpi-label">Citas de hoy</span>
        <span class="kpi-value kpi-blue"><?= (int)$citasHoy ?></span>
        <span class="kpi-foot"><?= ($deltaHoy >= 0 ? '+' : '') . $deltaHoy ?> vs. ayer</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Pendientes</span>
        <span class="kpi-value kpi-amber"><?= (int)$pendientes ?></span>
        <span class="kpi-foot">por atender</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Servicios activos</span>
        <span class="kpi-value kpi-green"><?= (int)$activos ?></span>
        <span class="kpi-foot">de <?= (int)$totalServicios ?> creados</span>
    </div>
    <div class="kpi">
        <span class="kpi-label">Ocupación de la semana</span>
        <span class="kpi-value kpi-blue"><?= (int)$ocupacion ?> %</span>
        <span class="kpi-foot">horas citadas vs. atención</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Agenda de la semana</h2>
        <span class="panel-meta">Lunes <?= e(fecha_corta($lunes)) ?> al viernes <?= e(fecha_corta(date('Y-m-d', strtotime($lunes . ' +4 days')))) ?></span>
    </div>

    <div class="agenda">
        <?php foreach ($agenda as $fecha => $citasDia): ?>
        <div class="agenda-dia">
            <div class="agenda-head"><?= e(nombre_dia((int)(new DateTime($fecha))->format('N') - 1)) ?> <?= e((int)(new DateTime($fecha))->format('j')) ?></div>
            <div class="agenda-cuerpo">
                <?php if (!$citasDia): ?>
                    <span class="agenda-vacio">Sin citas</span>
                <?php endif; ?>
                <?php foreach ($citasDia as $c): ?>
                <div class="cita-chip estado-<?= e($c['estado']) ?>" title="<?= e($c['cliente'] . ' · ' . $c['servicio']) ?>">
                    <b><?= e(hora($c['fecha_hora_inicio'])) ?></b>
                    <span><?= e($c['cliente']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="leyenda">
        <span><i class="punto estado-confirmada"></i>Confirmada</span>
        <span><i class="punto estado-atendida"></i>Atendida</span>
        <span><i class="punto estado-no_asistida"></i>No asistida</span>
        <span><i class="punto estado-cancelada"></i>Cancelada</span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Últimas reservas registradas</h2>
        <a class="panel-link" href="<?= url('admin/citas') ?>">Ver todas</a>
    </div>
    <table class="table">
        <thead>
            <tr><th>Fecha y hora</th><th>Cliente</th><th>Servicio</th><th>Estado</th></tr>
        </thead>
        <tbody>
            <?php if (!$ultimas): ?>
                <tr><td colspan="4" class="table-empty">Todavía no hay reservas.</td></tr>
            <?php endif; ?>
            <?php foreach ($ultimas as $c): ?>
            <tr>
                <td><?= e(fecha_corta($c['fecha_hora_inicio'])) ?> · <?= e(hora($c['fecha_hora_inicio'])) ?></td>
                <td><?= e($c['cliente']) ?></td>
                <td><?= e($c['servicio']) ?></td>
                <td><span class="badge badge-<?= e($c['estado']) ?>"><?= e(ucfirst(str_replace('_', ' ', $c['estado']))) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
