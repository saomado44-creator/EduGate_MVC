<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\AuthModel;

final class RoleMiddleware
{
    public function __construct(private AuthModel $authModel)
    {
    }

    /**
     * Verifica si hay una sesión activa válida y, si se indican roles,
     * comprueba que el rol del usuario esté permitido.
     *
     * @param string[] $allowedRoles
     */
    public function check(array $allowedRoles = []): bool
    {
        $auth = $_SESSION['auth'] ?? null;
        if (!is_array($auth) || empty($auth['id_usuario']) || empty($auth['id_rol'])) {
            return false;
        }

        $user = $this->authModel->findActiveUserSession(
            (int) $auth['id_usuario'],
            (int) $auth['id_rol']
        );

        if (!$user) {
            SessionManager::destroy();
            return false;
        }

        $_SESSION['auth'] = [
            'id_usuario' => (int) $user['id_usuario'],
            'id_rol' => (int) $user['id_rol'],
            'numero_documento' => $user['numero_documento'],
            'codigo_institucional' => $user['codigo_institucional'],
            'nombres' => $user['nombres'],
            'apellidos' => $user['apellidos'],
            'correo' => $user['correo_institucional'],
            'rol' => $user['tipo_rol'],
        ];

        if ($allowedRoles !== [] && !in_array($user['tipo_rol'], $allowedRoles, true)) {
            return false;
        }

        return true;
    }
}