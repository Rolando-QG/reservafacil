<?php /** Página no encontrada. */ ?>
<div class="error-page">
    <div class="error-code">404</div>
    <h1 class="error-title">No encontramos esa página</h1>
    <p class="error-text">La dirección solicitada no existe o fue movida.</p>
    <div class="error-acciones">
        <a class="btn btn-primary" href="<?= url('') ?>">Ir al portal de reservas</a>
        <a class="btn btn-outline" href="<?= url('login') ?>">Ir al panel</a>
    </div>
</div>
