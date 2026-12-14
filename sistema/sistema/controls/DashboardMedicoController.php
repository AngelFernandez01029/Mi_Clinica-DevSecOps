<?php
session_start();
require_once '../config/db.php';
require_once '../models/Medico.php';
require_once '../models/Paciente.php';
require_once '../models/Cita.php';
require_once '../models/Consulta.php';
require_once '../models/Receta.php';
require_once '../models/Documento.php';
require_once '../models/Horario.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'medico') {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$medicoModel = new Medico($conn);
$pacienteModel = new Paciente($conn);
$citaModel = new Cita($conn);
$consultaModel = new Consulta($conn);
$recetaModel = new Receta($conn);
$documentoModel = new Documento($conn);
$horarioModel = new Horario($conn);

$idUser = $_SESSION['user']['idUsuario'] ?? null;
$medico = $medicoModel->obtenerPorIdUser($idUser);
if (!$medico) {
    echo "Medico no encontrado.";
    echo '<pre>';
    var_dump($_SESSION);
    echo '</pre>';
    exit();
}

// Obtener las citas pendientes para hoy y esta semana
date_default_timezone_set('America/Panama');
$today = date('Y-m-d');
$startWeek = date('Y-m-d', strtotime('+1 day'));
$weekEnd = date('Y-m-d', strtotime('+7 days'));

$pendientesHoy = $citaModel->obtenerPorMedicoFecha($medico["idMedico"], $today);
$pendientesSemana = $citaModel->obtenerPorMedicoRangoFechas($medico["idMedico"], $startWeek, $weekEnd);

// presentar las citas con el id paciente_nombre para mantener consistencia con la vista

foreach ($pendientesHoy as &$cita) {
    if (isset($cita['paciente_nombre'])) {
        $cita['nombrePaciente'] = $cita['paciente_nombre'];
    }
}
unset($cita);

foreach ($pendientesSemana as &$cita) {
    if (isset($cita['paciente_nombre'])) {
        $cita['nombrePaciente'] = $cita['paciente_nombre'];
    }
}
unset($cita);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['registrar_consulta'])) {
        $idCita = $_POST['idCitaConsulta'] ?? null;
        $diagnostico = $_POST['diagnostico'] ?? '';
        $tratamiento = $_POST['tratamiento'] ?? '';
        $observaciones = $_POST['observaciones'] ?? '';
        $presion = $_POST['presion'] ?? null;
        $temperatura = $_POST['temperatura'] ?? null;
        $peso = $_POST['peso'] ?? null;
        $altura = $_POST['altura'] ?? null;

        if ($idCita) {
            // Preparar la data para registrar la consulta
            $consultaData = [
                'fecha' => date('Y-m-d H:i:s'),
                'motivo' => $_POST['motivo'] ?? '',
                'idPaciente' => null,
                'idCita' => $idCita,
                'idMedico' => $medico['idMedico'],
                'diagnostico' => $diagnostico,
                'tratamiento' => $tratamiento,
                'observaciones' => $observaciones,
                'presion' => $presion,
                'temperatura' => $temperatura,
                'peso' => $peso,
                'altura' => $altura
            ];

            // Obtener idPaciente y motivo desde la cita
            $cita = $citaModel->obtenerPorId($idCita);
            if ($cita) {
                $consultaData['idPaciente'] = $cita['idPaciente'];
                $consultaData['motivo'] = $_POST['motivo'] ?? $cita['descripcion'] ?? '';
            }

            // Registrar consulta
            $idConsulta = $consultaModel->registrarConsulta($consultaData);

            // Actualizar estado de cita
            $citaModel->actualizarEstado($idCita, 'confirmada');

            $_SESSION['alertMessage'] = "Consulta registrada exitosamente.";
            $_SESSION['alertType'] = "success";
            header("Location: ../controls/DashboardMedicoController.php?section=registrar-consulta");
            exit();
        }
    }

    if (isset($_POST['cambiar_estado_cita'])) {
        $idCita = $_POST['idCita'] ?? null;
        $nuevoEstado = $_POST['nuevoEstado'] ?? null;

        if ($idCita && $nuevoEstado) {
            $citaModel->actualizarEstado($idCita, $nuevoEstado);
            $_SESSION['alertMessage'] = "Estado de la cita actualizado correctamente.";
            $_SESSION['alertType'] = "success";
            header("Location: ../controls/DashboardMedicoController.php?section=citas");
            exit();
        } else {
            $_SESSION['alertMessage'] = "Error al actualizar el estado de la cita.";
            $_SESSION['alertType'] = "danger";
            header("Location: ../controls/DashboardMedicoController.php?section=citas");
            exit();
        }
    }

    if (isset($_POST['registrar_receta'])) {
        $idConsultaReceta = $_POST['idConsultaReceta'] ?? null;
        $observacionesReceta = $_POST['observacionesReceta'] ?? '';

        if ($idConsultaReceta) {
            // Obtener consulta para idPaciente e idMedico
            $consulta = $consultaModel->obtenerPorId($idConsultaReceta);
            if ($consulta) {
                $recetaData = [
                    'fecha' => date('Y-m-d'),
                    'idPaciente' => $consulta['idPaciente'],
                    'idMedico' => $consulta['idMedico'],
                    'observaciones' => $observacionesReceta,
                    'idConsulta' => $idConsultaReceta
                ];

            // Registrar receta
            $idReceta = $recetaModel->crearReceta($recetaData);
            $_SESSION['alertMessage'] = "Receta registrada exitosamente.";
            $_SESSION['alertType'] = "success";
            header("Location: ../controls/DashboardMedicoController.php?section=recetas");
            exit();
        }
    }
}

    if (isset($_POST['registrar_detallereceta'])) {
        $idRecetaDetalle = $_POST['idRecetaDetalle'] ?? null;
        $nombreMedicamento = $_POST['nombreMedicamento'] ?? '';
        $dosisMedicamento = $_POST['dosisMedicamento'] ?? '';
        $frecuenciaMedicamento = $_POST['frecuenciaMedicamento'] ?? '';
        $duracionMedicamento = $_POST['duracionMedicamento'] ?? '';
        $indicacionesMedicamento = $_POST['indicacionesMedicamento'] ?? '';

        if ($idRecetaDetalle && $nombreMedicamento) {
            // Registrar detalle receta
            $recetaModel->agregarDetalleReceta(
                $idRecetaDetalle,
                $nombreMedicamento,
                $dosisMedicamento,
                $frecuenciaMedicamento,
                $duracionMedicamento,
                $indicacionesMedicamento
            );

        
        }
    }
}

