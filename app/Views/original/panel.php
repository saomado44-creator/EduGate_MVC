<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduGate - Panel de Administración</title>
    <link rel="stylesheet" href="<?= e(url('assets/original/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Barra Lateral (Sidebar) -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fa-solid fa-shield-halved"></i>
            <h2>EduGate <span>Admin</span></h2>
        </div>
        <ul class="nav-links" id="nav-links">
            <li class="active"><a href="#dashboard" data-vista="dashboard"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
            <li><a href="#presentes" data-vista="presentes"><i class="fa-solid fa-user-check"></i> Dentro de la sede</a></li>
            <li><a href="#usuarios" data-vista="usuarios"><i class="fa-solid fa-users"></i> Gestión de Usuarios</a></li>
            <li><a href="#carnes" data-vista="carnes"><i class="fa-solid fa-id-card"></i> Emisión de Carnés</a></li>
            <li><a href="#reportes" data-vista="reportes"><i class="fa-solid fa-triangle-exclamation"></i> Reportes de Pérdida <span class="nav-badge hidden" id="nav-badge-reportes">0</span></a></li>
            <li><a href="#activos" data-vista="activos"><i class="fa-solid fa-car-side"></i> Vehículos y Equipos</a></li>
            <li><a href="#sede" data-vista="sede"><i class="fa-solid fa-building-columns"></i> Sede y Programas</a></li>
            <li><a href="#auditoria" data-vista="auditoria"><i class="fa-solid fa-clipboard-list"></i> Auditoría</a></li>
            <li><a href="#configuracion" data-vista="configuracion"><i class="fa-solid fa-gear"></i> Configuración</a></li>
        </ul>
    </aside>

    <!-- Contenido Principal -->
    <main class="main-content">
        <!-- Barra Superior -->
        <header class="top-nav">
            <div class="search-bar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="buscador" placeholder="Buscar por documento o nombre..." aria-label="Buscar en la tabla actual">
            </div>
            <div class="admin-profile">
                <div class="admin-info">
                    <span class="admin-name" id="admin-nombre">Admin Sistema</span>
                    <span class="admin-role" id="admin-rol">Coordinador</span>
                </div>
                <img id="admin-foto" src="" alt="Perfil Admin" width="45" height="45">
                <button class="btn-salir" id="btn-salir" title="Cerrar sesión"><i class="fa-solid fa-right-from-bracket"></i></button>
            </div>
        </header>

        <div class="contenido">

            <!-- ======================= DASHBOARD ======================= -->
            <section class="vista active" id="vista-dashboard">
                <section class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-icon success"><i class="fa-solid fa-door-open"></i></div>
                        <div class="metric-data">
                            <h3>Accesos Hoy</h3>
                            <p id="m-accesos">0</p>
                        </div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon primary"><i class="fa-solid fa-id-badge"></i></div>
                        <div class="metric-data">
                            <h3>Carnés Activos</h3>
                            <p id="m-activos">0</p>
                        </div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon danger"><i class="fa-solid fa-ban"></i></div>
                        <div class="metric-data">
                            <h3>Reportes de Pérdida</h3>
                            <p id="m-reportes">0</p>
                        </div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon info"><i class="fa-solid fa-people-roof"></i></div>
                        <div class="metric-data">
                            <h3>En el campus ahora</h3>
                            <p id="m-presentes">0</p>
                            <small id="m-presentes-roles"></small>
                        </div>
                    </div>
                </section>

                <section class="data-section">
                    <div class="section-header">
                        <h3 id="titulo-accesos">Últimos Accesos</h3>
                        <button class="btn-export" id="btn-exportar"><i class="fa-solid fa-file-excel"></i> Exportar Excel</button>
                    </div>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                    <th>Programa / Rol</th>
                                    <th>Fecha y hora</th>
                                    <th>Movimiento</th>
                                    <th>Punto</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody id="access-table-body"></tbody>
                        </table>
                        <p class="vacio hidden" id="vacio-accesos">No hay accesos que coincidan con la búsqueda.</p>
                    </div>
                </section>
            </section>

<!-- ======================= DENTRO DE LA SEDE ======================= -->
<section class="vista" id="vista-presentes">
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon info"><i class="fa-solid fa-people-roof"></i></div>
            <div class="metric-data">
                <h3>Personas dentro ahora</h3>
                <p id="total-presentes-lista">0</p>
                <small id="sub-presentes-lista">Sincronizado con vigilancia</small>
            </div>
        </div>
    </div>

    <div class="data-section">
        <div class="section-header">
            <h3>Listado de personas dentro de la institución</h3>
            <button type="button" class="btn-ghost" id="btn-exportar-presentes"><i class="fa-solid fa-file-excel"></i> Generar reporte Excel</button>
        </div>
        <div class="table-container">
            <div class="tabla-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Documento</th>
                            <th>Nombre</th>
                            <th>Rol / Programa</th>
                            <th>Punto de entrada</th>
                            <th>Hora de entrada</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-presentes"></tbody>
                </table>
            </div>
            <p class="vacio hidden" id="vacio-presentes">No hay personas registradas dentro de la sede en este momento.</p>
        </div>
    </div>
