/* =====================================================================
   EduGate - Terminal de vigilancia / portería
   Depende de: qrcode.js, jsQR.js y edugate-store.js
   ===================================================================== */
(function () {
    'use strict';

    const E = window.EduGate;
    const $ = id => document.getElementById(id);
    const esc = E.esc;

    // Solo vigilancia (y administración) puede usar la terminal.
    const agente = E.requerirSesion(['vigilancia', 'admin']);
    if (!agente) return;

    let modo = 'Entrada';
    let sonidoActivo = true;
    let temporizadorReinicio = null;
    let audioCtx = null;
    let flujoCamara = null;
    let bucleCamara = null;
    let usuarioManual = null;
    let pestanaVigilancia = 'terminal';
    let filtroPresentes = '';

    /* ------------------------------------------------------------------ */
    /* Cabecera: reloj, punto de control, sesión                           */
    /* ------------------------------------------------------------------ */
    function actualizarReloj() {
        $('reloj').textContent = new Date().toLocaleTimeString('es-CO');
    }
    setInterval(actualizarReloj, 1000);
    actualizarReloj();

    const cfg = E.config();
    $('punto').innerHTML = cfg.puntos.map(p => '<option>' + esc(p) + '</option>').join('');
    $('agente').textContent = E.nombreCompleto(agente);

    function salir() {
        detenerCamara();
        E.cerrarSesion();
        window.location.href = window.EDUGATE_PHP ? window.EDUGATE_PHP.salida : 'index.html';
    }
    $('btn-salir').addEventListener('click', salir);
    // RF-036: cierre automático por inactividad.
    E.vigilarInactividad(cfg.inactividadMin, function () { E.cerrarSesion(); window.location.href = window.EDUGATE_PHP ? window.EDUGATE_PHP.salida : 'index.html'; });

    $('btn-sonido').addEventListener('click', function () {
        sonidoActivo = !sonidoActivo;
        this.setAttribute('aria-pressed', sonidoActivo ? 'true' : 'false');
        this.innerHTML = '<i class="fa-solid ' + (sonidoActivo ? 'fa-volume-high' : 'fa-volume-xmark') + '"></i>';
        if (sonidoActivo) tono('ok');
    });

    /* ------------------------------------------------------------------ */
    /* Sentido del punto de control                                        */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('.modo').forEach(function (b) {
        b.addEventListener('click', function () {
            modo = b.getAttribute('data-modo');
            document.querySelectorAll('.modo').forEach(x => {
                const act = x === b;
                x.classList.toggle('active', act);
                x.setAttribute('aria-pressed', act ? 'true' : 'false');
            });
            enfocarLector();
        });
    });

    /* ------------------------------------------------------------------ */
    /* Sonido diferenciado (RF-025)                                        */
    /* ------------------------------------------------------------------ */
    function tono(tipo) {
        if (!sonidoActivo) return;
        try {
            audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
            if (audioCtx.state === 'suspended') audioCtx.resume();
            const t0 = audioCtx.currentTime;
            const notas = tipo === 'ok' ? [[880, 0, 0.12], [1175, 0.14, 0.18]] : [[220, 0, 0.22], [165, 0.26, 0.34]];
            notas.forEach(function (n) {
                const o = audioCtx.createOscillator(), g = audioCtx.createGain();
                o.type = tipo === 'ok' ? 'sine' : 'square';
                o.frequency.value = n[0];
                g.gain.setValueAtTime(0.0001, t0 + n[1]);
                g.gain.exponentialRampToValueAtTime(0.22, t0 + n[1] + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, t0 + n[1] + n[2]);
                o.connect(g); g.connect(audioCtx.destination);
                o.start(t0 + n[1]); o.stop(t0 + n[1] + n[2] + 0.03);
            });
        } catch (e) { /* sin audio */ }
    }

    /* ------------------------------------------------------------------ */
    /* Vistas                                                              */
    /* ------------------------------------------------------------------ */
    function mostrarVista(nombre) {
        const standby = nombre === 'standby';
        $('standby-view').classList.toggle('active', standby);
        $('standby-view').classList.toggle('hidden', !standby);
        $('result-view').classList.toggle('active', !standby);
        $('result-view').classList.toggle('hidden', standby);
    }

    function reiniciarTerminal() {
        clearTimeout(temporizadorReinicio);
        mostrarVista('standby');
        enfocarLector();
    }
    $('btn-reset').addEventListener('click', reiniciarTerminal);

    function enfocarLector() {
        if (pestanaVigilancia !== 'terminal') return;
        if (document.querySelector('.modal.open')) return;
        if (!$('standby-view').classList.contains('active')) return;
        const a = document.activeElement;
        if (a && (a.tagName === 'SELECT' || a.tagName === 'TEXTAREA' || (a.tagName === 'INPUT' && a !== $('lector')))) return;
        if (a !== $('lector')) $('lector').focus({ preventScroll: true });
    }

    /* ------------------------------------------------------------------ */
    /* Resultado de la validación (RF-022 a RF-024, RF-039)                */
    /* ------------------------------------------------------------------ */
    function textoVehiculos(userId) {
        const v = E.vehiculosDe(userId);
        if (!v.length) return '<span class="sin-datos">Sin vehículo declarado</span>';
        return v.map(x => esc(x.tipo + ' · ' + (x.placa || 'sin placa') + ' · ' + x.color)).join('<br>');
    }
    function textoDispositivos(userId) {
        const d = E.dispositivosDe(userId);
        if (!d.length) return '<span class="sin-datos">Sin equipos declarados</span>';
        return d.map(x => esc(x.tipo + ' · ' + x.marca + ' ' + x.modelo + ' · Serial ' + x.serial)).join('<br>');
    }

    function mostrarResultado(r) {
        const banner = $('status-banner');
        const u = r.mostrarUsuario ? r.usuario : null;

        if (r.ok) {
            banner.className = 'status-banner success';
            $('status-icon').className = 'fa-solid fa-circle-check';
            $('status-text').textContent = 'ACCESO PERMITIDO · ' + r.tipo.toUpperCase();
            $('verif-photo').style.borderColor = 'var(--success)';
            $('error-message').classList.add('hidden');
        } else {
            banner.className = 'status-banner danger';
            $('status-icon').className = 'fa-solid fa-circle-xmark';
            $('status-text').textContent = 'ACCESO DENEGADO';
            $('verif-photo').style.borderColor = 'var(--danger)';
            $('error-motivo').textContent = r.motivo;
            $('error-message').classList.remove('hidden');
        }

        if (u) {
            $('verif-photo').src = E.fotoDe(u);
            $('verif-name').textContent = E.nombreCompleto(u);
            $('verif-doc-linea').textContent = u.tipoDoc + ': ' + Number(u.documento).toLocaleString('es-CO');
            $('verif-rol').textContent = u.rol.toUpperCase();
            $('verif-prog').textContent = u.programa;
            $('verif-vehiculos').innerHTML = textoVehiculos(u.id);
            $('verif-dispositivos').innerHTML = textoDispositivos(u.id);
            ['item-vehiculos', 'item-dispositivos'].forEach(id => $(id).classList.remove('hidden'));
        } else {
            $('verif-photo').src = E.avatar('?', '');
            $('verif-name').textContent = 'No identificado';
            $('verif-doc-linea').textContent = 'Sin datos del usuario';
            $('verif-rol').textContent = '—';
            $('verif-prog').textContent = '—';
            ['item-vehiculos', 'item-dispositivos'].forEach(id => $(id).classList.add('hidden'));
        }

        $('meta-lectura').textContent = 'Validado en ' + r.ms + ' ms · ' +
            new Date(r.entrada.ts).toLocaleTimeString('es-CO') + ' · ' + r.entrada.punto;

        mostrarVista('result');
        tono(r.ok ? 'ok' : 'error');
        renderUltimas();
        renderPresentesVigilancia();

        clearTimeout(temporizadorReinicio);
        if (r.ok) temporizadorReinicio = setTimeout(reiniciarTerminal, 7000);
    }

    /* ------------------------------------------------------------------ */
    /* Entradas de lectura: pistola, cámara, simulador, manual             */
    /* ------------------------------------------------------------------ */
    function validarCodigo(texto, metodo) {
        const limpio = String(texto || '').trim();
        if (!limpio) return;
        const r = E.procesarEscaneo({ texto: limpio, punto: $('punto').value, modo: modo, metodo: metodo });
        mostrarResultado(r);
    }

    // La pistola 2D funciona como un teclado: escribe el contenido del QR y envía Enter.
    $('form-lector').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const texto = $('lector').value;
        $('lector').value = '';
        validarCodigo(texto, 'QR');
    });
    $('lector').addEventListener('blur', function () { setTimeout(enfocarLector, 150); });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('button, select, input, summary, a, label, details, .modal')) enfocarLector();
    });
    // Si llega una lectura mientras se muestra un resultado, se procesa igual.
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if ($('modal-manual').classList.contains('open')) cerrarManual();
            else if ($('result-view').classList.contains('active')) reiniciarTerminal();
            return;
        }
        if (pestanaVigilancia !== 'terminal') return;
        const enCampo = e.target && /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName);
        if (!enCampo && !e.ctrlKey && !e.metaKey && !e.altKey && e.key.length === 1 && !document.querySelector('.modal.open')) {
            mostrarVista('standby');
            $('lector').focus();
        }
    });

    /* ---- Simulador ---- */
    function cargarSimulador() {
        const lista = E.usuarios().filter(u => u.perfil === 'usuario');
        const previo = $('sim-usuario').value;
        $('sim-usuario').innerHTML = lista.map(u =>
            '<option value="' + esc(u.id) + '">' + esc(E.nombreCompleto(u) + ' (' + u.rol + ')') + '</option>').join('');
        if (previo) $('sim-usuario').value = previo;
    }
    document.querySelectorAll('[data-sim]').forEach(function (b) {
        b.addEventListener('click', function () {
            const tipo = b.getAttribute('data-sim');
            const id = $('sim-usuario').value;
            let texto;
            if (tipo === 'desconocido') texto = 'CARNET-AJENO-9981-XYZ';
            else {
                if (!id) { E.toast('No hay usuarios para simular.', 'error'); return; }
                texto = E.tokenDePrueba(id, tipo);
            }
            validarCodigo(texto, 'Simulado');
        });
    });

    /* ---- Cámara (jsQR) ---- */
    function detenerCamara() {
        cancelAnimationFrame(bucleCamara);
        if (flujoCamara) { flujoCamara.getTracks().forEach(t => t.stop()); flujoCamara = null; }
        $('camara-panel').classList.add('hidden');
        $('camara-video').srcObject = null;
    }
    $('btn-camara-cerrar').addEventListener('click', function () { detenerCamara(); enfocarLector(); });

    $('btn-camara').addEventListener('click', function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof jsQR !== 'function') {
            E.toast('Este navegador no permite usar la cámara aquí. Usa el lector o el simulador.', 'error');
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (flujo) {
            flujoCamara = flujo;
            const video = $('camara-video');
            video.srcObject = flujo;
            video.play();
            $('camara-panel').classList.remove('hidden');
            const canvas = $('camara-canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
            let ultimo = '';
            (function leer() {
                if (!flujoCamara) return;
                if (video.readyState === video.HAVE_ENOUGH_DATA && video.videoWidth) {
                    const ancho = Math.min(640, video.videoWidth);
                    const alto = Math.round(video.videoHeight * (ancho / video.videoWidth));
                    canvas.width = ancho; canvas.height = alto;
                    ctx.drawImage(video, 0, 0, ancho, alto);
                    const datos = ctx.getImageData(0, 0, ancho, alto);
                    const codigo = jsQR(datos.data, ancho, alto, { inversionAttempts: 'dontInvert' });
                    if (codigo && codigo.data && codigo.data !== ultimo) {
                        ultimo = codigo.data;
                        detenerCamara();
                        validarCodigo(codigo.data, 'Cámara');
                        return;
                    }
                }
                bucleCamara = requestAnimationFrame(leer);
            })();
        }).catch(function () {
            E.toast('No se pudo abrir la cámara. Revisa los permisos del navegador.', 'error');
        });
    });

    /* ---- Registro manual por documento (RF-026, RF-027) ---- */
    function abrirManual() {
        usuarioManual = null;
        $('manual-doc').value = '';
        $('err-manual').textContent = '';
        $('manual-resultado').classList.add('hidden');
        $('manual-acciones').classList.add('hidden');
        $('modal-manual').classList.add('open');
        setTimeout(() => $('manual-doc').focus(), 30);
    }
    function cerrarManual() {
        $('modal-manual').classList.remove('open');
        enfocarLector();
    }
    $('btn-manual').addEventListener('click', abrirManual);
    $('manual-cerrar').addEventListener('click', cerrarManual);
    $('modal-manual').addEventListener('click', function (e) { if (e.target === this) cerrarManual(); });

    $('manual-doc').addEventListener('input', function () {
        const limpio = this.value.replace(/\D/g, '');
        if (limpio !== this.value) this.value = limpio;
        $('err-manual').textContent = '';
    });
    $('form-manual').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const doc = $('manual-doc').value.trim();
        const e = E.validarDocumento(doc);
        if (e) { $('err-manual').textContent = e; return; }
        const u = E.usuarioPorDocumento(doc);
        if (!u || u.perfil !== 'usuario') {
            $('err-manual').textContent = 'No hay un usuario con ese documento.';
            $('manual-resultado').classList.add('hidden');
            $('manual-acciones').classList.add('hidden');
            usuarioManual = null;
            return;
        }
        usuarioManual = u;
        $('manual-foto').src = E.fotoDe(u);
        $('manual-nombre').textContent = E.nombreCompleto(u);
        $('manual-detalle').textContent = u.rol + ' · ' + u.programa + ' · Estado: ' + u.estado;
        $('manual-resultado').classList.remove('hidden');
        $('manual-acciones').classList.remove('hidden');
    });
    document.querySelectorAll('[data-manual]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!usuarioManual) return;
            const r = E.procesarManual({
                documento: usuarioManual.documento, punto: $('punto').value,
                modo: b.getAttribute('data-manual'), metodo: 'Manual'
            });
            cerrarManual();
            mostrarResultado(r);
        });
    });

    /* ------------------------------------------------------------------ */
    /* Últimas lecturas                                                    */
    /* ------------------------------------------------------------------ */
    function renderUltimas() {
        const hoy = E.accesos().filter(a => E.esHoy(a.ts)).slice(-8).reverse();
        $('ultimas').innerHTML = hoy.map(a =>
            '<li><span class="u-hora">' + esc(E.hora(a.ts)) + '</span>' +
            '<span class="u-nombre">' + esc(a.nombre) + '<small>' + esc(a.tipo) + ' · ' + esc(a.metodo) + '</small></span>' +
            '<span class="u-estado ' + (a.resultado === 'Aprobado' ? 'ok' : 'error') + '">' + esc(a.resultado) + '</span></li>'
        ).join('');
        $('ultimas-vacio').classList.toggle('hidden', hoy.length !== 0);
    }

    /* ------------------------------------------------------------------ */
    /* Pestaña: Personas actualmente dentro de la sede                     */
    /* ------------------------------------------------------------------ */
    function obtenerPresentesConEntradaVigilancia() {
        const accesosOrdenados = E.accesos().slice();
        const presentesLista = E.presentes();

        return presentesLista.map(function (u) {
            let ultimaEntrada = null;
            for (let i = accesosOrdenados.length - 1; i >= 0; i--) {
                const a = accesosOrdenados[i];
                if (a.resultado === 'Aprobado' && a.tipo === 'Entrada' &&
                    (a.userId === u.id || (a.documento && String(a.documento).trim() === String(u.documento).trim()))) {
                    ultimaEntrada = a;
                    break;
                }
            }

            const ts = ultimaEntrada ? ultimaEntrada.ts : (u.activadoEn || u.creado || new Date().toISOString());
            return {
                documento: u.documento,
                nombre: E.nombreCompleto(u),
                rol: u.rol,
                programa: u.programa,
                punto: (ultimaEntrada && ultimaEntrada.punto) ? ultimaEntrada.punto : '—',
                metodo: (ultimaEntrada && ultimaEntrada.metodo) ? ultimaEntrada.metodo : '',
                entradaTs: ts
            };
        }).sort(function (a, b) {
            return new Date(b.entradaTs) - new Date(a.entradaTs);
        });
    }

    function renderPresentesVigilancia() {
        const todosDentro = obtenerPresentesConEntradaVigilancia();
        const badge = $('vig-badge-presentes');
        if (badge) badge.textContent = String(todosDentro.length);

        const tbody = $('vig-tbody-presentes');
        const totalEl = $('vig-total-presentes');
        const subEl = $('vig-sub-presentes');
        const vacioEl = $('vig-vacio-presentes');
        if (!tbody || !totalEl) return;

        const q = filtroPresentes.toLowerCase();
        const filtrados = !q ? todosDentro : todosDentro.filter(function (item) {
            return [item.documento, item.nombre, item.rol, item.programa, item.punto, E.hora(item.entradaTs)]
                .join(' ').toLowerCase().indexOf(q) !== -1;
        });

        totalEl.textContent = filtrados.length.toLocaleString('es-CO');
        if (subEl) {
            subEl.textContent = q
                ? ('Mostrando ' + filtrados.length + ' de ' + todosDentro.length + ' dentro de la sede')
                : (todosDentro.length === 1 ? '1 persona dentro de la sede' : todosDentro.length + ' personas dentro de la sede');
        }

        tbody.innerHTML = filtrados.map(function (item) {
            return '<tr>' +
                '<td>' + esc(item.documento) + '</td>' +
                '<td><strong>' + esc(item.nombre) + '</strong><small>' + esc(item.rol) + '</small></td>' +
                '<td>' + esc(item.programa) + '</td>' +
                '<td>' + esc(item.punto) + (item.metodo ? '<small>' + esc(item.metodo) + '</small>' : '') + '</td>' +
                '<td><strong>' + esc(E.hora(item.entradaTs)) + '</strong><small>' + esc(E.fechaHora(item.entradaTs)) + '</small></td>' +
                '</tr>';
        }).join('');

        if (vacioEl) vacioEl.classList.toggle('hidden', filtrados.length > 0);
    }

    function cambiarPestanaVigilancia(nombre) {
        pestanaVigilancia = nombre === 'presentes' ? 'presentes' : 'terminal';
        const esPresentes = pestanaVigilancia === 'presentes';

        const panelTerm = $('vig-panel-terminal');
        const panelPres = $('vig-panel-presentes');
        if (panelTerm) panelTerm.classList.toggle('hidden', esPresentes);
        if (panelPres) panelPres.classList.toggle('hidden', !esPresentes);

        document.querySelectorAll('[data-vig-tab]').forEach(function (btn) {
            const act = btn.getAttribute('data-vig-tab') === pestanaVigilancia;
            btn.classList.toggle('active', act);
            btn.setAttribute('aria-selected', act ? 'true' : 'false');
        });

        if (esPresentes) {
            renderPresentesVigilancia();
        } else {
            enfocarLector();
        }
    }

    document.querySelectorAll('[data-vig-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            cambiarPestanaVigilancia(btn.getAttribute('data-vig-tab'));
        });
    });

    const inputBuscarPresentes = $('vig-buscar-presentes');
    if (inputBuscarPresentes) {
        inputBuscarPresentes.addEventListener('input', function () {
            filtroPresentes = this.value.trim();
            renderPresentesVigilancia();
        });
    }

    // Mantiene la lista al día si otra pestaña modifica los datos.
    window.addEventListener('storage', function () {
        cargarSimulador();
        renderUltimas();
        renderPresentesVigilancia();
    });

    /* ------------------------------------------------------------------ */
    /* Arranque                                                            */
    /* ------------------------------------------------------------------ */
    cargarSimulador();
    renderUltimas();
    renderPresentesVigilancia();
    enfocarLector();
})();