<?php
session_start();

// Verificar que el usuario está autenticado como administrador
if (!isset($_SESSION['tipo']) || $_SESSION['tipo'] != 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$dir = dirname(dirname(__FILE__));
require_once $dir . '/config/conexion.php';

$mensaje = '';
$tipo_mensaje = '';
$producto_editar = null;

// ==================== GESTIÓN DE PRODUCTOS ====================
if (isset($_POST['accion_producto'])) {
    $accion = $_POST['accion_producto'];

    if ($accion == 'agregar') {
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion']);
        $precio = floatval($_POST['precio']);
        $stock = intval($_POST['stock']);
        $categoria = trim($_POST['categoria']);
        $imagen_url = trim($_POST['imagen_url']);

        if (!empty($nombre) && $precio > 0 && $stock >= 0) {
            $sql = "INSERT INTO productos (nombre, descripcion, precio, cantidad_stock, categoria, imagen_url) VALUES (?, ?, ?, ?, ?, ?)";
            if ($stmt = $conexion->prepare($sql)) {
                $stmt->bind_param('ssdiss', $nombre, $descripcion, $precio, $stock, $categoria, $imagen_url);
                if ($stmt->execute()) {
                    $mensaje = 'Producto agregado correctamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al agregar producto: ' . $conexion->error;
                    $tipo_mensaje = 'error';
                }
                $stmt->close();
            }
        } else {
            $mensaje = 'Por favor completa todos los campos correctamente';
            $tipo_mensaje = 'error';
        }
    } elseif ($accion == 'editar') {
        $id = intval($_POST['producto_id']);
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion']);
        $precio = floatval($_POST['precio']);
        $stock = intval($_POST['stock']);
        $categoria = trim($_POST['categoria']);
        $imagen_url = trim($_POST['imagen_url']);

        if ($id > 0 && !empty($nombre) && $precio > 0 && $stock >= 0) {
            $sql = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, cantidad_stock = ?, categoria = ?, imagen_url = ? WHERE id = ?";
            if ($stmt = $conexion->prepare($sql)) {
                $stmt->bind_param('ssdissi', $nombre, $descripcion, $precio, $stock, $categoria, $imagen_url, $id);
                if ($stmt->execute()) {
                    $mensaje = 'Producto actualizado correctamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al actualizar producto: ' . $conexion->error;
                    $tipo_mensaje = 'error';
                }
                $stmt->close();
            }
        }
    } elseif ($accion == 'eliminar') {
        $id = intval($_POST['producto_id']);
        if ($id > 0) {
            $sql = "DELETE FROM productos WHERE id = ?";
            if ($stmt = $conexion->prepare($sql)) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $mensaje = 'Producto eliminado correctamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al eliminar producto: ' . $conexion->error;
                    $tipo_mensaje = 'error';
                }
                $stmt->close();
            }
        }
    }
}

