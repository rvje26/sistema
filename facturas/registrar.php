<?php
/**
 * Formulario de registro de facturas
 * Rol: Decanatura
 */

define('SISTEMA_INICIADO', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/permisos.php';

// Verificar autenticación y permisos
Session::start();

if (!Session::isLoggedIn()) {
    redirect(url('login.php'));
    exit;
}

$rol = Session::get('user_rol');
Permisos::requiere('facturas_registrar', $rol);

$pageTitle = 'Registrar Factura';
$errores = [];
$success = false;

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validaciones básicas
        $numero_factura = trim($_POST['numero_factura'] ?? '');
        $monto = trim($_POST['monto'] ?? '');
        $moneda = trim($_POST['moneda'] ?? 'CRC');
        $fecha_emision = trim($_POST['fecha_emision'] ?? '');
        
        if (empty($numero_factura)) $errores[] = "El número de factura es obligatorio";
        if (empty($monto) || $monto <= 0) $errores[] = "El monto debe ser mayor a 0";
        if (empty($fecha_emision)) $errores[] = "La fecha de emisión es obligatoria";
        
        // Validar archivo
        if (!isset($_FILES['archivo_factura']) || $_FILES['archivo_factura']['error'] === UPLOAD_ERR_NO_FILE) {
            $errores[] = "Debe adjuntar el archivo de la factura";
        }
        
        // Checkbox "No se encontró el curso"
        $no_encontrado = isset($_POST['no_se_encontro_curso']) && $_POST['no_se_encontro_curso'] === '1';
        
        if (!$no_encontrado) {
            // Flujo normal: debe tener profesor_curso_id y curso_id
            if (empty($_POST['profesor_curso_id']) || empty($_POST['curso_id'])) {
                $errores[] = "Debe seleccionar un curso o marcar 'El curso NO está en Moodle'";
            }
            
            // Obtener cédula del campo hidden
            $cedula = trim($_POST['cedula'] ?? '');
            if (empty($cedula)) {
                $errores[] = "No se pudo obtener la cédula del profesor";
            }
            
        } else {
            // Flujo manual: validar campos obligatorios
            $cedula = trim($_POST['cedula_manual'] ?? '');
            
            if (empty($cedula)) $errores[] = "La cédula del profesor es obligatoria";
            if (empty($_POST['nombre_profesor_manual'])) $errores[] = "El nombre del profesor es obligatorio";
            if (empty($_POST['nombre_curso_manual'])) $errores[] = "El nombre del curso es obligatorio";
        }
        
        if (empty($errores)) {
            $factura_model = new Factura();
            
            // Verificar duplicado
            if ($factura_model->existeFactura($cedula, $numero_factura)) {
                throw new Exception("Ya existe una factura con este número para este profesor");
            }
            
            // Subir archivo
            $archivo_nombre = $factura_model->subirArchivo($_FILES['archivo_factura'], 'factura');
            
            // Preparar datos base
            $datos = [
                'numero_factura' => $numero_factura,
                'cedula' => $cedula,
                'monto' => $monto,
                'moneda' => $moneda,
                'tipo_cambio' => trim($_POST['tipo_cambio'] ?? null),
                'fecha_emision' => $fecha_emision,
                'fecha_vencimiento' => trim($_POST['fecha_vencimiento'] ?? null),
                'adjunto_factura' => $archivo_nombre,
                'observaciones_decanatura' => trim($_POST['observaciones'] ?? ''),
                'creado_por' => Session::get('user_id')
            ];
            
            if (!$no_encontrado) {
                // Datos de Moodle
                $datos['profesor_curso_id'] = $_POST['profesor_curso_id'];
                $datos['curso_id'] = $_POST['curso_id'];
                $datos['nombre_profesor'] = trim($_POST['nombre_profesor']);
                $datos['email'] = trim($_POST['email'] ?? '');
                $datos['telefono'] = trim($_POST['telefono'] ?? '');
                $datos['nombre_curso'] = trim($_POST['nombre_curso']);
                $datos['codigo_curso'] = trim($_POST['codigo_curso']);
                $datos['fecha_inicio_curso'] = trim($_POST['fecha_inicio_curso']);
                $datos['fecha_fin_curso'] = trim($_POST['fecha_fin_curso']);
            } else {
                // Datos manuales
                $datos['profesor_curso_id'] = null;
                $datos['curso_id'] = null;
                $datos['nombre_profesor'] = trim($_POST['nombre_profesor_manual']);
                $datos['email'] = trim($_POST['email_manual'] ?? '');
                $datos['telefono'] = trim($_POST['telefono_manual'] ?? '');
                $datos['nombre_curso'] = trim($_POST['nombre_curso_manual']);
                $datos['codigo_curso'] = trim($_POST['codigo_curso_manual'] ?? '');
                $datos['fecha_inicio_curso'] = trim($_POST['fecha_inicio_curso_manual'] ?? null);
                $datos['fecha_fin_curso'] = trim($_POST['fecha_fin_curso_manual'] ?? null);
            }
            
            // Crear factura
            $factura_id = $factura_model->crear($datos);
            
            if ($factura_id) {
                Session::flash('success', "Factura #{$numero_factura} registrada exitosamente", 'success');
                redirect(url('facturas/listado.php'));
                exit;
            } else {
                throw new Exception("Error al registrar la factura");
            }
        }
        
    } catch (Exception $e) {
        $errores[] = $e->getMessage();
    }
}

