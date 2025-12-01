<?php
/**
 * Dashboard del módulo de facturas
 */

define('SISTEMA_INICIADO', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/permisos.php';

// Iniciar sesión
Session::start();

// Verificar autenticación
if (!Session::isLoggedIn()) {
    redirect(url('login.php'));
    exit;
}

// Verificar permiso para acceder a facturas
$rol = Session::get('user_rol');

if (!Permisos::puedeAccederFacturas($rol)) {
    Session::flash('error', 'No tiene permisos para acceder a este módulo', 'danger');
    
    // Redirigir según rol a un lugar seguro
    switch ($rol) {
        case 'administrador':
            redirect(url('admin/dashboard.php'));
            break;
        case 'profesor':
            redirect(url('profesor/dashboard.php'));
            break;
        case 'supervisor':
            redirect(url('supervisor/dashboard.php'));
            break;
        default:
            Session::destroy();
            redirect(url('login.php'));
            break;
    }
    exit;
}

// Verificar permiso específico
if (!Permisos::tiene($rol, 'facturas_ver_dashboard')) {
    Session::flash('error', 'No tiene permisos para acceder al dashboard de facturas', 'danger');
    redirect(url('index.php'));
    exit;
}

// Título de la página
$pageTitle = 'Dashboard - Facturas Docentes';
$current_page = 'facturas';

// Obtener estadísticas básicas (por ahora en 0, se implementará en FASE 4)
$stats = [
    'pendientes' => 0,
    'atrasadas' => 0,
    'pagadas' => 0,
    'monto_pendiente_crc' => 0,
    'monto_pendiente_usd' => 0
];

// Incluir header del sistema existente
include __DIR__ . '/../views/header.php';
?>

<div class="container-fluid mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?php echo url('index.php'); ?>">Inicio</a></li>
            <li class="breadcrumb-item active">Facturas</li>
        </ol>
    </nav>
    
    <!-- Título -->
    <div class="row mb-4">
        <div class="col-12">
            <h2>
                <i class="bi bi-receipt-cutoff me-2"></i>
                Control de Facturas Docentes
            </h2>
            <p class="text-muted">
                Gestión y seguimiento de facturas de docentes
            </p>
        </div>
    </div>
    
    <!-- Tarjetas de estadísticas -->
    <div class="row g-3 mb-4">
        <!-- Facturas Pendientes -->
        <div class="col-md-3">
            <div class="card border-primary shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-clock-history display-4 text-primary mb-3"></i>
                    <h3 class="fw-bold"><?php echo $stats['pendientes']; ?></h3>
                    <p class="text-muted mb-0">Facturas Pendientes</p>
                </div>
                <div class="card-footer bg-primary bg-opacity-10">
                    <small class="text-primary">
                        <i class="bi bi-info-circle me-1"></i>
                        En proceso de revisión
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Facturas Atrasadas -->
        <div class="col-md-3">
            <div class="card border-warning shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-exclamation-triangle display-4 text-warning mb-3"></i>
                    <h3 class="fw-bold text-warning"><?php echo $stats['atrasadas']; ?></h3>
                    <p class="text-muted mb-0">Facturas Atrasadas</p>
                </div>
                <div class="card-footer bg-warning bg-opacity-10">
                    <small class="text-warning">
                        <i class="bi bi-calendar-x me-1"></i>
                        Vencidas sin pagar
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Facturas Pagadas -->
        <div class="col-md-3">
            <div class="card border-success shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle display-4 text-success mb-3"></i>
                    <h3 class="fw-bold text-success"><?php echo $stats['pagadas']; ?></h3>
                    <p class="text-muted mb-0">Facturas Pagadas</p>
                </div>
                <div class="card-footer bg-success bg-opacity-10">
                    <small class="text-success">
                        <i class="bi bi-check-all me-1"></i>
                        Este mes
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Monto Pendiente -->
        <div class="col-md-3">
            <div class="card border-info shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-cash-stack display-4 text-info mb-3"></i>
                    <h5 class="fw-bold">₡<?php echo number_format($stats['monto_pendiente_crc'], 2); ?></h5>
                    <h6 class="text-muted">$<?php echo number_format($stats['monto_pendiente_usd'], 2); ?></h6>
                    <p class="text-muted mb-0 small">Monto Pendiente</p>
                </div>
                <div class="card-footer bg-info bg-opacity-10">
                    <small class="text-info">
                        <i class="bi bi-currency-exchange me-1"></i>
                        CRC + USD
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Acciones rápidas según rol -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="bi bi-lightning-fill me-2"></i>
                        Acciones Rápidas
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (Permisos::tiene($rol, 'facturas_registrar')): ?>
                        <a href="<?php echo url('facturas/registrar.php'); ?>" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>
                            Registrar Nueva Factura
                        </a>
                        <?php endif; ?>
                        
                        <?php if (Permisos::tiene($rol, 'facturas_ver_todas')): ?>
                        <a href="<?php echo url('facturas/listado.php'); ?>" class="btn btn-outline-primary">
                            <i class="bi bi-list-ul me-2"></i>
                            Ver Todas las Facturas
                        </a>
                        <?php endif; ?>
                        
                        <?php if (Permisos::tiene($rol, 'pagos_registrar')): ?>
                        <a href="<?php echo url('facturas/financiero.php'); ?>" class="btn btn-success">
                            <i class="bi bi-cash-coin me-2"></i>
                            Gestionar Pagos
                        </a>
                        <?php endif; ?>
                        
                        <?php if (Permisos::tiene($rol, 'reportes_generar')): ?>
                        <a href="#" class="btn btn-outline-secondary">
                            <i class="bi bi-file-earmark-bar-graph me-2"></i>
                            Generar Reportes
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Información según rol -->
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle-fill me-2"></i>
                <strong>Bienvenido al Sistema de Control de Facturas</strong>
                <br>
                <?php if ($rol === 'decanatura'): ?>
                    Como <strong>Decanatura</strong>, puedes registrar nuevas facturas y dar seguimiento a su proceso.
                <?php elseif ($rol === 'financiero'): ?>
                    Como <strong>Financiero</strong>, puedes gestionar los pagos de las facturas autorizadas.
                <?php elseif ($rol === 'administrador'): ?>
                    Como <strong>Administrador</strong>, tienes acceso completo a todas las funcionalidades del sistema.
                <?php else: ?>
                    Tienes acceso de visualización al sistema de facturas.
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Incluir footer del sistema existente
include __DIR__ . '/../views/footer.php';
?>