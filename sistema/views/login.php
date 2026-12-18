<?php
require_once '../controls/LoginController.php';
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="../assets/css/login.css" />
    <title>Iniciar Sesión</title>

</head>
<body>
    <form method="POST" action="">
        <h2>Iniciar Sesión</h2>
        <input type="email" name="correo" required placeholder="Correo" />
        <input type="password" name="contrasena" required placeholder="Contraseña" />
        <button type="submit">Entrar</button>
        <?php
        if (isset($error)) {
            echo "<p style='color:red;'>" . htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') . "</p>";
        }
        ?>
    </form>
</body>
</html>