// Obtener tipo de cambio actual
$tipo_cambio_actual = get_config('tipo_cambio_usd_crc_actual', '520.00');

include __DIR__ . '/../views/header.php';
?>

<div class="container-fluid mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo url('index.php'); ?>">Inicio</a></li>
            <li class="breadcrumb-item"><a href="<?php echo url('facturas/index.php'); ?>">Facturas</a></li>
            <li class="breadcrumb-item active">Registrar</li>
        </ol>
    </nav>
    
    <!-- Título -->
    <div class="row mb-4">
        <div class="col-12">
            <h2>
                <i class="bi bi-plus-circle me-2"></i>
                Registrar Nueva Factura
            </h2>
            <p class="text-muted">Complete el formulario para registrar una factura de docente</p>
        </div>
    </div>
    
    <!-- Mensajes de error -->
    <?php if (!empty($errores)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i>
        <strong>Por favor corrija los siguientes errores:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errores as $error): ?>
            <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <!-- Formulario -->
    <form method="POST" action="" enctype="multipart/form-data" id="formRegistrarFactura">
        <div class="row">
            <!-- Columna izquierda -->
            <div class="col-lg-8">
                
                <!-- PASO 1: Búsqueda de Profesor y Curso -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="bi bi-search me-2"></i>
            Paso 1: Buscar Profesor y Curso en Moodle
        </h5>
    </div>
    <div class="card-body">
        
        <!-- Rango de fechas del curso -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="fecha_inicio_busqueda" class="form-label">
                    Fecha Inicio Curso <span class="text-danger">*</span>
                </label>
                <input type="date" class="form-control" id="fecha_inicio_busqueda" 
                       name="fecha_inicio_busqueda">
                <small class="text-muted">Rango de fechas para buscar cursos en Moodle</small>
            </div>
            <div class="col-md-6">
                <label for="fecha_fin_busqueda" class="form-label">
                    Fecha Fin Curso <span class="text-danger">*</span>
                </label>
                <input type="date" class="form-control" id="fecha_fin_busqueda" 
                       name="fecha_fin_busqueda">
            </div>
        </div>
        
        <hr>
        
        <!-- Identificación del profesor -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="cedula_busqueda" class="form-label">
                    Cédula del Profesor <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control" id="cedula_busqueda" 
                       placeholder="Ej: lgbrenessoto@gmail.c">
                <small class="text-muted">Identificador del profesor en Moodle</small>
            </div>
            <div class="col-md-6">
                <label for="email_busqueda" class="form-label">
                    Email del Profesor (opcional)
                </label>
                <input type="email" class="form-control" id="email_busqueda" 
                       placeholder="profesor@fundepos.ac.cr">
                <small class="text-muted">Ayuda a refinar la búsqueda</small>
            </div>
        </div>
        
        <!-- Botón de búsqueda -->
        <div class="text-center">
            <button type="button" class="btn btn-primary btn-lg" id="btnBuscarCursos">
                <i class="bi bi-search me-2"></i>
                Buscar Cursos del Profesor en Moodle
            </button>
        </div>
        
        <!-- Área de resultados -->
        <div id="resultadoBusqueda" class="mt-4" style="display: none;">
            <!-- Se llena dinámicamente con JS -->
        </div>
        
        <!-- Campos hidden para datos del curso seleccionado -->
        <input type="hidden" id="profesor_curso_id" name="profesor_curso_id">
        <input type="hidden" id="curso_id" name="curso_id">
        <input type="hidden" id="nombre_profesor" name="nombre_profesor">
        <input type="hidden" id="cedula" name="cedula">
        <input type="hidden" id="email" name="email">
        <input type="hidden" id="telefono" name="telefono">
        <input type="hidden" id="nombre_curso" name="nombre_curso">
        <input type="hidden" id="codigo_curso" name="codigo_curso">
        <input type="hidden" id="fecha_inicio_curso" name="fecha_inicio_curso">
        <input type="hidden" id="fecha_fin_curso" name="fecha_fin_curso">
        
    </div>
