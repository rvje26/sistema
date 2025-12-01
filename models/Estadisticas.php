<?php
/**
 * Modelo: Estadísticas
 * Sistema de Evaluación Docente
 */

class Estadisticas {
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtener KPIs generales del dashboard
     */
    public function obtenerKPIs($filtros = []) {
        try {
            $where = $this->construirWhere($filtros);
            
            // Total de cursos
            $sqlTotal = "SELECT COUNT(DISTINCT c.id) as total FROM cursos c
                        LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                        WHERE 1=1 $where";
            $stmtTotal = $this->db->query($sqlTotal);
            $totalCursos = $stmtTotal->fetch()['total'];
            
            // Cursos evaluados
            $sqlEvaluados = "SELECT COUNT(DISTINCT c.id) as total FROM cursos c
                            LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                            WHERE 1=1 $where AND c.tiene_evaluacion = 1";
            $stmtEvaluados = $this->db->query($sqlEvaluados);
            $cursosEvaluados = $stmtEvaluados->fetch()['total'];
            
            // Cursos sin evaluar
            $cursosSinEvaluar = $totalCursos - $cursosEvaluados;
            
            // Promedio general
            $sqlPromedio = "SELECT AVG(c.promedio_calificacion) as promedio 
                           FROM cursos c
                           LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                           WHERE 1=1 $where AND c.promedio_calificacion IS NOT NULL";
            $stmtPromedio = $this->db->query($sqlPromedio);
            $promedioGeneral = $stmtPromedio->fetch()['promedio'];
            
            // Total de evaluaciones
            $sqlTotalEval = "SELECT SUM(c.total_evaluaciones) as total FROM cursos c
                            LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                            WHERE 1=1 $where";
            $stmtTotalEval = $this->db->query($sqlTotalEval);
            $totalEvaluaciones = $stmtTotalEval->fetch()['total'];
            
            return [
                'total_cursos' => $totalCursos,
                'cursos_evaluados' => $cursosEvaluados,
                'cursos_sin_evaluar' => $cursosSinEvaluar,
                'porcentaje_evaluados' => $totalCursos > 0 ? round(($cursosEvaluados / $totalCursos) * 100, 1) : 0,
                'promedio_general' => $promedioGeneral ? round($promedioGeneral, 2) : 0,
                'total_evaluaciones' => $totalEvaluaciones ? $totalEvaluaciones : 0
            ];
            
        } catch (Exception $e) {
            error_log("Error al obtener KPIs: " . $e->getMessage());
            return [
                'total_cursos' => 0,
                'cursos_evaluados' => 0,
                'cursos_sin_evaluar' => 0,
                'porcentaje_evaluados' => 0,
                'promedio_general' => 0,
                'total_evaluaciones' => 0
            ];
        }
    }
    
