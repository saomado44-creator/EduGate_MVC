/* =====================================================================
   EduGate - Portal de usuarios (estudiantes, docentes y administrativos)
   Depende de: qrcode.js y edugate-store.js
   ===================================================================== */
(function () {
    'use strict';

    const E = window.EduGate;
    const $ = id => document.getElementById(id);
    const esc = E.esc;

    let usuario = null;          // usuario con sesión activa en el portal
    let qrMostrado = '';         // contenido del QR que se está pintando
    let fotoRegistro = null;     // foto elegida durante el registro
    let resolverConfirmacion = null;

    /* ------------------------------------------------------------------ */
    /* Utilidades de interfaz                                              */
    /* ------------------------------------------------------------------ */
    function mostrarVista(id) {
        document.querySelectorAll('.view').forEach(v => v.classList.toggle('active', v.id === id));
        window.scrollTo(0, 0);
    }

    function setError(idCampo, mensaje) {
        const e = $('err-' + idCampo);
        const campo = $(idCampo);
        if (e) e.textContent = mensaje || '';
        if (campo) campo.classList.toggle('invalido', !!mensaje);
    }
    function limpiarErrores(form) {
        form.querySelectorAll('.field-error').forEach(e => { e.textContent = ''; });
        form.querySelectorAll('.invalido').forEach(c => c.classList.remove('invalido'));
        form.querySelectorAll('.form-alert:not(.form-alert--info)').forEach(a => a.classList.add('hidden'));
    }
    function setAlerta(id, mensaje) {
        const a = $(id);
        if (!a) return;
        a.textContent = mensaje || '';
        a.classList.toggle('hidden', !mensaje);
    }

    function abrirModal(id) {
        const m = $(id);
        m.classList.add('open');
        const primero = m.querySelector('input:not([type=hidden]), textarea, select, button.btn-danger, button.btn-primary');
        if (primero) setTimeout(() => primero.focus(), 30);
    }
    function cerrarModal(id) { $(id).classList.remove('open'); }

    document.addEventListener('click', function (e) {
        const cerrar = e.target.closest('[data-cerrar]');
        if (cerrar) cerrarModal(cerrar.getAttribute('data-cerrar'));
        if (e.target.classList && e.target.classList.contains('modal')) {
            if (e.target.id === 'modal-confirmar') resolverConfirmacion && resolverConfirmacion(false);
            cerrarModal(e.target.id);
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.open').forEach(m => {
                if (m.id === 'modal-confirmar') resolverConfirmacion && resolverConfirmacion(false);
                m.classList.remove('open');
            });
        }
    });

    function confirmar(titulo, mensaje, textoBoton) {
        $('confirmar-titulo').textContent = titulo;
        $('confirmar-mensaje').textContent = mensaje;
        $('confirmar-si').textContent = textoBoton || 'Eliminar';
        abrirModal('modal-confirmar');
        return new Promise(function (resolve) {
            resolverConfirmacion = function (v) { resolverConfirmacion = null; cerrarModal('modal-confirmar'); resolve(v); };
        });
    }
    $('confirmar-si').addEventListener('click', () => resolverConfirmacion && resolverConfirmacion(true));
    $('confirmar-no').addEventListener('click', () => resolverConfirmacion && resolverConfirmacion(false));

    // Mostrar / ocultar contraseña
    document.querySelectorAll('.toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = $(btn.getAttribute('data-target'));
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            btn.querySelector('i').className = visible ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
        });
    });

    // Lista de requisitos de contraseña con estado en vivo
    function pintarReglas(idLista, valor) {
        const ul = $(idLista);
        ul.innerHTML = E.reglasPassword(valor).map(r =>
            '<li class="' + (r.ok ? 'cumple' : '') + '"><i class="fa-solid ' + (r.ok ? 'fa-circle-check' : 'fa-circle') + '"></i> ' + esc(r.texto) + '</li>'
        ).join('');
    }

    // Campo de documento: acepta únicamente números (teclado, pegado y arrastre).
    function soloNumeros(idInput) {
        const input = $(idInput);
        const aviso = () => {
            setError(idInput, 'Solo se permiten números.');
            clearTimeout(input._avisoT);
            input._avisoT = setTimeout(() => { if ($('err-' + idInput).textContent === 'Solo se permiten números.') setError(idInput, ''); }, 1800);
        };
        input.addEventListener('keypress', function (e) {
            if (e.key && e.key.length === 1 && !/[0-9]/.test(e.key) && !e.ctrlKey && !e.metaKey) {
                e.preventDefault();
                aviso();
            }
        });
        input.addEventListener('input', function () {
            const limpio = input.value.replace(/\D/g, '');
            if (limpio !== input.value) { input.value = limpio; aviso(); }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Inicio de sesión                                                    */
    /* ------------------------------------------------------------------ */
    soloNumeros('username');
    soloNumeros('reg-documento');
    soloNumeros('rec-documento');

    $('password').addEventListener('input', function () {
        const lista = $('login-reglas');
        lista.classList.toggle('hidden', this.value.length === 0 || !!window.EDUGATE_PHP);
        pintarReglas('login-reglas', this.value);
        setError('password', '');
    });
    $('username').addEventListener('input', () => { setAlerta('login-error', ''); });

    $('login-form').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const form = ev.target;
        limpiarErrores(form);
        const documento = $('username').value.trim();
        const clave = $('password').value;

        const eDoc = E.validarDocumento(documento);
        if (eDoc) { setError('username', eDoc); $('username').focus(); return; }
        if (!window.EDUGATE_PHP && !E.passwordValida(clave)) {
            $('login-reglas').classList.remove('hidden');
            pintarReglas('login-reglas', clave);
            setError('password', 'La contraseña debe cumplir todos los requisitos de la lista.');
            $('password').focus();
            return;
        }

        const btn = $('btn-login');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Validando...';
        if (window.EDUGATE_PHP && window.EDUGATE_PHP.login) {
            const cuerpo = new URLSearchParams({ numero_documento: documento, contrasena: clave, _csrf: window.EDUGATE_PHP.csrf });
            const restaurar = function () { btn.disabled = false; btn.textContent = 'Ingresar al portal'; };
            fetch(window.EDUGATE_PHP.login, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' },
                body: cuerpo
            }).then(function (res) { return res.json(); }).then(function (r) {
                if (r.ok) { window.location.href = r.destino; return; }
                restaurar();
                if (r.csrf) window.EDUGATE_PHP.csrf = r.csrf;
                setAlerta('login-error', r.error);
            }).catch(function () {
                restaurar();
                setAlerta('login-error', 'No hay conexión con el servidor. Verifica que Apache y MySQL estén encendidos.');
            });
            return;
        }
        setTimeout(function () {
            const r = E.login(documento, clave);
            btn.disabled = false;
            btn.textContent = 'Ingresar al portal';
            if (!r.ok) {
                if (r.campo === 'general') setAlerta('login-error', r.error);
                else setError(r.campo === 'documento' ? 'username' : 'password', r.error);
                return;
            }
            enrutar(r.usuario);
            if (r.activado && r.usuario.perfil === 'usuario') E.toast('¡Bienvenido! Tu carné quedó activo.');
        }, 450);
    });

    document.querySelectorAll('.demo-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            $('username').value = chip.getAttribute('data-doc');
            $('password').value = E.PASSWORD_DEMO;
            $('password').dispatchEvent(new Event('input'));
            setAlerta('login-error', '');
            setError('username', '');
            $('btn-login').focus();
        });
    });

    $('link-registro').addEventListener('click', e => { e.preventDefault(); prepararRegistro(); mostrarVista('registro-view'); });
    $('link-volver-login').addEventListener('click', e => { e.preventDefault(); mostrarVista('login-view'); });

    /* ------------------------------------------------------------------ */
    /* Registro de cuenta                                                  */
    /* ------------------------------------------------------------------ */
    function prepararRegistro() {
        const cfg = E.config();
        $('lista-programas').innerHTML = cfg.programas.map(p => '<option value="' + esc(p) + '">').join('');
        $('reg-foto-preview').src = E.avatar('?', '');
        pintarReglas('reg-reglas', $('reg-password').value);
        etiquetaPrograma();
    }
    function etiquetaPrograma() {
        const rol = $('reg-rol').value;
        $('lbl-programa').textContent = rol === 'Estudiante' ? 'Programa y ficha' : rol === 'Docente' ? 'Área o programa' : 'Dependencia';
    }
    $('reg-rol').addEventListener('change', etiquetaPrograma);
    $('reg-password').addEventListener('input', function () { pintarReglas('reg-reglas', this.value); setError('reg-password', ''); });

    $('reg-foto').addEventListener('change', function () {
        const archivo = this.files && this.files[0];
        setError('reg-foto', '');
        if (!archivo) { fotoRegistro = null; $('reg-foto-preview').src = E.avatar('?', ''); return; }
        E.reducirImagen(archivo, 240).then(function (data) {
            fotoRegistro = data;
            $('reg-foto-preview').src = data;
        }).catch(function (err) {
            fotoRegistro = null;
            $('reg-foto').value = '';
            setError('reg-foto', err.message);
        });
    });

    $('registro-form').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const form = ev.target;
        limpiarErrores(form);
        const pass = $('reg-password').value;
        const datos = {
            tipoDoc: $('reg-tipoDoc').value,
            documento: $('reg-documento').value.trim(),
            nombres: $('reg-nombres').value,
            apellidos: $('reg-apellidos').value,
            rol: $('reg-rol').value,
            programa: $('reg-programa').value,
            correo: $('reg-correo').value,
            foto: fotoRegistro,
            password: pass
        };
        if (pass !== $('reg-password2').value && E.passwordValida(pass)) {
            setError('reg-password2', 'Las contraseñas no coinciden.');
            $('reg-password2').focus();
            return;
        }
        const r = E.crearUsuario(datos, { actor: 'Autorregistro' });
        if (!r.ok) {
            const id = r.campo ? 'reg-' + r.campo : '';
            if (id && $('err-' + id)) { setError(id, r.error); $(id).focus(); }
            else setAlerta('registro-error', r.error);
            return;
        }
        const login = E.login(datos.documento, pass);
        E.toast('Cuenta creada. ¡Bienvenido a EduGate!');
        form.reset();
        fotoRegistro = null;
        if (login.ok) enrutar(login.usuario);
        else mostrarVista('login-view');
    });

    /* ------------------------------------------------------------------ */
    /* Recuperar contraseña                                                */
    /* ------------------------------------------------------------------ */
    $('link-recuperar').addEventListener('click', function (e) {
        e.preventDefault();
        $('form-recuperar-1').classList.remove('hidden');
        $('form-recuperar-2').classList.add('hidden');
        $('rec-documento').value = $('username').value;
        limpiarErrores($('form-recuperar-1'));
        abrirModal('modal-recuperar');
    });
    $('form-recuperar-1').addEventListener('submit', function (ev) {
        ev.preventDefault();
        limpiarErrores(ev.target);
        const r = E.solicitarRecuperacion($('rec-documento').value.trim());
        if (!r.ok) { setError('rec-documento', r.error); return; }
        $('rec-aviso').innerHTML = 'Enviamos un código a <strong>' + esc(r.correo) + '</strong>.<br>' +
            'Demostración (sin servidor de correo): tu código es <strong>' + esc(r.codigo) + '</strong>.';
        $('form-recuperar-1').classList.add('hidden');
        $('form-recuperar-2').classList.remove('hidden');
        $('rec-codigo').value = '';
        $('rec-password').value = '';
        pintarReglas('rec-reglas', '');
        $('rec-codigo').focus();
    });
    $('rec-password').addEventListener('input', function () { pintarReglas('rec-reglas', this.value); });
    $('rec-codigo').addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
    $('form-recuperar-2').addEventListener('submit', function (ev) {
        ev.preventDefault();
        limpiarErrores(ev.target);
        const r = E.confirmarRecuperacion($('rec-documento').value.trim(), $('rec-codigo').value, $('rec-password').value);
        if (!r.ok) {
            setError(r.campo === 'password' ? 'rec-password' : 'rec-codigo', r.error);
            return;
        }
        cerrarModal('modal-recuperar');
        $('username').value = $('rec-documento').value.trim();
        $('password').value = '';
        E.toast('Contraseña actualizada. Ya puedes ingresar.');
    });

    /* ------------------------------------------------------------------ */
    /* Enrutamiento por perfil                                             */
    /* ------------------------------------------------------------------ */
    function enrutar(u) {
        if (u.perfil === 'admin') { window.location.href = window.EDUGATE_PHP ? window.EDUGATE_PHP.panel : 'dashboard.html'; return; }
        if (u.perfil === 'vigilancia') { window.location.href = window.EDUGATE_PHP ? window.EDUGATE_PHP.vigilancia : 'acceso.html'; return; }
        entrarPortal(u);
    }

    /* ------------------------------------------------------------------ */
    /* Portal del usuario                                                  */
    /* ------------------------------------------------------------------ */
    function entrarPortal(u) {
        usuario = u;
        mostrarVista('portal-view');
        $('badge-notif').classList.remove('leida');
        refrescarTodo();
        activarTab('panel-carnet');
    }

    function refrescarUsuario() {
        const u = usuario ? E.usuarioPorId(usuario.id) : null;
        if (!u) { salir(); return false; }
        usuario = u;
        return true;
    }

    function refrescarTodo() {
        if (!usuario || !refrescarUsuario()) return;
        renderCarnet();
        renderQRPanel();
        renderEquipos();
        renderHistorial();
        renderNotificaciones();
        renderQR();
    }

    /* ---- Pestañas ---- */
    function activarTab(idPanel) {
        document.querySelectorAll('.tab').forEach(t => {
            const activa = t.getAttribute('data-panel') === idPanel;
            t.classList.toggle('active', activa);
            t.setAttribute('aria-selected', activa ? 'true' : 'false');
        });
        document.querySelectorAll('.panel').forEach(p => p.classList.toggle('active', p.id === idPanel));
        if (idPanel === 'panel-historial') renderHistorial();
        if (idPanel === 'panel-carnet') renderResumen();
    }
    document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => activarTab(t.getAttribute('data-panel'))));
    $('btn-ir-qr').addEventListener('click', () => activarTab('panel-qr'));
    $('btn-ir-equipos').addEventListener('click', () => activarTab('panel-equipos'));

    /* ---- Carné ---- */
    function renderCarnet() {
        const cfg = E.config();
        const u = usuario;
        const activo = u.estado === 'Activo';
        $('carnet-institucion').textContent = cfg.institucion.toUpperCase();
        $('carnet-rol').textContent = u.rol.toUpperCase();
        $('carnet-foto').src = E.fotoDe(u);
        $('carnet-nombre').textContent = E.nombreCompleto(u);
        $('carnet-doc').textContent = u.tipoDoc + ': ' + Number(u.documento).toLocaleString('es-CO');
        $('carnet-programa').textContent = u.programa;
        $('carnet-correo').textContent = u.correo;
        $('carnet-vigencia').textContent = 'Válido hasta: ' + E.mesAnio(u.validoHasta);

        const banner = $('carnet-estado');
        banner.className = 'carnet-estado ' + (activo ? 'ok' : 'bloqueado');
        banner.innerHTML = '<i class="fa-solid ' + (activo ? 'fa-circle-check' : 'fa-ban') + '"></i> ' +
            (activo ? 'CARNÉ ACTIVO' : 'CARNÉ ' + u.estado.toUpperCase());
        $('carnet-dot').className = 'status-dot' + (activo ? ' active' : ' bloqueado');
        $('carnet-estado-texto').textContent = u.estado;
        $('carnet-estado-texto').style.color = activo ? '' : 'var(--color-peligro)';

        $('topbar-foto').src = E.fotoDe(u);
        $('topbar-nombre').textContent = u.nombres.split(' ')[0];

        $('btn-reportar').disabled = !activo;
        $('btn-copiar').disabled = !activo;
        renderResumen();
    }

    function renderResumen() {
        if (!usuario) return;
        const v = E.vehiculosDe(usuario.id).length, d = E.dispositivosDe(usuario.id).length;
        $('resumen-vehiculos').textContent = v === 0 ? 'Sin vehículos declarados' : v + (v === 1 ? ' vehículo declarado' : ' vehículos declarados');
        $('resumen-dispositivos').textContent = d === 0 ? 'Sin dispositivos declarados' : d + (d === 1 ? ' dispositivo declarado' : ' dispositivos declarados');
        const ultimo = E.accesosDe(usuario.id).filter(a => a.resultado === 'Aprobado').slice(-1)[0];
        $('resumen-acceso').textContent = ultimo ? 'Último movimiento: ' + ultimo.tipo.toLowerCase() + ', ' + E.fechaHora(ultimo.ts) : 'Aún sin ingresos registrados';
    }

    function renderQRPanel() {
        $('qr-nombre').textContent = E.nombreCompleto(usuario);
        $('qr-doc').textContent = ' · ' + usuario.tipoDoc + ' ' + Number(usuario.documento).toLocaleString('es-CO');
    }

    /* ---- Código QR fijo ---- */
    function qrBloqueadoHTML() {
        return '<div class="qr-bloqueado"><i class="fa-solid fa-lock"></i><span>QR no disponible</span></div>';
    }
    // El QR no cambia con el tiempo: solo se vuelve a pintar si el carné cambia de estado o si la coordinación lo reemite.
    function renderQR() {
        if (!usuario) return;
        if (usuario.estado !== 'Activo') {
            if (qrMostrado !== 'bloqueado') {
                $('carnet-qr').innerHTML = qrBloqueadoHTML();
                $('qr-grande').innerHTML = qrBloqueadoHTML();
                $('qr-token-texto').textContent = '—';
                qrMostrado = 'bloqueado';
            }
            $('carnet-qr-texto').textContent = 'Tu carné no está activo. Contacta a la coordinación.';
            return;
        }
        $('carnet-qr-texto').textContent = 'Presenta este código en el torniquete';
        const codigo = E.codigoQR(usuario.id);
        if (codigo !== qrMostrado) {
            const html = E.qrSvg(codigo);
            $('carnet-qr').innerHTML = html;
            $('qr-grande').innerHTML = html;
            $('qr-token-texto').textContent = codigo;
            qrMostrado = codigo;
        }
    }
    $('btn-copiar').addEventListener('click', function () {
        const texto = $('qr-token-texto').textContent;
        const listo = () => E.toast('Contenido copiado. Pégalo en el lector de la terminal de vigilancia.', 'info');
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(texto).then(listo).catch(() => copiarAlternativo(texto, listo));
        } else {
            copiarAlternativo(texto, listo);
        }
    });
    function copiarAlternativo(texto, listo) {
        const t = document.createElement('textarea');
        t.value = texto; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); listo(); } catch (e) { E.toast('No se pudo copiar el contenido.', 'error'); }
        t.remove();
    }

    /* ---- Foto del carné ---- */
    $('btn-foto').addEventListener('click', () => $('input-foto').click());
    $('input-foto').addEventListener('change', function () {
        const archivo = this.files && this.files[0];
        if (!archivo) return;
        E.reducirImagen(archivo, 240).then(function (data) {
            const r = E.actualizarUsuario(usuario.id, { foto: data });
            if (!r.ok) { E.toast(r.error, 'error'); return; }
            refrescarTodo();
            E.toast('Foto actualizada.');
        }).catch(err => E.toast(err.message, 'error'));
        this.value = '';
    });

    /* ---- Reportar pérdida ---- */
    $('btn-reportar').addEventListener('click', function () {
        $('reporte-texto').value = '';
        setError('reporte', '');
        abrirModal('modal-reporte');
    });
    $('form-reporte').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const r = E.crearReporte(usuario.id, $('reporte-texto').value);
        if (!r.ok) { $('err-reporte').textContent = r.error; return; }
        cerrarModal('modal-reporte');
        qrMostrado = '';
        refrescarTodo();
        E.toast('Reporte enviado. Tu carné fue bloqueado por seguridad.', 'error');
    });

    /* ---- Notificaciones ---- */
    function renderNotificaciones() {
        const items = [];
        if (usuario.estado !== 'Activo') {
            items.push('<p><strong>Carné ' + esc(usuario.estado.toLowerCase()) + ':</strong> no podrás ingresar hasta que la coordinación lo reactive.</p>');
        }
        if (usuario.activadoEn) {
            items.push('<p><strong>Carné activado:</strong> tu carné quedó activo el ' + esc(E.fechaHora(usuario.activadoEn)) + ' al ingresar al portal.</p>');
        }
        items.push('<p><strong>Actualización:</strong> recuerda renovar tu carné antes de finalizar el semestre (vigente hasta ' + esc(E.mesAnio(usuario.validoHasta)) + ').</p>');
        const ultimo = E.accesosDe(usuario.id).slice(-1)[0];
        if (ultimo) {
            items.push('<p><strong>Último registro:</strong> ' + esc(ultimo.tipo.toLowerCase()) + ' ' + esc(ultimo.resultado.toLowerCase()) +
                ' en ' + esc(ultimo.punto) + ' (' + esc(E.fechaHora(ultimo.ts)) + ').</p>');
        }
        $('notifications-panel').innerHTML = items.join('');
        $('badge-notif').textContent = items.length;
    }
    $('btn-notificaciones').addEventListener('click', function () {
        $('notifications-panel').classList.toggle('hidden');
        $('badge-notif').classList.add('leida');
    });

    /* ---- Historial ---- */
    function renderHistorial() {
        if (!usuario) return;
        const filas = E.accesosDe(usuario.id).slice().reverse().slice(0, 60);
        const tbody = document.querySelector('#tabla-historial tbody');
        tbody.innerHTML = filas.map(a =>
            '<tr><td>' + esc(E.fechaHora(a.ts)) + '</td><td>' + esc(a.tipo) + '</td><td>' + esc(a.punto) + '</td>' +
            '<td><span class="badge-estado ' + (a.resultado === 'Aprobado' ? 'ok' : 'error') + '">' + esc(a.resultado) + '</span>' +
            (a.motivo ? '<div class="motivo">' + esc(a.motivo) + '</div>' : '') + '</td></tr>'
        ).join('');
        $('tabla-historial').classList.toggle('hidden', filas.length === 0);
        $('historial-vacio').classList.toggle('hidden', filas.length !== 0);
    }

    /* ---- Vehículos y dispositivos ---- */
    function iconoVehiculo(tipo) {
        return tipo === 'Motocicleta' ? 'fa-motorcycle' : tipo === 'Bicicleta' ? 'fa-bicycle' : 'fa-car';
    }
    function iconoDispositivo(tipo) {
        return tipo === 'Tablet' ? 'fa-tablet-screen-button' : tipo === 'Portátil' ? 'fa-laptop' : 'fa-microchip';
    }

    function renderEquipos() {
        const vs = E.vehiculosDe(usuario.id);
        $('lista-vehiculos').innerHTML = vs.length ? vs.map(v =>
            '<li class="activo-item"><i class="fa-solid ' + iconoVehiculo(v.tipo) + '"></i>' +
            '<div class="activo-datos"><strong>' + esc(v.placa || 'Sin placa') + '</strong><span>' + esc(v.tipo) + ' · ' + esc(v.color) + '</span></div>' +
            '<div class="activo-acciones">' +
            '<button class="icon-accion" data-accion="editar-veh" data-id="' + esc(v.id) + '" aria-label="Editar vehículo"><i class="fa-solid fa-pen"></i></button>' +
            '<button class="icon-accion peligro" data-accion="borrar-veh" data-id="' + esc(v.id) + '" aria-label="Eliminar vehículo"><i class="fa-solid fa-trash"></i></button>' +
            '</div></li>'
        ).join('') : '<li class="vacio-lista">Aún no has declarado vehículos. Completa el formulario para registrar el primero.</li>';

        const ds = E.dispositivosDe(usuario.id);
        $('lista-dispositivos').innerHTML = ds.length ? ds.map(d =>
            '<li class="activo-item"><i class="fa-solid ' + iconoDispositivo(d.tipo) + '"></i>' +
            '<div class="activo-datos"><strong>' + esc(d.marca + ' ' + d.modelo) + '</strong><span>' + esc(d.tipo) + ' · Serial ' + esc(d.serial) + '</span></div>' +
            '<div class="activo-acciones">' +
            '<button class="icon-accion" data-accion="editar-dis" data-id="' + esc(d.id) + '" aria-label="Editar dispositivo"><i class="fa-solid fa-pen"></i></button>' +
            '<button class="icon-accion peligro" data-accion="borrar-dis" data-id="' + esc(d.id) + '" aria-label="Eliminar dispositivo"><i class="fa-solid fa-trash"></i></button>' +
            '</div></li>'
        ).join('') : '<li class="vacio-lista">Aún no has declarado dispositivos. Completa el formulario para registrar el primero.</li>';
        renderResumen();
    }

    function etiquetaPlaca() {
        const bici = $('veh-tipo').value === 'Bicicleta';
        $('lbl-placa').textContent = bici ? 'Código de la bicicleta (opcional)' : 'Placa';
        $('veh-placa').placeholder = bici ? 'Ej: cuadro 123456' : ($('veh-tipo').value === 'Motocicleta' ? 'ABC12D' : 'ABC123');
    }
    $('veh-tipo').addEventListener('change', etiquetaPlaca);
    $('veh-placa').addEventListener('input', function () { this.value = this.value.toUpperCase().replace(/[^A-Z0-9-]/g, ''); });
    $('dis-serial').addEventListener('input', function () { this.value = this.value.toUpperCase().replace(/[^A-Z0-9-]/g, ''); });

    function resetFormVehiculo() {
        $('form-vehiculo').reset();
        $('veh-id').value = '';
        $('veh-guardar').textContent = 'Registrar vehículo';
        $('veh-cancelar').classList.add('hidden');
        limpiarErrores($('form-vehiculo'));
        etiquetaPlaca();
    }
    function resetFormDispositivo() {
        $('form-dispositivo').reset();
        $('dis-id').value = '';
        $('dis-guardar').textContent = 'Registrar dispositivo';
        $('dis-cancelar').classList.add('hidden');
        limpiarErrores($('form-dispositivo'));
    }
    $('veh-cancelar').addEventListener('click', resetFormVehiculo);
    $('dis-cancelar').addEventListener('click', resetFormDispositivo);

    $('form-vehiculo').addEventListener('submit', function (ev) {
        ev.preventDefault();
        limpiarErrores(ev.target);
        const r = E.guardarVehiculo({
            id: $('veh-id').value || null, userId: usuario.id,
            tipo: $('veh-tipo').value, placa: $('veh-placa').value, color: $('veh-color').value
        });
        if (!r.ok) {
            const id = r.campo ? 'veh-' + r.campo : '';
            if (id && $('err-' + id)) { setError(id, r.error); $(id).focus(); } else setAlerta('veh-error', r.error);
            return;
        }
        const edito = !!$('veh-id').value;
        resetFormVehiculo();
        renderEquipos();
        E.toast(edito ? 'Vehículo actualizado.' : 'Vehículo registrado.');
    });

    $('form-dispositivo').addEventListener('submit', function (ev) {
        ev.preventDefault();
        limpiarErrores(ev.target);
        const r = E.guardarDispositivo({
            id: $('dis-id').value || null, userId: usuario.id,
            tipo: $('dis-tipo').value, marca: $('dis-marca').value, modelo: $('dis-modelo').value, serial: $('dis-serial').value
        });
        if (!r.ok) {
            const id = r.campo ? 'dis-' + r.campo : '';
            if (id && $('err-' + id)) { setError(id, r.error); $(id).focus(); } else setAlerta('dis-error', r.error);
            return;
        }
        const edito = !!$('dis-id').value;
        resetFormDispositivo();
        renderEquipos();
        E.toast(edito ? 'Dispositivo actualizado.' : 'Dispositivo registrado.');
    });

    $('panel-equipos').addEventListener('click', function (e) {
        const b = e.target.closest('[data-accion]');
        if (!b) return;
        const id = b.getAttribute('data-id');
        const accion = b.getAttribute('data-accion');
        if (accion === 'editar-veh') {
            const v = E.vehiculosDe(usuario.id).find(x => x.id === id);
            if (!v) return;
            $('veh-id').value = v.id; $('veh-tipo').value = v.tipo; etiquetaPlaca();
            $('veh-placa').value = v.placa; $('veh-color').value = v.color;
            $('veh-guardar').textContent = 'Guardar cambios';
            $('veh-cancelar').classList.remove('hidden');
            $('veh-placa').focus();
        } else if (accion === 'editar-dis') {
            const d = E.dispositivosDe(usuario.id).find(x => x.id === id);
            if (!d) return;
            $('dis-id').value = d.id; $('dis-tipo').value = d.tipo; $('dis-marca').value = d.marca;
            $('dis-modelo').value = d.modelo; $('dis-serial').value = d.serial;
            $('dis-guardar').textContent = 'Guardar cambios';
            $('dis-cancelar').classList.remove('hidden');
            $('dis-marca').focus();
        } else if (accion === 'borrar-veh') {
            confirmar('Eliminar vehículo', 'El vehículo dejará de aparecer en tu carné. La acción queda registrada en la auditoría.').then(ok => {
                if (!ok) return;
                E.eliminarVehiculo(id);
                resetFormVehiculo();
                renderEquipos();
                E.toast('Vehículo eliminado.');
            });
        } else if (accion === 'borrar-dis') {
            confirmar('Eliminar dispositivo', 'El dispositivo dejará de aparecer en tu carné. La acción queda registrada en la auditoría.').then(ok => {
                if (!ok) return;
                E.eliminarDispositivo(id);
                resetFormDispositivo();
                renderEquipos();
                E.toast('Dispositivo eliminado.');
            });
        }
    });

    /* ------------------------------------------------------------------ */
    /* Cierre de sesión y sincronización                                   */
    /* ------------------------------------------------------------------ */
    function salir() {
        E.cerrarSesion();
        usuario = null;
        qrMostrado = '';
        $('login-form').reset();
        $('login-reglas').classList.add('hidden');
        mostrarVista('login-view');
    }
    $('btn-salir').addEventListener('click', salir);

    // Si otra pestaña (por ejemplo el panel de administración) cambia los datos, se refleja aquí.
    window.addEventListener('storage', function () { if (usuario) refrescarTodo(); });
    document.addEventListener('visibilitychange', function () { if (!document.hidden && usuario) refrescarTodo(); });

    /* ------------------------------------------------------------------ */
    /* Arranque                                                            */
    /* ------------------------------------------------------------------ */
    if (!E.almacenamientoDisponible()) {
        $('aviso-almacenamiento').classList.remove('hidden');
    } else {
        const activo = E.sesion();
        if (activo) enrutar(activo);
        else mostrarVista('login-view');
    }
})();
