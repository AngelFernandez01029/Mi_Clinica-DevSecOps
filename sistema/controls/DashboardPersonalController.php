<?php
session_start();
require_once '../config/db.php';
require_once '../models/Cita.php';
require_once '../models/Paciente.php';
require_once '../models/Medico.php';
require_once '../models/Usuario.php';
require_once '../models/Horario.php';

// Verificar sesión y rol
if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'personal') {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$citaModel = new Cita($conn);
$pacienteModel = new Paciente($conn);
$medicoModel = new Medico($conn);
$horarioModel = new Horario($conn);


// Función para sanitizar entradas
function sanitize_input($data) {
    if (is_null($data)) {
        return '';
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

// Función para manejar alertas y redirección
function set_alert_and_redirect($message, $type = 'info', $redirect = '../controls/DashboardPersonalController.php') {
    $_SESSION['alertMessage'] = $message;
    $_SESSION['alertType'] = $type;
    header("Location: $redirect");
    exit();
}

// Obtener agenda diaria, semanal y mensual de médicos
date_default_timezone_set('America/Panama');
$today = date('Y-m-d');
$startWeek = date('Y-m-d', strtotime('monday this week'));
$endWeek = date('Y-m-d', strtotime('sunday this week'));
$startMonth = date('Y-m-01');
$endMonth = date('Y-m-t');

try {
$agendaDiaria = $citaModel->obtenerAgendaDiariaPersonal($today);
$agendaSemanal = $citaModel->obtenerAgendaSemanalPersonal($startWeek, $endWeek);
$agendaMensual = $citaModel->obtenerAgendaMensualPersonal($startMonth, $endMonth);
} catch (Exception $e) {
    set_alert_and_redirect("Error al obtener la agenda: " . $e->getMessage(), "danger");
}

// Manejo de acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Registrar nueva cita
    if (isset($_POST['registrar_cita'])) {
        $idPaciente = sanitize_input($_POST['idPaciente'] ?? null);
        $idMedico = sanitize_input($_POST['idMedico'] ?? null);
        $fecha = sanitize_input($_POST['fecha'] ?? null);
        $hora = sanitize_input($_POST['hora'] ?? null);
        $descripcion = sanitize_input($_POST['descripcion'] ?? '');

        if ($idPaciente && $idMedico && $fecha && $hora) {
            try {
                $estado = 'pendiente';
                $registrado = $citaModel->registrarCita($idPaciente, $idMedico, $fecha, $hora, $estado, $descripcion);
                if ($registrado) {
                    set_alert_and_redirect("Cita registrada exitosamente.", "success");
                } else {
                    set_alert_and_redirect("Error al registrar la cita.", "danger");
                }
            } catch (Exception $e) {
                set_alert_and_redirect("Error al registrar la cita: " . $e->getMessage(), "danger");
            }
        }
    }

    // Reprogramar o cancelar cita
    if (isset($_POST['actualizar_cita'])) {
        $idCita = sanitize_input($_POST['idCita'] ?? null);
        $nuevoEstado = sanitize_input($_POST['nuevoEstado'] ?? null);
        $nuevaFecha = sanitize_input($_POST['nuevaFecha'] ?? null);
        $nuevaHora = sanitize_input($_POST['nuevaHora'] ?? null);

        if ($idCita && $nuevoEstado) {
            try {
                if ($nuevoEstado === 'reprogramada' && $nuevaFecha && $nuevaHora) {
                    $actualizado = $citaModel->reprogramarCita($idCita, $nuevaFecha, $nuevaHora);
                } else {
                    $actualizado = $citaModel->actualizarEstado($idCita, $nuevoEstado);
                }
                if ($actualizado) {
                    set_alert_and_redirect("Cita actualizada exitosamente.", "success");
                } else {
                    set_alert_and_redirect("Error al actualizar la cita.", "danger");
                }
            } catch (Exception $e) {
                set_alert_and_redirect("Error al actualizar la cita: " . $e->getMessage(), "danger");
            }
        }
    }

    // Agregar horario
    if (isset($_POST['agregar_horario'])) {
        $idMedico = sanitize_input($_POST['idMedico'] ?? null);
        $diaSemana = sanitize_input($_POST['diaSemana'] ?? null);
        $horaInicio = sanitize_input($_POST['horaInicio'] ?? null);
        $horaFin = sanitize_input($_POST['horaFin'] ?? null);

        if ($idMedico && $diaSemana && $horaInicio && $horaFin) {
            try {
                $agregado = $horarioModel->crear($idMedico, $diaSemana, $horaInicio, $horaFin, true);
                if ($agregado) {
                    set_alert_and_redirect("Horario agregado exitosamente.", "success");
                } else {
                    set_alert_and_redirect("Error al agregar el horario.", "danger");
                }
            } catch (Exception $e) {
                set_alert_and_redirect("Error al agregar el horario: " . $e->getMessage(), "danger");
            }
        } else {
            set_alert_and_redirect("Faltan datos para agregar el horario.", "danger");
        }
    }

    // Quitar horario
    if (isset($_POST['quitar_horario'])) {
        $idHorario = sanitize_input($_POST['idHorario'] ?? null);

        if ($idHorario) {
            try {
                // Aquí se puede eliminar o desactivar el horario, según la lógica del modelo
                $eliminado = $horarioModel->actualizarEstado($idHorario, false);
                if ($eliminado) {
                    set_alert_and_redirect("Horario quitado exitosamente.", "success");
                } else {
                    set_alert_and_redirect("Error al quitar el horario.", "danger");
                }
            } catch (Exception $e) {
                set_alert_and_redirect("Error al quitar el horario: " . $e->getMessage(), "danger");
            }
        } else {
            set_alert_and_redirect("No se seleccionó un horario para quitar.", "danger");
        }
    }

    // Registrar paciente nuevo
    if (isset($_POST['registrar_paciente'])) {
        $correo = sanitize_input($_POST['correo'] ?? null);
        $contrasena = sanitize_input($_POST['contrasena'] ?? null);
        $rol = sanitize_input($_POST['rol'] ?? null);

        // Datos comunes para paciente y medico
        $nombre = sanitize_input($_POST['nombre'] ?? null);
        $fecha_nacimiento = sanitize_input($_POST['fecha_nacimiento'] ?? null);
        $sexo = sanitize_input($_POST['sexo'] ?? null);

        // Datos específicos paciente
        $cedula = sanitize_input($_POST['cedula'] ?? null);
        $telefono = sanitize_input($_POST['telefono'] ?? null);
        $metodoRegistro = sanitize_input($_POST['metodoRegistro'] ?? 'presencial');

        // Datos específicos medico
        $especialidad = sanitize_input($_POST['especialidad'] ?? null);

        if ($correo && $contrasena && $rol) {
            try {
                $usuarioModel = new Usuario($conn);

                // Verificar si correo ya existe
                if ($usuarioModel->existeCorreo($correo)) {
                    set_alert_and_redirect("El correo ya está registrado.", "danger");
                }

                // Registrar usuario
                $idUsuario = $usuarioModel->registrar($correo, $contrasena, $rol);
                if (!$idUsuario) {
                    set_alert_and_redirect("Error al registrar el usuario.", "danger");
                }

                // Registrar paciente o medico según rol
                if ($rol === 'paciente') {
                    if ($nombre && $fecha_nacimiento && $sexo && $cedula && $telefono) {
                        // Registrar paciente respetando llaves foráneas
                        $registrado = $pacienteModel->registrarPacienteNuevo($nombre, $fecha_nacimiento, $sexo, $cedula, $telefono, $metodoRegistro, $idUsuario, null);
                        if ($registrado) {
                            set_alert_and_redirect("Paciente registrado exitosamente.", "success");
                        } else {
                            set_alert_and_redirect("Error al registrar el paciente.", "danger");
                        }
                    } else {
                        set_alert_and_redirect("Faltan datos para registrar el paciente.", "danger");
                    }
                } elseif ($rol === 'medico') {
                    if ($nombre && $fecha_nacimiento && $sexo && $especialidad) {
                        // Registrar médico respetando llaves foráneas
                        $registrado = $medicoModel->registrarMedico($idUsuario, $nombre, $fecha_nacimiento, $sexo, $telefono, $especialidad);
                        if ($registrado) {
                            set_alert_and_redirect("Médico registrado exitosamente.", "success");
                        } else {
                            set_alert_and_redirect("Error al registrar el médico.", "danger");
                        }
                    } else {
                        set_alert_and_redirect("Faltan datos para registrar el médico.", "danger");
                    }
                } else {
                    set_alert_and_redirect("Rol no válido para registro.", "danger");
                }
            } catch (Exception $e) {
                set_alert_and_redirect("Error al registrar el usuario: " . $e->getMessage(), "danger");
            }
        } else {
            set_alert_and_redirect("Faltan datos obligatorios para el registro.", "danger");
        }
    }

    // Editar información de contacto del paciente
    if (isset($_POST['editar_paciente'])) {
        $idPaciente = sanitize_input($_POST['idPaciente'] ?? null);
        $telefono = sanitize_input($_POST['telefono'] ?? null);

        if ($idPaciente && $telefono) {
            try {
                $actualizado = $pacienteModel->actualizarTelefono($idPaciente, $telefono);
                if ($actualizado) {
                    set_alert_and_redirect("Información del paciente actualizada.", "success");
                } else {
                    set_alert_and_redirect("Error al actualizar la información.", "danger");
                }
            } catch (Exception $e) {
                set_alert_and_redirect("Error al actualizar la información: " . $e->getMessage(), "danger");
            }
        }
    }
}


// Obtener lista de pacientes y médicos para formularios
try {
    $pacientes = $pacienteModel->obtenerTodos();
    $medicos = $medicoModel->obtenerTodos();
    $horarios = $horarioModel->obtenerTodosHorariosConMedicos(); // Método que debe obtener horarios con info de médicos
} catch (Exception $e) {
    set_alert_and_redirect("Error al obtener datos de pacientes, médicos o horarios: " . $e->getMessage(), "danger");
}

$alertMessage = $_SESSION['alertMessage'] ?? null;
$alertType = $_SESSION['alertType'] ?? 'info';
unset($_SESSION['alertMessage'], $_SESSION['alertType']);

include '../views/dashboard_personal.php';
?>
