S<?php
/**
 * @var array<string, mixed> $auth
 * @var array<string, mixed>|null $validacion
 * @var array<int, array<string, mixed>> $historial
 * @var string $csrfToken
 */
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Control de Acceso | EduGate Vigilancia</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f0f4f8; margin: 0; color: #1e293b; }
        .topbar { background: #0f172a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .topbar h1 { font-size: 1.1rem; margin: 0; }
        .btn-logout { background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); color: #fff; padding: 6px 14px; border-radius: 6px; cursor: pointer; }
        .container { max-width: 760px; margin: 28px auto; padding: 0 16px; }
        .panel { background: #fff; border-radius: 14px; padding: 24px; box-shadow: 0 6px 20px rgba(0,0,0,0.06); margin-bottom: 20px; }
        .scan-form { display: flex; gap: 10px; }
        .scan-form input { flex: 1; padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1rem; }
        .scan-form button { background: #0b3d91; color: #fff; border: none; padding: 12px 22px; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .alert { padding: 16px; border-radius: 10px; margin-top: 16px; }
        .alert-VALIDO { background: #dcfce7; border: 1px solid #86efac; color: #14532d; }
        .alert-VENCIDO, .alert-BLOQUEADO, .alert-NO_VALIDO { background: #fee2e2; border: 1px solid #fca5a5; color: #7f1d1d; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>EduGate · Control de Portería (<?= e($auth['nombres'] ?? 'Vigilante') ?>)</h1>
        <form method="POST" action="<?= e(url('auth.logout')) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn-logout">Cerrar sesión</button>
        </form>
    </header>

    <main class="container">
        <section class="panel">
            <h2 style="margin-top:0;">Validar Carnet Digital</h2>
            <form class="scan-form" method="POST" action="<?= e(url('vigilancia.validar')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <input type="text" name="codigo" placeholder="Escanea el código QR o escribe el número de documento..." autofocus required>
                <button type="submit">Verificar</button>
            </form>

            <?php if ($validacion !== null): ?>
                <div class="alert alert-<?= e($validacion['resultado']) ?>">
                    <strong><?= e($validacion['resultado']) ?>:</strong> <?= e($validacion['mensaje']) ?>
                    <?php if (!empty($validacion['persona'])): ?>
                        <div style="margin-top:8px;font-size:0.95rem;">
                            <strong>Titular:</strong> <?= e($validacion['persona']['nombres'] . ' ' . $validacion['persona']['apellidos']) ?>
                            (<?= e($validacion['persona']['numero_documento']) ?>) ·
                            <strong>Sede:</strong> <?= e($validacion['persona']['sede'] ?? 'N/A') ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel">
            <h3 style="margin-top:0;">Últimos registros de validación</h3>
            <table>
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Documento</th>
                        <th>Usuario</th>
                        <th>Resultado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($historial === []): ?>
                        <tr><td colspan="4">Aún no hay validaciones registradas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($historial as $item): ?>
                            <tr>
                                <td><?= e($item['fecha']) ?></td>
                                <td><?= e($item['numero_documento'] ?? 'Desconocido') ?></td>
                                <td><?= e($item['nombre_completo'] ?? 'QR no asociado') ?></td>
                                <td><strong><?= e($item['resultado']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>