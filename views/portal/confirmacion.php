<?php /** Confirmación de reserva (HU-007). */ ?>
<section class="confirmacion">
    <div class="confirm-card">
        <div class="confirm-check"><span class="tick" aria-hidden="true"></span></div>
        <h1 class="confirm-title">Reserva confirmada</h1>
        <p class="confirm-sub">Hemos enviado los detalles a tu correo.</p>

        <div class="confirm-codigo"><?= e($codigo) ?></div>

        <dl class="confirm-datos">
            <div><dt>Negocio</dt><dd><?= e($cita['negocio']) ?></dd></div>
            <div><dt>Servicio</dt><dd><?= e($cita['servicio']) ?></dd></div>
            <div><dt>Cliente</dt><dd><?= e($cita['cliente']) ?></dd></div>
            <div><dt>Fecha</dt><dd><?= e(ucfirst(fecha_larga($cita['fecha_hora_inicio']))) ?></dd></div>
            <div><dt>Hora</dt><dd><?= e(hora($cita['fecha_hora_inicio'])) ?> – <?= e(hora($cita['fecha_hora_fin'])) ?> (<?= (int)$cita['duracion_min'] ?> min)</dd></div>
            <div><dt>Precio</dt><dd><?= soles((float)$cita['precio']) ?></dd></div>
            <div><dt>Estado</dt><dd><span class="badge badge-confirmada"><?= e(ucfirst($cita['estado'])) ?></span></dd></div>
            <div><dt>Recordatorio</dt><dd><?= e($recordatorio) ?> por correo</dd></div>
        </dl>

        <div class="confirm-acciones">
            <button class="btn btn-outline" type="button" id="btn-calendario">Agregar al calendario</button>
            <a class="btn btn-primary" href="<?= url('negocio/' . e($cita['slug'])) ?>">Agendar otra cita</a>
        </div>

        <p class="confirm-pie">¿Imprevistos? Cancela o reprograma desde el enlace del correo.</p>
    </div>
</section>

<script type="application/json" id="cfg-calendario"><?= json_encode([
    'titulo' => 'Cita ' . $codigo . ' - ' . $cita['servicio'],
    'inicio' => date('Ymd\THis', strtotime($cita['fecha_hora_inicio'])),
    'fin'    => date('Ymd\THis', strtotime($cita['fecha_hora_fin'])),
    'lugar'  => trim(($cita['direccion'] ?? '') . ' ' . ($cita['negocio'] ?? '')),
], JSON_UNESCAPED_UNICODE) ?></script>
