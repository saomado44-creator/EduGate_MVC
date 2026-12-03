<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminMiddleware;
use App\Core\Controller;
use App\Models\AuthModel;

/**
 * Entrega tus frontends originales (panel, vigilancia y portal) solo a quien tenga sesión
 * de PHP activa y el rol correcto. El rol sale de la base de datos (roles.tipo_rol).
 */
final class OriginalController extends Controller
{
    private const RUTAS = ['Administrador' => 'panel', 'Vigilante' => 'vigilancia', 'Usuario' => 'portal'];

    public function __construct(
        private AuthModel $authModel,
        private AdminMiddleware $middleware
    ) {
    }

    public static function rutaInicial(string $rol): string
    {
        return self::RUTAS[$rol] ?? 'login';
    }

    /** Ruta "dashboard": manda a cada persona a su frontend. */
    public function inicio(): void
    {
        $this->requerirSesion();
        $this->redirect(self::rutaInicial((string) $_SESSION['auth']['rol']));
    }

    public function panel(): void
    {
        $this->mostrar('panel', ['Administrador']);
    }

    public function vigilancia(): void
    {
        $this->mostrar('vigilancia', ['Vigilante', 'Administrador']);
    }

    public function portal(): void
    {
        $this->mostrar('portal', ['Usuario']);
    }

    private function requerirSesion(): void
    {
        if (!$this->middleware->check()) {
            $this->redirect('login');
        }
    }

    private function mostrar(string $vista, array $rolesPermitidos): void
    {
        $this->requerirSesion();
        $auth = $_SESSION['auth'];
        $rol = (string) $auth['rol'];

        if (!in_array($rol, $rolesPermitidos, true)) {
            $this->redirect(self::rutaInicial($rol));
        }

        $extra = $this->authModel->datosFrontend((int) $auth['id_usuario']);
        $codigo = strtoupper((string) ($extra['codigo_institucional'] ?? ''));
        $perfil = ['Administrador' => 'admin', 'Vigilante' => 'vigilancia', 'Usuario' => 'usuario'][$rol];

        if ($perfil === 'admin') {
            $rolStore = 'Administrativo';
        } elseif ($perfil === 'vigilancia') {
            $rolStore = 'Vigilancia';
        } elseif (str_starts_with($codigo, 'INS')) {
            $rolStore = 'Docente';
        } elseif (str_starts_with($codigo, 'ADM')) {
            $rolStore = 'Administrativo';
        } else {
            $rolStore = 'Estudiante';
        }

        $tipoDoc = (string) ($extra['tipo_documento'] ?? 'CC');
        $programa = trim((string) ($extra['programa'] ?? ''));
        if (mb_strlen($programa) < 2) {
            $programa = ['admin' => 'Administración', 'vigilancia' => 'Seguridad y Portería', 'usuario' => 'Sin programa'][$perfil];
        }

        $puente = [
            'usuario' => [
                'tipoDoc' => in_array($tipoDoc, ['CC', 'TI', 'CE', 'PPT'], true) ? $tipoDoc : 'CC',
                'documento' => (string) $auth['numero_documento'],
                'nombres' => (string) $auth['nombres'],
                'apellidos' => (string) $auth['apellidos'],
                'correo' => (string) $auth['correo'],
                'perfil' => $perfil,
                'rol' => $rolStore,
                'programa' => $programa,
            ],
            'inicio' => url('dashboard'),
            'panel' => url('panel'),
            'vigilancia' => url('vigilancia'),
            'portal' => url('portal'),
            'salida' => url('auth.logout'),
        ];

        $this->render('original/' . $vista, [
            'puenteJson' => json_encode(
                $puente,
                JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
            ),
        ]);
    }
}
