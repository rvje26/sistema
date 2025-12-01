<?php
/**
 * Clase para manejo de sesiones
 * Sistema de Evaluación Docente
 */

class Session {
    private static $started = false;
    
    /**
     * Iniciar sesión de forma segura
     */
    public static function start() {
        if (self::$started) {
            return true;
        }
        
        // Configurar parámetros de sesión
        ini_set('session.cookie_httponly', SESSION_COOKIE_HTTPONLY ? '1' : '0');
        ini_set('session.cookie_secure', SESSION_COOKIE_SECURE ? '1' : '0');
        ini_set('session.cookie_samesite', SESSION_COOKIE_SAMESITE);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_lifetime', SESSION_LIFETIME);
        
        // Iniciar sesión
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_start();
            self::$started = true;
            
            // Regenerar ID de sesión periódicamente
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } elseif (time() - $_SESSION['created'] > 1800) { // 30 minutos
                session_regenerate_id(true);
                $_SESSION['created'] = time();
            }
            
            // Verificar timeout de inactividad
            if (isset($_SESSION['last_activity']) && 
                (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
                self::destroy();
                return false;
            }
            
            $_SESSION['last_activity'] = time();
        }
        
        return true;
    }
    
    /**
     * Establecer valor en sesión
     */
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    /**
     * Obtener valor de sesión
     */
    public static function get($key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Verificar si existe una clave en sesión
     */
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    /**
     * Eliminar valor de sesión
     */
    public static function delete($key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Destruir sesión completamente
     */
    public static function destroy() {
        self::start();
        $_SESSION = [];
        
        // Eliminar cookie de sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        session_destroy();
        self::$started = false;
    }
    
    /**
     * Obtener datos del usuario logueado
     */
    public static function getUser() {
        self::start();
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'cedula' => $_SESSION['user_cedula'] ?? null,
            'nombre' => $_SESSION['user_nombre'] ?? null,
            'email' => $_SESSION['user_email'] ?? null,
            'rol' => $_SESSION['user_rol'] ?? null,
        ];
    }
    
    /**
     * Verificar si hay usuario logueado
     */
    public static function isLoggedIn() {
        self::start();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Verificar si el usuario tiene un rol específico
     */
    public static function hasRole($rol) {
        self::start();
        return isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === $rol;
    }
    
    /**
     * Verificar si el usuario es administrador
     */
    public static function isAdmin() {
        return self::hasRole('administrador');
    }
    
    /**
     * Verificar si el usuario es supervisor
     */
    public static function isSupervisor() {
        return self::hasRole('supervisor');
    }
    
    /**
     * Verificar si el usuario es profesor
     */
    public static function isProfesor() {
        return self::hasRole('profesor');
    }
    
    /**
     * Establecer mensaje flash
     */
    public static function flash($key, $message, $type = 'info') {
        self::start();
        $_SESSION['flash'][$key] = [
            'message' => $message,
            'type' => $type
        ];
    }
    
    /**
     * Obtener y eliminar mensaje flash
     */
    public static function getFlash($key) {
        self::start();
        if (isset($_SESSION['flash'][$key])) {
            $flash = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $flash;
        }
        return null;
    }
}