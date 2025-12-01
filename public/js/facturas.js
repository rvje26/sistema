/**
 * JavaScript para formulario de registro de facturas
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Elementos del DOM
    const btnBuscar = document.getElementById('btnBuscarCursos');
    const resultadoBusqueda = document.getElementById('resultadoBusqueda');
    const checkboxNoEncontrado = document.getElementById('checkboxNoEncontrado');
    const checkNoEncontrado = document.getElementById('no_se_encontro_curso');
    const camposManuales = document.getElementById('camposManuales');
    
    // Evento: Buscar cursos
    if (btnBuscar) {
        btnBuscar.addEventListener('click', buscarCursos);
    }
    
    // Evento: Checkbox "No se encontró"
    if (checkNoEncontrado) {
        checkNoEncontrado.addEventListener('change', function() {
            if (this.checked) {
                mostrarCamposManuales();
                // Copiar cédula y email si ya se buscó
                const cedula = document.getElementById('cedula_busqueda').value;
                const email = document.getElementById('email_busqueda').value;
                
                document.getElementById('cedula').value = cedula;
                document.getElementById('email_manual').value = email;
            } else {
                ocultarCamposManuales();
            }
        });
    }
    
    /**
     * Buscar cursos del profesor
     */
    async function buscarCursos() {
        // Obtener valores
        const cedula = document.getElementById('cedula_busqueda').value.trim();
        const email = document.getElementById('email_busqueda').value.trim();
        const fechaInicio = document.getElementById('fecha_inicio_busqueda').value;
        const fechaFin = document.getElementById('fecha_fin_busqueda').value;
        
        // Validar
        if (!cedula) {
            mostrarError('Por favor ingrese la cédula del profesor');
            return;
        }
        
        if (!fechaInicio || !fechaFin) {
            mostrarError('Por favor seleccione el rango de fechas del curso');
            return;
        }
        
        // Mostrar loading
        btnBuscar.disabled = true;
        btnBuscar.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Buscando...';
        
        try {
            // Llamada AJAX
            const formData = new FormData();
            formData.append('cedula', cedula);
            formData.append('email', email);
            formData.append('fecha_inicio', fechaInicio);
            formData.append('fecha_fin', fechaFin);
            
            const response = await fetch('ajax/buscar_cursos.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                if (data.total > 0) {
                    mostrarResultados(data);
                } else {
                    mostrarSinResultados();
                }
            } else {
                mostrarError(data.error || 'Error en la búsqueda');
            }
            
        } catch (error) {
            console.error('Error:', error);
            mostrarError('Error de conexión. Intente nuevamente.');
        } finally {
            btnBuscar.disabled = false;
            btnBuscar.innerHTML = '<i class="bi bi-search me-2"></i>Buscar Cursos del Profesor';
        }
    }
    
    /**
     * Mostrar resultados de la búsqueda
     */
    function mostrarResultados(data) {
        let html = `
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                Se encontraron <strong>${data.total}</strong> curso(s) para este profesor
            </div>
            
            <div class="mb-3">
                <strong>Profesor:</strong> ${data.profesor.nombre}<br>
                <strong>Cédula:</strong> ${data.profesor.cedula}<br>
                <strong>Email:</strong> ${data.profesor.email || 'No registrado'}
            </div>
            
            <div class="mb-3">
                <label class="form-label"><strong>Seleccione el curso:</strong></label>
                <select class="form-select form-select-lg" id="selectCurso">
                    <option value="">-- Seleccione un curso --</option>
        `;
        
        data.cursos.forEach(curso => {
            html += `
                <option value='${JSON.stringify(curso)}'>
                    ${curso.nombre_curso} (${curso.codigo_curso}) - 
                    ${curso.fecha_inicio} a ${curso.fecha_fin}
                </option>
            `;
        });
        
        html += `
                </select>
            </div>
        `;
        
        resultadoBusqueda.innerHTML = html;
        resultadoBusqueda.style.display = 'block';
        checkboxNoEncontrado.style.display = 'none';
        
        // Event listener para selección de curso
        document.getElementById('selectCurso').addEventListener('change', function() {
            if (this.value) {
                const curso = JSON.parse(this.value);
                llenarDatosCurso(curso);
            }
        });
    }
    
    /**
     * Mostrar mensaje de sin resultados
     */
    function mostrarSinResultados() {
        resultadoBusqueda.innerHTML = `
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-2"></i>
                No se encontraron cursos para este profesor en el rango de fechas indicado.
            </div>
        `;
        resultadoBusqueda.style.display = 'block';
        checkboxNoEncontrado.style.display = 'block';
    }
    
    /**
     * Llenar campos hidden con datos del curso
     */
    function llenarDatosCurso(curso) {
        document.getElementById('profesor_curso_id').value = curso.profesor_curso_id;
        document.getElementById('curso_id').value = curso.curso_id;
        document.getElementById('nombre_profesor').value = curso.nombre_profesor;
        document.getElementById('cedula').value = curso.cedula;
        document.getElementById('email').value = curso.email || '';
        document.getElementById('nombre_curso').value = curso.nombre_curso;
        document.getElementById('codigo_curso').value = curso.codigo_curso;
        document.getElementById('fecha_inicio_curso').value = curso.fecha_inicio;
        document.getElementById('fecha_fin_curso').value = curso.fecha_fin;
        
        // Asegurar que checkbox esté desmarcado
        document.getElementById('no_se_encontro_curso').checked = false;
        ocultarCamposManuales();
        
        // Actualizar resumen
        actualizarResumen();
    }
    
    /**
     * Mostrar campos manuales
     */
    function mostrarCamposManuales() {
        camposManuales.style.display = 'block';
        resultadoBusqueda.style.display = 'none';
        
        // Limpiar campos hidden
        document.getElementById('profesor_curso_id').value = '';
        document.getElementById('curso_id').value = '';
        
        // Copiar cédula
        const cedula = document.getElementById('cedula_busqueda').value;
        document.getElementById('cedula').value = cedula;
    }
    
    /**
     * Ocultar campos manuales
     */
    function ocultarCamposManuales() {
        camposManuales.style.display = 'none';
    }
    
    /**
     * Actualizar resumen en tiempo real
     */
    function actualizarResumen() {
        const nombreProfesor = document.getElementById('nombre_profesor').value ||
                              document.getElementById('nombre_profesor_manual').value;
        const nombreCurso = document.getElementById('nombre_curso').value ||
                           document.getElementById('nombre_curso_manual').value;
        const numeroFactura = document.getElementById('numero_factura').value;
        const monto = document.getElementById('monto').value;
        const moneda = document.getElementById('moneda').value;
        
        if (nombreProfesor || nombreCurso || numeroFactura) {
            let html = '<dl class="row">';
            
            if (nombreProfesor) {
                html += `
                    <dt class="col-sm-5">Profesor:</dt>
                    <dd class="col-sm-7">${nombreProfesor}</dd>
                `;
            }
            
            if (nombreCurso) {
                html += `
                    <dt class="col-sm-5">Curso:</dt>
                    <dd class="col-sm-7">${nombreCurso}</dd>
                `;
            }
            
            if (numeroFactura) {
                html += `
                    <dt class="col-sm-5">N° Factura:</dt>
                    <dd class="col-sm-7"><strong>${numeroFactura}</strong></dd>
                `;
            }
            
            if (monto) {
                const simbolo = moneda === 'USD' ? '$' : '₡';
                html += `
                    <dt class="col-sm-5">Monto:</dt>
                    <dd class="col-sm-7"><strong class="text-success">${simbolo} ${parseFloat(monto).toFixed(2)}</strong></dd>
                `;
            }
            
            html += '</dl>';
            document.getElementById('resumenDatos').innerHTML = html;
        }
    }
    
    /**
     * Mostrar mensaje de error
     */
    function mostrarError(mensaje) {
        resultadoBusqueda.innerHTML = `
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-circle me-2"></i>
                ${mensaje}
            </div>
        `;
        resultadoBusqueda.style.display = 'block';
    }
    
    // Listeners para actualizar resumen
    const camposResumen = ['numero_factura', 'monto', 'moneda', 'nombre_profesor_manual', 'nombre_curso_manual'];
    camposResumen.forEach(id => {
        const elem = document.getElementById(id);
        if (elem) {
            elem.addEventListener('input', actualizarResumen);
            elem.addEventListener('change', actualizarResumen);
        }
    });
    
});