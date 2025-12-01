<?php
/**
 * Gestión de Usuarios
 * Sistema de Evaluación Docente
 */

define('SISTEMA_INICIADO', true);

require_once '../config/config.php';
require_once '../config/database.php';

// Verificar autenticación y rol
Auth::requireAdmin();

$pageTitle = "Gestión de Usuarios";

$db = Database::getInstance();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['accion'])) {
        
        // Crear nuevo usuario
        if ($_POST['accion'] === 'crear' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $cedula = trim($_POST['cedula']);
                $nombre = trim($_POST['nombre_completo']);
                $email = trim($_POST['email']);
                $rol = $_POST['rol'];
                $password = $_POST['password'];
                
                // Validar que no exista la cédula
                $sqlCheck = "SELECT id FROM usuarios WHERE cedula = :cedula";
                $stmtCheck = $db->prepare($sqlCheck);
                $stmtCheck->execute(['cedula' => $cedula]);
                
                if ($stmtCheck->fetch()) {
                    Session::flash('error', 'Ya existe un usuario con esa cédula.');
                } else {
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);
                    
                    $sqlInsert = "INSERT INTO usuarios 
                                  (cedula, password_hash, nombre_completo, email, rol, activo)
                                  VALUES (:cedula, :password_hash, :nombre, :email, :rol, 1)";
                    $stmtInsert = $db->prepare($sqlInsert);
                    $stmtInsert->execute([
                        'cedula' => $cedula,
                        'password_hash' => $password_hash,
                        'nombre' => $nombre,
                        'email' => $email,
                        'rol' => $rol
                    ]);
                    
                    log_actividad('crear_usuario', "Usuario creado: $nombre ($cedula)", Session::get('user_id'));
                    Session::flash('success', 'Usuario creado exitosamente.');
                    redirect(url('admin/usuarios.php'));
                }
            } catch (Exception $e) {
                Session::flash('error', 'Error al crear usuario: ' . $e->getMessage());
            }
        }
        
        // Actualizar usuario
        if ($_POST['accion'] === 'editar' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $id = (int)$_POST['id'];
                $nombre = trim($_POST['nombre_completo']);
                $email = trim($_POST['email']);
                $rol = $_POST['rol'];
                $activo = isset($_POST['activo']) ? 1 : 0;
                
                $sqlUpdate = "UPDATE usuarios SET 
                              nombre_completo = :nombre,
                              email = :email,
                              rol = :rol,
                              activo = :activo
                              WHERE id = :id";
                $stmtUpdate = $db->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    'nombre' => $nombre,
                    'email' => $email,
                    'rol' => $rol,
                    'activo' => $activo,
                    'id' => $id
                ]);
                
                // Si se proporciona nueva contraseña
                if (!empty($_POST['password'])) {
                    $password_hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
                    $sqlPassword = "UPDATE usuarios SET password_hash = :password_hash WHERE id = :id";
                    $stmtPassword = $db->prepare($sqlPassword);
                    $stmtPassword->execute(['password_hash' => $password_hash, 'id' => $id]);
                }
                
                log_actividad('actualizar_usuario', "Usuario actualizado ID: $id", Session::get('user_id'));
                Session::flash('success', 'Usuario actualizado exitosamente.');
                redirect(url('admin/usuarios.php'));
                
            } catch (Exception $e) {
                Session::flash('error', 'Error al actualizar usuario: ' . $e->getMessage());
            }
        }
        
        // Eliminar usuario
        if ($_POST['accion'] === 'eliminar' && verify_csrf_token($_POST['csrf_token'] ?? '')) {
            try {
                $id = (int)$_POST['id'];
                
                // No permitir eliminar el propio usuario
                if ($id == Session::get('user_id')) {
                    Session::flash('error', 'No puedes eliminar tu propio usuario.');
                } else {
                    $sqlDelete = "DELETE FROM usuarios WHERE id = :id";
                    $stmtDelete = $db->prepare($sqlDelete);
                    $stmtDelete->execute(['id' => $id]);
                    
                    log_actividad('eliminar_usuario', "Usuario eliminado ID: $id", Session::get('user_id'));
                    Session::flash('success', 'Usuario eliminado exitosamente.');
                }
                redirect(url('admin/usuarios.php'));
                
            } catch (Exception $e) {
                Session::flash('error', 'Error al eliminar usuario: ' . $e->getMessage());
            }
        }
    }
}

