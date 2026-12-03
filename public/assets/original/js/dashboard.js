/* =====================================================================
   EduGate - Panel de administración
   Depende de: qrcode.js y edugate-store.js
   ===================================================================== */
(function () {
    'use strict';

    const E = window.EduGate;
    const $ = id => document.getElementById(id);
    const esc = E.esc;

    // Solo el administrador puede entrar a este panel.
    const admin = E.requerirSesion(['admin']);
    if (!admin) return;

    let vistaActual = 'dashboard';
    let filtro = '';
    let resolverConfirmacion = null;

    const norm = s => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    function coincide() {
        if (!filtro) return true;
        return norm(Array.prototype.join.call(arguments, ' ')).indexOf(filtro) !== -1;
    }
    const plural = (n, uno, varios) => n + ' ' + (n === 1 ? uno : varios);

    /* ------------------------------------------------------------------ */
    /* Modales                                                             */
    /* ------------------------------------------------------------------ */
    function abrirModal(id) { $(id).classList.add('open'); }
    function cerrarModal(id) { $(id).classList.remove('open'); }
    document.addEventListener('click', function (e) {
        const c = e.target.closest('[data-cerrar]');
        if (c) cerrarModal(c.getAttribute('data-cerrar'));
        if (e.target.classList && e.target.classList.contains('modal')) {
            if (e.target.id === 'modal-confirmar' && resolverConfirmacion) resolverConfirmacion(false);
            cerrarModal(e.target.id);
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (resolverConfirmacion) resolverConfirmacion(false);
        document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
    });

    function confirmar(titulo, mensaje, textoBoton) {
        $('confirmar-titulo').textContent = titulo;
        $('confirmar-mensaje').textContent = mensaje;
        $('confirmar-si').textContent = textoBoton || 'Confirmar';
        abrirModal('modal-confirmar');
        return new Promise(function (resolve) {
            resolverConfirmacion = function (v) { resolverConfirmacion = null; cerrarModal('modal-confirmar'); resolve(v); };
        });
    }
    $('confirmar-si').addEventListener('click', () => resolverConfirmacion && resolverConfirmacion(true));
    $('confirmar-no').addEventListener('click', () => resolverConfirmacion && resolverConfirmacion(false));

    function mostrarInfo(titulo, html) {
        $('info-titulo').textContent = titulo;
        $('info-cuerpo').innerHTML = html;
        abrirModal('modal-info');
    }

    function setError(id, mensaje) {
        const e = $('err-' + id), c = $(id);
        if (e) e.textContent = mensaje || '';
        if (c) c.classList.toggle('invalido', !!mensaje);
    }
    function limpiarErrores(form) {
        form.querySelectorAll('.field-error').forEach(e => { e.textContent = ''; });
        form.querySelectorAll('.invalido').forEach(c => c.classList.remove('invalido'));
    }

    /* ------------------------------------------------------------------ */
    /* Navegación                                                          */
    /* ------------------------------------------------------------------ */
    function mostrarVista(nombre) {
        if (!$('vista-' + nombre)) nombre = 'dashboard';
        vistaActual = nombre;
        document.querySelectorAll('.vista').forEach(v => v.classList.toggle('active', v.id === 'vista-' + nombre));
        document.querySelectorAll('#nav-links li').forEach(li => {
            li.classList.toggle('active', li.querySelector('a').getAttribute('data-vista') === nombre);
        });
        renderVista();
    }
    document.querySelectorAll('#nav-links a').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            history.replaceState(null, '', '#' + a.getAttribute('data-vista'));
            mostrarVista(a.getAttribute('data-vista'));
        });
    });
    $('buscador').addEventListener('input', function () {
        filtro = norm(this.value.trim());
        renderVista();
    });
    $('btn-salir').addEventListener('click', function () {
        E.cerrarSesion();
        window.location.href = window.EDUGATE_PHP ? window.EDUGATE_PHP.salida : 'index.html';
    });

    /* ------------------------------------------------------------------ */
    /* Render general                                                      */
    /* ------------------------------------------------------------------ */    
    function renderVista() {
        renderInsignias();
        const fn = {
            dashboard: renderDashboard, presentes: renderPresentes, usuarios: renderUsuarios, carnes: renderCarnes, reportes: renderReportes,
            activos: renderActivos, sede: renderSede, auditoria: renderAuditoria, configuracion: renderConfig
        }[vistaActual];
        if (fn) fn();
    }
    function renderInsignias() {
        const pend = E.reportes().filter(r => r.estado === 'Pendiente').length;
        const b = $('nav-badge-reportes');
        b.textContent = pend;
        b.classList.toggle('hidden', pend === 0);
    }
    function vacio(idVacio, hayFilas) { $(idVacio).classList.toggle('hidden', hayFilas); }

    function badgeEstado(estado) {
        const clase = estado === 'Activo' ? 'ok' : estado === 'Inactivo' ? 'neutro' : estado === 'Sancionado' ? 'aviso' : 'error';
        return '<span class="badge-status ' + clase + '">' + esc(estado) + '</span>';
    }

    /* ------------------------------------------------------------------ */
    /* Dashboard                                                           */
    /* ------------------------------------------------------------------ */
    function renderDashboard() {
        const cfg = E.config();
        const accesos = E.accesos();
        const usuarios = E.usuarios();

        const hoy = accesos.filter(a => E.esHoy(a.ts) && a.resultado === 'Aprobado').length;
        $('m-accesos').textContent = hoy.toLocaleString('es-CO');
        $('m-activos').textContent = usuarios.filter(u => u.estado === 'Activo').length.toLocaleString('es-CO');
        const pend = E.reportes().filter(r => r.estado === 'Pendiente').length;
        $('m-reportes').textContent = pend + (pend === 1 ? ' Pendiente' : ' Pendientes');

        const dentro = E.presentes();
        $('m-presentes').textContent = dentro.length;
        const porRol = {};
        dentro.forEach(u => { porRol[u.rol] = (porRol[u.rol] || 0) + 1; });
        const etiquetas = { Estudiante: ['estudiante', 'estudiantes'], Docente: ['docente', 'docentes'], Administrativo: ['administrativo', 'administrativos'] };
        const partes = Object.keys(porRol).map(r => plural(porRol[r], (etiquetas[r] || [r.toLowerCase(), r.toLowerCase()])[0], (etiquetas[r] || [r, r.toLowerCase()])[1]));
        $('m-presentes-roles').textContent = partes.length ? partes.join(' · ') : 'Nadie dentro de la sede';

        $('titulo-accesos').textContent = 'Últimos Accesos (' + cfg.institucion + ')';
        const filas = accesos.slice().reverse()
            .filter(a => coincide(a.documento, a.nombre, a.programa, a.rol, a.punto, a.resultado, a.tipo))
            .slice(0, filtro ? 60 : 15);
        $('access-table-body').innerHTML = filas.map(a =>
            '<tr><td>' + esc(a.documento) + '</td>' +
            '<td><strong>' + esc(a.nombre) + '</strong></td>' +
            '<td>' + esc(a.programa) + '<span class="sub-linea">' + esc(a.rol) + '</span></td>' +
            '<td>' + esc(E.fechaHora(a.ts)) + '</td>' +
            '<td>' + esc(a.tipo) + '<span class="sub-linea">' + esc(a.metodo) + '</span></td>' +
            '<td>' + esc(a.punto) + '</td>' +
            '<td><span class="badge-status ' + (a.resultado === 'Aprobado' ? 'ok' : 'error') + '">' + esc(a.resultado) + '</span>' +
            (a.motivo ? '<span class="sub-linea">' + esc(a.motivo) + '</span>' : '') + '</td></tr>'
        ).join('');
        vacio('vacio-accesos', filas.length > 0);
    }

    /* Genera y descarga un archivo de Excel (.xls) con título, fecha, total y tabla. */
    function descargarExcel(nombreBase, titulo, cabeceras, filas) {
        const ahora = new Date();
        const n = cabeceras.length;
        const texto = '<td style="mso-number-format:\'\\@\'">';
        let html = '<table border="1">';
        html += '<tr><th colspan="' + n + '">' + esc(titulo) + '</th></tr>';
        html += '<tr><td colspan="' + n + '">Generado: ' + esc(ahora.toLocaleDateString('es-CO') + ' ' + ahora.toLocaleTimeString('es-CO')) + '</td></tr>';
        html += '<tr><td colspan="' + n + '">Total de registros: ' + filas.length + '</td></tr>';
        html += '<tr>' + cabeceras.map(function (c) { return '<th>' + esc(c) + '</th>'; }).join('') + '</tr>';
        filas.forEach(function (fila) {
            html += '<tr>' + fila.map(function (v) {
                return texto + esc(v === null || v === undefined ? '' : v) + '</td>';
            }).join('') + '</tr>';
        });
        html += '</table>';
        E.descargar(nombreBase + '_' + ahora.toISOString().slice(0, 10) + '.xls', html, 'application/vnd.ms-excel;charset=utf-8');
    }

    $('btn-exportar').addEventListener('click', function () {
        const filas = E.accesos().slice().reverse().map(function (a) {
            const d = new Date(a.ts);
            return [d.toLocaleDateString('es-CO'), d.toLocaleTimeString('es-CO'), a.documento, a.nombre, a.rol, a.programa, a.punto, a.tipo, a.resultado, a.motivo, a.metodo];
        });
        descargarExcel('accesos', 'Historial de accesos',
            ['Fecha', 'Hora', 'Documento', 'Nombre', 'Rol', 'Programa', 'Punto', 'Movimiento', 'Resultado', 'Motivo', 'Método'], filas);
        E.toast('Se descargó el historial de accesos.');
    });

    /* ------------------------------------------------------------------ */
    /* Personas actualmente dentro de la sede                             */
    /* ------------------------------------------------------------------ */
    function obtenerPresentesConEntrada() {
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
                usuario: u,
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

    function renderPresentes() {
        const tbody = $('tbody-presentes');
        const contador = $('total-presentes-lista');
        const subtitulo = $('sub-presentes-lista');
        if (!tbody || !contador) return;

        const todosDentro = obtenerPresentesConEntrada();
        const filtrados = todosDentro.filter(function (item) {
            return coincide(item.documento, item.nombre, item.rol, item.programa, item.punto, E.hora(item.entradaTs));
        });

        contador.textContent = filtrados.length.toLocaleString('es-CO');
        if (subtitulo) {
            subtitulo.textContent = filtro
                ? ('Mostrando ' + filtrados.length + ' de ' + todosDentro.length + ' dentro de la sede')
                : (todosDentro.length === 1 ? '1 persona dentro de la sede' : todosDentro.length + ' personas dentro de la sede');
        }

        tbody.innerHTML = filtrados.map(function (item) {
            return '<tr>' +
                '<td>' + esc(item.documento) + '</td>' +
                '<td><div class="celda-usuario"><img src="' + esc(E.fotoDe(item.usuario)) + '" alt=""><div><strong>' + esc(item.nombre) + '</strong><small>' + esc(item.rol) + '</small></div></div></td>' +
                '<td>' + esc(item.programa) + '</td>' +
                '<td>' + esc(item.punto) + (item.metodo ? '<span class="sub-linea">' + esc(item.metodo) + '</span>' : '') + '</td>' +
                '<td><strong>' + esc(E.hora(item.entradaTs)) + '</strong><span class="sub-linea">' + esc(E.fechaHora(item.entradaTs)) + '</span></td>' +
                '</tr>';
        }).join('');

        vacio('vacio-presentes', filtrados.length > 0);
    }

    /* Reporte en Excel de las personas que están dentro de la sede ahora */
    const btnExportPresentes = $('btn-exportar-presentes');
    if (btnExportPresentes) {
        btnExportPresentes.addEventListener('click', function () {
            const dentro = obtenerPresentesConEntrada();
            if (!dentro.length) {
                E.toast('No hay personas dentro de la sede para exportar.');
                return;
            }
            const filas = dentro.map(function (p) {
                return [p.documento, p.nombre, p.rol, p.programa, p.punto, p.metodo,
                    new Date(p.entradaTs).toLocaleDateString('es-CO'), E.hora(p.entradaTs)];
            });
            descargarExcel('personas_en_sede', 'Personas dentro de la sede',
                ['Documento', 'Nombre', 'Rol', 'Programa / Área', 'Punto de entrada', 'Método', 'Fecha de entrada', 'Hora de entrada'], filas);
            E.toast('Se descargó el reporte de personas dentro de la sede.');
        });
    }

    /* ------------------------------------------------------------------ */
    /* Gestión de usuarios (RF-003 a RF-008)                               */
    /* ------------------------------------------------------------------ */
    function renderUsuarios() {
        const filas = E.usuarios().filter(u => coincide(u.documento, E.nombreCompleto(u), u.rol, u.programa, u.estado, u.correo));
        $('tbody-usuarios').innerHTML = filas.map(function (u) {
            const propio = u.id === admin.id;
            const opciones = E.ESTADOS.map(s => '<option' + (s === u.estado ? ' selected' : '') + '>' + s + '</option>').join('');
            return '<tr><td>' + esc(u.documento) + '</td>' +
                '<td><div class="celda-usuario"><img src="' + esc(E.fotoDe(u)) + '" alt=""><div><strong>' + esc(E.nombreCompleto(u)) + '</strong><small>' + esc(u.correo) + '</small></div></div></td>' +
                '<td>' + esc(u.rol) + '</td><td>' + esc(u.programa) + '</td>' +
                '<td><select class="select-estado" data-estado="' + esc(u.id) + '" aria-label="Estado de ' + esc(E.nombreCompleto(u)) + '"' + (propio ? ' disabled title="No puedes cambiar tu propio estado"' : '') + '>' + opciones + '</select>' +
                (!u.activadoEn && u.estado === 'Inactivo' ? '<span class="sub-linea">Se activa al primer ingreso</span>' : '') + '</td>' +
                '<td><div class="fila-acciones"><button class="btn-mini" data-ver="' + esc(u.id) + '">Ver carné</button>' +
                '<button class="btn-mini" data-editar="' + esc(u.id) + '">Editar</button></div></td></tr>';
        }).join('');
        vacio('vacio-usuarios', filas.length > 0);
    }

    $('tbody-usuarios').addEventListener('change', function (e) {
        const sel = e.target.closest('[data-estado]');
        if (!sel) return;
        const r = E.cambiarEstado(sel.getAttribute('data-estado'), sel.value);
        if (r.ok) E.toast('Estado actualizado a ' + sel.value + '.');
        else E.toast(r.error, 'error');
        renderVista();
    });
    $('tbody-usuarios').addEventListener('click', function (e) {
        const ver = e.target.closest('[data-ver]');
        const ed = e.target.closest('[data-editar]');
        if (ver) abrirCarnet(ver.getAttribute('data-ver'));
        if (ed) abrirFormUsuario(ed.getAttribute('data-editar'));
    });

    function prepararFormUsuario() {
        $('usr-lista-programas').innerHTML = E.config().programas.map(p => '<option value="' + esc(p) + '">').join('');
    }
    function abrirFormUsuario(id) {
        const form = $('form-usuario');
        form.reset();
        limpiarErrores(form);
        prepararFormUsuario();
        $('usr-id').value = id || '';
        const edicion = !!id;
        $('titulo-usuario').textContent = edicion ? 'Editar usuario' : 'Nuevo usuario';
        $('usr-guardar').textContent = edicion ? 'Guardar cambios' : 'Crear usuario';
        $('usr-nota-pass').classList.toggle('hidden', edicion);
        $('usr-tipoDoc').disabled = edicion;
        $('usr-documento').disabled = edicion;
        $('usr-rol').disabled = false;
        Array.from($('usr-rol').querySelectorAll('[data-temp]')).forEach(o => o.remove());
        if (edicion) {
            const u = E.usuarioPorId(id);
            if (!u) return;
            $('usr-tipoDoc').value = u.tipoDoc;
            $('usr-documento').value = u.documento;
            $('usr-nombres').value = u.nombres;
            $('usr-apellidos').value = u.apellidos;
            if (E.ROLES_COMUNIDAD.indexOf(u.rol) === -1) {
                const op = document.createElement('option');
                op.textContent = u.rol; op.setAttribute('data-temp', '1');
                $('usr-rol').appendChild(op);
                $('usr-rol').disabled = true;
            }
            $('usr-rol').value = u.rol;
            $('usr-programa').value = u.programa;
            $('usr-correo').value = u.correo;
        }
        abrirModal('modal-usuario');
        setTimeout(() => (edicion ? $('usr-nombres') : $('usr-documento')).focus(), 30);
    }
    $('btn-nuevo-usuario').addEventListener('click', () => abrirFormUsuario(null));
    $('usr-documento').addEventListener('input', function () {
        const limpio = this.value.replace(/\D/g, '');
        if (limpio !== this.value) { this.value = limpio; setError('usr-documento', 'Solo se permiten números.'); }
        else setError('usr-documento', '');
    });

    function passwordTemporal(documento) {
        return 'Edu#' + String(documento).slice(-4);
    }

    $('form-usuario').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const form = ev.target;
        limpiarErrores(form);
        const id = $('usr-id').value;

        if (!id) {
            const datos = {
                tipoDoc: $('usr-tipoDoc').value, documento: $('usr-documento').value.trim(),
                nombres: $('usr-nombres').value, apellidos: $('usr-apellidos').value,
                rol: $('usr-rol').value, programa: $('usr-programa').value, correo: $('usr-correo').value,
                password: ''
            };
            datos.password = passwordTemporal(datos.documento);
            const r = E.crearUsuario(datos);
            if (!r.ok) {
                const campo = r.campo && $('err-usr-' + r.campo) ? 'usr-' + r.campo : '';
                if (campo) { setError(campo, r.error); $(campo).focus(); } else E.toast(r.error, 'error');
                return;
            }
            cerrarModal('modal-usuario');
            mostrarInfo('Usuario creado',
                '<p><strong>' + esc(E.nombreCompleto(r.usuario)) + '</strong> ya tiene su carné digital.</p>' +
                '<p>Contraseña temporal: <code>' + esc(datos.password) + '</code></p>' +
                '<p>Su carné está <strong>Inactivo</strong> y pasará a <strong>Activo</strong> cuando ingrese al portal por primera vez.</p>' +
                '<p>Compártela por un canal seguro. La persona puede cambiarla desde «¿Olvidaste tu contraseña?» en el portal.</p>');
        } else {
            const nombres = $('usr-nombres').value, apellidos = $('usr-apellidos').value;
            const programa = $('usr-programa').value.trim(), correo = $('usr-correo').value.trim().toLowerCase();
            if (!E.validarNombre(nombres)) { setError('usr-nombres', 'Ingresa los nombres (solo letras).'); return; }
            if (!E.validarNombre(apellidos)) { setError('usr-apellidos', 'Ingresa los apellidos (solo letras).'); return; }
            if (programa.length < 2) { setError('usr-programa', 'Ingresa el programa, área o dependencia.'); return; }
            if (!E.validarCorreo(correo)) { setError('usr-correo', 'Ingresa un correo válido.'); return; }
            if (E.usuarios().some(u => u.correo === correo && u.id !== id)) { setError('usr-correo', 'Ya existe un usuario con ese correo.'); return; }
            const cambios = { nombres: nombres.trim(), apellidos: apellidos.trim(), programa: programa, correo: correo };
            if (!$('usr-rol').disabled) cambios.rol = $('usr-rol').value;
            const r = E.actualizarUsuario(id, cambios);
            if (!r.ok) { E.toast(r.error, 'error'); return; }
            E.auditar('Edición de usuario', E.nombreCompleto(r.usuario) + ' (doc. ' + r.usuario.documento + ')');
            cerrarModal('modal-usuario');
            E.toast('Datos del usuario actualizados.');
        }
        renderVista();
    });

    /* ---- Carga masiva por CSV (RF-004) ---- */
    function parseCSV(texto) {
        texto = texto.replace(/^\ufeff/, '');
        const primera = texto.split(/\r?\n/)[0] || '';
        const delim = (primera.match(/;/g) || []).length > (primera.match(/,/g) || []).length ? ';' : ',';
        const filas = [];
        let fila = [], campo = '', comillas = false;
        for (let i = 0; i < texto.length; i++) {
            const c = texto[i];
            if (comillas) {
                if (c === '"') { if (texto[i + 1] === '"') { campo += '"'; i++; } else comillas = false; }
                else campo += c;
            } else if (c === '"') comillas = true;
            else if (c === delim) { fila.push(campo); campo = ''; }
            else if (c === '\n' || c === '\r') {
                if (c === '\r' && texto[i + 1] === '\n') i++;
                fila.push(campo); campo = '';
                if (fila.some(x => x.trim() !== '')) filas.push(fila);
                fila = [];
            } else campo += c;
        }
        fila.push(campo);
        if (fila.some(x => x.trim() !== '')) filas.push(fila);
        return filas;
    }

    /* Plantilla de carga masiva en Excel (.xlsx) */
    $('btn-plantilla').addEventListener('click', function () {
        if (!window.XLSX) { E.toast('No se pudo cargar la librería de Excel. Revisa tu conexión a internet.', 'error'); return; }
        const encabezado = ['tipo_doc', 'documento', 'nombres', 'apellidos', 'rol', 'programa', 'correo'];
        const ws = XLSX.utils.aoa_to_sheet([
            encabezado,
            ['CC', '1001234567', 'Laura Camila', 'Gómez Pérez', 'Estudiante', 'Gestión Administrativa', 'laura.gomez@institucion.edu.co'],
            ['TI', '1109876543', 'Juan David', 'Ruiz Mora', 'Estudiante', 'Contabilidad y Finanzas', 'juan.ruiz@institucion.edu.co']
        ]);
        ws['!cols'] = [{ wch: 10 }, { wch: 16 }, { wch: 22 }, { wch: 22 }, { wch: 16 }, { wch: 30 }, { wch: 36 }];
        const ayuda = XLSX.utils.aoa_to_sheet([
            ['Instrucciones de la carga masiva'],
            ['1. Llena los datos en la hoja "Usuarios", una persona por fila, sin cambiar los encabezados.'],
            ['2. Borra las dos filas de ejemplo antes de subir el archivo.'],
            ['3. Guarda el archivo como Excel (.xlsx) y súbelo con el botón "Carga masiva (Excel)".'],
            [],
            ['Tipos de documento válidos: CC, TI, CE, PPT'],
            ['Roles válidos: ' + E.ROLES_COMUNIDAD.join(', ')]
        ]);
        ayuda['!cols'] = [{ wch: 100 }];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Usuarios');
        XLSX.utils.book_append_sheet(wb, ayuda, 'Instrucciones');
        XLSX.writeFile(wb, 'plantilla_carga_masiva.xlsx');
        E.toast('Se descargó la plantilla de carga masiva en Excel.');
    });

    /* Procesa las filas leídas del archivo (la primera fila es el encabezado) */
    function procesarCargaMasiva(filas, nombreArchivo) {
        if (filas.length < 2) { mostrarInfo('Carga masiva', '<p>El archivo está vacío o solo tiene encabezados. Descarga la plantilla para ver el formato.</p>'); return; }
        const enc = filas[0].map(h => norm(h).trim().replace(/\s+/g, '_'));
        const necesarias = ['tipo_doc', 'documento', 'nombres', 'apellidos', 'rol', 'programa', 'correo'];
        const faltan = necesarias.filter(c => enc.indexOf(c) === -1);
        if (faltan.length) { mostrarInfo('Carga masiva', '<p>Faltan columnas en el encabezado: <code>' + esc(faltan.join(', ')) + '</code>.</p>'); return; }
        const col = n => enc.indexOf(n);
        let creados = 0;
        const errores = [];
        filas.slice(1).forEach(function (f, i) {
            const g = n => String(f[col(n)] === undefined || f[col(n)] === null ? '' : f[col(n)]).trim();
            const rolTxt = norm(g('rol'));
            const rol = E.ROLES_COMUNIDAD.find(r => norm(r) === rolTxt) || '';
            const datos = {
                tipoDoc: g('tipo_doc').toUpperCase(), documento: g('documento'), nombres: g('nombres'),
                apellidos: g('apellidos'), rol: rol, programa: g('programa'), correo: g('correo'),
                password: passwordTemporal(g('documento').replace(/\D/g, '').padStart(4, '0'))
            };
            const r = E.crearUsuario(datos, { auditar: false });
            if (r.ok) creados++;
            else errores.push('Fila ' + (i + 2) + ': ' + r.error);
        });
        E.auditar('Carga masiva de usuarios', creados + ' creados, ' + errores.length + ' con error (archivo ' + nombreArchivo + ')');
        let html = '<p><strong>' + plural(creados, 'usuario creado', 'usuarios creados') + '</strong>' +
            (errores.length ? ' y ' + plural(errores.length, 'fila rechazada', 'filas rechazadas') : '') + '.</p>';
        if (creados) html += '<p>Contraseña temporal de cada usuario: <code>Edu#</code> + los últimos 4 dígitos de su documento. Cada carné se activa cuando la persona ingresa por primera vez al portal.</p>';
        if (errores.length) {
            html += '<ul>' + errores.slice(0, 8).map(x => '<li>' + esc(x) + '</li>').join('') + '</ul>';
            if (errores.length > 8) html += '<p>…y ' + (errores.length - 8) + ' más.</p>';
        }
        mostrarInfo('Resultado de la carga masiva', html);
        renderVista();
    }

    $('btn-csv').addEventListener('click', () => $('input-csv').click());
    $('input-csv').addEventListener('change', function () {
        const archivo = this.files && this.files[0];
        this.value = '';
        if (!archivo) return;
        const esCSV = /\.csv$/i.test(archivo.name);
        if (!esCSV && !window.XLSX) { E.toast('No se pudo cargar la librería de Excel. Revisa tu conexión a internet.', 'error'); return; }

        const lector = new FileReader();
        lector.onerror = () => E.toast('No se pudo leer el archivo.', 'error');
        lector.onload = function () {
            let filas;
            try {
                if (esCSV) {
                    filas = parseCSV(String(lector.result));
                } else {
                    const libro = XLSX.read(lector.result, { type: 'array' });
                    const hoja = libro.Sheets[libro.SheetNames[0]];
                    filas = XLSX.utils.sheet_to_json(hoja, { header: 1, raw: false, defval: '' })
                        .map(f => f.map(c => String(c).trim()))
                        .filter(f => f.some(c => c !== ''));
                }
            } catch (err) {
                mostrarInfo('Carga masiva', '<p>No se pudo leer el archivo. Usa un Excel (.xlsx) con el formato de la plantilla.</p>');
                return;
            }
            procesarCargaMasiva(filas, archivo.name);
        };
        if (esCSV) lector.readAsText(archivo, 'UTF-8');
        else lector.readAsArrayBuffer(archivo);
    });

    /* ------------------------------------------------------------------ */
    /* Emisión de carnés                                                   */
    /* ------------------------------------------------------------------ */
    function renderCarnes() {
        const filas = E.usuarios().filter(u => coincide(u.documento, E.nombreCompleto(u), u.rol, u.estado));
        $('tbody-carnes').innerHTML = filas.map(function (u) {
            const activacion = u.activadoEn
                ? '<span class="badge-status ok">Activado</span><span class="sub-linea">' + esc(E.fechaHora(u.activadoEn)) + '</span>'
                : '<span class="badge-status neutro">Pendiente</span><span class="sub-linea">Se activa al primer ingreso</span>';
            return '<tr><td><div class="celda-usuario"><img src="' + esc(E.fotoDe(u)) + '" alt=""><div><strong>' + esc(E.nombreCompleto(u)) + '</strong><small>' + esc(u.rol) + ' · ' + esc(u.documento) + '</small></div></div></td>' +
                '<td>' + badgeEstado(u.estado) + '</td>' +
                '<td>' + esc(E.mesAnio(u.validoHasta)) + '</td>' +
                '<td>' + activacion + '</td>' +
                '<td><div class="fila-acciones"><button class="btn-mini" data-ver="' + esc(u.id) + '">Ver carné</button>' +
                '<button class="btn-mini peligro" data-reemitir="' + esc(u.id) + '">Reemitir QR</button></div></td></tr>';
        }).join('');
        vacio('vacio-carnes', filas.length > 0);
    }
    $('tbody-carnes').addEventListener('click', function (e) {
        const ver = e.target.closest('[data-ver]');
        const ree = e.target.closest('[data-reemitir]');
        if (ver) abrirCarnet(ver.getAttribute('data-ver'));
        if (ree) {
            const u = E.usuarioPorId(ree.getAttribute('data-reemitir'));
            confirmar('Reemitir código QR', 'El código QR actual de ' + E.nombreCompleto(u) + ' dejará de funcionar y la persona tendrá uno nuevo en su carné.', 'Reemitir').then(function (ok) {
                if (!ok) return;
                E.reemitirQR(u.id);
                E.auditar('QR reemitido', E.nombreCompleto(u) + ' (doc. ' + u.documento + ')');
                E.toast('Se emitió un nuevo código QR.');
                renderVista();
            });
        }
    });

    function abrirCarnet(id) {
        const u = E.usuarioPorId(id);
        if (!u) return;
        const cfg = E.config();
        const activo = u.estado === 'Activo';
        const qr = activo
            ? E.qrSvg(E.codigoQR(u.id))
            : '<div class="cp-bloq"><i class="fa-solid fa-lock"></i><span>QR no disponible</span></div>';
        $('carnet-preview').innerHTML =
            '<div class="cp-card"><div class="cp-estado ' + (activo ? 'ok' : 'bloqueado') + '">' + (activo ? 'CARNÉ ACTIVO' : 'CARNÉ ' + esc(u.estado.toUpperCase())) + '</div>' +
            '<div class="cp-head"><h4>' + esc(cfg.institucion.toUpperCase()) + '</h4><span class="cp-tag">' + esc(u.rol.toUpperCase()) + '</span></div>' +
            '<div class="cp-body"><img class="cp-foto" src="' + esc(E.fotoDe(u)) + '" alt="Foto de ' + esc(E.nombreCompleto(u)) + '">' +
            '<h5>' + esc(E.nombreCompleto(u)) + '</h5>' +
            '<p><strong>' + esc(u.tipoDoc) + ': ' + esc(Number(u.documento).toLocaleString('es-CO')) + '</strong></p>' +
            '<p>' + esc(u.programa) + '</p><p>' + esc(u.correo) + '</p>' +
            '<div class="cp-qr">' + qr + '</div>' +
            '<p style="margin-top:10px;font-size:.8rem">Válido hasta: ' + esc(E.mesAnio(u.validoHasta)) + '</p></div></div>';
        abrirModal('modal-carnet');
    }

    /* ------------------------------------------------------------------ */
    /* Reportes de pérdida (RF-012)                                        */
    /* ------------------------------------------------------------------ */
    function renderReportes() {
        const lista = E.reportes().slice().sort(function (a, b) {
            if (a.estado !== b.estado) return a.estado === 'Pendiente' ? -1 : 1;
            return a.ts < b.ts ? 1 : -1;
        }).filter(function (r) {
            const u = E.usuarioPorId(r.userId);
            return coincide(E.nombreCompleto(u), u && u.documento, r.descripcion, r.estado);
        });
        $('tbody-reportes').innerHTML = lista.map(function (r) {
            const u = E.usuarioPorId(r.userId) || {};
            const pend = r.estado === 'Pendiente';
            return '<tr><td>' + esc(E.fechaHora(r.ts)) + '</td>' +
                '<td><strong>' + esc(E.nombreCompleto(u)) + '</strong><span class="sub-linea">' + esc(u.documento || '') + '</span></td>' +
                '<td>' + esc(r.descripcion) + '</td>' +
                '<td><span class="badge-status ' + (pend ? 'aviso' : 'ok') + '">' + esc(r.estado) + '</span>' + (r.resolucion ? '<span class="sub-linea">' + esc(r.resolucion) + '</span>' : '') + '</td>' +
                '<td>' + (pend
                    ? '<div class="fila-acciones"><button class="btn-mini ok" data-reactivar="' + esc(r.id) + '">Reactivar carné</button><button class="btn-mini" data-mantener="' + esc(r.id) + '">Mantener bloqueado</button></div>'
                    : '—') + '</td></tr>';
        }).join('');
        vacio('vacio-reportes', lista.length > 0);
    }
    $('tbody-reportes').addEventListener('click', function (e) {
        const re = e.target.closest('[data-reactivar]');
        const ma = e.target.closest('[data-mantener]');
        if (!re && !ma) return;
        const id = (re || ma).getAttribute(re ? 'data-reactivar' : 'data-mantener');
        const r = E.resolverReporte(id, !!re);
        if (r.ok) E.toast(re ? 'Carné reactivado.' : 'Reporte cerrado. El carné sigue bloqueado.');
        else E.toast(r.error, 'error');
        renderVista();
    });

    /* ------------------------------------------------------------------ */
    /* Vehículos y dispositivos (RF-040, RF-043)                           */
    /* ------------------------------------------------------------------ */
    function renderActivos() {
        const mapa = {};
        E.usuarios().forEach(u => { mapa[u.id] = u; });
        const dueno = id => mapa[id] || { nombres: 'Usuario', apellidos: 'eliminado', documento: '—' };

        const vs = E.vehiculos().filter(v => coincide(E.nombreCompleto(dueno(v.userId)), dueno(v.userId).documento, v.placa, v.tipo, v.color));
        $('tbody-vehiculos').innerHTML = vs.map(v =>
            '<tr><td><strong>' + esc(E.nombreCompleto(dueno(v.userId))) + '</strong></td><td>' + esc(dueno(v.userId).documento) + '</td>' +
            '<td>' + esc(v.tipo) + '</td><td>' + esc(v.placa || 'Sin placa') + '</td><td>' + esc(v.color) + '</td>' +
            '<td>' + esc(E.fechaHora(v.creado)) + '</td></tr>').join('');
        vacio('vacio-vehiculos', vs.length > 0);

        const ds = E.dispositivos().filter(d => coincide(E.nombreCompleto(dueno(d.userId)), dueno(d.userId).documento, d.marca, d.modelo, d.serial, d.tipo));
        $('tbody-dispositivos').innerHTML = ds.map(d =>
            '<tr><td><strong>' + esc(E.nombreCompleto(dueno(d.userId))) + '</strong></td><td>' + esc(dueno(d.userId).documento) + '</td>' +
            '<td>' + esc(d.tipo) + '</td><td>' + esc(d.marca + ' ' + d.modelo) + '</td><td>' + esc(d.serial) + '</td>' +
            '<td>' + esc(E.fechaHora(d.creado)) + '</td></tr>').join('');
        vacio('vacio-dispositivos', ds.length > 0);
    }

    function exportarActivosExcel(tipo) {
        const mapa = {};
        E.usuarios().forEach(function (u) { mapa[u.id] = u; });
        const dueno = function (id) {
            return mapa[id] || { nombres: 'Usuario', apellidos: 'eliminado', documento: '—' };
        };

        if (tipo === 'vehiculos') {
            const filas = E.vehiculos().map(function (v) {
                const d = dueno(v.userId);
                return [E.nombreCompleto(d), d.documento, v.tipo, v.placa || 'Sin placa', v.color, E.fechaHora(v.creado)];
            });
            descargarExcel('reporte_vehiculos', 'Vehículos declarados',
                ['Propietario', 'Documento', 'Tipo', 'Placa', 'Color', 'Registrado'], filas);
            E.toast('Se descargó el reporte de vehículos.');
            return;
        }

        const filasDisp = E.dispositivos().map(function (item) {
            const d = dueno(item.userId);
            return [E.nombreCompleto(d), d.documento, item.tipo, ((item.marca || '') + ' ' + (item.modelo || '')).trim(), item.serial, E.fechaHora(item.creado)];
        });
        descargarExcel('reporte_dispositivos', 'Dispositivos electrónicos declarados',
            ['Propietario', 'Documento', 'Tipo', 'Marca y modelo', 'Serial', 'Registrado'], filasDisp);
        E.toast('Se descargó el reporte de dispositivos.');
    }

    const btnExportVehiculos = $('btn-exportar-vehiculos');
    if (btnExportVehiculos) {
        btnExportVehiculos.addEventListener('click', function () {
            exportarActivosExcel('vehiculos');
        });
    }

    const btnExportDispositivos = $('btn-exportar-dispositivos');
    if (btnExportDispositivos) {
        btnExportDispositivos.addEventListener('click', function () {
            exportarActivosExcel('dispositivos');
        });
    }

    /* ------------------------------------------------------------------ */
    /* Sede y programas (RF-035)                                           */
    /* ------------------------------------------------------------------ */
    function renderSede() {
        const cfg = E.config();
        if (document.activeElement !== $('cfg-institucion')) $('cfg-institucion').value = cfg.institucion;
        if (document.activeElement !== $('cfg-sede')) $('cfg-sede').value = cfg.sede;
        $('lista-puntos').innerHTML = cfg.puntos.map((p, i) =>
            '<li><span>' + esc(p) + '</span><button data-borrar-punto="' + i + '" aria-label="Quitar ' + esc(p) + '"><i class="fa-solid fa-trash"></i></button></li>').join('');
        $('lista-programas').innerHTML = cfg.programas.map((p, i) =>
            '<li><span>' + esc(p) + '</span><button data-borrar-programa="' + i + '" aria-label="Quitar ' + esc(p) + '"><i class="fa-solid fa-trash"></i></button></li>').join('');
    }
    $('form-sede').addEventListener('submit', function (ev) {
        ev.preventDefault();
        limpiarErrores(ev.target);
        const inst = $('cfg-institucion').value.trim(), sede = $('cfg-sede').value.trim();
        if (inst.length < 3 || sede.length < 3) { $('err-sede').textContent = 'Escribe el nombre de la institución y de la sede (mínimo 3 caracteres).'; return; }
        E.guardarConfig({ institucion: inst, sede: sede });
        E.auditar('Parametrización de la institución', inst + ' — ' + sede);
        E.toast('Datos de la institución guardados.');
        renderVista();
    });
    function agregarALista(campo, inputId, etiqueta, minimo) {
        const v = $(inputId).value.trim();
        if (v.length < (minimo || 3)) { E.toast('Escribe al menos ' + (minimo || 3) + ' caracteres.', 'error'); return; }
        const cfg = E.config();
        if (cfg[campo].some(x => norm(x) === norm(v))) { E.toast('Ese elemento ya existe.', 'error'); return; }
        const nueva = cfg[campo].concat([v]);
        const cambios = {}; cambios[campo] = nueva;
        E.guardarConfig(cambios);
        E.auditar('Parametrización: ' + etiqueta, 'Se agregó «' + v + '»');
        $(inputId).value = '';
        renderVista();
    }
    function quitarDeLista(campo, indice, etiqueta) {
        const cfg = E.config();
        if (cfg[campo].length <= 1) { E.toast('Debe quedar al menos un elemento.', 'error'); return; }
        const quitado = cfg[campo][indice];
        const cambios = {}; cambios[campo] = cfg[campo].filter((_, i) => i !== indice);
        E.guardarConfig(cambios);
        E.auditar('Parametrización: ' + etiqueta, 'Se quitó «' + quitado + '»');
        renderVista();
    }
    $('form-punto').addEventListener('submit', ev => { ev.preventDefault(); agregarALista('puntos', 'nuevo-punto', 'punto de acceso', 3); });
    $('form-programa').addEventListener('submit', ev => { ev.preventDefault(); agregarALista('programas', 'nuevo-programa', 'programa', 2); });
    $('lista-puntos').addEventListener('click', function (e) {
        const b = e.target.closest('[data-borrar-punto]');
        if (b) quitarDeLista('puntos', Number(b.getAttribute('data-borrar-punto')), 'punto de acceso');
    });
    $('lista-programas').addEventListener('click', function (e) {
        const b = e.target.closest('[data-borrar-programa]');
        if (b) quitarDeLista('programas', Number(b.getAttribute('data-borrar-programa')), 'programa');
    });

    /* ------------------------------------------------------------------ */
    /* Auditoría (RF-034)                                                  */
    /* ------------------------------------------------------------------ */
    function renderAuditoria() {
        const filas = E.auditoria().slice().reverse().filter(a => coincide(a.actor, a.accion, a.detalle)).slice(0, 200);
        $('tbody-auditoria').innerHTML = filas.map(a =>
            '<tr><td>' + esc(E.fechaHora(a.ts)) + '</td><td>' + esc(a.actor) + '</td><td><strong>' + esc(a.accion) + '</strong></td><td>' + esc(a.detalle) + '</td></tr>'
        ).join('');
        vacio('vacio-auditoria', filas.length > 0);
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */
    function renderConfig() {
        const cfg = E.config();
        if (document.activeElement !== $('cfg-inactividad')) $('cfg-inactividad').value = cfg.inactividadMin;
    }
    $('form-config').addEventListener('submit', function (ev) {
        ev.preventDefault();
        $('err-config').textContent = '';
        const ina = Number($('cfg-inactividad').value);
        if (!Number.isInteger(ina) || ina < 1 || ina > 60) { $('err-config').textContent = 'La inactividad debe estar entre 1 y 60 minutos.'; return; }
        E.guardarConfig({ inactividadMin: ina });
        E.auditar('Cambio de configuración', 'Inactividad de vigilancia: ' + ina + ' min');
        E.toast('Configuración guardada.');
    });
    $('btn-reiniciar').addEventListener('click', function () {
        confirmar('Restablecer datos de demostración', 'Se borrarán los usuarios, accesos, vehículos, dispositivos y reportes actuales y volverán los datos de ejemplo. Tu sesión se cerrará.', 'Restablecer').then(function (ok) {
            if (!ok) return;
            E.reiniciarDemo();
            window.location.href = window.EDUGATE_PHP ? window.EDUGATE_PHP.salida : 'index.html';
        });
    });

    /* ------------------------------------------------------------------ */
    /* Arranque y sincronización                                           */
    /* ------------------------------------------------------------------ */
    $('admin-nombre').textContent = E.nombreCompleto(admin);
    $('admin-rol').textContent = admin.programa;
    $('admin-foto').src = E.fotoDe(admin);

    // Cuando otra pestaña (terminal o portal) cambia los datos, el panel se actualiza solo.
    window.addEventListener('storage', function () { if (!document.querySelector('.modal.open')) renderVista(); });
    setInterval(function () {
        if (!document.hidden && (vistaActual === 'dashboard' || vistaActual === 'presentes')) renderVista();
    }, 3000);

    mostrarVista((location.hash || '').replace('#', '') || 'dashboard');
})();