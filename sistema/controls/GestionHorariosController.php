<?php
session_start();
require_once '../config/db.php';
require_once '../models/Horario.php';
require_once '../models/Medico.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['rol'] !== 'medico' && $_SESSION['user']['rol'] !== 'personal')) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$horarioModel = new Horario($conn);
$medicoModel = new Medico($conn);

$idMedico = ($_SESSION['user']['rol'] === 'medico') ? 
    $_SESSION['user']['idUsuario'] : 
    ($_GET['medico'] ?? null);

$mensaje = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['agregar_horario'])) {
        $data = [
            'idMedico' => $idMedico,
            'diaSemana' => $_POST['diaSemana'],
            'horaInicio' => $_POST['horaInicio'],
            'horaFin' => $_POST['horaFin'],
            'activo' => isset($_POST['activo'])
        ];
        
        if ($horarioModel->crear($data['idMedico'], $data['diaSemana'], $data['horaInicio'], $data['horaFin'], $data['activo'])) {
            $mensaje = "Horario agregado correctamente";
        } else {
            $error = "Error al agregar el horario";
        }
    }
    
    if (isset($_POST['cambiar_estado'])) {
        $horarioModel->actualizarEstado($_POST['idHorario'], $_POST['nuevo_estado']);
    }
}

$medico = $medicoModel->obtenerPorId($idMedico);
$horarios = $horarioModel->obtenerPorMedico($idMedico);
?>
