<?php
/** @var array $summary */
/** @var array $user */
/** @var string $csrfToken */
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$nombreCompleto = trim(($user['nombres'] ?? '') . ' ' . ($user['apellidos'] ?? ''));
$iniciales = strtoupper(substr((string) ($user['nombres'] ?? 'E'), 0, 1) . substr((string) ($user['apellidos'] ?? 'G'), 0, 1));
$fechaActual = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduGate | Dashboard</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-avatar{width:45px;height:45px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#e8f5e9;color:#2d8a00;font-weight:700;border:1px solid #cfe7d0}
        .dashboard-heading{padding:26px 30px 0}
        .dashboard-heading h1{font-size:1.45rem;color:var(--secondary);margin-bottom:5px}
        .dashboard-heading p{color:var(--text-muted)}
        .dashboard-heading .fecha{font-size:.88rem;margin-top:5px}
        .codigo-qr{font-family:Consolas,monospace;font-size:.82rem;word-break:break-all}
        .resultado{display:inline-block;padding:5px 10px;border-radius:20px;font-size:.8rem;font-weight:700}
        .resultado.valido{background:#e8f5e9;color:#1f7a33}
        .resultado.otro{background:#fde8e8;color:#b02a37}
        .sin-datos{padding:25px;text-align:center;color:var(--text-muted)}
        .top-nav .search-bar{max-width:390px}
        @media(max-width:900px){.dashboard-heading{padding:20px 16px 0}}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fa-solid fa-shield-halved"></i>
            <h2>EduGate <span>Admin</span></h2>
        </div>
        <ul class="nav-links">
            <li class="active"><a href="<?= e(url('dashboard')) ?>"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-nav">
            <div class="search-bar">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Panel general de administración</span>
            </div>
            <div class="admin-profile">
                <div class="admin-info">
                    <span class="admin-name"><?= e($nombreCompleto) ?></span>
                    <span class="admin-role"><?= e($user['rol'] ?? 'Administrador') ?></span>
                </div>
                <div class="admin-avatar" aria-label="Iniciales del administrador"><?= e($iniciales) ?></div>
                <form action="<?= e(url('auth.logout')) ?>" method="POST">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button class="btn-salir" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </header>

        <div class="contenido">
            <div class="dashboard-heading">
                <h1>Bienvenido, <?= e($user['nombres'] ?? 'Administrador') ?></h1>
                <p>Resumen general de la plataforma <?= e($summary['institution'] ?? 'EduGate') ?>.</p>
                <p class="fecha"><i class="fa-regular fa-calendar"></i> <?= e($fechaActual) ?></p>
            </div>

            <section class="metrics-grid" aria-label="Indicadores generales">
                <article class="metric-card">
                    <div class="metric-icon success"><i class="fa-solid fa-door-open"></i></div>
                    <div class="metric-data"><h3>Accesos válidos hoy</h3><p><?= number_format((int) $summary['accessesToday'], 0, ',', '.') ?></p></div>
                </article>
                <article class="metric-card">
                    <div class="metric-icon primary"><i class="fa-solid fa-id-badge"></i></div>
                    <div class="metric-data"><h3>Carnés activos</h3><p><?= number_format((int) $summary['activeCards'], 0, ',', '.') ?></p></div>
                </article>
                <article class="metric-card">
                    <div class="metric-icon danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    <div class="metric-data"><h3>Reportes pendientes</h3><p><?= number_format((int) $summary['pendingReports'], 0, ',', '.') ?></p></div>
                </article>
                <article class="metric-card">
                    <div class="metric-icon info"><i class="fa-solid fa-users"></i></div>
                    <div class="metric-data"><h3>Usuarios activos</h3><p><?= number_format((int) $summary['activeUsers'], 0, ',', '.') ?></p></div>
                </article>
            </section>

            <section class="data-section">
                <div class="section-header">
                    <h3>Últimas validaciones de carnés</h3>
                </div>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                    <th>Código QR</th>
                                    <th>Fecha y hora</th>
                                    <th>Resultado</th>
                                    <th>Dirección IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($summary['recentValidations'])): ?>
                                    <tr><td colspan="6" class="sin-datos">Todavía no hay validaciones registradas.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($summary['recentValidations'] as $validation): ?>
                                        <tr>
                                            <td><?= e($validation['numero_documento'] ?? '—') ?></td>
                                            <td><?= e(trim(($validation['nombres'] ?? '') . ' ' . ($validation['apellidos'] ?? '')) ?: 'Usuario no identificado') ?></td>
                                            <td class="codigo-qr"><?= e($validation['codigo_qr'] ?? '—') ?></td>
                                            <td><?= e(date('d/m/Y H:i', strtotime((string) $validation['fecha']))) ?></td>
                                            <td><span class="resultado <?= ($validation['resultado'] ?? '') === 'VALIDO' ? 'valido' : 'otro' ?>"><?= e($validation['resultado'] ?? '—') ?></span></td>
                                            <td><?= e($validation['direccion_ip'] ?? '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
