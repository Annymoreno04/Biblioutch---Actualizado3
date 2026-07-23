const authStep = sessionStorage.getItem('authStep');
if (authStep !== '1') {
    window.location.href = '../index.html';
}

const form = document.getElementById('verificacionForm');
const correoInput = document.getElementById('correo');
const errorMessage = document.getElementById('errorMessage');
const successMessage = document.getElementById('successMessage');
const btnContinuar = document.getElementById('btnContinuar');

form.addEventListener('submit', async function(e) {
    e.preventDefault();

    const correo = correoInput.value.trim();

    if (!correo) {
        mostrarError('Ingrese un correo institucional');
        return;
    }

    if (!correo.endsWith('.edu.co') && !correo.includes('@')) {
        mostrarError('Ingrese un correo institucional válido');
        return;
    }

    btnContinuar.disabled = true;
    btnContinuar.textContent = 'Verificando...';
    ocultarError();
    ocultarSuccess();

    try {
        const response = await fetch('../controllers/verificar_correo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ correo })
        });

        const data = await response.json();

        if (data.success) {
            sessionStorage.setItem('authEmail', correo);
            sessionStorage.setItem('authStep', '2');
            window.location.href = 'codigo.html';
        } else {
            mostrarError(data.message || 'Error al verificar el correo');
            btnContinuar.disabled = false;
            btnContinuar.textContent = 'Continuar';
        }
    } catch (error) {
        mostrarError('Error de conexión con el servidor');
        btnContinuar.disabled = false;
        btnContinuar.textContent = 'Continuar';
    }
});

function mostrarError(mensaje) {
    errorMessage.textContent = mensaje;
    errorMessage.style.display = 'block';
    successMessage.style.display = 'none';
}

function ocultarError() {
    errorMessage.style.display = 'none';
}

function mostrarSuccess(mensaje) {
    successMessage.textContent = mensaje;
    successMessage.style.display = 'block';
    errorMessage.style.display = 'none';
}

function ocultarSuccess() {
    successMessage.style.display = 'none';
}
