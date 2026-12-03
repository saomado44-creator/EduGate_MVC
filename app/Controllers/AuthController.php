<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\AdminMiddleware;
use App\Core\SessionManager;
use App\Models\AuthModel;

final class AuthController extends Controller
{
    public function __construct(
        private AuthModel $authModel,
        private AdminMiddleware $middleware
    ) {
    }

    public function showLogin(): void
    {
        if ($this->middleware->check()) {
            $this->redirect(OriginalController::rutaInicial((string) $_SESSION['auth']['rol']));
        }

        // El middleware puede destruir una sesión vencida o con permisos revocados.
        // Se inicia una sesión nueva para que el formulario pueda generar su token CSRF.
        SessionManager::start();

        $this->render('original/portal', [
            'puenteJson' => json_encode([
                'usuario' => null,
                'login' => url('auth.login'),
                'csrf' => Csrf::token(),
                'inicio' => url('dashboard'),
                'panel' => url('panel'),
                'vigilancia' => url('vigilancia'),
                'portal' => url('portal'),
                'salida' => url('auth.logout'),
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
        ]);
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('login');
        }

        $document = trim((string) ($_POST['numero_documento'] ?? ''));
        $password = (string) ($_POST['contrasena'] ?? '');

        $error = null;
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            $error = 'El formulario expiró. Actualiza la página e inténtalo nuevamente.';
        } elseif ($document === '' || $password === '') {
            $error = 'Escribe el número de documento y la contraseña.';
        } elseif (strlen($document) > 20) {
            $error = 'El número de documento no es válido.';
        } else {
            $user = $this->authModel->findAdminByDocument($document);

            if (!$user || !password_verify($password, (string) $user['contrasena_hash'])) {
                $error = 'Documento o contraseña incorrectos.';
            } elseif ((int) $user['estado_usuario'] !== 1
                || (int) $user['estado_asignacion'] !== 1
                || (int) $user['estado_rol'] !== 1) {
                $error = 'La cuenta o su rol se encuentra inactivo.';
            } else {
                if (password_needs_rehash((string) $user['contrasena_hash'], PASSWORD_DEFAULT)) {
                    $this->authModel->updatePasswordHash(
                        (int) $user['id_usuario'],
                        password_hash($password, PASSWORD_DEFAULT)
                    );
                }

                SessionManager::regenerate();
                $_SESSION['auth'] = [
                    'id_usuario' => (int) $user['id_usuario'],
                    'id_rol' => (int) $user['id_rol'],
                    'numero_documento' => $user['numero_documento'],
                    'nombres' => $user['nombres'],
                    'apellidos' => $user['apellidos'],
                    'correo' => $user['correo_institucional'],
                    'rol' => $user['tipo_rol'],
                ];

                $destino = OriginalController::rutaInicial((string) $user['tipo_rol']);
                if ($this->esAjax()) {
                    $this->json(['ok' => true, 'destino' => url($destino)]);
                }
                $this->redirect($destino);
            }
        }

        if ($this->esAjax()) {
            $this->json(['ok' => false, 'error' => $error, 'csrf' => Csrf::token()], 401);
        }

        $this->render('auth/login', [
            'error' => $error,
            'csrfToken' => Csrf::token(),
            'oldDocument' => $document,
        ]);
    }

    private function esAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }

    private function json(array $datos, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['_csrf'] ?? null)) {
            SessionManager::destroy();
            $this->redirect('login');
        }

        SessionManager::destroy();
        $this->redirect('login');
    }
}
