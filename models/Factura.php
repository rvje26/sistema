<?php
/**
 * Modelo: Factura
 * Gestión de facturas de docentes
 */

class Factura {
    
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Buscar cursos de un profesor por cédula/email y rango de fechas
     */
    public function buscarCursosProfesor($cedula, $email = null, $fecha_inicio = null, $fecha_fin = null) {
        try {
            $sql = "
                SELECT 
                    pc.id as profesor_curso_id,
                    c.id as curso_id,
                    c.moodle_course_id,
                    pc.cedula,
                    pc.email as email,
                    pc.nombre_completo as nombre_profesor,
                    c.nombre_curso,
                    c.codigo_curso,
                    c.fecha_inicio,
                    c.fecha_fin,
                    c.estado_curso
                FROM profesores_cursos pc
                INNER JOIN cursos c ON pc.curso_id = c.id
                WHERE pc.activo = 1
                AND c.estado_curso = 'activo'
            ";
            
            $params = [];
            
            // Filtro por cédula (obligatorio)
            if ($cedula) {
                $sql .= " AND pc.cedula = :cedula";
                $params['cedula'] = $cedula;
            }
            
            // Filtro adicional por email (opcional)
            if ($email) {
                $sql .= " AND pc.email = :email";
                $params['email'] = $email;
            }
            
            // Filtro por rango de fechas del curso
            if ($fecha_inicio && $fecha_fin) {
                $sql .= " AND (
                    (c.fecha_inicio >= :fecha_inicio_1 AND c.fecha_inicio <= :fecha_fin_1) OR
                    (c.fecha_fin >= :fecha_inicio_2 AND c.fecha_fin <= :fecha_fin_2) OR
                    (c.fecha_inicio <= :fecha_inicio_3 AND c.fecha_fin >= :fecha_fin_3)
                )";
                
                $params['fecha_inicio_1'] = $fecha_inicio;
                $params['fecha_fin_1'] = $fecha_fin;
                $params['fecha_inicio_2'] = $fecha_inicio;
                $params['fecha_fin_2'] = $fecha_fin;
                $params['fecha_inicio_3'] = $fecha_inicio;
                $params['fecha_fin_3'] = $fecha_fin;
            }
            
            $sql .= " ORDER BY c.fecha_inicio DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $cursos;
            
        } catch (PDOException $e) {
            error_log("Error buscando cursos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Crear nueva factura
     */
    public function crear($datos) {
        try {
            $sql = "
                INSERT INTO facturas_docentes (
                    numero_factura,
                    profesor_curso_id,
                    curso_id,
                    nombre_profesor,
                    cedula,
                    email,
                    telefono,
                    nombre_curso,
                    codigo_curso,
                    fecha_inicio_curso,
                    fecha_fin_curso,
                    monto,
                    moneda,
                    tipo_cambio,
                    fecha_emision,
                    fecha_vencimiento,
                    estado,
                    departamento_actual,
                    adjunto_factura,
                    observaciones_decanatura,
                    creado_por
                ) VALUES (
                    :numero_factura, :profesor_curso_id, :curso_id, :nombre_profesor,
                    :cedula, :email, :telefono, :nombre_curso, :codigo_curso,
                    :fecha_inicio_curso, :fecha_fin_curso, :monto, :moneda,
                    :tipo_cambio, :fecha_emision, :fecha_vencimiento, :estado,
                    :departamento_actual, :adjunto_factura, :observaciones_decanatura,
                    :creado_por
                )
            ";
            
            $stmt = $this->db->prepare($sql);
            $resultado = $stmt->execute([
                'numero_factura' => $datos['numero_factura'],
                'profesor_curso_id' => $datos['profesor_curso_id'] ?? null,
                'curso_id' => $datos['curso_id'] ?? null,
                'nombre_profesor' => $datos['nombre_profesor'],
                'cedula' => $datos['cedula'],
                'email' => $datos['email'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'nombre_curso' => $datos['nombre_curso'] ?? null,
                'codigo_curso' => $datos['codigo_curso'] ?? null,
                'fecha_inicio_curso' => $datos['fecha_inicio_curso'] ?? null,
                'fecha_fin_curso' => $datos['fecha_fin_curso'] ?? null,
                'monto' => $datos['monto'],
                'moneda' => $datos['moneda'],
                'tipo_cambio' => $datos['tipo_cambio'] ?? null,
                'fecha_emision' => $datos['fecha_emision'],
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
                'estado' => $datos['estado'] ?? 'recibida',
                'departamento_actual' => $datos['departamento_actual'] ?? 'decanatura',
                'adjunto_factura' => $datos['adjunto_factura'] ?? null,
                'observaciones_decanatura' => $datos['observaciones_decanatura'] ?? null,
                'creado_por' => $datos['creado_por']
            ]);
            
            if ($resultado) {
                $factura_id = $this->db->lastInsertId();
                
                // Registrar en historial
                $this->registrarHistorial($factura_id, null, 'recibida', 'Factura creada', $datos['creado_por']);
                
                // Registrar log
                if (function_exists('log_actividad')) {
                    log_actividad(
                        'factura_creada',
                        "Factura #{$datos['numero_factura']} registrada",
                        $datos['creado_por']
                    );
                }
                
                return $factura_id;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error creando factura: " . $e->getMessage());
            
            // Verificar si es error de duplicado
            if ($e->getCode() == 23000) {
                throw new Exception("Ya existe una factura con este número para este profesor");
            }
            
            throw new Exception("Error al crear la factura: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener factura por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "
                SELECT 
                    f.*,
                    u.nombre_completo as creado_por_nombre,
                    pc.nombre_completo as profesor_moodle,
                    c.nombre_curso as curso_moodle,
                    c.moodle_course_id
                FROM facturas_docentes f
                LEFT JOIN usuarios u ON f.creado_por = u.id
                LEFT JOIN profesores_cursos pc ON f.profesor_curso_id = pc.id
                LEFT JOIN cursos c ON f.curso_id = c.id
                WHERE f.id = :id
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $id]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error obteniendo factura: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Listar facturas con filtros
     */
    public function listar($filtros = []) {
        try {
            $sql = "
                SELECT 
                    f.*,
                    u.nombre_completo as creado_por_nombre,
                    c.moodle_course_id,
                    CASE 
                        WHEN f.fecha_vencimiento < CURDATE() 
                        AND f.estado NOT IN ('pagada', 'anulada') 
                        THEN 1 
                        ELSE 0 
                    END as esta_vencida
                FROM facturas_docentes f
                LEFT JOIN usuarios u ON f.creado_por = u.id
                LEFT JOIN cursos c ON f.curso_id = c.id
                WHERE 1=1
            ";
            
            $params = [];
            
            // Filtro por estado
            if (isset($filtros['estado']) && $filtros['estado'] !== '') {
                $sql .= " AND f.estado = :estado";
                $params['estado'] = $filtros['estado'];
            }
            
            // Filtro por departamento
            if (isset($filtros['departamento'])) {
                $sql .= " AND f.departamento_actual = :departamento";
                $params['departamento'] = $filtros['departamento'];
            }
            
            // Filtro por cédula
            if (isset($filtros['cedula']) && $filtros['cedula'] !== '') {
                $sql .= " AND f.cedula LIKE :cedula";
                $params['cedula'] = '%' . $filtros['cedula'] . '%';
            }
            
            // Filtro por número de factura
            if (isset($filtros['numero_factura']) && $filtros['numero_factura'] !== '') {
                $sql .= " AND f.numero_factura LIKE :numero_factura";
                $params['numero_factura'] = '%' . $filtros['numero_factura'] . '%';
            }
            
            // Filtro por rango de fechas
            if (isset($filtros['fecha_desde']) && $filtros['fecha_desde'] !== '') {
                $sql .= " AND f.fecha_emision >= :fecha_desde";
                $params['fecha_desde'] = $filtros['fecha_desde'];
            }
            
            if (isset($filtros['fecha_hasta']) && $filtros['fecha_hasta'] !== '') {
                $sql .= " AND f.fecha_emision <= :fecha_hasta";
                $params['fecha_hasta'] = $filtros['fecha_hasta'];
            }
            
            // Ordenamiento
            $sql .= " ORDER BY f.created_at DESC, f.fecha_vencimiento ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error listando facturas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualizar estado de factura
     */
    public function actualizarEstado($id, $nuevo_estado, $comentario = null, $usuario_id = null) {
        try {
            // Obtener estado actual
            $factura = $this->obtenerPorId($id);
            if (!$factura) {
                throw new Exception("Factura no encontrada");
            }
            
            $estado_anterior = $factura['estado'];
            
            // Actualizar estado
            $sql = "UPDATE facturas_docentes SET estado = :estado, actualizado_por = :usuario WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'estado' => $nuevo_estado,
                'usuario' => $usuario_id,
                'id' => $id
            ]);
            
            // Si se envía a cobros, cambiar departamento
            if ($nuevo_estado === 'enviada_cobros') {
                $sql = "UPDATE facturas_docentes SET departamento_actual = 'financiero' WHERE id = :id";
                $stmt = $this->db->prepare($sql);
                $stmt->execute(['id' => $id]);
            }
            
            // Registrar en historial
            $this->registrarHistorial($id, $estado_anterior, $nuevo_estado, $comentario, $usuario_id);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Error actualizando estado: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Registrar cambio en historial
     */
    private function registrarHistorial($factura_id, $estado_anterior, $estado_nuevo, $comentario, $usuario_id) {
        try {
            $sql = "
                INSERT INTO historial_facturas (factura_id, estado_anterior, estado_nuevo, comentario, usuario_id)
                VALUES (:factura_id, :estado_anterior, :estado_nuevo, :comentario, :usuario_id)
            ";
            
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                'factura_id' => $factura_id,
                'estado_anterior' => $estado_anterior,
                'estado_nuevo' => $estado_nuevo,
                'comentario' => $comentario,
                'usuario_id' => $usuario_id
            ]);
            
        } catch (PDOException $e) {
            error_log("Error registrando historial: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener historial de una factura
     */
    public function obtenerHistorial($factura_id) {
        try {
            $sql = "
                SELECT 
                    h.*,
                    u.nombre_completo as usuario_nombre
                FROM historial_facturas h
                LEFT JOIN usuarios u ON h.usuario_id = u.id
                WHERE h.factura_id = :factura_id
                ORDER BY h.created_at DESC
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['factura_id' => $factura_id]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error obteniendo historial: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Verificar si existe factura duplicada
     */
    public function existeFactura($cedula, $numero_factura, $excluir_id = null) {
        try {
            $sql = "SELECT id FROM facturas_docentes WHERE cedula = :cedula AND numero_factura = :numero_factura";
            $params = ['cedula' => $cedula, 'numero_factura' => $numero_factura];
            
            if ($excluir_id) {
                $sql .= " AND id != :excluir_id";
                $params['excluir_id'] = $excluir_id;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetch() !== false;
            
        } catch (PDOException $e) {
            error_log("Error verificando factura: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Subir archivo de factura
     */
    public function subirArchivo($file, $tipo = 'factura') {
        try {
            // Validar que se haya subido
            if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
                throw new Exception("No se ha subido ningún archivo");
            }
            
            // Validar tamaño (5MB)
            $max_size = 5242880;
            if ($file['size'] > $max_size) {
                throw new Exception("El archivo excede el tamaño máximo permitido (5MB)");
            }
            
            // Validar extensión
            $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $allowed)) {
                throw new Exception("Tipo de archivo no permitido. Use: " . implode(', ', $allowed));
            }
            
            // Generar nombre único
            $nombre_archivo = uniqid('fact_') . '_' . time() . '.' . $extension;
            
            // Determinar ruta según tipo
            $ruta_destino = ($tipo === 'factura') ? FACTURAS_UPLOAD_PATH : COMPROBANTES_UPLOAD_PATH;
            
            // Crear directorio si no existe
            if (!file_exists($ruta_destino)) {
                mkdir($ruta_destino, 0777, true);
            }
            
            $ruta_completa = $ruta_destino . $nombre_archivo;
            
            // Mover archivo
            if (move_uploaded_file($file['tmp_name'], $ruta_completa)) {
                return $nombre_archivo;
            } else {
                throw new Exception("Error al guardar el archivo");
            }
            
        } catch (Exception $e) {
            error_log("Error subiendo archivo: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Obtener estadísticas de facturas
     */
    public function obtenerEstadisticas($filtros = []) {
        try {
            $sql = "
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN estado IN ('recibida', 'en_revision', 'autorizada') THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN fecha_vencimiento < CURDATE() AND estado NOT IN ('pagada', 'anulada') THEN 1 ELSE 0 END) as atrasadas,
                    SUM(CASE WHEN estado = 'pagada' THEN 1 ELSE 0 END) as pagadas,
                    SUM(CASE WHEN estado NOT IN ('pagada', 'anulada') AND moneda = 'CRC' THEN monto ELSE 0 END) as monto_pendiente_crc,
                    SUM(CASE WHEN estado NOT IN ('pagada', 'anulada') AND moneda = 'USD' THEN monto ELSE 0 END) as monto_pendiente_usd
                FROM facturas_docentes
                WHERE 1=1
            ";
            
            $params = [];
            
            // Filtros opcionales
            if (isset($filtros['departamento'])) {
                $sql .= " AND departamento_actual = :departamento";
                $params['departamento'] = $filtros['departamento'];
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error obteniendo estadísticas: " . $e->getMessage());
            return [
                'total' => 0,
                'pendientes' => 0,
                'atrasadas' => 0,
                'pagadas' => 0,
                'monto_pendiente_crc' => 0,
                'monto_pendiente_usd' => 0
            ];
        }
    }
}