    /**
     * Obtener lista de cursos con sus estadísticas
     */
    public function obtenerCursos($filtros = [], $inicio = 0, $limite = 25) {
        try {
            $where = $this->construirWhere($filtros);
            
            $sql = "SELECT 
                        c.id,
                        c.moodle_course_id,
                        c.codigo_curso,
                        c.nombre_curso,
                        c.fecha_inicio,
                        c.fecha_fin,
                        c.total_estudiantes,
                        c.total_evaluaciones,
                        c.promedio_calificacion,
                        c.tiene_evaluacion,
                        c.estado_curso,
                        GROUP_CONCAT(
                            CONCAT(pc.nombre_completo, ' (', pc.cedula, ')')
                            ORDER BY pc.orden_profesor
                            SEPARATOR ' | '
                        ) as profesores,
                        (SELECT COUNT(*) FROM evaluaciones e WHERE e.curso_id = c.id AND e.comentario_positivo IS NOT NULL AND e.comentario_positivo != '') as total_comentarios_positivos,
                        (SELECT COUNT(*) FROM evaluaciones e WHERE e.curso_id = c.id AND e.comentario_negativo IS NOT NULL AND e.comentario_negativo != '') as total_comentarios_negativos
                    FROM cursos c
                    LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                    WHERE 1=1 $where
                    GROUP BY c.id
                    ORDER BY c.id DESC
                    LIMIT :inicio, :limite";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':inicio', $inicio, PDO::PARAM_INT);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Error al obtener cursos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener total de cursos (para paginación)
     */
    public function contarCursos($filtros = []) {
        try {
            $where = $this->construirWhere($filtros);
            
            $sql = "SELECT COUNT(DISTINCT c.id) as total 
                    FROM cursos c
                    LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                    WHERE 1=1 $where";
            $stmt = $this->db->query($sql);
            return $stmt->fetch()['total'];
            
        } catch (Exception $e) {
            error_log("Error al contar cursos: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Construir cláusula WHERE según filtros
     */
    private function construirWhere($filtros) {
        $conditions = [];
        
        if (!empty($filtros['profesor'])) {
            $profesor = $this->db->quote('%' . $filtros['profesor'] . '%');
            $conditions[] = "pc.nombre_completo LIKE {$profesor}";
        }
        
        if (!empty($filtros['codigo_curso'])) {
            $codigo = $this->db->quote('%' . $filtros['codigo_curso'] . '%');
            $conditions[] = "c.codigo_curso LIKE {$codigo}";
        }
        
        // Filtro de fechas: Mostrar solo cursos que empiecen Y terminen dentro del rango
        if (!empty($filtros['fecha_inicio']) && !empty($filtros['fecha_fin'])) {
            $fecha_inicio = $this->db->quote($filtros['fecha_inicio']);
            $fecha_fin = $this->db->quote($filtros['fecha_fin']);
            $conditions[] = "c.fecha_inicio >= {$fecha_inicio}";
            $conditions[] = "c.fecha_fin <= {$fecha_fin}";
        } elseif (!empty($filtros['fecha_inicio'])) {
            $fecha = $this->db->quote($filtros['fecha_inicio']);
            $conditions[] = "c.fecha_inicio >= {$fecha}";
        } elseif (!empty($filtros['fecha_fin'])) {
            $fecha = $this->db->quote($filtros['fecha_fin']);
            $conditions[] = "c.fecha_fin <= {$fecha}";
        }
        
        if (isset($filtros['estado']) && $filtros['estado'] !== '') {
            $estado = $this->db->quote($filtros['estado']);
            $conditions[] = "c.estado_curso = {$estado}";
        }
        
        if (isset($filtros['tiene_evaluacion']) && $filtros['tiene_evaluacion'] !== '') {
            $tiene = (int)$filtros['tiene_evaluacion'];
            $conditions[] = "c.tiene_evaluacion = {$tiene}";
        }
        
        $where = '';
        if (!empty($conditions)) {
            $where = 'AND ' . implode(' AND ', $conditions);
        }
        
        return $where;
    }
    
    /**
     * Obtener datos para gráficos
     */
    public function obtenerDatosGraficos() {
        try {
            // Cursos más evaluados (top 10)
            $sqlTop = "SELECT 
                          c.codigo_curso,
                          c.nombre_curso,
                          c.total_evaluaciones
                       FROM cursos c
                       WHERE c.total_evaluaciones > 0
                       ORDER BY c.total_evaluaciones DESC
                       LIMIT 10";
            $stmtTop = $this->db->query($sqlTop);
            $topCursos = $stmtTop->fetchAll();
            
            // Evolución de evaluaciones (últimos 6 meses)
            $sqlEvolucion = "SELECT 
                               DATE_FORMAT(e.fecha_evaluacion, '%Y-%m') as mes,
                               COUNT(*) as total
                             FROM evaluaciones e
                             WHERE e.fecha_evaluacion >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                             GROUP BY mes
                             ORDER BY mes ASC";
            $stmtEvolucion = $this->db->query($sqlEvolucion);
            $evolucion = $stmtEvolucion->fetchAll();
            
            return [
                'top_cursos' => $topCursos,
                'evolucion' => $evolucion
            ];
            
        } catch (Exception $e) {
            error_log("Error al obtener datos de gráficos: " . $e->getMessage());
            return [
                'top_cursos' => [],
                'evolucion' => []
            ];
        }
    }
    
    /**
     * Obtener cursos de un profesor específico (para dashboard de profesor)
     */
    public function obtenerCursosProfesor($cedula, $filtros = []) {
        try {
            $where = $this->construirWhere($filtros);
            
            $sql = "SELECT 
                        c.id,
                        c.moodle_course_id,
                        c.codigo_curso,
                        c.nombre_curso,
                        c.fecha_inicio,
                        c.fecha_fin,
                        c.total_estudiantes,
                        c.total_evaluaciones,
                        c.promedio_calificacion,
                        c.tiene_evaluacion,
                        c.estado_curso
                    FROM cursos c
                    INNER JOIN profesores_cursos pc ON c.id = pc.curso_id
                    WHERE pc.cedula = :cedula
                    AND pc.activo = 1
                    $where
                    ORDER BY c.fecha_inicio DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['cedula' => $cedula]);
            
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            error_log("Error al obtener cursos de profesor: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener curso por moodle_course_id
     */
    public function obtenerCursoPorMoodleId($moodle_course_id) {
        $sql = "SELECT 
                    c.*,
                    GROUP_CONCAT(
                        CONCAT(pc.nombre_completo, ' (', pc.cedula, ')')
                        ORDER BY pc.orden_profesor
                        SEPARATOR ' | '
                    ) as profesores
                 FROM cursos c
                 LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                 WHERE c.moodle_course_id = :moodle_id
                 GROUP BY c.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['moodle_id' => $moodle_course_id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener KPIs mejorados con rangos de completitud
     */
    public function obtenerKPIsMejorados($filtros = []) {
        $where = $this->construirWhere($filtros);
        
        // KPIs básicos
        $sqlBasicos = "SELECT 
                        COUNT(DISTINCT c.id) as total_cursos,
                        COUNT(DISTINCT CASE WHEN c.tiene_evaluacion = 1 THEN c.id END) as cursos_evaluados,
                        COUNT(DISTINCT CASE WHEN c.tiene_evaluacion = 0 THEN c.id END) as cursos_sin_evaluar,
                        COALESCE(AVG(c.promedio_calificacion), 0) as promedio_general,
                        COALESCE(SUM(c.total_evaluaciones), 0) as total_evaluaciones
                       FROM cursos c
                       LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                       WHERE 1=1 $where";
        
        $stmtBasicos = $this->db->query($sqlBasicos);
        $kpis = $stmtBasicos->fetch();
        
        // Asegurar valores numéricos
        $kpis['total_cursos'] = (int)$kpis['total_cursos'];
        $kpis['cursos_evaluados'] = (int)$kpis['cursos_evaluados'];
        $kpis['cursos_sin_evaluar'] = (int)$kpis['cursos_sin_evaluar'];
        $kpis['promedio_general'] = (float)$kpis['promedio_general'];
        $kpis['total_evaluaciones'] = (int)$kpis['total_evaluaciones'];
        
        // Calcular porcentajes
        $kpis['porcentaje_evaluados'] = $kpis['total_cursos'] > 0 
            ? round(($kpis['cursos_evaluados'] / $kpis['total_cursos']) * 100, 1) 
            : 0;
        
        // Rangos de completitud - CON FILTROS (sin duplicados por múltiples profesores)
$sqlRangos = "SELECT 
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 20 
                    THEN 1 
                    ELSE 0 
                END) as rango_0_20,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 20 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 40 
                    THEN 1 
                    ELSE 0 
                END) as rango_20_40,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 40 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 60 
                    THEN 1 
                    ELSE 0 
                END) as rango_40_60,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 60 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 80 
                    THEN 1 
                    ELSE 0 
                END) as rango_60_80,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 80 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) < 100 
                    THEN 1 
                    ELSE 0 
                END) as rango_80_99,
                SUM(CASE 
                    WHEN total_estudiantes > 0 
                    AND ROUND((total_evaluaciones / total_estudiantes) * 100, 2) >= 100 
                    THEN 1 
                    ELSE 0 
                END) as rango_100
              FROM (
                  SELECT DISTINCT c.id, c.total_estudiantes, c.total_evaluaciones
                  FROM cursos c
                  LEFT JOIN profesores_cursos pc ON c.id = pc.curso_id AND pc.activo = 1
                  WHERE 1=1 $where
              ) as cursos_unicos";
        
        $stmtRangos = $this->db->query($sqlRangos);
        $rangos = $stmtRangos->fetch();
        
        // Asegurar que todos los rangos sean numéricos
        $kpis['rangos_completitud'] = [
            'rango_0_20' => (int)($rangos['rango_0_20'] ?? 0),
            'rango_20_40' => (int)($rangos['rango_20_40'] ?? 0),
            'rango_40_60' => (int)($rangos['rango_40_60'] ?? 0),
            'rango_60_80' => (int)($rangos['rango_60_80'] ?? 0),
            'rango_80_99' => (int)($rangos['rango_80_99'] ?? 0),
            'rango_100' => (int)($rangos['rango_100'] ?? 0)
        ];
        
        return $kpis;
    }
}