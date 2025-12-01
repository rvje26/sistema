<?php
/**
 * Detalle de Curso - Profesor (Solo Lectura)
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireRole('profesor');

// Obtener ID del curso
$curso_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cedula_profesor = Session::get('user_cedula');

if (!$curso_id) {
    Session::flash('error', 'Curso no especificado.');
    redirect(url('profesor/dashboard.php'));
}

// Obtener información del curso
$db = Database::getInstance();

// Verificar que el profesor tenga acceso a este curso
$sqlVerificar = "SELECT COUNT(*) as total 
                 FROM profesores_cursos 
                 WHERE curso_id = :curso_id 
                 AND cedula = :cedula 
                 AND activo = 1";
$stmtVerificar = $db->prepare($sqlVerificar);
$stmtVerificar->execute(['curso_id' => $curso_id, 'cedula' => $cedula_profesor]);
$tieneAcceso = $stmtVerificar->fetch()['total'] > 0;

if (!$tieneAcceso) {
    Session::flash('error', 'No tiene acceso a este curso.');
    redirect(url('profesor/dashboard.php'));
}

$sqlCurso = "SELECT 
                c.*,
                GROUP_CONCAT(
                    CONCAT(pc.nombre_completo, ' (', pc.cedula, ')')
                    ORDER BY pc.orden_profesor
                    SEPARATOR ' | '
                ) as profesores
             FROM cursos c
             LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
             WHERE c.id = :id
             GROUP BY c.id";

$stmtCurso = $db->prepare($sqlCurso);
$stmtCurso->execute(['id' => $curso_id]);
$curso = $stmtCurso->fetch();

if (!$curso) {
    Session::flash('error', 'Curso no encontrado.');
    redirect(url('profesor/dashboard.php'));
}

// Obtener estadísticas de respuestas por pregunta (AGREGADAS, NO INDIVIDUALES)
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

// Obtener comentarios (SIN DATOS QUE IDENTIFIQUEN AL ESTUDIANTE)
$sqlComentarios = "SELECT 
                        comentario_positivo,
                        comentario_negativo,
                        comentario_general,
                        DATE(fecha_evaluacion) as fecha
                    FROM evaluaciones
                    WHERE curso_id = :curso_id
                    ORDER BY fecha_evaluacion DESC";

$stmtComentarios = $db->prepare($sqlComentarios);
$stmtComentarios->execute(['curso_id' => $curso_id]);
$comentarios = $stmtComentarios->fetchAll();

$pageTitle = "Mi Curso - " . $curso['nombre_curso'];

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <!-- Botón volver -->
            <div class="mb-3">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a Mis Cursos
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
                                <strong>Mi Promedio en este Curso:</strong> 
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
            
            <!-- Estadísticas por pregunta (AGREGADAS) -->
            <?php if (!empty($estadisticasPreguntas)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar"></i> Resultados por Área de Evaluación
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        Estos son los promedios de las respuestas de tus estudiantes en cada pregunta.
                    </p>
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
                                            <span class="badge bg-<?php echo $colorProm; ?> fs-6">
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
            
            <!-- Comentarios de Estudiantes -->
            <?php if (!empty($comentarios)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-comments"></i> Comentarios de los Estudiantes
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        <i class="fas fa-shield-alt"></i>
                        <strong>Nota:</strong> Los comentarios son anónimos para proteger la privacidad de los estudiantes.
                    </p>
                    
                    <!-- Pestañas -->
                    <ul class="nav nav-tabs" id="comentariosTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="positivos-tab" data-bs-toggle="tab" data-bs-target="#positivos" type="button">
                                <i class="fas fa-thumbs-up text-success"></i> Positivos
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="negativos-tab" data-bs-toggle="tab" data-bs-target="#negativos" type="button">
                                <i class="fas fa-thumbs-down text-danger"></i> Por Mejorar
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="generales-tab" data-bs-toggle="tab" data-bs-target="#generales" type="button">
                                <i class="fas fa-comment text-info"></i> Generales
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content p-3" id="comentariosTabContent">
                        <!-- Comentarios Positivos -->
                        <div class="tab-pane fade show active" id="positivos" role="tabpanel">
                            <?php 
                            $hayPositivos = false;
                            foreach ($comentarios as $com) {
                                if (!empty($com['comentario_positivo'])) {
                                    $hayPositivos = true;
                            ?>
                                <div class="alert alert-success">
                                    <small class="text-muted">
                                        <i class="far fa-calendar"></i> <?php echo format_date($com['fecha']); ?>
                                    </small>
                                    <p class="mb-0 mt-2"><?php echo e($com['comentario_positivo']); ?></p>
                                </div>
                            <?php 
                                }
                            }
                            if (!$hayPositivos) {
                            ?>
                                <p class="text-muted text-center py-3">No hay comentarios positivos aún.</p>
                            <?php } ?>
                        </div>
                        
                        <!-- Comentarios Negativos -->
                        <div class="tab-pane fade" id="negativos" role="tabpanel">
                            <?php 
                            $hayNegativos = false;
                            foreach ($comentarios as $com) {
                                if (!empty($com['comentario_negativo'])) {
                                    $hayNegativos = true;
                            ?>
                                <div class="alert alert-warning">
                                    <small class="text-muted">
                                        <i class="far fa-calendar"></i> <?php echo format_date($com['fecha']); ?>
                                    </small>
                                    <p class="mb-0 mt-2"><?php echo e($com['comentario_negativo']); ?></p>
                                </div>
                            <?php 
                                }
                            }
                            if (!$hayNegativos) {
                            ?>
                                <p class="text-muted text-center py-3">No hay comentarios de áreas a mejorar.</p>
                            <?php } ?>
                        </div>
                        
                        <!-- Comentarios Generales -->
                        <div class="tab-pane fade" id="generales" role="tabpanel">
                            <?php 
                            $hayGenerales = false;
                            foreach ($comentarios as $com) {
                                if (!empty($com['comentario_general'])) {
                                    $hayGenerales = true;
                            ?>
                                <div class="alert alert-info">
                                    <small class="text-muted">
                                        <i class="far fa-calendar"></i> <?php echo format_date($com['fecha']); ?>
                                    </small>
                                    <p class="mb-0 mt-2"><?php echo e($com['comentario_general']); ?></p>
                                </div>
                            <?php 
                                }
                            }
                            if (!$hayGenerales) {
                            ?>
                                <p class="text-muted text-center py-3">No hay comentarios generales.</p>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<?php include '../views/footer.php'; ?>