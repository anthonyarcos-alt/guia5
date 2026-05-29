<?php
session_start();

// Verificar que el usuario está autenticado como cliente
if (!isset($_SESSION['tipo']) || $_SESSION['tipo'] != 'usuario') {
    header('Location: ../auth/login.php');
    exit();
}

$dir = dirname(dirname(__FILE__));
require_once $dir . '/config/conexion.php';

$mensaje = '';
$tipo_mensaje = '';
$busqueda = '';
$tab_actual = isset($_GET['tab']) ? $_GET['tab'] : 'tienda';

// Obtener parámetro de búsqueda si existe
if (isset($_GET['buscar'])) {
    $busqueda = trim($_GET['buscar']);
}

// ==================== AGREGAR AL CARRITO ====================
if (isset($_POST['agregar_carrito'])) {
    $producto_id = intval($_POST['producto_id']);
    $cantidad = intval($_POST['cantidad']);

    if ($producto_id > 0 && $cantidad > 0) {
        // Verificar si el producto ya está en el carrito
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        if (array_key_exists($producto_id, $_SESSION['carrito'])) {
            $_SESSION['carrito'][$producto_id] += $cantidad;
        } else {
            $_SESSION['carrito'][$producto_id] = $cantidad;
        }

        $mensaje = 'Producto agregado al carrito';
        $tipo_mensaje = 'success';
    }
}

// ==================== ELIMINAR DEL CARRITO ====================
if (isset($_POST['eliminar_carrito'])) {
    $producto_id = intval($_POST['producto_id']);
    if (isset($_SESSION['carrito'][$producto_id])) {
        unset($_SESSION['carrito'][$producto_id]);
        $mensaje = 'Producto eliminado del carrito';
        $tipo_mensaje = 'success';
    }
}

// ==================== ACTUALIZAR CANTIDAD EN CARRITO ====================
if (isset($_POST['actualizar_carrito'])) {
    $producto_id = intval($_POST['producto_id']);
    $cantidad = intval($_POST['cantidad']);

    if ($cantidad > 0) {
        $_SESSION['carrito'][$producto_id] = $cantidad;
    } else {
        unset($_SESSION['carrito'][$producto_id]);
    }
}

// ==================== CONFIRMAR COMPRA ====================
if (isset($_POST['confirmar_compra'])) {
    if (isset($_SESSION['carrito']) && count($_SESSION['carrito']) > 0) {
        $usuario_id = $_SESSION['id'];
        $total = 0;
        $metodo_pago = trim($_POST['metodo_pago']);
        $direccion_envio = trim($_POST['direccion_envio']);

        if (empty($direccion_envio) || empty($metodo_pago)) {
            $mensaje = 'Por favor completa todos los campos';
            $tipo_mensaje = 'error';
        } else {
            // Calcular total y verificar stock
            $detalles_compra = [];
            $stock_suficiente = true;
            $error_stock = '';

            foreach ($_SESSION['carrito'] as $producto_id => $cantidad) {
                $sql_precio = "SELECT precio, cantidad_stock, nombre FROM productos WHERE id = ?";
                if ($stmt = $conexion->prepare($sql_precio)) {
                    $stmt->bind_param('i', $producto_id);
                    $stmt->execute();
                    $resultado = $stmt->get_result();
                    if ($resultado->num_rows > 0) {
                        $fila = $resultado->fetch_assoc();
                        
                        // Verificar si hay stock suficiente
                        if ($fila['cantidad_stock'] < $cantidad) {
                            $stock_suficiente = false;
                            $error_stock = "Stock insuficiente para " . $fila['nombre'] . ". Disponible: " . $fila['cantidad_stock'];
                            break;
                        }
                        
                        $total += $fila['precio'] * $cantidad;
                        $detalles_compra[$producto_id] = [
                            'cantidad' => $cantidad,
                            'precio' => $fila['precio'],
                            'subtotal' => $fila['precio'] * $cantidad
                        ];
                    }
                    $stmt->close();
                }
            }

            if (!$stock_suficiente) {
                $mensaje = $error_stock;
                $tipo_mensaje = 'error';
            } else {
                // Insertar compra
                $sql_compra = "INSERT INTO compras (usuario_id, total, metodo_pago, direccion_envio, estado) VALUES (?, ?, ?, ?, 'completada')";
                if ($stmt = $conexion->prepare($sql_compra)) {
                    $stmt->bind_param('idss', $usuario_id, $total, $metodo_pago, $direccion_envio);
                    if ($stmt->execute()) {
                        $compra_id = $conexion->insert_id;
                        $exito = true;

                        // Insertar detalles de compra y actualizar stock
                        foreach ($detalles_compra as $producto_id => $detalle) {
                            // Insertar detalle
                            $sql_detalle = "INSERT INTO detalles_compra (compra_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)";
                            if ($stmt2 = $conexion->prepare($sql_detalle)) {
                                $stmt2->bind_param('iiidi', $compra_id, $producto_id, $detalle['cantidad'], $detalle['precio'], $detalle['subtotal']);
                                if (!$stmt2->execute()) {
                                    $exito = false;
                                }
                                $stmt2->close();
                            }

                            // Actualizar stock
                            $sql_stock = "UPDATE productos SET cantidad_stock = cantidad_stock - ? WHERE id = ?";
                            if ($stmt3 = $conexion->prepare($sql_stock)) {
                                $stmt3->bind_param('ii', $detalle['cantidad'], $producto_id);
                                if (!$stmt3->execute()) {
                                    $exito = false;
                                }
                                $stmt3->close();
                            }
                        }

                        if ($exito) {
                            // Limpiar carrito
                            $_SESSION['carrito'] = [];
                            $mensaje = '¡Compra realizada exitosamente! ID de compra: ' . $compra_id;
                            $tipo_mensaje = 'success';
                        } else {
                            $mensaje = 'Error al registrar los detalles de la compra';
                            $tipo_mensaje = 'error';
                        }
                    } else {
                        $mensaje = 'Error al registrar la compra: ' . $conexion->error;
                        $tipo_mensaje = 'error';
                    }
                    $stmt->close();
                }
            }
        }
    } else {
        $mensaje = 'El carrito está vacío';
        $tipo_mensaje = 'error';
    }
}

