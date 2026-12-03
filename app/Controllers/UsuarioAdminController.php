<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminMiddleware;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\UsuarioModel;
use PDOException;
use Throwable;

/**
 * Alta de usuarios desde el panel del administrador (CREATE del CRUD).
 * Responde JSON; lo consume el modal "Nuevo usuario" de app/Views/original/panel.php.
 *
 *   GET  index.php?r=usuario.catalogos  -> token CSRF + sedes, programas, jornadas y roles
 *   POST index.php?r=usuario.crear      -> valida, guarda la foto (opcional) e inserta
 */
final class UsuarioAdminController extends Controller
{
    private const TIPOS_DOCUMENTO = ['CC', 'TI', 'CE', 'PAS'];
    private const FOTO_MAX_BYTES = 2 * 1024 * 1024;
    private const FOTO_TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const FOTO_CARPETA = 'uploads/carnets'; // relativa a /public

    public function __construct(
        private UsuarioModel $usuarioModel,
        private AdminMiddleware $middleware
    ) {
    }

    public function catalogos(): void
    {
        $this->exigirAdmin();

        $this->json(200, ['ok' => true, 'csrf' => Csrf::token()] + $this->usuarioModel->getCatalogosFormulario());
    }

    public function crear(): void
    {
        $this->exigirAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->json(405, ['ok' => false, 'message' => 'Método no permitido.']);
        }

        $token = $_POST['_csrf'] ?? null;
        if (!Csrf::validate(is_string($token) ? $token : null)) {
            $this->json(403, [
                'ok' => false,
                'message' => 'La sesión de seguridad expiró. Recarga la página e inténtalo de nuevo.',
            ]);
        }

        $errores = [];
        $datos = $this->leerYValidar($this->usuarioModel->getCatalogosFormulario(), $errores);
        $foto = $this->validarFoto($errores);

        if ($errores !== []) {
            $this->json(422, ['ok' => false, 'message' => 'Revisa los campos marcados.', 'errors' => $errores]);
        }

        $idRol = (int) $datos['id_rol'];
        unset($datos['id_rol']);

        $passwordTemporal = $this->generarPasswordTemporal(8);
        $datos['contrasena_hash'] = password_hash($passwordTemporal, PASSWORD_DEFAULT, ['cost' => 12]);
        $datos['foto_url'] = null;
        $rutaAbsolutaFoto = null;

        try {
            if ($foto !== null) {
                [$datos['foto_url'], $rutaAbsolutaFoto] = $this->guardarFoto($foto);
            }

            $idUsuario = $this->usuarioModel->crearUsuario($datos, $idRol);
        } catch (PDOException $e) {
            $this->borrarFoto($rutaAbsolutaFoto);

            $duplicado = $this->erroresPorDuplicado($e);
            if ($duplicado !== null) {
                $this->json(422, [
                    'ok' => false,
                    'message' => 'Ya existe un usuario con esos datos.',
                    'errors' => $duplicado,
                ]);
            }

            error_log('[EduGate][UsuarioAdmin] ' . $e->getMessage());
            $this->json(500, ['ok' => false, 'message' => 'No se pudo crear el usuario. Inténtalo de nuevo.']);
        } catch (Throwable $e) {
            $this->borrarFoto($rutaAbsolutaFoto);

            error_log('[EduGate][UsuarioAdmin] ' . $e->getMessage());
            $this->json(500, ['ok' => false, 'message' => 'No se pudo crear el usuario. Inténtalo de nuevo.']);
        }

