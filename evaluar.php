<?php
/**
 * Formulario Público de Evaluación Docente
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once 'config/config.php';
require_once 'config/database.php';

// Obtener ID del curso desde URL (ahora es moodle_course_id)
$curso_id = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : 0;

if (!$curso_id) {
    die('Error: Debe especificar un curso válido.');
}

// Verificar que el curso existe y está activo (buscar por moodle_course_id)
$db = Database::getInstance();

$sqlCurso = "SELECT 
                c.*,
                pc.id as profesor_id,
                pc.nombre_completo as profesor_nombre
             FROM cursos c
             INNER JOIN profesores_cursos pc ON c.id = pc.curso_id 
             WHERE c.moodle_course_id = :moodle_id 
             AND c.estado_curso = 'activo'
             AND pc.activo = 1
             AND pc.orden_profesor = 1
             LIMIT 1";

$stmtCurso = $db->prepare($sqlCurso);
$stmtCurso->execute(['moodle_id' => $curso_id]);
$curso = $stmtCurso->fetch();

if (!$curso) {
    die('Error: El curso especificado no existe o no está disponible para evaluación.');
}

// Usar ID interno para operaciones de base de datos
$curso_id_interno = $curso['id'];

// Verificar si ya evaluó desde esta IP (límite 1 por día)
$ip = $_SERVER['REMOTE_ADDR'];
$sqlCheck = "SELECT COUNT(*) as total 
             FROM evaluaciones 
             WHERE curso_id = :curso_id_interno 
             AND ip_address = :ip
             AND fecha_evaluacion > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stmtCheck = $db->prepare($sqlCheck);
$stmtCheck->execute(['curso_id_interno' => $curso_id_interno, 'ip' => $ip]);
$yaEvaluo = $stmtCheck->fetch()['total'] > 0;

// Obtener preguntas activas
$sqlPreguntas = "SELECT * FROM preguntas_evaluacion 
                 WHERE activa = 1 
                 ORDER BY orden ASC";
$stmtPreguntas = $db->query($sqlPreguntas);
$preguntas = $stmtPreguntas->fetchAll();

// Agrupar preguntas por categoría
$preguntasPorCategoria = [];
foreach ($preguntas as $pregunta) {
    $preguntasPorCategoria[$pregunta['categoria']][] = $pregunta;
}

$mensaje = '';
$mensajeTipo = '';

// Procesar envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$yaEvaluo) {
    
    try {
        $db->beginTransaction();
        
        // Obtener datos del formulario
        $comentario_positivo = trim($_POST['comentario_positivo'] ?? '');
        $comentario_negativo = trim($_POST['comentario_negativo'] ?? '');
        $comentario_general = trim($_POST['comentario_general'] ?? '');
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Insertar evaluación
        $sqlInsertEval = "INSERT INTO evaluaciones 
                          (curso_id, profesor_id, ip_address, user_agent, 
                           comentario_positivo, comentario_negativo, comentario_general)
                          VALUES 
                          (:curso_id_interno, :profesor_id, :ip, :user_agent, 
                           :positivo, :negativo, :general)";
        
        $stmtInsertEval = $db->prepare($sqlInsertEval);
        $stmtInsertEval->execute([
            'curso_id_interno' => $curso_id_interno,
            'profesor_id' => $curso['profesor_id'],
            'ip' => $ip,
            'user_agent' => $user_agent,
            'positivo' => $comentario_positivo,
            'negativo' => $comentario_negativo,
            'general' => $comentario_general
        ]);
        
        $evaluacion_id = $db->lastInsertId();
        
        // Insertar respuestas
        foreach ($preguntas as $pregunta) {
            $pregunta_id = $pregunta['id'];
            
            if ($pregunta['tipo_pregunta'] === 'escala_likert') {
                $respuesta = isset($_POST['pregunta_' . $pregunta_id]) ? (int)$_POST['pregunta_' . $pregunta_id] : null;
                
                if ($pregunta['obligatoria'] && !$respuesta) {
                    throw new Exception("Debe responder todas las preguntas obligatorias.");
                }
                
                if ($respuesta) {
                    $sqlInsertResp = "INSERT INTO respuestas_evaluacion 
                                      (evaluacion_id, pregunta_id, respuesta_numerica)
                                      VALUES (:eval_id, :pregunta_id, :respuesta)";
                    $stmtInsertResp = $db->prepare($sqlInsertResp);
                    $stmtInsertResp->execute([
                        'eval_id' => $evaluacion_id,
                        'pregunta_id' => $pregunta_id,
                        'respuesta' => $respuesta
                    ]);
                }
            }
        }
        
        // Actualizar estadísticas del curso (VERSIÓN CORREGIDA)
        $sqlUpdateCurso = "UPDATE cursos SET 
                            total_evaluaciones = (SELECT COUNT(*) FROM evaluaciones WHERE curso_id = ?),
                            promedio_calificacion = (
                                SELECT AVG(r.respuesta_numerica) 
                                FROM respuestas_evaluacion r
                                INNER JOIN evaluaciones e ON r.evaluacion_id = e.id
                                WHERE e.curso_id = ?
                            ),
                            tiene_evaluacion = CASE 
                                WHEN (SELECT COUNT(*) FROM evaluaciones WHERE curso_id = ?) > 0 
                                THEN 1 ELSE 0 
                            END
                           WHERE id = ?";
        $stmtUpdateCurso = $db->prepare($sqlUpdateCurso);
        $stmtUpdateCurso->execute([$curso_id_interno, $curso_id_interno, $curso_id_interno, $curso_id_interno]);
        
        $db->commit();
        
        $mensaje = '¡Gracias por tu evaluación! Tu opinión es muy valiosa para mejorar la calidad educativa.';
        $mensajeTipo = 'success';
        $yaEvaluo = true;
        
    } catch (Exception $e) {
        $db->rollBack();
        $mensaje = 'Error al enviar la evaluación: ' . $e->getMessage();
        $mensajeTipo = 'danger';
        error_log("Error en evaluación: " . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluación Docente - <?php echo e($curso['nombre_curso']); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .evaluation-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        
        .header-card {
            background: white;
            text-align: center;
            padding: 30px;
        }
        
        .header-card h1 {
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .course-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .question-card {
            background: white;
        }
        
        .question-category {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 15px;
            border-radius: 10px 10px 0 0;
            margin-bottom: 0;
        }
        
        .question-item {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .question-item:last-child {
            border-bottom: none;
        }
        
        .question-text {
            font-weight: 500;
            margin-bottom: 15px;
            color: #333;
        }
        
        .likert-scale {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        
        .likert-option {
            flex: 1;
            text-align: center;
        }
        
        .likert-option input[type="radio"] {
            display: none;
        }
        
        .likert-option label {
            display: block;
            padding: 15px 10px;
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .likert-option input[type="radio"]:checked + label {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border-color: var(--primary-color);
            transform: scale(1.05);
        }
        
        .likert-option label:hover {
            border-color: var(--primary-color);
            transform: scale(1.02);
        }
        
        .likert-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 12px;
            color: #6c757d;
        }
        
        .comments-section {
            background: white;
            padding: 30px;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .form-control {
            border-radius: 8px;
            border: 2px solid #dee2e6;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            padding: 15px 50px;
            font-size: 18px;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        
        .instructions {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .thank-you-message {
            text-align: center;
            padding: 50px;
        }
        
        .thank-you-message i {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .likert-scale {
                flex-direction: column;
            }
            
            .likert-labels {
                display: none;
            }
            
            .likert-option label {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="evaluation-container">
        <!-- Header -->
        <div class="card header-card">
            <i class="fas fa-graduation-cap fa-4x" style="color: var(--primary-color);"></i>
            <h1>Evaluación de Desempeño Docente</h1>
            <p class="text-muted mb-0"><?php echo e(get_config('nombre_institucion', 'Universidad Nacional')); ?></p>
            
            <div class="course-info">
                <h5><i class="fas fa-book"></i> <?php echo e($curso['nombre_curso']); ?></h5>
                <p class="mb-1"><strong>Código:</strong> <?php echo e($curso['codigo_curso']); ?></p>
                <p class="mb-0"><strong>Profesor:</strong> <?php echo e($curso['profesor_nombre']); ?></p>
            </div>
        </div>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $mensajeTipo; ?> alert-dismissible fade show" role="alert">
                <?php if ($mensajeTipo === 'success'): ?>
                    <i class="fas fa-check-circle"></i>
                <?php else: ?>
                    <i class="fas fa-exclamation-triangle"></i>
                <?php endif; ?>
                <?php echo e($mensaje); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($yaEvaluo): ?>
            <!-- Mensaje de agradecimiento -->
            <div class="card">
                <div class="thank-you-message">
                    <i class="fas fa-check-circle"></i>
                    <h2>¡Gracias por tu evaluación!</h2>
                    <p class="lead">Tu opinión es muy valiosa para mejorar la calidad educativa.</p>
                    <p class="text-muted">Ya has evaluado este curso en las últimas 24 horas.</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Formulario de evaluación -->
            <form method="POST" id="formEvaluacion">
                
                <!-- Instrucciones -->
                <div class="card">
                    <div class="card-body">
                        <div class="instructions">
                            <h6><i class="fas fa-info-circle"></i> Instrucciones</h6>
                            <ul class="mb-0">
                                <li>Tu evaluación es <strong>completamente anónima</strong></li>
                                <li>Por favor, responde con honestidad y objetividad</li>
                                <li>Todas las preguntas con asterisco (*) son obligatorias</li>
                                <li>Utiliza la escala de 1 a 5, donde 1 es "Muy Malo" y 5 es "Excelente"</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Preguntas por categoría -->
                <?php foreach ($preguntasPorCategoria as $categoria => $preguntasCategoria): ?>
                    <div class="card question-card">
                        <h5 class="question-category">
                            <i class="fas fa-clipboard-list"></i> <?php echo e($categoria); ?>
                        </h5>
                        <div class="card-body p-0">
                            <?php foreach ($preguntasCategoria as $pregunta): ?>
                                <div class="question-item">
                                    <div class="question-text">
                                        <?php echo e($pregunta['pregunta']); ?>
                                        <?php if ($pregunta['obligatoria']): ?>
                                            <span class="text-danger">*</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($pregunta['tipo_pregunta'] === 'escala_likert'): ?>
                                        <div class="likert-scale">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <div class="likert-option">
                                                    <input type="radio" 
                                                           id="pregunta_<?php echo $pregunta['id']; ?>_<?php echo $i; ?>" 
                                                           name="pregunta_<?php echo $pregunta['id']; ?>" 
                                                           value="<?php echo $i; ?>"
                                                           <?php echo $pregunta['obligatoria'] ? 'required' : ''; ?>>
                                                    <label for="pregunta_<?php echo $pregunta['id']; ?>_<?php echo $i; ?>">
                                                        <?php echo $i; ?>
                                                    </label>
                                                </div>
                                            <?php endfor; ?>
                                        </div>
                                        <div class="likert-labels">
                                            <span>Muy Malo</span>
                                            <span>Malo</span>
                                            <span>Regular</span>
                                            <span>Bueno</span>
                                            <span>Excelente</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Comentarios -->
                <div class="card">
                    <div class="comments-section">
                        <h5 class="mb-4">
                            <i class="fas fa-comments"></i> Comentarios Adicionales
                        </h5>
                        
                        <div class="mb-4">
                            <label for="comentario_positivo" class="form-label">
                                <i class="fas fa-thumbs-up text-success"></i> 
                                ¿Qué aspectos valoras positivamente del profesor?
                            </label>
                            <textarea class="form-control" 
                                      id="comentario_positivo" 
                                      name="comentario_positivo" 
                                      rows="3" 
                                      maxlength="500"
                                      placeholder="Ejemplo: Su metodología es clara, está siempre dispuesto a ayudar..."></textarea>
                            <small class="text-muted">Máximo 500 caracteres</small>
                        </div>
                        
                        <div class="mb-4">
                            <label for="comentario_negativo" class="form-label">
                                <i class="fas fa-thumbs-down text-danger"></i> 
                                ¿Qué aspectos podrían mejorarse?
                            </label>
                            <textarea class="form-control" 
                                      id="comentario_negativo" 
                                      name="comentario_negativo" 
                                      rows="3" 
                                      maxlength="500"
                                      placeholder="Ejemplo: Podría utilizar más ejemplos prácticos..."></textarea>
                            <small class="text-muted">Máximo 500 caracteres</small>
                        </div>
                        
                        <div class="mb-4">
                            <label for="comentario_general" class="form-label">
                                <i class="fas fa-comment text-info"></i> 
                                Comentarios generales (opcional)
                            </label>
                            <textarea class="form-control" 
                                      id="comentario_general" 
                                      name="comentario_general" 
                                      rows="4" 
                                      maxlength="1000"
                                      placeholder="Cualquier otro comentario que desees agregar..."></textarea>
                            <small class="text-muted">Máximo 1000 caracteres</small>
                        </div>
                        
                        <div class="text-center mt-4">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-paper-plane"></i> Enviar Evaluación
                            </button>
                        </div>
                        
                        <p class="text-center text-muted mt-3 mb-0">
                            <small>
                                <i class="fas fa-lock"></i> 
                                Tu evaluación es completamente anónima y confidencial
                            </small>
                        </p>
                    </div>
                </div>
            </form>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="text-center text-white mt-4">
            <p class="mb-0">
                <small>
                    &copy; <?php echo date('Y'); ?> 
                    <?php echo e(get_config('nombre_institucion', 'Universidad Nacional')); ?>
                </small>
            </p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Validar formulario antes de enviar
        document.getElementById('formEvaluacion')?.addEventListener('submit', function(e) {
            const form = this;
            let todasRespondidas = true;
            
            // Verificar que todas las preguntas obligatorias estén respondidas
            const preguntasObligatorias = form.querySelectorAll('input[required]');
            const gruposRespondidos = new Set();
            
            preguntasObligatorias.forEach(input => {
                if (input.checked) {
                    gruposRespondidos.add(input.name);
                }
            });
            
            // Contar grupos únicos de preguntas obligatorias
            const gruposObligatorios = new Set();
            preguntasObligatorias.forEach(input => {
                gruposObligatorios.add(input.name);
            });
            
            if (gruposRespondidos.size !== gruposObligatorios.size) {
                e.preventDefault();
                alert('Por favor, responde todas las preguntas obligatorias marcadas con (*)');
                return false;
            }
            
            // Confirmar envío
            if (!confirm('¿Estás seguro de enviar tu evaluación? No podrás modificarla después.')) {
                e.preventDefault();
                return false;
            }
            
            // Deshabilitar botón para evitar doble envío
            const btnSubmit = form.querySelector('.btn-submit');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
        });
        
        // Contador de caracteres para textareas
        document.querySelectorAll('textarea[maxlength]').forEach(textarea => {
            const maxLength = textarea.getAttribute('maxlength');
            const small = textarea.nextElementSibling;
            
            textarea.addEventListener('input', function() {
                const remaining = maxLength - this.value.length;
                small.textContent = `${remaining} caracteres restantes de ${maxLength}`;
            });
        });
    </script>
</body>
</html>