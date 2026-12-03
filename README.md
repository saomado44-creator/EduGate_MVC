# EduGate — Login y Dashboard con MVC, POO y PDO

Este proyecto implementa únicamente el flujo solicitado: inicio de sesión de administrador, validación de permisos, apertura del dashboard y cierre de sesión.

## 1. Estructura de carpetas

```text
EduGate_MVC/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   └── DashboardController.php
│   ├── Core/
│   │   ├── AdminMiddleware.php
│   │   ├── Controller.php
│   │   ├── Csrf.php
│   │   ├── Database.php
│   │   └── SessionManager.php
│   ├── Models/
│   │   ├── AuthModel.php
│   │   └── DashboardModel.php
│   └── Views/
│       ├── auth/
│       │   └── login.php
│       └── dashboard/
│           └── index.php
├── config/
│   └── database.php
├── database/
│   ├── SCRIPT_FINAL_CARNETIZACION.sql
│   └── establecer_admin_demo.sql
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   ├── dashboard.css
│   │   │   └── login.css
│   │   ├── js/
│   │   │   └── login.js
│   │   ├── .htaccess
│   │   └── index.php
├── index.php                 # Redirige a public/
├── app/.htaccess
├── config/.htaccess
├── database/.htaccess
├── .htaccess
└── README.md
```

## 2. Requisitos

- XAMPP con Apache y MySQL/MariaDB.
- PHP 8.1 o superior recomendado.
- Extensión `pdo_mysql` habilitada en PHP.
- Navegador actualizado.

## 3. Instalación en XAMPP

1. Copia la carpeta `EduGate_MVC` dentro de `C:\xampp\htdocs\`.
2. Abre XAMPP e inicia Apache y MySQL.
3. Entra a `http://localhost/phpmyadmin/`.
4. Importa `database/SCRIPT_FINAL_CARNETIZACION.sql`. Este archivo crea la base de datos `carnetizacion_db` y sus tablas.
5. Después importa `database/establecer_admin_demo.sql`. Este segundo archivo establece una contraseña de demostración conocida para la cuenta administradora incluida en el SQL.
6. Abre `config/database.php`. Si tu instalación de MySQL tiene otra contraseña o puerto, modifica esos valores.
7. Abre en el navegador:

   `http://localhost/EduGate_MVC/`

   La dirección anterior redirige a `public/`. También puedes entrar directamente a `http://localhost/EduGate_MVC/public/`.

## 4. Credenciales de demostración

- Número de documento: `1012345678`
- Contraseña: `EduGate#2026`
- Rol asignado en la base de datos: `Administrador`

Las credenciales anteriores funcionan después de importar los dos archivos SQL en el orden indicado. Cambia la contraseña de demostración antes de usar el proyecto en un entorno real.

## 5. Flujo de autenticación

1. `app/Views/auth/login.php` muestra el formulario.
2. El formulario envía el documento y la contraseña por POST a `AuthController`.
3. `AuthModel` consulta `usuarios`, `usuario_roles` y `roles` mediante PDO y sentencias preparadas.
4. PHP comprueba la contraseña con `password_verify()`; no compara contraseñas en texto plano.
5. Se comprueba que el usuario, la asignación de rol y el rol estén activos, y que `tipo_rol` sea `Administrador`.
6. `SessionManager` regenera el identificador de sesión y guarda los datos mínimos de autenticación.
7. `DashboardController` y `AdminMiddleware` vuelven a validar el permiso contra la base de datos antes de mostrar el dashboard.
8. El cierre de sesión se realiza mediante POST y token CSRF.

## 6. Responsabilidad de cada carpeta

- `Models`: consultas y operaciones de acceso a datos.
- `Views`: HTML y presentación. No realizan consultas SQL.
- `Controllers`: reciben las peticiones, coordinan modelos y seleccionan vistas.
- `Core`: conexión PDO, sesión, seguridad CSRF y middleware.
- `config`: parámetros de conexión.
- `public`: único punto de entrada web y recursos públicos.
- `database`: scripts SQL para preparar la base de datos.

## 7. Sobre los dos SQL que se recibieron

La aplicación utiliza `SCRIPT_FINAL_CARNETIZACION.sql`, porque contiene `usuarios.contrasena_hash`, `roles.tipo_rol` y la tabla intermedia `usuario_roles`, que son las estructuras requeridas para autenticar y comprobar al administrador. `edugate_dbo.sql` corresponde a otra estructura de datos y no es el esquema que consulta este login.

## 8. Alcance del dashboard

El dashboard consulta directamente los indicadores que existen en el esquema: validaciones válidas de hoy, carnés activos, reportes pendientes y usuarios activos. La tabla muestra las últimas validaciones. Se utiliza el indicador “Usuarios activos” en lugar de “Personas dentro del campus”, porque la tabla `validaciones_carnet` del SQL recibido no registra el sentido de entrada/salida; con esos campos no se puede calcular de forma fiable cuántas personas siguen dentro de la sede.

Los demás módulos que aparecen en el dashboard HTML original no se activan en esta entrega. El alcance actual termina en login, control del rol Administrador, dashboard y logout.

## 9. Nota de seguridad

El hash BCRYPT y la cuenta demostrativa se incluyen solo para facilitar las pruebas locales. No publiques este proyecto con la contraseña de demostración. En producción configura credenciales de base de datos propias, HTTPS, una contraseña administrativa nueva y elimina o deshabilita los accesos de prueba.
