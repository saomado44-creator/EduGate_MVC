<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class AuthModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Busca la cuenta que tiene asignado el rol Administrador. */
    public function findAdminByDocument(string $document): ?array
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.numero_documento,
                    u.nombres,
                    u.apellidos,
                    u.correo_institucional,
                    u.contrasena_hash,
                    u.estado AS estado_usuario,
                    ur.id_rol,
                    ur.estado AS estado_asignacion,
                    r.tipo_rol,
                    r.estado AS estado_rol
                FROM usuarios AS u
                INNER JOIN usuario_roles AS ur ON ur.id_usuario = u.id_usuario
                INNER JOIN roles AS r ON r.id_rol = ur.id_rol
                WHERE u.numero_documento = :documento
                ORDER BY FIELD(r.tipo_rol, 'Administrador', 'Vigilante', 'Usuario')
                LIMIT 1";

        $statement = $this->db->prepare($sql);
        $statement->execute(['documento' => $document]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    /** Vuelve a comprobar en la base de datos los permisos de una sesión abierta. */
    public function findActiveAdminSession(int $userId, int $roleId): ?array
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.numero_documento,
                    u.nombres,
                    u.apellidos,
                    u.correo_institucional,
                    r.id_rol,
                    r.tipo_rol
                FROM usuarios AS u
                INNER JOIN usuario_roles AS ur ON ur.id_usuario = u.id_usuario
                INNER JOIN roles AS r ON r.id_rol = ur.id_rol
                WHERE u.id_usuario = :id_usuario
                  AND ur.id_rol = :id_rol
                  AND u.estado = 1
                  AND ur.estado = 1
                  AND r.estado = 1
                LIMIT 1";

        $statement = $this->db->prepare($sql);
        $statement->execute([
            'id_usuario' => $userId,
            'id_rol' => $roleId,
        ]);

        $user = $statement->fetch();
        return $user ?: null;
    }

    /** Datos que necesitan tus frontends originales (programa, tipo de documento, código). */
    public function datosFrontend(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT u.tipo_documento, u.codigo_institucional, p.nombre AS programa
             FROM usuarios AS u
             LEFT JOIN programas AS p ON p.id_programa = u.id_programa
             WHERE u.id_usuario = :id LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        return $statement->fetch() ?: [];
    }

    public function updatePasswordHash(int $userId, string $hash): void
    {
        $statement = $this->db->prepare(
            'UPDATE usuarios SET contrasena_hash = :hash WHERE id_usuario = :id_usuario'
        );
        $statement->execute(['hash' => $hash, 'id_usuario' => $userId]);
    }
}
