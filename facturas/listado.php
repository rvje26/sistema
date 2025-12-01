<?php
/**
 * Listado de facturas
 * Muestra todas las facturas con filtros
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
Permisos::requiere('facturas_ver_todas', $rol);

$pageTitle = 'Listado de Facturas';

// Procesar filtros
$filtros = [];
if (isset($_GET['numero_factura']) && $_GET['numero_factura'] !== '') {
    $filtros['numero_factura'] = trim($_GET['numero_factura']);
}
if (isset($_GET['cedula']) && $_GET['cedula'] !== '') {
    $filtros['cedula'] = trim($_GET['cedula']);
}
if (isset($_GET['estado']) && $_GET['estado'] !== '') {
    $filtros['estado'] = $_GET['estado'];
}
if (isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '') {
    $filtros['fecha_desde'] = $_GET['fecha_desde'];
}
if (isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '') {
    $filtros['fecha_hasta'] = $_GET['fecha_hasta'];
}

// Si es decanatura o financiero, filtrar por departamento
if ($rol === 'decanatura') {
    $filtros['departamento'] = 'decanatura';
} elseif ($rol === 'financiero') {
    $filtros['departamento'] = 'financiero';
}

// Obtener facturas
$factura_model = new Factura();
$facturas = $factura_model->listar($filtros);

// Obtener estadísticas rápidas
$stats = [
    'total' => count($facturas),
    'recibidas' => 0,
    'en_revision' => 0,
    'autorizadas' => 0,
    'atrasadas' => 0
];

foreach ($facturas as $f) {
    if ($f['estado'] === 'recibida') $stats['recibidas']++;
    if ($f['estado'] === 'en_revision') $stats['en_revision']++;
    if ($f['estado'] === 'autorizada') $stats['autorizadas']++;
    if ($f['esta_vencida']) $stats['atrasadas']++;
}

// Definir badges de estado
function getBadgeEstado($estado) {
    $badges = [
        'recibida' => 'bg-info',
        'en_revision' => 'bg-warning',
        'autorizada' => 'bg-success',
        'enviada_cobros' => 'bg-primary',
        'pendiente_pago' => 'bg-warning',
        'atrasada' => 'bg-danger',
        'pagada' => 'bg-success',
        'anulada' => 'bg-secondary'
    ];
    
    $label = ucfirst(str_replace('_', ' ', $estado));
    $class = $badges[$estado] ?? 'bg-secondary';
    
    return "<span class='badge {$class}'>{$label}</span>";
}

include __DIR__ . '/../views/header.php';
?>

<div class="container-fluid mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo url('index.php'); ?>">Inicio</a></li>
            <li class="breadcrumb-item"><a href="<?php echo url('facturas/index.php'); ?>">Facturas</a></li>
            <li class="breadcrumb-item active">Listado</li>
        </ol>
    </nav>
    
    <!-- Título y botón -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2>
                <i class="bi bi-list-ul me-2"></i>
                Listado de Facturas
            </h2>
            <p class="text-muted">Consulte y gestione las facturas registradas</p>
        </div>
        <div class="col-md-4 text-end">
            <?php if (Permisos::tiene($rol, 'facturas_registrar')): ?>
            <a href="<?php echo url('facturas/registrar.php'); ?>" class="btn btn-primary">
                <i class="bi bi-plus-circle me-2"></i>
                Nueva Factura
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Mensajes flash -->
    <?php
    $flashSuccess = Session::getFlash('success');
    if ($flashSuccess):
    ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>
        <?php echo e($flashSuccess['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <!-- Estadísticas rápidas -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-primary">
                <div class="card-body text-center">
                    <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                    <small class="text-muted">Total Facturas</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-info">
                <div class="card-body text-center">
                    <h3 class="mb-0"><?php echo $stats['recibidas']; ?></h3>
                    <small class="text-muted">Recibidas</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-warning">
                <div class="card-body text-center">
                    <h3 class="mb-0"><?php echo $stats['en_revision']; ?></h3>
                    <small class="text-muted">En Revisión</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-success">
                <div class="card-body text-center">
                    <h3 class="mb-0"><?php echo $stats['autorizadas']; ?></h3>
                    <small class="text-muted">Autorizadas</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filtros -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="bi bi-funnel me-2"></i>
                Filtros de Búsqueda
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" action="">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">N° Factura</label>
                        <input type="text" class="form-control" name="numero_factura" 
                               placeholder="Ej: FACT-2025-001"
                               value="<?php echo e($_GET['numero_factura'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Cédula Profesor</label>
                        <input type="text" class="form-control" name="cedula" 
                               placeholder="Ej: 101110111"
                               value="<?php echo e($_GET['cedula'] ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="estado">
                            <option value="">Todos</option>
                            <option value="recibida" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'recibida') ? 'selected' : ''; ?>>Recibida</option>
                            <option value="en_revision" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'en_revision') ? 'selected' : ''; ?>>En Revisión</option>
                            <option value="autorizada" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'autorizada') ? 'selected' : ''; ?>>Autorizada</option>
                            <option value="enviada_cobros" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'enviada_cobros') ? 'selected' : ''; ?>>Enviada a Cobros</option>
                            <option value="pagada" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'pagada') ? 'selected' : ''; ?>>Pagada</option>
                            <option value="atrasada" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'atrasada') ? 'selected' : ''; ?>>Atrasada</option>
                            <option value="anulada" <?php echo (isset($_GET['estado']) && $_GET['estado'] === 'anulada') ? 'selected' : ''; ?>>Anulada</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Fecha Desde</label>
                        <input type="date" class="form-control" name="fecha_desde"
                               value="<?php echo e($_GET['fecha_desde'] ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Fecha Hasta</label>
                        <input type="date" class="form-control" name="fecha_hasta"
                               value="<?php echo e($_GET['fecha_hasta'] ?? ''); ?>">
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search me-2"></i>
                            Buscar
                        </button>
                        <a href="<?php echo url('facturas/listado.php'); ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise me-2"></i>
                            Limpiar
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Tabla de facturas -->
    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (empty($facturas)): ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle me-2"></i>
                No se encontraron facturas con los criterios especificados.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>N° Factura</th>
                            <th>Profesor</th>
                            <th>Curso</th>
                            <th>Monto</th>
                            <th>Fecha Emisión</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($facturas as $factura): ?>
                        <tr class="<?php echo $factura['esta_vencida'] ? 'table-danger' : ''; ?>">
                            <td>
                                <strong><?php echo e($factura['numero_factura']); ?></strong>
                                <?php if ($factura['esta_vencida']): ?>
                                <br><span class="badge bg-danger"><i class="bi bi-exclamation-triangle"></i> Vencida</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo e($factura['nombre_profesor']); ?><br>
                                <small class="text-muted"><?php echo e($factura['cedula']); ?></small>
                            </td>
                            <td>
                                <small>
                                    <?php 
                                    $curso = $factura['nombre_curso'] ?? 'No especificado';
                                    echo e(strlen($curso) > 50 ? substr($curso, 0, 50) . '...' : $curso); 
                                    ?>
                                </small>
                            </td>
                            <td>
                                <strong class="text-success">
                                    <?php echo $factura['moneda'] === 'USD' ? '$' : '₡'; ?>
                                    <?php echo number_format($factura['monto'], 2); ?>
                                </strong>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($factura['fecha_emision'])); ?></td>
                            <td>
                                <?php if ($factura['fecha_vencimiento']): ?>
                                    <?php echo date('d/m/Y', strtotime($factura['fecha_vencimiento'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo getBadgeEstado($factura['estado']); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo url('facturas/detalle.php?id=' . $factura['id']); ?>" 
                                       class="btn btn-outline-primary" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (Permisos::tiene($rol, 'facturas_cambiar_estado')): ?>
                                    <button type="button" class="btn btn-outline-warning" 
                                            title="Cambiar estado"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalCambiarEstado"
                                            data-id="<?php echo $factura['id']; ?>"
                                            data-numero="<?php echo e($factura['numero_factura']); ?>"
                                            data-estado="<?php echo $factura['estado']; ?>">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($factura['adjunto_factura']): ?>
                                    <a href="<?php echo FACTURAS_UPLOAD_URL . $factura['adjunto_factura']; ?>" 
                                       target="_blank" class="btn btn-outline-secondary" title="Ver archivo">
                                        <i class="bi bi-file-pdf"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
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

<!-- Modal: Cambiar Estado -->
<div class="modal fade" id="modalCambiarEstado" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?php echo url('facturas/cambiar_estado.php'); ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar Estado de Factura</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="factura_id" id="modal_factura_id">
                    
                    <p>Factura: <strong id="modal_numero_factura"></strong></p>
                    <p>Estado actual: <strong id="modal_estado_actual"></strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label">Nuevo Estado</label>
                        <select class="form-select" name="nuevo_estado" required>
                            <option value="">-- Seleccione --</option>
                            <option value="recibida">Recibida</option>
                            <option value="en_revision">En Revisión</option>
                            <option value="autorizada">Autorizada</option>
                            <option value="enviada_cobros">Enviada a Cobros</option>
                            <option value="anulada">Anulada</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Comentario (opcional)</label>
                        <textarea class="form-control" name="comentario" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambio</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Rellenar modal con datos de la factura
document.getElementById('modalCambiarEstado').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const id = button.getAttribute('data-id');
    const numero = button.getAttribute('data-numero');
    const estado = button.getAttribute('data-estado');
    
    document.getElementById('modal_factura_id').value = id;
    document.getElementById('modal_numero_factura').textContent = numero;
    document.getElementById('modal_estado_actual').textContent = estado.replace('_', ' ').toUpperCase();
});
</script>

<?php include __DIR__ . '/../views/footer.php'; ?>