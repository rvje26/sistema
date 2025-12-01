<?php
/**
 * Eliminar Evaluación
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireAdmin();

$evaluacion_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$curso_id = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : 0;

if (!$evaluacion_id || !$curso_id) {
    Session::flash('error', 'Parámetros inválidos.');
    redirect(url('admin/dashboard.php'));
}

try {
    $db = Database::getInstance();
    $db->beginTransaction();
    
    // Eliminar respuestas de la evaluación
    $sqlRespuestas = "DELETE FROM respuestas_evaluacion WHERE evaluacion_id = :id";
    $stmtRespuestas = $db->prepare($sqlRespuestas);
    $stmtRespuestas->execute(['id' => $evaluacion_id]);
    
    // Eliminar evaluación
    $sqlEvaluacion = "DELETE FROM evaluaciones WHERE id = :id";
    $stmtEvaluacion = $db->prepare($sqlEvaluacion);
    $stmtEvaluacion->execute(['id' => $evaluacion_id]);
    
    // Actualizar contadores del curso
$sqlUpdateCurso = "UPDATE cursos SET 
                    total_evaluaciones = (SELECT COUNT(*) FROM evaluaciones WHERE curso_id = ?),
                    promedio_calificacion = (
                        SELECT AVG(r.respuesta_numerica) 
                        FROM respuestas_evaluacion r
                        INNER JOIN evaluaciones e ON r.evaluacion_id = e.id
                        WHERE e.curso_id = ?
                    ),
                    tiene_evaluacion = CASE 
                        WHEN (SELECT COUNT(*) FROM evaluaciones WHERE curso_id = ?) > 0 
                        THEN 1 ELSE 0 
                    END
                   WHERE id = ?";
$stmtUpdateCurso = $db->prepare($sqlUpdateCurso);
$stmtUpdateCurso->execute([$curso_id, $curso_id, $curso_id, $curso_id]);
    
    $db->commit();
    
    // Registrar en log
    log_actividad('eliminar_evaluacion', "Evaluación ID: $evaluacion_id eliminada del curso ID: $curso_id", Session::get('user_id'));
    
    Session::flash('success', 'Evaluación eliminada exitosamente.');
    
} catch (Exception $e) {
    $db->rollBack();
    error_log("Error al eliminar evaluación: " . $e->getMessage());
    Session::flash('error', 'Error al eliminar la evaluación: ' . $e->getMessage());
}

redirect(url('admin/curso-detalle.php?id=' . $curso_id));
?>