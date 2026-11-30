<?php
session_start();
require_once '../config/db.php';
require_once '../models/Consulta.php';
require_once '../models/Receta.php';
require_once '../models/Documento.php';
require_once '../models/Cita.php';
require_once '../models/Paciente.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['rol'], ['paciente', 'medico'])) {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$consultaModel = new Consulta($conn);
$recetaModel = new Receta($conn);
$documentoModel = new Documento($conn);
$citaModel = new Cita($conn);
$pacienteModel = new Paciente($conn);

$cedulaPaciente = $_GET['cedula'] ?? null;

if ($_SESSION['user']['rol'] === 'paciente') {
    // Paciente accede a su propio expediente
    $idUser = $_SESSION['user']['idUsuario'] ?? null;
    $idPaciente = $pacienteModel->obtenerIdPaciente($idUser);
    if (!$idPaciente) {
        echo "Paciente no encontrado.";
        exit();
    }
} elseif ($_SESSION['user']['rol'] === 'medico') {
    // Médico accede pasando cédula
    if (!$cedulaPaciente) {
        echo "No se proporcionó la cédula del paciente.";
        exit();
    }
    $paciente = $pacienteModel->obtenerPorCedula($cedulaPaciente);
    if (!$paciente) {
        echo "Paciente no encontrado con la cédula proporcionada.";
        exit();
    }
    $idPaciente = $paciente['idPaciente'];
} else {
    echo "Acceso no autorizado.";
    exit();
}

$consultas = $consultaModel->obtenerPorPaciente($idPaciente);
$recetas = $recetaModel->obtenerUltimasPorPaciente($idPaciente, 10);
$recetasConDetalles = [];
foreach ($recetas as $receta) {
    $detalles = $recetaModel->obtenerDetalles($receta['idReceta']);
    $recetasConDetalles[] = ['receta' => $receta, 'detalles' => $detalles];
}
$documentos = $documentoModel->obtenerPorPaciente($idPaciente);
$citas = $citaModel->listarPorPaciente($idPaciente);
?>
