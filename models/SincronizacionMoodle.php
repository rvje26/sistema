<?php
/**
 * Modelo: Sincronización con Moodle
 * Sistema de Evaluación Docente
 */

class SincronizacionMoodle {
    
    private $db;
    private $moodleDb;
    private $logs = [];
    private $errores = [];
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->moodleDb = Database::getMoodleInstance();
    }
    
    /**
     * Ejecutar sincronización completa
     */
    public function sincronizarCompleta($usuario_id = null) {
        $inicio = microtime(true);
        
        $this->log("Iniciando sincronización completa con Moodle...");
        
        try {
            // 1. Sincronizar cursos
            $resultadoCursos = $this->sincronizarCursos();
            
            // 2. Sincronizar profesores de cada curso
            $resultadoProfesores = $this->sincronizarProfesores();
            
            // 3. Actualizar conteo de estudiantes
            $resultadoEstudiantes = $this->actualizarConteoEstudiantes();
            
            // Calcular duración
            $duracion = round(microtime(true) - $inicio, 2);
            
            // Registrar en logs
            $this->registrarLogSincronizacion(
                'completa',
                $resultadoCursos['procesados'] + $resultadoProfesores['procesados'],
                $resultadoCursos['nuevos'] + $resultadoProfesores['nuevos'],
                $resultadoCursos['actualizados'] + $resultadoProfesores['actualizados'],
                $duracion,
                $usuario_id
            );
            
            return [
                'success' => true,
                'cursos' => $resultadoCursos,
                'profesores' => $resultadoProfesores,
                'estudiantes' => $resultadoEstudiantes,
                'duracion' => $duracion,
                'logs' => $this->logs,
                'errores' => $this->errores
            ];
            
        } catch (Exception $e) {
            $this->error("Error crítico en sincronización: " . $e->getMessage());
            
            // Registrar error
            $this->registrarLogSincronizacion(
                'completa',
                0,
                0,
                0,
                round(microtime(true) - $inicio, 2),
                $usuario_id,
                $e->getMessage()
            );
            
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'logs' => $this->logs,
                'errores' => $this->errores
            ];
        }
    }
    
    /**
     * Sincronizar cursos desde Moodle
     */
    private function sincronizarCursos() {
        $this->log("Extrayendo cursos desde Moodle...");
        
        $procesados = 0;
        $nuevos = 0;
        $actualizados = 0;
        
        try {
            // Obtener cursos de Moodle (excluir el curso "Site")
            $sql = "SELECT 
                        id,
                        fullname,
                        shortname,
                        FROM_UNIXTIME(startdate) as fecha_inicio,
                        FROM_UNIXTIME(enddate) as fecha_fin,
                        visible
                    FROM " . MOODLE_DB_PREFIX . "course 
                    WHERE id > 1
                    AND visible = 1
                    ORDER BY id DESC";
            
            $stmt = $this->moodleDb->query($sql);
            $cursos = $stmt->fetchAll();
            
            $this->log("Cursos encontrados en Moodle: " . count($cursos));
            
            foreach ($cursos as $curso) {
                $procesados++;
                
                // Verificar si el curso ya existe
                $sqlCheck = "SELECT id FROM cursos WHERE moodle_course_id = :moodle_id";
                $stmtCheck = $this->db->prepare($sqlCheck);
                $stmtCheck->execute(['moodle_id' => $curso['id']]);
                $existe = $stmtCheck->fetch();
                
                // Determinar estado del curso
                $estado = 'activo';
                if ($curso['fecha_fin'] && strtotime($curso['fecha_fin']) < time()) {
                    $estado = 'finalizado';
                }
                
                if ($existe) {
                    // Actualizar curso existente
                    $sqlUpdate = "UPDATE cursos SET 
                                    nombre_curso = :nombre,
                                    codigo_curso = :codigo,
                                    fecha_inicio = :fecha_inicio,
                                    fecha_fin = :fecha_fin,
                                    estado_curso = :estado,
                                    fecha_sincronizacion = NOW()
                                  WHERE moodle_course_id = :moodle_id";
                    
                    $stmtUpdate = $this->db->prepare($sqlUpdate);
                    $stmtUpdate->execute([
                        'nombre' => $curso['fullname'],
                        'codigo' => $curso['shortname'],
                        'fecha_inicio' => $curso['fecha_inicio'],
                        'fecha_fin' => $curso['fecha_fin'],
                        'estado' => $estado,
                        'moodle_id' => $curso['id']
                    ]);
                    
                    $actualizados++;
                } else {
                    // Insertar nuevo curso
                    $sqlInsert = "INSERT INTO cursos 
                                    (moodle_course_id, nombre_curso, codigo_curso, 
                                     fecha_inicio, fecha_fin, estado_curso, fecha_sincronizacion) 
                                  VALUES 
                                    (:moodle_id, :nombre, :codigo, :fecha_inicio, 
                                     :fecha_fin, :estado, NOW())";
                    
                    $stmtInsert = $this->db->prepare($sqlInsert);
                    $stmtInsert->execute([
                        'moodle_id' => $curso['id'],
                        'nombre' => $curso['fullname'],
                        'codigo' => $curso['shortname'],
                        'fecha_inicio' => $curso['fecha_inicio'],
                        'fecha_fin' => $curso['fecha_fin'],
                        'estado' => $estado
                    ]);
                    
                    $nuevos++;
                }
            }
            
            $this->log("Cursos procesados: $procesados | Nuevos: $nuevos | Actualizados: $actualizados");
            
            return [
                'procesados' => $procesados,
                'nuevos' => $nuevos,
                'actualizados' => $actualizados
            ];
            
        } catch (Exception $e) {
            $this->error("Error al sincronizar cursos: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Sincronizar profesores de los cursos
     */
    private function sincronizarProfesores() {
        $this->log("Extrayendo profesores desde Moodle...");
        
        $procesados = 0;
        $nuevos = 0;
        $actualizados = 0;
        
        try {
            // Obtener todos los cursos de nuestro sistema
            $sqlCursos = "SELECT id, moodle_course_id FROM cursos";
            $stmtCursos = $this->db->query($sqlCursos);
            $cursos = $stmtCursos->fetchAll();
            
            foreach ($cursos as $curso) {
                // Obtener contexto del curso en Moodle
                $sqlContexto = "SELECT id FROM " . MOODLE_DB_PREFIX . "context 
                                WHERE contextlevel = 50 
                                AND instanceid = :course_id";
                $stmtContexto = $this->moodleDb->prepare($sqlContexto);
                $stmtContexto->execute(['course_id' => $curso['moodle_course_id']]);
                $contexto = $stmtContexto->fetch();
                
                if (!$contexto) {
                    continue;
                }
                
                // Obtener profesores del curso (roles 3 y 4: teacher y editingteacher)
                $sqlProfesores = "SELECT DISTINCT
                                    u.id as user_id,
                                    CONCAT(u.firstname, ' ', u.lastname) as nombre_completo,
                                    u.email,
                                    u.idnumber as cedula
                                  FROM " . MOODLE_DB_PREFIX . "role_assignments ra
                                  JOIN " . MOODLE_DB_PREFIX . "user u ON ra.userid = u.id
                                  WHERE ra.contextid = :context_id
                                  AND ra.roleid IN (:role_teacher, :role_editingteacher)
                                  AND u.deleted = 0
                                  AND u.suspended = 0
                                  ORDER BY ra.timemodified ASC
                                  LIMIT 10";
                
                $stmtProfesores = $this->moodleDb->prepare($sqlProfesores);
                $stmtProfesores->execute([
                    'context_id' => $contexto['id'],
                    'role_teacher' => MOODLE_TEACHER_ROLE_ID,
                    'role_editingteacher' => MOODLE_EDITINGTEACHER_ROLE_ID
                ]);
                $profesores = $stmtProfesores->fetchAll();
                
                // Desactivar profesores antiguos de este curso
                $sqlDesactivar = "UPDATE profesores_cursos 
                                  SET activo = 0 
                                  WHERE curso_id = :curso_id";
                $stmtDesactivar = $this->db->prepare($sqlDesactivar);
                $stmtDesactivar->execute(['curso_id' => $curso['id']]);
                
                // Insertar/actualizar profesores
                $orden = 1;
                foreach ($profesores as $profesor) {
                    $procesados++;
                    
                    // Si no tiene cédula, usar su email
                    $cedula = !empty($profesor['cedula']) ? $profesor['cedula'] : $profesor['email'];
                    
                    // Verificar si existe
                    $sqlCheck = "SELECT id FROM profesores_cursos 
                                 WHERE curso_id = :curso_id 
                                 AND moodle_user_id = :user_id";
                    $stmtCheck = $this->db->prepare($sqlCheck);
                    $stmtCheck->execute([
                        'curso_id' => $curso['id'],
                        'user_id' => $profesor['user_id']
                    ]);
                    $existe = $stmtCheck->fetch();
                    
                    if ($existe) {
                        // Actualizar
                        $sqlUpdate = "UPDATE profesores_cursos SET
                                        nombre_completo = :nombre,
                                        cedula = :cedula,
                                        email = :email,
                                        orden_profesor = :orden,
                                        activo = 1
                                      WHERE id = :id";
                        $stmtUpdate = $this->db->prepare($sqlUpdate);
                        $stmtUpdate->execute([
                            'nombre' => $profesor['nombre_completo'],
                            'cedula' => $cedula,
                            'email' => $profesor['email'],
                            'orden' => $orden,
                            'id' => $existe['id']
                        ]);
                        $actualizados++;
                    } else {
                        // Insertar
                        $sqlInsert = "INSERT INTO profesores_cursos 
                                        (curso_id, moodle_user_id, nombre_completo, 
                                         cedula, email, orden_profesor, activo)
                                      VALUES 
                                        (:curso_id, :user_id, :nombre, :cedula, 
                                         :email, :orden, 1)";
                        $stmtInsert = $this->db->prepare($sqlInsert);
                        $stmtInsert->execute([
                            'curso_id' => $curso['id'],
                            'user_id' => $profesor['user_id'],
                            'nombre' => $profesor['nombre_completo'],
                            'cedula' => $cedula,
                            'email' => $profesor['email'],
                            'orden' => $orden
                        ]);
                        $nuevos++;
                    }
                    
                    $orden++;
                }
            }
            
            $this->log("Profesores procesados: $procesados | Nuevos: $nuevos | Actualizados: $actualizados");
            
            return [
                'procesados' => $procesados,
                'nuevos' => $nuevos,
                'actualizados' => $actualizados
            ];
            
        } catch (Exception $e) {
            $this->error("Error al sincronizar profesores: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Actualizar conteo de estudiantes por curso
     */
    private function actualizarConteoEstudiantes() {
        $this->log("Actualizando conteo de estudiantes...");
        
        $actualizados = 0;
        
        try {
            // Obtener cursos
            $sqlCursos = "SELECT id, moodle_course_id FROM cursos";
            $stmtCursos = $this->db->query($sqlCursos);
            $cursos = $stmtCursos->fetchAll();
            
            foreach ($cursos as $curso) {
                // Obtener contexto
                $sqlContexto = "SELECT id FROM " . MOODLE_DB_PREFIX . "context 
                                WHERE contextlevel = 50 
                                AND instanceid = :course_id";
                $stmtContexto = $this->moodleDb->prepare($sqlContexto);
                $stmtContexto->execute(['course_id' => $curso['moodle_course_id']]);
                $contexto = $stmtContexto->fetch();
                
                if (!$contexto) {
                    continue;
                }
                
                // Contar estudiantes (rol 5)
                $sqlCount = "SELECT COUNT(DISTINCT ra.userid) as total
                             FROM " . MOODLE_DB_PREFIX . "role_assignments ra
                             JOIN " . MOODLE_DB_PREFIX . "user u ON ra.userid = u.id
                             WHERE ra.contextid = :context_id
                             AND ra.roleid = :role_student
                             AND u.deleted = 0
                             AND u.suspended = 0";
                
                $stmtCount = $this->moodleDb->prepare($sqlCount);
                $stmtCount->execute([
                    'context_id' => $contexto['id'],
                    'role_student' => MOODLE_STUDENT_ROLE_ID
                ]);
                $resultado = $stmtCount->fetch();
                
                // Actualizar en nuestra BD
                $sqlUpdate = "UPDATE cursos 
                              SET total_estudiantes = :total 
                              WHERE id = :id";
                $stmtUpdate = $this->db->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    'total' => $resultado['total'],
                    'id' => $curso['id']
                ]);
                
                $actualizados++;
            }
            
            $this->log("Conteo de estudiantes actualizado en $actualizados cursos");
            
            return ['actualizados' => $actualizados];
            
        } catch (Exception $e) {
            $this->error("Error al actualizar conteo de estudiantes: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Registrar log de sincronización
     */
    private function registrarLogSincronizacion($tipo, $procesados, $nuevos, $actualizados, $duracion, $usuario_id, $error = null) {
        try {
            $sql = "INSERT INTO logs_sincronizacion 
                    (tipo_sincronizacion, registros_procesados, registros_nuevos, 
                     registros_actualizados, errores, duracion_segundos, ejecutado_por)
                    VALUES 
                    (:tipo, :procesados, :nuevos, :actualizados, :errores, :duracion, :usuario_id)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'tipo' => $tipo,
                'procesados' => $procesados,
                'nuevos' => $nuevos,
                'actualizados' => $actualizados,
                'errores' => $error ? json_encode($this->errores) : null,
                'duracion' => $duracion,
                'usuario_id' => $usuario_id
            ]);
            
        } catch (Exception $e) {
            error_log("Error al registrar log de sincronización: " . $e->getMessage());
        }
    }
    
    /**
     * Agregar mensaje de log
     */
    private function log($mensaje) {
        $this->logs[] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'mensaje' => $mensaje
        ];
    }
    
    /**
     * Agregar error
     */
    private function error($mensaje) {
        $this->errores[] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'mensaje' => $mensaje
        ];
        $this->log("ERROR: " . $mensaje);
    }
    
    /**
     * Obtener historial de sincronizaciones
     */
    public function obtenerHistorial($limite = 50) {
        try {
            $sql = "SELECT 
                        ls.*,
                        u.nombre_completo as ejecutado_por_nombre
                    FROM logs_sincronizacion ls
                    LEFT JOIN usuarios u ON ls.ejecutado_por = u.id
                    ORDER BY ls.created_at DESC
                    LIMIT :limite";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Error al obtener historial: " . $e->getMessage());
            return [];
        }
    }
}