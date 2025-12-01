<?php
/**
 * Sistema de permisos para el módulo de facturas
 * Integrado con el sistema de roles existente
 */

class Permisos {
    
    private static $definiciones = [
        'administrador' => [
            'facturas_ver_dashboard' => true,
            'facturas_registrar' => true,
            'facturas_editar' => true,
            'facturas_eliminar' => true,
            'facturas_ver_todas' => true,
            'facturas_cambiar_estado' => true,
            'pagos_registrar' => true,
            'pagos_editar' => true,
            'pagos_ver_todos' => true,
            'reportes_generar' => true,
            'configuracion_editar' => true
        ],
        'decanatura' => [
            'facturas_ver_dashboard' => true,
            'facturas_registrar' => true,
            'facturas_editar' => true,
            'facturas_eliminar' => false,
            'facturas_ver_todas' => true,
            'facturas_cambiar_estado' => true,
            'pagos_registrar' => false,
            'pagos_editar' => false,
            'pagos_ver_todos' => false,
            'reportes_generar' => true,
            'configuracion_editar' => false
        ],
        'financiero' => [
            'facturas_ver_dashboard' => true,
            'facturas_registrar' => false,
            'facturas_editar' => false,
            'facturas_eliminar' => false,
            'facturas_ver_todas' => true,
            'facturas_cambiar_estado' => false,
            'pagos_registrar' => true,
            'pagos_editar' => true,
            'pagos_ver_todos' => true,
            'reportes_generar' => true,
            'configuracion_editar' => false
        ],
        'profesor' => [
            'facturas_ver_dashboard' => false,
            'facturas_registrar' => false,
            'facturas_editar' => false,
            'facturas_eliminar' => false,
            'facturas_ver_todas' => false,
            'facturas_cambiar_estado' => false,
            'pagos_registrar' => false,
            'pagos_editar' => false,
            'pagos_ver_todos' => false,
            'reportes_generar' => false,
            'configuracion_editar' => false
        ],
        'supervisor' => [
            'facturas_ver_dashboard' => true,
            'facturas_registrar' => false,
            'facturas_editar' => false,
            'facturas_eliminar' => false,
            'facturas_ver_todas' => true,
            'facturas_cambiar_estado' => false,
            'pagos_registrar' => false,
            'pagos_editar' => false,
            'pagos_ver_todos' => false,
            'reportes_generar' => true,
            'configuracion_editar' => false
        ]
    ];
    
    /**
     * Verifica si un rol tiene un permiso específico
     */
    public static function tiene($rol, $permiso) {
        if (!isset(self::$definiciones[$rol])) {
            return false;
        }
        
        return isset(self::$definiciones[$rol][$permiso]) && 
               self::$definiciones[$rol][$permiso] === true;
    }
    
    /**
 * Requiere un permiso o redirige
 */
    public static function requiere($permiso, $rol = null) {
        if ($rol === null) {
            $rol = Session::get('user_rol');
        }
        
        if (!$rol || !self::tiene($rol, $permiso)) {
            Session::setFlash('error', 'No tiene permisos para acceder a esta funcionalidad');
            
            // Redirigir a un lugar seguro según el rol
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
                case 'decanatura':
                case 'financiero':
                    // No redirigir al dashboard de facturas para evitar loops
                    redirect(url('index.php'));
                    break;
                default:
                    Session::destroy();
                    redirect(url('login.php'));
                    break;
            }
            exit;
        }
    }
    
    /**
     * Obtiene todos los permisos de un rol
     */
    public static function obtenerPermisos($rol) {
        return self::$definiciones[$rol] ?? [];
    }
    
    /**
     * Verifica si el usuario actual tiene acceso al módulo de facturas
     */
    public static function puedeAccederFacturas($rol = null) {
        if ($rol === null) {
            $rol = Session::get('user_rol');
        }
        
        return in_array($rol, ['administrador', 'decanatura', 'financiero', 'supervisor']);
    }
}