$fechaFiltro = $_GET['fecha'] ?? null;
$idPacienteFiltro = $_GET['idPaciente'] ?? null;
$cedulaFiltro = $_GET['cedula'] ?? null;

// Mostrar todas las consultas relacionadas al médico sin filtro para historial de consultas
$historialConsulta = $consultaModel->obtenerPorMedico($medico["idMedico"]);

// Filtrar consultas para summary cards solo del día actual
$consultasHoy = $consultaModel->obtenerPorMedico($medico["idMedico"], date('Y-m-d'), $idPacienteFiltro);

// Obtener documentos relacionados al médico
$documentos = $documentoModel->obtenerPorMedico($medico["idMedico"]);

// Obtener horario
$horario = $horarioModel->obtenerPorMedico($medico["idMedico"]);

// Calcular datos resumen adicionales
$pacientesAtendidos = count(array_unique(array_column($consultasHoy, 'idPaciente')));
$consultasRealizadas = count($consultasHoy);
$citasHoyCount = count($pendientesHoy);

// Obtener recetas para el medico
// Filtrar consultas para recetas solo del día actual
$consultasHoyParaRecetas = $consultaModel->obtenerPorMedico($medico["idMedico"], date('Y-m-d'));

$recetasHoy = $recetaModel->obtenerPorMedicoFecha($medico["idMedico"], date('Y-m-d'));

// Obtener recetas para el medico
$recetas = $recetaModel->obtenerPorMedico($medico["idMedico"]);

// Obtener historial de citas para el medico
$historialCitas = $citaModel->obtenerHistorialCitas($medico["idMedico"]);

// Manejar alertas para la vista
$alertMessage = null;
$alertType = null;

if (isset($_SESSION['alertMessage'])) {
    $alertMessage = $_SESSION['alertMessage'];
    $alertType = $_SESSION['alertType'] ?? 'success';
    unset($_SESSION['alertMessage']);
    unset($_SESSION['alertType']);
}

include '../views/dashboard_medico.php';
