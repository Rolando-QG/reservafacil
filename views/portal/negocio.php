<?php
/**
 * Portal de reserva del cliente (HU-005 y HU-006).
 * Asistente de 4 pasos: servicio → fecha y hora → datos → confirmar.
 */
$negocio = $negocio ?? [];
$servicios = $servicios ?? [];
$meses = $meses ?? [];
$primero = $primero ?? null;
?>
<section class="wizard">

    <ol class="steps" id="steps">
        <li class="step is-done" data-paso="1"><span class="step-dot">1</span> Servicio</li>
        <li class="step is-current" data-paso="2"><span class="step-dot">2</span> Fecha y hora</li>
        <li class="step" data-paso="3"><span class="step-dot">3</span> Tus datos</li>
        <li class="step" data-paso="4"><span class="step-dot">4</span> Confirmar</li>
    </ol>

    <form method="post" action="<?= url('reserva') ?>" id="form-reserva" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="negocio" value="<?= e($negocio['slug'] ?? '') ?>">
        <input type="hidden" name="servicio" id="in-servicio" value="<?= (int)($primero['id_servicio'] ?? 0) ?>">
        <input type="hidden" name="fecha" id="in-fecha" value="">
        <input type="hidden" name="hora" id="in-hora" value="">

        <!-- ---------------------------------- Paso 1: servicio -->
        <div class="panel">
            <div class="panel-head">
                <h2 class="panel-title">Elige tu servicio</h2>
                <span class="panel-meta"><?= count($servicios) ?> servicios disponibles</span>
            </div>

            <div class="cards" id="servicios">
                <?php foreach ($servicios as $s): ?>
                <article class="card-servicio<?= $primero && (int)$primero['id_servicio'] === (int)$s['id_servicio'] ? ' is-selected' : '' ?>"
                         data-id="<?= (int)$s['id_servicio'] ?>"
                         data-nombre="<?= e($s['nombre']) ?>"
                         data-duracion="<?= (int)$s['duracion_min'] ?>"
                         data-precio="<?= e($s['precio']) ?>"
                         tabindex="0" role="button" aria-pressed="<?= $primero && (int)$primero['id_servicio'] === (int)$s['id_servicio'] ? 'true' : 'false' ?>">
                    <h3 class="card-nombre"><?= e($s['nombre']) ?></h3>
                    <?php if (!empty($s['descripcion'])): ?>
                        <p class="card-desc"><?= e($s['descripcion']) ?></p>
                    <?php endif; ?>
                    <div class="card-pie">
                        <span class="card-datos"><?= (int)$s['duracion_min'] ?> min · desde</span>
                        <span class="card-precio"><?= soles((float)$s['precio']) ?></span>
                    </div>
                    <span class="card-btn">Reservar</span>
                </article>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ---------------------------------- Paso 2: fecha y hora -->
        <div class="panel-grid">
            <div class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Selecciona la fecha</h2>
                    <span class="panel-meta">Horizonte de <?= ajuste_int('reserva_max_dias', RESERVA_MAX_DIAS) ?> días</span>
                </div>

                <div class="calendarios">
                    <?php foreach ($meses as $mes): ?>
                    <div class="calendario">
                        <div class="cal-head">
                            <span class="cal-mes"><?= e($mes['nombre']) ?></span>
                        </div>
                        <div class="cal-grid cal-dias">
                            <?php foreach ($mes['semana'] as $d): ?><span><?= e($d) ?></span><?php endforeach; ?>
                        </div>
                        <div class="cal-grid">
                            <?php foreach ($mes['celdas'] as $c): ?>
                                <?php if ($c === null): ?><span class="cal-celda cal-vacia"></span><?php continue; endif; ?>
                                <button type="button" class="cal-celda<?= $c['disponible'] ? '' : ' is-off' ?><?= $c['hoy'] ? ' is-hoy' : '' ?>"
                                        data-fecha="<?= e($c['fecha']) ?>"
                                        <?= $c['disponible'] ? '' : 'disabled aria-disabled="true" title="' . e($c['motivo']) . '"' ?>>
                                    <?= $c['dia'] ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="legend">Los días sin disponibilidad aparecen atenuados y no se pueden elegir.</p>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Selecciona la hora</h2>
                    <span class="panel-meta" id="horas-meta">Paso 2 de 4</span>
                </div>

                <div class="horas" id="horas" aria-live="polite">
                    <div class="horas-vacio">
                        Elige un día del calendario para ver las horas libres.
                    </div>
                </div>

                <div class="resumen-fecha" id="resumen-fecha" hidden></div>
            </div>
        </div>

        <!-- ---------------------------------- Paso 3: datos -->
        <div class="panel">
            <div class="panel-head">
                <h2 class="panel-title">Tus datos</h2>
                <span class="panel-meta">Te enviaremos la confirmación por correo</span>
            </div>

            <div class="grid-3">
                <label class="field">
                    <span class="field-label">Nombre completo <b>*</b></span>
                    <input class="input" type="text" name="nombre" id="in-nombre" placeholder="Juan Pérez"
                           value="<?= e(old('nombre')) ?>" autocomplete="name" required>
                </label>
                <label class="field">
                    <span class="field-label">Correo electrónico <b>*</b></span>
                    <input class="input" type="email" name="email" id="in-email" placeholder="juan@correo.com"
                           value="<?= e(old('email')) ?>" autocomplete="email" required>
                </label>
                <label class="field">
                    <span class="field-label">Teléfono <b>*</b></span>
                    <input class="input" type="tel" name="telefono" id="in-telefono" placeholder="987654321"
                           value="<?= e(old('telefono')) ?>" inputmode="numeric" autocomplete="tel" required>
                </label>
            </div>

            <label class="check">
                <input type="checkbox" name="acepta" id="in-acepta" required>
                <span>Acepto los términos y el tratamiento de mis datos personales para gestionar la cita.</span>
            </label>
        </div>
    </form>

    <!-- ---------------------------------- Barra de resumen -->
    <div class="sticky-bar" id="sticky-bar">
        <div class="sticky-info">
            <strong id="sum-servicio"><?= e($primero['nombre'] ?? '—') ?></strong>
            <span id="sum-detalle">Selecciona fecha y hora para continuar</span>
        </div>
        <div class="sticky-precio" id="sum-precio"><?= $primero ? soles((float)$primero['precio']) : 'S/ 0.00' ?></div>
        <button class="btn btn-primary btn-lg" type="submit" form="form-reserva" id="btn-confirmar">
            Confirmar reserva
        </button>
    </div>
</section>

<script type="application/json" id="cfg-portal"><?= json_encode([
    'slug'     => $negocio['slug'] ?? '',
    'base'     => BASE_PATH,
    'servicios'=> array_map(static fn($s) => [
        'id' => (int)$s['id_servicio'],
        'nombre' => $s['nombre'],
        'duracion' => (int)$s['duracion_min'],
        'precio' => (float)$s['precio'],
    ], $servicios),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
