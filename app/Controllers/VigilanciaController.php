<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\RoleMiddleware;
use App\Models\VigilanciaModel;

final class VigilanciaController extends Controller
{
    public function __construct(
        private VigilanciaModel $vigilanciaModel,
        private RoleMiddleware $middleware
    ) {
    }

    public function index(): void
    {
        if (!$this->middleware->check(['Vigilante'])) {
            $this->redirect('login');
        }

        $this->render('vigilancia/index', [
            'auth' => $_SESSION['auth'],
            'validacion' => null,
            'historial' => $this->vigilanciaModel->getUltimasValidaciones(),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function validar(): void
    {
        if (!$this->middleware->check(['Vigilante'])) {
            $this->redirect('login');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['_csrf'] ?? null)) {
            $this->redirect('vigilancia');
        }

        $codigo = trim((string) ($_POST['codigo'] ?? ''));
        $validacion = null;

        if ($codigo !== '') {
            $idVigilante = (int) $_SESSION['auth']['id_usuario'];
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $validacion = $this->vigilanciaModel->validarAcceso($codigo, $idVigilante, $ip);
        }

        $this->render('vigilancia/index', [
            'auth' => $_SESSION['auth'],
            'validacion' => $validacion,
            'historial' => $this->vigilanciaModel->getUltimasValidaciones(),
            'csrfToken' => Csrf::token(),
        ]);
    }
}