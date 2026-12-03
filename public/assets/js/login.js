'use strict';

const togglePassword = document.getElementById('toggle-password');
const passwordInput = document.getElementById('contrasena');

if (togglePassword && passwordInput) {
    togglePassword.addEventListener('click', () => {
        const visible = passwordInput.type === 'password';
        passwordInput.type = visible ? 'text' : 'password';
        togglePassword.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
        togglePassword.innerHTML = visible
            ? '<i class="fa-solid fa-eye-slash"></i>'
            : '<i class="fa-solid fa-eye"></i>';
    });
}
