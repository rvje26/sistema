<?php
/**
 * Detalle de una factura
 */

define('SISTEMA_INICIADO', true);

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../core/Session.php';
require_once '../config/permisos.php';
require_once '../models/Factura.php';

// Verificar autenticación
Session::verificar();
$rol = Session::get('user_rol');

// Obtener ID
$id = intval($_GET['id'] ?? 0);
if (!$id) {
    Session::setFlash('error', 'Factura no encontrada');
    header('Location: listado.php');
    exit;
}

// Obtener factura
$factura_model = new Factura($pdo);
$factura = $factura_model->obtenerPorId($id);

if (!$factura) {
    Session::setFlash('error', 'Factura no encontrada');
    header('Location: listado.php');
    exit;
}

// Obtener historial
$historial = $factura_model->obtenerHistorial($id);

$pageTitle = 'Detalle Factura #' . $factura['numero_factura'];

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo url('index.php'); ?>">Inicio</a></li>
            <li class="breadcrumb-item"><a href="index.php">Facturas</a></li>
            <li class="breadcrumb-item"><a href="listado.php">Listado</a></li>
            <li class="breadcrumb-item active">Detalle</li>
        </ol>
    </nav>
    
    <!-- Encabezado -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2>
                <i class="bi bi-receipt me-2"></i>
                Factura #<?php echo e($factura['numero_factura']); ?>
            </h2>
            <p class="text-muted">Información detallada de la factura</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="listado.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-2"></i>Volver
            </a>
        </div>
    </div>
    
    <div class="row">
        <!-- Columna principal -->
        <div class="col-lg-8">
            
            <!-- Información del Profesor -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-person me-2"></i>
                        Información del Profesor
                    </h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nombre:</dt>
                        <dd class="col-sm-8"><?php echo e($factura['nombre_profesor']); ?></dd>
                        
                        <dt class="col-sm-4">Cédula:</dt>
                        <dd class="col-sm-8"><?php echo e($factura['cedula']); ?></dd>
                        
                        <dt class="col-sm-4">Email:</dt>
                        <dd class="col-sm-8"><?php echo e($factura['email'] ?? 'No registrado'); ?></dd>
                        
                        <?php if ($factura['telefono']): ?>
                        <dt class="col-sm-4">Teléfono:</dt>
                        <dd class="col-sm-8"><?php echo e($factura['telefono']); ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
            
            <!-- Información del Curso -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-book me-2"></i>
                        Información del Curso
                    </h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nombre:</dt>
                        <dd class="col-sm-8"><?php echo e($factura['nombre_curso'] ?? 'N/A'); ?></dd>
                        
                        <dt class="col-sm-4">Código:</dt>
                        <dd class="col-sm-8"><?php echo e($factura['codigo_curso'] ?? 'N/A'); ?></dd>
                        
                        <?php if ($factura['fecha_inicio_curso']): ?>
                        <dt class="col-sm-4">Periodo:</dt>
                        <dd class="col-sm-8">
                            <?php 
                            echo date('d/m/Y', strtotime($factura['fecha_inicio_curso']));
                            echo ' - ';
                            echo date('d/m/Y', strtotime($factura['fecha_fin_curso']));
                            ?>
                        </dd>
                        <?php endif; ?>
                        
                        <?php if (!$factura['curso_id']): ?>
                        <dt class="col-sm-4"></dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-warning">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Ingreso manual
                            </span>
                        </dd>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
            
            <!-- Datos de la Factura -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-receipt-cutoff me-2"></i>
                        Datos de la Factura
                    </h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Número:</dt>
                        <dd class="col-sm-8"><strong><?php echo e($factura['numero_factura']); ?></strong></dd>
                        
                        <dt class="col-sm-4">Monto:</dt>
                        <dd class="col-sm-8">
                            <strong class="text-success" style="font-size: 1.3rem;">
                                <?php echo $factura['moneda'] === 'USD' ? '$' : '₡'; ?>
                                <?php echo number_format($factura['monto'], 2); ?>
                            </strong>
                        </dd>
                        
                        <?php if ($factura['tipo_cambio']): ?>
                        <dt class="col-sm-4">Tipo de Cambio:</dt>
                        <dd class="col-sm-8">₡<?php echo number_format($factura['tipo_cambio'], 2); ?></dd>
                        <?php endif; ?>
                        
                        <dt class="col-sm-4">Fecha Emisión:</dt>
                        <dd class="col-sm-8"><?php echo date('d/m/Y', strtotime($factura['fecha_emision'])); ?></dd>
                        
                        <?php if ($factura['fecha_vencimiento']): ?>
                        <dt class="col-sm-4">Fecha Vencimiento:</dt>
                        <dd class="col-sm-8">
                            <?php echo date('d/m/Y', strtotime($factura['fecha_vencimiento'])); ?>
                            <?php if (strtotime($factura['fecha_vencimiento']) < time() && 
                                      !in_array($factura['estado'], ['pagada', 'anulada'])): ?>
                            <span class="badge bg-danger ms-2">Vencida</span>
                            <?php endif; ?>
                        </dd>
                        <?php endif; ?>
                        
                        <dt class="col-sm-4">Archivo:</dt>
                        <dd class="col-sm-8">
                            <?php if ($factura['adjunto_factura']): ?>
                            <a href="<?php echo url('public/uploads/facturas/' . $factura['adjunto_factura']); ?>" 
                               target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-file-pdf me-2"></i>Ver Archivo
                            </a>
                            <?php else: ?>
                            <span class="text-muted">No disponible</span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                </div>
            </div>
            
            <!-- Observaciones -->
            <?php if ($factura['observaciones_decanatura'] || $factura['observaciones_financiero']): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-chat-left-text me-2"></i>
                        Observaciones
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($factura['observaciones_decanatura']): ?>
                    <div class="mb-3">
                        <strong class="text-primary">Decanatura:</strong>
                        <p class="mb-0 mt-1"><?php echo nl2br(e($factura['observaciones_decanatura'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($factura['observaciones_financiero']): ?>
                    <div>
                        <strong class="text-success">Financiero:</strong>
                        <p class="mb-0 mt-1"><?php echo nl2br(e($factura['observaciones_financiero'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Historial de Cambios -->
            <?php if (!empty($historial)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history me-2"></i>
                        Historial de Cambios
                    </h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php foreach ($historial as $cambio): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong>
                                        <?php echo ucfirst(str_replace('_', ' ', $cambio['estado_nuevo'])); ?>
                                    </strong>
                                    <?php if ($cambio['estado_anterior']): ?>
                                    <small class="text-muted">
                                        (desde <?php echo ucfirst(str_replace('_', ' ', $cambio['estado_anterior'])); ?>)
                                    </small>
                                    <?php endif; ?>
                                    
                                    <?php if ($cambio['comentario']): ?>
                                    <p class="mb-0 mt-1 text-muted">
                                        <em><?php echo e($cambio['comentario']); ?></em>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted">
                                        <?php echo e($cambio['usuario_nombre'] ?? 'Sistema'); ?>
                                        <br>
                                        <?php echo date('d/m/Y H:i', strtotime($cambio['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
        
        <!-- Columna lateral -->
        <div class="col-lg-4">
            
            <!-- Estado Actual -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        Estado Actual
                    </h5>
                </div>
                <div class="card-body text-center">
                    <?php
                    $badges = [
                        'recibida' => 'info',
                        'en_revision' => 'warning',
                        'autorizada' => 'success',
                        'enviada_cobros' => 'primary',
                        'pendiente_pago' => 'secondary',
                        'atrasada' => 'danger',
                        'pagada' => 'success',
                        'anulada' => 'dark'
                    ];
                    $badge_color = $badges[$factura['estado']] ?? 'secondary';
                    ?>
                    <h2 class="mb-3">
                        <span class="badge bg-<?php echo $badge_color; ?>" style="font-size: 1.2rem;">
                            <?php echo ucfirst(str_replace('_', ' ', $factura['estado'])); ?>
                        </span>
                    </h2>
                    
                    <p class="text-muted mb-0">
                        <strong>Departamento:</strong><br>
                        <?php echo ucfirst($factura['departamento_actual']); ?>
                    </p>
                </div>
            </div>
            
            <!-- Auditoría -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-shield-check me-2"></i>
                        Auditoría
                    </h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-5">Creado por:</dt>
                        <dd class="col-sm-7"><?php echo e($factura['creado_por_nombre'] ?? 'N/A'); ?></dd>
                        
                        <dt class="col-sm-5">Fecha creación:</dt>
                        <dd class="col-sm-7"><?php echo date('d/m/Y H:i', strtotime($factura['created_at'])); ?></dd>
                        
                        <dt class="col-sm-5">Última actualización:</dt>
                        <dd class="col-sm-7"><?php echo date('d/m/Y H:i', strtotime($factura['updated_at'])); ?></dd>
                    </dl>
                </div>
            </div>
            
            <!-- Acciones -->
            <?php if (Permisos::tiene($rol, 'facturas_cambiar_estado')): ?>
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-gear me-2"></i>
                        Acciones
                    </h5>
                </div>
                <div class="card-body">
                    <button type="button" class="btn btn-primary w-100 mb-2"
                            onclick="cambiarEstado(<?php echo $factura['id']; ?>, '<?php echo $factura['estado']; ?>')">
                        <i class="bi bi-arrow-repeat me-2"></i>
                        Cambiar Estado
                    </button>
                    
                    <?php if (Permisos::tiene($rol, 'facturas_editar')): ?>
                    <a href="editar.php?id=<?php echo $factura['id']; ?>" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-pencil me-2"></i>
                        Editar Factura
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<!-- Modal: Cambiar Estado (reutilizar el del listado) -->
<div class="modal fade" id="modalCambiarEstado" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="listado.php">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-arrow-repeat me-2"></i>
                        Cambiar Estado de Factura
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="cambiar_estado">
                    <input type="hidden" name="factura_id" id="modal_factura_id">
                    
                    <div class="mb-3">
                        <label for="modal_estado_actual" class="form-label">Estado Actual</label>
                        <input type="text" class="form-control" id="modal_estado_actual" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nuevo_estado" class="form-label">Nuevo Estado <span class="text-danger">*</span></label>
                        <select class="form-select" id="nuevo_estado" name="nuevo_estado" required>
                            <option value="">-- Seleccione --</option>
                            <option value="recibida">Recibida</option>
                            <option value="en_revision">En Revisión</option>
                            <option value="autorizada">Autorizada</option>
                            <option value="enviada_cobros">Enviada a Cobros</option>
                            <option value="anulada">Anulada</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="comentario" class="form-label">Comentario</label>
                        <textarea class="form-control" id="comentario" name="comentario" 
                                  rows="3" placeholder="Motivo del cambio de estado..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-2"></i>Actualizar Estado
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cambiarEstado(facturaId, estadoActual) {
    document.getElementById('modal_factura_id').value = facturaId;
    document.getElementById('modal_estado_actual').value = estadoActual.replace('_', ' ').toUpperCase();
    
    const modal = new bootstrap.Modal(document.getElementById('modalCambiarEstado'));
    modal.show();
}
</script>

<?php include '../views/footer.php'; ?>