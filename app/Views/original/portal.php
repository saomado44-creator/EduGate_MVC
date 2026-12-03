<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduGate - Portal de Usuarios</title>
    <link rel="stylesheet" href="<?= e(url('assets/original/css/style.css')) ?>">
    <!-- Iconos de FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div id="aviso-almacenamiento" class="aviso-global hidden" role="alert">
        Tu navegador tiene bloqueado el almacenamiento local, por eso EduGate no puede guardar datos. Abre la página en una ventana normal (no privada) de Chrome o Edge.
    </div>

    <!--  INICIO DE SESIÓN  -->
    <section id="login-view" class="view auth-view active">
        <aside class="auth-brand">
            <div class="brand-mark"><i class="fa-solid fa-shield-halved"></i><span>EduGate</span></div>
            <h2>Tu carné institucional, siempre en el bolsillo.</h2>
            <ul>
                <li><i class="fa-solid fa-qrcode"></i> Código QR personal y fijo, siempre disponible en tu carné</li>
                <li><i class="fa-solid fa-motorcycle"></i> Registro de tus vehículos y equipos electrónicos</li>
                <li><i class="fa-solid fa-gauge-high"></i> Validación en la portería en menos de 1,5 segundos</li>
            </ul>
        </aside>

        <div class="auth-panel">
            <div class="auth-card">
                <div class="login-logo">
                    <i class="fa-solid fa-shield-halved"></i>
                    <h1>EduGate</h1>
                </div>
                <h2 class="auth-title">Ingresar al portal</h2>

                <form id="login-form" novalidate>
                    <div class="input-group">
                        <label for="username">Número de documento</label>
                        <input type="text" id="username" inputmode="numeric" pattern="[0-9]*" maxlength="12" autocomplete="username" placeholder="Solo números, sin puntos ni espacios" required>
                        <small class="field-error" id="err-username" aria-live="polite"></small>
                    </div>
                    <div class="input-group">
                        <label for="password">Contraseña</label>
                        <div class="password-field">
                            <input type="password" id="password" autocomplete="current-password" placeholder="••••••••" required>
                            <button type="button" class="toggle-pass" data-target="password" aria-label="Mostrar u ocultar contraseña"><i class="fa-solid fa-eye"></i></button>
                        </div>
                        <ul class="pass-rules hidden" id="login-reglas"></ul>
                        <small class="field-error" id="err-password" aria-live="polite"></small>
                    </div>
                    <div id="login-error" class="form-alert hidden" role="alert"></div>
                    <button type="submit" class="btn-primary" id="btn-login">Ingresar al portal</button>
                    <div class="auth-links">
                        <a href="#" id="link-recuperar">¿Olvidaste tu contraseña?</a>
                        <a href="#" id="link-registro">Crear una cuenta</a>
                    </div>
                </form>

                <details class="demo-box">
                    <summary>Cuentas de demostración</summary>
                    <p>Contraseña de todas: <strong>Edu#2026</strong>. Toca una para llenar el formulario.</p>
                    <div class="demo-lista">
                        <button type="button" class="demo-chip" data-doc="1002345678"><strong>Estudiante</strong><span>1002345678</span></button>
                        <button type="button" class="demo-chip" data-doc="79888777"><strong>Docente</strong><span>79888777</span></button>
                        <button type="button" class="demo-chip" data-doc="1000000002"><strong>Vigilancia</strong><span>1000000002</span></button>
                        <button type="button" class="demo-chip" data-doc="1000000001"><strong>Administrador</strong><span>1000000001</span></button>
                    </div>
                </details>
            </div>
        </div>
    </section>

    <!-- REGISTRO -->
    <section id="registro-view" class="view auth-view">
        <aside class="auth-brand">
            <div class="brand-mark"><i class="fa-solid fa-shield-halved"></i><span>EduGate</span></div>
            <h2>Crea tu cuenta y obtén tu carné digital.</h2>
            <ul>
                <li><i class="fa-solid fa-id-card"></i> Tu carné con foto, rol y programa</li>
                <li><i class="fa-solid fa-qrcode"></i> Código QR fijo asociado a tu identificador único</li>
                <li><i class="fa-solid fa-laptop"></i> Declara tus equipos para ingresar con tranquilidad</li>
            </ul>
        </aside>

        <div class="auth-panel">
            <div class="auth-card auth-card--ancha">
                <h2 class="auth-title">Crear cuenta</h2>
                <form id="registro-form" novalidate>
                    <div class="grid-2 grid-doc">
                        <div class="input-group">
                            <label for="reg-tipoDoc">Tipo</label>
                            <select id="reg-tipoDoc">
                                <option value="CC">CC</option>
                                <option value="TI">TI</option>
                                <option value="CE">CE</option>
                                <option value="PPT">PPT</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="reg-documento">Número de documento</label>
                            <input type="text" id="reg-documento" inputmode="numeric" pattern="[0-9]*" maxlength="12" placeholder="Solo números" autocomplete="off">
                            <small class="field-error" id="err-reg-documento"></small>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="input-group">
                            <label for="reg-nombres">Nombres</label>
                            <input type="text" id="reg-nombres" autocomplete="given-name">
                            <small class="field-error" id="err-reg-nombres"></small>
                        </div>
                        <div class="input-group">
                            <label for="reg-apellidos">Apellidos</label>
                            <input type="text" id="reg-apellidos" autocomplete="family-name">
                            <small class="field-error" id="err-reg-apellidos"></small>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="input-group">
                            <label for="reg-rol">Soy</label>
                            <select id="reg-rol">
                                <option value="Estudiante">Estudiante</option>
                                <option value="Docente">Docente</option>
                                <option value="Administrativo">Administrativo</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label for="reg-programa" id="lbl-programa">Programa y ficha</label>
                            <input type="text" id="reg-programa" list="lista-programas" placeholder="Ej: Tecnólogo en ADSO - Ficha 3478075">
                            <datalist id="lista-programas"></datalist>
                            <small class="field-error" id="err-reg-programa"></small>
                        </div>
                    </div>
                    <div class="input-group">
                        <label for="reg-correo">Correo institucional</label>
                        <input type="email" id="reg-correo" autocomplete="email" placeholder="nombre@institucion.edu.co">
                        <small class="field-error" id="err-reg-correo"></small>
                    </div>
                    <div class="input-group">
                        <label for="reg-foto">Foto (opcional)</label>
                        <div class="foto-registro">
                            <img id="reg-foto-preview" alt="Vista previa de la foto" width="56" height="56">
                            <input type="file" id="reg-foto" accept="image/*">
                        </div>
                        <small class="field-error" id="err-reg-foto"></small>
                    </div>
                    <div class="grid-2">
                        <div class="input-group">
                            <label for="reg-password">Contraseña</label>
                            <div class="password-field">
                                <input type="password" id="reg-password" autocomplete="new-password">
                                <button type="button" class="toggle-pass" data-target="reg-password" aria-label="Mostrar u ocultar contraseña"><i class="fa-solid fa-eye"></i></button>
                            </div>
                            <small class="field-error" id="err-reg-password"></small>
                        </div>
                        <div class="input-group">
                            <label for="reg-password2">Repite la contraseña</label>
                            <div class="password-field">
                                <input type="password" id="reg-password2" autocomplete="new-password">
                                <button type="button" class="toggle-pass" data-target="reg-password2" aria-label="Mostrar u ocultar contraseña"><i class="fa-solid fa-eye"></i></button>
                            </div>
                            <small class="field-error" id="err-reg-password2"></small>
                        </div>
                    </div>
                    <ul class="pass-rules" id="reg-reglas"></ul>
                    <div id="registro-error" class="form-alert hidden" role="alert"></div>
                    <button type="submit" class="btn-primary" id="btn-registro">Crear cuenta e ingresar</button>
                    <div class="auth-links">
                        <a href="#" id="link-volver-login"><i class="fa-solid fa-arrow-left"></i> Ya tengo cuenta</a>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!--  PORTAL DEL USUARIO  -->
    <section id="portal-view" class="view">
        <header class="topbar">
            <div class="topbar-inner">
                <div class="topbar-brand"><i class="fa-solid fa-shield-halved"></i><h2>EduGate</h2></div>
                <div class="topbar-acciones">
                    <button class="icon-btn" id="btn-notificaciones" aria-label="Notificaciones">
                        <i class="fa-solid fa-bell"></i>
                        <span class="badge" id="badge-notif">1</span>
                    </button>
                    <div class="topbar-usuario">
                        <img id="topbar-foto" alt="" width="34" height="34">
                        <span id="topbar-nombre"></span>
                    </div>
                    <button class="btn-salir" id="btn-salir"><i class="fa-solid fa-right-from-bracket"></i> <span>Salir</span></button>
                </div>
            </div>
            <nav class="tabs" role="tablist" aria-label="Secciones del portal">
                <button class="tab active" role="tab" data-panel="panel-carnet" aria-selected="true"><i class="fa-solid fa-id-card"></i> Mi carné</button>
                <button class="tab" role="tab" data-panel="panel-qr" aria-selected="false"><i class="fa-solid fa-qrcode"></i> Código QR</button>
                <button class="tab" role="tab" data-panel="panel-equipos" aria-selected="false"><i class="fa-solid fa-laptop"></i> Mis equipos y vehículos</button>
                <button class="tab" role="tab" data-panel="panel-historial" aria-selected="false"><i class="fa-solid fa-clock-rotate-left"></i> Historial</button>
            </nav>
        </header>

        <!-- Panel de notificaciones (oculto por defecto) -->
        <div id="notifications-panel" class="hidden"></div>

        <main class="portal-main">

            <!-- ---------- MI CARNÉ ---------- -->
            <section id="panel-carnet" class="panel active" role="tabpanel">
                <div class="carnet-layout">
                    <article class="carnet-card" id="carnet">
                        <div class="carnet-estado" id="carnet-estado"></div>
                        <div class="carnet-header">
                            <h3 id="carnet-institucion"></h3>
                            <span class="tag-rol" id="carnet-rol"></span>
                        </div>
                        <div class="carnet-body">
                            <div class="profile-section">
                                <div class="foto-wrap">
                                    <img id="carnet-foto" alt="Foto de perfil" class="profile-pic">
                                    <button type="button" class="foto-edit" id="btn-foto" aria-label="Cambiar foto"><i class="fa-solid fa-camera"></i></button>
                                    <input type="file" id="input-foto" accept="image/*" hidden>
                                </div>
                                <div class="user-info">
                                    <h2 id="carnet-nombre"></h2>
                                    <p class="document" id="carnet-doc"></p>
                                    <p class="program" id="carnet-programa"></p>
                                    <p class="program" id="carnet-correo"></p>
                                </div>
                            </div>
                            <div class="qr-section">
                                <div id="carnet-qr" class="qr-box" role="img" aria-label="Código QR de acceso"></div>
                                <p class="qr-instruction" id="carnet-qr-texto">Presenta este código en el torniquete</p>
                            </div>
                        </div>
                        <div class="carnet-footer">
                            <div class="status-indicator">
                                <div class="status-dot" id="carnet-dot"></div>
                                <span>Estado: <strong id="carnet-estado-texto"></strong></span>
                            </div>
                            <span class="expiration" id="carnet-vigencia"></span>
                        </div>
                    </article>

                    <div class="carnet-lateral">
                        <div class="action-buttons">
                            <button class="btn-secondary" id="btn-ir-qr"><i class="fa-solid fa-expand"></i> Ver código QR ampliado</button>
                            <button class="btn-danger" id="btn-reportar"><i class="fa-solid fa-triangle-exclamation"></i> Reportar pérdida</button>
                        </div>
                        <div class="resumen-card">
                            <h4>Lo que declaraste</h4>
                            <div class="resumen-fila"><i class="fa-solid fa-motorcycle"></i><span id="resumen-vehiculos"></span></div>
                            <div class="resumen-fila"><i class="fa-solid fa-laptop"></i><span id="resumen-dispositivos"></span></div>
                            <div class="resumen-fila"><i class="fa-solid fa-door-open"></i><span id="resumen-acceso"></span></div>
                            <button class="btn-link" id="btn-ir-equipos">Administrar equipos y vehículos</button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ---------- CÓDIGO QR ---------- -->
            <section id="panel-qr" class="panel" role="tabpanel">
                <div class="qr-panel">
                    <h2>Mi código QR</h2>
                    <p class="sub">Es tu código personal y fijo. Acércalo al lector del torniquete para ingresar o salir.</p>
                    <div id="qr-grande" class="qr-box qr-box--grande" role="img" aria-label="Código QR de acceso ampliado"></div>
                    <p class="qr-identidad"><strong id="qr-nombre"></strong><span id="qr-doc"></span></p>
                    <div class="qr-acciones">
                        <button class="btn-primary btn-auto" id="btn-copiar"><i class="fa-regular fa-copy"></i> Copiar contenido</button>
                    </div>
                    <details class="qr-detalle">
                        <summary>¿Qué contiene este código?</summary>
                        <p>Solo tu identificador único con una firma de seguridad, sin datos personales en texto plano. Si pierdes tu dispositivo, repórtalo: el código se bloquea y la coordinación te emite uno nuevo.</p>
                        <code id="qr-token-texto"></code>
                    </details>
                </div>
            </section>

            <!-- ---------- EQUIPOS Y VEHÍCULOS ---------- -->
            <section id="panel-equipos" class="panel" role="tabpanel">
                <div class="equipos-grid">
                    <article class="card">
                        <h3><i class="fa-solid fa-motorcycle"></i> Mis vehículos</h3>
                        <p class="sub">Declara el vehículo con el que ingresas habitualmente. La vigilancia lo verá al escanear tu carné.</p>
                        <ul id="lista-vehiculos" class="lista-activos"></ul>
                        <form id="form-vehiculo" novalidate>
                            <input type="hidden" id="veh-id">
                            <div class="grid-2">
                                <div class="input-group">
                                    <label for="veh-tipo">Tipo</label>
                                    <select id="veh-tipo">
                                        <option>Automóvil</option>
                                        <option>Motocicleta</option>
                                        <option>Bicicleta</option>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label for="veh-placa" id="lbl-placa">Placa</label>
                                    <input type="text" id="veh-placa" maxlength="20" placeholder="ABC123" autocomplete="off">
                                    <small class="field-error" id="err-veh-placa"></small>
                                </div>
                            </div>
                            <div class="input-group">
                                <label for="veh-color">Color</label>
                                <input type="text" id="veh-color" maxlength="30" placeholder="Ej: Negro" autocomplete="off">
                                <small class="field-error" id="err-veh-color"></small>
                            </div>
                            <div class="form-alert hidden" id="veh-error" role="alert"></div>
                            <div class="form-actions">
                                <button type="submit" class="btn-primary" id="veh-guardar">Registrar vehículo</button>
                                <button type="button" class="btn-secondary hidden" id="veh-cancelar">Cancelar edición</button>
                            </div>
                        </form>
                    </article>

                    <article class="card">
                        <h3><i class="fa-solid fa-laptop"></i> Mis dispositivos electrónicos</h3>
                        <p class="sub">Portátiles, tablets u otros equipos de valor que traes a la sede.</p>
                        <ul id="lista-dispositivos" class="lista-activos"></ul>
                        <form id="form-dispositivo" novalidate>
                            <input type="hidden" id="dis-id">
                            <div class="grid-2">
                                <div class="input-group">
                                    <label for="dis-tipo">Tipo</label>
                                    <select id="dis-tipo">
                                        <option>Portátil</option>
                                        <option>Tablet</option>
                                        <option>Otro</option>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label for="dis-marca">Marca</label>
                                    <input type="text" id="dis-marca" maxlength="30" placeholder="Ej: Lenovo" autocomplete="off">
                                    <small class="field-error" id="err-dis-marca"></small>
                                </div>
                            </div>
                            <div class="grid-2">
                                <div class="input-group">
                                    <label for="dis-modelo">Modelo</label>
                                    <input type="text" id="dis-modelo" maxlength="40" placeholder="Ej: IdeaPad 3" autocomplete="off">
                                    <small class="field-error" id="err-dis-modelo"></small>
                                </div>
                                <div class="input-group">
                                    <label for="dis-serial">Número de serie</label>
                                    <input type="text" id="dis-serial" maxlength="30" placeholder="Ej: LNV-48213" autocomplete="off">
                                    <small class="field-error" id="err-dis-serial"></small>
                                </div>
                            </div>
                            <div class="form-alert hidden" id="dis-error" role="alert"></div>
                            <div class="form-actions">
                                <button type="submit" class="btn-primary" id="dis-guardar">Registrar dispositivo</button>
                                <button type="button" class="btn-secondary hidden" id="dis-cancelar">Cancelar edición</button>
                            </div>
                        </form>
                    </article>
                </div>
            </section>

            <!-- ---------- HISTORIAL ---------- -->
            <section id="panel-historial" class="panel" role="tabpanel">
                <article class="card card--tabla">
                    <h3><i class="fa-solid fa-clock-rotate-left"></i> Mis ingresos y salidas</h3>
                    <div class="tabla-scroll">
                        <table class="tabla" id="tabla-historial">
                            <thead>
                                <tr><th>Fecha y hora</th><th>Movimiento</th><th>Punto de control</th><th>Resultado</th></tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <p class="vacio hidden" id="historial-vacio">Todavía no tienes registros. Cuando escanees tu carné en la portería, aparecerán aquí.</p>
                </article>
            </section>
        </main>
    </section>

    <!-- ============================ MODAL: REPORTAR PÉRDIDA ============================ -->
    <div id="modal-reporte" class="modal" role="dialog" aria-modal="true" aria-labelledby="titulo-reporte">
        <div class="modal-content">
            <button type="button" class="close-btn" data-cerrar="modal-reporte" aria-label="Cerrar">&times;</button>
            <h3 id="titulo-reporte">Reportar novedad</h3>
            <p>Si reportas la pérdida de tu dispositivo o credencial, el código QR actual será bloqueado inmediatamente.</p>
            <form id="form-reporte" novalidate>
                <textarea id="reporte-texto" rows="4" placeholder="Describe brevemente lo sucedido..." required></textarea>
                <small class="field-error" id="err-reporte"></small>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" data-cerrar="modal-reporte">Cancelar</button>
                    <button type="submit" class="btn-danger">Bloquear carné</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================ MODAL: RECUPERAR CONTRASEÑA ============================ -->
    <div id="modal-recuperar" class="modal" role="dialog" aria-modal="true" aria-labelledby="titulo-recuperar">
        <div class="modal-content">
            <button type="button" class="close-btn" data-cerrar="modal-recuperar" aria-label="Cerrar">&times;</button>
            <h3 id="titulo-recuperar">Recuperar contraseña</h3>
            <form id="form-recuperar-1" novalidate>
                <p>Ingresa tu número de documento y te enviaremos un código a tu correo institucional.</p>
                <div class="input-group">
                    <label for="rec-documento">Número de documento</label>
                    <input type="text" id="rec-documento" inputmode="numeric" pattern="[0-9]*" maxlength="12" placeholder="Solo números">
                    <small class="field-error" id="err-rec-documento"></small>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" data-cerrar="modal-recuperar">Cancelar</button>
                    <button type="submit" class="btn-primary">Enviar código</button>
                </div>
            </form>
            <form id="form-recuperar-2" class="hidden" novalidate>
                <div class="form-alert form-alert--info" id="rec-aviso"></div>
                <div class="input-group">
                    <label for="rec-codigo">Código de 6 dígitos</label>
                    <input type="text" id="rec-codigo" inputmode="numeric" maxlength="6" placeholder="000000" autocomplete="one-time-code">
                    <small class="field-error" id="err-rec-codigo"></small>
                </div>
                <div class="input-group">
                    <label for="rec-password">Nueva contraseña</label>
                    <div class="password-field">
                        <input type="password" id="rec-password" autocomplete="new-password">
                        <button type="button" class="toggle-pass" data-target="rec-password" aria-label="Mostrar u ocultar contraseña"><i class="fa-solid fa-eye"></i></button>
                    </div>
                    <ul class="pass-rules" id="rec-reglas"></ul>
                    <small class="field-error" id="err-rec-password"></small>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" data-cerrar="modal-recuperar">Cancelar</button>
                    <button type="submit" class="btn-primary">Restablecer contraseña</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================ MODAL: CONFIRMAR ============================ -->
    <div id="modal-confirmar" class="modal" role="alertdialog" aria-modal="true" aria-labelledby="confirmar-titulo">
        <div class="modal-content modal-content--chica">
            <h3 id="confirmar-titulo">¿Confirmar?</h3>
            <p id="confirmar-mensaje"></p>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" id="confirmar-no">Cancelar</button>
                <button type="button" class="btn-danger" id="confirmar-si">Eliminar</button>
            </div>
        </div>
    </div>

    <script>window.EDUGATE_PHP = <?= $puenteJson ?>;</script>
    <script src="<?= e(url('assets/original/js/qrcode.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/edugate-store.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/puente-sesion.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/app.js')) ?>"></script>
</body>
</html>
