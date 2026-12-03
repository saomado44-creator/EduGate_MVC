<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\OriginalController;
use App\Controllers\UsuarioAdminController;
use App\Core\AdminMiddleware;
use App\Core\Database;
use App\Core\SessionManager;
use App\Models\AuthModel;
use App\Models\DashboardModel;
use App\Models\UsuarioModel;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

SessionManager::start();

function url(string $route): string
{
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $base = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');

    if (str_starts_with($route, 'assets/')) {
        return $base . '/' . $route;
    }

    return $base . '/index.php?r=' . rawurlencode($route);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

try {
    $pdo = Database::getConnection();
    $authModel = new AuthModel($pdo);
    $dashboardModel = new DashboardModel($pdo);
    $middleware = new AdminMiddleware($authModel);

    $authController = new AuthController($authModel, $middleware);
    $dashboardController = new DashboardController($dashboardModel, $middleware);
    $originalController = new OriginalController($authModel, $middleware);
    $usuarioAdminController = new UsuarioAdminController(new UsuarioModel($pdo), $middleware);

    $route = (string) ($_GET['r'] ?? 'login');

    switch ($route) {
        case 'login':
            $authController->showLogin();
            break;
        case 'auth.login':
            $authController->login();
            break;
        case 'auth.logout':
            $authController->logout();
            break;
        case 'dashboard':
            $originalController->inicio();
            break;
        case 'panel':
            $originalController->panel();
            break;
        case 'vigilancia':
            $originalController->vigilancia();
            break;
        case 'portal':
            $originalController->portal();
            break;
        case 'usuario.catalogos':
            $usuarioAdminController->catalogos();
            break;
        case 'usuario.crear':
            $usuarioAdminController->crear();
            break;
        case 'usuario.exportar':
            $usuarioAdminController->exportarExcel();
            break;
        default:
            http_response_code(404);
            echo 'La ruta solicitada no existe.';
            break;
    }
} catch (Throwable $exception) {
    error_log('[EduGate] ' . $exception->getMessage());
    http_response_code(500);
    $message = htmlspecialchars(
        'No se pudo cargar EduGate. Comprueba que Apache y MySQL estén activos, que importaste la base de datos y que config/database.php tenga los datos correctos.',
        ENT_QUOTES,
        'UTF-8'
    );
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Error EduGate</title>';
    echo '<body style="font-family:Arial,sans-serif;padding:40px;background:#f4f7f6;color:#26333b">';
    echo '<h2>EduGate no pudo iniciar</h2><p>' . $message . '</p></body></html>';
}