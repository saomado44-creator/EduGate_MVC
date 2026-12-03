/* =====================================================================
   EduGate - Capa de datos compartida
   ---------------------------------------------------------------------
   Simula el backend del sistema usando localStorage, de modo que las tres
   pantallas (portal del usuario, terminal de vigilancia y panel de
   administración) compartan la misma información sin instalar nada.

   Cuando se conecte el backend real (API + base de datos), cada función
   de este archivo se reemplaza por una petición fetch() al servidor.
   ===================================================================== */
(function (global) {
    'use strict';

    /* ------------------------------ Constantes ------------------------------ */
    const CLAVES = {
        version: 'edugate_version',
        usuarios: 'edugate_usuarios',
        accesos: 'edugate_accesos',
        vehiculos: 'edugate_vehiculos',
        dispositivos: 'edugate_dispositivos',
        reportes: 'edugate_reportes',
        auditoria: 'edugate_auditoria',
        config: 'edugate_config'
    };
    const VERSION_DATOS = '2';
    const CLAVE_SESION = 'edugate_sesion';
    const CLAVE_RECUPERACION = 'edugate_recuperacion';
    // En producción esta clave vive solo en el servidor (RNF 002).
    const SECRETO_QR = 'EduGate-secreto-demo-2026';
    const PASSWORD_DEMO = 'Edu#2026';
    const MAX_ACCESOS = 3000;

    const ESTADOS = ['Activo', 'Inactivo', 'Sancionado', 'Bloqueado'];
    const ROLES_COMUNIDAD = ['Estudiante', 'Docente', 'Administrativo'];
    const TIPOS_DOC = ['CC', 'TI', 'CE', 'PPT'];
    const TIPOS_VEHICULO = ['Automóvil', 'Motocicleta', 'Bicicleta'];
    const TIPOS_DISPOSITIVO = ['Portátil', 'Tablet', 'Otro'];
    const MOTIVOS_ESTADO = {
        Bloqueado: 'Carné reportado como perdido/bloqueado.',
        Inactivo: 'Usuario inactivo: no tiene vínculo académico o laboral vigente.',
        Sancionado: 'Usuario sancionado: acceso restringido.'
    };
    const MOTIVO_SIN_ACTIVAR = 'Carné sin activar: la persona debe ingresar una vez al portal EduGate para activarlo.';

    /* ------------------------------ Utilidades ------------------------------ */
    function esc(texto) {
        return String(texto === null || texto === undefined ? '' : texto)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function uuid() {
        const b = new Uint8Array(16);
        (global.crypto || global.msCrypto).getRandomValues(b);
        b[6] = (b[6] & 0x0f) | 0x40;
        b[8] = (b[8] & 0x3f) | 0x80;
        const h = Array.from(b, x => x.toString(16).padStart(2, '0'));
        return [h.slice(0, 4).join(''), h.slice(4, 6).join(''), h.slice(6, 8).join(''),
            h.slice(8, 10).join(''), h.slice(10).join('')].join('-');
    }

    /* SHA-256 en JavaScript puro (crypto.subtle no existe en páginas abiertas con file://). */
    const SHA_K = [];
    const SHA_H0 = [];
    (function () {
        let n = 2, cuenta = 0;
        while (cuenta < 64) {
            let primo = true;
            for (let i = 2; i * i <= n; i++) { if (n % i === 0) { primo = false; break; } }
            if (primo) {
                if (cuenta < 8) SHA_H0[cuenta] = (Math.pow(n, 1 / 2) % 1 * 0x100000000) | 0;
                SHA_K[cuenta] = (Math.pow(n, 1 / 3) % 1 * 0x100000000) | 0;
                cuenta++;
            }
            n++;
        }
    })();

    function sha256Hex(texto) {
        const ror = (v, a) => (v >>> a) | (v << (32 - a));
        const bytes = new TextEncoder().encode(texto);
        const largo = bytes.length;
        const conUno = largo + 1;
        const relleno = (conUno % 64 <= 56) ? 56 - (conUno % 64) : 120 - (conUno % 64);
        const total = conUno + relleno + 8;
        const buf = new Uint8Array(total);
        buf.set(bytes);
        buf[largo] = 0x80;
        const dv = new DataView(buf.buffer);
        dv.setUint32(total - 8, Math.floor(largo * 8 / 0x100000000));
        dv.setUint32(total - 4, (largo * 8) >>> 0);
        let H = SHA_H0.slice();
        const w = new Uint32Array(64);
        for (let off = 0; off < total; off += 64) {
            for (let i = 0; i < 16; i++) w[i] = dv.getUint32(off + i * 4);
            for (let i = 16; i < 64; i++) {
                const s0 = ror(w[i - 15], 7) ^ ror(w[i - 15], 18) ^ (w[i - 15] >>> 3);
                const s1 = ror(w[i - 2], 17) ^ ror(w[i - 2], 19) ^ (w[i - 2] >>> 10);
                w[i] = (w[i - 16] + s0 + w[i - 7] + s1) >>> 0;
            }
            let [a, b, c, d, e, f, g, h] = H;
            for (let i = 0; i < 64; i++) {
                const S1 = ror(e, 6) ^ ror(e, 11) ^ ror(e, 25);
                const ch = (e & f) ^ (~e & g);
                const t1 = (h + S1 + ch + SHA_K[i] + w[i]) >>> 0;
                const S0 = ror(a, 2) ^ ror(a, 13) ^ ror(a, 22);
                const maj = (a & b) ^ (a & c) ^ (b & c);
                const t2 = (S0 + maj) >>> 0;
                h = g; g = f; f = e; e = (d + t1) >>> 0;
                d = c; c = b; b = a; a = (t1 + t2) >>> 0;
            }
            H = [(H[0] + a) >>> 0, (H[1] + b) >>> 0, (H[2] + c) >>> 0, (H[3] + d) >>> 0,
                (H[4] + e) >>> 0, (H[5] + f) >>> 0, (H[6] + g) >>> 0, (H[7] + h) >>> 0];
        }
        return H.map(x => x.toString(16).padStart(8, '0')).join('');
    }

    function leer(clave, defecto) {
        try {
            const v = global.localStorage.getItem(clave);
            return v ? JSON.parse(v) : defecto;
        } catch (e) { return defecto; }
    }
    function guardar(clave, valor) {
        try { global.localStorage.setItem(clave, JSON.stringify(valor)); return true; }
        catch (e) { console.error('EduGate: no se pudo guardar', clave, e); return false; }
    }
    function almacenamientoDisponible() {
        try {
            global.localStorage.setItem('edugate_prueba', '1');
            global.localStorage.removeItem('edugate_prueba');
            return true;
        } catch (e) { return false; }
    }

    function fechaHora(iso) {
        return new Date(iso).toLocaleString('es-CO', {
            day: '2-digit', month: '2-digit', year: 'numeric',
            hour: '2-digit', minute: '2-digit', hour12: true
        });
    }
    function hora(iso) {
        return new Date(iso).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit', hour12: true });
    }
    function esHoy(iso) {
        const f = new Date(iso), h = new Date();
        return f.getFullYear() === h.getFullYear() && f.getMonth() === h.getMonth() && f.getDate() === h.getDate();
    }
    function finSemestre(fecha) {
        const d = fecha || new Date();
        return d.getMonth() <= 5 ? new Date(d.getFullYear(), 5, 30) : new Date(d.getFullYear(), 11, 31);
    }
    function mesAnio(isoFecha) {
        const t = new Date(isoFecha).toLocaleDateString('es-CO', { month: 'short', year: 'numeric' }).replace('.', '');
        return t.charAt(0).toUpperCase() + t.slice(1);
    }

    /* ------------------------------ Validaciones ------------------------------ */
    // Documento: SOLO números (entre 6 y 12 dígitos).
    function validarDocumento(valor) {
        const v = String(valor || '').trim();
        if (!v) return 'Ingresa el número de documento.';
        if (!/^[0-9]+$/.test(v)) return 'El documento debe contener únicamente números.';
        if (v.length < 6 || v.length > 12) return 'El documento debe tener entre 6 y 12 dígitos.';
        return '';
    }

    // Contraseña: mínimo 6 caracteres, mayúscula, minúscula, número y símbolo.
    const MIN_PASSWORD = 6;
    function reglasPassword(p) {
        const v = String(p || '');
        return [
            { id: 'largo', ok: v.length >= MIN_PASSWORD, texto: 'Mínimo ' + MIN_PASSWORD + ' caracteres' },
            { id: 'mayus', ok: /\p{Lu}/u.test(v), texto: 'Una letra mayúscula' },
            { id: 'minus', ok: /\p{Ll}/u.test(v), texto: 'Una letra minúscula' },
            { id: 'numero', ok: /[0-9]/.test(v), texto: 'Un número' },
            { id: 'simbolo', ok: /[^\p{L}\p{N}\s]/u.test(v), texto: 'Un símbolo (@, #, $, %, !, etc.)' }
        ];
    }
    function passwordValida(p) { return reglasPassword(p).every(r => r.ok); }

    function validarCorreo(v) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(v || '').trim());
    }
    function validarNombre(v) {
        return /^[\p{L}][\p{L}\s'.-]{1,59}$/u.test(String(v || '').trim());
    }
    function validarPlaca(placa, tipo) {
        const p = String(placa || '').trim().toUpperCase();
        if (tipo === 'Bicicleta') {
            if (p && !/^[A-Z0-9-]{3,20}$/.test(p)) return 'El código de la bicicleta solo admite letras, números y guion (3 a 20 caracteres).';
            return '';
        }
        if (!p) return 'Ingresa la placa del vehículo.';
        if (!/^[A-Z]{3}[0-9]{2}[A-Z0-9]$/.test(p)) return 'La placa debe tener formato ABC123 (automóvil) o ABC12D (motocicleta).';
        return '';
    }

    /* ------------------------------ Configuración ------------------------------ */
    const CONFIG_DEFECTO = {
        institucion: 'Centro de Servicios Financieros',
        sede: 'Sede Principal',
        inactividadMin: 10,
        puntos: ['Torniquete Entrada Principal', 'Portería Vehicular', 'Entrada Peatonal Norte'],
        programas: [
            'Tecnólogo en ADSO - Ficha 3478075',
            'Gestión Administrativa',
            'Contabilidad y Finanzas',
            'Docente - Área Sistemas',
            'Administrativo - Bienestar Institucional'
        ]
    };
    function config() {
        return Object.assign({}, CONFIG_DEFECTO, leer(CLAVES.config, {}));
    }
    function guardarConfig(cambios) {
        const nueva = Object.assign({}, config(), cambios);
        guardar(CLAVES.config, nueva);
        return nueva;
    }

    /* ------------------------------ Acceso a tablas ------------------------------ */
    const usuarios = () => leer(CLAVES.usuarios, []);
    const guardarUsuarios = l => guardar(CLAVES.usuarios, l);
    const accesos = () => leer(CLAVES.accesos, []);
    const vehiculos = () => leer(CLAVES.vehiculos, []);
    const dispositivos = () => leer(CLAVES.dispositivos, []);
    const reportes = () => leer(CLAVES.reportes, []);
    const auditoria = () => leer(CLAVES.auditoria, []);

    const usuarioPorId = id => usuarios().find(u => u.id === id) || null;
    const usuarioPorDocumento = doc => usuarios().find(u => u.documento === String(doc || '').trim()) || null;
    const nombreCompleto = u => u ? (u.nombres + ' ' + u.apellidos).trim() : '';

    /* ------------------------------ Auditoría ------------------------------ */
    function auditar(accion, detalle, actor) {
        const s = sesion();
        const registro = {
            id: uuid().slice(0, 8),
            ts: new Date().toISOString(),
            actor: actor || (s ? nombreCompleto(s) + ' (' + s.documento + ')' : 'Sistema'),
            accion: accion,
            detalle: detalle || ''
        };
        const lista = auditoria();
        lista.push(registro);
        guardar(CLAVES.auditoria, lista.slice(-1500));
        return registro;
    }

    /* ------------------------------ Imágenes ------------------------------ */
    function avatar(nombres, apellidos) {
        const n = String(nombres || '?').trim(), a = String(apellidos || '').trim();
        const ini = (n.charAt(0) + a.charAt(0)).toUpperCase();
        const colores = ['#00324D', '#2f8f00', '#0E7C86', '#5B4B8A', '#B35C00'];
        let suma = 0;
        for (const ch of (n + a)) suma += ch.charCodeAt(0);
        const fondo = colores[suma % colores.length];
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">' +
            '<rect width="200" height="200" fill="' + fondo + '"/>' +
            '<text x="100" y="100" dy=".35em" text-anchor="middle" font-family="Segoe UI,Arial,sans-serif" ' +
            'font-size="84" font-weight="600" fill="#ffffff">' + esc(ini) + '</text></svg>';
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    }
    const fotoDe = u => (u && u.foto) ? u.foto : avatar(u && u.nombres, u && u.apellidos);

    function reducirImagen(archivo, lado) {
        lado = lado || 240;
        return new Promise(function (resolve, reject) {
            if (!archivo || !/^image\//.test(archivo.type)) return reject(new Error('El archivo debe ser una imagen (JPG, PNG o WEBP).'));
            if (archivo.size > 8 * 1024 * 1024) return reject(new Error('La imagen supera los 8 MB.'));
            const lector = new FileReader();
            lector.onerror = () => reject(new Error('No se pudo leer la imagen.'));
            lector.onload = function () {
                const img = new Image();
                img.onerror = () => reject(new Error('La imagen no es válida.'));
                img.onload = function () {
                    const c = document.createElement('canvas');
                    c.width = lado; c.height = lado;
                    const ctx = c.getContext('2d');
                    const m = Math.min(img.width, img.height);
                    ctx.drawImage(img, (img.width - m) / 2, (img.height - m) / 2, m, m, 0, 0, lado, lado);
                    resolve(c.toDataURL('image/jpeg', 0.82));
                };
                img.src = lector.result;
            };
            lector.readAsDataURL(archivo);
        });
    }

    /* Código QR generado localmente (sin servicios externos). */
    function qrSvg(texto) {
        const qr = global.qrcode(0, 'M');
        qr.addData(texto);
        qr.make();
        return qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    }

    /* ------------------------------ Usuarios ------------------------------ */
    function construirUsuario(d) {
        const id = uuid();
        return {
            id: id,
            tipoDoc: d.tipoDoc || 'CC',
            documento: String(d.documento).trim(),
            nombres: d.nombres.trim(),
            apellidos: d.apellidos.trim(),
            rol: d.rol,
            perfil: d.perfil || 'usuario',
            programa: d.programa.trim(),
            correo: d.correo.trim().toLowerCase(),
            foto: d.foto || null,
            estado: d.estado || 'Inactivo',   // el carné se activa cuando la persona ingresa por primera vez
            activadoEn: d.activadoEn || null,
            qrVersion: 1,                     // el QR es fijo; solo cambia si se reemite
            salt: id,
            passHash: sha256Hex(id + ':' + d.password),
            validoHasta: finSemestre().toISOString().slice(0, 10),
            creado: new Date().toISOString()
        };
    }

    function crearUsuario(d, opciones) {
        opciones = opciones || {};
        const perfil = d.perfil || 'usuario';
        const err = (campo, mensaje) => ({ ok: false, campo: campo, error: mensaje });

        if (TIPOS_DOC.indexOf(d.tipoDoc) === -1) return err('tipoDoc', 'Selecciona el tipo de documento.');
        const eDoc = validarDocumento(d.documento);
        if (eDoc) return err('documento', eDoc);
        if (!validarNombre(d.nombres)) return err('nombres', 'Ingresa los nombres (solo letras).');
        if (!validarNombre(d.apellidos)) return err('apellidos', 'Ingresa los apellidos (solo letras).');
        if (perfil === 'usuario' && ROLES_COMUNIDAD.indexOf(d.rol) === -1) return err('rol', 'Selecciona un rol.');
        if (!String(d.programa || '').trim() || String(d.programa).trim().length < 2) return err('programa', 'Ingresa el programa, área o dependencia.');
        if (!validarCorreo(d.correo)) return err('correo', 'Ingresa un correo válido (ejemplo: nombre@institucion.edu.co).');
        if (!passwordValida(d.password)) return err('password', 'La contraseña no cumple los requisitos.');

        const lista = usuarios();
        if (lista.some(u => u.documento === String(d.documento).trim())) return err('documento', 'Ya existe un usuario con ese documento.');
        if (lista.some(u => u.correo === String(d.correo).trim().toLowerCase())) return err('correo', 'Ya existe un usuario con ese correo.');

        const nuevo = construirUsuario(d);
        lista.push(nuevo);
        if (!guardarUsuarios(lista)) return err('', 'No hay espacio de almacenamiento. Usa una foto más pequeña.');
        if (opciones.auditar !== false) {
            auditar('Creación de usuario', nombreCompleto(nuevo) + ' (' + nuevo.rol + ', doc. ' + nuevo.documento + ')',
                opciones.actor);
        }
        return { ok: true, usuario: nuevo };
    }

    function actualizarUsuario(id, cambios) {
        const lista = usuarios();
        const u = lista.find(x => x.id === id);
        if (!u) return { ok: false, error: 'Usuario no encontrado.' };
        Object.assign(u, cambios);
        if (!guardarUsuarios(lista)) return { ok: false, error: 'No hay espacio de almacenamiento. Usa una foto más pequeña.' };
        return { ok: true, usuario: u };
    }

    function cambiarEstado(id, estado, motivo) {
        if (ESTADOS.indexOf(estado) === -1) return { ok: false, error: 'Estado no válido.' };
        const lista = usuarios();
        const u = lista.find(x => x.id === id);
        if (!u) return { ok: false, error: 'Usuario no encontrado.' };
        const anterior = u.estado;
        u.estado = estado;
        if (estado === 'Activo' && !u.activadoEn) u.activadoEn = new Date().toISOString();
        guardarUsuarios(lista);
        auditar('Cambio de estado', nombreCompleto(u) + ': ' + anterior + ' → ' + estado + (motivo ? ' (' + motivo + ')' : ''));
        return { ok: true, usuario: u };
    }

    /* ------------------------------ Sesión ------------------------------ */
    function login(documento, password) {
        const eDoc = validarDocumento(documento);
        if (eDoc) return { ok: false, campo: 'documento', error: eDoc };
        if (!passwordValida(password)) return { ok: false, campo: 'password', error: 'La contraseña no cumple los requisitos de seguridad.' };
        const u = usuarioPorDocumento(documento);
        if (!u || u.passHash !== sha256Hex(u.salt + ':' + password)) {
            return { ok: false, campo: 'general', error: 'Documento o contraseña incorrectos.' };
        }
        try { global.sessionStorage.setItem(CLAVE_SESION, JSON.stringify({ userId: u.id, desde: Date.now() })); } catch (e) { /* sin sesión */ }
        // Al ingresar por primera vez, el carné pasa a Activo. Un carné bloqueado o sancionado NO se reactiva solo,
        // y si el administrador lo inactivó después, tampoco.
        let activado = false;
        let usuarioFinal = u;
        if (u.estado === 'Inactivo' && !u.activadoEn) {
            const lista = usuarios();
            const real = lista.find(x => x.id === u.id);
            real.estado = 'Activo';
            real.activadoEn = new Date().toISOString();
            guardarUsuarios(lista);
            auditar('Carné activado', nombreCompleto(real) + ' ingresó al portal (doc. ' + real.documento + ')', nombreCompleto(real));
            usuarioFinal = real;
            activado = true;
        }
        return { ok: true, usuario: usuarioFinal, activado: activado };
    }
    function sesion() {
        try {
            const s = JSON.parse(global.sessionStorage.getItem(CLAVE_SESION) || 'null');
            return s ? usuarioPorId(s.userId) : null;
        } catch (e) { return null; }
    }
    function cerrarSesion() {
        try { global.sessionStorage.removeItem(CLAVE_SESION); } catch (e) { /* nada */ }
        if (global.EDUGATE_PHP) global.location.replace(global.EDUGATE_PHP.salida); // cierra también la sesión de PHP
    }
    function rutaPorPerfil(u) {
        const P = global.EDUGATE_PHP;
        if (P) return !u ? P.inicio : (u.perfil === 'admin' ? P.panel : (u.perfil === 'vigilancia' ? P.vigilancia : P.portal));
        if (!u) return 'index.html';
        if (u.perfil === 'admin') return 'dashboard.html';
        if (u.perfil === 'vigilancia') return 'acceso.html';
        return 'index.html';
    }
    // Protege una página: si no hay sesión válida redirige al inicio de sesión.
    function requerirSesion(perfilesPermitidos) {
        const u = sesion();
        if (!u || perfilesPermitidos.indexOf(u.perfil) === -1) {
            global.location.replace(global.EDUGATE_PHP ? global.EDUGATE_PHP.inicio : 'index.html');
            return null;
        }
        return u;
    }

    /* Recuperación de contraseña (RF-002). Sin servidor de correo, el código se muestra en pantalla. */
    function enmascararCorreo(c) {
        const p = String(c).split('@');
        return p[0].slice(0, 2) + '***@' + (p[1] || '');
    }
    function solicitarRecuperacion(documento) {
        const eDoc = validarDocumento(documento);
        if (eDoc) return { ok: false, error: eDoc };
        const u = usuarioPorDocumento(documento);
        if (!u) return { ok: false, error: 'No existe una cuenta con ese documento.' };
        const n = new Uint32Array(1);
        global.crypto.getRandomValues(n);
        const codigo = String(100000 + (n[0] % 900000));
        try {
            global.sessionStorage.setItem(CLAVE_RECUPERACION, JSON.stringify({
                documento: u.documento, codigo: codigo, exp: Date.now() + 10 * 60000
            }));
        } catch (e) { return { ok: false, error: 'No se pudo generar el código.' }; }
        auditar('Solicitud de recuperación de contraseña', 'Documento ' + u.documento, 'Sistema');
        return { ok: true, codigo: codigo, correo: enmascararCorreo(u.correo) };
    }
    function confirmarRecuperacion(documento, codigo, nueva) {
        let r = null;
        try { r = JSON.parse(global.sessionStorage.getItem(CLAVE_RECUPERACION) || 'null'); } catch (e) { /* nada */ }
        if (!r || r.documento !== String(documento).trim()) return { ok: false, campo: 'codigo', error: 'Primero solicita el código de recuperación.' };
        if (Date.now() > r.exp) return { ok: false, campo: 'codigo', error: 'El código venció. Solicita uno nuevo.' };
        if (String(codigo).trim() !== r.codigo) return { ok: false, campo: 'codigo', error: 'El código no es correcto.' };
        if (!passwordValida(nueva)) return { ok: false, campo: 'password', error: 'La contraseña no cumple los requisitos.' };
        const lista = usuarios();
        const u = lista.find(x => x.documento === r.documento);
        if (!u) return { ok: false, error: 'Usuario no encontrado.' };
        u.passHash = sha256Hex(u.salt + ':' + nueva);
        guardarUsuarios(lista);
        try { global.sessionStorage.removeItem(CLAVE_RECUPERACION); } catch (e) { /* nada */ }
        auditar('Contraseña restablecida', 'Documento ' + u.documento, 'Sistema');
        return { ok: true };
    }

    /* ------------------------------ Código QR fijo ------------------------------ */
    // El QR de cada persona es fijo: contiene su identificador único (UUID), una versión y una firma.
    // No almacena datos personales en texto plano. Solo cambia si el administrador lo reemite
    // (por ejemplo, tras una pérdida), y entonces el código anterior deja de funcionar.
    function firmar(id, version) {
        return sha256Hex([id, version, SECRETO_QR].join('|')).slice(0, 16);
    }
    function codigoQR(userId) {
        const u = usuarioPorId(userId);
        if (!u) return '';
        const v = u.qrVersion || 1;
        return ['EG1', u.id, v, firmar(u.id, v)].join('.');
    }
    function reemitirQR(userId) {
        const lista = usuarios();
        const u = lista.find(x => x.id === userId);
        if (!u) return false;
        u.qrVersion = (u.qrVersion || 1) + 1;
        guardarUsuarios(lista);
        return true;
    }
    // Solo para el simulador de la terminal: código vigente, alterado o de una versión anterior.
    function tokenDePrueba(userId, tipo) {
        const u = usuarioPorId(userId);
        if (!u) return '';
        if (tipo === 'anterior') {
            const v = (u.qrVersion || 1) - 1;
            return ['EG1', u.id, v, firmar(u.id, v)].join('.');
        }
        if (tipo === 'alterado') {
            const t = codigoQR(userId).split('.');
            t[3] = t[3].slice(0, -2) + (t[3].slice(-2) === '00' ? '11' : '00');
            return t.join('.');
        }
        return codigoQR(userId);
    }
    function analizarToken(texto) {
        const partes = String(texto || '').trim().split('.');
        if (partes.length !== 4 || partes[0] !== 'EG1') return { error: 'Código no reconocido: no es un carné EduGate.' };
        const id = partes[1], version = parseInt(partes[2], 10), firma = partes[3];
        if (!id || !firma || isNaN(version)) return { error: 'Código no reconocido: formato incompleto.' };
        if (firma !== firmar(id, version)) return { error: 'Código alterado o falsificado (firma no válida).' };
        return { id: id, version: version };
    }

    /* ------------------------------ Control de acceso (RF-018 a RF-027) ------------------------------ */
    function presencia() {
        const mapa = {};
        accesos().forEach(a => { if (a.resultado === 'Aprobado' && a.userId) mapa[a.userId] = a.tipo; });
        return mapa;
    }
    const estaDentro = userId => presencia()[userId] === 'Entrada';
    function presentes() {
        const m = presencia();
        return usuarios().filter(u => m[u.id] === 'Entrada');
    }

    function registrarAcceso(datos) {
        const e = Object.assign({ id: uuid().slice(0, 8), ts: new Date().toISOString() }, datos);
        const lista = accesos();
        lista.push(e);
        guardar(CLAVES.accesos, lista.slice(-MAX_ACCESOS));
        return e;
    }

    // Reglas de negocio comunes a QR y registro manual. Devuelve { motivo, tipo }.
    function evaluarAcceso(u, modo) {
        if (u.estado === 'Inactivo' && !u.activadoEn) return { motivo: MOTIVO_SIN_ACTIVAR };
        if (u.estado !== 'Activo') return { motivo: MOTIVOS_ESTADO[u.estado] || ('Estado del usuario: ' + u.estado) };
        const dentro = estaDentro(u.id);
        const tipo = modo === 'Automático' ? (dentro ? 'Salida' : 'Entrada') : modo;
        if (tipo === 'Entrada' && dentro) return { tipo: tipo, motivo: 'Duplicidad de entrada: ya registra un ingreso sin salida.' };
        if (tipo === 'Salida' && !dentro) return { tipo: tipo, motivo: 'Salida sin ingreso previo registrado.' };
        return { tipo: tipo, motivo: '' };
    }

    function resultadoAcceso(u, ev, datos, t0, extra) {
        const modoReg = ev.tipo || (datos.modo === 'Automático' ? 'Entrada' : datos.modo);
        const entrada = registrarAcceso({
            userId: u ? u.id : null,
            documento: u ? u.documento : '—',
            nombre: u ? nombreCompleto(u) : 'No identificado',
            rol: u ? u.rol : '—',
            programa: u ? u.programa : '—',
            punto: datos.punto,
            tipo: modoReg,
            resultado: ev.motivo ? 'Denegado' : 'Aprobado',
            motivo: ev.motivo || '',
            metodo: datos.metodo,
            ms: Math.max(1, Math.round(performance.now() - t0))
        });
        return Object.assign({
            ok: !ev.motivo, motivo: ev.motivo || '', usuario: u, entrada: entrada, tipo: modoReg, ms: entrada.ms
        }, extra || {});
    }

    // Lectura del código QR (pistola, cámara o simulador).
    function procesarEscaneo(datos) {
        const t0 = performance.now();
        const t = analizarToken(datos.texto);
        if (t.error) return resultadoAcceso(null, { motivo: t.error }, datos, t0, { mostrarUsuario: false });
        const u = usuarioPorId(t.id);
        if (!u) return resultadoAcceso(null, { motivo: 'Usuario no registrado en el sistema.' }, datos, t0, { mostrarUsuario: false });
        if (t.version !== (u.qrVersion || 1)) {
            return resultadoAcceso(u, { motivo: 'QR reemitido: este código ya no es válido. La persona debe usar su código actual.' }, datos, t0, { mostrarUsuario: true });
        }
        return resultadoAcceso(u, evaluarAcceso(u, datos.modo), datos, t0, { mostrarUsuario: true });
    }

    // Registro manual por número de documento (contingencia).
    function procesarManual(datos) {
        const t0 = performance.now();
        const u = usuarioPorDocumento(datos.documento);
        if (!u) return resultadoAcceso(null, { motivo: 'Documento no registrado en el sistema.' }, datos, t0, { mostrarUsuario: false });
        return resultadoAcceso(u, evaluarAcceso(u, datos.modo), datos, t0, { mostrarUsuario: true });
    }
    const accesosDe = userId => accesos().filter(a => a.userId === userId);

    /* ------------------------------ Vehículos y dispositivos (RF-037 a RF-043) ------------------------------ */
    function guardarVehiculo(d) {
        const err = (campo, mensaje) => ({ ok: false, campo: campo, error: mensaje });
        if (TIPOS_VEHICULO.indexOf(d.tipo) === -1) return err('tipo', 'Selecciona el tipo de vehículo.');
        const eP = validarPlaca(d.placa, d.tipo);
        if (eP) return err('placa', eP);
        const color = String(d.color || '').trim();
        if (color.length < 3) return err('color', 'Ingresa el color del vehículo.');
        const placa = String(d.placa || '').trim().toUpperCase();

        const lista = vehiculos();
        if (placa && lista.some(v => v.placa === placa && v.id !== d.id)) return err('placa', 'Esa placa ya está registrada en el sistema.');
        let v;
        if (d.id) {
            v = lista.find(x => x.id === d.id);
            if (!v) return err('', 'Vehículo no encontrado.');
            Object.assign(v, { tipo: d.tipo, placa: placa, color: color });
            auditar('Edición de vehículo', (placa || 'sin placa') + ' · ' + d.tipo);
        } else {
            v = { id: uuid().slice(0, 8), userId: d.userId, tipo: d.tipo, placa: placa, color: color, creado: new Date().toISOString() };
            lista.push(v);
            auditar('Registro de vehículo', (placa || 'sin placa') + ' · ' + d.tipo + ' · usuario ' + (usuarioPorId(d.userId) || {}).documento);
        }
        guardar(CLAVES.vehiculos, lista);
        return { ok: true, vehiculo: v };
    }
    function eliminarVehiculo(id) {
        const lista = vehiculos();
        const v = lista.find(x => x.id === id);
        if (!v) return false;
        guardar(CLAVES.vehiculos, lista.filter(x => x.id !== id));
        auditar('Eliminación de vehículo', (v.placa || 'sin placa') + ' · ' + v.tipo);
        return true;
    }

    function guardarDispositivo(d) {
        const err = (campo, mensaje) => ({ ok: false, campo: campo, error: mensaje });
        if (TIPOS_DISPOSITIVO.indexOf(d.tipo) === -1) return err('tipo', 'Selecciona el tipo de dispositivo.');
        const marca = String(d.marca || '').trim(), modelo = String(d.modelo || '').trim();
        const serial = String(d.serial || '').trim().toUpperCase();
        if (marca.length < 2) return err('marca', 'Ingresa la marca.');
        if (modelo.length < 2) return err('modelo', 'Ingresa el modelo.');
        if (!/^[A-Z0-9][A-Z0-9-]{3,29}$/.test(serial)) return err('serial', 'El serial debe tener entre 4 y 30 caracteres (letras, números y guion).');

        const lista = dispositivos();
        if (lista.some(x => x.serial === serial && x.id !== d.id)) return err('serial', 'Ese serial ya está registrado en el sistema.');
        let r;
        if (d.id) {
            r = lista.find(x => x.id === d.id);
            if (!r) return err('', 'Dispositivo no encontrado.');
            Object.assign(r, { tipo: d.tipo, marca: marca, modelo: modelo, serial: serial });
            auditar('Edición de dispositivo', marca + ' ' + modelo + ' · ' + serial);
        } else {
            r = { id: uuid().slice(0, 8), userId: d.userId, tipo: d.tipo, marca: marca, modelo: modelo, serial: serial, creado: new Date().toISOString() };
            lista.push(r);
            auditar('Registro de dispositivo', marca + ' ' + modelo + ' · ' + serial + ' · usuario ' + (usuarioPorId(d.userId) || {}).documento);
        }
        guardar(CLAVES.dispositivos, lista);
        return { ok: true, dispositivo: r };
    }
    function eliminarDispositivo(id) {
        const lista = dispositivos();
        const r = lista.find(x => x.id === id);
        if (!r) return false;
        guardar(CLAVES.dispositivos, lista.filter(x => x.id !== id));
        auditar('Eliminación de dispositivo', r.marca + ' ' + r.modelo + ' · ' + r.serial);
        return true;
    }
    const vehiculosDe = userId => vehiculos().filter(v => v.userId === userId);
    const dispositivosDe = userId => dispositivos().filter(d => d.userId === userId);

    /* ------------------------------ Reportes de pérdida ------------------------------ */
    function crearReporte(userId, descripcion) {
        const u = usuarioPorId(userId);
        if (!u) return { ok: false, error: 'Usuario no encontrado.' };
        const texto = String(descripcion || '').trim();
        if (texto.length < 10) return { ok: false, error: 'Describe lo sucedido (mínimo 10 caracteres).' };
        const lista = reportes();
        const r = { id: uuid().slice(0, 8), userId: userId, ts: new Date().toISOString(), descripcion: texto, estado: 'Pendiente', resolucion: '' };
        lista.push(r);
        guardar(CLAVES.reportes, lista);
        cambiarEstado(userId, 'Bloqueado', 'reporte de pérdida');
        reemitirQR(userId); // el código perdido deja de funcionar para siempre
        auditar('QR reemitido', nombreCompleto(u) + ' (por reporte de pérdida)');
        return { ok: true, reporte: r };
    }
    function resolverReporte(id, reactivar) {
        const lista = reportes();
        const r = lista.find(x => x.id === id);
        if (!r) return { ok: false, error: 'Reporte no encontrado.' };
        r.estado = 'Resuelto';
        r.resolucion = reactivar ? 'Carné reactivado' : 'Carné se mantiene bloqueado';
        r.resueltoEn = new Date().toISOString();
        guardar(CLAVES.reportes, lista);
        if (reactivar) cambiarEstado(r.userId, 'Activo', 'reporte resuelto');
        auditar('Reporte de pérdida resuelto', (nombreCompleto(usuarioPorId(r.userId))) + ' — ' + r.resolucion);
        return { ok: true };
    }

    /* ------------------------------ Datos de demostración ------------------------------ */
    function sembrar() {
        Object.keys(CLAVES).forEach(k => { if (k !== 'version') global.localStorage.removeItem(CLAVES[k]); });
        const base = [
            { tipoDoc: 'CC', documento: '1002345678', nombres: 'Santiago Alejandro', apellidos: 'Amado Cruz', rol: 'Estudiante', programa: 'Tecnólogo en ADSO - Ficha 3478075', correo: 'santiago.amado@institucion.edu.co', estado: 'Inactivo', activadoEn: null },
            { tipoDoc: 'CC', documento: '1019876543', nombres: 'Valentina', apellidos: 'Rojas Pardo', rol: 'Estudiante', programa: 'Gestión Administrativa', correo: 'valentina.rojas@institucion.edu.co' },
            { tipoDoc: 'CC', documento: '79888777', nombres: 'Carlos', apellidos: 'Méndez Ríos', rol: 'Docente', programa: 'Docente - Área Sistemas', correo: 'carlos.mendez@institucion.edu.co', estado: 'Inactivo', activadoEn: null },
            { tipoDoc: 'CC', documento: '1032444555', nombres: 'Andrés Felipe', apellidos: 'Torres Gil', rol: 'Estudiante', programa: 'Contabilidad y Finanzas', correo: 'andres.torres@institucion.edu.co', estado: 'Bloqueado' },
            { tipoDoc: 'CC', documento: '1000000001', nombres: 'Admin', apellidos: 'Sistema', rol: 'Administrativo', perfil: 'admin', programa: 'Coordinación Académica', correo: 'admin@institucion.edu.co' },
            { tipoDoc: 'CC', documento: '1000000002', nombres: 'Agente', apellidos: 'Vigilancia', rol: 'Vigilancia', perfil: 'vigilancia', programa: 'Seguridad y Portería', correo: 'vigilancia@institucion.edu.co' }
        ].map(d => construirUsuario(Object.assign(
            { password: PASSWORD_DEMO, estado: 'Activo', activadoEn: new Date().toISOString() }, d)));
        guardarUsuarios(base);

        const por = doc => base.find(u => u.documento === doc);
        const santiago = por('1002345678'), valentina = por('1019876543'), carlos = por('79888777'), andres = por('1032444555');

        guardar(CLAVES.vehiculos, [
            { id: uuid().slice(0, 8), userId: santiago.id, tipo: 'Motocicleta', placa: 'XYZ12A', color: 'Negro', creado: new Date().toISOString() },
            { id: uuid().slice(0, 8), userId: carlos.id, tipo: 'Automóvil', placa: 'KLM456', color: 'Gris', creado: new Date().toISOString() }
        ]);
        guardar(CLAVES.dispositivos, [
            { id: uuid().slice(0, 8), userId: santiago.id, tipo: 'Portátil', marca: 'Lenovo', modelo: 'IdeaPad 3', serial: 'LNV-48213', creado: new Date().toISOString() },
            { id: uuid().slice(0, 8), userId: carlos.id, tipo: 'Portátil', marca: 'HP', modelo: 'ProBook 450', serial: 'HP-77310X', creado: new Date().toISOString() }
        ]);

        // Historial de ayer (pares entrada/salida) + intento denegado de hoy.
        const dia = new Date();
        dia.setDate(dia.getDate() - 1);
        const marca = (h, m) => { const d = new Date(dia); d.setHours(h, m, 0, 0); return d.toISOString(); };
        const puntoPrincipal = CONFIG_DEFECTO.puntos[0];
        const fila = (u, ts, tipo, resultado, motivo) => ({
            id: uuid().slice(0, 8), ts: ts, userId: u.id, documento: u.documento, nombre: nombreCompleto(u),
            rol: u.rol, programa: u.programa, punto: puntoPrincipal, tipo: tipo, resultado: resultado,
            motivo: motivo || '', metodo: 'QR', ms: 40 + Math.floor(Math.random() * 60)
        });
        const historial = [
            fila(carlos, marca(6, 52), 'Entrada', 'Aprobado'),
            fila(valentina, marca(7, 12), 'Entrada', 'Aprobado'),
            fila(santiago, marca(7, 15), 'Entrada', 'Aprobado'),
            fila(andres, marca(7, 21), 'Entrada', 'Denegado', MOTIVOS_ESTADO.Bloqueado),
            fila(valentina, marca(12, 40), 'Salida', 'Aprobado'),
            fila(santiago, marca(16, 5), 'Salida', 'Aprobado'),
            fila(carlos, marca(17, 30), 'Salida', 'Aprobado')
        ];
        const hoy = new Date(); hoy.setHours(Math.min(hoy.getHours(), 6), 58, 0, 0);
        if (hoy.getTime() <= Date.now()) historial.push(fila(andres, hoy.toISOString(), 'Entrada', 'Denegado', MOTIVOS_ESTADO.Bloqueado));
        guardar(CLAVES.accesos, historial);

        guardar(CLAVES.reportes, [{
            id: uuid().slice(0, 8), userId: andres.id, ts: marca(18, 10),
            descripcion: 'Perdí el celular en el bus; el carné digital estaba instalado en ese equipo.',
            estado: 'Pendiente', resolucion: ''
        }]);
        guardar(CLAVES.auditoria, [{
            id: uuid().slice(0, 8), ts: new Date().toISOString(), actor: 'Sistema',
            accion: 'Datos de demostración cargados', detalle: '6 usuarios, 2 vehículos, 2 dispositivos'
        }]);
        guardar(CLAVES.config, CONFIG_DEFECTO);
        guardar(CLAVES.version, VERSION_DATOS);
    }
    // Pasa los datos guardados con el QR dinámico (versión 1) al formato de QR fijo, sin perder lo ya registrado.
    function migrar() {
        const lista = usuarios();
        lista.forEach(function (u) {
            delete u.token;
            u.qrVersion = u.qrVersion || 1;
            if (u.activadoEn === undefined) u.activadoEn = u.estado === 'Inactivo' ? null : (u.creado || new Date().toISOString());
        });
        guardarUsuarios(lista);
        const cfg = leer(CLAVES.config, null);
        if (cfg) { delete cfg.qrVigenciaSeg; guardar(CLAVES.config, cfg); }
        guardar(CLAVES.version, VERSION_DATOS);
    }
    function iniciar() {
        if (!almacenamientoDisponible()) return false;
        const v = leer(CLAVES.version, null);
        if (v === '1' && usuarios().length > 0) migrar();
        else if (v !== VERSION_DATOS || usuarios().length === 0) sembrar();
        return true;
    }
    function reiniciarDemo() {
        sembrar();
        cerrarSesion();
    }

    /* ------------------------------ Interfaz común ------------------------------ */
    function toast(mensaje, tipo) {
        if (!document.getElementById('eg-toast-estilos')) {
            const st = document.createElement('style');
            st.id = 'eg-toast-estilos';
            st.textContent = '#eg-toasts{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:5000;display:flex;flex-direction:column;gap:8px;align-items:center;width:calc(100% - 32px);max-width:440px;pointer-events:none}' +
                '.eg-toast{background:#1f2933;color:#fff;padding:12px 18px;border-radius:10px;font:500 .95rem "Segoe UI",Roboto,Arial,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.28);border-left:5px solid #39A900;animation:eg-toast-in .22s ease;pointer-events:auto}' +
                '.eg-toast.eg-error{border-left-color:#dc3545}.eg-toast.eg-info{border-left-color:#17a2b8}' +
                '@keyframes eg-toast-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}' +
                '@media (prefers-reduced-motion:reduce){.eg-toast{animation:none}}';
            document.head.appendChild(st);
        }
        let cont = document.getElementById('eg-toasts');
        if (!cont) { cont = document.createElement('div'); cont.id = 'eg-toasts'; cont.setAttribute('role', 'status'); cont.setAttribute('aria-live', 'polite'); document.body.appendChild(cont); }
        const t = document.createElement('div');
        t.className = 'eg-toast' + (tipo === 'error' ? ' eg-error' : tipo === 'info' ? ' eg-info' : '');
        t.textContent = mensaje;
        cont.appendChild(t);
        setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 320); }, 3800);
    }

    function aCSV(filas) {
        const celda = v => '"' + String(v === null || v === undefined ? '' : v).replace(/"/g, '""') + '"';
        return filas.map(f => f.map(celda).join(',')).join('\r\n');
    }
    function descargar(nombre, contenido, tipoMime) {
        const blob = new Blob(['\ufeff' + contenido], { type: tipoMime || 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = nombre;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    // Cierra la sesión tras un periodo de inactividad (RF-036).
    function vigilarInactividad(minutos, alVencer) {
        let temporizador;
        const reiniciar = function () {
            clearTimeout(temporizador);
            temporizador = setTimeout(alVencer, minutos * 60000);
        };
        ['mousemove', 'keydown', 'click', 'touchstart'].forEach(ev => global.addEventListener(ev, reiniciar, { passive: true }));
        reiniciar();
    }

    /* ------------------------------ API pública ------------------------------ */
    global.EduGate = {
        // constantes
        ESTADOS, ROLES_COMUNIDAD, TIPOS_DOC, TIPOS_VEHICULO, TIPOS_DISPOSITIVO, PASSWORD_DEMO, MIN_PASSWORD,
        // utilidades
        esc, uuid, sha256Hex, fechaHora, hora, esHoy, mesAnio, nombreCompleto, avatar, fotoDe, reducirImagen, qrSvg,
        toast, aCSV, descargar, vigilarInactividad, almacenamientoDisponible,
        // validaciones
        validarDocumento, reglasPassword, passwordValida, validarCorreo, validarNombre, validarPlaca,
        // datos
        iniciar, reiniciarDemo, config, guardarConfig,
        usuarios, usuarioPorId, usuarioPorDocumento, crearUsuario, actualizarUsuario, cambiarEstado,
        accesos, accesosDe, presentes, estaDentro, vehiculos, vehiculosDe, dispositivos, dispositivosDe,
        reportes, auditoria, auditar,
        // sesión
        login, sesion, cerrarSesion, requerirSesion, rutaPorPerfil, solicitarRecuperacion, confirmarRecuperacion,
        // QR y acceso
        codigoQR, reemitirQR, tokenDePrueba, analizarToken, procesarEscaneo, procesarManual,
        // activos
        guardarVehiculo, eliminarVehiculo, guardarDispositivo, eliminarDispositivo,
        // reportes
        crearReporte, resolverReporte
    };

    global.EduGate.iniciar();
})(window);
