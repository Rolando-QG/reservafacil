<?php /** Inicio de sesión del administrador (HU-001). */ ?>
<div class="auth-card">
    <div class="auth-logo">R</div>
    <h1 class="auth-title">ReservaFácil</h1>
    <p class="auth-sub">Panel de administración</p>

    <form method="post" action="<?= url('login') ?>" class="form" novalidate>
        <?= csrf_field() ?>

        <label class="field">
            <span class="field-label">Correo electrónico <b>*</b></span>
            <input class="input" type="email" name="email" autocomplete="username"
                   placeholder="admin@barberia.pe" value="<?= e(old('email', 'admin@barberia.pe')) ?>" required>
        </label>

        <label class="field">
            <span class="field-label">Contraseña <b>*</b></span>
            <span class="input-wrap">
                <input class="input" type="password" name="password" id="login-password"
                       autocomplete="current-password" placeholder="••••••••" required>
                <button class="input-eye" type="button" data-toggle-password="login-password">Mostrar</button>
            </span>
            <small class="field-help">Mínimo 8 caracteres, una mayúscula y un número.</small>
        </label>

        <button class="btn btn-primary btn-block" type="submit">Ingresar</button>

        <a class="auth-link" href="<?= url('registro') ?>">¿Aún no tienes cuenta? Crear cuenta y panel</a>
        <a class="auth-link auth-link-muted" href="<?= url('') ?>">Ir al portal de reservas</a>
    </form>

    <div class="auth-note">
        Tras <?= LOGIN_MAX_INTENTOS ?> intentos fallidos el formulario se bloquea <?= LOGIN_BLOQUEO_MIN ?> minutos
    </div>

    <div class="auth-demo">
        <strong>Demo:</strong> admin@barberia.pe · Admin1234
    </div>
</div>
