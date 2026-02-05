// Inspector - Gestión de Informes

function seleccionarArea(idUbicacion) {
    const modal = document.getElementById('modalActivos');
    const contenido = document.getElementById('modalContenidoActivos');

    modal.style.display = 'block';
    contenido.innerHTML = '<div class="loading">Cargando activos...</div>';

    fetch('api-activos-area.php?id_ubicacion=' + idUbicacion)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">' + data.error + '</p>';
                return;
            }

            if (data.activos && data.activos.length > 0) {
                document.getElementById('modalTituloArea').textContent = data.area.nombre_sede + ' - ' + data.area.area_especifica;

                let html = '<div class="table-container"><table class="data-table">';
                html += '<thead><tr>';
                html += '<th>Código QR</th>';
                html += '<th>Tipo</th>';
                html += '<th>Estado</th>';
                html += '<th>Última Inspección</th>';
                html += '<th>Acción</th>';
                html += '</tr></thead><tbody>';

                data.activos.forEach(activo => {
                    html += '<tr>';
                    html += '<td>' + escapeHtml(activo.codigo_qr) + '</td>';
                    html += '<td><span class="badge badge-' + activo.tipo_activo + '">' + capitalize(activo.tipo_activo) + '</span></td>';
                    html += '<td><span class="badge badge-' + activo.estado_operativo + '">' + capitalize(activo.estado_operativo) + '</span></td>';
                    html += '<td>' + (activo.ultima_inspeccion ? formatearFecha(activo.ultima_inspeccion) : 'Sin inspecciones') + '</td>';
                    html += '<td><button onclick="abrirFormularioInforme(' + activo.id_activo + ', \'' + escapeHtml(activo.codigo_qr) + '\', \'' + activo.tipo_activo + '\')" class="btn-primary btn-small">Crear Informe</button></td>';
                    html += '</tr>';
                });

                html += '</tbody></table></div>';
                contenido.innerHTML = html;
            } else {
                contenido.innerHTML = '<p style="text-align: center; color: #666; padding: 40px;">No hay activos en esta área</p>';
            }
        })
        .catch(error => {
            contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">Error al cargar activos: ' + error.message + '</p>';
        });
}

function cerrarModalActivos() {
    document.getElementById('modalActivos').style.display = 'none';
}

function abrirFormularioInforme(idActivo, codigoQR, tipoActivo) {
    // Resetear formulario primero
    document.getElementById('formInforme').reset();

    // Cargar datos actuales del activo
    fetch('api-datos-activo.php?id_activo=' + idActivo)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('id_activo').value = idActivo;
                document.getElementById('infoActivo').innerHTML =
                    '<strong>Activo:</strong> ' + escapeHtml(codigoQR) +
                    ' <span class="badge badge-' + tipoActivo + '">' + capitalize(tipoActivo) + '</span>' +
                    '<br><small>Estado actual: <span class="badge badge-' + data.estado_operativo + '">' + capitalize(data.estado_operativo) + '</span></small>';

                // Pre-cargar datos existentes
                if (data.fecha_fabricacion) {
                    document.getElementById('fecha_fabricacion').value = data.fecha_fabricacion;
                }
                if (data.fecha_vencimiento_carga) {
                    document.getElementById('fecha_vencimiento_carga').value = data.fecha_vencimiento_carga;
                }
                document.getElementById('estado_operativo').value = data.estado_operativo;
            }

            // Abrir modal
            document.getElementById('modalInforme').style.display = 'block';
        })
        .catch(error => {
            console.error('Error al cargar datos del activo:', error);
            // Abrir modal de todos modos
            document.getElementById('id_activo').value = idActivo;
            document.getElementById('infoActivo').innerHTML =
                '<strong>Activo:</strong> ' + escapeHtml(codigoQR) +
                ' <span class="badge badge-' + tipoActivo + '">' + capitalize(tipoActivo) + '</span>';
            document.getElementById('modalInforme').style.display = 'block';
        });
}

function cerrarModalInforme() {
    document.getElementById('modalInforme').style.display = 'none';
    document.getElementById('formInforme').reset();
}

