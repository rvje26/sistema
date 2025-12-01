<?php
/**
 * Controlador: Sincronización
 * Sistema de Evaluación Docente
 */

class SincronizacionController {
    
    /**
     * Ejecutar sincronización manual
     */
    public static function ejecutarManual() {
        // Verificar que sea administrador
        Auth::requireAdmin();
        
        // Obtener usuario actual
        $usuario_id = Session::get('user_id');
        
        // Ejecutar sincronización
        $sincronizacion = new SincronizacionMoodle();
        $resultado = $sincronizacion->sincronizarCompleta($usuario_id);
        
        return $resultado;
    }
    
    /**
     * Obtener historial de sincronizaciones
     */
    public static function obtenerHistorial($limite = 50) {
        Auth::requireAuth();
        
        $sincronizacion = new SincronizacionMoodle();
        return $sincronizacion->obtenerHistorial($limite);
    }
}