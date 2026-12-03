-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 22-11-2026 a las 15:48:38
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `carnetizacion_db`
--
CREATE DATABASE IF NOT EXISTS `carnetizacion_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `carnetizacion_db`;

DELIMITER $$
--
-- Funciones
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_verificar_estado_usuario` (`p_id_usuario` INT UNSIGNED) RETURNS VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci READS SQL DATA BEGIN
  DECLARE v_estado TINYINT(1) DEFAULT NULL;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_estado = NULL;

  SELECT estado INTO v_estado
    FROM usuarios
   WHERE id_usuario = p_id_usuario;

  RETURN IF(v_estado IS NULL, 'NO_EXISTE', IF(v_estado = 1, 'ACTIVO', 'INACTIVO'));
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carnets`
--

CREATE TABLE `carnets` (
  `id_carnet` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único del carnet digital/físico',
  `id_usuario` int(10) UNSIGNED NOT NULL COMMENT 'FK del usuario propietario del carnet',
  `id_tipo_vinculacion` int(10) UNSIGNED NOT NULL COMMENT 'FK que define el tipo de carnet (Aprendiz, Empleado, etc.)',
  `codigo_qr` varchar(64) NOT NULL COMMENT 'Cadena o hash único generado para el QR dinámico',
  `estado` enum('PENDIENTE','ACTIVO','VENCIDO','BLOQUEADO','PERDIDO','CANCELADO') NOT NULL DEFAULT 'PENDIENTE' COMMENT 'Estado operativo del carnet para validar accesos',
  `fecha_emision` date NOT NULL COMMENT 'Fecha en la que se generó y aprobó el carnet'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro central de carnets emitidos, vinculados a los códigos QR y estados de vigencia';

--
-- Disparadores `carnets`
--
DELIMITER $$
CREATE TRIGGER `tr_auditoria_estado_carnet` AFTER UPDATE ON `carnets` FOR EACH ROW BEGIN
  IF OLD.estado <> NEW.estado THEN
    INSERT INTO historial_carnets
           (id_carnet, id_usuario_responsable, estado_anterior, estado_nuevo, motivo)
    VALUES (NEW.id_carnet, 1, OLD.estado, NEW.estado, 'Cambio de estado automático');
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_institucional`
--

