// Gestión de Reportes e Informes - Admin
function cambiarTab(tab) {
    // Actualizar botones
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');

    // Actualizar contenido
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.getElementById('tab-' + tab).classList.add('active');

    // Actualizar URL sin recargar
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.pushState({}, '', url);
}

function exportarPDFInformes() {
    verPDF('exportar-pdf-informes.php');
}

function exportarPDFReportes() {
    verPDF('exportar-pdf-reportes.php');
}

function verPDF(url) {
    const modal = document.getElementById('modalPDF');
    const iframe = document.getElementById('pdfFrame');

    modal.style.display = 'block';
    iframe.src = url;
}

function cerrarModalPDF() {
    const modal = document.getElementById('modalPDF');
    const iframe = document.getElementById('pdfFrame');

    modal.style.display = 'none';
    iframe.src = '';
}

function verDetalleInforme(id) {
    const modal = document.getElementById('modalDetalle');
    const contenido = document.getElementById('modalContenido');
    const titulo = document.getElementById('modalTitulo');

    modal.style.display = 'block';
    titulo.textContent = 'Informe de Inspección #' + id;
    contenido.innerHTML = '<div class="loading-spinner"><div class="spinner"></div><p style="margin-top: 15px; color: #666;">Cargando información...</p></div>';

    fetch('api-detalle-informe.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">' + data.error + '</p>';
                return;
            }

            let html = '';

            // Información del Activo
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg> Información del Activo</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Código QR</strong><span>' + escapeHtml(data.codigo_qr) + '</span></div>';
            html += '<div class="modal-item"><strong>Tipo de Activo</strong><span class="badge badge-' + data.tipo_activo + '">' + capitalize(data.tipo_activo) + '</span></div>';
            if (data.marca_modelo) {
                html += '<div class="modal-item"><strong>Marca/Modelo</strong><span>' + escapeHtml(data.marca_modelo) + '</span></div>';
            }
            html += '</div></div>';

            // Ubicación
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> Ubicación</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Sede</strong><span>' + escapeHtml(data.nombre_sede) + '</span></div>';
            html += '<div class="modal-item"><strong>Área Específica</strong><span>' + escapeHtml(data.area_especifica) + '</span></div>';
            if (data.ubicacion_descripcion) {
                html += '<div class="modal-item" style="grid-column: 1 / -1;"><strong>Descripción</strong><span>' + escapeHtml(data.ubicacion_descripcion) + '</span></div>';
            }
            html += '</div></div>';

            // Resultado
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg> Resultado de la Inspección</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Resultado General</strong><span class="badge badge-resultado-' + data.resultado_general + '">' + capitalize(data.resultado_general) + '</span></div>';
            html += '<div class="modal-item"><strong>Requiere Mantenimiento</strong><span>' + (data.requiere_mantenimiento == 1 ? 'Sí' : 'No') + '</span></div>';
            html += '<div class="modal-item"><strong>Fecha de Inspección</strong><span>' + formatearFecha(data.fecha_inspeccion) + '</span></div>';
            html += '</div></div>';

            // Observaciones
            if (data.observaciones) {
                html += '<div class="modal-section">';
                html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> Observaciones</h3>';
                html += '<div class="modal-item" style="white-space: pre-wrap;">' + escapeHtml(data.observaciones) + '</div>';
                html += '</div>';
            }

            // Inspector
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Inspector</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Nombre</strong><span>' + escapeHtml(data.inspector) + '</span></div>';
            html += '<div class="modal-item"><strong>Email</strong><span>' + escapeHtml(data.inspector_email) + '</span></div>';
            html += '</div></div>';

            // Fechas adicionales - Comparación antes/después
            if (data.fecha_vencimiento_propuesta || data.estado_operativo_propuesto) {
                html += '<div class="modal-section" style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; border-radius: 5px;">';
                html += '<h3 style="color: #856404;"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Cambios Propuestos por el Inspector</h3>';
                html += '<div class="modal-grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 15px;">';

                if (data.fecha_vencimiento_propuesta) {
                    html += '<div class="modal-item" style="background: white; padding: 10px; border-radius: 4px;"><strong style="color: #666;">Campo</strong><span>Fecha de Vencimiento</span></div>';
                    html += '<div class="modal-item" style="background: #f8d7da; padding: 10px; border-radius: 4px; border-left: 3px solid #dc3545;"><strong style="color: #721c24;">Fecha Actual</strong><span style="font-size: 16px; font-weight: bold;">' + (data.fecha_vencimiento_actual ? formatearFecha(data.fecha_vencimiento_actual) : 'Sin fecha') + '</span></div>';
                    html += '<div class="modal-item" style="background: #d4edda; padding: 10px; border-radius: 4px; border-left: 3px solid #28a745;"><strong style="color: #155724;">Fecha Propuesta</strong><span style="font-size: 16px; font-weight: bold; color: #28a745;">' + formatearFecha(data.fecha_vencimiento_propuesta) + '</span></div>';
                }

                if (data.estado_operativo_propuesto) {
                    html += '<div class="modal-item" style="background: white; padding: 10px; border-radius: 4px;"><strong style="color: #666;">Campo</strong><span>Estado Operativo</span></div>';
                    html += '<div class="modal-item" style="background: #f8d7da; padding: 10px; border-radius: 4px; border-left: 3px solid #dc3545;"><strong style="color: #721c24;">Estado Actual</strong><span style="font-size: 16px; font-weight: bold;">' + capitalize(data.estado_operativo_actual || 'Sin estado') + '</span></div>';
                    html += '<div class="modal-item" style="background: #d4edda; padding: 10px; border-radius: 4px; border-left: 3px solid #28a745;"><strong style="color: #155724;">Estado Propuesto</strong><span style="font-size: 16px; font-weight: bold; color: #28a745;">' + capitalize(data.estado_operativo_propuesto) + '</span></div>';
                }

                html += '</div>';
                html += '<p style="margin-top: 10px; font-size: 13px; color: #856404;"><strong>⚠️ Nota:</strong> Al aprobar este informe, el activo se actualizará con los valores propuestos.</p>';
                html += '</div>';
            }

            contenido.innerHTML = html;
        })
        .catch(error => {
            contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">Error al cargar los datos: ' + error.message + '</p>';
        });
}

