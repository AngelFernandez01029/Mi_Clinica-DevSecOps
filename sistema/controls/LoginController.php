<?php
session_start();
require_once '../config/db.php';
require_once '../models/Usuario.php';

$error = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $db = new Database();
    $conn = $db->getConnection();
    $usuario = new Usuario($conn);

    $correo = $_POST['correo'];
    $contrasena = $_POST['contrasena'];

    $user = $usuario->login($correo, $contrasena);
if ($user) {
    $_SESSION['user'] = [
        'idUsuario' => $user['idUsuario'],
        'correo' => $user['correo'],
        'rol' => $user['rol']
    ];
    if ($user['rol'] === 'paciente') {
        header("Location: dashboard_paciente.php");
    } elseif ($user['rol'] === 'medico') {
        header("Location: ../controls/DashboardMedicoController.php");
    } elseif ($user['rol'] === 'personal') {
        header("Location: ../controls/DashboardPersonalController.php");
    } else {
        // Default redirect if role is unknown
        header("Location: index.php");
    }
    exit();
} else {
    $error = "Correo o contraseña incorrectos.";
}
}
?>