CREATE TABLE `configuracion_institucional` (
  `id_configuracion` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'ID estático (siempre 1) para configuración única',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo',
  `nombre_universidad` varchar(150) NOT NULL COMMENT 'Nombre de la institución (ej. SENA)',
  `nit` varchar(20) NOT NULL COMMENT 'NIT o número de identificación tributaria de la institución',
  `logo_url` varchar(255) NOT NULL COMMENT 'URL o ruta donde se aloja el logo institucional',
  `color_primario` char(7) NOT NULL DEFAULT '#0B3D91' COMMENT 'Color primario institucional en formato HEX para la interfaz',
  `color_secundario` char(7) NOT NULL DEFAULT '#FFFFFF' COMMENT 'Color secundario institucional en formato HEX',
  `texto_uso_carnet` text NOT NULL COMMENT 'Texto legal o términos de uso que aparecen al reverso del carnet',
  `telefono_contacto` varchar(20) NOT NULL COMMENT 'Teléfono de soporte o administración del sistema',
  `correo_contacto` varchar(120) NOT NULL COMMENT 'Correo electrónico de soporte',
  `sitio_web` varchar(150) DEFAULT NULL COMMENT 'Sitio web principal de la institución',
  `direccion` varchar(150) NOT NULL COMMENT 'Dirección principal o sede administrativa central',
  `url_base_validacion` varchar(255) NOT NULL COMMENT 'URL base que conformará el código QR para validación externa',
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha de última modificación de los ajustes'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facultades`
--

CREATE TABLE `facultades` (
  `id_facultad` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único de la facultad o centro de formación',
  `codigo` varchar(10) NOT NULL COMMENT 'Código institucional de la facultad',
  `nombre` varchar(100) NOT NULL COMMENT 'Nombre completo de la facultad o área',
  `descripcion` varchar(255) DEFAULT NULL COMMENT 'Descripción breve de la facultad',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo de facultades o centros de formación a los que pertenecen los programas';

--
-- Volcado de datos para la tabla `facultades`
--

INSERT INTO `facultades` (`id_facultad`, `codigo`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'FCEF', 'Facultad de Ciencias Económicas y Financieras', 'Programas de contabilidad finanzas y gestión financiera', 1),
(2, 'FITI', 'Facultad de Ingeniería y Tecnologías de la Información', 'Programas de software redes y sistemas', 1),
(3, 'FCAD', 'Facultad de Ciencias Administrativas', 'Programas de gestión administrativa y empresarial', 1),
(4, 'FLOG', 'Facultad de Logística y Comercio', 'Programas de logística cadena de abastecimiento y comercio', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_carnets`
--

CREATE TABLE `historial_carnets` (
  `id_historial` int(10) UNSIGNED NOT NULL COMMENT 'Identificador del registro de auditoría',
  `id_carnet` int(10) UNSIGNED NOT NULL COMMENT 'FK del carnet que sufrió la modificación',
  `id_usuario_responsable` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK del administrador/sistema que realizó el cambio',
  `estado_anterior` enum('PENDIENTE','ACTIVO','VENCIDO','BLOQUEADO','PERDIDO','CANCELADO') DEFAULT NULL COMMENT 'Estado previo antes de la modificación',
  `estado_nuevo` enum('PENDIENTE','ACTIVO','VENCIDO','BLOQUEADO','PERDIDO','CANCELADO') NOT NULL COMMENT 'Estado actual tras la modificación',
  `motivo` varchar(255) DEFAULT NULL COMMENT 'Razón justificada del cambio de estado',
  `fecha` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora en que ocurrió el cambio'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla de auditoría gestionada por triggers para registrar cambios en los estados de los carnets';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jornadas`
--

CREATE TABLE `jornadas` (
  `id_jornada` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único de la jornada',
  `nombre` varchar(30) NOT NULL COMMENT 'Nombre de la jornada (ej. Diurna, Nocturna, Mixta)',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo de jornadas de estudio o trabajo de los usuarios';

--
-- Volcado de datos para la tabla `jornadas`
--

INSERT INTO `jornadas` (`id_jornada`, `nombre`, `estado`) VALUES
(1, 'Diurna', 1),
(2, 'Nocturna', 1),
(3, 'Mixta', 1),
(4, 'Fin de semana', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id_notificacion` int(10) UNSIGNED NOT NULL COMMENT 'ID de la notificación',
  `id_usuario_destino` int(10) UNSIGNED NOT NULL COMMENT 'FK del usuario que recibe la alerta',
  `titulo` varchar(100) NOT NULL COMMENT 'Asunto o título de la notificación',
  `mensaje` text NOT NULL COMMENT 'Cuerpo principal del mensaje',
  `tipo` enum('PERDIDA','VENCIMIENTO','CARNET','SISTEMA') NOT NULL DEFAULT 'SISTEMA' COMMENT 'Clasificación de la notificación',
  `leida` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Bandera booleana (0=No leída, 1=Leída)',
  `fecha` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora de envío'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Buzón interno de alertas y notificaciones del sistema para los usuarios';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `programas`
--

CREATE TABLE `programas` (
  `id_programa` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único del programa académico',
  `id_facultad` int(10) UNSIGNED NOT NULL COMMENT 'FK de la facultad a la que pertenece',
  `codigo` varchar(15) NOT NULL COMMENT 'Código interno del programa (ej. número de ficha)',
  `codigo_snies` varchar(15) DEFAULT NULL COMMENT 'Código oficial SNIES o registro calificado',
  `nombre` varchar(120) NOT NULL COMMENT 'Nombre completo del programa de formación',
  `nivel` enum('TECNICO','TECNOLOGO','PREGRADO','ESPECIALIZACION','MAESTRIA','DOCTORADO') NOT NULL DEFAULT 'PREGRADO' COMMENT 'Nivel académico del programa',
  `duracion_semestres` tinyint(3) UNSIGNED NOT NULL COMMENT 'Duración total del programa en semestres',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo de programas de formación a los que se inscriben los usuarios';

--
-- Volcado de datos para la tabla `programas`
--

INSERT INTO `programas` (`id_programa`, `id_facultad`, `codigo`, `codigo_snies`, `nombre`, `nivel`, `duracion_semestres`, `estado`) VALUES
(1, 2, 'ADSO', '90101', 'Análisis y Desarrollo de Software', 'TECNOLOGO', 6, 1),
(2, 2, 'GRED', '90102', 'Gestión de Redes de Datos', 'TECNOLOGO', 6, 1),
(3, 2, 'SIST', '90103', 'Sistemas', 'TECNICO', 3, 1),
(4, 1, 'CONT', '90201', 'Contabilización de Operaciones Comerciales y Financieras', 'TECNOLOGO', 6, 1),
(5, 1, 'GCIF', '90202', 'Gestión Contable y de Información Financiera', 'TECNOLOGO', 6, 1),
(6, 3, 'GADM', '90301', 'Gestión Administrativa', 'TECNOLOGO', 6, 1),
(7, 4, 'GLOG', '90401', 'Gestión Logística', 'TECNOLOGO', 6, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_perdida`
--

CREATE TABLE `reportes_perdida` (
  `id_reporte` int(10) UNSIGNED NOT NULL COMMENT 'ID único del reporte',
  `id_carnet` int(10) UNSIGNED NOT NULL COMMENT 'FK del carnet extraviado',
  `id_usuario_reporta` int(10) UNSIGNED NOT NULL COMMENT 'FK del usuario que realiza la denuncia de pérdida',
  `descripcion` varchar(255) DEFAULT NULL COMMENT 'Detalles adicionales sobre cómo/dónde se perdió',
  `fecha_reporte` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha en la que el usuario registró la pérdida',
  `estado` enum('PENDIENTE','ATENDIDO') NOT NULL DEFAULT 'PENDIENTE' COMMENT 'Estado del trámite administrativo',
  `fecha_atencion` datetime DEFAULT NULL COMMENT 'Fecha en la que un administrador resolvió el reporte'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de incidentes o pérdidas de carnet reportadas por los usuarios';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL COMMENT 'Identificador único del rol',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo',
  `tipo_rol` enum('Administrador','Usuario','Vigilante') NOT NULL COMMENT 'Categoría principal del rol en el sistema',
  `descripcion_rol` varchar(300) NOT NULL COMMENT 'Descripción detallada de los permisos y funciones del rol'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo de roles para gestionar los permisos de acceso al sistema y a la plataforma';

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `estado`, `tipo_rol`, `descripcion_rol`) VALUES
(1, 1, 'Administrador', 'Gestiona usuarios carnets configuración institucional y reportes del sistema'),
(2, 1, 'Usuario', 'Aprendiz instructor o funcionario que consulta y usa su carnet digital'),
(3, 1, 'Vigilante', 'Valida carnets en los puntos de acceso y registra los ingresos');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sedes`
--

CREATE TABLE `sedes` (
  `id_sede` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único de la sede',
  `codigo` varchar(10) NOT NULL COMMENT 'Código interno o abreviatura de la sede (ej. CSF)',
  `nombre` varchar(80) NOT NULL COMMENT 'Nombre completo de la sede institucional',
  `direccion` varchar(150) NOT NULL COMMENT 'Dirección física de la sede',
  `ciudad` varchar(60) NOT NULL COMMENT 'Ciudad donde se encuentra ubicada la sede',
  `telefono` varchar(20) DEFAULT NULL COMMENT 'Teléfono principal de contacto de la sede',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo de sedes físicas de la institución donde se controlará el acceso';

--
-- Volcado de datos para la tabla `sedes`
--

INSERT INTO `sedes` (`id_sede`, `codigo`, `nombre`, `direccion`, `ciudad`, `telefono`, `estado`) VALUES
(1, 'CSF', 'Centro de Servicios Financieros', 'Calle 52 No. 13-65', 'Bogotá D.C.', '6015550101', 1),
(2, 'CGML', 'Centro de Gestión de Mercados Logística y TIC', 'Carrera 30 No. 17-40', 'Bogotá D.C.', '6015550102', 1),
(3, 'CEET', 'Centro de Electricidad Electrónica y Telecomunicaciones', 'Calle 54 No. 10-28', 'Bogotá D.C.', '6015550103', 1),
(4, 'CDM', 'Centro de Diseño y Metrología', 'Carrera 68 No. 40-15', 'Bogotá D.C.', '6015550104', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_vinculacion`
--

CREATE TABLE `tipos_vinculacion` (
  `id_tipo_vinculacion` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único del tipo de vinculación',
  `nombre` varchar(50) NOT NULL COMMENT 'Nombre del vínculo (ej. Aprendiz, Instructor, Administrativo)',
  `descripcion` varchar(255) DEFAULT NULL COMMENT 'Detalle sobre el tipo de vinculación',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Define la relación del usuario con la institución para determinar reglas de acceso';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tokens_recuperacion`
--

CREATE TABLE `tokens_recuperacion` (
  `id_token` int(10) UNSIGNED NOT NULL COMMENT 'Identificador del token',
  `id_usuario` int(10) UNSIGNED NOT NULL COMMENT 'FK del usuario que solicitó recuperar contraseña',
  `token_hash` char(64) NOT NULL COMMENT 'Hash criptográfico del token generado',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha en que se generó el token',
  `fecha_expiracion` datetime NOT NULL COMMENT 'Fecha límite para usar el token',
  `fecha_uso` datetime DEFAULT NULL COMMENT 'Fecha exacta en que el token fue utilizado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Gestión de tokens seguros temporales para la recuperación de contraseñas de acceso';

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(10) UNSIGNED NOT NULL COMMENT 'Identificador único y llave primaria del usuario',
  `tipo_documento` enum('CC','TI','CE','PAS','PPT') NOT NULL DEFAULT 'CC' COMMENT 'Tipo de documento de identidad',
  `numero_documento` varchar(20) NOT NULL COMMENT 'Número de identificación (cédula, tarjeta de identidad, etc.)',
  `codigo_institucional` varchar(20) NOT NULL COMMENT 'Código interno del estudiante/empleado',
  `nombres` varchar(80) NOT NULL COMMENT 'Nombres completos del usuario',
  `apellidos` varchar(80) NOT NULL COMMENT 'Apellidos completos del usuario',
  `foto_url` varchar(255) DEFAULT NULL COMMENT 'Ruta o URL de la fotografía para el carnet',
  `correo_institucional` varchar(120) NOT NULL COMMENT 'Correo institucional oficial del usuario',
  `contrasena_hash` varchar(255) NOT NULL COMMENT 'Contraseña almacenada como hash seguro generado con password_hash() de PHP',
  `correo_personal` varchar(120) DEFAULT NULL COMMENT 'Correo personal alternativo para notificaciones',
  `telefono` varchar(20) DEFAULT NULL COMMENT 'Número de contacto móvil o fijo',
  `fecha_nacimiento` date NOT NULL COMMENT 'Fecha de nacimiento del usuario',
  `direccion` varchar(150) DEFAULT NULL COMMENT 'Dirección de residencia del usuario',
  `id_sede` int(10) UNSIGNED NOT NULL COMMENT 'FK de la sede principal asociada al usuario',
  `id_programa` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK del programa académico (puede ser NULL para administrativos)',
  `id_jornada` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK de la jornada (puede ser NULL para administrativos)',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado: 1=Activo, 0=Inactivo',
  `fecha_ingreso` date NOT NULL COMMENT 'Fecha en la que el usuario inició su vinculación',
  `fecha_retiro` date DEFAULT NULL COMMENT 'Fecha en la que el usuario finalizó su vinculación (si aplica)',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de registro en el sistema',
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Fecha de última modificación de los datos'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla principal que almacena los datos personales y académicos de todas las personas registradas';

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `tipo_documento`, `numero_documento`, `codigo_institucional`, `nombres`, `apellidos`, `foto_url`, `correo_institucional`, `contrasena_hash`, `correo_personal`, `telefono`, `fecha_nacimiento`, `direccion`, `id_sede`, `id_programa`, `id_jornada`, `estado`, `fecha_ingreso`, `fecha_retiro`, `fecha_creacion`, `fecha_actualizacion`) VALUES
(1, 'CC', '1012345678', 'ADM-0001', 'Laura Camila', 'Rodríguez Peña', NULL, 'laura.rodriguez@edugate.edu.co', '$2y$12$kZjg7PAJdnl6hYxE1UgNX.kvkiSC7bQURVDql.n1R8ifgHUx1q0kO', 'laura.rodriguez@example.com', '3001112201', '1988-04-12', 'Carrera 7 No. 45-10', 1, 1, 1, 1, '2022-02-01', '0000-00-00', '2022-01-31 08:30:00', '2026-11-22 09:47:39'),
(2, 'CC', '80123456', 'INS-0101', 'Carlos Andrés', 'Martínez Gómez', NULL, 'carlos.martinez@edugate.edu.co', '$2y$12$KiTW/bXO3vSoyMnGOyu29eloSXO56XR5rItzO1n.JnRoP7r8zkY4G', 'carlos.martinez@example.com', '3001112202', '1982-09-30', 'Calle 63 No. 24-18', 1, 1, 1, 1, '2023-03-01', '0000-00-00', '2023-02-27 09:10:00', '2026-11-22 09:47:39'),
(3, 'CC', '1023456789', 'APR-2401', 'Juan Sebastián', 'Torres Ríos', NULL, 'juan.torres@edugate.edu.co', '$2y$12$XaB7hDZG3Y1RsTbDnTOfg.eKiWJObf9o7GL37DhqjyZ4Qi.gDSEza', 'juan.torres@example.com', '3001112203', '2001-06-15', 'Carrera 15 No. 80-22', 1, 1, 1, 1, '2025-01-20', '0000-00-00', '2025-01-17 10:20:00', '2026-11-22 09:47:39'),
(4, 'CC', '1034567890', 'APR-2402', 'María Fernanda', 'Gómez Castillo', NULL, 'maria.gomez@edugate.edu.co', '$2y$12$Lfg0nTTz6w3tj550FxvOs.jr4.VL4vIhUevWDK.rQ0Q46X8zIjvI.', 'maria.gomez@example.com', '3001112204', '1999-11-02', 'Calle 100 No. 19-54', 1, 1, 2, 1, '2025-01-20', '0000-00-00', '2025-01-17 10:35:00', '2026-11-22 09:47:39'),
(5, 'CC', '1045678901', 'APR-2403', 'Daniela', 'Ortiz Ramírez', NULL, 'daniela.ortiz@edugate.edu.co', '$2y$12$NobldhPimhCnJQXP8QNYVuO93rgGHy4xmMEb/AYgWPxB3.iWxCUH6', 'daniela.ortiz@example.com', '3001112205', '2000-02-27', 'Carrera 50 No. 26-30', 1, 4, 1, 1, '2024-01-22', '0000-00-00', '2024-01-19 09:45:00', '2026-11-22 09:47:39'),
(6, 'TI', '1098765432', 'APR-2404', 'Santiago', 'Vargas Beltrán', NULL, 'santiago.vargas@edugate.edu.co', '$2y$12$6hO4tHOmEOryNuPxzVgYOuqOI1N0KEp4ftQq8uw7XZxWn1XKerWZa', 'santiago.vargas@example.com', '3001112206', '2008-09-03', 'Calle 72 No. 11-45', 2, 2, 1, 1, '2025-07-14', '0000-00-00', '2025-07-11 14:00:00', '2026-11-22 09:47:39'),
(7, 'CC', '68133993', 'INS-0102', 'Alejandra', 'Romero Rios', NULL, 'alejandra.romero@edugate.edu.co', '$2y$12$ioKSlTiUFB0Svq6DNvXdc.Et3I0lfd8hQLK3KD.8mPgRhhYrr99lS', 'alejandraromero69@example.com', '3155888144', '0000-00-00', 'Carrera 11 No. 76-6', 1, 5, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(8, 'CE', '739915', 'INS-0103', 'Carolina', 'Prieto Cardenas', NULL, 'carolina.prieto@edugate.edu.co', '$2y$12$7X4nug1tZZa/eynJfyhruu9V/3sp1zdBZ0.VVGFS9yrtzDhpcefwy', 'carolinaprieto50@example.com', '3100161284', '0000-00-00', 'Carrera 6 No. 96-10', 1, 6, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(10, 'CC', '99731916', 'INS-0104', 'Ivan', 'Cortes Zapata', NULL, 'ivan.cortes@edugate.edu.co', '$2y$12$MLeGXwIastBKiVPePtP0leHY/rXE.VqK6BtxjDudDHP4NjIqroV9e', 'ivancortes87@example.com', '3201524735', '0000-00-00', 'Transversal 89 No. 32-52', 3, 4, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(11, 'CC', '1096152038', 'INS-0105', 'Gabriela', 'Castro Acosta', NULL, 'gabriela.castro@edugate.edu.co', '$2y$12$xEadPFpNtVv8SrMmTIC9bORkiKpssEa551LegWmfafP1rMp/dRrrC', 'gabrielacastro44@example.com', '3131420381', '0000-00-00', 'Transversal 71 No. 86-5', 3, 2, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(12, 'CC', '98178629', 'INS-0106', 'Jhon Edison', 'Sierra Pineda', NULL, 'jhon.sierra@edugate.edu.co', '$2y$12$ilQ3vd39dArmRkYXrRV.0.fuIzVAFvsR6MswnarUPC0EskrVffmEK', 'jhonsierra45@example.com', '3110490741', '0000-00-00', 'Diagonal 22 No. 71-82', 2, 2, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(13, 'CC', '1070417695', 'INS-0107', 'Jennifer', 'Hernandez Quintero', NULL, 'jennifer.hernandez@edugate.edu.co', '$2y$12$VAg0L7tfqH5714YkehDkF.fguVjPo8wpWJfHlVILWK9dJvVosmGnq', 'jenniferhernandez76@example.com', '3218370853', '0000-00-00', 'Diagonal 51 No. 60-12', 4, 1, 3, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(14, 'TI', '1029016711', 'APR-2405', 'David', 'Rodriguez Diaz', NULL, 'david.rodriguez@edugate.edu.co', '$2y$12$OIwP9ebTIzo6xgFpmAUfgO5cy1vtoCdZQuLxA3dEmZnYCDIzPkIdm', 'davidrodriguez41@example.com', '3000668179', '0000-00-00', 'Calle 22 No. 31-22', 3, 3, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(15, 'TI', '1058847902', 'APR-2406', 'Claudia', 'Castillo Acosta', NULL, 'claudia.castillo@edugate.edu.co', '$2y$12$6nno/U1w/GNHjaab9q9CS.VQJmCnfJiaUaP7c2BBh8wXUjK7t3WDm', 'claudiacastillo81@example.com', '3118564271', '0000-00-00', 'Carrera 45 No. 10-96', 1, 3, 1, 0, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(16, 'CC', '1057634371', 'APR-2407', 'Lucas', 'Suarez Moreno', NULL, 'lucia.suarez@edugate.edu.co', '$2y$12$QOlnoycV0NwF0y9/V5k/G.pqO.MbaaCI89E4vayBPoCNVJg3bU9Sm', 'luciasuarez26@example.com', '3218372527', '0000-00-00', 'Diagonal 15 No. 18-1', 1, 5, 3, 0, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(17, 'CC', '1006467611', 'APR-2408', 'Nicolas', 'Duarte Quintero', NULL, 'nicolas.duarte@edugate.edu.co', '$2y$12$D9pmG2kbu9F4Pvr96xtg9eRvb3KetxVUxHK5ZQkzQNLZaytz/VbIi', 'nicolasduarte58@example.com', '3017695851', '0000-00-00', 'Diagonal 3 No. 84-33', 1, 6, 4, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(18, 'CC', '1088019964', 'APR-2409', 'Paula', 'Rojas Sierra', NULL, 'paula.rojas@edugate.edu.co', '$2y$12$2uDwVgFgFBaputMCHgwX7e3UwtejywQYCR4AcixVgBdpyArvLjVrm', 'paularojas40@example.com', '3016349992', '0000-00-00', 'Avenida 96 No. 69-2', 3, 1, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(19, 'CC', '1065701930', 'APR-2410', 'Manuela', 'Beltran Gutierrez', NULL, 'manuela.beltran@edugate.edu.co', '$2y$12$egf4N6VvbKC5/VibRutyHe/XLjNi7lWNYd0w.FSJiZ2FV8a0qYpku', 'manuelabeltran13@example.com', '3132791372', '0000-00-00', 'Diagonal 65 No. 85-62', 4, 2, 2, 0, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(20, 'CC', '1041663837', 'APR-2411', 'Fabian', 'Rojas Ospina', NULL, 'fabian.rojas@edugate.edu.co', '$2y$12$ei01ujlIgjzyq1.aGIkDxOK2bIZ1CKf.bb0mN3ILwQChuQuI3Sy8.', 'fabianrojas24@example.com', '3012098426', '0000-00-00', 'Avenida 3 No. 57-78', 3, 2, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(21, 'TI', '1076857008', 'APR-2412', 'Daniel', 'Prieto Barrera', NULL, 'daniel.prieto@edugate.edu.co', '$2y$12$lKvkA8GULmGOwP/4KTRTgOO0CIlCAA9heGN9QPdgbjff2NbYg5Qwi', 'danielprieto47@example.com', '3106079113', '0000-00-00', 'Avenida 57 No. 9-50', 3, 1, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(22, 'CC', '1055205206', 'APR-2413', 'Adrian', 'Pineda Pardo', NULL, 'edgar.pineda@edugate.edu.co', '$2y$12$EB/SO35ogm2i9bkMi4K7quTspMHdICryHu2aKxP3d/b/uBdt0BZsy', 'edgarpineda45@example.com', '3157447967', '0000-00-00', 'Avenida 111 No. 41-22', 3, 3, 4, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(23, 'CC', '1071539513', 'APR-2414', 'Diana', 'Torres Giraldo', NULL, 'diana.torres@edugate.edu.co', '$2y$12$cq3dZNKfvg46AFAMuTss2.1IP2q8hbhSoyT.uWwjfnzh8bYAdWOCu', 'dianatorres23@example.com', '3218033463', '0000-00-00', 'Avenida 22 No. 13-30', 4, 6, 3, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(24, 'CC', '1027322411', 'APR-2415', 'Nicolas', 'Castro Barrera', NULL, 'nicolas.castro@edugate.edu.co', '$2y$12$Aq1mWfwWMU/WWeS.ESZFNOKyreMSyNT9huTN0AKMdY0GXGowCZ1Wa', 'nicolascastro59@example.com', '3109586398', '0000-00-00', 'Avenida 117 No. 70-69', 2, 7, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(25, 'CC', '1084985580', 'APR-2416', 'Sara', 'Vargas Romero', NULL, 'sara.vargas@edugate.edu.co', '$2y$12$p2NsZMmYCTaR9HB6.kcDD.h6uSmcSyu6J1lLTeHO7LF49i6MQhQZa', 'saravargas58@example.com', '3504573284', '0000-00-00', 'Carrera 95 No. 80-26', 3, 7, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(26, 'CC', '1085283083', 'APR-2417', 'Juliana', 'Sierra Torres', NULL, 'juliana.sierra@edugate.edu.co', '$2y$12$pq3oI7TgV0z9.faGMNVSLOqJYbGdK0J69goB/VZqekSf8e6PA4ika', 'julianasierra48@example.com', '3106927670', '0000-00-00', 'Diagonal 40 No. 95-5', 3, 1, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(33, 'CC', '1008578530', 'APR-2418', 'Yuliana', 'Pineda Castillo', NULL, 'yuliana.pineda@edugate.edu.co', '$2y$12$qxPHdoZmzH6W/n5it6xMJeBUPdHYcGsCMIzAfus4pwBZ5JTNC8S2.', 'yulianapineda86@example.com', '3205846388', '0000-00-00', 'Avenida 103 No. 86-79', 3, 6, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(34, 'CC', '1067278217', 'APR-2419', 'Sofia', 'Quintero Sanchez', NULL, 'sofia.quintero@edugate.edu.co', '$2y$12$lbaLThOGrChu3xRkU26ELOWlm5PN2PODvVgCLVQYQG38VChSMvEje', 'sofiaquintero74@example.com', '3135683068', '0000-00-00', 'Transversal 50 No. 80-47', 1, 4, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(35, 'CC', '1035394922', 'APR-2420', 'Jhon Edison', 'Rios Franco', NULL, 'jhon.rios@edugate.edu.co', '$2y$12$Tu1W1WHkxN0Pdyx9p83yJeQp/p5Zz.y3nywr7NGIHXUB8y4W8n8M2', 'jhonrios41@example.com', '3209650133', '0000-00-00', 'Calle 63 No. 80-51', 2, 3, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(36, 'CC', '1029774682', 'APR-2421', 'Cristian', 'Nieto Giraldo', NULL, 'cristian.nieto@edugate.edu.co', '$2y$12$IshtvsFcz/mP3u1D8f3UJOelAAr8V0E7Gh.t64JSBV5vhLl4HcWt6', 'cristiannieto70@example.com', '3106835081', '0000-00-00', 'Carrera 15 No. 28-51', 2, 6, 3, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(37, 'CC', '1070866014', 'APR-2422', 'Catalina', 'Aldan Murcia', NULL, 'catalina.cortes@edugate.edu.co', '$2y$12$UV8nyxTwz1k7Qix8GPECBewvh8l8lqJBCOsD8Vtze05Wvi7Ngsa.m', 'catalinacortes25@example.com', '3159581635', '0000-00-00', 'Avenida 115 No. 1-13', 2, 2, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(38, 'CC', '1061412691', 'APR-2423', 'Andrade', 'Duarte Benji', NULL, 'andres.duarte@edugate.edu.co', '$2y$12$sDh8b/sc/QvO29Axq4ZYw..zS7Wi0qttsQVlIU4aS3K1gvJE/OHHW', 'andresduarte18@example.com', '3515276113', '0000-00-00', 'Diagonal 111 No. 63-44', 3, 7, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(39, 'CC', '1007272944', 'APR-2424', 'Marcela', 'Medina Cruz', NULL, 'marcela.medina@edugate.edu.co', '$2y$12$D8YoNs4q7PkX0ANz4YSj8ueOd8k1ommXnP3fyId4d5Zwfn0DuplUe', 'marcelamedina86@example.com', '3101153277', '0000-00-00', 'Carrera 118 No. 71-55', 3, 7, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(40, 'CC', '1004927865', 'APR-2425', 'Cristian', 'Romero Álvarez', NULL, 'cristian.romero@edugate.edu.co', '$2y$12$2h0715zx/PIXlGJtJMGWSO/QTjK2YBCEhKJPCoghtl5KDLzwAg0SW', 'cristianromero26@example.com', '3010761770', '0000-00-00', 'Transversal 61 No. 45-96', 3, 4, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(41, 'CC', '1055920005', 'APR-2426', 'Jennifer', 'Romero Ortega', NULL, 'jennifer.rodriguez@edugate.edu.co', '$2y$12$rcHvbEqd4rE2PtqO/7zV9u8VrI9p9kwjd1Eo4BldHeZ67h95TIqyO', 'jenniferrodriguez22@example.com', '3006261488', '0000-00-00', 'Calle 55 No. 14-45', 1, 6, 4, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(42, 'CC', '1061767547', 'APR-2427', 'Wilson', 'Nieto Torres', NULL, 'wilson.nieto@edugate.edu.co', '$2y$12$TxMe6IPBD7GTweAut.XEUOHKrEUiaj6FRhNtiLSVzYXCDVuShs3Py', 'wilsonnieto31@example.com', '3002994461', '0000-00-00', 'Calle 47 No. 97-10', 1, 6, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(43, 'TI', '1005034008', 'APR-2428', 'Daniel', 'Castro Garcia', NULL, 'daniel.cortes@edugate.edu.co', '$2y$12$qu.uUKA08Km8hBYC.e2IPO8XWhiX2m6XpNBLFtIJ4nj0Qj.GOlFcS', 'danielcortes62@example.com', '3221994569', '0000-00-00', 'Diagonal 40 No. 30-95', 4, 7, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(44, 'CC', '1001529160', 'APR-2429', 'Diana', 'Torres Bermin', NULL, 'diana.torres2@edugate.edu.co', '$2y$12$l33fBV5mbjk7/TYCoT84Euq1Q3WmbLfjSDnEtI.AnBXlOpFktiUBe', 'dianatorres287@example.com', '3202864089', '0000-00-00', 'Avenida 68 No. 59-38', 2, 6, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(45, 'CC', '1091258168', 'APR-2430', 'Luisa Fernanda', 'Moreno Gatuzo', NULL, 'luisa.moreno@edugate.edu.co', '$2y$12$e1YwaAtXOsfhWtIZzUpuFOFxk8DmXlC7ng0H9aapFwY3qverwkboi', 'luisamoreno62@example.com', '3504397258', '0000-00-00', 'Avenida 34 No. 40-15', 1, 4, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(46, 'CC', '1070766545', 'APR-2431', 'Alejandra', 'Timochenco Perez', NULL, 'alejandra.bermudez@edugate.edu.co', '$2y$12$t.8HNMQzwZ3NAlNaqU68B.esH2tvc8j1Z2ail8i3zl.xFrWQmx8xK', 'alejandrabermudez87@example.com', '3110399551', '0000-00-00', 'Avenida 52 No. 83-55', 4, 4, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(47, 'CC', '1089928734', 'APR-2432', 'Jhon Edison', 'Vargas Alvarez', NULL, 'jhon.vargas@edugate.edu.co', '$2y$12$Zjp6cgF0xgm/neqprkSpoe2UkfI2m0lxmXZmZgR0/alTLNCl4j156', 'jhonvargas88@example.com', '3159615679', '0000-00-00', 'Avenida 73 No. 49-46', 1, 5, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(48, 'CC', '1088793440', 'APR-2433', 'Viviana', 'Ruiz Silva', NULL, 'viviana.ruiz@edugate.edu.co', '$2y$12$gwpZylUdLUQIb1j054rEuOmXY8U1tGoh.7er0jQxfihU..OzpmPrG', 'vivianaruiz11@example.com', '3515654705', '0000-00-00', 'Transversal 60 No. 6-78', 2, 2, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(49, 'TI', '1011793294', 'APR-2434', 'Andress', 'Boquin Medina', NULL, 'andres.beltran@edugate.edu.co', '$2y$12$VLtG9lu8uHnEojVprV6NKu3pMYPzzmCB98E11EdlQWvfMqocIT3m6', 'andresboquin12@example.com', '3504880156', '0000-00-00', 'Avenida 50 No. 39-91', 1, 5, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(50, 'CC', '1046575946', 'APR-2435', 'Kevin', 'Castillo Medina', NULL, 'kevin.castillo@edugate.edu.co', '$2y$12$PyHEm0lo5wXwNCuKNVchQOeDzYdNcPDcsa9BCgWt9wbmKMG2kB/xW', 'kevincastillo42@example.com', '3003301320', '0000-00-00', 'Avenida 120 No. 80-70', 1, 1, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(51, 'TI', '1056966881', 'APR-2436', 'Cristian', 'Ramirez Cano', NULL, 'cristian.ramirez@edugate.edu.co', '$2y$12$B3ULvPxc2yD2ZueZhFJTwuL3MppglhXoM4Z8QixTqnnaaqzNuoLau', 'cristianramirez68@example.com', '3019889042', '0000-00-00', 'Carrera 112 No. 54-30', 2, 6, 3, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(52, 'CC', '1089892850', 'APR-2437', 'Samuel', 'Nieto Zapata', NULL, 'samuel.nieto@edugate.edu.co', '$2y$12$3lOvz24hrjNsnf3fByGMFukD45jfnAwBupW.4.EU5W.adzKUqLZjW', 'samuelnieto24@example.com', '3501119602', '0000-00-00', 'Transversal 107 No. 72-95', 3, 4, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(53, 'TI', '1045465791', 'APR-2438', 'Alejandra', 'Moreno Romero', NULL, 'alejandra.moreno@edugate.edu.co', '$2y$12$ztQszxNIak6sRU24ZPoXR.q9YYCNE0HusJJ9rlcQfpy33E0JhO7oe', 'alejandramoreno13@example.com', '3514658730', '0000-00-00', 'Transversal 40 No. 20-35', 4, 7, 3, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(54, 'CC', '1044154075', 'APR-2439', 'Brayan', 'Salazar Camacho', NULL, 'brayan.salazar@edugate.edu.co', '$2y$12$IjN25z1EGnXafVNofWMBBuKSesxAls9pIXOlSS3Lu6HMYWK6zJ9X.', 'brayansalazar91@example.com', '3202960179', '0000-00-00', 'Transversal 106 No. 62-57', 2, 2, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(55, 'CC', '1069741374', 'APR-2440', 'Diego', 'Cruz Cruz', NULL, 'diego.sanchez@edugate.edu.co', '$2y$12$P7A8ZuS97StJDNXoWKwJduoB9bcSZK.abTHcHbFQIAw7J8Jamxcs2', 'diegosanchez91@example.com', '3222041263', '0000-00-00', 'Avenida 95 No. 60-68', 2, 5, 2, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39'),
(56, 'CC', '1068214548', 'APR-2441', 'Monica', 'Fuquene Herrera', NULL, 'monica.fuque@edugate.edu.co', '$2y$12$BdnpfmMK4dSCjC6zob7okeaMrPAfQRMn718E5rnV.SvT4F/zeGJvW', 'monicaarias89@example.com', '3103524013', '0000-00-00', 'Transversal 50 No. 10-47', 3, 6, 1, 1, '0000-00-00', '0000-00-00', '0000-00-00 00:00:00', '2026-11-22 09:47:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_roles`
--

CREATE TABLE `usuario_roles` (
  `id_usuario_rol` int(10) UNSIGNED NOT NULL COMMENT 'ID único de la asignación de rol',
  `id_usuario` int(10) UNSIGNED NOT NULL COMMENT 'FK del usuario',
  `id_rol` int(11) NOT NULL COMMENT 'FK del rol asignado',
  `estado` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Estado de la asignación: 1=Activa, 0=Inactiva',
  `fecha_asignacion` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha en que se otorgó este rol al usuario'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla intermedia (muchos a muchos) que asigna uno o varios roles a un usuario';

--
-- Volcado de datos para la tabla `usuario_roles`
--

INSERT INTO `usuario_roles` (`id_usuario_rol`, `id_usuario`, `id_rol`, `estado`, `fecha_asignacion`) VALUES
(1, 1, 1, 1, '2026-11-22 14:46:44'),
(2, 2, 2, 1, '2026-11-22 14:46:44'),
(3, 3, 2, 1, '2026-11-22 14:46:44'),
(4, 4, 3, 1, '2026-11-22 14:46:44'),
(5, 5, 2, 1, '2026-11-22 14:46:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `validaciones_carnet`
--

CREATE TABLE `validaciones_carnet` (
  `id_validacion` bigint(20) UNSIGNED NOT NULL COMMENT 'ID secuencial único de la lectura',
  `id_carnet` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK del carnet validado (NULL si el QR era inválido/falso)',
  `id_usuario_validador` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK del guarda/vigilante que escaneó el carnet',
  `resultado` enum('VALIDO','VENCIDO','BLOQUEADO','NO_VALIDO') NOT NULL COMMENT 'Decisión del sistema al momento de la lectura',
  `direccion_ip` varchar(45) DEFAULT NULL COMMENT 'Dirección IP del dispositivo desde donde se escaneó',
  `fecha` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta del intento de acceso'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial transaccional de ingresos, salidas e intentos de escaneo de QR en torniquetes/puntos de acceso';

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_usuarios_detalle`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_usuarios_detalle` (
`id_usuario` int(10) unsigned
,`usuario` varchar(161)
,`documento` varchar(20)
,`correo` varchar(120)
,`sede` varchar(80)
,`programa` varchar(120)
,`facultad` varchar(100)
,`jornada` varchar(30)
,`estado` varchar(8)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_usuarios_detalle`
--
DROP TABLE IF EXISTS `vw_usuarios_detalle`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_usuarios_detalle`  AS SELECT `u`.`id_usuario` AS `id_usuario`, concat(`u`.`nombres`,' ',`u`.`apellidos`) AS `usuario`, `u`.`numero_documento` AS `documento`, `u`.`correo_institucional` AS `correo`, `s`.`nombre` AS `sede`, `p`.`nombre` AS `programa`, `f`.`nombre` AS `facultad`, `j`.`nombre` AS `jornada`, if(`u`.`estado` = 1,'ACTIVO','INACTIVO') AS `estado` FROM ((((`usuarios` `u` join `sedes` `s` on(`s`.`id_sede` = `u`.`id_sede`)) left join `programas` `p` on(`p`.`id_programa` = `u`.`id_programa`)) left join `facultades` `f` on(`f`.`id_facultad` = `p`.`id_facultad`)) left join `jornadas` `j` on(`j`.`id_jornada` = `u`.`id_jornada`)) ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `carnets`
--
ALTER TABLE `carnets`
  ADD PRIMARY KEY (`id_carnet`),
  ADD UNIQUE KEY `uq_carnets_codigo_qr` (`codigo_qr`),
  ADD KEY `idx_carnets_estado` (`estado`),
  ADD KEY `fk_carnets_usuarios` (`id_usuario`),
  ADD KEY `fk_carnets_tipos_vinculacion` (`id_tipo_vinculacion`);

--
-- Indices de la tabla `configuracion_institucional`
--
ALTER TABLE `configuracion_institucional`
  ADD PRIMARY KEY (`id_configuracion`);

--
-- Indices de la tabla `facultades`
--
ALTER TABLE `facultades`
  ADD PRIMARY KEY (`id_facultad`),
  ADD UNIQUE KEY `uq_facultades_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_facultades_nombre` (`nombre`);

--
-- Indices de la tabla `historial_carnets`
--
ALTER TABLE `historial_carnets`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `idx_historial_fecha` (`fecha`),
  ADD KEY `fk_historial_carnets_carnets` (`id_carnet`),
  ADD KEY `fk_historial_carnets_usuarios` (`id_usuario_responsable`);

--
-- Indices de la tabla `jornadas`
--
ALTER TABLE `jornadas`
  ADD PRIMARY KEY (`id_jornada`),
  ADD UNIQUE KEY `uq_jornadas_nombre` (`nombre`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id_notificacion`),
  ADD KEY `idx_notificaciones_leida` (`leida`,`fecha`),
  ADD KEY `fk_notificaciones_usuarios` (`id_usuario_destino`);

--
-- Indices de la tabla `programas`
--
ALTER TABLE `programas`
  ADD PRIMARY KEY (`id_programa`),
  ADD UNIQUE KEY `uq_programas_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_programas_facultad_nombre` (`id_facultad`,`nombre`),
  ADD UNIQUE KEY `uq_programas_snies` (`codigo_snies`);

--
-- Indices de la tabla `reportes_perdida`
--
ALTER TABLE `reportes_perdida`
  ADD PRIMARY KEY (`id_reporte`),
  ADD KEY `idx_reportes_estado` (`estado`),
  ADD KEY `fk_reportes_carnets` (`id_carnet`),
  ADD KEY `fk_reportes_usuario_reporta` (`id_usuario_reporta`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_roles_tipo_rol` (`tipo_rol`);

--
-- Indices de la tabla `sedes`
--
ALTER TABLE `sedes`
  ADD PRIMARY KEY (`id_sede`),
  ADD UNIQUE KEY `uq_sedes_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_sedes_nombre` (`nombre`);

--
-- Indices de la tabla `tipos_vinculacion`
--
ALTER TABLE `tipos_vinculacion`
  ADD PRIMARY KEY (`id_tipo_vinculacion`),
  ADD UNIQUE KEY `uq_tipos_vinculacion_nombre` (`nombre`);

--
-- Indices de la tabla `tokens_recuperacion`
--
ALTER TABLE `tokens_recuperacion`
  ADD PRIMARY KEY (`id_token`),
  ADD UNIQUE KEY `uq_tokens_hash` (`token_hash`),
  ADD KEY `fk_tokens_usuarios` (`id_usuario`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `uq_usuarios_documento` (`tipo_documento`,`numero_documento`),
  ADD UNIQUE KEY `uq_usuarios_codigo_institucional` (`codigo_institucional`),
  ADD UNIQUE KEY `uq_usuarios_correo_institucional` (`correo_institucional`),
  ADD KEY `idx_usuarios_apellidos_nombres` (`apellidos`,`nombres`),
  ADD KEY `idx_usuarios_estado` (`estado`),
  ADD KEY `fk_usuarios_sedes` (`id_sede`),
  ADD KEY `fk_usuarios_programas` (`id_programa`),
  ADD KEY `fk_usuarios_jornadas` (`id_jornada`);

--
-- Indices de la tabla `usuario_roles`
--
ALTER TABLE `usuario_roles`
  ADD PRIMARY KEY (`id_usuario_rol`),
  ADD UNIQUE KEY `uq_usuario_roles` (`id_usuario`,`id_rol`),
  ADD KEY `fk_usuario_roles_roles` (`id_rol`);

--
-- Indices de la tabla `validaciones_carnet`
--
ALTER TABLE `validaciones_carnet`
  ADD PRIMARY KEY (`id_validacion`),
  ADD KEY `idx_validaciones_fecha` (`fecha`),
  ADD KEY `fk_validaciones_carnets` (`id_carnet`),
  ADD KEY `fk_validaciones_usuarios` (`id_usuario_validador`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `carnets`
--
ALTER TABLE `carnets`
  MODIFY `id_carnet` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del carnet digital/físico';

--
-- AUTO_INCREMENT de la tabla `facultades`
--
ALTER TABLE `facultades`
  MODIFY `id_facultad` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único de la facultad o centro de formación', AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `historial_carnets`
--
ALTER TABLE `historial_carnets`
  MODIFY `id_historial` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador del registro de auditoría';

--
-- AUTO_INCREMENT de la tabla `jornadas`
--
ALTER TABLE `jornadas`
  MODIFY `id_jornada` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único de la jornada', AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id_notificacion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID de la notificación';

--
-- AUTO_INCREMENT de la tabla `programas`
--
ALTER TABLE `programas`
  MODIFY `id_programa` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del programa académico', AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `reportes_perdida`
--
ALTER TABLE `reportes_perdida`
  MODIFY `id_reporte` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID único del reporte';

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del rol', AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `sedes`
--
ALTER TABLE `sedes`
  MODIFY `id_sede` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único de la sede', AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `tipos_vinculacion`
--
ALTER TABLE `tipos_vinculacion`
  MODIFY `id_tipo_vinculacion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del tipo de vinculación';

--
-- AUTO_INCREMENT de la tabla `tokens_recuperacion`
--
ALTER TABLE `tokens_recuperacion`
  MODIFY `id_token` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador del token';

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único y llave primaria del usuario', AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT de la tabla `usuario_roles`
--
ALTER TABLE `usuario_roles`
  MODIFY `id_usuario_rol` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID único de la asignación de rol', AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `validaciones_carnet`
--
ALTER TABLE `validaciones_carnet`
  MODIFY `id_validacion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID secuencial único de la lectura';

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `carnets`
--
ALTER TABLE `carnets`
  ADD CONSTRAINT `fk_carnets_tipos_vinculacion` FOREIGN KEY (`id_tipo_vinculacion`) REFERENCES `tipos_vinculacion` (`id_tipo_vinculacion`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_carnets_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `historial_carnets`
--
ALTER TABLE `historial_carnets`
  ADD CONSTRAINT `fk_historial_carnets_carnets` FOREIGN KEY (`id_carnet`) REFERENCES `carnets` (`id_carnet`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historial_carnets_usuarios` FOREIGN KEY (`id_usuario_responsable`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `fk_notificaciones_usuarios` FOREIGN KEY (`id_usuario_destino`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `programas`
--
ALTER TABLE `programas`
  ADD CONSTRAINT `fk_programas_facultades` FOREIGN KEY (`id_facultad`) REFERENCES `facultades` (`id_facultad`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `reportes_perdida`
--
ALTER TABLE `reportes_perdida`
  ADD CONSTRAINT `fk_reportes_carnets` FOREIGN KEY (`id_carnet`) REFERENCES `carnets` (`id_carnet`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reportes_usuario_reporta` FOREIGN KEY (`id_usuario_reporta`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `tokens_recuperacion`
--
ALTER TABLE `tokens_recuperacion`
  ADD CONSTRAINT `fk_tokens_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_jornadas` FOREIGN KEY (`id_jornada`) REFERENCES `jornadas` (`id_jornada`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuarios_programas` FOREIGN KEY (`id_programa`) REFERENCES `programas` (`id_programa`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuarios_sedes` FOREIGN KEY (`id_sede`) REFERENCES `sedes` (`id_sede`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_roles`
--
ALTER TABLE `usuario_roles`
  ADD CONSTRAINT `fk_usuario_roles_roles` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuario_roles_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `validaciones_carnet`
--
ALTER TABLE `validaciones_carnet`
  ADD CONSTRAINT `fk_validaciones_carnets` FOREIGN KEY (`id_carnet`) REFERENCES `carnets` (`id_carnet`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_validaciones_usuarios` FOREIGN KEY (`id_usuario_validador`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
