<?php
/**
 * Página Principal del Sistema
 * Redirige según el estado de la sesión y rol del usuario
 */

define('SISTEMA_INICIADO', true);

require_once 'config/config.php';
require_once 'config/database.php';

Session::start();

// Si NO está logueado, ir a login
if (!Session::isLoggedIn()) {
    redirect(url('login.php'));
    exit;
}

// Si está logueado, redirigir según rol
$rol = Session::get('user_rol');

switch ($rol) {
    case 'administrador':
        redirect(url('admin/dashboard.php'));
        break;
        
    case 'decanatura':
        redirect(url('facturas/index.php'));
        break;
        
    case 'financiero':
        redirect(url('facturas/index.php'));
        break;
        
    case 'supervisor':
        redirect(url('supervisor/dashboard.php'));
        break;
        
    case 'profesor':
        redirect(url('profesor/dashboard.php'));
        break;
        
    default:
        // Rol no reconocido, cerrar sesión y volver a login
        Session::destroy();
        redirect(url('login.php?error=rol_invalido'));
        break;
}

// Este código nunca debería ejecutarse, pero por seguridad:
exit('Redireccionando...');