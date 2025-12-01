<?php
/**
 * Dashboard del Profesor
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireRole('profesor');

$pageTitle = "Mis Cursos - Profesor";

// Obtener cédula del profesor logueado
$cedula_profesor = Session::get('user_cedula');

// Procesar filtros
$filtros = [];
if (!empty($_GET['codigo_curso'])) {
    $filtros['codigo_curso'] = trim($_GET['codigo_curso']);
}
if (!empty($_GET['fecha_inicio'])) {
    $filtros['fecha_inicio'] = $_GET['fecha_inicio'];
}
if (!empty($_GET['fecha_fin'])) {
    $filtros['fecha_fin'] = $_GET['fecha_fin'];
}
if (isset($_GET['estado']) && $_GET['estado'] !== '') {
    $filtros['estado'] = $_GET['estado'];
}
if (isset($_GET['tiene_evaluacion']) && $_GET['tiene_evaluacion'] !== '') {
    $filtros['tiene_evaluacion'] = $_GET['tiene_evaluacion'];
}

// Obtener datos del profesor
$estadisticas = new Estadisticas();
$cursos = $estadisticas->obtenerCursosProfesor($cedula_profesor, $filtros);

// Calcular estadísticas propias
$totalCursos = count($cursos);
$cursosEvaluados = 0;
$totalEvaluaciones = 0;
$sumaPromedios = 0;
$cursosConPromedio = 0;

foreach ($cursos as $curso) {
    if ($curso['tiene_evaluacion']) {
        $cursosEvaluados++;
    }
    $totalEvaluaciones += $curso['total_evaluaciones'];
    if ($curso['promedio_calificacion']) {
        $sumaPromedios += $curso['promedio_calificacion'];
        $cursosConPromedio++;
    }
}

$cursosSinEvaluar = $totalCursos - $cursosEvaluados;
$porcentajeEvaluados = $totalCursos > 0 ? round(($cursosEvaluados / $totalCursos) * 100, 1) : 0;
$promedioGeneral = $cursosConPromedio > 0 ? round($sumaPromedios / $cursosConPromedio, 2) : 0;

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    
    <!-- Título -->
    <div class="row mb-4">
        <div class="col-12">
            <h2>
                <i class="fas fa-chalkboard-teacher"></i> Mis Cursos y Evaluaciones
            </h2>
            <p class="text-muted">
                Profesor: <strong><?php echo e(Session::get('user_nombre')); ?></strong> 
                (<?php echo e(Session::get('user_cedula')); ?>)
            </p>
        </div>
    </div>
    
    <!-- KPIs Personales -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center shadow-sm border-primary">
                <div class="card-body">
                    <i class="fas fa-book fa-2x text-primary mb-2"></i>
                    <h3 class="text-primary mb-0"><?php echo number_format($totalCursos); ?></h3>
                    <p class="text-muted mb-0">Mis Cursos</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-center shadow-sm border-success">
                <div class="card-body">
                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                    <h3 class="text-success mb-0"><?php echo number_format($cursosEvaluados); ?></h3>
                    <p class="text-muted mb-0">Cursos Evaluados</p>
                    <small class="text-success">
                        <?php echo $porcentajeEvaluados; ?>% del total
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-center shadow-sm border-warning">
                <div class="card-body">
                    <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                    <h3 class="text-warning mb-0"><?php echo number_format($cursosSinEvaluar); ?></h3>
                    <p class="text-muted mb-0">Pendientes</p>
                    <small class="text-muted">
                        Sin evaluaciones aún
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-center shadow-sm" style="border: 2px solid <?php 
                if ($promedioGeneral >= 4.0) echo '#28a745';
                elseif ($promedioGeneral >= 3.0) echo '#ffc107';
                else echo '#dc3545';
            ?>">
                <div class="card-body">
                    <i class="fas fa-star fa-2x mb-2" style="color: <?php 
                        if ($promedioGeneral >= 4.0) echo '#28a745';
                        elseif ($promedioGeneral >= 3.0) echo '#ffc107';
                        else echo '#dc3545';
                    ?>"></i>
                    <h3 class="mb-0" style="color: <?php 
                        if ($promedioGeneral >= 4.0) echo '#28a745';
                        elseif ($promedioGeneral >= 3.0) echo '#ffc107';
                        else echo '#dc3545';
                    ?>">
                        <?php echo number_format($promedioGeneral, 2); ?> / 5.0
                    </h3>
                    <p class="text-muted mb-0">Mi Promedio General</p>
                    <small class="text-muted">
                        <?php echo number_format($totalEvaluaciones); ?> evaluaciones
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mensaje motivacional según promedio -->
    <?php if ($promedioGeneral > 0): ?>
        <div class="row mb-4">
            <div class="col-12">
                <?php if ($promedioGeneral >= 4.5): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-trophy"></i>
                        <strong>¡Excelente trabajo!</strong> Tu desempeño es sobresaliente. Los estudiantes valoran mucho tu dedicación.
                    </div>
                <?php elseif ($promedioGeneral >= 4.0): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-thumbs-up"></i>
                        <strong>¡Muy bien!</strong> Tu desempeño es muy bueno. Sigue así.
                    </div>
                <?php elseif ($promedioGeneral >= 3.0): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i>
                        <strong>Buen trabajo.</strong> Hay algunas áreas de oportunidad que puedes explorar en los comentarios de tus estudiantes.
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Atención:</strong> Te recomendamos revisar los comentarios de tus estudiantes para identificar áreas de mejora.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Filtros -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">
                <i class="fas fa-filter"></i> Filtrar Mis Cursos
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" id="formFiltros">
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">Código del Curso</label>
                        <input type="text" 
                               class="form-control" 
                               name="codigo_curso" 
                               placeholder="Código..."
                               value="<?php echo e($_GET['codigo_curso'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" 
                               class="form-control" 
                               name="fecha_inicio"
                               value="<?php echo e($_GET['fecha_inicio'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" 
                               class="form-control" 
                               name="fecha_fin"
                               value="<?php echo e($_GET['fecha_fin'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="estado">
                            <option value="">Todos</option>
                            <option value="activo" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'activo') ? 'selected' : ''; ?>>
                                Activo
                            </option>
                            <option value="finalizado" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'finalizado') ? 'selected' : ''; ?>>
                                Finalizado
                            </option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Evaluado</label>
                        <select class="form-select" name="tiene_evaluacion">
                            <option value="">Todos</option>
                            <option value="1" <?php echo (isset($_GET['tiene_evaluacion']) && $_GET['tiene_evaluacion'] === '1') ? 'selected' : ''; ?>>
                                Sí
                            </option>
                            <option value="0" <?php echo (isset($_GET['tiene_evaluacion']) && $_GET['tiene_evaluacion'] === '0') ? 'selected' : ''; ?>>
                                No
                            </option>
                        </select>
                    </div>
                    
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-12">
                        <a href="dashboard.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times"></i> Limpiar Filtros
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Tabla de mis cursos -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">
                <i class="fas fa-list"></i> 
                Mis Cursos 
                <span class="badge bg-light text-dark"><?php echo number_format($totalCursos); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($cursos)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle"></i> 
                    No se encontraron cursos asignados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="tablaCursos">
                        <thead class="table-dark">
                            <tr>
                                <th>Código</th>
                                <th>Nombre del Curso</th>
                                <th>Período</th>
                                <th>Estudiantes</th>
                                <th>Evaluaciones</th>
                                <th>% Participación</th>
                                <th>Promedio</th>
                                <th>Estado</th>
                                <th>Ver Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cursos as $curso): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo e($curso['codigo_curso']); ?></strong>
                                    </td>
                                    <td><?php echo e($curso['nombre_curso']); ?></td>
                                    <td>
                                        <small>
                                            <?php echo format_date($curso['fecha_inicio']); ?>
                                            <br>
                                            <?php echo format_date($curso['fecha_fin']); ?>
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary">
                                            <?php echo number_format($curso['total_estudiantes']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary">
                                            <?php echo number_format($curso['total_evaluaciones']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php 
                                        $participacion = $curso['total_estudiantes'] > 0 
                                            ? round(($curso['total_evaluaciones'] / $curso['total_estudiantes']) * 100, 1)
                                            : 0;
                                        $colorParticipacion = $participacion >= 70 ? 'success' : ($participacion >= 40 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge bg-<?php echo $colorParticipacion; ?>">
                                            <?php echo $participacion; ?>%
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($curso['promedio_calificacion']): ?>
                                            <?php 
                                            $promedio = $curso['promedio_calificacion'];
                                            $colorPromedio = $promedio >= 4.0 ? 'success' : ($promedio >= 3.0 ? 'warning' : 'danger');
                                            ?>
                                            <span class="badge bg-<?php echo $colorPromedio; ?> fs-6">
                                                <?php echo number_format($promedio, 2); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $badgeEstado = [
                                            'activo' => 'success',
                                            'finalizado' => 'secondary',
                                            'archivado' => 'dark'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $badgeEstado[$curso['estado_curso']]; ?>">
                                            <?php echo ucfirst($curso['estado_curso']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($curso['total_evaluaciones'] > 0): ?>
                                            <a href="curso-detalle.php?id=<?php echo $curso['id']; ?>" 
                                               class="btn btn-sm btn-primary"
                                               title="Ver mis evaluaciones">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Sin evaluaciones</span>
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

<script>
// Inicializar DataTable
$(document).ready(function() {
    $('#tablaCursos').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        order: [[1, 'asc']],
        pageLength: 25
    });
});
</script>

<?php include '../views/footer.php'; ?>