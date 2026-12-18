<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
require_once '../config/db.php';
require_once '../models/Usuario.php';
require_once '../models/Paciente.php';
require_once '../models/Medico.php';
require_once '../models/Personal.php';
date_default_timezone_set('America/Panama');
$error = null;
$success = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $db = new Database();
    $conn = $db->getConnection();
    $usuario = new Usuario($conn);

    $correo = trim((string)($_POST['correo'] ?? ''));
    $contrasena = (string)($_POST['contrasena'] ?? '');
    $requestedRol = $_POST['rol'] ?? 'paciente';
    $isStaffSession = isset($_SESSION['user']) && ($_SESSION['user']['rol'] ?? '') === 'personal';
    $allowedRoles = $isStaffSession ? ['paciente', 'medico', 'personal'] : ['paciente'];
    $rol = in_array($requestedRol, $allowedRoles, true) ? $requestedRol : 'paciente';

    if ($rol === 'paciente') {
        $nombre = $_POST['nombre'] ?? null;
        $cedula = $_POST['cedula'] ?? null;
        $telefono = $_POST['telefono'] ?? null;
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? null;
        $sexo = $_POST['sexo'] ?? null;
        $metodoRegistro = $_POST['metodoRegistro'] ?? 'online';
        if (isset($_SESSION['user']) && $_SESSION['user']['rol'] === 'personal') {
            $personal = new Personal($conn);
            $idPersonal = $personal->obtenerPoridUser($_SESSION['user']['idUsuario']);
        }

        if (empty($nombre) || empty($cedula) || empty($telefono) || empty($fecha_nacimiento) || empty($sexo)) {
            $error = "Por favor complete todos los campos para paciente.";
        }
    } elseif ($rol === 'medico') {
        $nombre = $_POST['nombre'] ?? null;
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? null;
        $sexo = $_POST['sexo'] ?? null;
        $telefono = $_POST['telefono'] ?? null;
        $especialidad = $_POST['especialidad'] ?? '';

        if (empty($nombre) || empty($fecha_nacimiento) || empty($sexo) || empty($telefono) || empty($especialidad)) {
            $error = "Por favor complete todos los campos para médico.";
        }
    }

    if (!$error) {
        $existe = $usuario->existeCorreo($correo);
        if ($existe) {
            $error = "El correo ya está registrado.";
        } else {
            $idUsuario = $usuario->registrar($correo, $contrasena, $rol);
            if ($idUsuario) {
                if ($rol === 'paciente') {
                    $paciente = new Paciente($conn);
                    $paciente->registrarPaciente($idUsuario, $nombre, $cedula, $telefono, $fecha_nacimiento, $sexo, $metodoRegistro, $idPersonal);
                } elseif ($rol === 'medico') {
                    $medico = new Medico($conn);
                    $medico->registrarMedico($idUsuario, $nombre, $fecha_nacimiento, $sexo, $telefono, $especialidad);
                }

                $_SESSION['alertMessage'] = "Registro exitoso. Puede iniciar sesión ahora.";
                if (isset($_SESSION['user']) && $_SESSION['user']['rol'] === 'personal') {
                    header("Location: ../controls\DashboardPersonalController.php");
                } else {
                    header("Location: ../views/registro.php");
                }
                exit();
            } else {
                $error = "Error al registrar. Intente nuevamente.";
            }
        }
    }
}