function verDetalleReporte(id) {
    const modal = document.getElementById('modalDetalle');
    const contenido = document.getElementById('modalContenido');
    const titulo = document.getElementById('modalTitulo');

    modal.style.display = 'block';
    titulo.textContent = 'Reporte de Problema #' + id;
    contenido.innerHTML = '<div class="loading-spinner"><div class="spinner"></div><p style="margin-top: 15px; color: #666;">Cargando información...</p></div>';

    fetch('api-detalle-reporte.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">' + data.error + '</p>';
                return;
            }

            let html = '';

            // Información del Activo
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg> Información del Activo</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Código QR</strong><span>' + escapeHtml(data.codigo_qr) + '</span></div>';
            html += '<div class="modal-item"><strong>Tipo de Activo</strong><span class="badge badge-' + data.tipo_activo + '">' + capitalize(data.tipo_activo.replace('_', ' ')) + '</span></div>';
            if (data.marca_modelo) {
                html += '<div class="modal-item"><strong>Marca/Modelo</strong><span>' + escapeHtml(data.marca_modelo) + '</span></div>';
            }
            html += '</div></div>';

            // Ubicación
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> Ubicación</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Sede</strong><span>' + escapeHtml(data.nombre_sede) + '</span></div>';
            html += '<div class="modal-item"><strong>Área Específica</strong><span>' + escapeHtml(data.area_especifica) + '</span></div>';
            html += '</div></div>';

            // Detalles del Reporte
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Detalles del Reporte</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Tipo de Reporte</strong><span class="badge badge-tipo-' + data.tipo_reporte + '">' + capitalize(data.tipo_reporte) + '</span></div>';
            html += '<div class="modal-item"><strong>Prioridad</strong><span class="badge-prioridad badge-prioridad-' + data.prioridad + '">' + capitalize(data.prioridad) + '</span></div>';
            html += '<div class="modal-item"><strong>Estado</strong><span class="badge badge-estado-' + data.estado + '">' + capitalize(data.estado.replace('_', ' ')) + '</span></div>';
            html += '<div class="modal-item"><strong>Fecha de Reporte</strong><span>' + formatearFechaHora(data.fecha_reporte) + '</span></div>';
            html += '</div>';

            // Alerta si es reporte de mantenimiento
            if (data.tipo_reporte === 'mantenimiento') {
                html += '<div style="margin-top: 15px; padding: 12px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 4px;">';
                html += '<p style="margin: 0; color: #856404; font-size: 14px;"><strong>⚠️ Nota:</strong> Al aprobar este reporte, el activo será marcado automáticamente como "En Mantenimiento".</p>';
                html += '</div>';
            }

            html += '</div>';

            // Descripción
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> Descripción del Problema</h3>';
            html += '<div class="modal-item" style="white-space: pre-wrap;">' + escapeHtml(data.descripcion) + '</div>';
            html += '</div>';

            // Foto
            if (data.foto_reporte) {
                html += '<div class="modal-section">';
                html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg> Evidencia Fotográfica</h3>';
                html += '<div class="modal-foto">';
                html += '<a href="../../uploads/reportes/' + escapeHtml(data.foto_reporte) + '" target="_blank">';
                html += '<img src="../../uploads/reportes/' + escapeHtml(data.foto_reporte) + '" alt="Foto del reporte">';
                html += '</a>';
                html += '<p style="margin-top: 10px; color: #666; font-size: 13px;">Haz clic en la imagen para verla en tamaño completo</p>';
                html += '</div></div>';
            }

            // Inspector
            html += '<div class="modal-section">';
            html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Inspector</h3>';
            html += '<div class="modal-grid">';
            html += '<div class="modal-item"><strong>Nombre</strong><span>' + escapeHtml(data.inspector) + '</span></div>';
            html += '<div class="modal-item"><strong>Email</strong><span>' + escapeHtml(data.inspector_email) + '</span></div>';
            html += '</div></div>';

            // Resolución
            if (data.notas_resolucion) {
                html += '<div class="modal-section">';
                html += '<h3><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg> Resolución</h3>';
                html += '<div class="modal-grid">';
                html += '<div class="modal-item"><strong>Fecha de Resolución</strong><span>' + formatearFecha(data.fecha_resolucion) + '</span></div>';
                html += '<div class="modal-item" style="grid-column: 1 / -1;"><strong>Notas</strong><span style="white-space: pre-wrap;">' + escapeHtml(data.notas_resolucion) + '</span></div>';
                html += '</div></div>';
            }

            contenido.innerHTML = html;
        })
        .catch(error => {
            contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">Error al cargar los datos: ' + error.message + '</p>';
        });
}

