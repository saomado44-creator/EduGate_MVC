<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class DashboardModel
{
    public function __construct(private PDO $db)
    {
    }

    public function getSummary(): array
    {
        return [
            'accessesToday' => $this->count(
                "SELECT COUNT(*) FROM validaciones_carnet
                 WHERE fecha >= CURDATE()
                   AND fecha < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                   AND resultado = 'VALIDO'"
            ),
            'activeCards' => $this->count(
                "SELECT COUNT(*) FROM carnets WHERE estado = 'ACTIVO'"
            ),
            'pendingReports' => $this->count(
                "SELECT COUNT(*) FROM reportes_perdida WHERE estado = 'PENDIENTE'"
            ),
            'activeUsers' => $this->count(
                'SELECT COUNT(*) FROM usuarios WHERE estado = 1'
            ),
            'institution' => $this->institutionName(),
            'recentValidations' => $this->recentValidations(),
        ];
    }

    private function count(string $sql): int
    {
        return (int) $this->db->query($sql)->fetchColumn();
    }

    private function institutionName(): string
    {
        $statement = $this->db->query(
            'SELECT nombre_universidad FROM configuracion_institucional
             WHERE id_configuracion = 1 LIMIT 1'
        );
        $name = $statement->fetchColumn();

        return is_string($name) && trim($name) !== '' ? $name : 'EduGate';
    }

    private function recentValidations(): array
    {
        $sql = "SELECT
                    v.id_validacion,
                    v.fecha,
                    v.resultado,
                    v.direccion_ip,
                    u.numero_documento,
                    u.nombres,
                    u.apellidos,
                    c.codigo_qr
                FROM validaciones_carnet AS v
                LEFT JOIN carnets AS c ON c.id_carnet = v.id_carnet
                LEFT JOIN usuarios AS u ON u.id_usuario = c.id_usuario
                ORDER BY v.fecha DESC, v.id_validacion DESC
                LIMIT 10";

        return $this->db->query($sql)->fetchAll();
    }
}
