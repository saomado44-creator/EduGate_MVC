/* =====================================================================
   Puente de sesión PHP -> frontends originales de EduGate.
   El login real lo hace PHP (base de datos). Tus pantallas originales validan
   la sesión con edugate-store.js, así que aquí se registra a la persona que PHP
   ya autenticó y se abre su sesión en el almacén del navegador.
   Debe cargarse justo después de edugate-store.js.
   ===================================================================== */
(function () {
    'use strict';

    var P = window.EDUGATE_PHP;
    var E = window.EduGate;
    if (!P || !E) return;

    if (!P.usuario) {   // pantalla de ingreso: la sesión la valida PHP con la base de datos
        try { window.sessionStorage.removeItem('edugate_sesion'); } catch (e) { /* nada */ }
        ['link-registro', 'link-recuperar'].forEach(function (id) {
            var a = document.getElementById(id);
            if (a) a.style.display = 'none';
        });
        var demo = document.querySelector('.demo-box');
        if (demo) demo.style.display = 'none';
        return;
    }

    var d = P.usuario;
    var u = E.usuarioPorDocumento(d.documento);

    if (!u) {
        var r = E.crearUsuario({
            tipoDoc: d.tipoDoc,
            documento: d.documento,
            nombres: d.nombres,
            apellidos: d.apellidos,
            rol: d.rol,
            perfil: d.perfil,
            programa: d.programa,
            correo: d.correo,
            password: E.PASSWORD_DEMO,   // marcador: el ingreso real se valida en PHP, no con esta clave
            estado: 'Activo',
            activadoEn: new Date().toISOString()
        }, { auditar: false });

        if (!r.ok) {
            window.alert('No se pudo abrir tu sesión en la plataforma: ' + r.error);
            window.location.replace(P.salida);
            return;
        }
        u = r.usuario;
    } else {
        // Mantiene al día los datos que vienen de la base de datos.
        E.actualizarUsuario(u.id, {
            perfil: d.perfil,
            rol: d.rol,
            nombres: d.nombres,
            apellidos: d.apellidos,
            correo: d.correo,
            programa: d.programa
        });
    }

    try {
        window.sessionStorage.setItem('edugate_sesion', JSON.stringify({ userId: u.id, desde: Date.now() }));
    } catch (e) { /* sin almacenamiento de sesión */ }
})();