// ==================== GESTIÓN DE USUARIOS ====================
if (isset($_POST['accion_usuario'])) {
    $accion = $_POST['accion_usuario'];

    if ($accion == 'agregar') {
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $contraseña = trim($_POST['contraseña']);
        $telefono = trim($_POST['telefono']);
        $direccion = trim($_POST['direccion']);

        if (!empty($nombre) && !empty($email) && !empty($contraseña)) {
            // Verificar si el email ya existe
            $sql_check = "SELECT id FROM usuarios WHERE email = ?";
            if ($stmt_check = $conexion->prepare($sql_check)) {
                $stmt_check->bind_param('s', $email);
                $stmt_check->execute();
                $result = $stmt_check->get_result();

                if ($result->num_rows > 0) {
                    $mensaje = 'El email ya está registrado';
                    $tipo_mensaje = 'error';
                } else {
                    $sql = "INSERT INTO usuarios (nombre, email, contraseña, telefono, direccion) VALUES (?, ?, ?, ?, ?)";
                    if ($stmt = $conexion->prepare($sql)) {
                        $stmt->bind_param('sssss', $nombre, $email, $contraseña, $telefono, $direccion);
                        if ($stmt->execute()) {
                            $mensaje = 'Usuario agregado correctamente';
                            $tipo_mensaje = 'success';
                        } else {
                            $mensaje = 'Error al agregar usuario: ' . $conexion->error;
                            $tipo_mensaje = 'error';
                        }
                        $stmt->close();
                    }
                }
                $stmt_check->close();
            }
        } else {
            $mensaje = 'Por favor completa los campos obligatorios';
            $tipo_mensaje = 'error';
        }
    } elseif ($accion == 'editar') {
        $id = intval($_POST['usuario_id']);
        $nombre = trim($_POST['nombre']);
        $email = trim($_POST['email']);
        $telefono = trim($_POST['telefono']);
        $direccion = trim($_POST['direccion']);

        if ($id > 0 && !empty($nombre) && !empty($email)) {
            $sql = "UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, direccion = ? WHERE id = ?";
            if ($stmt = $conexion->prepare($sql)) {
                $stmt->bind_param('ssssi', $nombre, $email, $telefono, $direccion, $id);
                if ($stmt->execute()) {
                    $mensaje = 'Usuario actualizado correctamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al actualizar usuario: ' . $conexion->error;
                    $tipo_mensaje = 'error';
                }
                $stmt->close();
            }
        }
    } elseif ($accion == 'eliminar') {
        $id = intval($_POST['usuario_id']);
        if ($id > 0) {
            $sql = "DELETE FROM usuarios WHERE id = ?";
            if ($stmt = $conexion->prepare($sql)) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $mensaje = 'Usuario eliminado correctamente';
                    $tipo_mensaje = 'success';
                } else {
                    $mensaje = 'Error al eliminar usuario: ' . $conexion->error;
                    $tipo_mensaje = 'error';
                }
                $stmt->close();
            }
        }
    }
}

// Obtener productos
$productos = [];
$sql_productos = "SELECT * FROM productos ORDER BY id DESC";
$resultado_productos = $conexion->query($sql_productos);
if ($resultado_productos) {
    $productos = $resultado_productos->fetch_all(MYSQLI_ASSOC);
}

// Obtener usuarios
$usuarios = [];
$sql_usuarios = "SELECT * FROM usuarios ORDER BY id DESC";
$resultado_usuarios = $conexion->query($sql_usuarios);
if ($resultado_usuarios) {
    $usuarios = $resultado_usuarios->fetch_all(MYSQLI_ASSOC);
}

// Obtener compras
$compras = [];
$sql_compras = "SELECT c.*, u.nombre, u.email FROM compras c JOIN usuarios u ON c.usuario_id = u.id ORDER BY c.fecha_compra DESC";
$resultado_compras = $conexion->query($sql_compras);
if ($resultado_compras) {
    $compras = $resultado_compras->fetch_all(MYSQLI_ASSOC);
}

