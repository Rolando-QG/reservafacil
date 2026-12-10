<?php /** Gestión de citas (HU-004). */ ?>
<div class="page-head">
    <div>
        <h1 class="page-title">Citas</h1>
        <p class="page-sub"><?= array_sum($conteos) ?> citas registradas en total</p>
    </div>
    <form class="page-actions" method="get" action="<?= url('admin/citas') ?>">
        <input class="input input-search" type="search" name="q" value="<?= e($busqueda) ?>"
               placeholder="Buscar por cliente o servicio…" aria-label="Buscar cita">
        <button class="btn btn-outline" type="submit">Buscar</button>
    </form>
</div>

<div class="chips">
    <a class="chip<?= $filtro === '' ? ' is-active' : '' ?>" href="<?= url('admin/citas') ?>">Todas</a>
    <?php foreach (['confirmada' => 'Confirmadas', 'atendida' => 'Atendidas',
                    'cancelada' => 'Canceladas', 'no_asistida' => 'No asistidas'] as $est => $label): ?>
        <a class="chip<?= $filtro === $est ? ' is-active' : '' ?>"
           href="<?= url('admin/citas?estado=' . $est) ?>">
            <?= $label ?> <b><?= (int)$conteos[$est] ?></b>
        </a>
    <?php endforeach; ?>
</div>

<div class="panel">
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Fecha y hora</th>
                <th>Cliente</th>
                <th>Servicio</th>
                <th class="col-num">Precio</th>
                <th>Estado</th>
                <th class="col-acc">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$citas): ?>
                <tr><td colspan="6" class="table-empty">No hay citas que coincidan con el filtro.</td></tr>
            <?php endif; ?>
            <?php foreach ($citas as $c): ?>
            <tr>
                <td>
                    <strong><?= e(fecha_corta($c['fecha_hora_inicio'])) ?></strong>
                    <small class="cell-desc"><?= e(hora($c['fecha_hora_inicio'])) ?> – <?= e(hora($c['fecha_hora_fin'])) ?></small>
                </td>
                <td>
                    <strong class="cell-nombre"><?= e($c['cliente']) ?></strong>
                    <small class="cell-desc"><?= e($c['cliente_email']) ?> · <?= e($c['cliente_telefono']) ?></small>
                </td>
                <td><?= e($c['servicio']) ?></td>
                <td class="col-num"><?= soles((float)$c['precio']) ?></td>
                <td><span class="badge badge-<?= e($c['estado']) ?>"><?= e(ucfirst(str_replace('_', ' ', $c['estado']))) ?></span></td>
                <td class="col-acc">
                    <form class="form-inline" method="post" action="<?= url('admin/citas') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_cita" value="<?= (int)$c['id_cita'] ?>">
                        <select class="input input-mini" name="estado" aria-label="Nuevo estado">
                            <?php foreach (['confirmada', 'atendida', 'cancelada', 'no_asistida'] as $est): ?>
                                <option value="<?= $est ?>" <?= $c['estado'] === $est ? 'selected' : '' ?>>
                                    <?= e(ucfirst(str_replace('_', ' ', $est))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline btn-sm" type="submit">Guardar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="table-foot">Mostrando <?= count($citas) ?> de <?= array_sum($conteos) ?></div>
</div>
