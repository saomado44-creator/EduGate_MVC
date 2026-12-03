<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduGate - Control de Acceso</title>
    <link rel="stylesheet" href="<?= e(url('assets/original/css/acceso.css')) ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .vig-tabs { display: flex; gap: 10px; margin-bottom: 14px; flex-wrap: wrap; }
        .vig-tab {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 9px 15px; border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.16);
            background: rgba(15,23,42,0.8); color: #e2e8f0;
            font-weight: 600; cursor: pointer;
        }
        .vig-tab.active {
            background: #16a34a; border-color: #22c55e; color: #fff;
        }
        .vig-badge {
            background: rgba(0,0,0,0.35); padding: 2px 8px;
            border-radius: 999px; font-size: 0.85rem;
        }
        .vig-panel.hidden { display: none; }
        .vig-presentes-card {
            background: rgba(15,23,42,0.82);
            border: 1px solid rgba(255,255,255,0.14);
            border-radius: 14px; padding: 20px;
        }
        .vig-presentes-header {
            display: flex; justify-content: space-between; align-items: center;
            gap: 16px; flex-wrap: wrap; margin-bottom: 14px;
        }
        .vig-sub { margin: 4px 0 0; opacity: 0.75; font-size: 0.9rem; }
        .vig-contador-box {
            display: flex; flex-direction: column; align-items: flex-end;
            padding: 10px 16px; border-radius: 10px;
            background: rgba(22,163,74,0.18); border: 1px solid rgba(34,197,94,0.45);
        }
        .vig-contador-box span { font-size: 0.8rem; opacity: 0.85; }
        .vig-contador-box strong { font-size: 1.5rem; line-height: 1.1; }
        .vig-filtros { margin-bottom: 14px; }
        .vig-filtros input {
            width: 100%; box-sizing: border-box; padding: 10px 12px;
            border-radius: 8px; border: 1px solid rgba(255,255,255,0.18);
            background: rgba(2,6,23,0.75); color: #fff;
        }
        .vig-tabla-wrap { overflow-x: auto; }
        .vig-tabla { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
        .vig-tabla th, .vig-tabla td {
            text-align: left; padding: 10px 12px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .vig-tabla small { display: block; opacity: 0.75; font-size: 0.8rem; }
        .vig-vacio { text-align: center; padding: 18px; opacity: 0.75; margin: 0; }
    </style>
</head>
<body>
    <!-- Encabezado de la Terminal -->
    <header class="terminal-header">
        <div class="logo-area">
            <i class="fa-solid fa-shield-halved"></i>
            <h1>EduGate <span>| Terminal de Seguridad</span></h1>
        </div>
        <div class="terminal-info">
            <label class="punto-sel">
                <i class="fa-solid fa-location-dot"></i>
                <span>Punto:</span>
                <select id="punto" aria-label="Punto de control"></select>
            </label>
            <span id="reloj" class="clock">00:00:00</span>
            <span id="agente" class="agente"></span>
            <button type="button" class="btn-cabecera" id="btn-sonido" aria-pressed="true" title="Activar o silenciar el sonido"><i class="fa-solid fa-volume-high"></i></button>
            <button type="button" class="btn-cabecera" id="btn-salir"><i class="fa-solid fa-right-from-bracket"></i> Salir</button>
        </div>
    </header>

    <main class="terminal-layout">
        <section class="scanner-container">
            <!-- Pestañas de la terminal -->
            <div class="vig-tabs" role="tablist" aria-label="Secciones de vigilancia">
                <button type="button" class="vig-tab active" data-vig-tab="terminal" role="tab" aria-selected="true">
                    <i class="fa-solid fa-qrcode"></i> Escáner y lectura
                </button>
                <button type="button" class="vig-tab" data-vig-tab="presentes" role="tab" aria-selected="false">
                    <i class="fa-solid fa-people-roof"></i> Dentro de la sede
                    <span class="vig-badge" id="vig-badge-presentes">0</span>
                </button>
            </div>

            <!-- Pestaña 1: Escáner y lectura -->
            <div id="vig-panel-terminal" class="vig-panel">
                <!-- Sentido del punto de control -->
                <div class="modo-bar" role="group" aria-label="Sentido del punto de control">
                    <button type="button" class="modo active" data-modo="Entrada" aria-pressed="true"><i class="fa-solid fa-arrow-right-to-bracket"></i> Entrada</button>
                    <button type="button" class="modo" data-modo="Salida" aria-pressed="false"><i class="fa-solid fa-arrow-right-from-bracket"></i> Salida</button>
                    <button type="button" class="modo" data-modo="Automático" aria-pressed="false"><i class="fa-solid fa-arrows-left-right"></i> Automático</button>
                </div>

                <!-- Estado de Espera (Standby) -->
                <div id="standby-view" class="view-state active">
                    <div class="radar-animation">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                    <h2>Esperando escaneo...</h2>
                    <p>Por favor, acerque el carné digital al lector</p>

                    <form id="form-lector" class="form-lector" autocomplete="off">
                        <label for="lector">Lector óptico 2D</label>
                        <div class="lector-fila">
                            <input type="text" id="lector" placeholder="El cursor debe estar aquí. Escanee o pegue el contenido del QR y presione Enter" autocomplete="off" spellcheck="false">
                            <button type="submit" class="btn-validar">Validar</button>
                        </div>
                    </form>

                    <div class="acciones-alt">
                        <button type="button" class="btn-alt" id="btn-camara"><i class="fa-solid fa-camera"></i> Escanear con la cámara</button>
                        <button type="button" class="btn-alt" id="btn-manual"><i class="fa-solid fa-id-card-clip"></i> Buscar por documento</button>
                    </div>

                    <div id="camara-panel" class="camara-panel hidden">
                        <video id="camara-video" playsinline muted></video>
                        <canvas id="camara-canvas" class="hidden"></canvas>
                        <div class="camara-marco"></div>
                        <button type="button" class="btn-alt btn-alt--cerrar" id="btn-camara-cerrar"><i class="fa-solid fa-xmark"></i> Cerrar cámara</button>
                    </div>
                </div>

                <!-- Tarjeta de Resultado de Validación -->
                <div id="result-view" class="view-state hidden">
                    <div id="status-banner" class="status-banner">
                        <i id="status-icon" class="fa-solid fa-circle-check"></i>
                        <h1 id="status-text">ACCESO PERMITIDO</h1>
                    </div>

                    <div class="user-verification-card">
                        <img id="verif-photo" src="" alt="Foto de verificación" class="verif-photo">

                        <div class="verif-details">
                            <h2 id="verif-name"></h2>
                            <p class="document" id="verif-doc-linea"></p>

                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="label">Rol:</span>
                                    <span id="verif-rol" class="value tag-rol"></span>
                                </div>
                                <div class="info-item">
                                    <span class="label">Programa:</span>
                                    <span id="verif-prog" class="value"></span>
                                </div>
                                <div class="info-item" id="item-vehiculos">
                                    <span class="label"><i class="fa-solid fa-motorcycle"></i> Vehículo:</span>
                                    <span id="verif-vehiculos" class="value"></span>
                                </div>
                                <div class="info-item" id="item-dispositivos">
                                    <span class="label"><i class="fa-solid fa-laptop"></i> Equipos:</span>
                                    <span id="verif-dispositivos" class="value"></span>
                                </div>
                            </div>

                            <!-- Mensaje de error si es denegado -->
                            <div id="error-message" class="error-details hidden">
                                <strong>Motivo:</strong> <span id="error-motivo"></span>
                            </div>
                            <p class="meta-lectura" id="meta-lectura"></p>
                        </div>
                    </div>

                    <button class="btn-reset" id="btn-reset">Siguiente lectura (volver)</button>
                </div>
            </div>

            <!-- Pestaña 2: Personas actualmente dentro de la sede -->
            <div id="vig-panel-presentes" class="vig-panel hidden">
                <div class="vig-presentes-card">
                    <div class="vig-presentes-header">
                        <div>
                            <h2 style="margin:0;">Personas dentro de la sede</h2>
                            <p id="vig-sub-presentes" class="vig-sub">Sincronizado en tiempo real con entradas y salidas</p>
                        </div>
                        <div class="vig-contador-box">
                            <span>Total en la lista</span>
                            <strong id="vig-total-presentes">0</strong>
                        </div>
                    </div>

                    <div class="vig-filtros">
                        <input type="text" id="vig-buscar-presentes" placeholder="Buscar por documento, nombre, rol o punto..." aria-label="Buscar persona dentro de la sede">
                    </div>

                    <div class="vig-tabla-wrap">
                        <table class="vig-tabla">
                            <thead>
                                <tr>
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                    <th>Rol / Programa</th>
                                    <th>Punto de entrada</th>
                                    <th>Hora de entrada</th>
                                </tr>
                            </thead>
                            <tbody id="vig-tbody-presentes"></tbody>
                        </table>
                        <p id="vig-vacio-presentes" class="vig-vacio hidden">No hay personas registradas dentro de la sede en este momento.</p>
                    </div>
                </div>
            </div>
        </section>

        <aside class="lateral">
            <section class="lateral-card">
                <h3><i class="fa-solid fa-clock-rotate-left"></i> Últimas lecturas</h3>
                <ul id="ultimas" class="ultimas"></ul>
                <p class="ultimas-vacio hidden" id="ultimas-vacio">Aún no hay lecturas hoy.</p>
            </section>

            <details class="lateral-card simulador" id="simulador">
                <summary><i class="fa-solid fa-flask"></i> Simulador de lecturas (demostración)</summary>
                <p>Úsalo cuando no tengas pistola ni cámara. Elige un usuario y simula lo que leería el lector.</p>
                <label for="sim-usuario">Usuario</label>
                <select id="sim-usuario"></select>
                <div class="sim-botones">
                    <button type="button" class="btn-sim-success" data-sim="vigente">QR vigente</button>
                    <button type="button" class="btn-sim-warn" data-sim="anterior">QR reemitido</button>
                    <button type="button" class="btn-sim-danger" data-sim="alterado">QR alterado</button>
                    <button type="button" class="btn-sim-neutral" data-sim="desconocido">Código ajeno</button>
                </div>
            </details>
        </aside>
    </main>

    <!-- Modal: búsqueda manual por documento -->
    <div id="modal-manual" class="modal" role="dialog" aria-modal="true" aria-labelledby="titulo-manual">
        <div class="modal-content">
            <button type="button" class="close-btn" id="manual-cerrar" aria-label="Cerrar">&times;</button>
            <h3 id="titulo-manual">Registro manual</h3>
            <p class="modal-ayuda">Úsalo si el celular del usuario no enciende o no muestra el QR.</p>
            <form id="form-manual" autocomplete="off">
                <label for="manual-doc">Número de documento</label>
                <div class="lector-fila">
                    <input type="text" id="manual-doc" inputmode="numeric" pattern="[0-9]*" maxlength="12" placeholder="Solo números">
                    <button type="submit" class="btn-validar">Buscar</button>
                </div>
                <small class="field-error" id="err-manual"></small>
            </form>
            <div id="manual-resultado" class="manual-resultado hidden">
                <img id="manual-foto" alt="" width="64" height="64">
                <div>
                    <strong id="manual-nombre"></strong>
                    <span id="manual-detalle"></span>
                </div>
            </div>
            <div id="manual-acciones" class="modal-actions hidden">
                <button type="button" class="btn-sim-success" data-manual="Entrada">Registrar entrada</button>
                <button type="button" class="btn-sim-warn" data-manual="Salida">Registrar salida</button>
            </div>
        </div>
    </div>

    <script>window.EDUGATE_PHP = <?= $puenteJson ?>;</script>
    <script src="<?= e(url('assets/original/js/qrcode.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/jsQR.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/edugate-store.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/puente-sesion.js')) ?>"></script>
    <script src="<?= e(url('assets/original/js/acceso.js')) ?>"></script>
</body>
</html>