// Sistema de paginación con AJAX sin recargar página

function cambiarPagina(pagina, seccion) {
    const url = `${seccion}.php?pagina=${pagina}`;

    fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            // Crear un parser temporal
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            // Obtener el contenido de la tabla y paginación
            const nuevaTabla = doc.querySelector('.card table');
            const nuevaPaginacion = doc.querySelector('.paginacion');

            const tablaActual = document.querySelector('.card table');
            const paginacionActual = document.querySelector('.paginacion');

            if (nuevaTabla && tablaActual) {
                tablaActual.outerHTML = nuevaTabla.outerHTML;
            }

            if (paginacionActual) {
                if (nuevaPaginacion) {
                    paginacionActual.outerHTML = nuevaPaginacion.outerHTML;
                } else {
                    paginacionActual.remove();
                }
            } else if (nuevaPaginacion && tablaActual) {
                tablaActual.insertAdjacentHTML('afterend', nuevaPaginacion.outerHTML);
            }

            // Actualizar URL sin recargar
            window.history.pushState({}, '', url);
        })
        .catch(error => {
            console.error('Error al cargar página:', error);
        });
}

function cambiarPaginaInforme(pagina) {
    const params = new URLSearchParams(window.location.search);
    params.set('tab', 'informes');
    params.set('pagina_informe', pagina);

    const url = window.location.pathname + '?' + params.toString();

    fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#informes-lista');
            const contenidoActual = document.querySelector('#informes-lista');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            window.history.pushState({}, '', url);
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function cambiarPaginaReporte(pagina) {
    const params = new URLSearchParams(window.location.search);
    params.set('tab', 'reportes');
    params.set('pagina_reporte', pagina);

    const url = window.location.pathname + '?' + params.toString();

    fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#reportes-lista');
            const contenidoActual = document.querySelector('#reportes-lista');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            window.history.pushState({}, '', url);
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function cambiarPaginaDashboard(pagina) {
    fetch('dashboard.php?pagina_dashboard=' + pagina, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#alertas-contenido');
            const contenidoActual = document.querySelector('#alertas-contenido');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('pagina_dashboard', pagina);
            window.history.pushState({}, '', url.toString());
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Funciones para paginación del inspector

function cambiarPaginaInspectorDashboard(pagina) {
    fetch('dashboard.php?pagina=' + pagina, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#activos-inspector-contenido');
            const contenidoActual = document.querySelector('#activos-inspector-contenido');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('pagina', pagina);
            window.history.pushState({}, '', url.toString());
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function cambiarPaginaVencidos(pagina) {
    fetch('alertas.php?pagina_vencidos=' + pagina, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#vencidos-lista');
            const contenidoActual = document.querySelector('#vencidos-lista');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('pagina_vencidos', pagina);
            window.history.pushState({}, '', url.toString());
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function cambiarPaginaProximos(pagina) {
    fetch('alertas.php?pagina_proximos=' + pagina, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#proximos-lista');
            const contenidoActual = document.querySelector('#proximos-lista');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('pagina_proximos', pagina);
            window.history.pushState({}, '', url.toString());
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function cambiarPaginaReportesInspector(pagina) {
    const params = new URLSearchParams(window.location.search);
    params.set('pagina', pagina);

    const url = window.location.pathname + '?' + params.toString();

    fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#reportes-inspector-lista');
            const contenidoActual = document.querySelector('#reportes-inspector-lista');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            window.history.pushState({}, '', url);
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function cambiarPaginaInspecciones(pagina) {
    const url = new URL(window.location.href);
    url.searchParams.set('pagina_inspecciones', pagina);

    fetch(url.toString(), {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const nuevoContenido = doc.querySelector('#inspecciones-lista');
            const contenidoActual = document.querySelector('#inspecciones-lista');

            if (nuevoContenido && contenidoActual) {
                contenidoActual.innerHTML = nuevoContenido.innerHTML;
            }

            window.history.pushState({}, '', url.toString());
        })
        .catch(error => {
            console.error('Error:', error);
        });
}