// Función para cambiar de tab
function cambiarTab(tab) {
    // Ocultar todos los tabs
    document.querySelectorAll('.tab-content').forEach(content => {
        content.style.display = 'none';
        content.classList.remove('active');
    });

    // Desactivar todos los botones
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });

    // Activar tab seleccionado
    if (tab === 'crear') {
        document.getElementById('tab-crear').style.display = 'block';
        document.getElementById('tab-crear').classList.add('active');
        document.querySelectorAll('.tab-button')[0].classList.add('active');
    } else if (tab === 'historial') {
        document.getElementById('tab-historial').style.display = 'block';
        document.getElementById('tab-historial').classList.add('active');
        document.querySelectorAll('.tab-button')[1].classList.add('active');
        cargarHistorial();
    }
}

// Función para cargar historial
function cargarHistorial() {
    const contenedor = document.getElementById('contenidoHistorial');
    contenedor.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">Cargando historial...</div>';

    fetch('../../controllers/obtener-historial.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                let html = '<div style="overflow-x: auto;"><table class="data-table">';
                html += '<thead><tr>';
                html += '<th>Fecha</th>';
                html += '<th>Activo</th>';
                html += '<th>Fecha Venc. Anterior</th>';
                html += '<th>Fecha Venc. Nueva</th>';
                html += '<th>Estado Anterior</th>';
                html += '<th>Estado Nuevo</th>';
                html += '</tr></thead><tbody>';

                data.data.forEach(item => {
                    html += '<tr>';
                    html += '<td>' + formatearFechaHora(item.fecha_cambio) + '</td>';
                    html += '<td>' + escapeHtml(item.codigo_qr) + ' <span class="badge badge-' + item.tipo_activo + '">' + capitalize(item.tipo_activo) + '</span></td>';
                    html += '<td>' + (item.fecha_vencimiento_anterior ? formatearFecha(item.fecha_vencimiento_anterior) : '<span style="color: #999;">-</span>') + '</td>';
                    html += '<td>' + (item.fecha_vencimiento_nueva ? formatearFecha(item.fecha_vencimiento_nueva) : '<span style="color: #999;">-</span>') + '</td>';
                    html += '<td>' + (item.estado_anterior ? '<span class="badge badge-status-' + item.estado_anterior.toLowerCase().replace(' ', '-') + '">' + capitalize(item.estado_anterior) + '</span>' : '<span style="color: #999;">-</span>') + '</td>';
                    html += '<td>' + (item.estado_nuevo ? '<span class="badge badge-status-' + item.estado_nuevo.toLowerCase().replace(' ', '-') + '">' + capitalize(item.estado_nuevo) + '</span>' : '<span style="color: #999;">-</span>') + '</td>';
                    html += '</tr>';
                });

                html += '</tbody></table></div>';
                contenedor.innerHTML = html;
            } else {
                contenedor.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;">No hay cambios registrados en el historial</p>';
            }
        })
        .catch(error => {
            console.error('Error al cargar historial:', error);
            contenedor.innerHTML = '<p style="text-align: center; color: #e74c3c; padding: 20px;">Error al cargar el historial</p>';
        });
}

// Funciones auxiliares
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function capitalize(text) {
    if (!text) return '';
    return text.charAt(0).toUpperCase() + text.slice(1).replace('_', ' ');
}

function formatearFecha(fecha) {
    if (!fecha) return '';
    const date = new Date(fecha);
    return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatearFechaHora(fecha) {
    if (!fecha) return '';
    const date = new Date(fecha);
    const opciones = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' };
    return date.toLocaleDateString('es-ES', opciones);
}

// Inicialización
document.addEventListener('DOMContentLoaded', function () {
    // Enviar formulario
    document.getElementById('formInforme').addEventListener('submit', function (e) {
        e.preventDefault();

        const formData = new FormData(this);
        formData.append('id_usuario', this.dataset.userId);

        fetch('../../controllers/guardar-informe.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Informe creado exitosamente');
                    cerrarModalInforme();
                    cerrarModalActivos();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('Error al guardar el informe: ' + error.message);
            });
    });

    // Cerrar modales con ESC
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            cerrarModalActivos();
            cerrarModalInforme();
        }
    });
});
