<?php /** Error interno del servidor. */ ?>
<div class="error-page">
    <div class="error-code">500</div>
    <h1 class="error-title">Algo salió mal en el servidor</h1>
    <p class="error-text">Nuestro equipo ya fue notificado. Intenta de nuevo en unos minutos.</p>
    <div class="error-acciones">
        <a class="btn btn-primary" href="javascript:location.reload()">Reintentar</a>
        <a class="btn btn-outline" href="<?= url('') ?>">Volver al inicio</a>
    </div>
</div>
