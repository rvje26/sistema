<?php
/**
 * AJAX: Buscar cursos de un profesor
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
    // Obtener parámetros
    $cedula = trim($_POST['cedula'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $fecha_inicio = trim($_POST['fecha_inicio'] ?? '');
    $fecha_fin = trim($_POST['fecha_fin'] ?? '');
    
    // Validar cédula (obligatorio)
    if (empty($cedula)) {
        throw new Exception('La cédula es obligatoria');
    }
    
    // Validar fechas (obligatorias)
    if (empty($fecha_inicio) || empty($fecha_fin)) {
        throw new Exception('El rango de fechas es obligatorio');
    }
    
    // Validar formato de fechas
    $fecha_inicio_obj = DateTime::createFromFormat('Y-m-d', $fecha_inicio);
    $fecha_fin_obj = DateTime::createFromFormat('Y-m-d', $fecha_fin);
    
    if (!$fecha_inicio_obj || !$fecha_fin_obj) {
        throw new Exception('Formato de fecha inválido');
    }
    
    if ($fecha_fin_obj < $fecha_inicio_obj) {
        throw new Exception('La fecha de fin no puede ser anterior a la fecha de inicio');
    }
    
    // Buscar cursos
    $factura = new Factura();
    $cursos = $factura->buscarCursosProfesor($cedula, $email, $fecha_inicio, $fecha_fin);
    
    // Preparar respuesta
    $response = [
        'success' => true,
        'total' => count($cursos),
        'cursos' => $cursos,
        'profesor' => null
    ];
    
    // Si se encontraron cursos, obtener datos del profesor
    if (count($cursos) > 0) {
        $response['profesor'] = [
            'nombre' => $cursos[0]['nombre_profesor'],
            'cedula' => $cursos[0]['cedula'],
            'email' => $cursos[0]['email']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}