</section>
            <!-- ======================= USUARIOS ======================= -->
            <section class="vista" id="vista-usuarios">
                <div class="section-header">
                    <h3>Gestión de Usuarios</h3>
                    <div class="acciones-header">
                        <a class="btn-ghost" id="btn-exportar-usuarios" href="<?= e(url('usuario.exportar')) ?>"><i class="fa-solid fa-file-excel"></i> Exportar Excel</a>
                        <button class="btn-ghost" id="btn-plantilla"><i class="fa-solid fa-download"></i> Plantilla Excel</button>
                        <button class="btn-ghost" id="btn-csv"><i class="fa-solid fa-file-arrow-up"></i> Carga masiva (Excel)</button>
                        <input type="file" id="input-csv" accept=".xlsx,.xls,.csv" hidden>
                        <button class="btn-export" id="btn-nuevo-usuario"><i class="fa-solid fa-user-plus"></i> Nuevo usuario</button>
                    </div>
                </div>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>Documento</th><th>Nombre</th><th>Rol</th><th>Programa / Área</th><th>Estado</th><th>Acciones</th></tr>
                            </thead>
                            <tbody id="tbody-usuarios"></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="vacio-usuarios">No hay usuarios que coincidan con la búsqueda.</p>
                </div>
            </section>

            <!-- ======================= CARNÉS ======================= -->
            <section class="vista" id="vista-carnes">
                <div class="section-header"><h3>Emisión de Carnés</h3></div>
                <p class="nota">El carné digital y su código QR fijo se emiten al crear el usuario, y el carné pasa a Activo cuando la persona ingresa por primera vez al portal. Desde aquí puedes ver cómo lo ve la persona y reemitir su código QR si se pierde o se usa de forma indebida.</p>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>Usuario</th><th>Estado</th><th>Vigencia</th><th>Activación</th><th>Acciones</th></tr>
                            </thead>
                            <tbody id="tbody-carnes"></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="vacio-carnes">No hay carnés que coincidan con la búsqueda.</p>
                </div>
            </section>

            <!-- ======================= REPORTES DE PÉRDIDA ======================= -->
            <section class="vista" id="vista-reportes">
                <div class="section-header"><h3>Reportes de Pérdida</h3></div>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>Fecha</th><th>Usuario</th><th>Descripción</th><th>Estado</th><th>Acciones</th></tr>
                            </thead>
                            <tbody id="tbody-reportes"></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="vacio-reportes">No hay reportes de pérdida.</p>
                </div>
            </section>

            <!-- ======================= VEHÍCULOS Y EQUIPOS ======================= -->
            <section class="vista" id="vista-activos">
                <div class="section-header">
                    <h3>Vehículos declarados</h3>
                    <button type="button" class="btn-ghost" id="btn-exportar-vehiculos"><i class="fa-solid fa-file-excel"></i> Exportar Excel</button>
                </div>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>Propietario</th><th>Documento</th><th>Tipo</th><th>Placa</th><th>Color</th><th>Registrado</th></tr>
                            </thead>
                            <tbody id="tbody-vehiculos"></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="vacio-vehiculos">No hay vehículos registrados.</p>
                </div>

                <div class="section-header espacio-arriba">
                    <h3>Dispositivos electrónicos declarados</h3>
                    <button type="button" class="btn-ghost" id="btn-exportar-dispositivos"><i class="fa-solid fa-file-excel"></i> Exportar Excel</button>
                </div>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>Propietario</th><th>Documento</th><th>Tipo</th><th>Marca y modelo</th><th>Serial</th><th>Registrado</th></tr>
                            </thead>
                            <tbody id="tbody-dispositivos"></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="vacio-dispositivos">No hay dispositivos registrados.</p>
                </div>
            </section>

            <!-- ======================= SEDE Y PROGRAMAS ======================= -->
            <section class="vista" id="vista-sede">
                <div class="section-header"><h3>Sede y Programas</h3></div>
                <div class="grid-sede">
                    <article class="panel-card">
                        <h4>Datos de la institución</h4>
                        <form id="form-sede" novalidate>
                            <label for="cfg-institucion">Nombre de la institución o centro</label>
                            <input type="text" id="cfg-institucion" maxlength="80">
                            <label for="cfg-sede">Sede</label>
                            <input type="text" id="cfg-sede" maxlength="60">
                            <small class="field-error" id="err-sede"></small>
                            <button type="submit" class="btn-export">Guardar datos</button>
                        </form>
                    </article>
                    <article class="panel-card">
                        <h4>Puntos de acceso (puertas)</h4>
                        <ul class="lista-editable" id="lista-puntos"></ul>
                        <form class="fila-agregar" id="form-punto" novalidate>
                            <input type="text" id="nuevo-punto" maxlength="60" placeholder="Ej: Entrada Parqueadero" aria-label="Nuevo punto de acceso">
                            <button type="submit" class="btn-export">Agregar</button>
                        </form>
                    </article>
                    <article class="panel-card">
                        <h4>Programas y áreas</h4>
                        <ul class="lista-editable" id="lista-programas"></ul>
                        <form class="fila-agregar" id="form-programa" novalidate>
                            <input type="text" id="nuevo-programa" maxlength="80" placeholder="Ej: Análisis y Desarrollo de Software" aria-label="Nuevo programa">
                            <button type="submit" class="btn-export">Agregar</button>
                        </form>
                    </article>
                </div>
            </section>


            <!-- ======================= AUDITORÍA ======================= -->
            <section class="vista" id="vista-auditoria">
                <div class="section-header"><h3>Registro de Auditoría</h3></div>
                <div class="table-container">
                    <div class="tabla-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>Fecha y hora</th><th>Responsable</th><th>Acción</th><th>Detalle</th></tr>
                            </thead>
                            <tbody id="tbody-auditoria"></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="vacio-auditoria">No hay registros que coincidan con la búsqueda.</p>
                </div>
            </section>

            <!-- ======================= CONFIGURACIÓN ======================= -->
            <section class="vista" id="vista-configuracion">
                <div class="section-header"><h3>Configuración</h3></div>
                <div class="grid-sede">
                    <article class="panel-card">
                        <h4>Seguridad</h4>
                        <form id="form-config" novalidate>
                            <label for="cfg-inactividad">Cierre de sesión de vigilancia por inactividad (minutos)</label>
                            <input type="number" id="cfg-inactividad" min="1" max="60">
                            <small class="field-error" id="err-config"></small>
                            <button type="submit" class="btn-export">Guardar configuración</button>
                        </form>
                    </article>
                    <article class="panel-card">
                        <h4>Datos de demostración</h4>
                        <p class="nota">Restablece usuarios, accesos, vehículos, dispositivos y reportes al estado inicial. Úsalo antes de presentar el proyecto.</p>
                        <button class="btn-peligro" id="btn-reiniciar"><i class="fa-solid fa-rotate-left"></i> Restablecer datos de demostración</button>
                    </article>
                </div>
            </section>
        </div>
    </main>

    <!-- ======================= MODAL: USUARIO ======================= -->
    <div id="modal-usuario" class="modal" role="dialog" aria-modal="true" aria-labelledby="titulo-usuario">
        <div class="modal-content">
            <button type="button" class="close-btn" data-cerrar="modal-usuario" aria-label="Cerrar">&times;</button>
            <h3 id="titulo-usuario">Nuevo usuario</h3>
            <form id="form-usuario" novalidate>
                <input type="hidden" id="usr-id">
                <div class="grid-2 grid-doc">
                    <div class="campo">
                        <label for="usr-tipoDoc">Tipo</label>
                        <select id="usr-tipoDoc"><option>CC</option><option>TI</option><option>CE</option><option>PPT</option></select>
                    </div>
                    <div class="campo">
                        <label for="usr-documento">Número de documento</label>
                        <input type="text" id="usr-documento" inputmode="numeric" pattern="[0-9]*" maxlength="12" placeholder="Solo números" autocomplete="off">
                        <small class="field-error" id="err-usr-documento"></small>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="campo">
                        <label for="usr-nombres">Nombres</label>
                        <input type="text" id="usr-nombres" autocomplete="off">
                        <small class="field-error" id="err-usr-nombres"></small>
                    </div>
                    <div class="campo">
                        <label for="usr-apellidos">Apellidos</label>
                        <input type="text" id="usr-apellidos" autocomplete="off">
                        <small class="field-error" id="err-usr-apellidos"></small>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="campo">
                        <label for="usr-rol">Rol</label>
                        <select id="usr-rol"><option>Estudiante</option><option>Docente</option><option>Administrativo</option></select>
                    </div>
                    <div class="campo">
                        <label for="usr-programa">Programa, área o dependencia</label>
                        <input type="text" id="usr-programa" list="usr-lista-programas" autocomplete="off">
                        <datalist id="usr-lista-programas"></datalist>
                        <small class="field-error" id="err-usr-programa"></small>
                    </div>
                </div>
                <div class="campo">
                    <label for="usr-correo">Correo institucional</label>
                    <input type="email" id="usr-correo" autocomplete="off" placeholder="nombre@institucion.edu.co">
                    <small class="field-error" id="err-usr-correo"></small>
                </div>
                <p class="nota" id="usr-nota-pass">Se generará una contraseña temporal que verás al guardar. El carné quedará Inactivo hasta que la persona ingrese al portal por primera vez.</p>
                <div class="modal-actions">
                    <button type="button" class="btn-ghost" data-cerrar="modal-usuario">Cancelar</button>
                    <button type="submit" class="btn-export" id="usr-guardar">Crear usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================= MODAL: NUEVO USUARIO (CREATE -> PHP / MySQL) ======================= -->
    <style>
        #modal-nuevo-usuario { position: fixed; inset: 0; z-index: 1100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(7, 45, 75, 0.55); }
        #modal-nuevo-usuario.nu-open { display: flex; }
        #modal-nuevo-usuario .nu-hidden { display: none !important; }

        #modal-nuevo-usuario .nu-card { position: relative; box-sizing: border-box; width: 100%; max-width: 760px; max-height: 90vh; overflow-y: auto; padding: 24px 24px 0; background: #fff; color: #1e293b; border-radius: 16px; box-shadow: 0 20px 50px rgba(7, 45, 75, 0.25); }
        #modal-nuevo-usuario h3 { margin: 0 36px 4px 0; color: #072d4b; font-size: 1.25rem; }
        #modal-nuevo-usuario .nu-sub { margin: 0; font-size: 0.82rem; color: #64748b; }
        #modal-nuevo-usuario .nu-close { position: absolute; top: 12px; right: 14px; width: 32px; height: 32px; border: 0; background: transparent; color: #64748b; font-size: 1.6rem; line-height: 1; cursor: pointer; border-radius: 8px; }
        #modal-nuevo-usuario .nu-close:hover { background: #f1f5f9; color: #072d4b; }

        #modal-nuevo-usuario .nu-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px; margin-top: 16px; }
        #modal-nuevo-usuario .nu-full { grid-column: 1 / -1; }
        #modal-nuevo-usuario .nu-field { min-width: 0; }
        #modal-nuevo-usuario label { display: block; margin-bottom: 5px; font-size: 0.84rem; font-weight: 600; color: #072d4b; }
        #modal-nuevo-usuario .nu-req { color: #b91c1c; }
        #modal-nuevo-usuario input[type="text"],
        #modal-nuevo-usuario input[type="email"],
        #modal-nuevo-usuario input[type="tel"],
        #modal-nuevo-usuario input[type="date"],
        #modal-nuevo-usuario input[type="file"],
        #modal-nuevo-usuario select { width: 100%; box-sizing: border-box; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #1e293b; font: inherit; font-size: 0.92rem; }
        #modal-nuevo-usuario input:focus,
        #modal-nuevo-usuario select:focus { outline: 2px solid #1e56b3; outline-offset: 1px; border-color: #1e56b3; }
        #modal-nuevo-usuario .nu-invalid { border-color: #dc2626 !important; }
        #modal-nuevo-usuario .nu-error { display: block; margin-top: 4px; font-size: 0.78rem; color: #b91c1c; }
        #modal-nuevo-usuario .nu-error:empty { display: none; }
        #modal-nuevo-usuario .nu-hint { display: block; margin-top: 4px; font-size: 0.76rem; color: #64748b; }
        #modal-nuevo-usuario .nu-alerta { margin-top: 14px; padding: 10px 12px; border-radius: 8px; background: #fee2e2; color: #991b1b; font-size: 0.86rem; }
        #modal-nuevo-usuario .nu-nota { margin: 16px 0 0; font-size: 0.82rem; color: #64748b; }

        #modal-nuevo-usuario .nu-actions { position: sticky; bottom: 0; display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin-top: 18px; padding: 14px 0 18px; background: #fff; border-top: 1px solid #e2e8f0; }

        #modal-nuevo-usuario .nu-ok-title { margin: 18px 0 4px; color: #166534; font-size: 1.05rem; }
        #modal-nuevo-usuario .nu-pass { margin: 6px 0 0; padding: 16px; text-align: center; font-family: ui-monospace, Consolas, monospace; font-size: 1.7rem; font-weight: 700; letter-spacing: 3px; color: #072d4b; background: #f1f5f9; border: 2px dashed #cbd5e1; border-radius: 12px; user-select: all; }

        @media (max-width: 640px) {
            #modal-nuevo-usuario .nu-grid { grid-template-columns: 1fr; }
            #modal-nuevo-usuario .nu-card { padding: 20px 16px 0; }
        }
    </style>

    <div id="modal-nuevo-usuario" role="dialog" aria-modal="true" aria-labelledby="nu-titulo" aria-hidden="true"
         data-url-catalogos="<?= e(url('usuario.catalogos')) ?>"
         data-url-crear="<?= e(url('usuario.crear')) ?>">
        <div class="nu-card">
            <button type="button" class="nu-close" data-nu-cerrar aria-label="Cerrar">&times;</button>
            <h3 id="nu-titulo">Nuevo usuario</h3>

            <form id="form-nuevo-usuario" novalidate enctype="multipart/form-data" autocomplete="off">
                <p class="nu-sub">Los campos con <span class="nu-req">*</span> son obligatorios.</p>

                <div class="nu-grid">
                    <div class="nu-field">
                        <label for="nu-tipo_documento">Tipo de documento <span class="nu-req">*</span></label>
                        <select id="nu-tipo_documento" name="tipo_documento" required>
                            <option value="CC">CC</option>
                            <option value="TI">TI</option>
                            <option value="CE">CE</option>
                            <option value="PAS">PAS</option>
                        </select>
                        <small class="nu-error" data-error-for="tipo_documento"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-numero_documento">Número de documento <span class="nu-req">*</span></label>
                        <input type="text" id="nu-numero_documento" name="numero_documento" inputmode="numeric" pattern="[0-9]*" maxlength="20" placeholder="Solo números" required>
                        <small class="nu-error" data-error-for="numero_documento"></small>
                    </div>

                    <div class="nu-field">
                        <label for="nu-nombres">Nombres <span class="nu-req">*</span></label>
                        <input type="text" id="nu-nombres" name="nombres" maxlength="80" required>
                        <small class="nu-error" data-error-for="nombres"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-apellidos">Apellidos <span class="nu-req">*</span></label>
                        <input type="text" id="nu-apellidos" name="apellidos" maxlength="80" required>
                        <small class="nu-error" data-error-for="apellidos"></small>
                    </div>

                    <div class="nu-field">
                        <label for="nu-codigo_institucional">Código institucional <span class="nu-req">*</span></label>
                        <input type="text" id="nu-codigo_institucional" name="codigo_institucional" maxlength="20" placeholder="Ej: APR-2442" required>
                        <small class="nu-hint">APR- aprendiz · INS- docente · ADM- administrativo</small>
                        <small class="nu-error" data-error-for="codigo_institucional"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-fecha_ingreso">Fecha de ingreso <span class="nu-req">*</span></label>
                        <input type="date" id="nu-fecha_ingreso" name="fecha_ingreso" required>
                        <small class="nu-error" data-error-for="fecha_ingreso"></small>
                    </div>

                    <div class="nu-field">
                        <label for="nu-correo_institucional">Correo institucional <span class="nu-req">*</span></label>
                        <input type="email" id="nu-correo_institucional" name="correo_institucional" maxlength="120" placeholder="nombre@institucion.edu.co" required>
                        <small class="nu-error" data-error-for="correo_institucional"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-correo_personal">Correo personal</label>
                        <input type="email" id="nu-correo_personal" name="correo_personal" maxlength="300">
                        <small class="nu-error" data-error-for="correo_personal"></small>
                    </div>

                    <div class="nu-field">
                        <label for="nu-telefono">Teléfono</label>
                        <input type="tel" id="nu-telefono" name="telefono" maxlength="20" inputmode="tel">
                        <small class="nu-error" data-error-for="telefono"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-fecha_nacimiento">Fecha de nacimiento <span class="nu-req">*</span></label>
                        <input type="date" id="nu-fecha_nacimiento" name="fecha_nacimiento" required>
                        <small class="nu-error" data-error-for="fecha_nacimiento"></small>
                    </div>

                    <div class="nu-field nu-full">
                        <label for="nu-direccion">Dirección</label>
                        <input type="text" id="nu-direccion" name="direccion" maxlength="150">
                        <small class="nu-error" data-error-for="direccion"></small>
                    </div>

                    <div class="nu-field">
                        <label for="nu-id_rol">Rol <span class="nu-req">*</span></label>
                        <select id="nu-id_rol" name="id_rol" required><option value="">Cargando…</option></select>
                        <small class="nu-error" data-error-for="id_rol"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-id_sede">Sede <span class="nu-req">*</span></label>
                        <select id="nu-id_sede" name="id_sede" required><option value="">Cargando…</option></select>
                        <small class="nu-error" data-error-for="id_sede"></small>
                    </div>

                    <div class="nu-field">
                        <label for="nu-id_programa">Programa</label>
                        <select id="nu-id_programa" name="id_programa"><option value="">Cargando…</option></select>
                        <small class="nu-error" data-error-for="id_programa"></small>
                    </div>
                    <div class="nu-field">
                        <label for="nu-id_jornada">Jornada</label>
                        <select id="nu-id_jornada" name="id_jornada"><option value="">Cargando…</option></select>
                        <small class="nu-error" data-error-for="id_jornada"></small>
                    </div>

                    <div class="nu-field nu-full">
                        <label for="nu-foto_url">Foto del carné</label>
                        <input type="file" id="nu-foto_url" name="foto_url" accept="image/jpeg,image/png,image/webp">
                        <small class="nu-hint">JPG, PNG o WEBP · máximo 2 MB</small>
                        <small class="nu-error" data-error-for="foto_url"></small>
                    </div>
                </div>

                <div id="nu-alerta" class="nu-alerta nu-hidden" role="alert"></div>
                <p class="nu-nota">Se generará una contraseña temporal de 8 caracteres que verás al guardar. El usuario se crea Inactivo.</p>

                <div class="nu-actions">
                    <button type="button" class="btn-ghost" data-nu-cerrar>Cancelar</button>
                    <button type="submit" class="btn-export" id="nu-guardar">Crear usuario</button>
                </div>
            </form>

            <div id="nu-resultado" class="nu-hidden" aria-live="polite">
                <h4 class="nu-ok-title">Usuario creado correctamente</h4>
                <p class="nu-sub" id="nu-res-detalle"></p>
                <label style="margin-top:16px">Contraseña temporal</label>
                <div id="nu-pass" class="nu-pass"></div>
                <small class="nu-hint">Cópiala ahora: en la base de datos solo se guarda cifrada y no se volverá a mostrar. El usuario queda Inactivo hasta que se active.</small>
                <div class="nu-actions">
                    <button type="button" class="btn-ghost" id="nu-copiar">Copiar contraseña</button>
                    <button type="button" class="btn-ghost" id="nu-otro">Crear otro usuario</button>
                    <button type="button" class="btn-export" data-nu-cerrar>Listo</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        var modal = document.getElementById('modal-nuevo-usuario');
        var form = document.getElementById('form-nuevo-usuario');
        if (!modal || !form) { return; }

        var resultado = document.getElementById('nu-resultado');
        var alerta = document.getElementById('nu-alerta');
        var btnGuardar = document.getElementById('nu-guardar');
        var passBox = document.getElementById('nu-pass');
        var titulo = document.getElementById('nu-titulo');
        var URL_CATALOGOS = modal.getAttribute('data-url-catalogos');
        var URL_CREAR = modal.getAttribute('data-url-crear');
        var FOTO_MAX = 2 * 1024 * 1024;
        var FOTO_TIPOS = ['image/jpeg', 'image/png', 'image/webp'];
        var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        var OBLIGATORIOS = ['tipo_documento', 'numero_documento', 'codigo_institucional', 'nombres', 'apellidos',
            'correo_institucional', 'fecha_nacimiento', 'fecha_ingreso', 'id_rol', 'id_sede'];

        var csrf = '';
        var abierto = false;
        var overflowPrevio = '';
        var botonOrigen = null;

        function campo(nombre) { return form.elements[nombre]; }

        function hoy() {
            var d = new Date();
            var mes = ('0' + (d.getMonth() + 1)).slice(-2);
            var dia = ('0' + d.getDate()).slice(-2);
            return d.getFullYear() + '-' + mes + '-' + dia;
        }

        function setError(nombre, mensaje) {
            var caja = modal.querySelector('[data-error-for="' + nombre + '"]');
            var input = campo(nombre);
            if (caja) { caja.textContent = mensaje || ''; }
            if (input) {
                input.classList.toggle('nu-invalid', !!mensaje);
                input.setAttribute('aria-invalid', mensaje ? 'true' : 'false');
            }
        }

        function mostrarAlerta(mensaje) {
            alerta.textContent = mensaje;
            alerta.classList.remove('nu-hidden');
        }

        function ocultarAlerta() {
            alerta.textContent = '';
            alerta.classList.add('nu-hidden');
        }

        function limpiarErrores() {
            Array.prototype.forEach.call(modal.querySelectorAll('[data-error-for]'), function (caja) {
                setError(caja.getAttribute('data-error-for'), '');
            });
            ocultarAlerta();
        }

        function enfocarPrimerError() {
            var primero = modal.querySelector('.nu-invalid');
            if (primero) { primero.focus(); }
        }

        function llenarSelect(select, filas, claveId, etiqueta, placeholder) {
            while (select.firstChild) { select.removeChild(select.firstChild); }
            select.appendChild(new Option(placeholder, ''));
            (filas || []).forEach(function (fila) {
                select.appendChild(new Option(etiqueta(fila), String(fila[claveId])));
            });
        }

        function cargarCatalogos() {
            btnGuardar.disabled = true;

            return fetch(URL_CATALOGOS, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) {
                    return r.json().catch(function () { return null; });
                })
                .then(function (d) {
                    if (!d || !d.ok) {
                        throw new Error((d && d.message) || 'No se pudieron cargar sedes, programas, jornadas y roles.');
                    }
                    csrf = d.csrf;
                    llenarSelect(campo('id_rol'), d.roles, 'id_rol', function (x) { return x.tipo_rol; }, 'Selecciona un rol…');
                    llenarSelect(campo('id_sede'), d.sedes, 'id_sede', function (x) { return x.nombre + ' (' + x.codigo + ')'; }, 'Selecciona una sede…');
                    llenarSelect(campo('id_programa'), d.programas, 'id_programa', function (x) { return x.nombre; }, 'Sin programa (administrativos)');
                    llenarSelect(campo('id_jornada'), d.jornadas, 'id_jornada', function (x) { return x.nombre; }, 'Sin jornada (administrativos)');
                    btnGuardar.disabled = false;
                })
                .catch(function (err) {
                    mostrarAlerta((err && err.message) || 'No se pudo cargar el formulario. Cierra y vuelve a abrirlo.');
                });
        }

        function abrir() {
            form.reset();
            limpiarErrores();
            titulo.textContent = 'Nuevo usuario';
            form.classList.remove('nu-hidden');
            resultado.classList.add('nu-hidden');
            passBox.textContent = '';
            campo('fecha_ingreso').value = hoy();
            campo('fecha_nacimiento').max = hoy();

            overflowPrevio = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            modal.classList.add('nu-open');
            modal.setAttribute('aria-hidden', 'false');
            modal.querySelector('.nu-card').scrollTop = 0;
            abierto = true;

            cargarCatalogos().then(function () { campo('tipo_documento').focus(); });
        }

        function cerrar() {
            modal.classList.remove('nu-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = overflowPrevio;
            passBox.textContent = '';
            abierto = false;
            if (botonOrigen && botonOrigen.focus) { botonOrigen.focus(); }
        }

        function validar() {
            limpiarErrores();

            OBLIGATORIOS.forEach(function (nombre) {
                if (campo(nombre).value.trim() === '') { setError(nombre, 'Este campo es obligatorio.'); }
            });

            var doc = campo('numero_documento').value;
            if (doc !== '' && !/^\d{1,20}$/.test(doc)) { setError('numero_documento', 'Solo números, máximo 20 dígitos.'); }

            ['correo_institucional', 'correo_personal'].forEach(function (nombre) {
                var v = campo(nombre).value.trim();
                if (v !== '' && !EMAIL.test(v)) { setError(nombre, 'Ingresa un correo válido.'); }
            });

            var tel = campo('telefono').value.trim();
            if (tel !== '' && !/^[0-9+()\-\s]{7,20}$/.test(tel)) {
                setError('telefono', 'Usa entre 7 y 20 caracteres: números, espacios, +, - o paréntesis.');
            }

            var nacimiento = campo('fecha_nacimiento').value;
            if (nacimiento !== '' && nacimiento > hoy()) { setError('fecha_nacimiento', 'La fecha no puede ser futura.'); }

            var foto = campo('foto_url').files[0];
            if (foto) {
                if (FOTO_TIPOS.indexOf(foto.type) === -1) {
                    setError('foto_url', 'Formato no permitido. Usa una imagen JPG, PNG o WEBP.');
                } else if (foto.size > FOTO_MAX) {
                    setError('foto_url', 'La imagen no puede superar 2 MB.');
                }
            }

            if (modal.querySelector('.nu-invalid')) {
                enfocarPrimerError();
                return false;
            }
            return true;
        }

        function mostrarResultado(d) {
            var u = d.usuario || {};
            document.getElementById('nu-res-detalle').textContent =
                (u.nombre || '') + ' · ' + (u.tipo_documento || '') + ' ' + (u.numero_documento || '');
            passBox.textContent = d.password_temporal || '';
            titulo.textContent = 'Usuario creado';
            form.classList.add('nu-hidden');
            resultado.classList.remove('nu-hidden');
            modal.querySelector('.nu-card').scrollTop = 0;
        }

        function copiar(texto) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(texto);
            }
            return new Promise(function (resolve, reject) {
                var ta = document.createElement('textarea');
                ta.value = texto;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                var ok = false;
                try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                document.body.removeChild(ta);
                if (ok) { resolve(); } else { reject(new Error('copy')); }
            });
        }

        campo('numero_documento').addEventListener('input', function () {
            this.value = this.value.replace(/\D+/g, '');
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!validar()) { return; }

            var datos = new FormData(form);
            datos.append('_csrf', csrf);

            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Creando…';

            fetch(URL_CREAR, {
                method: 'POST',
                body: datos,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (r) {
                    return r.json().catch(function () { return null; }).then(function (d) {
                        return { status: r.status, data: d };
                    });
                })
                .then(function (res) {
                    var d = res.data;

                    if (res.status === 201 && d && d.ok) {
                        mostrarResultado(d);
                        return;
                    }

                    if (d && d.errors) {
                        Object.keys(d.errors).forEach(function (nombre) { setError(nombre, d.errors[nombre]); });
                        enfocarPrimerError();
                    }
                    mostrarAlerta((d && d.message) || 'No se pudo crear el usuario (código ' + res.status + ').');
                })
                .catch(function () {
                    mostrarAlerta('No hay conexión con el servidor. Revisa que Apache y MySQL estén activos.');
                })
                .then(function () {
                    btnGuardar.disabled = false;
                    btnGuardar.textContent = 'Crear usuario';
                });
        });

        document.getElementById('nu-copiar').addEventListener('click', function () {
            var boton = this;
            copiar(passBox.textContent).then(function () {
                boton.textContent = 'Copiada';
            }, function () {
                boton.textContent = 'Selecciónala y copia con Ctrl+C';
            }).then(function () {
                setTimeout(function () { boton.textContent = 'Copiar contraseña'; }, 2500);
            });
        });

        document.getElementById('nu-otro').addEventListener('click', abrir);

        modal.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('[data-nu-cerrar]')) { cerrar(); }
        });

        document.addEventListener('keydown', function (e) {
            if (abierto && e.key === 'Escape') { cerrar(); }
        });

        document.addEventListener('click', function (e) {
            var boton = e.target.closest ? e.target.closest('#btn-nuevo-usuario') : null;
            if (!boton) { return; }
            e.preventDefault();
            e.stopImmediatePropagation();
            botonOrigen = boton;
            abrir();
        }, true);
    })();
    </script>

    <!-- ======================= MODAL: VISTA PREVIA DEL CARNÉ ======================= -->
    <div id="modal-carnet" class="modal" role="dialog" aria-modal="true" aria-labelledby="titulo-carnet">
        <div class="modal-content modal-content--carnet">
            <button type="button" class="close-btn" data-cerrar="modal-carnet" aria-label="Cerrar">&times;</button>
            <h3 id="titulo-carnet" class="sr-only">Vista previa del carné</h3>
            <div id="carnet-preview"></div>
        </div>
    </div>

    <!-- ======================= MODAL: INFORMACIÓN ======================= -->
    <div id="modal-info" class="modal" role="dialog" aria-modal="true" aria-labelledby="info-titulo">
        <div class="modal-content">
            <button type="button" class="close-btn" data-cerrar="modal-info" aria-label="Cerrar">&times;</button>
            <h3 id="info-titulo"></h3>
            <div id="info-cuerpo" class="info-cuerpo"></div>
            <div class="modal-actions"><button type="button" class="btn-export" data-cerrar="modal-info">Entendido</button></div>
        </div>
    </div>

    <!-- ======================= MODAL: CONFIRMAR ======================= -->
    <div id="modal-confirmar" class="modal" role="alertdialog" aria-modal="true" aria-labelledby="confirmar-titulo">
        <div class="modal-content modal-content--chica">
            <h3 id="confirmar-titulo">¿Confirmar?</h3>
            <p id="confirmar-mensaje" class="nota"></p>
            <div class="modal-actions">
                <button type="button" class="btn-ghost" id="confirmar-no">Cancelar</button>
                <button type="button" class="btn-peligro" id="confirmar-si">Confirmar</button>
            </div>
        </div>
    </div>

    <script>window.EDUGATE_PHP = <?= $puenteJson ?>;</script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="<?= e(url('assets/original/js/qrcode.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/edugate-store.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/puente-sesion.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/dashboard.js')) ?>"></script>
</body>
</html>