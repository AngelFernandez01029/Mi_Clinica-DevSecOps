<?php
session_start();
require_once '../config/db.php';
require_once '../models/Medico.php';
require_once '../models/Horario.php';
require_once '../models/Cita.php';
require_once '../models/Paciente.php';
date_default_timezone_set('America/Panama');
// Solo personal puede acceder
if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'personal') {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$medicoModel = new Medico($conn);
$horarioModel = new Horario($conn);
$citaModel = new Cita($conn);
$pacienteModel = new Paciente($conn);

// Obtener mes y año para mostrar en calendario, por defecto mes actual
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');
$anio = isset($_GET['anio']) ? (int)$_GET['anio'] : (int)date('Y');

// Validar mes y año
if ($mes < 1) {
    $mes = 12;
    $anio--;
} elseif ($mes > 12) {
    $mes = 1;
    $anio++;
}

// Variables para formulario
$cedulaPaciente = $_POST['cedulaPaciente'] ?? '';
$diaSeleccionado = $_POST['dia'] ?? '';
$especialidadSeleccionada = $_POST['especialidad'] ?? '';
$medicoSeleccionado = $_POST['medico'] ?? '';
$horaSeleccionada = $_POST['hora'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';
$mensaje = '';
$error = '';

// Obtener especialidades únicas usando modelo
$especialidades = $medicoModel->obtenerEspecialidades();

// Obtener médicos, opcionalmente filtrados por especialidad usando modelo
$medicos = [];
if ($especialidadSeleccionada) {
    $medicos = $medicoModel->obtenerPorEspecialidad($especialidadSeleccionada);
}

// Función para obtener nombre del día en español
function nombreDiaEsp($fecha)
{
    $dias = [
        'Monday' => 'Lunes',
        'Tuesday' => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sábado',
        'Sunday' => 'Domingo'
    ];
    $nombreIngles = date('l', strtotime($fecha));
    return $dias[$nombreIngles] ?? '';
}

// Función para generar franjas horarias de 30 minutos
function generarFranjasHorarias($horaInicio, $horaFin)
{
    $franjas = [];
    $inicio = strtotime($horaInicio);
    $fin = strtotime($horaFin);
    for ($t = $inicio; $t < $fin; $t += 1800) { // 30 minutos
        $franjas[] = date('H:i:s', $t);
    }
    return $franjas;
}

// Obtener franjas horarias disponibles para médico y día seleccionado
$franjasDisponibles = [];
if ($medicoSeleccionado && $diaSeleccionado) {
    $nombreDia = nombreDiaEsp($diaSeleccionado);

    // Obtener horarios activos para médico y día usando método filtrado por día
    $horarios = $horarioModel->getHorasDisponibles($medicoSeleccionado, $nombreDia);

    // Obtener citas agendadas para médico y día
    $citasAgendadas = $citaModel->obtenerHorasAgendadas($medicoSeleccionado, $diaSeleccionado);

    // Generar franjas disponibles excluyendo citas agendadas
    $franjasTemp = [];
    foreach ($horarios as $horario) {
        $franjas = generarFranjasHorarias($horario['horaInicio'], $horario['horaFin']);
        foreach ($franjas as $franja) {
            if (!in_array($franja, $citasAgendadas)) {
                $franjasTemp[$franja] = true;
            }
        }
    }
    $franjasDisponibles = array_keys($franjasTemp);
}

// Manejar envío del formulario para agendar cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agendar'])) {
    if (!$cedulaPaciente || !$medicoSeleccionado || !$diaSeleccionado || !$horaSeleccionada) {
        $error = "Por favor complete todos los campos requeridos, incluyendo la cédula del paciente.";
    } else {
        // Validar paciente por cédula
        $idPaciente = $pacienteModel->obtenerIdPorCedula($cedulaPaciente);
        if (!$idPaciente) {
            $error = "No se encontró un paciente con la cédula proporcionada.";
        } else {
            // Validar disponibilidad
            if (!in_array($horaSeleccionada, $franjasDisponibles)) {
                $error = "La hora seleccionada no está disponible.";
            } else {
                $idMedico = $medicoSeleccionado;
                if ($citaModel->crear($idPaciente, $idMedico, $diaSeleccionado, $horaSeleccionada, $descripcion)) {
                    $mensaje = "Cita agendada exitosamente para el paciente con cédula $cedulaPaciente el $diaSeleccionado a las " . substr($horaSeleccionada, 0, 5) . ".";
                    // Limpiar campos
                    $cedulaPaciente = '';
                    $medicoSeleccionado = '';
                    $diaSeleccionado = '';
                    $horaSeleccionada = '';
                    $descripcion = '';
                    $franjasDisponibles = [];
                } else {
                    $error = "Error al agendar la cita. Intente nuevamente.";
                }
            }
        }
    }
}

// Función para generar calendario
function generarCalendario($mes, $anio)
{
    $primerDia = new DateTime("$anio-$mes-01");
    $numDias = (int)$primerDia->format('t');
    $diaSemanaPrimerDia = (int)$primerDia->format('N');

    $calendario = [];

    for ($i = 1; $i < $diaSemanaPrimerDia; $i++) {
        $calendario[] = null;
    }

    for ($dia = 1; $dia <= $numDias; $dia++) {
        $calendario[] = $dia;
    }

    while (count($calendario) % 7 !== 0) {
        $calendario[] = null;
    }

    return $calendario;
}

$calendarioMes = generarCalendario($mes, $anio);

// Función para obtener fecha completa
function obtenerFechaCompleta($anio, $mes, $dia)
{
    return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
}
?>
