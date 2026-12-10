<?php /** Gestión de servicios (HU-002). */ ?>
<div class="page-head">
    <div>
        <h1 class="page-title">Mis servicios</h1>
        <p class="page-sub"><?= count($servicios) ?> registros · <?= (int)$activos ?> activos</p>
    </div>
    <div class="page-actions">
        <input class="input input-search" type="search" id="buscar-servicio" placeholder="Buscar servicio…" aria-label="Buscar servicio">
        <button class="btn btn-primary" type="button" id="btn-nuevo-servicio">+ Nuevo servicio</button>
    </div>
</div>

<div class="panel">
    <table class="table table-hover" id="tabla-servicios">
        <thead>
            <tr>
                <th>Servicio</th>
                <th class="col-num">Duración</th>
                <th class="col-num">Precio</th>
                <th>Estado</th>
                <th class="col-acc">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$servicios): ?>
                <tr><td colspan="5" class="table-empty">Aún no has creado servicios. Usa el botón “+ Nuevo servicio”.</td></tr>
            <?php endif; ?>
            <?php foreach ($servicios as $s): ?>
            <tr data-nombre="<?= e(mb_strtolower($s['nombre'])) ?>">
                <td>
                    <strong class="cell-nombre"><?= e($s['nombre']) ?></strong>
                    <?php if (!empty($s['descripcion'])): ?>
                        <small class="cell-desc"><?= e($s['descripcion']) ?></small>
                    <?php endif; ?>
                </td>
                <td class="col-num"><?= (int)$s['duracion_min'] ?> min</td>
                <td class="col-num"><?= soles((float)$s['precio']) ?></td>
                <td>
                    <span class="badge badge-<?= $s['activo'] ? 'activo' : 'inactivo' ?>">
                        <?= $s['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td class="col-acc">
                    <button class="link link-blue" type="button"
                            data-editar
                            data-id="<?= (int)$s['id_servicio'] ?>"
                            data-nombre="<?= e($s['nombre']) ?>"
                            data-duracion="<?= (int)$s['duracion_min'] ?>"
                            data-precio="<?= e($s['precio']) ?>"
                            data-descripcion="<?= e($s['descripcion'] ?? '') ?>"
                            data-activo="<?= (int)$s['activo'] ?>">Editar</button>
                    <form class="form-inline" method="post" action="<?= url('admin/servicios/' . (int)$s['id_servicio'] . '/eliminar') ?>"
                          data-confirmar="¿Eliminar “<?= e($s['nombre']) ?>”? Esta acción no se puede deshacer.">
                        <?= csrf_field() ?>
                        <button class="link link-red" type="submit">Eliminar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="table-foot">Mostrando <span id="contador-servicios"><?= count($servicios) ?></span> de <?= count($servicios) ?></div>
</div>

<!-- ------------------------------------------------------- Modal -->
<div class="modal-overlay" id="modal-servicio" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-titulo">
        <div class="modal-head">
            <h2 class="modal-title" id="modal-titulo">Nuevo servicio</h2>
            <button class="modal-x" type="button" data-cerrar-modal aria-label="Cerrar">×</button>
        </div>

        <form method="post" action="<?= url('admin/servicios') ?>" id="form-servicio" class="form">
            <?= csrf_field() ?>

            <label class="field">
                <span class="field-label">Nombre del servicio <b>*</b></span>
                <input class="input" type="text" name="nombre" id="f-nombre" placeholder="Ej. Corte de caballero" maxlength="80" required>
                <small class="field-error" data-error="nombre"></small>
            </label>

            <div class="grid-2">
                <label class="field">
                    <span class="field-label">Duración (min) <b>*</b></span>
                    <input class="input" type="number" name="duracion_min" id="f-duracion" min="10" max="480" step="5" value="30" required>
                    <small class="field-error" data-error="duracion_min"></small>
                </label>
                <label class="field">
                    <span class="field-label">Precio (S/) <b>*</b></span>
                    <input class="input" type="text" name="precio" id="f-precio" inputmode="decimal" placeholder="25.00" required>
                    <small class="field-error" data-error="precio"></small>
                </label>
            </div>

            <label class="field">
                <span class="field-label">Descripción</span>
                <textarea class="input input-area" name="descripcion" id="f-descripcion" rows="3"
                          maxlength="250" placeholder="Opcional · máximo 250 caracteres"></textarea>
                <small class="field-error" data-error="descripcion"></small>
            </label>

            <label class="field">
                <span class="field-label">Estado <b>*</b></span>
                <select class="input" name="activo" id="f-activo">
                    <option value="1">Activo</option>
                    <option value="0">Inactivo</option>
                </select>
            </label>

            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-cerrar-modal>Cancelar</button>
                <button class="btn btn-primary" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>