        $this->json(201, [
            'ok' => true,
            'message' => 'Usuario creado correctamente.',
            'usuario' => [
                'id_usuario' => $idUsuario,
                'nombre' => $datos['nombres'] . ' ' . $datos['apellidos'],
                'tipo_documento' => $datos['tipo_documento'],
                'numero_documento' => $datos['numero_documento'],
                'correo_institucional' => $datos['correo_institucional'],
            ],
            'password_temporal' => $passwordTemporal,
        ]);
        
    }
    public function exportarExcel(): void
    {
        $this->exigirAdmin();

        $filas = $this->usuarioModel->listarParaReporteExcel();
        $nombreArchivo = 'reporte_usuarios_' . date('Y-m-d_H-i') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Cache-Control: no-store, max-age=0');

        echo "\xEF\xBB\xBF";
        echo '<table border="1">';
        echo '<thead><tr>';
        foreach (['ID', 'Tipo Doc.', 'Documento', 'Código', 'Nombres', 'Apellidos', 'Rol', 'Correo Institucional', 'Correo Personal', 'Teléfono', 'Sede', 'Programa', 'Jornada', 'Estado', 'Fecha Ingreso'] as $cabecera) {
            echo '<th>' . htmlspecialchars($cabecera, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        echo '</tr></thead><tbody>';

        foreach ($filas as $fila) {
            $estadoTexto = ((int) ($fila['estado'] ?? 0) === 1) ? 'Activo' : 'Inactivo';
            $valores = [
                $fila['id_usuario'] ?? '',
                $fila['tipo_documento'] ?? '',
                $fila['numero_documento'] ?? '',
                $fila['codigo_institucional'] ?? '',
                $fila['nombres'] ?? '',
                $fila['apellidos'] ?? '',
                $fila['rol'] ?? '',
                $fila['correo_institucional'] ?? '',
                $fila['correo_personal'] ?? '',
                $fila['telefono'] ?? '',
                $fila['sede'] ?? '',
                $fila['programa'] ?? '',
                $fila['jornada'] ?? '',
                $estadoTexto,
                $fila['fecha_ingreso'] ?? '',
            ];

            echo '<tr>';
            foreach ($valores as $val) {
                echo '<td>' . htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            echo '</tr>';
        }

        echo '</tbody></table>';
        exit;
    }


    // ------------------------------------------------------------------
    // Validación
    // ------------------------------------------------------------------

    /**
     * @param array<string, list<array<string, mixed>>> $cat Catálogos activos de la BD
     * @param array<string, string> $errores Se llena por referencia: campo => mensaje
     * @return array<string, mixed>
     */
    private function leerYValidar(array $cat, array &$errores): array
    {
        $d = [
            'tipo_documento' => $this->campo('tipo_documento'),
            'numero_documento' => $this->campo('numero_documento'),
            'codigo_institucional' => $this->campo('codigo_institucional'),
            'nombres' => $this->campo('nombres'),
            'apellidos' => $this->campo('apellidos'),
            'correo_institucional' => $this->campo('correo_institucional'),
            'correo_personal' => $this->campo('correo_personal'),
            'telefono' => $this->campo('telefono'),
            'fecha_nacimiento' => $this->campo('fecha_nacimiento'),
            'direccion' => $this->campo('direccion'),
            'fecha_ingreso' => $this->campo('fecha_ingreso'),
        ];

        if (!in_array($d['tipo_documento'], self::TIPOS_DOCUMENTO, true)) {
            $errores['tipo_documento'] = 'Selecciona un tipo de documento válido.';
        }

        if ($d['numero_documento'] === '') {
            $errores['numero_documento'] = 'Este campo es obligatorio.';
        } elseif (!preg_match('/^\d{1,20}$/', $d['numero_documento'])) {
            $errores['numero_documento'] = 'Solo números, máximo 20 dígitos.';
        }

        if ($d['codigo_institucional'] === '') {
            $errores['codigo_institucional'] = 'Este campo es obligatorio.';
        } elseif (mb_strlen($d['codigo_institucional']) > 20) {
            $errores['codigo_institucional'] = 'Máximo 20 caracteres.';
        }

        foreach (['nombres', 'apellidos'] as $c) {
            if ($d[$c] === '') {
                $errores[$c] = 'Este campo es obligatorio.';
            } elseif (mb_strlen($d[$c]) > 80) {
                $errores[$c] = 'Máximo 80 caracteres.';
            }
        }

        if ($d['correo_institucional'] === '') {
            $errores['correo_institucional'] = 'Este campo es obligatorio.';
        } elseif (!filter_var($d['correo_institucional'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['correo_institucional']) > 120) {
            $errores['correo_institucional'] = 'Ingresa un correo válido (máximo 120 caracteres).';
        }

        if ($d['correo_personal'] !== ''
            && (!filter_var($d['correo_personal'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['correo_personal']) > 120)) {
            $errores['correo_personal'] = 'Ingresa un correo válido (máximo 120 caracteres).';
        }

        if ($d['telefono'] !== '' && !preg_match('/^[0-9+()\-\s]{7,20}$/', $d['telefono'])) {
            $errores['telefono'] = 'Usa entre 7 y 20 caracteres: números, espacios, +, - o paréntesis.';
        }

        if ($d['direccion'] !== '' && mb_strlen($d['direccion']) > 150) {
            $errores['direccion'] = 'Máximo 150 caracteres.';
        }

        // fecha_nacimiento es NOT NULL en la tabla usuarios.
        if ($d['fecha_nacimiento'] === '') {
            $errores['fecha_nacimiento'] = 'Este campo es obligatorio.';
        } elseif (!$this->fechaValida($d['fecha_nacimiento'])) {
            $errores['fecha_nacimiento'] = 'Fecha no válida.';
        } elseif ($d['fecha_nacimiento'] > date('Y-m-d')) {
            $errores['fecha_nacimiento'] = 'La fecha no puede ser futura.';
        }

        if ($d['fecha_ingreso'] === '') {
            $errores['fecha_ingreso'] = 'Este campo es obligatorio.';
        } elseif (!$this->fechaValida($d['fecha_ingreso'])) {
            $errores['fecha_ingreso'] = 'Fecha no válida.';
        }

        // Llaves foráneas: deben existir (y estar activas) en los catálogos.
        $idSede = $this->entero('id_sede');
        $idPrograma = $this->entero('id_programa');
        $idJornada = $this->entero('id_jornada');
        $idRol = $this->entero('id_rol');

        if ($idSede === null) {
            $errores['id_sede'] = 'Este campo es obligatorio.';
        } elseif (!$this->existeEn($cat['sedes'], 'id_sede', $idSede)) {
            $errores['id_sede'] = 'Selecciona una sede válida.';
        }

        if ($idPrograma !== null && !$this->existeEn($cat['programas'], 'id_programa', $idPrograma)) {
            $errores['id_programa'] = 'Selecciona un programa válido o déjalo vacío.';
        }

        if ($idJornada !== null && !$this->existeEn($cat['jornadas'], 'id_jornada', $idJornada)) {
            $errores['id_jornada'] = 'Selecciona una jornada válida o déjala vacía.';
        }

        if ($idRol === null) {
            $errores['id_rol'] = 'Este campo es obligatorio.';
        } elseif (!$this->existeEn($cat['roles'], 'id_rol', $idRol)) {
            $errores['id_rol'] = 'Selecciona un rol válido.';
        }

        // Opcionales vacíos -> NULL (respeta las llaves foráneas y los DEFAULT NULL).
        foreach (['correo_personal', 'telefono', 'direccion'] as $c) {
            if ($d[$c] === '') {
                $d[$c] = null;
            }
        }

        $d['id_sede'] = $idSede;
        $d['id_programa'] = $idPrograma;
        $d['id_jornada'] = $idJornada;
        $d['id_rol'] = $idRol;

        return $d;
    }

    /** @param array<string, string> $errores */
    private function validarFoto(array &$errores): ?array
    {
        $f = $_FILES['foto_url'] ?? null;

        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null; // la foto es opcional
        }

        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errores['foto_url'] = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'La imagen supera el tamaño máximo permitido.'
                : 'No se pudo recibir la imagen. Inténtalo de nuevo.';
            return null;
        }

        if ((int) $f['size'] > self::FOTO_MAX_BYTES) {
            $errores['foto_url'] = 'La imagen no puede superar 2 MB.';
            return null;
        }

        $tmp = (string) $f['tmp_name'];
        $mime = is_uploaded_file($tmp) ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) : false;

        if (!is_string($mime) || !isset(self::FOTO_TIPOS[$mime]) || @getimagesize($tmp) === false) {
            $errores['foto_url'] = 'Formato no permitido. Usa una imagen JPG, PNG o WEBP.';
            return null;
        }

        return ['tmp' => $tmp, 'ext' => self::FOTO_TIPOS[$mime]];
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    private function exigirAdmin(): void
    {
        if (!$this->middleware->check() || ($_SESSION['auth']['rol'] ?? '') !== 'Administrador') {
            $this->json(403, ['ok' => false, 'message' => 'Tu sesión expiró o no tienes permiso para esta acción.']);
        }
    }

    private function campo(string $nombre): string
    {
        $valor = $_POST[$nombre] ?? '';

        return is_string($valor) ? trim($valor) : '';
    }

    /** Vacío => null; entero positivo => int; cualquier otra cosa => 0 (inválido). */
    private function entero(string $nombre): ?int
    {
        $valor = $this->campo($nombre);

        if ($valor === '') {
            return null;
        }

        return ctype_digit($valor) ? (int) $valor : 0;
    }

    /** @param list<array<string, mixed>> $filas */
    private function existeEn(array $filas, string $columnaId, int $id): bool
    {
        return in_array($id, array_map('intval', array_column($filas, $columnaId)), true);
    }

    private function fechaValida(string $fecha): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }

    /** Contraseña temporal sin caracteres ambiguos (sin 0/O, 1/l/I), con mayúscula, minúscula y número. */
    private function generarPasswordTemporal(int $largo): string
    {
        $mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $minus = 'abcdefghijkmnpqrstuvwxyz';
        $nums = '23456789';
        $todo = $mayus . $minus . $nums;

        $chars = [
            $mayus[random_int(0, strlen($mayus) - 1)],
            $minus[random_int(0, strlen($minus) - 1)],
            $nums[random_int(0, strlen($nums) - 1)],
        ];

        while (count($chars) < $largo) {
            $chars[] = $todo[random_int(0, strlen($todo) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    /**
     * Guarda la foto en public/uploads/carnets/ con nombre aleatorio.
     *
     * @param array{tmp: string, ext: string} $foto
     * @return array{0: string, 1: string} [ruta relativa a /public (la que va a foto_url), ruta absoluta]
     */
    private function guardarFoto(array $foto): array
    {
        $dir = dirname(__DIR__, 2) . '/public/' . self::FOTO_CARPETA;

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('No se pudo crear la carpeta de fotos.');
        }

        // Evita listar la carpeta o ejecutar scripts que alguien logre subir ahí.
        $htaccess = $dir . '/.htaccess';
        if (!is_file($htaccess)) {
            file_put_contents($htaccess, implode("\n", [
                'Options -Indexes',
                '<FilesMatch "\.(php|phtml|phar)$">',
                '    Require all denied',
                '</FilesMatch>',
                '',
            ]));
        }

        $nombre = bin2hex(random_bytes(16)) . '.' . $foto['ext'];
        $destino = $dir . '/' . $nombre;

        if (!move_uploaded_file($foto['tmp'], $destino)) {
            throw new \RuntimeException('No se pudo guardar la imagen.');
        }

        return [self::FOTO_CARPETA . '/' . $nombre, $destino];
    }

    private function borrarFoto(?string $rutaAbsoluta): void
    {
        if ($rutaAbsoluta !== null && is_file($rutaAbsoluta)) {
            @unlink($rutaAbsoluta);
        }
    }

    /** Traduce un error 1062 (valor duplicado) al campo del formulario que lo causó. */
    private function erroresPorDuplicado(PDOException $e): ?array
    {
        if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
            return null;
        }

        $mensaje = $e->getMessage();

        if (str_contains($mensaje, 'uq_usuarios_documento')) {
            return ['numero_documento' => 'Ya existe un usuario con ese tipo y número de documento.'];
        }
        if (str_contains($mensaje, 'uq_usuarios_codigo_institucional')) {
            return ['codigo_institucional' => 'Ese código institucional ya está registrado.'];
        }
        if (str_contains($mensaje, 'uq_usuarios_correo_institucional')) {
            return ['correo_institucional' => 'Ese correo institucional ya está registrado.'];
        }

        return null;
    }

    /** @param array<string, mixed> $payload */
    private function json(int $status, array $payload): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}