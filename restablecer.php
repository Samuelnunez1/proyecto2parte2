 <?php
require "conexion.php";
$mensaje = "";

// Verificar que el token y el correo estén en la URL
if (isset($_GET["token"])) {
    $token = $_GET["token"];

    // Buscar el usuario con el token y la expiración válida
    $sql = "SELECT * FROM usuarios WHERE token_recuperacion = ? AND expiracion_token > NOW()";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $usuario = $res->fetch_assoc();

        // Si se recibe el POST con la nueva contraseña
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $nueva = $_POST["nueva_contrasena"];
            
            // Validar que la nueva contraseña tenga al menos 8 caracteres
            if (strlen($nueva) >= 8) {
                // Hashear la nueva contraseña
                $nueva_contrasena_hash = password_hash($nueva, PASSWORD_BCRYPT);
                
                // Actualizar la contraseña en la base de datos
                $update = $conn->prepare("UPDATE usuarios SET contrasena = ?, token_recuperacion = NULL, expiracion_token = NULL WHERE correo = ?");
                $update->bind_param("ss", $nueva_contrasena_hash, $usuario["correo"]);
                $update->execute();

                // Mensaje de éxito y redirección a la página principal (index.php)
                $mensaje = "Contraseña restablecida correctamente. Redirigiendo a la página de inicio...";

                // Redirección automática después de 2 segundos
                header("refresh:2;url=index.php");
                exit(); // Detener la ejecución del script
            } else {
                $mensaje = "La contraseña debe tener al menos 8 caracteres.";
            }
        }
    } else {
        $mensaje = "El enlace es inválido o ha expirado.";
    }
} else {
    $mensaje = "Token no proporcionado.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Restablecer Contraseña</title>
    <style>
        body {
            background: linear-gradient(to right, #1e3c72, #2a5298);
            font-family: Arial, sans-serif;
            display: flex;
            height: 100vh;
            justify-content: center;
            align-items: center;
        }

        .form-container {
            background-color: #fff;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
            text-align: center;
            width: 350px;
        }

        .form-container input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-top: 15px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }

        .form-container input[type="submit"] {
            margin-top: 20px;
            width: 100%;
            padding: 12px;
            background-color: #1e3c72;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }

        .form-container input[type="submit"]:hover {
            background-color: #2a5298;
        }

        .message {
            margin-top: 15px;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Restablecer Contraseña</h2>
        <?php if (!empty($mensaje) && $_SERVER["REQUEST_METHOD"] !== "POST") {
            echo "<div class='message'>$mensaje</div>";
        } ?>
        <?php if (empty($mensaje) || strpos($mensaje, 'restablecida') === false): ?>
        <form method="post">
            <input type="password" name="nueva_contrasena" placeholder="Nueva contraseña" required>
            <input type="submit" value="Actualizar contraseña">
        </form>
        <?php endif; ?>
        <?php if (!empty($mensaje) && $_SERVER["REQUEST_METHOD"] === "POST") {
            echo "<div class='message'>$mensaje</div>";
        } ?>
    </div>
</body>
</html>