<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\AuthModel;

final class AdminMiddleware
{
    public function __construct(private AuthModel $authModel)
    {
    }

    public function check(): bool
    {
        $auth = $_SESSION['auth'] ?? null;
        if (!is_array($auth) || empty($auth['id_usuario']) || empty($auth['id_rol'])) {
            return false;
        }

        $user = $this->authModel->findActiveAdminSession(
            (int) $auth['id_usuario'],
            (int) $auth['id_rol']
        );

        if (!$user) {
            SessionManager::destroy();
            return false;
        }

        // Se refrescan los datos desde la BD, no desde valores modificables en el navegador.
        $_SESSION['auth'] = [
            'id_usuario' => (int) $user['id_usuario'],
            'id_rol' => (int) $user['id_rol'],
            'numero_documento' => $user['numero_documento'],
            'nombres' => $user['nombres'],
            'apellidos' => $user['apellidos'],
            'correo' => $user['correo_institucional'],
            'rol' => $user['tipo_rol'],
        ];

        return true;
    }
}
