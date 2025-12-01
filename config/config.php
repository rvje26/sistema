<?php
/**
 * Configuración General del Sistema
 * Sistema de Evaluación Docente
 */

// Prevenir acceso directo
if (!defined('SISTEMA_INICIADO')) {
    http_response_code(403);
    die('Acceso prohibido');
}

// =====================================================
// CONFIGURACIÓN: Zona Horaria
// =====================================================
date_default_timezone_set('America/Costa_Rica'); // CAMBIAR según tu país

// =====================================================
// CONFIGURACIÓN: Rutas del Sistema
// =====================================================
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'https://fundepos.ac.cr/web/sistema-evaluacion'); // CAMBIAR en producción
define('PUBLIC_URL', BASE_URL . '/public');
define('ASSETS_URL', PUBLIC_URL);

// =====================================================
// CONFIGURACIÓN: Directorios
// =====================================================
define('LOGS_DIR', BASE_PATH . '/logs');
define('UPLOADS_DIR', BASE_PATH . '/public/uploads');

// =====================================================
// CONFIGURACIÓN: Sesiones
// =====================================================
define('SESSION_NAME', 'EVAL_DOCENTE_SESSION');
define('SESSION_LIFETIME', 7200); // 2 horas en segundos
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SECURE', false); // Cambiar a TRUE en producción con HTTPS
define('SESSION_COOKIE_SAMESITE', 'Lax');

// =====================================================
// CONFIGURACIÓN: Seguridad
// =====================================================
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_TIMEOUT', 900); // 15 minutos en segundos
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hora

// =====================================================
// CONFIGURACIÓN: Paginación
// =====================================================
define('ITEMS_PER_PAGE', 25);
define('MAX_ITEMS_PER_PAGE', 100);

// =====================================================
// CONFIGURACIÓN: Evaluaciones
// =====================================================
define('MAX_EVALUACIONES_POR_IP', 1); // Por curso en 24 horas
define('TIEMPO_ENTRE_EVALUACIONES', 86400); // 24 horas en segundos

// =====================================================
// CONFIGURACIÓN: Archivos
// =====================================================
// Nota: MAX_FILE_SIZE se redefine abajo para facturas con el mismo valor
// define('MAX_FILE_SIZE', 5242880); // 5 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// =====================================================
// CONFIGURACIÓN: Email (para notificaciones)
// =====================================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu-email@gmail.com'); // CAMBIAR
define('SMTP_PASS', 'tu-password-app'); // CAMBIAR
define('SMTP_FROM_EMAIL', 'noreply@universidad.edu');
define('SMTP_FROM_NAME', 'Sistema de Evaluación Docente');

// =====================================================
// CONFIGURACIÓN: Moodle
// =====================================================
define('MOODLE_TEACHER_ROLE_ID', 3); // ID del rol de profesor en Moodle (verificar)
define('MOODLE_STUDENT_ROLE_ID', 5); // ID del rol de estudiante en Moodle (verificar)
define('MOODLE_EDITINGTEACHER_ROLE_ID', 4); // ID del rol de profesor editor (verificar)

// =====================================================
// MODO DEBUG (Desactivar en producción)
// =====================================================
define('DEBUG_MODE', true); // CAMBIAR a false en producción

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', LOGS_DIR . '/error.log');
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOGS_DIR . '/error.log');
}

// =====================================================
// FUNCIONES: Autoload de Clases
// =====================================================
spl_autoload_register(function ($class) {
    $directories = [
        BASE_PATH . '/core/',
        BASE_PATH . '/models/',
        BASE_PATH . '/controllers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// =====================================================
// FUNCIONES: Helpers Globales
// =====================================================

/**
 * Escapar HTML para prevenir XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redireccionar
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Obtener URL completa
 */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Obtener URL de assets
 */
function asset($path = '') {
    return ASSETS_URL . '/' . ltrim($path, '/');
}

/**
 * Registrar log de actividad
 */
function log_actividad($accion, $descripcion = null, $usuario_id = null) {
    try {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $sql = "INSERT INTO logs_actividad (usuario_id, accion, descripcion, ip_address) 
                VALUES (:usuario_id, :accion, :descripcion, :ip)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            'usuario_id' => $usuario_id,
            'accion' => $accion,
            'descripcion' => $descripcion,
            'ip' => $ip
        ]);
        
        return true;
    } catch (Exception $e) {
        error_log("Error al registrar log de actividad: " . $e->getMessage());
        return false;
    }
}

/**
 * Generar token CSRF
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    // Verificar expiración
    if (time() - $_SESSION['csrf_token_time'] > CSRF_TOKEN_LIFETIME) {
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_token_time']);
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Obtener configuración del sistema
 */
function get_config($clave, $default = null) {
    static $config_cache = [];
    
    if (isset($config_cache[$clave])) {
        return $config_cache[$clave];
    }
    
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT valor FROM configuracion_sistema WHERE clave = :clave");
        $stmt->execute(['clave' => $clave]);
        $result = $stmt->fetch();
        
        $valor = $result ? $result['valor'] : $default;
        $config_cache[$clave] = $valor;
        
        return $valor;
    } catch (Exception $e) {
        error_log("Error al obtener configuración: " . $e->getMessage());
        return $default;
    }
}

