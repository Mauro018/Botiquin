// Mostrar alertas desde parámetros URL
document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    const error = urlParams.get('error');
    const success = urlParams.get('success');

    if (error) {
        showAlert(decodeURIComponent(error), 'error');
    }

    if (success) {
        showAlert(decodeURIComponent(success), 'success');
    }
});

function showAlert(message, type) {
    const alert = document.getElementById('alert');
    if (alert) {
        alert.textContent = message;
        alert.className = 'alert alert-' + type;
        alert.style.display = 'block';
    }
}
