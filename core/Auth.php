<?php
/**
 * Clase para autenticación de usuarios
 * Sistema de Evaluación Docente
 */

class Auth {
    
    /**
     * Intentar login
     */
    public static function attempt($cedula, $password) {
        // Verificar intentos de login
        if (!self::checkLoginAttempts()) {
            return [
                'success' => false,
                'message' => 'Demasiados intentos de login. Por favor espere ' . 
                            (LOGIN_ATTEMPT_TIMEOUT / 60) . ' minutos.'
            ];
        }
        
        try {
            $db = Database::getInstance();
            
            // Buscar usuario
            $sql = "SELECT * FROM usuarios WHERE cedula = :cedula AND activo = 1";
            $stmt = $db->prepare($sql);
            $stmt->execute(['cedula' => $cedula]);
            $user = $stmt->fetch();
            
            // Verificar usuario y contraseña
            if (!$user || !password_verify($password, $user['password_hash'])) {
                self::registerFailedAttempt();
                log_actividad('login_fallido', "Intento fallido con cédula: $cedula");
                
                return [
                    'success' => false,
                    'message' => 'Cédula o contraseña incorrectos.'
                ];
            }
            
            // Login exitoso
            self::clearLoginAttempts();
            self::login($user);
            
            // Actualizar último acceso
            $updateSql = "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->execute(['id' => $user['id']]);
            
            log_actividad('login_exitoso', "Login exitoso", $user['id']);
            
            return [
                'success' => true,
                'message' => 'Login exitoso',
                'user' => $user
            ];
            
        } catch (Exception $e) {
            error_log("Error en login: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al procesar el login. Intente nuevamente.'
            ];
        }
    }
    
    /**
     * Establecer sesión de usuario
     */
    private static function login($user) {
        Session::set('user_id', $user['id']);
        Session::set('user_cedula', $user['cedula']);
        Session::set('user_nombre', $user['nombre_completo']);
        Session::set('user_email', $user['email']);
        Session::set('user_rol', $user['rol']);
        Session::set('login_time', time());
        
        // Regenerar ID de sesión por seguridad
        session_regenerate_id(true);
    }
    
    /**
     * Cerrar sesión
     */
    public static function logout() {
        $user_id = Session::get('user_id');
        if ($user_id) {
            log_actividad('logout', "Cierre de sesión", $user_id);
        }
        
        Session::destroy();
        redirect(url('login.php'));
    }
    
    /**
     * Verificar intentos de login
     */
    private static function checkLoginAttempts() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $attempts_key = 'login_attempts_' . $ip;
        $time_key = 'login_attempt_time_' . $ip;
        
        $attempts = Session::get($attempts_key, 0);
        $last_attempt_time = Session::get($time_key, 0);
        
        // Si ha pasado el tiempo de bloqueo, reiniciar
        if (time() - $last_attempt_time > LOGIN_ATTEMPT_TIMEOUT) {
            self::clearLoginAttempts();
            return true;
        }
        
        // Verificar si excede el máximo
        return $attempts < MAX_LOGIN_ATTEMPTS;
    }
    
    /**
     * Registrar intento fallido
     */
    private static function registerFailedAttempt() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $attempts_key = 'login_attempts_' . $ip;
        $time_key = 'login_attempt_time_' . $ip;
        
        $attempts = Session::get($attempts_key, 0);
        Session::set($attempts_key, $attempts + 1);
        Session::set($time_key, time());
    }
    
    /**
     * Limpiar intentos de login
     */
    private static function clearLoginAttempts() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $attempts_key = 'login_attempts_' . $ip;
        $time_key = 'login_attempt_time_' . $ip;
        
        Session::delete($attempts_key);
        Session::delete($time_key);
    }
    
    /**
     * Middleware: Requerir autenticación
     */
    public static function requireAuth() {
        if (!Session::isLoggedIn()) {
            Session::flash('error', 'Debe iniciar sesión para acceder a esta página.');
            redirect(url('login.php'));
        }
    }
    
    /**
     * Middleware: Requerir rol específico
     */
    public static function requireRole($rol) {
        self::requireAuth();
        
        if (!Session::hasRole($rol)) {
            Session::flash('error', 'No tiene permisos para acceder a esta página.');
            
            // Redirigir al dashboard correcto según su rol actual
            $rolActual = Session::get('user_rol');
            redirect(self::getRedirectUrl($rolActual));
        }
    }
    
    /**
     * Middleware: Requerir administrador
     */
    public static function requireAdmin() {
        self::requireAuth();
        
        if (!Session::isAdmin()) {
            Session::flash('error', 'No tiene permisos para acceder a esta página.');
            $rol = Session::get('user_rol');
            redirect(self::getRedirectUrl($rol));
        }
    }
    
    /**
 * Obtener URL de redirección según rol
 * 
 * @param string $rol
 * @return string
 */
        public static function getRedirectUrl($rol) {
            switch ($rol) {
                case 'administrador':
                    return url('admin/dashboard.php');
                    
                case 'decanatura':
                case 'financiero':
                    return url('facturas/index.php');
                    
                case 'supervisor':
                    return url('supervisor/dashboard.php');
                    
                case 'profesor':
                    return url('profesor/dashboard.php');
                    
                default:
                    return url('index.php');
            }
        }
}