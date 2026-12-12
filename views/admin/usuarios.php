<?php
/**
 * Usuarios del negocio: altas, ediciones, contraseñas y acceso al panel.
 * El propietario es la cuenta que creó el negocio; el resto se vinculan con id_negocio.
 */
$viejo = fn(string $clave, string $def = '') => old($clave, $def);
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Usuarios del equipo</h1>
        <p class="page-sub"><?= count($usuarios) === 1 ? '1 cuenta con acceso a este panel' : count($usuarios) . ' cuentas con acceso a este panel' ?> ·<?= count($usuarios) > 1 ? ' puedes alternar entre ellas cerrando sesión' : ' crea más cuentas para tu equipo' ?></p>
    </div>
    <button class="btn btn-primary" type="button" id="btn-nuevo-usuario">+ Nuevo usuario</button>
</div>

<div class="nota-info">
    Cada usuario inicia sesión con su propio correo y contraseña. Para pasar de una cuenta a otra usa
    <b>Cambiar de usuario</b> en el menú lateral.
</div>

<div class="panel">
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Registro</th>
                <th class="col-acc">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$usuarios): ?>
                <tr><td colspan="5" class="table-empty">No hay usuarios registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($usuarios as $u):
                $esYo  = (int)$u['id_usuario'] === (int)$yoId;
                $dueno = (bool)$u['es_dueno'];
                $id    = (int)$u['id_usuario'];
            ?>
            <tr data-nombre="<?= e(mb_strtolower($u['nombre'] . ' ' . $u['email'])) ?>">
                <td>
                    <strong class="cell-nombre"><?= e($u['nombre']) ?><?= $esYo ? ' <span class="badge badge-azul">Tú</span>' : '' ?></strong>
                    <small class="cell-desc"><?= e($u['email']) ?></small>
                </td>
                <td>
                    <span class="badge <?= $dueno ? 'badge-dueno' : 'badge-rol' ?>">
                        <?= $dueno ? 'Propietario' : 'Colaborador' ?>
                    </span>
                </td>
                <td>
                    <span class="badge badge-<?= $u['activo'] ? 'activo' : 'inactivo' ?>">
                        <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                    </span>
                </td>
                <td><?= e(fecha_corta((string)$u['creado_en'])) ?></td>
                <td class="col-acc">
                    <button class="link link-blue" type="button"
                            data-editar-usuario
                            data-id="<?= $id ?>"
                            data-nombre="<?= e($u['nombre']) ?>"
                            data-email="<?= e($u['email']) ?>"
                            data-activo="<?= (int)$u['activo'] ?>">Editar</button>

                    <button class="link link-blue" type="button"
                            data-password-usuario
                            data-id="<?= $id ?>"
                            data-nombre="<?= e($u['nombre']) ?>">Contraseña</button>

                    <?php if (!$esYo && !$dueno): ?>
                        <?php $mensaje = $u['activo']
                            ? '¿Desactivar la cuenta de ' . $u['nombre'] . '? Podrá volver a activarse.'
                            : '¿Activar la cuenta de ' . $u['nombre'] . '? Podrá iniciar sesión de nuevo.'; ?>
                        <form class="form-inline" method="post" action="<?= url('admin/usuarios/' . $id . '/alternar') ?>"
                              data-confirmar="<?= e($mensaje) ?>">
                            <?= csrf_field() ?>
                            <button class="link <?= $u['activo'] ? 'link-red' : 'link-blue' ?>" type="submit">
                                <?= $u['activo'] ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>

                        <form class="form-inline" method="post" action="<?= url('admin/usuarios/' . $id . '/eliminar') ?>"
                              data-confirmar="¿Eliminar a <?= e($u['nombre']) ?>? Esta acción no se puede deshacer.">
                            <?= csrf_field() ?>
                            <button class="link link-red" type="submit">Eliminar</button>
                        </form>
                    <?php else: ?>
                        <span class="link-off"><?= $esYo ? 'tu cuenta' : 'propietario' ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="table-foot">Mostrando <?= count($usuarios) ?> de <?= count($usuarios) ?> usuarios</div>
</div>

