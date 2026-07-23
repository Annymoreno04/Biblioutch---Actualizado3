// Verificar paso anterior
const authStep = sessionStorage.getItem('authStep');
const authEmail = sessionStorage.getItem('authEmail');

if (authStep !== '2' || !authEmail) {
    window.location.href = '../index.html';
}

let codigoCorrecto = null;
let verificando = false;

const emailDisplay = document.getElementById('emailDisplay');
const codeOptions = document.getElementById('codeOptions');
const errorMessage = document.getElementById('errorMessage');
const reenviarBtn = document.getElementById('reenviarBtn');

emailDisplay.textContent = authEmail;

// Al cargar la página, pedir las opciones al servidor
async function cargarOpciones() {
    try {
        const response = await fetch('../controllers/obtener_opciones.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ correo: authEmail })
        });

        const data = await response.json();

        if (data.success) {
            mostrarOpciones(data.opciones);
        } else {
            mostrarError(data.message || 'Error al obtener las opciones');
            codeOptions.innerHTML = `<button class="code-btn" onclick="location.reload()" style="width:auto;padding:0 20px;font-size:16px;">Reintentar</button>`;
        }
    } catch (error) {
        mostrarError('Error de conexión con el servidor');
        codeOptions.innerHTML = `<button class="code-btn" onclick="location.reload()" style="width:auto;padding:0 20px;font-size:16px;">Reintentar</button>`;
    }
}

function mostrarOpciones(opciones) {
    codeOptions.innerHTML = opciones.map(num => `
        <button class="code-btn" onclick="seleccionarCodigo(${num}, this)">${num}</button>
    `).join('');
}

async function seleccionarCodigo(codigo, btn) {
    if (verificando) return;

    verificando = true;
    ocultarError();

    // Deshabilitar todos los botones
    document.querySelectorAll('.code-btn').forEach(b => b.disabled = true);

    try {
        const response = await fetch('../controllers/verificar_codigo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ correo: authEmail, codigo })
        });

        const data = await response.json();

        if (data.success) {
            // Autenticación completada
            sessionStorage.setItem('currentUser', JSON.stringify(data.user));
            sessionStorage.setItem('isLoggedIn', 'true');
            sessionStorage.removeItem('authStep');
            sessionStorage.removeItem('authEmail');

            window.location.href = 'dashboard.html';
        } else {
            mostrarError(data.message || 'El código ingresado es incorrecto');
            verificando = false;
            codigoCorrecto = null;

            // Recargar opciones después de un error
            setTimeout(() => {
                document.querySelectorAll('.code-btn').forEach(b => b.disabled = false);
                cargarOpciones();
            }, 1500);
        }
    } catch (error) {
        mostrarError('Error de conexión con el servidor');
        verificando = false;
        document.querySelectorAll('.code-btn').forEach(b => b.disabled = false);
    }
}

// Reenviar código
reenviarBtn.addEventListener('click', async function(e) {
    e.preventDefault();

    this.textContent = 'Enviando...';
    this.style.pointerEvents = 'none';
    ocultarError();

    try {
        const response = await fetch('../controllers/reenviar_codigo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ correo: authEmail })
        });

        const data = await response.json();

        if (data.success) {
            // Recargar opciones
            await cargarOpciones();
            this.textContent = 'Reenviar código';
            this.style.pointerEvents = 'auto';
        } else {
            mostrarError(data.message || 'Error al reenviar el código');
            this.textContent = 'Reenviar código';
            this.style.pointerEvents = 'auto';
        }
    } catch (error) {
        mostrarError('Error de conexión con el servidor');
        this.textContent = 'Reenviar código';
        this.style.pointerEvents = 'auto';
    }
});

function mostrarError(mensaje) {
    errorMessage.textContent = mensaje;
    errorMessage.style.display = 'block';
}

function ocultarError() {
    errorMessage.style.display = 'none';
}

// Cargar opciones al iniciar
cargarOpciones();
