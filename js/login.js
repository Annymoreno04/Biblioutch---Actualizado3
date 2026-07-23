// ==============================
// ❌ USUARIOS QUEMADOS (ELIMINADO)
// ==============================

// // Usuarios del sistema
// const sistemUsuarios = [
//     { username: 'biblioutch', password: 'biblioutch123', nombre: 'Administrador', rol: 'Administrador' }
// ];

// ==============================
// 👁️ Toggle mostrar/ocultar contraseña
// ==============================

const togglePassword = document.getElementById('togglePassword');
const passwordInput = document.getElementById('password');
const eyeIcon = document.getElementById('eyeIcon');

togglePassword.addEventListener('click', function () {
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);

    if (type === 'text') {
        eyeIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M13.875 18.825A10.05 10.05 0 0112 19
                c-4.478 0-8.268-2.943-9.543-7
                a9.97 9.97 0 011.563-3.029
                m5.858.908a3 3 0 114.243 4.243
                M9.878 9.878l4.242 4.242
                M9.88 9.88l-3.29-3.29
                m7.532 7.532l3.29 3.29
                M3 3l3.59 3.59
                m0 0A9.953 9.953 0 0112 5
                c4.478 0 8.268 2.943 9.543 7
                a10.025 10.025 0 01-4.132 5.411
                m0 0L21 21" />
        `;
    } else {
        eyeIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M2.458 12C3.732 7.943 7.523 5 12 5
                c4.478 0 8.268 2.943 9.542 7
                -1.274 4.057-5.064 7-9.542 7
                -4.477 0-8.268-2.943-9.542-7z" />
        `;
    }
});

// ==============================
// 🔐 LOGIN CON BASE DE DATOS
// ==============================

const loginForm = document.getElementById('loginForm');
const errorMessage = document.getElementById('errorMessage');

loginForm.addEventListener('submit', async function (e) {
    e.preventDefault();

    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();

    try {

        const response = await fetch('controllers/auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ username, password })
        });

        const data = await response.json();

        if (data.success) {
            // ✅ Paso 1: Credenciales correctas -> ir a verificación
            sessionStorage.setItem('authStep', '1');

            window.location.href = 'views/verificacion.html';
        } else {
            mostrarError('Usuario o contraseña incorrectos');
        }

    } catch (error) {
        mostrarError('Error de conexión con el servidor');
        console.error(error);
    }
});

// ==============================
// ⚠️ Mostrar error
// ==============================

function mostrarError(mensaje) {
    errorMessage.textContent = mensaje;
    errorMessage.style.display = 'block';

    setTimeout(() => {
        errorMessage.style.display = 'none';
    }, 3000);
}