</div>

<!-- Checkbox: No se encontró el curso - PROTEGIDO CON CSS -->
<div id="checkboxNoEncontrado" class="mb-4" style="display: block !important;">
    <div class="alert alert-info">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" 
                   id="no_se_encontro_curso" name="no_se_encontro_curso" value="1">
            <label class="form-check-label" for="no_se_encontro_curso">
                <strong><i class="bi bi-pencil-square me-2"></i>El curso NO está en Moodle - Ingresar datos manualmente</strong>
            </label>
        </div>
        <small class="text-muted d-block mt-2">
            <i class="bi bi-info-circle"></i>
            Marque esta opción si el curso no aparece en la búsqueda o no está registrado en Moodle. 
            Podrá buscar al profesor por cédula/nombre e ingresar los datos del curso manualmente.
        </small>
    </div>
</div>

<!-- Campos manuales (ocultos por defecto) -->
<div id="camposManuales" style="display: none;">
    <div class="card shadow-sm mb-4 border-warning">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">
                <i class="bi bi-pencil-square me-2"></i>
                Ingreso Manual de Datos (Curso NO en Moodle)
            </h5>
        </div>
        <div class="card-body">
            
            <!-- BÚSQUEDA DE PROFESOR -->
            <div class="alert alert-primary">
                <h6 class="alert-heading">
                    <i class="bi bi-person-search me-2"></i>
                    Paso 1: Buscar Profesor en el Sistema
                </h6>
                <p class="mb-3">Busque al profesor por cédula o nombre para llenar automáticamente sus datos:</p>
                
                <div class="row">
                    <div class="col-md-8">
                        <input type="text" class="form-control" id="busqueda_profesor_manual" 
                               placeholder="Ingrese cédula o nombre del profesor">
                    </div>
                    <div class="col-md-4">
                        <button type="button" class="btn btn-primary w-100" id="btnBuscarProfesor">
                            <i class="bi bi-search me-2"></i>
                            Buscar Profesor
                        </button>
                    </div>
                </div>
                
                <!-- Resultados de búsqueda de profesor -->
                <div id="resultadoProfesor" class="mt-3" style="display: none;">
                    <!-- Se llena dinámicamente -->
                </div>
            </div>
            
            <hr>
            
            <!-- DATOS DEL PROFESOR -->
            <h6 class="text-primary mb-3">
                <i class="bi bi-person-fill me-2"></i>
                Datos del Profesor
            </h6>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="cedula_manual" class="form-label">
                        Cédula <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control" id="cedula_manual" 
                           name="cedula_manual" placeholder="Ej: 101110111">
                    <small class="text-muted">Identificador único del profesor</small>
                </div>
                <div class="col-md-6">
                    <label for="nombre_profesor_manual" class="form-label">
                        Nombre Completo <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control" id="nombre_profesor_manual" 
                           name="nombre_profesor_manual" placeholder="Juan Pérez González">
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="email_manual" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email_manual" 
                           name="email_manual" placeholder="profesor@fundepos.ac.cr">
                </div>
                <div class="col-md-6">
                    <label for="telefono_manual" class="form-label">Teléfono</label>
                    <input type="text" class="form-control" id="telefono_manual" 
                           name="telefono_manual" placeholder="8888-8888">
                </div>
            </div>
            
            <hr>
            
            <!-- DATOS DEL CURSO -->
            <h6 class="text-primary mb-3">
                <i class="bi bi-book-fill me-2"></i>
                Datos del Curso
            </h6>
            
            <div class="row mb-3">
                <div class="col-md-8">
                    <label for="nombre_curso_manual" class="form-label">
                        Nombre del Curso <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control" id="nombre_curso_manual" 
                           name="nombre_curso_manual" 
                           placeholder="Ej: Introducción a la Programación">
                </div>
                <div class="col-md-4">
                    <label for="codigo_curso_manual" class="form-label">Código</label>
                    <input type="text" class="form-control" id="codigo_curso_manual" 
                           name="codigo_curso_manual" placeholder="Ej: PROG101">
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="fecha_inicio_curso_manual" class="form-label">
                        Fecha Inicio Curso
                    </label>
                    <input type="date" class="form-control" id="fecha_inicio_curso_manual" 
                           name="fecha_inicio_curso_manual">
                </div>
                <div class="col-md-6">
                    <label for="fecha_fin_curso_manual" class="form-label">
                        Fecha Fin Curso
                    </label>
                    <input type="date" class="form-control" id="fecha_fin_curso_manual" 
                           name="fecha_fin_curso_manual">
                </div>
            </div>
            
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <strong>Importante:</strong> Estos datos se guardarán como texto en la factura y 
                NO estarán vinculados a Moodle.
            </div>
            
        </div>
    </div>
