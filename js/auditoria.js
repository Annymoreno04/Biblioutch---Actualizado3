// Función global para registrar acciones en la auditoría
async function registrarAuditoria(accion, detalle = '') {
    const currentUser = JSON.parse(sessionStorage.getItem('currentUser'));
    if (!currentUser) return;

    try {
        await fetch('../controllers/auditoria.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                usuario_nombre: currentUser.nombre,
                tipo_usuario: currentUser.rol,
                accion: accion,
                detalle: detalle
            })
        });
    } catch (error) {
        console.error('Error al registrar auditoría:', error);
    }
}