function cerrarModal() {
    document.getElementById('modalDetalle').style.display = 'none';
}

// Cerrar modal al hacer clic fuera
window.onclick = function (event) {
    const modal = document.getElementById('modalDetalle');
    if (event.target === modal) {
        cerrarModal();
    }
};

// Cerrar modal con tecla ESC
document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        cerrarModal();
    }
});

// Funciones auxiliares
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function capitalize(text) {
    if (!text) return '';
    return text.charAt(0).toUpperCase() + text.slice(1);
}

function formatearFecha(fecha) {
    if (!fecha) return '';
    const date = new Date(fecha);
    return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatearFechaHora(fecha) {
    if (!fecha) return '';
    const date = new Date(fecha);
    return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
// Funciones de aprobación y rechazo
function aprobarInforme(id) {
    if (!confirm('¿Está seguro de aprobar esta inspección? Se actualizará el estado del activo.')) {
        return;
    }

    fetch('../../controllers/aprobar-rechazar.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=aprobar&tipo=informe&id=${id}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Inspección aprobada exitosamente. El activo ha sido actualizado.');
                location.reload();
            } else {
                alert('Error al aprobar: ' + (data.message || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
}

function rechazarInforme(id) {
    const modal = document.getElementById('modalRechazo');
    document.getElementById('rechazoId').value = id;
    document.getElementById('rechazoTipo').value = 'informe';
    modal.style.display = 'block';
}

function aprobarReporte(id) {
    if (!confirm('¿Está seguro de aprobar este reporte de mantenimiento?')) {
        return;
    }

    fetch('../../controllers/aprobar-rechazar.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=aprobar&tipo=reporte&id=${id}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Reporte aprobado exitosamente.');
                location.reload();
            } else {
                alert('Error al aprobar: ' + (data.message || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
}

function rechazarReporte(id) {
    const modal = document.getElementById('modalRechazo');
    document.getElementById('rechazoId').value = id;
    document.getElementById('rechazoTipo').value = 'reporte';
    modal.style.display = 'block';
}

function cerrarModalRechazo() {
    const modal = document.getElementById('modalRechazo');
    modal.style.display = 'none';
    document.getElementById('formRechazo').reset();
}

function enviarRechazo(event) {
    event.preventDefault();

    const id = document.getElementById('rechazoId').value;
    const tipo = document.getElementById('rechazoTipo').value;
    const motivo = document.getElementById('motivoRechazo').value.trim();

    if (!motivo) {
        alert('Debe especificar el motivo del rechazo');
        return;
    }

    fetch('../../controllers/aprobar-rechazar.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=rechazar&tipo=${tipo}&id=${id}&motivo=${encodeURIComponent(motivo)}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Registro rechazado exitosamente. El inspector será notificado.');
                cerrarModalRechazo();
                location.reload();
            } else {
                alert('Error al rechazar: ' + (data.message || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al procesar la solicitud');
        });
}

// Cerrar modal al hacer clic fuera de él
window.onclick = function (event) {
    const modalRechazo = document.getElementById('modalRechazo');
    if (event.target === modalRechazo) {
        cerrarModalRechazo();
    }
}