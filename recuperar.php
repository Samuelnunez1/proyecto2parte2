 <?php
require "conexion.php";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = trim($_POST["correo"]);

    // Buscar si el correo existe
    $sql = "SELECT * FROM usuarios WHERE correo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        $token = bin2hex(random_bytes(16)); // Genera un token aleatorio
        $expira = date("Y-m-d H:i:s", strtotime("+1 hour")); // La expiración del token

        // Guardar el token y la expiración
        $update = $conn->prepare("UPDATE usuarios SET token_recuperacion = ?, expiracion_token = ? WHERE correo = ?");
        $update->bind_param("sss", $token, $expira, $correo);
        $update->execute();

        // Enlace de recuperación de contraseña
        $link = "http://localhost/restablecer.php?token=$token"; // Asegúrate de usar el dominio correcto si es en producción

        // Redirección automática a la página de restablecimiento de contraseña
        header("Location: restablecer.php?token=$token"); // Esto redirige al usuario directamente

        // Salir del script para evitar que se siga ejecutando
        exit;
    } else {
        $mensaje = "El correo no está registrado.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Recuperar Contraseña</title>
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

        .form-container input[type="email"] {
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
        <h2>Recuperar Contraseña</h2>
        <form method="post">
            <input type="email" name="correo" placeholder="Ingresa tu correo" required>
            <input type="submit" value="Enviar enlace">
        </form>
        <?php if (!empty($mensaje)) echo "<div class='message'>$mensaje</div>"; ?>
    </div>
</body>
</html>