/**
 * Formatear fecha
 */
function format_date($date, $format = 'd/m/Y') {
    if (empty($date)) return '-';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Formatear fecha y hora
 */
function format_datetime($datetime, $format = 'd/m/Y H:i') {
    if (empty($datetime)) return '-';
    $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
    return date($format, $timestamp);
}

// ============================================
// CONFIGURACIONES DEL MÓDULO DE FACTURAS
// ============================================

// Rutas de archivos
define('FACTURAS_UPLOAD_PATH', BASE_PATH . '/public/uploads/facturas/');
define('COMPROBANTES_UPLOAD_PATH', BASE_PATH . '/public/uploads/comprobantes/');
define('FACTURAS_UPLOAD_URL', BASE_URL . '/public/uploads/facturas/');
define('COMPROBANTES_UPLOAD_URL', BASE_URL . '/public/uploads/comprobantes/');

// Configuración de archivos para facturas (no redefinir si ya existe)
if (!defined('MAX_FILE_SIZE_FACTURAS')) {
    define('MAX_FILE_SIZE_FACTURAS', 5242880); // 5MB
}
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png']);

// Estados de facturas
define('ESTADO_RECIBIDA', 'recibida');
define('ESTADO_EN_REVISION', 'en_revision');
define('ESTADO_AUTORIZADA', 'autorizada');
define('ESTADO_ENVIADA_COBROS', 'enviada_cobros');
define('ESTADO_PENDIENTE_PAGO', 'pendiente_pago');
define('ESTADO_ATRASADA', 'atrasada');
define('ESTADO_PAGADA', 'pagada');
define('ESTADO_ANULADA', 'anulada');

// Crear directorios si no existen
if (!file_exists(FACTURAS_UPLOAD_PATH)) {
    mkdir(FACTURAS_UPLOAD_PATH, 0755, true);
}
if (!file_exists(COMPROBANTES_UPLOAD_PATH)) {
    mkdir(COMPROBANTES_UPLOAD_PATH, 0755, true);
}

/**
 * Función helper para obtener configuraciones del sistema (específica para facturas)
 * Compatible con la función get_config() existente
 */
if (!function_exists('obtenerConfig')) {
    function obtenerConfig($clave, $default = null) {
        // Usar la función existente get_config()
        return get_config($clave, $default);
    }
}

/**
 * Función helper para logging (específica para facturas)
 * Compatible con log_actividad() existente pero con parámetros adicionales
 */
if (!function_exists('registrarLog')) {
    function registrarLog($usuario_id, $accion, $descripcion, $tabla_afectada = null, $registro_id = null) {
        try {
            $db = Database::getInstance();
            $ip = $_SERVER['REMOTE_ADDR'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'unknown';
            
            $sql = "INSERT INTO logs_actividad 
                    (usuario_id, accion, descripcion, tabla_afectada, registro_id, ip_address, created_at)
                    VALUES (:usuario_id, :accion, :descripcion, :tabla_afectada, :registro_id, :ip, NOW())";
            
            $stmt = $db->prepare($sql);
            return $stmt->execute([
                'usuario_id' => $usuario_id,
                'accion' => $accion,
                'descripcion' => $descripcion,
                'tabla_afectada' => $tabla_afectada,
                'registro_id' => $registro_id,
                'ip' => $ip
            ]);
        } catch (Exception $e) {
            error_log("Error al registrar log: " . $e->getMessage());
            return false;
        }
    }
}