</div>
                
                <!-- PASO 2: Datos de la Factura -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-receipt me-2"></i>
                            Paso 2: Datos de la Factura
                        </h5>
                    </div>
                    <div class="card-body">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="numero_factura" class="form-label">
                                    Número de Factura <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="numero_factura" 
                                       name="numero_factura" required
                                       value="<?php echo e($_POST['numero_factura'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="fecha_emision" class="form-label">
                                    Fecha de Emisión <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" id="fecha_emision" 
                                       name="fecha_emision" required
                                       value="<?php echo e($_POST['fecha_emision'] ?? date('Y-m-d')); ?>">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="monto" class="form-label">
                                    Monto <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control" id="monto" name="monto" 
                                       step="0.01" min="0" required
                                       value="<?php echo e($_POST['monto'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="moneda" class="form-label">
                                    Moneda <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="moneda" name="moneda" required>
                                    <option value="CRC" selected>CRC (₡)</option>
                                    <option value="USD">USD ($)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="tipo_cambio" class="form-label">
                                    Tipo de Cambio
                                </label>
                                <input type="number" class="form-control" id="tipo_cambio" 
                                       name="tipo_cambio" step="0.0001"
                                       value="<?php echo e($tipo_cambio_actual); ?>"
                                       placeholder="Opcional">
                                <small class="text-muted">USD a CRC</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="fecha_vencimiento" class="form-label">
                                    Fecha de Vencimiento
                                </label>
                                <input type="date" class="form-control" id="fecha_vencimiento" 
                                       name="fecha_vencimiento"
                                       value="<?php echo e($_POST['fecha_vencimiento'] ?? ''); ?>">
                                <small class="text-muted">Opcional</small>
                            </div>
                            <div class="col-md-6">
                                <label for="archivo_factura" class="form-label">
                                    Archivo de Factura <span class="text-danger">*</span>
                                </label>
                                <input type="file" class="form-control" id="archivo_factura" 
                                       name="archivo_factura" accept=".pdf,.jpg,.jpeg,.png" required>
                                <small class="text-muted">PDF, JPG o PNG (máx 5MB)</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="observaciones" class="form-label">Observaciones</label>
                                <textarea class="form-control" id="observaciones" name="observaciones" 
                                          rows="3"><?php echo e($_POST['observaciones'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                    </div>
                </div>
                
            </div>
            
            <!-- Columna derecha: Resumen -->
            <div class="col-lg-4">
                <div class="card shadow-sm sticky-top" style="top: 20px;">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle me-2"></i>
                            Resumen
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="resumenDatos">
                            <p class="text-muted text-center">
                                <i class="bi bi-arrow-left me-2"></i>
                                Complete el formulario para ver el resumen
                            </p>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary w-100 btn-lg">
                            <i class="bi bi-save me-2"></i>
                            Registrar Factura
                        </button>
                        <a href="<?php echo url('facturas/listado.php'); ?>" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="bi bi-x-circle me-2"></i>
                            Cancelar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
    
</div>

<!-- JavaScript del formulario -->
<script src="<?php echo url('public/js/facturas-registrar.js'); ?>"></script>

<!-- CSS mínimo para reforzar visibilidad -->
<style>
    /* Aseguramos que el contenedor del checkbox no se oculte por CSS globales */
    #checkboxNoEncontrado {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }

    /* Clase opcional para mostrar campos manuales */
    #camposManuales.mostrar {
        display: block !important;
    }
</style>

<!-- JS ligero para mostrar/ocultar campos manuales según el checkbox -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    var checkbox = document.getElementById('no_se_encontro_curso');
    var camposManuales = document.getElementById('camposManuales');
    var checkboxContainer = document.getElementById('checkboxNoEncontrado');

    // Reforzar que el checkbox sea visible al cargar
    if (checkboxContainer) {
        checkboxContainer.style.display = 'block';
    }

    function sincronizarCampos() {
        if (!checkbox || !camposManuales) return;

        if (checkbox.checked) {
            camposManuales.classList.add('mostrar');
            camposManuales.style.display = 'block';
        } else {
            camposManuales.classList.remove('mostrar');
            camposManuales.style.display = 'none';
        }
    }

    if (checkbox) {
        checkbox.addEventListener('change', sincronizarCampos);
        // Sincronizar estado inicial
        sincronizarCampos();
    }
});
</script>

<?php include __DIR__ . '/../views/footer.php'; ?>
