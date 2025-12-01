<?php
/**
 * Modelo: Factura
 * Gestión de facturas de docentes
 */

class Factura {
    
    private $pdo;
    
    public function __construct($pdo = null) {
        global $pdo as $globalPdo;
        $this->pdo = $pdo ?? $globalPdo;
    }
    
    /**
     * Buscar cursos de un profesor por cédula/email y rango de fechas
     */
    public function buscarCursosProfesor($cedula, $email = null, $fecha_inicio = null, $fecha_fin = null) {
        try {
            $sql = "
                SELECT 
                    pc.id as profesor_curso_id,
                    pc.curso_id,
                    pc.cedula,
                    pc.correo as email,
                    pc.nombre_completo as nombre_profesor,
                    c.fullname as nombre_curso,
                    c.shortname as codigo_curso,
                    c.startdate as fecha_inicio,
                    c.enddate as fecha_fin,
                    c.estado_curso
                FROM profesores_cursos pc
                INNER JOIN cursos c ON pc.curso_id = c.id
                WHERE pc.activo = 1
                AND c.estado_curso = 'activo'
            ";
            
            $params = [];
            
            // Filtro por cédula (obligatorio)
            if ($cedula) {
                $sql .= " AND pc.cedula = ?";
                $params[] = $cedula;
            }
            
            // Filtro adicional por email (opcional)
            if ($email) {
                $sql .= " AND pc.correo = ?";
                $params[] = $email;
            }
            
            // Filtro por rango de fechas del curso
            if ($fecha_inicio && $fecha_fin) {
                $sql .= " AND (
                    (c.startdate >= ? AND c.startdate <= ?) OR
                    (c.enddate >= ? AND c.enddate <= ?) OR
                    (c.startdate <= ? AND c.enddate >= ?)
                )";
                
                $fecha_inicio_ts = strtotime($fecha_inicio);
                $fecha_fin_ts = strtotime($fecha_fin);
                
                $params[] = $fecha_inicio_ts;
                $params[] = $fecha_fin_ts;
                $params[] = $fecha_inicio_ts;
                $params[] = $fecha_fin_ts;
                $params[] = $fecha_inicio_ts;
                $params[] = $fecha_fin_ts;
            }
            
            $sql .= " ORDER BY c.startdate DESC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Convertir timestamps a fechas legibles
            foreach ($cursos as &$curso) {
                $curso['fecha_inicio'] = date('Y-m-d', $curso['fecha_inicio']);
                $curso['fecha_fin'] = date('Y-m-d', $curso['fecha_fin']);
            }
            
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
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )
            ";
            
            $stmt = $this->pdo->prepare($sql);
            $resultado = $stmt->execute([
                $datos['numero_factura'],
                $datos['profesor_curso_id'] ?? null,
                $datos['curso_id'] ?? null,
                $datos['nombre_profesor'],
                $datos['cedula'],
                $datos['email'] ?? null,
                $datos['telefono'] ?? null,
                $datos['nombre_curso'] ?? null,
                $datos['codigo_curso'] ?? null,
                $datos['fecha_inicio_curso'] ?? null,
                $datos['fecha_fin_curso'] ?? null,
                $datos['monto'],
                $datos['moneda'],
                $datos['tipo_cambio'] ?? null,
                $datos['fecha_emision'],
                $datos['fecha_vencimiento'] ?? null,
                $datos['estado'] ?? 'recibida',
                $datos['departamento_actual'] ?? 'decanatura',
                $datos['adjunto_factura'] ?? null,
                $datos['observaciones_decanatura'] ?? null,
                $datos['creado_por']
            ]);
            
            if ($resultado) {
                $factura_id = $this->pdo->lastInsertId();
                
                // Registrar en historial
                $this->registrarHistorial($factura_id, null, 'recibida', 'Factura creada', $datos['creado_por']);
                
                // Registrar log
                registrarLog(
                    $datos['creado_por'],
                    'factura_creada',
                    "Factura #{$datos['numero_factura']} registrada",
                    'facturas_docentes',
                    $factura_id
                );
                
                return $factura_id;
            }
            
