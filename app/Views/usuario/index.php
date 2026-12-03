<?php
/**
 * @var array<string, mixed> $auth
 * @var array<string, mixed>|null $perfil
 * @var string $csrfToken
 */
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi Carnet Digital | EduGate</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f0f4f8; margin: 0; color: #1e293b; }
        .topbar { background: #0b3d91; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .topbar h1 { font-size: 1.1rem; margin: 0; }
        .btn-logout { background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); color: #fff; padding: 6px 14px; border-radius: 6px; cursor: pointer; }
        .container { max-width: 460px; margin: 32px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); overflow: hidden; }
        .card-header { background: linear-gradient(135deg, #0b3d91, #1e56b3); color: #fff; padding: 20px; text-align: center; }
        .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 600; background: #e2e8f0; color: #0f172a; margin-top: 6px; }
        .badge-activo { background: #dcfce7; color: #166534; }
        .badge-inactivo { background: #fee2e2; color: #991b1b; }
        .card-body { padding: 24px; }
        .info-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 0.92rem; }
        .info-label { color: #64748b; }
        .qr-box { margin-top: 20px; padding: 16px; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 12px; text-align: center; }
        .qr-code { font-family: monospace; font-size: 1.05rem; font-weight: 700; letter-spacing: 1px; color: #0b3d91; word-break: break-all; }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>EduGate · Portal Usuario</h1>
        <form method="POST" action="<?= e(url('auth.logout')) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn-logout">Cerrar sesión</button>
        </form>
    </header>

    <main class="container">
        <div class="card">
            <div class="card-header">
                <h2 style="margin:0;"><?= e(($perfil['nombres'] ?? '') . ' ' . ($perfil['apellidos'] ?? '')) ?></h2>
                <span class="badge"><?= e($perfil['tipo_vinculacion'] ?? $perfil['codigo_institucional'] ?? 'Usuario') ?></span>
            </div>
            <div class="card-body">
                <div class="info-row">
                    <span class="info-label">Documento</span>
                    <strong><?= e(($perfil['tipo_documento'] ?? '') . ' ' . ($perfil['numero_documento'] ?? '')) ?></strong>
                </div>
                <div class="info-row">
                    <span class="info-label">Código Institucional</span>
                    <strong><?= e($perfil['codigo_institucional'] ?? 'N/A') ?></strong>
                </div>
                <div class="info-row">
                    <span class="info-label">Sede</span>
                    <strong><?= e($perfil['sede'] ?? 'N/A') ?></strong>
                </div>
                <div class="info-row">
                    <span class="info-label">Programa</span>
                    <strong><?= e($perfil['programa'] ?? 'No asignado') ?></strong>
                </div>
                <div class="info-row">
                    <span class="info-label">Jornada</span>
                    <strong><?= e($perfil['jornada'] ?? 'No asignada') ?></strong>
                </div>

                <div class="qr-box">
                    <?php if (!empty($perfil['codigo_qr'])): ?>
                        <div style="margin-bottom:8px;">
                            Estado del carnet:
                            <span class="badge <?= ($perfil['estado_carnet'] ?? '') === 'ACTIVO' ? 'badge-activo' : 'badge-inactivo' ?>">
                                <?= e($perfil['estado_carnet']) ?>
                            </span>
                        </div>
                        <img
                            src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?= rawurlencode((string) $perfil['codigo_qr']) ?>"
                            alt="Código QR del carnet"
                            width="180"
                            height="180"
                            style="margin:10px auto;display:block;"
                        >
                        <div class="qr-code"><?= e($perfil['codigo_qr']) ?></div>
                    <?php else: ?>
                        <p style="margin:0;color:#64748b;">Aún no tienes un carnet digital emitido. Solicítalo en administración.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>