<?php
/**
 * Dashboard del Administrador
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireAdmin();

$pageTitle = "Dashboard - Administrador";

// Procesar filtros
$filtros = [];
if (!empty($_GET['profesor'])) {
    $filtros['profesor'] = trim($_GET['profesor']);
}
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

// Paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registrosPorPagina = 25;
$inicio = ($pagina - 1) * $registrosPorPagina;

// Obtener datos - VERIFICAR ESTA LÍNEA
$estadisticas = new Estadisticas();
$kpis = $estadisticas->obtenerKPIsMejorados($filtros);
$cursos = $estadisticas->obtenerCursos($filtros, $inicio, $registrosPorPagina);
$totalCursos = $estadisticas->contarCursos($filtros);
$totalPaginas = ceil($totalCursos / $registrosPorPagina);
$datosGraficos = $estadisticas->obtenerDatosGraficos();

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    
    <!-- Título y acciones -->
    <div class="row mb-4">
        <div class="col-md-6">
            <h2>
                <i class="fas fa-tachometer-alt"></i> Dashboard Administrativo
            </h2>
        </div>
        <div class="col-md-6 text-end">
            <a href="sincronizar.php" class="btn btn-primary">
                <i class="fas fa-sync-alt"></i> Sincronizar Moodle
            </a>
            <a href="usuarios.php" class="btn btn-secondary">
                <i class="fas fa-users"></i> Gestión de Usuarios
            </a>
            <a href="preguntas.php" class="btn btn-info">
                <i class="fas fa-question-circle"></i> Gestión de Preguntas
            </a>
        </div>
    </div>
    
    <!-- KPIs -->
<div class="row mb-4">
    <div class="col-md-2">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-primary mb-0"><?php echo number_format($kpis['total_cursos']); ?></h3>
                <p class="text-muted mb-0">Total Cursos</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-2">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-success mb-0"><?php echo number_format($kpis['cursos_evaluados']); ?></h3>
                <p class="text-muted mb-0">Con Evaluaciones</p>
                <small class="text-success">
                    <?php echo $kpis['porcentaje_evaluados']; ?>%
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-2">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-warning mb-0"><?php echo number_format($kpis['cursos_sin_evaluar']); ?></h3>
                <p class="text-muted mb-0">Sin Evaluar</p>
                <small class="text-warning">
                    <?php echo 100 - $kpis['porcentaje_evaluados']; ?>%
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="mb-0" style="color: <?php 
                    if ($kpis['promedio_general'] >= 4.0) echo '#28a745';
                    elseif ($kpis['promedio_general'] >= 3.0) echo '#ffc107';
                    else echo '#dc3545';
                ?>">
                    <?php echo number_format($kpis['promedio_general'], 2); ?> / 5.0
                </h3>
                <p class="text-muted mb-0">Promedio General</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-info mb-0"><?php echo number_format($kpis['total_evaluaciones']); ?></h3>
                <p class="text-muted mb-0">Total Evaluaciones</p>
            </div>
        </div>
    </div>
</div>


<!-- FIN DEBUG -->
<!-- Rangos de Completitud -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie"></i> Estado de Completitud de Evaluaciones
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    <i class="fas fa-info-circle"></i>
                    Distribución de cursos según el porcentaje de estudiantes que han completado la evaluación
                </p>
                <div class="row text-center">
                    <div class="col-md-2">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <h4><?php echo isset($kpis['rangos_completitud']['rango_0_20']) ? number_format($kpis['rangos_completitud']['rango_0_20']) : '0'; ?></h4>
                                <small>0% - 19%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-dark">
                            <div class="card-body">
                                <h4><?php echo isset($kpis['rangos_completitud']['rango_20_40']) ? number_format($kpis['rangos_completitud']['rango_20_40']) : '0'; ?></h4>
                                <small>20% - 39%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h4><?php echo isset($kpis['rangos_completitud']['rango_40_60']) ? number_format($kpis['rangos_completitud']['rango_40_60']) : '0'; ?></h4>
                                <small>40% - 59%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h4><?php echo isset($kpis['rangos_completitud']['rango_60_80']) ? number_format($kpis['rangos_completitud']['rango_60_80']) : '0'; ?></h4>
                                <small>60% - 79%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h4><?php echo isset($kpis['rangos_completitud']['rango_80_99']) ? number_format($kpis['rangos_completitud']['rango_80_99']) : '0'; ?></h4>
                                <small>80% - 99%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card text-white" style="background: #155724;">
                            <div class="card-body">
                                <h4><?php echo isset($kpis['rangos_completitud']['rango_100']) ? number_format($kpis['rangos_completitud']['rango_100']) : '0'; ?></h4>
                                <small>100%</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
    
    <!-- Gráficos -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar"></i> Top 10 Cursos Más Evaluados
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="chartTopCursos" height="300"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-line"></i> Evolución de Evaluaciones
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="chartEvolucion" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filtros -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">
                <i class="fas fa-filter"></i> Filtros
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" id="formFiltros">
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">Nombre del Profesor</label>
                        <input type="text" 
                               class="form-control" 
                               name="profesor" 
                               placeholder="Buscar..."
                               value="<?php echo e($_GET['profesor'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-2">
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
                            <option value="archivado" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'archivado') ? 'selected' : ''; ?>>
                                Archivado
                            </option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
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
                </div>
                
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar Filtros
                        </a>
                        <button type="button" class="btn btn-success" onclick="exportarExcel()">
                            <i class="fas fa-file-excel"></i> Exportar a Excel
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Tabla de cursos -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">
                <i class="fas fa-table"></i> 
                Lista de Cursos 
                <span class="badge bg-light text-dark"><?php echo number_format($totalCursos); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($cursos)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle"></i> 
                    No se encontraron cursos con los filtros aplicados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped" id="tablaCursos">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Código</th>
                                <th>Nombre del Curso</th>
                                <th>Profesor(es)</th>
                                <th>Estudiantes</th>
                                <th>Evaluaciones</th>
                                <th>% Participación</th>
                                <th>Promedio</th>
                                <th>Comentarios +/-</th>
                                <th>Período</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cursos as $curso): ?>
                                <tr>
                                    <td><?php echo e($curso['moodle_course_id']); ?></td>
                                    <td>
                                        <strong><?php echo e($curso['codigo_curso']); ?></strong>
                                    </td>
                                    <td><?php echo e($curso['nombre_curso']); ?></td>
                                    <td>
                                        <small><?php echo e($curso['profesores'] ?? 'Sin asignar'); ?></small>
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
                                            <span class="badge bg-<?php echo $colorPromedio; ?>">
                                                <?php echo number_format($promedio, 2); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success" title="Comentarios positivos">
                                            <?php echo $curso['total_comentarios_positivos']; ?>
                                        </span>
                                        /
                                        <span class="badge bg-danger" title="Comentarios negativos">
                                            <?php echo $curso['total_comentarios_negativos']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            <?php echo format_date($curso['fecha_inicio']); ?>
                                            <br>
                                            <?php echo format_date($curso['fecha_fin']); ?>
                                        </small>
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
                                        <a href="curso-detalle.php?moodle_id=<?php echo $curso['moodle_course_id']; ?>"
                                           class="btn btn-sm btn-primary"
                                           title="Ver evaluaciones">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginación -->
                <?php if ($totalPaginas > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <li class="page-item <?php echo $i === $pagina ? 'active' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $i; ?><?php 
                                        echo !empty($_GET['profesor']) ? '&profesor=' . urlencode($_GET['profesor']) : '';
                                        echo !empty($_GET['codigo_curso']) ? '&codigo_curso=' . urlencode($_GET['codigo_curso']) : '';
                                        echo !empty($_GET['fecha_inicio']) ? '&fecha_inicio=' . $_GET['fecha_inicio'] : '';
                                        echo !empty($_GET['fecha_fin']) ? '&fecha_fin=' . $_GET['fecha_fin'] : '';
                                        echo isset($_GET['estado']) ? '&estado=' . $_GET['estado'] : '';
                                        echo isset($_GET['tiene_evaluacion']) ? '&tiene_evaluacion=' . $_GET['tiene_evaluacion'] : '';
                                    ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Gráfico de Top Cursos
const ctxTop = document.getElementById('chartTopCursos').getContext('2d');
new Chart(ctxTop, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($datosGraficos['top_cursos'], 'codigo_curso')); ?>,
        datasets: [{
            label: 'Evaluaciones Recibidas',
            data: <?php echo json_encode(array_column($datosGraficos['top_cursos'], 'total_evaluaciones')); ?>,
            backgroundColor: 'rgba(102, 126, 234, 0.8)',
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Gráfico de Evolución
const ctxEvolucion = document.getElementById('chartEvolucion').getContext('2d');
new Chart(ctxEvolucion, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($datosGraficos['evolucion'], 'mes')); ?>,
        datasets: [{
            label: 'Evaluaciones por Mes',
            data: <?php echo json_encode(array_column($datosGraficos['evolucion'], 'total')); ?>,
            backgroundColor: 'rgba(118, 75, 162, 0.2)',
            borderColor: 'rgba(118, 75, 162, 1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Función para exportar a Excel (implementar después)
function exportarExcel() {
    alert('Función de exportación a Excel - Por implementar en siguiente fase');
}
</script>

<?php include '../views/footer.php'; ?>