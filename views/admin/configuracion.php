<?php
/**
 * Configuración del panel: datos del negocio, parámetros de reserva y cuenta propia.
 */
$g = static fn(string $clave, string $valor): string => old($clave, $valor);
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Configuración</h1>
        <p class="page-sub">Datos públicos del negocio, reglas de reserva y datos de tu cuenta.</p>
    </div>
    <a class="btn btn-outline" target="_blank" rel="noopener"
       href="<?= url('negocio/' . e($negocio['slug'])) ?>">Ver portal público ↗</a>
</div>

<div class="panel-grid">
    <!-- ------------------------------------------- Datos del negocio -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Datos del negocio</h2>
            <span class="panel-meta">se muestran en el portal</span>
        </div>

        <form method="post" action="<?= url('admin/configuracion') ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="seccion" value="negocio">

            <label class="field">
                <span class="field-label">Nombre del negocio <b>*</b></span>
                <input class="input" type="text" name="nombre" maxlength="80" required
                       value="<?= e($g('nombre', (string)$negocio['nombre'])) ?>">
            </label>

            <label class="field">
                <span class="field-label">Dirección del portal <b>*</b></span>
                <span class="input-wrap input-conprefijo">
                    <span class="prefijo"><?= e(BASE_PATH) ?>/</span>
                    <input class="input" type="text" name="slug" maxlength="90" required
                           pattern="[a-z0-9\-]+" value="<?= e($g('slug', (string)$negocio['slug'])) ?>">
                </span>
                <small class="field-help">
                    Solo minúsculas, números y guiones. Si lo cambias, el enlace anterior dejará de funcionar.
                </small>
            </label>

            <label class="field">
                <span class="field-label">Descripción</span>
                <textarea class="input input-area" name="descripcion" rows="3" maxlength="250"
                          placeholder="Opcional · máximo 250 caracteres"><?= e($g('descripcion', (string)($negocio['descripcion'] ?? ''))) ?></textarea>
            </label>

            <div class="grid-2">
                <label class="field">
                    <span class="field-label">Dirección</span>
                    <input class="input" type="text" name="direccion" maxlength="120"
                           placeholder="Av. Los Olivos 123, Trujillo"
                           value="<?= e($g('direccion', (string)($negocio['direccion'] ?? ''))) ?>">
                </label>
                <label class="field">
                    <span class="field-label">Teléfono</span>
                    <input class="input" type="text" name="telefono" maxlength="20"
                           placeholder="987654321"
                           value="<?= e($g('telefono', (string)($negocio['telefono'] ?? ''))) ?>">
                </label>
            </div>

            <label class="field">
                <span class="field-label">Correo de contacto</span>
                <input class="input" type="email" name="email" maxlength="100"
                       placeholder="contacto@tunegocio.com"
                       value="<?= e($g('email', (string)($negocio['email'] ?? ''))) ?>">
            </label>

            <button class="btn btn-primary" type="submit">Guardar datos</button>
        </form>
    </div>

    <!-- --------------------------------------- Parámetros de reserva -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Parámetros de reserva</h2>
            <span class="panel-meta">aplican de inmediato al portal</span>
        </div>

        <form method="post" action="<?= url('admin/configuracion') ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="seccion" value="ajustes">

            <label class="field">
                <span class="field-label">Horizonte de reserva (días) <b>*</b></span>
                <input class="input" type="number" name="reserva_max_dias" min="7" max="365" step="1" required
                       value="<?= (int)$dias ?>">
                <small class="field-help">Días hacia adelante en los que los clientes pueden reservar (7 a 365).</small>
            </label>

            <label class="field">
                <span class="field-label">Intervalo de horas <b>*</b></span>
                <select class="input" name="slot_minutos">
                    <?php foreach ([10, 15, 30, 45, 60] as $min): ?>
                        <option value="<?= $min ?>" <?= (int)$rejilla === $min ? 'selected' : '' ?>>
                            Cada <?= $min ?> minutos
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-help">Rejilla con la que se muestran las horas libres en el portal.</small>
            </label>

            <div class="nota-info">
                Estos valores reemplazan a los definidos en <code>config.php</code>
                (<code>RESERVA_MAX_DIAS</code> y <code>SLOT_MINUTES</code>).
            </div>

            <button class="btn btn-primary" type="submit">Guardar parámetros</button>
        </form>

        <hr class="sep-linea">

        <div class="panel-head">
            <h2 class="panel-title">Tu cuenta</h2>
            <span class="panel-meta"><?= (int)$usuario['id_usuario'] === (int)$duenoId ? 'cuenta propietaria' : 'cuenta colaboradora' ?></span>
        </div>

        <form method="post" action="<?= url('admin/configuracion') ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="seccion" value="cuenta">

            <label class="field">
                <span class="field-label">Nombre completo <b>*</b></span>
                <input class="input" type="text" name="nombre" maxlength="80" required
                       value="<?= e($g('cuenta_nombre', (string)$usuario['nombre'])) ?>">
            </label>

            <label class="field">
                <span class="field-label">Correo electrónico <b>*</b></span>
                <input class="input" type="email" name="email" maxlength="100" required
                       value="<?= e($g('cuenta_email', (string)$usuario['email'])) ?>">
                <small class="field-help">Es el correo con el que inicias sesión.</small>
            </label>

            <button class="btn btn-outline" type="submit">Actualizar mis datos</button>
        </form>

        <hr class="sep-linea">

        <div class="panel-head">
            <h2 class="panel-title">Cambiar contraseña</h2>
        </div>

        <form method="post" action="<?= url('admin/configuracion') ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="seccion" value="password">

            <label class="field">
                <span class="field-label">Contraseña actual <b>*</b></span>
                <span class="input-wrap">
                    <input class="input" type="password" name="actual" id="c-actual"
                           autocomplete="current-password" required>
                    <button class="input-eye" type="button" data-toggle-password="c-actual">Mostrar</button>
                </span>
            </label>

            <div class="grid-2">
                <label class="field">
                    <span class="field-label">Nueva contraseña <b>*</b></span>
                    <span class="input-wrap">
                        <input class="input" type="password" name="password" id="c-nueva"
                               autocomplete="new-password" required>
                        <button class="input-eye" type="button" data-toggle-password="c-nueva">Mostrar</button>
                    </span>
                </label>
                <label class="field">
                    <span class="field-label">Repetir contraseña <b>*</b></span>
                    <span class="input-wrap">
                        <input class="input" type="password" name="password2" id="c-repetir"
                               autocomplete="new-password" required>
                        <button class="input-eye" type="button" data-toggle-password="c-repetir">Mostrar</button>
                    </span>
                </label>
            </div>

            <small class="field-help">Mínimo 8 caracteres, una mayúscula y un número.</small>
            <div style="height:12px"></div>

            <button class="btn btn-outline" type="submit">Cambiar contraseña</button>
        </form>
    </div>
</div>
