<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\RoleMiddleware;
use App\Models\UsuarioModel;

final class UsuarioController extends Controller
{
    public function __construct(
        private UsuarioModel $usuarioModel,
        private RoleMiddleware $middleware
    ) {
    }

    public function index(): void
    {
        if (!$this->middleware->check(['Usuario'])) {
            $this->redirect('login');
        }

        $userId = (int) $_SESSION['auth']['id_usuario'];
        $perfil = $this->usuarioModel->getPerfilYCarnet($userId);

        $this->render('usuario/index', [
            'auth' => $_SESSION['auth'],
            'perfil' => $perfil,
            'csrfToken' => Csrf::token(),
        ]);
    }
}