// Obtener lista de usuarios
$sqlUsuarios = "SELECT * FROM usuarios ORDER BY created_at DESC";
$stmtUsuarios = $db->query($sqlUsuarios);
$usuarios = $stmtUsuarios->fetchAll();

include '../views/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-users"></i> Gestión de Usuarios
                </h2>
                <div>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalCrear">
                        <i class="fas fa-user-plus"></i> Crear Usuario
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <!-- Tabla de usuarios -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> 
                        Lista de Usuarios 
                        <span class="badge bg-light text-dark"><?php echo count($usuarios); ?></span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped" id="tablaUsuarios">
                            <thead class="table-dark">
                                <tr>
                                    <th>Cédula</th>
                                    <th>Nombre Completo</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Último Acceso</th>
                                    <th>Fecha Creación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <tr>
                                        <td><strong><?php echo e($usuario['cedula']); ?></strong></td>
                                        <td><?php echo e($usuario['nombre_completo']); ?></td>
                                        <td>
                                            <small>
                                                <i class="fas fa-envelope"></i>
                                                <?php echo e($usuario['email']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php
                                            $badgeRol = [
                                                'administrador' => 'danger',
                                                'supervisor' => 'warning',
                                                'profesor' => 'info'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $badgeRol[$usuario['rol']]; ?>">
                                                <?php echo ucfirst($usuario['rol']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($usuario['activo']): ?>
                                                <span class="badge bg-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo $usuario['ultimo_acceso'] ? format_datetime($usuario['ultimo_acceso']) : 'Nunca'; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <small><?php echo format_date($usuario['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <button type="button" 
                                                    class="btn btn-sm btn-warning" 
                                                    onclick='editarUsuario(<?php echo json_encode($usuario); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($usuario['id'] != Session::get('user_id')): ?>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger" 
                                                        onclick="eliminarUsuario(<?php echo $usuario['id']; ?>, '<?php echo e($usuario['nombre_completo']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="accion" value="crear">
                
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus"></i> Crear Nuevo Usuario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cedula" class="form-label">Cédula / Usuario *</label>
                        <input type="text" class="form-control" id="cedula" name="cedula" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nombre_completo" class="form-label">Nombre Completo *</label>
                        <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="rol" class="form-label">Rol *</label>
                        <select class="form-select" id="rol" name="rol" required>
                            <option value="">Seleccionar...</option>
                            <option value="administrador">Administrador</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="profesor">Profesor</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Contraseña *</label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        <small class="text-muted">Mínimo 6 caracteres</small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Crear Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Usuario -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="fas fa-edit"></i> Editar Usuario
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Cédula</label>
                        <input type="text" class="form-control" id="edit_cedula" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_nombre_completo" class="form-label">Nombre Completo *</label>
                        <input type="text" class="form-control" id="edit_nombre_completo" name="nombre_completo" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email *</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_rol" class="form-label">Rol *</label>
                        <select class="form-select" id="edit_rol" name="rol" required>
                            <option value="administrador">Administrador</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="profesor">Profesor</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">Nueva Contraseña</label>
                        <input type="password" class="form-control" id="edit_password" name="password" minlength="6">
                        <small class="text-muted">Dejar en blanco para mantener la actual</small>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="edit_activo" name="activo" checked>
                        <label class="form-check-label" for="edit_activo">
                            Usuario Activo
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Actualizar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Formulario oculto para eliminar -->
<form method="POST" id="formEliminar" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="accion" value="eliminar">
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
// Inicializar DataTable
$(document).ready(function() {
    $('#tablaUsuarios').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        order: [[6, 'desc']]
    });
});

// Editar usuario
function editarUsuario(usuario) {
    document.getElementById('edit_id').value = usuario.id;
    document.getElementById('edit_cedula').value = usuario.cedula;
    document.getElementById('edit_nombre_completo').value = usuario.nombre_completo;
    document.getElementById('edit_email').value = usuario.email;
    document.getElementById('edit_rol').value = usuario.rol;
    document.getElementById('edit_activo').checked = usuario.activo == 1;
    document.getElementById('edit_password').value = '';
    
    new bootstrap.Modal(document.getElementById('modalEditar')).show();
}

// Eliminar usuario
function eliminarUsuario(id, nombre) {
    if (confirm('¿Está seguro de eliminar al usuario "' + nombre + '"?\n\nEsta acción no se puede deshacer.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('formEliminar').submit();
    }
}
</script>

<?php include '../views/footer.php'; ?>