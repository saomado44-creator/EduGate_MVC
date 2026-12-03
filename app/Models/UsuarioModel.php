<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use Throwable;

final class UsuarioModel
{
    public function __construct(private PDO $db)
    {
    }

    public function getPerfilYCarnet(int $userId): ?array
    {
        $sql = "SELECT
                    u.id_usuario,
                    u.tipo_documento,
                    u.numero_documento,
                    u.codigo_institucional,
                    u.nombres,
                    u.apellidos,
                    u.foto_url,
                    u.correo_institucional,
                    s.nombre AS sede,
                    p.nombre AS programa,
                    p.nivel AS nivel_programa,
                    f.nombre AS facultad,
                    j.nombre AS jornada,
                    c.id_carnet,
                    c.codigo_qr,
                    c.estado AS estado_carnet,
                    c.fecha_emision,
                    tv.nombre AS tipo_vinculacion
                FROM usuarios AS u
                INNER JOIN sedes AS s ON s.id_sede = u.id_sede
                LEFT JOIN programas AS p ON p.id_programa = u.id_programa
                LEFT JOIN facultades AS f ON f.id_facultad = p.id_facultad
                LEFT JOIN jornadas AS j ON j.id_jornada = u.id_jornada
                LEFT JOIN carnets AS c ON c.id_usuario = u.id_usuario
                LEFT JOIN tipos_vinculacion AS tv ON tv.id_tipo_vinculacion = c.id_tipo_vinculacion
                WHERE u.id_usuario = :id_usuario
                ORDER BY c.id_carnet DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_usuario' => $userId]);
        $data = $stmt->fetch();

        return $data ?: null;
    }

    /**
     * Catálogos activos para los selects del modal "Nuevo usuario".
     * No reciben datos del usuario, por eso se consultan con query().
     */
    public function getCatalogosFormulario(): array
    {
        return [
            'sedes' => $this->db
                ->query('SELECT id_sede, codigo, nombre FROM sedes WHERE estado = 1 ORDER BY nombre')
                ->fetchAll(),
            'programas' => $this->db
                ->query('SELECT id_programa, codigo, nombre FROM programas WHERE estado = 1 ORDER BY nombre')
                ->fetchAll(),
            'jornadas' => $this->db
                ->query('SELECT id_jornada, nombre FROM jornadas WHERE estado = 1 ORDER BY id_jornada')
                ->fetchAll(),
            'roles' => $this->db
                ->query('SELECT id_rol, tipo_rol, descripcion_rol FROM roles WHERE estado = 1 ORDER BY id_rol')
                ->fetchAll(),
        ];
    }

    /**
     * CREATE: inserta el usuario y su rol en una sola transacción.
     * Valores fijos: estado = 0, fecha_retiro = NULL, fecha_creacion / fecha_actualizacion = NOW().
     *
     * @param array<string, mixed> $d Campos ya validados; los opcionales vacíos deben venir como null.
     * @return int id_usuario generado
     */
    public function crearUsuario(array $d, int $idRol): int
    {
        $sqlUsuario = 'INSERT INTO usuarios (
                tipo_documento, numero_documento, codigo_institucional, nombres, apellidos,
                foto_url, correo_institucional, contrasena_hash, correo_personal, telefono,
                fecha_nacimiento, direccion, id_sede, id_programa, id_jornada,
                estado, fecha_ingreso, fecha_retiro, fecha_creacion, fecha_actualizacion
            ) VALUES (
                :tipo_documento, :numero_documento, :codigo_institucional, :nombres, :apellidos,
                :foto_url, :correo_institucional, :contrasena_hash, :correo_personal, :telefono,
                :fecha_nacimiento, :direccion, :id_sede, :id_programa, :id_jornada,
                0, :fecha_ingreso, NULL, NOW(), NOW()
            )';

        $sqlRol = 'INSERT INTO usuario_roles (id_usuario, id_rol, estado, fecha_asignacion)
                   VALUES (:id_usuario, :id_rol, 1, NOW())';

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare($sqlUsuario);
            $stmt->execute([
                'tipo_documento' => $d['tipo_documento'],
                'numero_documento' => $d['numero_documento'],
                'codigo_institucional' => $d['codigo_institucional'],
                'nombres' => $d['nombres'],
                'apellidos' => $d['apellidos'],
                'foto_url' => $d['foto_url'],
                'correo_institucional' => $d['correo_institucional'],
                'contrasena_hash' => $d['contrasena_hash'],
                'correo_personal' => $d['correo_personal'],
                'telefono' => $d['telefono'],
                'fecha_nacimiento' => $d['fecha_nacimiento'],
                'direccion' => $d['direccion'],
                'id_sede' => $d['id_sede'],
                'id_programa' => $d['id_programa'],
                'id_jornada' => $d['id_jornada'],
                'fecha_ingreso' => $d['fecha_ingreso'],
            ]);

            $idUsuario = (int) $this->db->lastInsertId();

            $stmtRol = $this->db->prepare($sqlRol);
            $stmtRol->execute(['id_usuario' => $idUsuario, 'id_rol' => $idRol]);

            $this->db->commit();

            return $idUsuario;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    /**
     * Lista todos los usuarios para el reporte en Excel.
     *
     * @return list<array<string, mixed>>
     */
    public function listarParaReporteExcel(): array
    {
        $sql = 'SELECT
                    u.id_usuario,
                    u.tipo_documento,
                    u.numero_documento,
                    u.codigo_institucional,
                    u.nombres,
                    u.apellidos,
                    u.correo_institucional,
                    u.correo_personal,
                    u.telefono,
                    u.estado,
                    u.fecha_ingreso,
                    s.nombre AS sede,
                    p.nombre AS programa,
                    j.nombre AS jornada,
                    COALESCE(r.tipo_rol, "Sin rol") AS rol
                FROM usuarios AS u
                LEFT JOIN sedes AS s ON s.id_sede = u.id_sede
                LEFT JOIN programas AS p ON p.id_programa = u.id_programa
                LEFT JOIN jornadas AS j ON j.id_jornada = u.id_jornada
                LEFT JOIN usuario_roles AS ur ON ur.id_usuario = u.id_usuario AND ur.estado = 1
                LEFT JOIN roles AS r ON r.id_rol = ur.id_rol
                ORDER BY u.apellidos ASC, u.nombres ASC, u.id_usuario ASC';

        return $this->db->query($sql)->fetchAll();
    }
}
