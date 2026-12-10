<?php /** Registro de cuenta y negocio (HU-001). */ ?>
<div class="auth-card auth-card-wide">
    <div class="auth-logo">R</div>
    <h1 class="auth-title">Crea tu cuenta</h1>
    <p class="auth-sub">Empieza a recibir citas en línea en minutos</p>

    <form method="post" action="<?= url('registro') ?>" class="form" novalidate>
        <?= csrf_field() ?>

        <div class="grid-2">
            <label class="field">
                <span class="field-label">Tu nombre completo <b>*</b></span>
                <input class="input" type="text" name="nombre" placeholder="Mery Quintana Sánchez"
                       value="<?= e(old('nombre')) ?>" required>
            </label>
            <label class="field">
                <span class="field-label">Correo electrónico <b>*</b></span>
                <input class="input" type="email" name="email" placeholder="tu@correo.com"
                       value="<?= e(old('email')) ?>" required>
            </label>
        </div>

        <div class="grid-2">
            <label class="field">
                <span class="field-label">Contraseña <b>*</b></span>
                <span class="input-wrap">
                    <input class="input" type="password" id="reg-password" name="password"
                           autocomplete="new-password" placeholder="••••••••" required>
                    <button class="input-eye" type="button" data-toggle-password="reg-password">Mostrar</button>
                </span>
                <small class="field-help">Mínimo 8 caracteres, una mayúscula y un número.</small>
            </label>
            <label class="field">
                <span class="field-label">Repite la contraseña <b>*</b></span>
                <input class="input" type="password" name="password2" autocomplete="new-password"
                       placeholder="••••••••" required>
            </label>
        </div>

        <div class="grid-2">
            <label class="field">
                <span class="field-label">Nombre del negocio <b>*</b></span>
                <input class="input" type="text" name="negocio" placeholder="Barbería El Corte"
                       value="<?= e(old('negocio')) ?>" required>
            </label>
            <label class="field">
                <span class="field-label">Teléfono de contacto <b>*</b></span>
                <input class="input" type="tel" name="telefono" placeholder="987654321"
                       value="<?= e(old('telefono')) ?>" required>
            </label>
        </div>

        <button class="btn btn-primary btn-block" type="submit">Crear cuenta y panel</button>
        <a class="auth-link" href="<?= url('login') ?>">¿Ya tienes cuenta? Inicia sesión</a>
    </form>
</div>
