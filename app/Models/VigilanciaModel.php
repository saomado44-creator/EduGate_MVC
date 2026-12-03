<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class VigilanciaModel
{
    public function __construct(private PDO $db)
    {
    }

    public function validarAcceso(string $codigoODocumento, int $idVigilante, string $ip): array
    {
        $sql = "SELECT
                    c.id_carnet,
                    c.codigo_qr,
                    c.estado AS estado_carnet,
                    u.id_usuario,
                    u.tipo_documento,
                    u.numero_documento,
                    u.codigo_institucional,
                    u.nombres,
                    u.apellidos,
                    u.estado AS estado_usuario,
                    s.nombre AS sede,
                    p.nombre AS programa,
                    tv.nombre AS tipo_vinculacion
                FROM usuarios AS u
                LEFT JOIN carnets AS c ON c.id_usuario = u.id_usuario
                LEFT JOIN sedes AS s ON s.id_sede = u.id_sede
                LEFT JOIN programas AS p ON p.id_programa = u.id_programa
                LEFT JOIN tipos_vinculacion AS tv ON tv.id_tipo_vinculacion = c.id_tipo_vinculacion
                WHERE c.codigo_qr = :valor OR u.numero_documento = :valor
                ORDER BY c.id_carnet DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['valor' => $codigoODocumento]);
        $registro = $stmt->fetch();

        $resultado = 'NO_VALIDO';
        $idCarnet = null;
        $mensaje = 'Código QR o documento no encontrado en el sistema.';

        if ($registro && !empty($registro['id_carnet'])) {
            $idCarnet = (int) $registro['id_carnet'];

            if ((int) $registro['estado_usuario'] !== 1) {
                $resultado = 'BLOQUEADO';
                $mensaje = 'El usuario se encuentra INACTIVO en la institución.';
            } elseif ($registro['estado_carnet'] === 'ACTIVO') {
                $resultado = 'VALIDO';
                $mensaje = 'Acceso autorizado.';
            } elseif ($registro['estado_carnet'] === 'VENCIDO') {
                $resultado = 'VENCIDO';
                $mensaje = 'El carnet está VENCIDO.';
            } else {
                $resultado = 'BLOQUEADO';
                $mensaje = 'Carnet en estado: ' . $registro['estado_carnet'];
            }
        } elseif ($registro) {
            $mensaje = 'El usuario existe, pero no tiene un carnet emitido.';
        }

        $insert = $this->db->prepare(
            "INSERT INTO validaciones_carnet (id_carnet, id_usuario_validador, resultado, direccion_ip)
             VALUES (:id_carnet, :id_validador, :resultado, :ip)"
        );
        $insert->execute([
            'id_carnet' => $idCarnet,
            'id_validador' => $idVigilante,
            'resultado' => $resultado,
            'ip' => $ip,
        ]);

        return [
            'resultado' => $resultado,
            'mensaje' => $mensaje,
            'persona' => $registro ?: null,
        ];
    }

    public function getUltimasValidaciones(int $limite = 10): array
    {
        $sql = "SELECT
                    vc.id_validacion,
                    vc.resultado,
                    vc.fecha,
                    c.codigo_qr,
                    u.numero_documento,
                    CONCAT(u.nombres, ' ', u.apellidos) AS nombre_completo
                FROM validaciones_carnet AS vc
                LEFT JOIN carnets AS c ON c.id_carnet = vc.id_carnet
                LEFT JOIN usuarios AS u ON u.id_usuario = c.id_usuario
                ORDER BY vc.fecha DESC
                LIMIT :limite";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}