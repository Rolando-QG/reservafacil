<?php /**
 * Portada de bienvenida: se muestra cuando aún no hay negocios publicados
 * (evita que el portal responda 404 en una instalación recién creada).
 */ ?>
<section class="bienvenida">
    <div class="confirm-card">
        <div class="auth-logo">R</div>
        <h1 class="confirm-title">Bienvenido a ReservaFácil</h1>
        <p class="confirm-sub">
            Aún no hay negocios publicados. Crea tu cuenta para configurar tu negocio
            y empezar a recibir reservas en línea.
        </p>

        <ol class="paso-lista">
            <li><b>1.</b> Crea tu cuenta y el nombre de tu negocio.</li>
            <li><b>2.</b> Registra tus servicios, precios y horarios de atención.</li>
            <li><b>3.</b> Comparte el enlace de tu portal y recibe reservas 24/7.</li>
        </ol>

        <div class="confirm-acciones">
            <a class="btn btn-primary" href="<?= url('registro') ?>">Crear cuenta</a>
            <a class="btn btn-outline" href="<?= url('login') ?>">Ir al panel</a>
        </div>

        <p class="confirm-pie">Los clientes podrán reservar desde el portal público sin necesidad de cuenta.</p>
    </div>
</section>
