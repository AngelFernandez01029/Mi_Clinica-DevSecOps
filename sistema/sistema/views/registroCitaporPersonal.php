<?php
require_once '../controls/RegistroCitaporPersonalController.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="../assets/css/agendar_cita.css" />
    <title>Registro de Cita por Personal</title>

    <script>
        // Función para mostrar/ocultar sección de horarios
        function toggleHorarios() {
            const seccion = document.getElementById('seccionHorarios');
            if (seccion.style.display === 'none' || seccion.style.display === '') {
                seccion.style.display = 'block';
            } else {
                seccion.style.display = 'none';
            }
        }

        // Función para seleccionar día y enviar formulario
        function seleccionarDia(dia) {
            document.getElementById('diaSeleccionado').value = dia;
            document.getElementById('formularioAgendar').submit();
        }
    </script>
</head>

<body>
    <div class="container">
        <h1>Registro de Cita por Personal</h1>

        <div class="navegacion-mes">
            <a href="?mes=<?= $mes - 1 ?>&anio=<?= $anio ?>">&#8592; Mes Anterior</a>
            <span><?= date('F Y', strtotime("$anio-$mes-01")) ?></span>
            <a href="?mes=<?= $mes + 1 ?>&anio=<?= $anio ?>">Mes Siguiente &#8594;</a>
        </div>

        <?php if ($mensaje): ?>
        <div id="modalConfirmacion" class="modal" style="display:block; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.4);">
            <div class="modal-content" style="background-color:#fefefe; margin:15% auto; padding:20px; border:1px solid #888; width:300px; text-align:center; border-radius:8px;">
                <p><?= htmlspecialchars($mensaje) ?></p>
                <button id="btnOk" style="margin-top:15px; padding:8px 16px; background-color:#4CAF50; color:white; border:none; border-radius:4px; cursor:pointer;">OK</button>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div id="modalError" class="modal" style="display:block; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.4);">
            <div class="modal-content" style="background-color:#fefefe; margin:15% auto; padding:20px; border:1px solid #888; width:300px; text-align:center; border-radius:8px;">
                <p><?= htmlspecialchars($error) ?></p>
                <button id="btnErrorOk" style="margin-top:15px; padding:8px 16px; background-color:#f44336; color:white; border:none; border-radius:4px; cursor:pointer;">Intentar de nuevo</button>
            </div>
        </div>
        <?php endif; ?>

        <form method="post" id="formularioAgendar" action="">
            <input type="hidden" name="dia" id="diaSeleccionado" value="<?= htmlspecialchars($diaSeleccionado) ?>" />

            <div class="form-group">
                <label for="cedulaPaciente">Cédula del Paciente:</label>
                <input type="text" name="cedulaPaciente" id="cedulaPaciente" value="<?= htmlspecialchars($cedulaPaciente) ?>" required />
            </div>

            <table class="calendario">
                <thead>
                    <tr>
                        <th>Lun</th>
                        <th>Mar</th>
                        <th>Mié</th>
                        <th>Jue</th>
                        <th>Vie</th>
                        <th>Sáb</th>
                        <th>Dom</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $contador = 0;
                    foreach ($calendarioMes as $dia) {
                        if ($contador % 7 == 0) {
                            echo '<tr>';
                        }
                        if ($dia === null) {
                            echo '<td></td>';
                        } else {
                            $fechaCompleta = obtenerFechaCompleta($anio, $mes, $dia);
                            $claseSeleccionado = ($fechaCompleta == $diaSeleccionado) ? 'dia-seleccionado' : '';
                            $fechaActual = date('Y-m-d');
                            $esFuturo = $fechaCompleta >= $fechaActual;
                            $claseDeshabilitado = $esFuturo ? '' : 'dia-deshabilitado';
                            echo "<td class='dia $claseSeleccionado $claseDeshabilitado' onclick='seleccionarDia(\"$fechaCompleta\")'>$dia</td>";
                        }
                        $contador++;
                        if ($contador % 7 == 0) {
                            echo '</tr>';
                        }
                    }
                    ?>
                </tbody>
            </table>

            <?php if ($diaSeleccionado): ?>
                <div id="seccionHorarios" class="seccion-horarios">
                    <div class="form-group">
                        <label for="especialidad">Especialidad:</label>
                        <select name="especialidad" id="especialidad" onchange="this.form.submit()" required>
                            <option value="">Seleccione una especialidad</option>
                            <?php foreach ($especialidades as $esp): ?>
                                <option value="<?= htmlspecialchars($esp) ?>" <?= $esp === $especialidadSeleccionada ? 'selected' : '' ?>><?= htmlspecialchars($esp) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($especialidadSeleccionada): ?>
                        <div class="form-group">
                            <label for="medico">Médico:</label>
                            <select name="medico" id="medico" onchange="this.form.submit()" required>
                                <option value="">Seleccione un médico</option>
                                <?php foreach ($medicos as $medico): ?>
                                    <option value="<?= $medico['idMedico'] ?>" <?= $medico['idMedico'] == $medicoSeleccionado ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($medico['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php if ($medicoSeleccionado): ?>
                        <div class="form-group">
                            <label for="hora">Hora disponible:</label>
                            <select name="hora" id="hora" onchange="this.form.submit()" required>
                                <option value="">Seleccione una hora</option>
                                <?php foreach ($franjasDisponibles as $franja): ?>
                                    <option value="<?= $franja ?>" <?= $franja == $horaSeleccionada ? 'selected' : '' ?>>
                                        <?= substr($franja, 0, 5) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php if ($horaSeleccionada): ?>
                        <div class="form-group">
                            <label for="descripcion">Motivo de la cita:</label>
                            <textarea name="descripcion" id="descripcion" rows="3" required><?= htmlspecialchars($descripcion) ?></textarea>
                        </div>

                        <div class="form-group">
                            <button type="submit" name="agendar">Registrar Cita</button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($mensaje): ?>
    <div class="alert success"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var modalConfirmacion = document.getElementById('modalConfirmacion');
            var btnOk = document.getElementById('btnOk');
            if (modalConfirmacion) {
                modalConfirmacion.style.display = 'block';
                btnOk.onclick = function() {
                    window.location.href = '../controls/DashboardPersonalController.php';
                };
            }

            var modalError = document.getElementById('modalError');
            var btnErrorOk = document.getElementById('btnErrorOk');
            if (modalError) {
                modalError.style.display = 'block';
                btnErrorOk.onclick = function() {
                    modalError.style.display = 'none';
                };
            }
        });
    </script>

</body>

</html>
