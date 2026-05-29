<?php
session_start();

// Obtener la ruta correcta hacia el archivo de conexión
$dir = dirname(dirname(__FILE__));
require_once $dir . '/config/conexion.php';

// Verificar que la conexión existe
if (!isset($conexion) || $conexion->connect_error) {
    die("Error de conexión a la base de datos");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $contraseña = isset($_POST['contraseña']) ? $_POST['contraseña'] : '';

    if (empty($usuario) || empty($contraseña)) {
        $error = 'Por favor completa todos los campos';
    } else {
        // Primero intentar validar como administrador
        $sql_admin = "SELECT id, nombre_usuario, email, contraseña, nombre_completo, rol FROM administradores WHERE nombre_usuario = ?";
        
        if ($stmt_admin = $conexion->prepare($sql_admin)) {
            $stmt_admin->bind_param('s', $usuario);
            $stmt_admin->execute();
            $resultado_admin = $stmt_admin->get_result();

            if ($resultado_admin->num_rows > 0) {
                $fila = $resultado_admin->fetch_assoc();
                // Comparar contraseña directamente
                if ($contraseña == $fila['contraseña']) {
                    $_SESSION['id'] = $fila['id'];
                    $_SESSION['nombre'] = $fila['nombre_completo'];
                    $_SESSION['usuario'] = $fila['nombre_usuario'];
                    $_SESSION['rol'] = $fila['rol'];
                    $_SESSION['tipo'] = 'admin';
                    
                    // Actualizar último acceso
                    $sql_update = "UPDATE administradores SET ultimo_acceso = NOW() WHERE id = ?";
                    if ($stmt_update = $conexion->prepare($sql_update)) {
                        $stmt_update->bind_param('i', $fila['id']);
                        $stmt_update->execute();
                        $stmt_update->close();
                    }
                    
                    header('Location: ../admin/dashboard.php');
                    exit();
                } else {
                    $error = 'Usuario o contraseña incorrectos';
                }
                $stmt_admin->close();
            } else {
                // Si no es administrador, validar como usuario (cliente)
                $sql_usuario = "SELECT id, nombre, email, contraseña FROM usuarios WHERE email = ?";
                
                if ($stmt_usuario = $conexion->prepare($sql_usuario)) {
                    $stmt_usuario->bind_param('s', $usuario);
                    $stmt_usuario->execute();
                    $resultado_usuario = $stmt_usuario->get_result();

                    if ($resultado_usuario->num_rows > 0) {
                        $fila = $resultado_usuario->fetch_assoc();
                        // Comparar contraseña directamente
                        if ($contraseña == $fila['contraseña']) {
                            $_SESSION['id'] = $fila['id'];
                            $_SESSION['nombre'] = $fila['nombre'];
                            $_SESSION['email'] = $fila['email'];
                            $_SESSION['tipo'] = 'usuario';
                            
                            header('Location: ../usuario/tienda.php');
                            exit();
                        } else {
                            $error = 'Usuario o contraseña incorrectos';
                        }
                    } else {
                        $error = 'Usuario o contraseña incorrectos';
                    }
                    $stmt_usuario->close();
                } else {
                    $error = 'Error en la consulta: ' . $conexion->error;
                }
            }
        } else {
            $error = 'Error en la consulta: ' . $conexion->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tienda</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 400px;
            padding: 40px;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .btn:hover {
            background: #764ba2;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .info-text {
            text-align: center;
            color: #666;
            font-size: 13px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛒 Tienda</h1>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="usuario">Usuario o Email</label>
                <input type="text" id="usuario" name="usuario" required placeholder="nombre_usuario o email">
            </div>

            <div class="form-group">
                <label for="contraseña">Contraseña</label>
                <input type="password" id="contraseña" name="contraseña" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn">Iniciar Sesión</button>

            <div class="info-text">
                El sistema detectará automáticamente si eres cliente o administrador
            </div>

            <div class="register-link">
                ¿No tienes cuenta? <a href="../usuario/registro.php">Regístrate aquí</a>
            </div>
        </form>
    </div>
</body>
</html>