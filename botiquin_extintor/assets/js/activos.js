// activos.js - Funcionalidad para filtrar activos en admin/activos.php

function filtrarActivos(tipo) {
    const filas = document.querySelectorAll('#tablaActivos tbody tr');
    const botones = document.querySelectorAll('.filters:first-of-type .filter-btn');

    botones.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');

    filas.forEach(fila => {
        const tipoActivo = fila.dataset.tipo;
        const cumpleTipo = tipo === 'todos' || tipoActivo === tipo;

        if (cumpleTipo) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}

function filtrarPorEstado(estado) {
    const filas = document.querySelectorAll('#tablaActivos tbody tr');
    const botones = document.querySelectorAll('.filters:last-of-type .filter-btn');

    botones.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');

    filas.forEach(fila => {
        const estadoActivo = fila.dataset.estado || 'activo';

        if (estado === 'todos') {
            fila.style.display = '';
        } else if (estado === 'activos' && estadoActivo === 'activo') {
            fila.style.display = '';
        } else if (estado === 'inactivos' && estadoActivo === 'inactivo') {
        });
}