<!-- ------------------------------------------------------- Modal usuario -->
<div class="modal-overlay" id="modal-usuario" <?= ($nuevo || $editando) ? '' : 'hidden' ?>>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-usuario-titulo">
        <div class="modal-head">
            <h2 class="modal-title" id="modal-usuario-titulo"><?= $editando ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
            <button class="modal-x" type="button" data-cerrar-usuario aria-label="Cerrar">×</button>
        </div>

        <form method="post"
              action="<?= $editando ? url('admin/usuarios/' . (int)$editando['id_usuario'] . '/editar') : url('admin/usuarios') ?>"
              id="form-usuario" class="form">
            <?= csrf_field() ?>

            <label class="field">
                <span class="field-label">Nombre completo <b>*</b></span>
                <input class="input" type="text" name="nombre" id="u-nombre" maxlength="80" required
                       placeholder="Ej. Juan Pérez"
                       value="<?= e($viejo('nombre', $editando['nombre'] ?? '')) ?>">
                <small class="field-error" data-error="nombre"></small>
            </label>

            <label class="field">
                <span class="field-label">Correo electrónico <b>*</b></span>
                <input class="input" type="email" name="email" id="u-email" maxlength="100" required
                       placeholder="usuario@correo.com"
                       value="<?= e($viejo('email', $editando['email'] ?? '')) ?>">
                <small class="field-error" data-error="email"></small>
            </label>

            <div class="grid-2">
                <label class="field">
                    <span class="field-label">Contraseña <?= $editando ? '' : '<b>*</b>' ?></span>
                    <span class="input-wrap">
                        <input class="input" type="password" name="password" id="u-password"
                               autocomplete="new-password" placeholder="<?= $editando ? 'Sin cambios' : '••••••••' ?>">
                        <button class="input-eye" type="button" data-toggle-password="u-password">Mostrar</button>
                    </span>
                    <small class="field-help">Mínimo 8 caracteres, una mayúscula y un número.</small>
                </label>
                <label class="field">
                    <span class="field-label">Repetir contraseña <?= $editando ? '' : '<b>*</b>' ?></span>
                    <span class="input-wrap">
                        <input class="input" type="password" name="password2" id="u-password2"
                               autocomplete="new-password" placeholder="<?= $editando ? 'Sin cambios' : '••••••••' ?>">
                        <button class="input-eye" type="button" data-toggle-password="u-password2">Mostrar</button>
                    </span>
                    <small class="field-error" data-error="password"></small>
                </label>
            </div>

            <label class="check">
                <input type="checkbox" name="activo" id="u-activo"
                       <?= (int)($viejo('activo', (string)(int)($editando['activo'] ?? 1))) === 1 ? 'checked' : '' ?>>
                <span>Cuenta activa (puede iniciar sesión en el panel)</span>
            </label>

            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-cerrar-usuario>Cancelar</button>
                <button class="btn btn-primary" type="submit"><?= $editando ? 'Guardar cambios' : 'Crear usuario' ?></button>
            </div>
        </form>
    </div>
</div>

<!-- ----------------------------------------------------- Modal contraseña -->
<div class="modal-overlay" id="modal-password" <?= $passwordId ? '' : 'hidden' ?>>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-password-titulo">
        <div class="modal-head">
            <h2 class="modal-title" id="modal-password-titulo">Restablecer contraseña</h2>
            <button class="modal-x" type="button" data-cerrar-password aria-label="Cerrar">×</button>
        </div>

        <form method="post" action="<?= $passwordId ? url('admin/usuarios/' . $passwordId . '/password') : '#' ?>"
              id="form-password" class="form">
            <?= csrf_field() ?>
            <p class="page-sub" style="margin:0 0 14px">
                Usuario: <b id="p-nombre"><?= e($passwordNombre) ?></b>
            </p>

            <label class="field">
                <span class="field-label">Nueva contraseña <b>*</b></span>
                <span class="input-wrap">
                    <input class="input" type="password" name="password" id="p-password"
                           autocomplete="new-password" placeholder="••••••••" required>
                    <button class="input-eye" type="button" data-toggle-password="p-password">Mostrar</button>
                </span>
                <small class="field-help">Mínimo 8 caracteres, una mayúscula y un número.</small>
            </label>

            <label class="field">
                <span class="field-label">Repetir contraseña <b>*</b></span>
                <span class="input-wrap">
                    <input class="input" type="password" name="password2" id="p-password2"
                           autocomplete="new-password" placeholder="••••••••" required>
                    <button class="input-eye" type="button" data-toggle-password="p-password2">Mostrar</button>
                </span>
                <small class="field-error" data-error="password"></small>
            </label>

            <div class="modal-actions">
                <button class="btn btn-outline" type="button" data-cerrar-password>Cancelar</button>
                <button class="btn btn-primary" type="submit">Guardar contraseña</button>
            </div>
        </form>
    </div>
</div>
