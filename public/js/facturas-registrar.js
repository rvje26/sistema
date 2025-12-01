/**
 * JavaScript para formulario de registro de facturas
 * Versión LIMPIA - Sin conflictos
 */

document.addEventListener('DOMContentLoaded', function() {
    
    console.log('✅ facturas-registrar.js cargado');
    
    const btnBuscar = document.getElementById('btnBuscarCursos');
    const btnBuscarProfesor = document.getElementById('btnBuscarProfesor');
    const resultadoBusqueda = document.getElementById('resultadoBusqueda');
    const resultadoProfesor = document.getElementById('resultadoProfesor');
    
    let profesorEncontrado = null;
    
    if (btnBuscar) {
        btnBuscar.addEventListener('click', buscarCursos);
    }
    
    if (btnBuscarProfesor) {
        btnBuscarProfesor.addEventListener('click', buscarProfesor);
    }
    
    async function buscarCursos() {
        const cedula = document.getElementById('cedula_busqueda').value.trim();
        const email = document.getElementById('email_busqueda').value.trim();
        const fechaInicio = document.getElementById('fecha_inicio_busqueda').value;
        const fechaFin = document.getElementById('fecha_fin_busqueda').value;
        
        if (!cedula || !fechaInicio || !fechaFin) {
            alert('Por favor complete la cédula y las fechas');
            return;
        }
        
        btnBuscar.disabled = true;
        btnBuscar.textContent = 'Buscando...';
        
        try {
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
            
            if (data.success && data.total > 0) {
                profesorEncontrado = data.profesor;
                mostrarResultados(data);
            } else {
                await verificarProfesorExiste(cedula);
            }
        } catch (error) {
            alert('Error de conexión');
        } finally {
            btnBuscar.disabled = false;
            btnBuscar.innerHTML = '<i class="bi bi-search me-2"></i>Buscar Cursos del Profesor en Moodle';
        }
    }
    
    async function verificarProfesorExiste(cedula) {
        try {
            const response = await fetch('ajax/buscar_profesor.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'termino=' + encodeURIComponent(cedula)
            });
            
            const data = await response.json();
            
            if (data.success && data.profesores.length > 0) {
                profesorEncontrado = {
                    nombre: data.profesores[0].nombre_completo,
                    cedula: data.profesores[0].cedula,
                    email: data.profesores[0].email,
                    telefono: data.profesores[0].telefono
                };
                mostrarMensajeProfesorExiste();
            } else {
                mostrarMensajeProfesorNoExiste();
            }
        } catch (error) {
            mostrarMensajeProfesorNoExiste();
        }
    }
    
    function mostrarMensajeProfesorExiste() {
        if (!profesorEncontrado) return;
        
        resultadoBusqueda.innerHTML = `
            <div class="alert alert-warning">
                <strong>No se encontraron cursos en ese rango de fechas.</strong><br><br>
                <div class="alert alert-info">
                    ✅ <strong>Profesor encontrado:</strong><br>
                    ${e(profesorEncontrado.nombre)}<br>
                    Cédula: ${e(profesorEncontrado.cedula)}
                </div>
                <strong>→ Marque el checkbox de abajo para continuar con ingreso manual.</strong>
            </div>
        `;
        resultadoBusqueda.style.display = 'block';
        
        // Auto-llenar campos cuando marque el checkbox
        const checkbox = document.getElementById('no_se_encontro_curso');
        if (checkbox) {
            const llenarDatos = () => {
                if (checkbox.checked && profesorEncontrado) {
                    document.getElementById('cedula_manual').value = profesorEncontrado.cedula || '';
                    document.getElementById('nombre_profesor_manual').value = profesorEncontrado.nombre || '';
                    document.getElementById('email_manual').value = profesorEncontrado.email || '';
                    document.getElementById('telefono_manual').value = profesorEncontrado.telefono || '';
                    document.getElementById('cedula').value = profesorEncontrado.cedula || '';
                }
            };
            
            checkbox.removeEventListener('change', llenarDatos);
            checkbox.addEventListener('change', llenarDatos);
        }
    }
    
    function mostrarMensajeProfesorNoExiste() {
        resultadoBusqueda.innerHTML = `
            <div class="alert alert-danger">
                <strong>⚠️ No se encontró el profesor ni cursos.</strong><br><br>
                <strong>→ Marque el checkbox de abajo para ingresar todos los datos manualmente.</strong>
            </div>
        `;
        resultadoBusqueda.style.display = 'block';
    }
    
    function mostrarResultados(data) {
        let html = `
            <div class="alert alert-success">✅ Se encontraron ${data.total} curso(s)</div>
            <strong>Profesor:</strong> ${e(data.profesor.nombre)}<br>
            <label class="mt-3"><strong>Seleccione el curso:</strong></label>
            <select class="form-select" id="selectCurso">
                <option value="">-- Seleccione --</option>
        `;
        
        data.cursos.forEach(curso => {
            const json = JSON.stringify(curso).replace(/"/g, '&quot;');
            html += `<option value='${json}'>${e(curso.nombre_curso)} - ${curso.fecha_inicio}</option>`;
        });
        
        html += '</select>';
        resultadoBusqueda.innerHTML = html;
        resultadoBusqueda.style.display = 'block';
        
        document.getElementById('selectCurso').addEventListener('change', function() {
            if (this.value) {
                const curso = JSON.parse(this.value.replace(/&quot;/g, '"'));
                llenarCurso(curso);
            }
        });
    }
    
    function llenarCurso(c) {
        document.getElementById('profesor_curso_id').value = c.profesor_curso_id;
        document.getElementById('curso_id').value = c.curso_id;
        document.getElementById('nombre_profesor').value = c.nombre_profesor;
        document.getElementById('cedula').value = c.cedula;
        document.getElementById('email').value = c.email || '';
        document.getElementById('nombre_curso').value = c.nombre_curso;
        document.getElementById('codigo_curso').value = c.codigo_curso;
        document.getElementById('fecha_inicio_curso').value = c.fecha_inicio;
        document.getElementById('fecha_fin_curso').value = c.fecha_fin;
    }
    
    async function buscarProfesor() {
        const termino = document.getElementById('busqueda_profesor_manual').value.trim();
        if (!termino) {
            alert('Ingrese cédula o nombre');
            return;
        }
        
        try {
            const response = await fetch('ajax/buscar_profesor.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'termino=' + encodeURIComponent(termino)
            });
            
            const data = await response.json();
            
            if (data.success && data.profesores.length > 0) {
                let html = '<div class="list-group">';
                data.profesores.forEach(p => {
                    html += `
                        <button type="button" class="list-group-item list-group-item-action" 
                                onclick="seleccionarProf('${e(p.nombre_completo)}','${e(p.cedula)}','${e(p.email||'')}','${e(p.telefono||'')}')">
                            <strong>${e(p.nombre_completo)}</strong><br>
                            <small>${e(p.cedula)}</small>
                        </button>
                    `;
                });
                html += '</div>';
                resultadoProfesor.innerHTML = html;
                resultadoProfesor.style.display = 'block';
            } else {
                alert('No se encontraron profesores');
            }
        } catch (error) {
            alert('Error al buscar');
        }
    }
    
    window.seleccionarProf = function(nombre, cedula, email, telefono) {
        document.getElementById('nombre_profesor_manual').value = nombre;
        document.getElementById('cedula_manual').value = cedula;
        document.getElementById('email_manual').value = email;
        document.getElementById('telefono_manual').value = telefono;
        document.getElementById('cedula').value = cedula;
        resultadoProfesor.style.display = 'none';
    };
    
    function e(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }
    
    // Fecha vencimiento +30 días
    const fechaEm = document.getElementById('fecha_emision');
    const fechaVenc = document.getElementById('fecha_vencimiento');
    if (fechaEm && fechaVenc) {
        fechaEm.addEventListener('change', function() {
            if (this.value) {
                const f = new Date(this.value + 'T00:00:00');
                f.setDate(f.getDate() + 30);
                fechaVenc.value = f.toISOString().split('T')[0];
            }
        });
    }
});