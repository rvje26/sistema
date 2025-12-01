<?php
/**
 * AJAX: Buscar profesores por cédula o nombre
 */

define('SISTEMA_INICIADO', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/config.php';

// Iniciar sesión
Session::start();

// Verificar autenticación
if (!Session::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

// Solo responder a POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

try {
    $termino = trim($_POST['termino'] ?? '');
    
    if (empty($termino)) {
        throw new Exception('Debe ingresar un término de búsqueda');
    }
    
    $db = Database::getInstance();
    
    // Buscar en profesores_cursos (datos de Moodle) y usuarios
    $sql = "
        SELECT DISTINCT
            COALESCE(u.nombre_completo, pc.nombre_completo) as nombre_completo,
            COALESCE(u.cedula, pc.cedula) as cedula,
            COALESCE(u.email, pc.email) as email,
            u.telefono
        FROM profesores_cursos pc
        LEFT JOIN usuarios u ON pc.cedula = u.cedula OR pc.email = u.email
        WHERE pc.activo = 1
        AND (
            pc.cedula LIKE :termino1 OR
            pc.nombre_completo LIKE :termino2 OR
            pc.email LIKE :termino3 OR
            u.cedula LIKE :termino4 OR
            u.nombre_completo LIKE :termino5 OR
            u.email LIKE :termino6
        )
        LIMIT 10
    ";
    
    $stmt = $db->prepare($sql);
    $like_termino = '%' . $termino . '%';
    $stmt->execute([
        'termino1' => $like_termino,
        'termino2' => $like_termino,
        'termino3' => $like_termino,
        'termino4' => $like_termino,
        'termino5' => $like_termino,
        'termino6' => $like_termino
    ]);
    
    $profesores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'profesores' => $profesores,
        'total' => count($profesores)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}