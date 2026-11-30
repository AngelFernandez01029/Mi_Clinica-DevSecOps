<?php
session_start();
require_once '../config/db.php';
require_once '../models/Paciente.php';
require_once '../models/Cita.php';
require_once '../models/Receta.php';
require_once '../models/Documento.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['rol'] !== 'paciente') {
    header("Location: ../index.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$pacienteModel = new Paciente($conn);
$citaModel = new Cita($conn);
$recetaModel = new Receta($conn);
$documentoModel = new Documento($conn);

// Lógica para cancelar cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_cita'], $_POST['idCitaCancelar'])) {
    $idCitaCancelar = $_POST['idCitaCancelar'];
    // Cambiar estado de la cita a 'cancelada'
    $cancelado = $citaModel->cancelarCita($idCitaCancelar);
    if ($cancelado) {
        $mensaje = "Cita cancelada correctamente.";
    } else {
        $mensaje = "Error al cancelar la cita.";
    }
}

$idUser = $_SESSION['user']['idUsuario'] ?? null;
$idPaciente = $pacienteModel->obtenerIdPaciente($idUser);

if (!$idPaciente) {
    echo "Paciente no encontrado.";
    echo '<pre>';
    var_dump($_SESSION);
    echo '</pre>';
    exit();
}

$paciente = $pacienteModel->obtenerPorId($idPaciente);
$citasProximas = $citaModel->obtenerProximasPorPaciente($idPaciente);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="stylesheet" href="../assets/css/dashboard_paciente.css" />
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Paciente</title>
</head>
<body>
    <header>
        <h1>Bienvenido, <?= htmlspecialchars($paciente['nombre'] ?? 'Paciente') ?></h1>
    </header>
    <nav>
        <a href="agendar_cita.php">Agendar Nueva Cita</a>
        <a href="expediente_medico.php">Expediente Médico</a>
        <a href="../index.php">Cerrar Sesión</a>
    </nav>
    <main>
        <section class="card">
            <h2>Perfil</h2>
            <p><strong>Nombre:</strong> <?= htmlspecialchars($paciente['nombre'] ?? '') ?></p>
            <p><strong>Cédula:</strong> <?= htmlspecialchars($paciente['cedula'] ?? '') ?></p>
            <p><strong>Teléfono:</strong> <?= htmlspecialchars($paciente['telefono'] ?? '') ?></p>
            <?php
                function calcularEdad($fechaNacimiento) {
                    if (!$fechaNacimiento) return '';
                    $fechaNacimientoObj = new DateTime($fechaNacimiento);
                    $hoy = new DateTime();
                    $edad = $hoy->diff($fechaNacimientoObj)->y;
                    return $edad;
                }
                $edadPaciente = calcularEdad($paciente['fecha_nacimiento'] ?? null);
            ?>
            <p><strong>Edad:</strong> <?= htmlspecialchars($edadPaciente) ?></p>
            <p><strong>Sexo:</strong> <?= htmlspecialchars($paciente['sexo'] ?? '') ?></p>
            <p><strong>Correo electrónico:</strong> <?= htmlspecialchars($_SESSION['user']['correo'] ?? '') ?></p>
        </section>

        <section class="card">
            <h2>Citas Próximas</h2>
            <?php if (empty($citasProximas)): ?>
                <p>No hay citas próximas.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Médico</th>
                            <th>Especialidad</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($citasProximas as $cita): ?>
                            <tr>
                                <td><?= htmlspecialchars($cita['fecha']) ?></td>
                                <td><?= htmlspecialchars($cita['hora']) ?></td>
                                <td><?= htmlspecialchars($cita['medico_nombre']) ?></td>
                                <td><?= htmlspecialchars($cita['medico_especialidad']) ?></td>
                                <td>
                                    <form method="post" action="" onsubmit="return confirm('¿Está seguro de cancelar esta cita?');">
                                        <input type="hidden" name="idCitaCancelar" value="<?= $cita['idCita'] ?>" />
                                        <button type="submit" name="cancelar_cita" class="btn btn-danger btn-sm">Cancelar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
