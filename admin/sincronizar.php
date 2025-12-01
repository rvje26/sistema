<?php
/**
 * Página: Sincronización con Moodle
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireAdmin();

$pageTitle = "Sincronizar con Moodle";

// Procesar sincronización si se envió el formulario
$resultado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sincronizar'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $resultado = SincronizacionController::ejecutarManual();
    } else {
        Session::flash('error', 'Token de seguridad inválido.');
    }
}

// Obtener historial
$historial = SincronizacionController::obtenerHistorial(20);

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-sync-alt"></i> Sincronización con Moodle
                </h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Dashboard
                </a>
            </div>
            
            <!-- Resultado de sincronización -->
            <?php if ($resultado): ?>
                <?php if ($resultado['success']): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <h5 class="alert-heading">
                            <i class="fas fa-check-circle"></i> Sincronización Completada Exitosamente
                        </h5>
                        <hr>
                        <div class="row">
                            <div class="col-md-4">
                                <strong>Cursos:</strong><br>
                                Procesados: <?php echo number_format($resultado['cursos']['procesados']); ?><br>
                                Nuevos: <?php echo number_format($resultado['cursos']['nuevos']); ?><br>
                                Actualizados: <?php echo number_format($resultado['cursos']['actualizados']); ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Profesores:</strong><br>
                                Procesados: <?php echo number_format($resultado['profesores']['procesados']); ?><br>
                                Nuevos: <?php echo number_format($resultado['profesores']['nuevos']); ?><br>
                                Actualizados: <?php echo number_format($resultado['profesores']['actualizados']); ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Estudiantes:</strong><br>
                                Cursos actualizados: <?php echo number_format($resultado['estudiantes']['actualizados']); ?><br>
                                <strong>Duración:</strong> <?php echo $resultado['duracion']; ?> segundos
                            </div>
                        </div>
                        
                        <?php if (!empty($resultado['logs'])): ?>
                            <hr>
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#logsDetalle">
                                <i class="fas fa-list"></i> Ver logs detallados
                            </button>
                            <div class="collapse mt-3" id="logsDetalle">
                                <div class="card card-body bg-light" style="max-height: 300px; overflow-y: auto;">
                                    <?php foreach ($resultado['logs'] as $log): ?>
                                        <small class="mb-1">
                                            <strong>[<?php echo $log['timestamp']; ?>]</strong> 
                                            <?php echo e($log['mensaje']); ?>
                                        </small><br>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <h5 class="alert-heading">
                            <i class="fas fa-exclamation-triangle"></i> Error en la Sincronización
                        </h5>
                        <p><?php echo e($resultado['message']); ?></p>
                        
                        <?php if (!empty($resultado['errores'])): ?>
                            <hr>
                            <strong>Errores encontrados:</strong>
                            <ul>
                                <?php foreach ($resultado['errores'] as $error): ?>
                                    <li><small><?php echo e($error['mensaje']); ?></small></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Panel de sincronización -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-database"></i> Sincronización Manual con Moodle
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-3">
                        Este proceso extraerá todos los cursos activos, profesores asignados y conteo de estudiantes 
                        desde la base de datos de Moodle y actualizará la información en el sistema de evaluación.
                    </p>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-book fa-2x text-primary mb-2"></i>
                                    <h6>Cursos</h6>
                                    <small class="text-muted">Se sincronizarán todos los cursos visibles</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-chalkboard-teacher fa-2x text-success mb-2"></i>
                                    <h6>Profesores</h6>
                                    <small class="text-muted">Se extraerán hasta 10 profesores por curso</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-2x text-info mb-2"></i>
                                    <h6>Estudiantes</h6>
                                    <small class="text-muted">Se contará el total de estudiantes matriculados</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mb-3">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Nota:</strong> El proceso puede tardar varios minutos dependiendo de la cantidad 
                        de cursos en Moodle. No cierre ni recargue esta página durante la sincronización.
                    </div>
                    
                    <form method="POST" id="formSincronizar">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="sincronizar" value="1">
                        
                        <button type="submit" class="btn btn-primary btn-lg" id="btnSincronizar">
                            <i class="fas fa-sync-alt"></i> Iniciar Sincronización Ahora
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Historial de sincronizaciones -->
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-history"></i> Historial de Sincronizaciones Recientes
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($historial)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No hay sincronizaciones registradas aún.</p>
                            <p class="text-muted">
                                <small>Presiona el botón "Iniciar Sincronización Ahora" para realizar la primera sincronización.</small>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Tipo</th>
                                        <th>Registros Procesados</th>
                                        <th>Nuevos</th>
                                        <th>Actualizados</th>
                                        <th>Duración</th>
                                        <th>Ejecutado Por</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historial as $log): ?>
                                        <tr>
                                            <td>
                                                <small>
                                                    <i class="far fa-calendar-alt"></i>
                                                    <?php echo format_datetime($log['created_at']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst($log['tipo_sincronizacion']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <strong><?php echo number_format($log['registros_procesados']); ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success">
                                                    +<?php echo number_format($log['registros_nuevos']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-warning text-dark">
                                                    ↻<?php echo number_format($log['registros_actualizados']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="far fa-clock"></i>
                                                    <?php echo $log['duracion_segundos']; ?>s
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php if ($log['ejecutado_por_nombre']): ?>
                                                        <i class="fas fa-user"></i>
                                                        <?php echo e($log['ejecutado_por_nombre']); ?>
                                                    <?php else: ?>
                                                        <em class="text-muted">
                                                            <i class="fas fa-robot"></i> Automático
                                                        </em>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($log['errores']): ?>
                                                    <span class="badge bg-danger" 
                                                          data-bs-toggle="tooltip" 
                                                          data-bs-placement="left"
                                                          title="<?php echo e($log['errores']); ?>">
                                                        <i class="fas fa-exclamation-triangle"></i> Error
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check"></i> Exitoso
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Mostrar indicador de carga durante la sincronización
document.getElementById('formSincronizar').addEventListener('submit', function(e) {
    const btn = document.getElementById('btnSincronizar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Sincronizando... Por favor espere';
    
    // Mostrar mensaje adicional
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-warning mt-3 alert-permanent';
    alertDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <strong>Sincronización en proceso...</strong> Este proceso puede tardar varios minutos. No cierre ni recargue esta página.';
    this.appendChild(alertDiv);
});

// Inicializar tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
});
</script>

<?php include '../views/footer.php'; ?>