<?php
/**
 * Página: Detalle de Curso y sus Evaluaciones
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

// Usar ID interno para las demás consultas
$curso_id = $curso['id'];

// Obtener evaluaciones del curso
$sqlEvaluaciones = "SELECT 
                        e.*,
                        pc.nombre_completo as profesor_nombre,
                        pc.cedula as profesor_cedula
                    FROM evaluaciones e
                    INNER JOIN profesores_cursos pc ON e.profesor_id = pc.id
                    WHERE e.curso_id = :curso_id
                    ORDER BY e.fecha_evaluacion DESC";

$stmtEvaluaciones = $db->prepare($sqlEvaluaciones);
$stmtEvaluaciones->execute(['curso_id' => $curso_id]);
$evaluaciones = $stmtEvaluaciones->fetchAll();

// Obtener estadísticas de respuestas por pregunta
$sqlEstadisticas = "SELECT 
                        p.id,
                        p.pregunta,
                        p.categoria,
                        AVG(r.respuesta_numerica) as promedio,
                        COUNT(r.id) as total_respuestas
                    FROM preguntas_evaluacion p
                    LEFT JOIN respuestas_evaluacion r ON p.id = r.pregunta_id
                    LEFT JOIN evaluaciones e ON r.evaluacion_id = e.id
                    WHERE e.curso_id = :curso_id
                    AND p.tipo_pregunta = 'escala_likert'
                    AND p.activa = 1
                    GROUP BY p.id
                    ORDER BY p.orden";

$stmtEstadisticas = $db->prepare($sqlEstadisticas);
$stmtEstadisticas->execute(['curso_id' => $curso_id]);
$estadisticasPreguntas = $stmtEstadisticas->fetchAll();

$pageTitle = "Detalle del Curso - " . $curso['nombre_curso'];

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <!-- Botón volver -->
            <div class="mb-3">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Dashboard
                </a>
                <a href="generar-codigo.php?moodle_id=<?php echo $curso['moodle_course_id']; ?>" class="btn btn-success">
    <i class="fas fa-code"></i> Generar Código de Evaluación
</a>
            </div>
            
            <!-- Información del curso -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-book"></i> <?php echo e($curso['nombre_curso']); ?>
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Código:</strong> <?php echo e($curso['codigo_curso']); ?></p>
                            <p><strong>Profesor(es):</strong> <?php echo e($curso['profesores'] ?? 'Sin asignar'); ?></p>
                            <p>
                                <strong>Período:</strong> 
                                <?php echo format_date($curso['fecha_inicio']); ?> 
                                - 
                                <?php echo format_date($curso['fecha_fin']); ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Total Estudiantes:</strong> <?php echo number_format($curso['total_estudiantes']); ?></p>
                            <p><strong>Evaluaciones Recibidas:</strong> <?php echo number_format($curso['total_evaluaciones']); ?></p>
                            <p>
                                <strong>% Participación:</strong> 
                                <?php 
                                $participacion = $curso['total_estudiantes'] > 0 
                                    ? round(($curso['total_evaluaciones'] / $curso['total_estudiantes']) * 100, 1)
                                    : 0;
                                $colorParticipacion = $participacion >= 70 ? 'success' : ($participacion >= 40 ? 'warning' : 'danger');
                                ?>
                                <span class="badge bg-<?php echo $colorParticipacion; ?>">
                                    <?php echo $participacion; ?>%
                                </span>
                            </p>
                            <p>
                                <strong>Promedio Calificación:</strong> 
                                <?php if ($curso['promedio_calificacion']): ?>
                                    <?php 
                                    $promedio = $curso['promedio_calificacion'];
                                    $colorPromedio = $promedio >= 4.0 ? 'success' : ($promedio >= 3.0 ? 'warning' : 'danger');
                                    ?>
                                    <span class="badge bg-<?php echo $colorPromedio; ?> fs-6">
                                        <?php echo number_format($promedio, 2); ?> / 5.0
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Sin evaluaciones</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Estadísticas por pregunta -->
            <?php if (!empty($estadisticasPreguntas)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar"></i> Estadísticas por Pregunta
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th width="40%">Pregunta</th>
                                    <th>Categoría</th>
                                    <th class="text-center">Respuestas</th>
                                    <th class="text-center">Promedio</th>
                                    <th width="30%">Distribución</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($estadisticasPreguntas as $stat): ?>
                                    <tr>
                                        <td><small><?php echo e($stat['pregunta']); ?></small></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo e($stat['categoria']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php echo number_format($stat['total_respuestas']); ?>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                            $prom = round($stat['promedio'], 2);
                                            $colorProm = $prom >= 4.0 ? 'success' : ($prom >= 3.0 ? 'warning' : 'danger');
                                            ?>
                                            <span class="badge bg-<?php echo $colorProm; ?>">
                                                <?php echo number_format($prom, 2); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 25px;">
                                                <?php 
                                                $porcentaje = ($prom / 5) * 100;
                                                ?>
                                                <div class="progress-bar bg-<?php echo $colorProm; ?>" 
                                                     role="progressbar" 
                                                     style="width: <?php echo $porcentaje; ?>%"
                                                     aria-valuenow="<?php echo $prom; ?>" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="5">
                                                    <?php echo number_format($porcentaje, 1); ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Lista de evaluaciones -->
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> 
                        Evaluaciones Individuales 
                        <span class="badge bg-light text-dark"><?php echo count($evaluaciones); ?></span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($evaluaciones)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> 
                            Este curso aún no ha recibido evaluaciones.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped" id="tablaEvaluaciones">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Fecha y Hora</th>
                                        <th>Profesor Evaluado</th>
                                        <th>IP</th>
                                        <th>Comentario Positivo</th>
                                        <th>Comentario Negativo</th>
                                        <th>Comentario General</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $numero = 1; ?>
                                    <?php foreach ($evaluaciones as $eval): ?>
                                        <tr>
                                            <td><?php echo $numero++; ?></td>
                                            <td>
                                                <small><?php echo format_datetime($eval['fecha_evaluacion']); ?></small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo e($eval['profesor_nombre']); ?>
                                                    <br>
                                                    <span class="text-muted"><?php echo e($eval['profesor_cedula']); ?></span>
                                                </small>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php 
                                                    // Ocultar parte de la IP por privacidad
                                                    $ip_parts = explode('.', $eval['ip_address']);
                                                    echo 'xxx.xxx.' . $ip_parts[2] . '.' . $ip_parts[3];
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($eval['comentario_positivo']): ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-success" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalComentario"
                                                            onclick="mostrarComentario('<?php echo e($eval['comentario_positivo']); ?>', 'Positivo')">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($eval['comentario_negativo']): ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalComentario"
                                                            onclick="mostrarComentario('<?php echo e($eval['comentario_negativo']); ?>', 'Negativo')">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($eval['comentario_general']): ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalComentario"
                                                            onclick="mostrarComentario('<?php echo e($eval['comentario_general']); ?>', 'General')">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button type="button" 
                                                        class="btn btn-sm btn-primary" 
                                                        onclick="verDetalleEvaluacion(<?php echo $eval['id']; ?>)">
                                                    <i class="fas fa-search-plus"></i> Detalle
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger" 
                                                        onclick="confirmarEliminar(<?php echo $eval['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

<!-- Modal para mostrar comentarios -->
<div class="modal fade" id="modalComentario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalComentarioTitulo">Comentario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="modalComentarioTexto"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
// Inicializar DataTable
$(document).ready(function() {
    $('#tablaEvaluaciones').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        order: [[1, 'desc']],
        pageLength: 25
    });
});

// Mostrar comentario en modal
function mostrarComentario(comentario, tipo) {
    document.getElementById('modalComentarioTitulo').innerText = 'Comentario ' + tipo;
    document.getElementById('modalComentarioTexto').innerText = comentario;
}

// Ver detalle completo de evaluación
function verDetalleEvaluacion(id) {
    // Por implementar: abrir modal con todas las respuestas
    alert('Función de detalle completo - Por implementar en siguiente iteración');
}

// Confirmar eliminar evaluación
function confirmarEliminar(id) {
    if (confirm('¿Está seguro de eliminar esta evaluación? Esta acción no se puede deshacer.')) {
        window.location.href = 'eliminar-evaluacion.php?id=' + id + '&curso_id=<?php echo $curso_id; ?>';
    }
}
</script>

<?php include '../views/footer.php'; ?>