// Obtener productos en stock
$productos = [];
$sql = "SELECT * FROM productos WHERE cantidad_stock > 0 AND estado = 'activo'";

if (!empty($busqueda)) {
    $busqueda_param = '%' . $busqueda . '%';
    $sql .= " AND (nombre LIKE ? OR descripcion LIKE ? OR categoria LIKE ?)";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('sss', $busqueda_param, $busqueda_param, $busqueda_param);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $stmt->close();
} else {
    $resultado = $conexion->query($sql);
}

if ($resultado) {
    $productos = $resultado->fetch_all(MYSQLI_ASSOC);
}

// Obtener compras del usuario
$mis_compras = [];
$sql_compras = "SELECT c.*, COUNT(dc.id) as cantidad_items FROM compras c LEFT JOIN detalles_compra dc ON c.id = dc.compra_id WHERE c.usuario_id = ? GROUP BY c.id ORDER BY c.fecha_compra DESC";
if ($stmt = $conexion->prepare($sql_compras)) {
    $usuario_id = $_SESSION['id'];
    $stmt->bind_param('i', $usuario_id);
    $stmt->execute();
    $resultado_compras = $stmt->get_result();
    $mis_compras = $resultado_compras->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Calcular información del carrito
$carrito_count = 0;
$carrito_total = 0;
$carrito_productos = [];

if (isset($_SESSION['carrito'])) {
    $carrito_count = count($_SESSION['carrito']);
    
    foreach ($_SESSION['carrito'] as $producto_id => $cantidad) {
        $sql_prod = "SELECT id, nombre, precio, imagen_url FROM productos WHERE id = ?";
        if ($stmt = $conexion->prepare($sql_prod)) {
            $stmt->bind_param('i', $producto_id);
            $stmt->execute();
            $resultado_prod = $stmt->get_result();
            if ($resultado_prod->num_rows > 0) {
                $prod = $resultado_prod->fetch_assoc();
                $subtotal = $prod['precio'] * $cantidad;
                $carrito_productos[] = [
                    'id' => $prod['id'],
                    'nombre' => $prod['nombre'],
                    'precio' => $prod['precio'],
                    'imagen_url' => $prod['imagen_url'],
                    'cantidad' => $cantidad,
                    'subtotal' => $subtotal
                ];
                $carrito_total += $subtotal;
            }
            $stmt->close();
        }
    }
}

// Función para obtener detalles de una compra
function obtener_detalles_compra($conexion, $compra_id) {
    $sql = "SELECT dc.*, p.nombre, p.imagen_url FROM detalles_compra dc JOIN productos p ON dc.producto_id = p.id WHERE dc.compra_id = ?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param('i', $compra_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $detalles = $resultado->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $detalles;
    }
    return [];
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda - Compra Productos</title>
    <script src="https://www.paypal.com/sdk/js?client-id=test&currency=USD"></script>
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
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 30px;
            flex: 1;
        }

        .navbar h1 {
            font-size: 24px;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            flex: 1;
            max-width: 400px;
        }

        .search-bar input {
            flex: 1;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
        }

        .search-bar button {
            padding: 8px 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid white;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }

        .search-bar button:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info a {
            color: white;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 15px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .user-info a:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .carrito-icon {
            position: relative;
            cursor: pointer;
            font-size: 28px;
            transition: transform 0.3s;
        }

        .carrito-icon:hover {
            transform: scale(1.1);
        }

        .carrito-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff6b6b;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }

        .tabs-navbar {
            background: white;
            padding: 15px 30px;
            display: flex;
            gap: 20px;
            border-bottom: 2px solid #ddd;
            position: sticky;
            top: 60px;
            z-index: 99;
        }

        .tab-link {
            padding: 8px 15px;
            background: none;
            border: none;
            color: #666;
            font-size: 16px;
            cursor: pointer;
            font-weight: 600;
            transition: color 0.3s;
            text-decoration: none;
        }

        .tab-link.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            padding-bottom: 5px;
        }

        .tab-link:hover {
            color: #667eea;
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

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .productos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .producto-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .producto-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }

        .producto-imagen {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f0f0f0;
        }

        .producto-info {
            padding: 15px;
        }

        .producto-nombre {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            min-height: 40px;
        }

        .producto-categoria {
            color: #999;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .producto-descripcion {
            color: #666;
            font-size: 13px;
            margin-bottom: 10px;
            line-height: 1.4;
            min-height: 40px;
            max-height: 50px;
            overflow: hidden;
        }

        .producto-precio {
            color: #667eea;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .producto-stock {
            color: #27ae60;
            font-size: 12px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .producto-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .cantidad-input {
            width: 60px;
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            text-align: center;
            font-size: 14px;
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
            flex: 1;
        }

        .btn:hover {
            background: #764ba2;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 13px;
        }

        .sin-productos {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 10px;
            color: #999;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: flex-end;
            align-items: flex-start;
        }

        .modal.active {
            display: flex;
        }

        .modal-carrito {
            background: white;
            width: 100%;
            max-width: 400px;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.2);
            margin-top: 60px;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 20px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
        }

        .modal-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        .modal-footer {
            padding: 20px;
            border-top: 2px solid #eee;
            flex-shrink: 0;
            overflow-y: auto;
            max-height: 50%;
        }

        .carrito-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-bottom: 1px solid #eee;
            align-items: flex-start;
        }

        .carrito-item-imagen {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            background: #f0f0f0;
            flex-shrink: 0;
        }

        .carrito-item-info {
            flex: 1;
        }

        .carrito-item-nombre {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .carrito-item-precio {
            color: #667eea;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .carrito-item-cantidad {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-bottom: 8px;
            font-size: 12px;
        }

        .carrito-item-cantidad input {
            width: 50px;
            padding: 4px;
            border: 1px solid #e0e0e0;
            border-radius: 3px;
            text-align: center;
            font-size: 12px;
        }

        .carrito-item-subtotal {
            font-weight: 600;
            color: #333;
            font-size: 13px;
        }

        .carrito-item-eliminar {
            background: #dc3545;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 11px;
            margin-top: 5px;
        }

        .carrito-item-eliminar:hover {
            background: #c82333;
        }

        .carrito-vacio {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .carrito-resumen {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .carrito-total-label {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            margin-bottom: 8px;
            color: #666;
        }

        .carrito-total {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            font-weight: 600;
            color: #333;
            padding-top: 8px;
            border-top: 2px solid #ddd;
        }

        .checkout-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-bottom: 10px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            padding: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 13px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        /* Estilos para Mis Pedidos */
        .pedidos-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .pedido-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .pedido-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }

        .pedido-id {
            font-weight: 600;
            font-size: 16px;
            color: #333;
        }

        .pedido-fecha {
            color: #999;
            font-size: 13px;
        }

        .pedido-estado {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .pedido-estado.completada {
            background: #d4edda;
            color: #155724;
        }

        .pedido-estado.pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .pedido-estado.entregada {
            background: #cfe2ff;
            color: #084298;
        }

        .pedido-estado.cancelada {
            background: #f8d7da;
            color: #721c24;
        }

        .pedido-items {
            margin-bottom: 15px;
        }

        .pedido-item {
            display: flex;
            gap: 12px;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 5px;
            margin-bottom: 10px;
            align-items: flex-start;
        }

        .pedido-item-imagen {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }

        .pedido-item-info {
            flex: 1;
            font-size: 13px;
        }

        .pedido-item-nombre {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .pedido-item-cantidad {
            color: #999;
            margin-bottom: 3px;
        }

        .pedido-item-precio {
            color: #667eea;
            font-weight: 600;
        }

        .pedido-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 2px solid #eee;
        }

        .pedido-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
            font-size: 13px;
        }

        .pedido-info-label {
            color: #999;
        }

        .pedido-total {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .sin-pedidos {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 10px;
            color: #999;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .navbar-left {
                width: 100%;
                flex-direction: column;
            }

            .search-bar {
                max-width: 100%;
            }

            .productos-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }

            .modal-carrito {
                max-width: 100%;
            }

            .tabs-navbar {
                flex-wrap: wrap;
                padding: 10px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-left">
            <h1>🛒 Tienda</h1>
            <form method="GET" action="" class="search-bar">
                <input type="text" name="buscar" placeholder="Buscar productos..." value="<?php echo htmlspecialchars($busqueda); ?>">
                <input type="hidden" name="tab" value="tienda">
                <button type="submit">Buscar</button>
                <?php if (!empty($busqueda)): ?>
                    <a href="tienda.php?tab=tienda" style="color: white; text-decoration: none; padding: 8px 15px; background: rgba(255, 255, 255, 0.2); border-radius: 5px; border: 1px solid white;">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="navbar-right">
            <div class="user-info">
                <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
                <a href="../auth/logout.php">Cerrar Sesión</a>
            </div>
            <div class="carrito-icon" onclick="abrirCarrito()">
                🛍️
                <?php if ($carrito_count > 0): ?>
                    <div class="carrito-badge"><?php echo $carrito_count; ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="tabs-navbar">
        <a href="tienda.php?tab=tienda" class="tab-link <?php echo $tab_actual === 'tienda' ? 'active' : ''; ?>">📦 Tienda</a>
        <a href="tienda.php?tab=pedidos" class="tab-link <?php echo $tab_actual === 'pedidos' ? 'active' : ''; ?>">📋 Mis Pedidos</a>
    </div>

    <div class="container">
        <?php if ($mensaje): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <div id="tienda" class="tab-content <?php echo $tab_actual === 'tienda' ? 'active' : ''; ?>">
            <?php if (!empty($busqueda)): ?>
                <div style="margin-bottom: 20px; color: #666;">
                    Mostrando resultados para: <strong><?php echo htmlspecialchars($busqueda); ?></strong> (<?php echo count($productos); ?> productos encontrados)
                </div>
            <?php endif; ?>

            <?php if (count($productos) > 0): ?>
                <div class="productos-grid">
                    <?php foreach ($productos as $producto): ?>
                        <div class="producto-card">
                            <img src="<?php echo !empty($producto['imagen_url']) ? htmlspecialchars($producto['imagen_url']) : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22250%22 height=%22200%22%3E%3Crect fill=%22%23f0f0f0%22 width=%22250%22 height=%22200%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23999%22%3ESin imagen%3C/text%3E%3C/svg%3E'; ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>" class="producto-imagen" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22250%22 height=%22200%22%3E%3Crect fill=%22%23f0f0f0%22 width=%22250%22 height=%22200%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23999%22%3EError en imagen%3C/text%3E%3C/svg%3E'">
                            <div class="producto-info">
                                <div class="producto-nombre"><?php echo htmlspecialchars($producto['nombre']); ?></div>
                                <div class="producto-categoria"><?php echo htmlspecialchars($producto['categoria']); ?></div>
                                <div class="producto-descripcion"><?php echo htmlspecialchars(substr($producto['descripcion'], 0, 60)); ?>...</div>
                                <div class="producto-precio">$<?php echo number_format($producto['precio'], 2); ?></div>
                                <div class="producto-stock">📦 <?php echo $producto['cantidad_stock']; ?> en stock</div>
                                <form method="POST" action="" class="producto-form">
                                    <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
                                    <input type="number" name="cantidad" min="1" max="<?php echo $producto['cantidad_stock']; ?>" value="1" class="cantidad-input">
                                    <button type="submit" name="agregar_carrito" class="btn btn-small">Agregar</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sin-productos">
                    <p style="font-size: 18px; margin-bottom: 10px;">😔 No hay productos disponibles</p>
                    <?php if (!empty($busqueda)): ?>
                        <p>Intenta con otras palabras clave o <a href="tienda.php?tab=tienda" style="color: #667eea;">ve todos los productos</a></p>
                    <?php else: ?>
                        <p>Por favor, intenta más tarde</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="pedidos" class="tab-content <?php echo $tab_actual === 'pedidos' ? 'active' : ''; ?>">
            <h2 style="margin-bottom: 20px;">📋 Mis Pedidos</h2>

            <?php if (count($mis_compras) > 0): ?>
                <div class="pedidos-container">
                    <?php foreach ($mis_compras as $compra): ?>
                        <?php $detalles = obtener_detalles_compra($conexion, $compra['id']); ?>
                        <div class="pedido-card">
                            <div class="pedido-header">
                                <div>
                                    <div class="pedido-id">Pedido #<?php echo $compra['id']; ?></div>
                                    <div class="pedido-fecha"><?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?></div>
                                </div>
                                <span class="pedido-estado <?php echo $compra['estado']; ?>"><?php echo ucfirst($compra['estado']); ?></span>
                            </div>

                            <div class="pedido-items">
                                <?php foreach ($detalles as $detalle): ?>
                                    <div class="pedido-item">
                                        <img src="<?php echo !empty($detalle['imagen_url']) ? htmlspecialchars($detalle['imagen_url']) : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22%3E%3Crect fill=%22%23f0f0f0%22 width=%2260%22 height=%2260%22/%3E%3C/svg%3E'; ?>" alt="<?php echo htmlspecialchars($detalle['nombre']); ?>" class="pedido-item-imagen" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22%3E%3Crect fill=%22%23f0f0f0%22 width=%2260%22 height=%2260%22/%3E%3C/svg%3E'">
                                        <div class="pedido-item-info">
                                            <div class="pedido-item-nombre"><?php echo htmlspecialchars($detalle['nombre']); ?></div>
                                            <div class="pedido-item-cantidad">Cantidad: <?php echo $detalle['cantidad']; ?></div>
                                            <div class="pedido-item-precio">$<?php echo number_format($detalle['precio_unitario'], 2); ?> c/u</div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="pedido-footer">
                                <div class="pedido-info">
                                    <div class="pedido-info-label">Método de pago: <?php echo htmlspecialchars($compra['metodo_pago']); ?></div>
                                    <div class="pedido-info-label">Envío a: <?php echo htmlspecialchars($compra['direccion_envio']); ?></div>
                                </div>
                                <div class="pedido-total">$<?php echo number_format($compra['total'], 2); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sin-pedidos">
                    <p style="font-size: 18px; margin-bottom: 10px;">📭 Aún no tienes pedidos</p>
                    <p><a href="tienda.php?tab=tienda" style="color: #667eea;">Comienza a comprar</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="modalCarrito" class="modal">
        <div class="modal-carrito">
            <div class="modal-header">
                <span>🛍️ Mi Carrito</span>
                <button class="modal-close" onclick="cerrarCarrito()">✕</button>
            </div>

            <div class="modal-body">
                <?php if (count($carrito_productos) > 0): ?>
                    <?php foreach ($carrito_productos as $item): ?>
                        <div class="carrito-item">
                            <img src="<?php echo !empty($item['imagen_url']) ? htmlspecialchars($item['imagen_url']) : 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2280%22%3E%3Crect fill=%22%23f0f0f0%22 width=%2280%22 height=%2280%22/%3E%3C/svg%3E'; ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>" class="carrito-item-imagen" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2280%22%3E%3Crect fill=%22%23f0f0f0%22 width=%2280%22 height=%2280%22/%3E%3C/svg%3E'">
                            <div class="carrito-item-info">
                                <div class="carrito-item-nombre"><?php echo htmlspecialchars($item['nombre']); ?></div>
                                <div class="carrito-item-precio">$<?php echo number_format($item['precio'], 2); ?></div>
                                <div class="carrito-item-cantidad">
                                    <span>Cantidad:</span>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="producto_id" value="<?php echo $item['id']; ?>">
                                        <input type="number" name="cantidad" value="<?php echo $item['cantidad']; ?>" min="1" onchange="this.form.submit();">
                                        <input type="hidden" name="actualizar_carrito" value="1">
                                    </form>
                                </div>
                                <div class="carrito-item-subtotal">Subtotal: $<?php echo number_format($item['subtotal'], 2); ?></div>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="producto_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="eliminar_carrito" class="carrito-item-eliminar">Eliminar</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="carrito-vacio">
                        <p style="font-size: 16px; margin-bottom: 10px;">Tu carrito está vacío</p>
                        <p style="font-size: 12px;">Agrega productos para comenzar</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (count($carrito_productos) > 0): ?>
                <div class="modal-footer">
                    <div class="carrito-resumen">
                        <div class="carrito-total-label">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($carrito_total, 2); ?></span>
                        </div>
                        <div class="carrito-total-label">
                            <span>Envío:</span>
                            <span>$0.00</span>
                        </div>
                        <div class="carrito-total">
                            <span>Total:</span>
                            <span>$<?php echo number_format($carrito_total, 2); ?></span>
                        </div>
                    </div>

                    <div class="checkout-form">
                        <div class="form-group">
                            <label for="direccion">Dirección de Envío</label>
                            <input type="text" id="direccion" name="direccion_envio" placeholder="Tu dirección..." required>
                        </div>
                        
                        <div id="paypal-button-container" style="margin-top: 10px;"></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function abrirCarrito() {
            document.getElementById('modalCarrito').classList.add('active');
        }

        function cerrarCarrito() {
            document.getElementById('modalCarrito').classList.remove('active');
        }

        document.getElementById('modalCarrito').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarCarrito();
            }
        });

        // 3. INTEGRACIÓN DE JAVASCRIPT PARA EL BOTÓN DE PAYPAL
        <?php if (count($carrito_productos) > 0): ?>
        paypal.Buttons({
            // Estilo visual del botón
            style: {
                layout: 'vertical',
                color:  'blue',
                shape:  'rect',
                label:  'paypal'
            },
            
            // Validación previa: Asegurarse de que el usuario ingresó la dirección
            onClick: function(data, actions) {
                const direccion = document.getElementById('direccion').value.trim();
                if (!direccion) {
                    alert('Por favor, ingresa una dirección de envío antes de continuar.');
                    return actions.reject(); // Cancela la apertura de la ventana de PayPal
                }
                return actions.resolve();
            },

            // Crear la transacción con el valor real del carrito
            createOrder: function(data, actions) {
                return actions.order.create({
                    purchase_units: [{
                        amount: {
                            value: '<?php echo number_format($carrito_total, 2, ".", ""); ?>' // Formato correcto de números decimales para PayPal
                        }
                    }]
                });
            },

            // Transacción aprobada por el cliente
            onApprove: function(data, actions) {
                return actions.order.capture().then(function(details) {
                    const direccionEnvio = document.getElementById('direccion').value;
                    
                    // Enviamos los datos mediante Fetch API a tu script backend para guardar el pedido en la base de datos
                    fetch('', { // Deja vacío si se procesa en el mismo archivo o pon la URL correspondiente (ej: 'procesar_pago.php')
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            'confirmar_compra': '1',
                            'direccion_envio': direccionEnvio,
                            'metodo_pago': 'PayPal (' + details.payer.email_address + ')',
                            'paypal_order_id': data.orderID
                        })
                    }).then(response => {
                        // Recargar la página para limpiar el carrito y mostrar los mensajes correspondientes
                        window.location.href = "tienda.php?tab=pedidos";
                    });
                });
            },

            // Manejo de errores o cancelaciones
            onError: function(err) {
                console.error('Error en la pasarela de PayPal: ', err);
                alert('Ocurrió un error al procesar el pago con PayPal. Inténtalo de nuevo.');
            }
        }).render('#paypal-button-container');
        <?php endif; ?>
    </script>
</body>
</html>