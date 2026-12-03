<?php
/** @var string|null $error */
/** @var string $csrfToken */
/** @var string|null $oldDocument */
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduGate | Iniciar sesión</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/login.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <section class="view auth-view active">
        <aside class="auth-brand">
            <div class="brand-mark"><i class="fa-solid fa-shield-halved"></i><span>EduGate</span></div>
            <h2>Tu carné institucional, siempre en el bolsillo.</h2>
            <ul>
                <li><i class="fa-solid fa-qrcode"></i> Consulta y gestión del carné institucional.</li>
                <li><i class="fa-solid fa-id-card"></i> Información centralizada de usuarios y accesos.</li>
                <li><i class="fa-solid fa-shield-halved"></i> Acceso administrativo protegido.</li>
            </ul>
        </aside>

        <main class="auth-panel">
            <div class="auth-card">
                <div class="login-logo">
                    <i class="fa-solid fa-shield-halved"></i>
                    <h1>EduGate</h1>
                </div>
                <h2 class="auth-title">Ingreso de administrador</h2>
                <p style="margin:-12px 0 22px;color:#66757f">Escribe tus credenciales institucionales para continuar.</p>

                <?php if (!empty($error)): ?>
                    <div class="form-alert" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form action="<?= e(url('auth.login')) ?>" method="POST" autocomplete="on">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <div class="input-group">
                        <label for="numero_documento">Número de documento</label>
                        <input
                            type="text"
                            id="numero_documento"
                            name="numero_documento"
                            inputmode="numeric"
                            maxlength="20"
                            autocomplete="username"
                            placeholder="Ingresa tu número de documento"
                            value="<?= e($oldDocument ?? '') ?>"
                            required
                            autofocus
                        >
                    </div>
                    <div class="input-group">
                        <label for="contrasena">Contraseña</label>
                        <div class="password-field">
                            <input
                                type="password"
                                id="contrasena"
                                name="contrasena"
                                autocomplete="current-password"
                                placeholder="Ingresa tu contraseña"
                                required
                            >
                            <button type="button" class="toggle-pass" id="toggle-password" aria-label="Mostrar contraseña">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Ingresar al dashboard</button>
                </form>

                <div class="auth-links" style="justify-content:center">
                    <span style="color:#66757f">EduGate · Panel de administración</span>
                </div>
            </div>
        </main>
    </section>
    <script src="<?= e(url('assets/js/login.js')) ?>"></script>
</body>
</html>
