<?php
/**
 * Clase Permisos - Sistema de autorización
 * Compatible con el sistema Auth.php existente
 */

class PermisosFacturas {
    
    private $sesion;
    
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->sesion = $_SESSION;
    }
    
    /**
     * Obtiene el rol del usuario actual
     */
    public function getRolActual() {
        return $this->sesion['usuario_rol'] ?? null;
    }
    
    /**
     * Verifica si tiene un permiso específico
     */
    public function tiene($permiso) {
        $rol = $this->getRolActual();
        if (!$rol) return false;
        
        // Usar la clase estática de permisos
        require_once __DIR__ . '/../config/permisos.php';
        return Permisos::tiene($rol, $permiso);
    }
    
    /**
     * Requiere permiso o redirige
     */
    public function requiere($permiso) {
        if (!$this->tiene($permiso)) {
            header('Location: ../index.php?error=sin_permiso');
            exit;
        }
    }
    
    /**
     * Verifica si puede acceder al módulo de facturas
     */
    public function puedeAccederFacturas() {
        $rol = $this->getRolActual();
        return in_array($rol, ['administrador', 'decanatura', 'financiero', 'supervisor']);
    }
    
    /**
     * Obtiene el ID del usuario actual
     */
    public function getUsuarioId() {
        return $this->sesion['usuario_id'] ?? null;
    }
    
    /**
     * Obtiene el nombre del usuario actual
     */
    public function getUsuarioNombre() {
        return $this->sesion['usuario_nombre'] ?? 'Usuario';
    }
}
?>