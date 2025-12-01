<?php
/**
 * Gestión de Preguntas de Evaluación
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireAdmin();

$pageTitle = "Gestión de Preguntas";

$db = Database::getInstance();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['accion'])) {
        
        // Crear nueva pregunta
        if ($_POST['accion'] === 'crear' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $pregunta = trim($_POST['pregunta']);
                $tipo = $_POST['tipo_pregunta'];
                $categoria = trim($_POST['categoria']);
                $obligatoria = isset($_POST['obligatoria']) ? 1 : 0;
                $activa = isset($_POST['activa']) ? 1 : 0;
                
                // Obtener el siguiente orden
                $sqlMaxOrden = "SELECT MAX(orden) as max_orden FROM preguntas_evaluacion";
                $stmtMaxOrden = $db->query($sqlMaxOrden);
                $maxOrden = $stmtMaxOrden->fetch()['max_orden'];
                $nuevoOrden = $maxOrden + 1;
                
                $sqlInsert = "INSERT INTO preguntas_evaluacion 
                              (pregunta, tipo_pregunta, categoria, orden, obligatoria, activa)
                              VALUES (:pregunta, :tipo, :categoria, :orden, :obligatoria, :activa)";
                $stmtInsert = $db->prepare($sqlInsert);
                $stmtInsert->execute([
                    'pregunta' => $pregunta,
                    'tipo' => $tipo,
                    'categoria' => $categoria,
                    'orden' => $nuevoOrden,
                    'obligatoria' => $obligatoria,
                    'activa' => $activa
                ]);
                
                log_actividad('crear_pregunta', "Pregunta creada: $pregunta", Session::get('user_id'));
                Session::flash('success', 'Pregunta creada exitosamente.');
                redirect(url('admin/preguntas.php'));
                
            } catch (Exception $e) {
                Session::flash('error', 'Error al crear pregunta: ' . $e->getMessage());
            }
        }
        
        // Actualizar pregunta
        if ($_POST['accion'] === 'editar' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $id = (int)$_POST['id'];
                $pregunta = trim($_POST['pregunta']);
                $categoria = trim($_POST['categoria']);
                $obligatoria = isset($_POST['obligatoria']) ? 1 : 0;
                $activa = isset($_POST['activa']) ? 1 : 0;
                
                $sqlUpdate = "UPDATE preguntas_evaluacion SET 
                              pregunta = :pregunta,
                              categoria = :categoria,
                              obligatoria = :obligatoria,
                              activa = :activa
                              WHERE id = :id";
                $stmtUpdate = $db->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    'pregunta' => $pregunta,
                    'categoria' => $categoria,
                    'obligatoria' => $obligatoria,
                    'activa' => $activa,
                    'id' => $id
                ]);
                
                log_actividad('actualizar_pregunta', "Pregunta actualizada ID: $id", Session::get('user_id'));
                Session::flash('success', 'Pregunta actualizada exitosamente.');
                redirect(url('admin/preguntas.php'));
                
            } catch (Exception $e) {
                Session::flash('error', 'Error al actualizar pregunta: ' . $e->getMessage());
            }
        }
        
        // Eliminar pregunta
        if ($_POST['accion'] === 'eliminar' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $id = (int)$_POST['id'];
                
                // Verificar si tiene respuestas asociadas
                $sqlCheckResp = "SELECT COUNT(*) as total FROM respuestas_evaluacion WHERE pregunta_id = :id";
                $stmtCheckResp = $db->prepare($sqlCheckResp);
                $stmtCheckResp->execute(['id' => $id]);
                $tieneRespuestas = $stmtCheckResp->fetch()['total'] > 0;
                
                if ($tieneRespuestas) {
                    Session::flash('warning', 'No se puede eliminar la pregunta porque tiene respuestas asociadas. Se desactivó en su lugar.');
                    $sqlDesactivar = "UPDATE preguntas_evaluacion SET activa = 0 WHERE id = :id";
                    $stmtDesactivar = $db->prepare($sqlDesactivar);
                    $stmtDesactivar->execute(['id' => $id]);
                } else {
                    $sqlDelete = "DELETE FROM preguntas_evaluacion WHERE id = :id";
                    $stmtDelete = $db->prepare($sqlDelete);
                    $stmtDelete->execute(['id' => $id]);
                    Session::flash('success', 'Pregunta eliminada exitosamente.');
                }
                
                log_actividad('eliminar_pregunta', "Pregunta ID: $id", Session::get('user_id'));
                redirect(url('admin/preguntas.php'));
                
            } catch (Exception $e) {
                Session::flash('error', 'Error al eliminar pregunta: ' . $e->getMessage());
            }
        }
        
        // Reordenar preguntas
        if ($_POST['accion'] === 'reordenar' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $orden = json_decode($_POST['orden'], true);
                
                foreach ($orden as $index => $id) {
                    $sqlUpdate = "UPDATE preguntas_evaluacion SET orden = :orden WHERE id = :id";
                    $stmtUpdate = $db->prepare($sqlUpdate);
                    $stmtUpdate->execute(['orden' => $index + 1, 'id' => $id]);
                }
                
                echo json_encode(['success' => true]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
        }
    }
}

// Obtener preguntas agrupadas por categoría
$sqlPreguntas = "SELECT * FROM preguntas_evaluacion ORDER BY categoria, orden ASC";
$stmtPreguntas = $db->query($sqlPreguntas);
$preguntas = $stmtPreguntas->fetchAll();

// Agrupar por categoría
$preguntasPorCategoria = [];
foreach ($preguntas as $pregunta) {
    $preguntasPorCategoria[$pregunta['categoria']][] = $pregunta;
}

// Obtener categorías únicas
$sqlCategorias = "SELECT DISTINCT categoria FROM preguntas_evaluacion ORDER BY categoria";
$stmtCategorias = $db->query($sqlCategorias);
$categorias = $stmtCategorias->fetchAll(PDO::FETCH_COLUMN);

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-question-circle"></i> Gestión de Preguntas de Evaluación
                </h2>
                <div>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCrear">
                        <i class="fas fa-plus"></i> Agregar Pregunta
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <!-- Información -->
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <strong>Información:</strong> Puedes arrastrar las preguntas para reordenarlas dentro de cada categoría.
            </div>
            
            <!-- Preguntas por categoría -->
            <?php foreach ($preguntasPorCategoria as $categoria => $preguntasCategoria): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-folder"></i> <?php echo e($categoria); ?>
                            <span class="badge bg-light text-dark"><?php echo count($preguntasCategoria); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">Orden</th>
                                        <th width="50%">Pregunta</th>
                                        <th>Tipo</th>
                                        <th>Obligatoria</th>
                                        <th>Estado</th>
                                        <th width="15%">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="sortable-preguntas">
                                    <?php foreach ($preguntasCategoria as $pregunta): ?>
                                        <tr data-id="<?php echo $pregunta['id']; ?>">
                                            <td>
                                                <i class="fas fa-grip-vertical text-muted" style="cursor: move;"></i>
                                                <?php echo $pregunta['orden']; ?>
                                            </td>
                                            <td><?php echo e($pregunta['pregunta']); ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst(str_replace('_', ' ', $pregunta['tipo_pregunta'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($pregunta['obligatoria']): ?>
                                                    <span class="badge bg-danger">Sí</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($pregunta['activa']): ?>
                                                    <span class="badge bg-success">Activa</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactiva</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button type="button" 
                                                        class="btn btn-sm btn-warning" 
                                                        onclick='editarPregunta(<?php echo json_encode($pregunta); ?>)'>
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger" 
                                                        onclick="eliminarPregunta(<?php echo $pregunta['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Crear Pregunta -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="accion" value="crear">
                
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-plus"></i> Agregar Nueva Pregunta
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="pregunta" class="form-label">Pregunta *</label>
                        <textarea class="form-control" id="pregunta" name="pregunta" rows="3" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tipo_pregunta" class="form-label">Tipo de Pregunta *</label>
                            <select class="form-select" id="tipo_pregunta" name="tipo_pregunta" required>
                                <option value="escala_likert">Escala Likert (1-5)</option>
                                <option value="si_no">Sí/No</option>
                                <option value="texto_corto">Texto Corto</option>
                                <option value="texto_largo">Texto Largo</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="categoria" class="form-label">Categoría *</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="categoria" 
                                   name="categoria" 
                                   list="listaCategorias"
                                   required>
                            <datalist id="listaCategorias">
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo e($cat); ?>">
                                <?php endforeach; ?>
                            </datalist>
                            <small class="text-muted">Escribe una nueva o selecciona una existente</small>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="obligatoria" name="obligatoria" checked>
                        <label class="form-check-label" for="obligatoria">
                            Pregunta Obligatoria
                        </label>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="activa" name="activa" checked>
                        <label class="form-check-label" for="activa">
                            Pregunta Activa
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Crear Pregunta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Pregunta -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="fas fa-edit"></i> Editar Pregunta
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_pregunta" class="form-label">Pregunta *</label>
                        <textarea class="form-control" id="edit_pregunta" name="pregunta" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tipo de Pregunta</label>
                        <input type="text" class="form-control" id="edit_tipo_pregunta" readonly>
                        <small class="text-muted">El tipo no se puede modificar una vez creada</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_categoria" class="form-label">Categoría *</label>
                        <input type="text" 
                               class="form-control" 
                               id="edit_categoria" 
                               name="categoria" 
                               list="listaCategorias"
                               required>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="edit_obligatoria" name="obligatoria">
                        <label class="form-check-label" for="edit_obligatoria">
                            Pregunta Obligatoria
                        </label>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="edit_activa" name="activa">
                        <label class="form-check-label" for="edit_activa">
                            Pregunta Activa
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Actualizar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Formulario oculto para eliminar -->
<form method="POST" id="formEliminar" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="accion" value="eliminar">
    <input type="hidden" name="id" id="delete_id">
</form>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<script>
// Editar pregunta
function editarPregunta(pregunta) {
    document.getElementById('edit_id').value = pregunta.id;
    document.getElementById('edit_pregunta').value = pregunta.pregunta;
    document.getElementById('edit_tipo_pregunta').value = pregunta.tipo_pregunta.replace('_', ' ');
    document.getElementById('edit_categoria').value = pregunta.categoria;
    document.getElementById('edit_obligatoria').checked = pregunta.obligatoria == 1;
    document.getElementById('edit_activa').checked = pregunta.activa == 1;
    
    new bootstrap.Modal(document.getElementById('modalEditar')).show();
}

// Eliminar pregunta
function eliminarPregunta(id) {
    if (confirm('¿Está seguro de eliminar esta pregunta?\n\nSi tiene respuestas asociadas, se desactivará en lugar de eliminarse.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('formEliminar').submit();
    }
}

// Habilitar drag & drop para reordenar (implementación básica)
// Por implementar funcionalidad completa en siguiente iteración
</script>

<?php include '../views/footer.php'; ?>