// Verificar si hay producto para editar
if (isset($_GET['editar'])) {
    $id_editar = intval($_GET['editar']);
    foreach ($productos as $prod) {
        if ($prod['id'] == $id_editar) {
            $producto_editar = $prod;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Tienda</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .navbar h1 {
            font-size: 24px;
        }

        .navbar .user-info {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 15px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .navbar a:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .mensaje {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .mensaje.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .mensaje.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }

        .tab-btn {
            padding: 12px 20px;
            background: white;
            border: none;
            border-bottom: 3px solid transparent;
            color: #333;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        .tab-btn:hover {
            background: #f9f9f9;
        }

        .tab-content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"],
        input[type="url"],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn:hover {
            background: #764ba2;
        }

        .btn-danger {
            background: #dc3545;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-small {
            padding: 8px 12px;
            font-size: 12px;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f9f9f9;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #ddd;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-full {
            grid-column: 1 / -1;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .product-image-preview {
            max-width: 100px;
            max-height: 100px;
            margin-top: 10px;
            border-radius: 5px;
            border: 1px solid #e0e0e0;
        }

        .image-preview-container {
            margin-top: 10px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            color: #667eea;
            font-size: 28px;
            margin: 10px 0;
        }

        .stat-card p {
            color: #666;
            font-size: 14px;
        }

        .form-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🛒 Dashboard Admin</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($_SESSION['nombre']); ?> (<?php echo htmlspecialchars($_SESSION['rol']); ?>)</span>
            <a href="../auth/logout.php">Cerrar Sesión</a>
        </div>
    </div>

    <div class="container">
        <?php if ($mensaje): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab-btn active" onclick="mostrarTab('productos')">📦 Productos</button>
            <button class="tab-btn" onclick="mostrarTab('usuarios')">👥 Usuarios</button>
            <button class="tab-btn" onclick="mostrarTab('compras')">🛍️ Compras</button>
        </div>

        <!-- ==================== TAB PRODUCTOS ==================== -->
        <div id="productos" class="tab-content active">
            <h2>Gestión de Productos</h2>

            <div class="stats">
                <div class="stat-card">
                    <p>Total de Productos</p>
                    <h3><?php echo count($productos); ?></h3>
                </div>
            </div>

            <h3 style="margin-top: 30px; margin-bottom: 20px;">
                <?php echo $producto_editar ? 'Editar Producto' : 'Agregar Nuevo Producto'; ?>
            </h3>
            <form method="POST" action="">
                <input type="hidden" name="accion_producto" value="<?php echo $producto_editar ? 'editar' : 'agregar'; ?>">
                <?php if ($producto_editar): ?>
                    <input type="hidden" name="producto_id" value="<?php echo $producto_editar['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre del Producto</label>
                        <input type="text" id="nombre" name="nombre" required value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['nombre']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="categoria">Categoría</label>
                        <input type="text" id="categoria" name="categoria" placeholder="Ej: Electrónica" value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['categoria']) : ''; ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="precio">Precio</label>
                        <input type="number" id="precio" name="precio" step="0.01" min="0" required value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['precio']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="stock">Stock</label>
                        <input type="number" id="stock" name="stock" min="0" required value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['cantidad_stock']) : ''; ?>">
                    </div>
                </div>
                <div class="form-group form-full">
                    <label for="imagen_url">URL de la Imagen</label>
                    <input type="url" id="imagen_url" name="imagen_url" placeholder="https://ejemplo.com/imagen.jpg" oninput="previewImagen(this.value)" value="<?php echo $producto_editar ? htmlspecialchars($producto_editar['imagen_url']) : ''; ?>">
                    <div class="image-preview-container" id="preview-container">
                        <?php if ($producto_editar && !empty($producto_editar['imagen_url'])): ?>
                            <img src="<?php echo htmlspecialchars($producto_editar['imagen_url']); ?>" alt="Preview" class="product-image-preview" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23ddd%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23999%22 font-size=%2214%22%3EError en URL%3C/text%3E%3C/svg%3E'">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-group form-full">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" placeholder="Describe el producto..."><?php echo $producto_editar ? htmlspecialchars($producto_editar['descripcion']) : ''; ?></textarea>
                </div>
                <div class="form-buttons">
                    <button type="submit" class="btn">
                        <?php echo $producto_editar ? 'Actualizar Producto' : 'Agregar Producto'; ?>
                    </button>
                    <?php if ($producto_editar): ?>
                        <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>

            <h3 style="margin-top: 30px; margin-bottom: 20px;">Lista de Productos</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $producto): ?>
                            <tr>
                                <td><?php echo $producto['id']; ?></td>
                                <td>
                                    <?php if (!empty($producto['imagen_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($producto['imagen_url']); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>" class="product-image-preview" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23ddd%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23999%22 font-size=%2214%22%3ENo imagen%3C/text%3E%3C/svg%3E'">
                                    <?php else: ?>
                                        <span style="color: #999;">Sin imagen</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($producto['categoria']); ?></td>
                                <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                <td>
                                    <?php if ($producto['cantidad_stock'] > 0): ?>
                                        <span class="badge badge-success"><?php echo $producto['cantidad_stock']; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Agotado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="dashboard.php?editar=<?php echo $producto['id']; ?>" class="btn btn-warning btn-small">Editar</a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="accion_producto" value="eliminar">
                                            <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('¿Estás seguro?')">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB USUARIOS ==================== -->
        <div id="usuarios" class="tab-content">
            <h2>Gestión de Usuarios</h2>

            <div class="stats">
                <div class="stat-card">
                    <p>Total de Usuarios</p>
                    <h3><?php echo count($usuarios); ?></h3>
                </div>
            </div>

            <h3 style="margin-top: 30px; margin-bottom: 20px;">Agregar Nuevo Usuario</h3>
            <form method="POST" action="">
                <input type="hidden" name="accion_usuario" value="agregar">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre_usuario">Nombre Completo</label>
                        <input type="text" id="nombre_usuario" name="nombre" required>
                    </div>
                    <div class="form-group">
                        <label for="email_usuario">Email</label>
                        <input type="email" id="email_usuario" name="email" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="contraseña_usuario">Contraseña</label>
                        <input type="password" id="contraseña_usuario" name="contraseña" required>
                    </div>
                    <div class="form-group">
                        <label for="telefono_usuario">Teléfono</label>
                        <input type="text" id="telefono_usuario" name="telefono">
                    </div>
                </div>
                <div class="form-group form-full">
                    <label for="direccion_usuario">Dirección</label>
                    <input type="text" id="direccion_usuario" name="direccion">
                </div>
                <button type="submit" class="btn">Agregar Usuario</button>
            </form>

            <h3 style="margin-top: 30px; margin-bottom: 20px;">Lista de Usuarios</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['telefono']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <button class="btn btn-warning btn-small" onclick="editarUsuario(<?php echo $usuario['id']; ?>)">Editar</button>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="accion_usuario" value="eliminar">
                                            <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('¿Estás seguro?')">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB COMPRAS ==================== -->
        <div id="compras" class="tab-content">
            <h2>Gestión de Compras</h2>

            <div class="stats">
                <div class="stat-card">
                    <p>Total de Compras</p>
                    <h3><?php echo count($compras); ?></h3>
                </div>
                <div class="stat-card">
                    <p>Compras Completadas</p>
                    <h3><?php echo count(array_filter($compras, function($c) { return $c['estado'] == 'completada'; })); ?></h3>
                </div>
                <div class="stat-card">
                    <p>Ingresos Totales</p>
                    <h3>$<?php echo number_format(array_sum(array_column($compras, 'total')), 2); ?></h3>
                </div>
            </div>

            <h3 style="margin-top: 30px; margin-bottom: 20px;">Historial de Compras</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Email</th>
                            <th>Fecha</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Método de Pago</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($compras as $compra): ?>
                            <tr>
                                <td><?php echo $compra['id']; ?></td>
                                <td><?php echo htmlspecialchars($compra['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($compra['email']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?></td>
                                <td><strong>$<?php echo number_format($compra['total'], 2); ?></strong></td>
                                <td>
                                    <?php
                                    $estado_class = 'badge-warning';
                                    if ($compra['estado'] == 'completada' || $compra['estado'] == 'entregada') {
                                        $estado_class = 'badge-success';
                                    } elseif ($compra['estado'] == 'cancelada') {
                                        $estado_class = 'badge-danger';
                                    }
                                    ?>
                                    <span class="badge <?php echo $estado_class; ?>"><?php echo ucfirst($compra['estado']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($compra['metodo_pago'] ?? 'No especificado'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function mostrarTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => {
                el.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('active');
            });

            document.getElementById(tab).classList.add('active');
            event.target.classList.add('active');
        }

        function previewImagen(url) {
            const container = document.getElementById('preview-container');
            if (url) {
                container.innerHTML = '<img src="' + url + '" alt="Preview" class="product-image-preview" onerror="this.src=\'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23ddd%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23999%22 font-size=%2214%22%3EError en URL%3C/text%3E%3C/svg%3E\'">';
            } else {
                container.innerHTML = '';
            }
        }

        function editarUsuario(id) {
            alert('Función de editar en desarrollo para usuario ID: ' + id);
        }
    </script>
</body>
</html>