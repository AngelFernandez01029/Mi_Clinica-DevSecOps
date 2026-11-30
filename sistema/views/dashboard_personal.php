<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Personal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/dashboard_personal.css" />
    <script>
        function mostrarCampos() {
            var rol = document.getElementById('rol').value;
            var camposPaciente = document.getElementById('camposPaciente');
            var camposMedico = document.getElementById('camposMedico');

            if (rol === 'paciente') {
                camposPaciente.style.display = 'block';
                camposMedico.style.display = 'none';

                Array.from(camposPaciente.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = false;
                });
                Array.from(camposMedico.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
            } else if (rol === 'medico') {
                camposPaciente.style.display = 'none';
                camposMedico.style.display = 'block';

                Array.from(camposPaciente.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
                Array.from(camposMedico.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = false;
                });
            } else {
                camposPaciente.style.display = 'none';
                camposMedico.style.display = 'none';

                Array.from(camposPaciente.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
                Array.from(camposMedico.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            mostrarCampos();
            document.getElementById('rol').addEventListener('change', mostrarCampos);
        });
    </script>
</head>

<body>
    <nav class="sidebar">
        <h3 class="text-center mb-4">Dashboard Personal</h3>
        <a href="#" class="active" data-section="agenda">Agenda</a>
        <a href="../views/registroCitaporPersonal.php">Registrar Cita</a>
        <a href="#" data-section="actualizar-cita">Actualizar Cita</a>
        <a href="#" data-section="registrar-paciente">Registrar Paciente</a>
        <a href="#" data-section="editar-paciente">Editar Paciente</a>
        <a href="#" data-section="horarios">Horarios</a>
        <a href="#" data-section="gestionar-horarios">Gestionar Horarios</a>
        <a href="../index.php" class="mt-4 text-danger">Cerrar sesión</a>
    </nav>
    <main class="content">
        <?php if ($alertMessage): ?>
            <div class="alert alert-<?php echo htmlspecialchars($alertType); ?> text-center" role="alert">
                <?php echo htmlspecialchars($alertMessage); ?>
            </div>
        <?php endif; ?>

        <section id="agenda" class="section active" aria-hidden="false" tabindex="0">
            <h2>Agenda Diaria</h2>
            <?php if (!empty($agendaDiaria)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID Cita</th>
                                <th>Paciente</th>
                                <th>Cedula</th>
                                <th>Médico</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendaDiaria as $cita): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cita['idCita']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['nombrePaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['cedulaPaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['nombreMedico']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['fecha']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['hora']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['estado_cita']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['descripcion']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No hay citas para hoy.</p>
            <?php endif; ?>

            <h2>Agenda Semanal</h2>
            <?php if (!empty($agendaSemanal)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID Cita</th>
                                <th>Paciente</th>
                                <th>Cedula</th>
                                <th>Médico</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendaSemanal as $cita): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cita['idCita']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['nombrePaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['cedulaPaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['nombreMedico']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['fecha']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['hora']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['estado_cita']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['descripcion']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No hay citas para esta semana.</p>
            <?php endif; ?>

            <h2>Agenda Mensual</h2>
            <?php if (!empty($agendaMensual)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID Cita</th>
                                <th>Paciente</th>
                                <th>Cedula</th>
                                <th>Médico</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendaMensual as $cita): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cita['idCita']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['nombrePaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['cedulaPaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['nombreMedico']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['fecha']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['hora']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['estado_cita']); ?></td>
                                    <td><?php echo htmlspecialchars($cita['descripcion']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No hay citas para este mes.</p>
            <?php endif; ?>
        </section>

        <section id="registrar-cita" class="section" aria-hidden="true" tabindex="-1">
            <h2>Registrar Nueva Cita</h2>
            <form method="POST" action="../controls/DashboardPersonalController.php">
                <input type="hidden" name="registrar_cita" value="1" />
                <div class="mb-3">
                    <label for="idPaciente" class="form-label">Paciente:</label>
                    <select name="idPaciente" id="idPaciente" class="form-select" required>
                        <option value="">Seleccione un paciente</option>
                        <?php foreach ($pacientes as $paciente): ?>
                            <option value="<?php echo htmlspecialchars($paciente['idPaciente']); ?>">
                                <?php echo htmlspecialchars($paciente['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="idMedico" class="form-label">Médico:</label>
                    <select name="idMedico" id="idMedico" class="form-select" required>
                        <option value="">Seleccione un médico</option>
                        <?php foreach ($medicos as $medico): ?>
                            <option value="<?php echo htmlspecialchars($medico['idMedico']); ?>">
                                <?php echo htmlspecialchars($medico['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="fecha" class="form-label">Fecha:</label>
                    <input type="date" name="fecha" id="fecha" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="hora" class="form-label">Hora:</label>
                    <input type="time" name="hora" id="hora" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción:</label>
                    <textarea name="descripcion" id="descripcion" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Registrar Cita</button>
            </form>
        </section>

        <section id="actualizar-cita" class="section" aria-hidden="true" tabindex="-1">
            <h2>Actualizar o Cancelar Cita</h2>
            <form method="POST" action="../controls/DashboardPersonalController.php">
                <input type="hidden" name="actualizar_cita" value="1" />
                <div class="mb-3">
                    <label for="idCita" class="form-label">ID Cita:</label>
                    <input type="number" name="idCita" id="idCita" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="nuevoEstado" class="form-label">Nuevo Estado:</label>
                    <select name="nuevoEstado" id="nuevoEstado" class="form-select" required>
                        <option value="">Seleccione un estado</option>
                        <option value="pendiente">Pendiente</option>
                        <option value="confirmada">Confirmada</option>
                        <option value="cancelada">Cancelada</option>
                        <option value="reprogramada">Reprogramada</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="nuevaFecha" class="form-label">Nueva Fecha (si reprograma):</label>
                    <input type="date" name="nuevaFecha" id="nuevaFecha" class="form-control" />
                </div>
                <div class="mb-3">
                    <label for="nuevaHora" class="form-label">Nueva Hora (si reprograma):</label>
                    <input type="time" name="nuevaHora" id="nuevaHora" class="form-control" />
                </div>
                <button type="submit" class="btn btn-primary">Actualizar Cita</button>
            </form>
        </section>

        <section id="registrar-paciente" class="section" aria-hidden="true" tabindex="-1">
            <h2>Registrar Nuevo Usuario</h2>
            <form method="POST" action="../controls/RegistroController.php">
                <input type="hidden" name="registrar_paciente" value="1" />
                <div class="mb-3">
                    <label for="correo" class="form-label">Correo:</label>
                    <input type="email" name="correo" id="correo" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="contrasena" class="form-label">Contraseña:</label>
                    <input type="password" name="contrasena" id="contrasena" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="rol" class="form-label">Rol:</label>
                    <select name="rol" id="rol" class="form-select" required>
                        <option value="paciente" selected>Paciente</option>
                        <option value="medico">Médico</option>
                        <option value="personal">Personal</option>
                    </select>
                </div>

                <div id="camposPaciente" style="display:none;">
                    <div class="mb-3">
                        <label for="nombrePaciente" class="form-label">Nombre:</label>
                        <input type="text" name="nombre" id="nombrePaciente" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="fechaNacimiento" class="form-label">Fecha de Nacimiento:</label>
                        <input type="date" name="fecha_nacimiento" id="fechaNacimiento" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="sexoPaciente" class="form-label">Sexo:</label>
                        <select name="sexo" id="sexoPaciente" class="form-select">
                            <option value="">Seleccione Sexo</option>
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="cedulaPaciente" class="form-label">Cédula:</label>
                        <input type="text" name="cedula" id="cedulaPaciente" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="telefonoPaciente" class="form-label">Teléfono:</label>
                        <input type="text" name="telefono" id="telefonoPaciente" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="metodoRegistro" class="form-label">Método de Registro:</label>
                        <select name="metodoRegistro" id="metodoRegistro" class="form-select">
                            <option value="online" selected>Online</option>
                            <option value="presencial">Presencial</option>
                        </select>
                    </div>
                </div>

                <div id="camposMedico" style="display:none;">
                    <div class="mb-3">
                        <label for="nombreMedico" class="form-label">Nombre:</label>
                        <input type="text" name="nombreMedico" id="nombreMedico" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="fechaNacimientoMedico" class="form-label">Fecha de Nacimiento:</label>
                        <input type="date" name="fecha_nacimientoMedico" id="fechaNacimientoMedico" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="sexoMedico" class="form-label">Sexo:</label>
                        <select name="sexoMedico" id="sexoMedico" class="form-select">
                            <option value="">Seleccione Sexo</option>
                            <option value="Masculino">Masculino</option>
                            <option value="Femenino">Femenino</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="telefonoMedico" class="form-label">Teléfono:</label>
                        <input type="text" name="telefonoMedico" id="telefonoMedico" class="form-control" />
                    </div>
                    <div class="mb-3">
                        <label for="especialidadMedico" class="form-label">Especialidad:</label>
                        <select name="especialidad" id="especialidadMedico" class="form-select">
                            <option value="">Seleccione Especialidad</option>
                            <option value="Cardiología">Cardiología</option>
                            <option value="Dermatología">Dermatología</option>
                            <option value="Pediatría">Pediatría</option>
                            <option value="Neurología">Neurología</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Registrar</button>
            </form>

            <?php if (isset($_SESSION['alertMessage'])): ?>
            <div id="modalAlert" class="modal" style="display:block; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.4);">
                <div class="modal-content" style="background-color:#fefefe; margin:15% auto; padding:20px; border:1px solid #888; width:300px; text-align:center; border-radius:8px;">
                    <p><?= htmlspecialchars($_SESSION['alertMessage']) ?></p>
                    <button id="btnOkAlert" style="margin-top:15px; padding:8px 16px; background-color:#4CAF50; color:white; border:none; border-radius:4px; cursor:pointer;">OK</button>
                </div>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var modalAlert = document.getElementById('modalAlert');
                    var btnOkAlert = document.getElementById('btnOkAlert');
                    if (modalAlert) {
                        modalAlert.style.display = 'block';
                        btnOkAlert.onclick = function() {
                            modalAlert.style.display = 'none';
                            window.location.href = 'dashboard_personal.php';
                        };
                    }
                });
            </script>
            <?php unset($_SESSION['alertMessage']); ?>
            <?php endif; ?>
        </section>

        <section id="editar-paciente" class="section" aria-hidden="true" tabindex="-1">
            <h2>Editar Información de Contacto del Paciente</h2>
            <form method="POST" action="../controls/DashboardPersonalController.php">
                <input type="hidden" name="editar_paciente" value="1" />
                <div class="mb-3">
                    <label for="idPaciente" class="form-label">ID Paciente:</label>
                    <input type="number" name="idPaciente" id="idPaciente" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="telefono" class="form-label">Nuevo Teléfono:</label>
                    <input type="text" name="telefono" id="telefono" class="form-control" required />
                </div>
                <button type="submit" class="btn btn-primary">Actualizar Información</button>
            </form>
        </section>
        
        <section id="horarios" class="section" aria-hidden="true" tabindex="-1">
            <h2>Horarios de Médicos</h2>
            <?php if (empty($horarios)): ?>
                <p>No hay horarios registrados.</p>
            <?php else: ?>
                <?php
                $horariosPorMedico = [];
                foreach ($horarios as $horario) {
                    $horariosPorMedico[$horario['nombreMedico'] . ' - ' . $horario['especialidad']][] = $horario;
                }
                ?>
                <?php foreach ($horariosPorMedico as $medicoEncabezado => $horariosMedico): ?>
                    <h3><?= htmlspecialchars($medicoEncabezado) ?></h3>
                    <table class="table table-striped table-hover mb-4">
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Hora Inicio</th>
                                <th>Hora Fin</th>
                                <th>Activo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($horariosMedico as $horario): ?>
                                <tr>
                                    <td><?= htmlspecialchars($horario['diaSemana']) ?></td>
                                    <td><?= htmlspecialchars(substr($horario['horaInicio'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars(substr($horario['horaFin'], 0, 5)) ?></td>
                                    <td><?= $horario['activo'] ? 'Sí' : 'No' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        
        </section>

        <section id="gestionar-horarios" class="section" aria-hidden="true" tabindex="-1">
            <h2>Gestionar Horarios</h2>
            <h3>Agregar Horario</h3>
            <form method="POST" action="../controls/DashboardPersonalController.php">
                <input type="hidden" name="agregar_horario" value="1" />
                <div class="mb-3">
                    <label for="medicoAgregar" class="form-label">Médico:</label>
                    <select name="idMedico" id="medicoAgregar" class="form-select" required>
                        <option value="">Seleccione un médico</option>
                        <?php foreach ($medicos as $medico): ?>
                            <option value="<?= htmlspecialchars($medico['idMedico']) ?>"><?= htmlspecialchars($medico['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="diaSemanaAgregar" class="form-label">Día de la semana:</label>
                    <select name="diaSemana" id="diaSemanaAgregar" class="form-select" required>
                        <option value="">Seleccione un día</option>
                        <option value="Lunes">Lunes</option>
                        <option value="Martes">Martes</option>
                        <option value="Miércoles">Miércoles</option>
                        <option value="Jueves">Jueves</option>
                        <option value="Viernes">Viernes</option>
                        <option value="Sábado">Sábado</option>
                        <option value="Domingo">Domingo</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="horaInicioAgregar" class="form-label">Hora Inicio:</label>
                    <input type="time" name="horaInicio" id="horaInicioAgregar" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="horaFinAgregar" class="form-label">Hora Fin:</label>
                    <input type="time" name="horaFin" id="horaFinAgregar" class="form-control" required />
                </div>
                <button type="submit" class="btn btn-primary">Agregar Horario</button>
            </form>

            <h3 class="mt-4">Quitar Horario</h3>
            <form method="POST" action="../controls/DashboardPersonalController.php">
                <input type="hidden" name="quitar_horario" value="1" />
                <div class="mb-3">
                    <label for="horarioQuitar" class="form-label">Seleccione el horario a quitar:</label>
                    <select name="idHorario" id="horarioQuitar" class="form-select" required>
                        <option value="">Seleccione un horario</option>
                        <?php foreach ($horarios as $horario): ?>
                            <option value="<?= htmlspecialchars($horario['idHorario']) ?>">
                                <?= htmlspecialchars($horario['nombreMedico']) ?> - <?= htmlspecialchars($horario['especialidad']) ?> - <?= htmlspecialchars($horario['diaSemana']) ?> <?= substr($horario['horaInicio'], 0, 5) ?> a <?= substr($horario['horaFin'], 0, 5) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-danger">Quitar Horario</button>
            </form>
        </section>
    </main>

    <script>
        // Sidebar navigation
        const links = document.querySelectorAll('.sidebar a[data-section]');
        const sections = document.querySelectorAll('.section');

        // Set active section based on PHP variable
        let activeSection = 'agenda';

        function updateNavigation(target) {
            links.forEach(l => {
                if (l.getAttribute('data-section') === target) {
                    l.classList.add('active');
                } else {
                    l.classList.remove('active');
                }
            });

            sections.forEach(section => {
                if (section.id === target) {
                    section.classList.add('active');
                } else {
                    section.classList.remove('active');
                }
            });
        }

        links.forEach(link => {
            link.addEventListener('click', e => {
                e.preventDefault();
                const target = link.getAttribute('data-section');
                activeSection = target;
                updateNavigation(target);
            });
        });

        // Initialize navigation on page load
        updateNavigation(activeSection);
    </script>
</body>

</html>