            return false;
            
        } catch (PDOException $e) {
            error_log("Error creando factura: " . $e->getMessage());
            
            // Verificar si es error de duplicado
            if ($e->getCode() == 23000) {
                throw new Exception("Ya existe una factura con este número para este profesor");
            }
            
            throw new Exception("Error al crear la factura");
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
                    u.nombre as creado_por_nombre,
                    pc.nombre_completo as profesor_moodle,
                    c.fullname as curso_moodle
                FROM facturas_docentes f
                LEFT JOIN usuarios u ON f.creado_por = u.id
                LEFT JOIN profesores_cursos pc ON f.profesor_curso_id = pc.id
                LEFT JOIN cursos c ON f.curso_id = c.id
                WHERE f.id = ?
            ";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            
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
                    u.nombre as creado_por_nombre,
                    CASE 
                        WHEN f.fecha_vencimiento < CURDATE() 
                        AND f.estado NOT IN ('pagada', 'anulada') 
                        THEN 1 
                        ELSE 0 
                    END as esta_vencida
                FROM facturas_docentes f
                LEFT JOIN usuarios u ON f.creado_por = u.id
                WHERE 1=1
            ";
            
            $params = [];
            
            // Filtro por estado
            if (isset($filtros['estado']) && $filtros['estado'] !== '') {
                $sql .= " AND f.estado = ?";
                $params[] = $filtros['estado'];
            }
            
            // Filtro por departamento
            if (isset($filtros['departamento'])) {
                $sql .= " AND f.departamento_actual = ?";
                $params[] = $filtros['departamento'];
            }
            
            // Filtro por cédula
            if (isset($filtros['cedula']) && $filtros['cedula'] !== '') {
                $sql .= " AND f.cedula LIKE ?";
                $params[] = '%' . $filtros['cedula'] . '%';
            }
            
            // Filtro por número de factura
            if (isset($filtros['numero_factura']) && $filtros['numero_factura'] !== '') {
                $sql .= " AND f.numero_factura LIKE ?";
                $params[] = '%' . $filtros['numero_factura'] . '%';
            }
            
            // Filtro por rango de fechas
            if (isset($filtros['fecha_desde']) && $filtros['fecha_desde'] !== '') {
                $sql .= " AND f.fecha_emision >= ?";
                $params[] = $filtros['fecha_desde'];
            }
            
            if (isset($filtros['fecha_hasta']) && $filtros['fecha_hasta'] !== '') {
                $sql .= " AND f.fecha_emision <= ?";
                $params[] = $filtros['fecha_hasta'];
            }
            
            // Ordenamiento
            $sql .= " ORDER BY f.created_at DESC, f.fecha_vencimiento ASC";
            
            $stmt = $this->pdo->prepare($sql);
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
            $sql = "UPDATE facturas_docentes SET estado = ?, actualizado_por = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$nuevo_estado, $usuario_id, $id]);
            
            // Si se envía a cobros, cambiar departamento
            if ($nuevo_estado === 'enviada_cobros') {
                $sql = "UPDATE facturas_docentes SET departamento_actual = 'financiero' WHERE id = ?";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$id]);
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
                VALUES (?, ?, ?, ?, ?)
            ";
            
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                $factura_id,
                $estado_anterior,
                $estado_nuevo,
                $comentario,
                $usuario_id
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
                    u.nombre as usuario_nombre
                FROM historial_facturas h
                LEFT JOIN usuarios u ON h.usuario_id = u.id
                WHERE h.factura_id = ?
                ORDER BY h.created_at DESC
            ";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$factura_id]);
            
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
            $sql = "SELECT id FROM facturas_docentes WHERE cedula = ? AND numero_factura = ?";
            $params = [$cedula, $numero_factura];
            
            if ($excluir_id) {
                $sql .= " AND id != ?";
                $params[] = $excluir_id;
            }
            
            $stmt = $this->pdo->prepare($sql);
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
            
            // Validar tamaño
            if ($file['size'] > MAX_FILE_SIZE) {
                throw new Exception("El archivo excede el tamaño máximo permitido (5MB)");
            }
            
            // Validar extensión
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ALLOWED_EXTENSIONS)) {
                throw new Exception("Tipo de archivo no permitido. Use: " . implode(', ', ALLOWED_EXTENSIONS));
            }
            
            // Generar nombre único
            $nombre_archivo = uniqid('fact_') . '_' . time() . '.' . $extension;
            
            // Determinar ruta según tipo
            $ruta_destino = ($tipo === 'factura') ? FACTURAS_UPLOAD_PATH : COMPROBANTES_UPLOAD_PATH;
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
}
?>