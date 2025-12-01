<?php
/**
 * Header - Layout Principal
 * Sistema de Evaluación Docente
 */

// Verificar que esté iniciado correctamente
if (!defined('SISTEMA_INICIADO')) {
    http_response_code(403);
    die('Acceso prohibido');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - ' : ''; ?>Sistema de Evaluación Docente</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        main {
            flex: 1;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: 600;
            font-size: 1.2rem;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
        }
        
        .card-header {
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .table-responsive {
            border-radius: 8px;
        }
        
        .badge {
            padding: 0.4em 0.6em;
        }
        
        footer {
            margin-top: auto;
        }
        
        .alert {
            border-radius: 8px;
        }
    </style>
</head>
<body>
    
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo url('index.php'); ?>">
                <i class="fas fa-graduation-cap"></i>
                <?php echo e(get_config('nombre_institucion', 'Sistema de Evaluación Docente')); ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <?php if (Session::isLoggedIn()): ?>
                    <ul class="navbar-nav ms-auto">
                        <?php if (Session::isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('admin/dashboard.php'); ?>">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('admin/sincronizar.php'); ?>">
                                    <i class="fas fa-sync-alt"></i> Sincronizar
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('admin/usuarios.php'); ?>">
                                    <i class="fas fa-users"></i> Usuarios
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('admin/preguntas.php'); ?>">
                                    <i class="fas fa-question-circle"></i> Preguntas
                                </a>
                            </li>
                        <?php elseif (Session::isSupervisor()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('supervisor/dashboard.php'); ?>">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                            </li>
                        <?php elseif (Session::isProfesor()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('profesor/dashboard.php'); ?>">
                                    <i class="fas fa-tachometer-alt"></i> Mis Cursos
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        // ============================================
                        // MENÚ DE FACTURAS - Verificar permisos
                        // ============================================
                        if (file_exists(__DIR__ . '/../config/permisos.php')) {
                            require_once __DIR__ . '/../config/permisos.php';
                            
                            // Verificar si tiene rol en sesión y puede acceder a facturas
                            $rol_actual = Session::get('user_rol');
                            if ($rol_actual && Permisos::puedeAccederFacturas($rol_actual)) {
                                ?>
                                <!-- Menú de Facturas -->
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="navbarFacturas" 
                                       role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="bi bi-receipt-cutoff"></i> Facturas
                                    </a>
                                    <ul class="dropdown-menu" aria-labelledby="navbarFacturas">
                                        <?php if (Permisos::tiene($rol_actual, 'facturas_ver_dashboard')): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo url('facturas/index.php'); ?>">
                                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <?php endif; ?>
                                        
                                        <?php if (Permisos::tiene($rol_actual, 'facturas_registrar')): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo url('facturas/registrar.php'); ?>">
                                                <i class="bi bi-plus-circle me-2"></i>Registrar Factura
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        
                                        <?php if (Permisos::tiene($rol_actual, 'facturas_ver_todas')): ?>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo url('facturas/listado.php'); ?>">
                                                <i class="bi bi-list-ul me-2"></i>Ver Facturas
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        
                                        <?php if (Permisos::tiene($rol_actual, 'pagos_registrar')): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a class="dropdown-item" href="<?php echo url('facturas/financiero.php'); ?>">
                                                <i class="bi bi-cash-coin me-2"></i>Gestionar Pagos
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </li>
                                <?php
                            }
                        }
                        ?>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> 
                                <?php echo e(Session::get('user_nombre')); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <span class="dropdown-item-text">
                                        <strong>Rol:</strong> 
                                        <span class="badge bg-primary">
                                            <?php echo ucfirst(Session::get('user_rol')); ?>
                                        </span>
                                    </span>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo url('perfil.php'); ?>">
                                        <i class="fas fa-user"></i> Mi Perfil
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo url('cambiar-password.php'); ?>">
                                        <i class="fas fa-key"></i> Cambiar Contraseña
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?php echo url('logout.php'); ?>">
                                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- Mensajes Flash -->
    <?php
    $flashSuccess = Session::getFlash('success');
    $flashError = Session::getFlash('error');
    $flashWarning = Session::getFlash('warning');
    $flashInfo = Session::getFlash('info');
    ?>
    
    <?php if ($flashSuccess): ?>
        <div class="container-fluid mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo e($flashSuccess['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($flashError): ?>
        <div class="container-fluid mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo e($flashError['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($flashWarning): ?>
        <div class="container-fluid mt-3">
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo e($flashWarning['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($flashInfo): ?>
        <div class="container-fluid mt-3">
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i> <?php echo e($flashInfo['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <main>

<ul class="navbar-nav ms-auto">
    <!-- Menús según rol (Admin, Supervisor, Profesor) -->
    
    <!-- AQUÍ va el menú de Facturas -->
    
    <!-- Dropdown del usuario (al final) -->
</ul>