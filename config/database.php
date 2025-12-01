<?php
/**
 * Configuración de Conexiones a Base de Datos
 * Sistema de Evaluación Docente
 */

// Prevenir acceso directo
if (!defined('SISTEMA_INICIADO')) {
    http_response_code(403);
    die('Acceso prohibido');
}

// =====================================================
// CONFIGURACIÓN: Base de Datos del Sistema
// =====================================================
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3308');
define('DB_NAME', 'fundepos_evaluacion_docente');
define('DB_USER', 'evadoc');
define('DB_PASS', 'Qwe..rty.159753*.');
define('DB_CHARSET', 'utf8mb4');

// =====================================================
// CONFIGURACIÓN: Base de Datos de Moodle (Solo Lectura)
// =====================================================
define('MOODLE_DB_HOST', 'mysql.s1005.sureserver.com');
define('MOODLE_DB_PORT', '3308');
define('MOODLE_DB_NAME', 'fundepos_moodlefundepos06102025');
define('MOODLE_DB_USER', 'Moodfundepos');
define('MOODLE_DB_PASS', 'Jil..gueros2693*.');
define('MOODLE_DB_CHARSET', 'utf8mb4');
define('MOODLE_DB_PREFIX', 'mdl_');

// =====================================================
// CLASE: Conexión a Base de Datos
// =====================================================
class Database {
    private static $instance = null;
    private static $moodleInstance = null;
    private $connection;
    
    /**
     * Constructor privado (patrón Singleton)
     */
    private function __construct($isMoodle = false) {
        try {
            if ($isMoodle) {
                // Conexión a Moodle
                $dsn = "mysql:host=" . MOODLE_DB_HOST . 
                       ";port=" . MOODLE_DB_PORT . 
                       ";dbname=" . MOODLE_DB_NAME . 
                       ";charset=" . MOODLE_DB_CHARSET;
                
                $this->connection = new PDO($dsn, MOODLE_DB_USER, MOODLE_DB_PASS);
                
            } else {
                // Conexión al sistema
                $dsn = "mysql:host=" . DB_HOST . 
                       ";port=" . DB_PORT . 
                       ";dbname=" . DB_NAME . 
                       ";charset=" . DB_CHARSET;
                
                $this->connection = new PDO($dsn, DB_USER, DB_PASS);
            }
            
            // Configurar PDO
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
            // Para MySQL 8.0+ con autenticación nativa
            if (!$isMoodle) {
                $this->connection->exec("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");
            }
            
        } catch (PDOException $e) {
            // Log detallado del error
            $errorMsg = "Error de conexión a base de datos: " . $e->getMessage();
            error_log($errorMsg);
            
            // Mensaje más informativo en modo debug
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                die("<div style='background: #fee; border: 2px solid #c00; padding: 20px; margin: 20px; font-family: monospace;'>
                    <h3 style='color: #c00;'>Error de Conexión a Base de Datos</h3>
                    <p><strong>Tipo:</strong> " . ($isMoodle ? 'Moodle' : 'Sistema') . "</p>
                    <p><strong>Mensaje:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
                    <p><strong>DSN:</strong> " . htmlspecialchars($dsn ?? 'N/A') . "</p>
                    <h4>Soluciones posibles:</h4>
                    <ul>
                        <li>Verificar que el servidor MySQL esté corriendo</li>
                        <li>Verificar las credenciales en config/database.php</li>
                        <li>Verificar que el puerto sea correcto (normalmente 3306 o 3308)</li>
                        <li>Verificar permisos del usuario en MySQL</li>
                        <li>Verificar que la base de datos exista</li>
                    </ul>
                    </div>");
            } else {
                die("Error al conectar con la base de datos. Por favor contacte al administrador.");
            }
        }
    }
    
    /**
     * Obtener instancia de conexión al sistema
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self(false);
        }
        return self::$instance->connection;
    }
    
    /**
     * Obtener instancia de conexión a Moodle
     */
    public static function getMoodleInstance() {
        if (self::$moodleInstance === null) {
            self::$moodleInstance = new self(true);
        }
        return self::$moodleInstance->connection;
    }
    
    /**
     * Prevenir clonación
     */
    private function __clone() {}
    
    /**
     * Prevenir deserialización
     */
    public function __wakeup() {
        throw new Exception("No se puede deserializar un singleton.");
    }
}