<?php
/**
 * Generar Código de Evaluación
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireAdmin();


// Obtener ID del curso desde Moodle
$moodle_course_id = isset($_GET['moodle_id']) ? (int)$_GET['moodle_id'] : 0;

if (!$moodle_course_id) {
    Session::flash('error', 'Curso no especificado.');
    redirect(url('admin/dashboard.php'));
}

// Obtener información del curso
$db = Database::getInstance();
$estadisticas = new Estadisticas();
$curso = $estadisticas->obtenerCursoPorMoodleId($moodle_course_id);

if (!$curso) {
    Session::flash('error', 'Curso no encontrado.');
    redirect(url('admin/dashboard.php'));
}

$curso_id = $curso['id']; // ID interno

$pageTitle = "Generar Código de Evaluación";

// Generar URLs
$url_directa = BASE_URL . '/evaluar.php?curso_id=' . $moodle_course_id;
$url_corta = BASE_URL . '/eval/' . $curso_id; // Opcional: requiere configuración adicional

// Código HTML para enlace
$codigo_enlace = '<a href="' . $url_directa . '" class="btn btn-primary btn-lg" target="_blank">
    Evaluar a tu Profesor
</a>';

// Código para iframe
$codigo_iframe = '<iframe 
    src="' . $url_directa . '" 
    width="100%" 
    height="800" 
    frameborder="0"
    style="border: none; border-radius: 10px;">
</iframe>';

// Código para Moodle (bloque HTML)
$codigo_moodle = '<div style="text-align: center; margin: 20px; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px;">
    <h3 style="color: white; margin-bottom: 15px;">
        <i class="fa fa-star"></i> Evalúa a tu Profesor
    </h3>
    <p style="color: white; margin-bottom: 20px;">
        Tu opinión es importante para mejorar la calidad educativa
    </p>
    <a href="' . $url_directa . '" 
       class="btn btn-light btn-lg" 
       target="_blank"
       style="background: white; color: #667eea; padding: 12px 30px; text-decoration: none; border-radius: 50px; font-weight: bold; display: inline-block;">
        Iniciar Evaluación
    </a>
</div>';

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-code"></i> Generar Código de Evaluación
                </h2>
                <div>
                    <a href="curso-detalle.php?id=<?php echo $curso_id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </div>
            </div>
            
            <!-- Información del curso -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-book"></i> Información del Curso
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nombre:</strong> <?php echo e($curso['nombre_curso']); ?></p>
                            <p><strong>Código:</strong> <?php echo e($curso['codigo_curso']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>ID del Curso:</strong> <?php echo $curso_id; ?></p>
                            <p><strong>ID Moodle:</strong> <?php echo $curso['moodle_course_id']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- URL Directa -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-link"></i> URL Directa
                    </h5>
                </div>
                <div class="card-body">
                    <p>Comparte este enlace directo con tus estudiantes:</p>
                    <div class="input-group mb-3">
                        <input type="text" 
                               class="form-control" 
                               id="urlDirecta" 
                               value="<?php echo $url_directa; ?>" 
                               readonly>
                        <button class="btn btn-outline-primary" 
                                type="button" 
                                onclick="copiarTexto('urlDirecta')">
                            <i class="fas fa-copy"></i> Copiar
                        </button>
                    </div>
                    
                    <a href="<?php echo $url_directa; ?>" 
                       class="btn btn-success" 
                       target="_blank">
                        <i class="fas fa-external-link-alt"></i> Probar Formulario
                    </a>
                </div>
            </div>
            
            <!-- Código HTML - Enlace -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-code"></i> Código HTML - Botón/Enlace
                    </h5>
                </div>
                <div class="card-body">
                    <p>Copia este código para crear un botón en tu sitio web:</p>
                    <div class="position-relative">
                        <pre class="bg-light p-3 rounded" style="position: relative;"><code id="codigoEnlace"><?php echo htmlspecialchars($codigo_enlace); ?></code></pre>
                        <button class="btn btn-sm btn-primary position-absolute top-0 end-0 m-2" 
                                onclick="copiarTexto('codigoEnlace')">
                            <i class="fas fa-copy"></i> Copiar
                        </button>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <strong>Vista previa:</strong>
                        <div class="mt-2" style="text-align: center;">
                            <?php echo $codigo_enlace; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Código HTML - Iframe -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-window-maximize"></i> Código HTML - Iframe (Incrustado)
                    </h5>
                </div>
                <div class="card-body">
                    <p>Usa este código para incrustar el formulario completo en tu página:</p>
                    <div class="position-relative">
                        <pre class="bg-light p-3 rounded"><code id="codigoIframe"><?php echo htmlspecialchars($codigo_iframe); ?></code></pre>
                        <button class="btn btn-sm btn-primary position-absolute top-0 end-0 m-2" 
                                onclick="copiarTexto('codigoIframe')">
                            <i class="fas fa-copy"></i> Copiar
                        </button>
                    </div>
                    
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Nota:</strong> Ajusta el atributo <code>height</code> según el contenido del formulario.
                    </div>
                </div>
            </div>
            
            <!-- Código para Moodle -->
            <div class="card shadow-sm mb-4">
                <div class="card-header" style="background: #f98012; color: white;">
                    <h5 class="mb-0">
                        <i class="fab fa-moodle"></i> Código para Moodle (Bloque HTML)
                    </h5>
                </div>
                <div class="card-body">
                    <p>Copia este código y pégalo en un bloque HTML dentro de tu curso en Moodle:</p>
                    <div class="position-relative">
                        <pre class="bg-light p-3 rounded" style="max-height: 300px; overflow-y: auto;"><code id="codigoMoodle"><?php echo htmlspecialchars($codigo_moodle); ?></code></pre>
                        <button class="btn btn-sm btn-primary position-absolute top-0 end-0 m-2" 
                                onclick="copiarTexto('codigoMoodle')">
                            <i class="fas fa-copy"></i> Copiar
                        </button>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <strong>Instrucciones para Moodle:</strong>
                        <ol class="mb-0">
                            <li>Activa la edición en tu curso</li>
                            <li>Agrega un bloque "HTML"</li>
                            <li>Pega el código anterior en el editor HTML</li>
                            <li>Guarda los cambios</li>
                        </ol>
                    </div>
                    
                    <div class="alert alert-success mt-3">
                        <strong>Vista previa:</strong>
                        <div class="mt-2">
                            <?php echo $codigo_moodle; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Instrucciones adicionales -->
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle"></i> Instrucciones Adicionales
                    </h5>
                </div>
                <div class="card-body">
                    <h6>Recomendaciones:</h6>
                    <ul>
                        <li>Comparte el enlace con tus estudiantes al final del curso o período académico</li>
                        <li>Puedes enviar el enlace por correo, WhatsApp, o incluirlo en el aula virtual</li>
                        <li>Las evaluaciones son anónimas y confidenciales</li>
                        <li>Los estudiantes solo pueden evaluar una vez cada 24 horas desde la misma IP</li>
                    </ul>
                    
                    <h6 class="mt-4">Soporte:</h6>
                    <p class="mb-0">
                        Si tienes problemas o preguntas, contacta al administrador del sistema.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copiarTexto(elementId) {
    const elemento = document.getElementById(elementId);
    const texto = elemento.tagName === 'INPUT' ? elemento.value : elemento.textContent;
    
    navigator.clipboard.writeText(texto).then(function() {
        // Mostrar mensaje de éxito
        const btn = event.target.closest('button');
        const textoOriginal = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> ¡Copiado!';
        btn.classList.remove('btn-primary', 'btn-outline-primary');
        btn.classList.add('btn-success');
        
        setTimeout(function() {
            btn.innerHTML = textoOriginal;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-primary');
        }, 2000);
    }).catch(function(err) {
        alert('Error al copiar: ' + err);
    });
}
</script>

<?php include '../views/footer.php'; ?>