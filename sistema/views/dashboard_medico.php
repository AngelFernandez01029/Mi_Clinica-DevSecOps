<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Médico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/dashboard_medico.css" />
</head>

<body>
    <nav class="sidebar">
        <h3 class="text-center mb-4">Dashboard Médico</h3>
        <a href="#" class="active" data-section="perfil">Perfil</a>
        <a href="#" data-section="citas">Citas</a>
        <a href="#" data-section="registrar-consulta">Registrar consulta</a>
        <a href="#" data-section="recetas">Recetas</a>
        <a href="#" data-section="documentos">Documentos</a>
        <a href="#" data-section="horario">Horario</a>
        <a href="#" data-section="historial-citas">Historial de Citas</a>
        <a href="#" data-section="expedientePaciente">Expediente paciente</a>
        <a href="../index.php" class="mt-4 text-danger">Cerrar sesión</a>
    </nav>
    <main class="content">
        <!-- Summary Cards -->
        <div class="summary-cards row mb-4">
            <div class="col-md-4">
                <div class="card text-bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Citas de hoy</h5>
                        <p class="card-text fs-3"><?= $citasHoyCount ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Consultas realizadas</h5>
                        <p class="card-text fs-3"><?= $consultasRealizadas ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-bg-info">
                    <div class="card-body">
                        <h5 class="card-title">Pacientes atendidos</h5>
                        <p class="card-text fs-3"><?= $pacientesAtendidos ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Perfil Section -->
        <section id="perfil" class="section active">
            <h2>Perfil</h2>
            <table class="table table-bordered w-50">
                <tr>
                    <th>Nombre</th>
                    <td><?= htmlspecialchars($medico['nombre']) ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?= htmlspecialchars($_SESSION['user']['correo']) ?></td>
                </tr>
                <tr>
                    <th>Teléfono</th>
                    <td><?= htmlspecialchars($medico['telefono']) ?></td>
                </tr>
                <tr>
                    <th>Especialidad</th>
                    <td><?= htmlspecialchars($medico['especialidad']) ?></td>
                </tr>
            </table>
        </section>

        <!-- Citas Section -->
        <section id="citas" class="section">
            <h2>Citas Pendientes</h2>
            <h4>Hoy</h4>
            <?php if (empty($pendientesHoy)): ?>
                <p>No hay citas pendientes para hoy.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendientesHoy as $cita): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cita['nombrePaciente']) ?></td>
                                    <td><?= htmlspecialchars(substr($cita['hora'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($cita['estado_cita']) ?></td>
                                    <td><?= htmlspecialchars($cita['descripcion']) ?></td>
                                    <td>
                                        <form method="post" style="display:inline-block; margin-bottom: 5px;">
                                            <input type="hidden" name="idCita" value="<?= $cita['idCita'] ?>" />
                                            <select name="nuevoEstado" class="form-select form-select-sm" style="width: auto; display: inline-block;">
                                                <option value="pendiente" <?= $cita['estado_cita'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                                <option value="cancelada" <?= $cita['estado_cita'] === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                            </select>
                                            <button type="submit" name="cambiar_estado_cita" class="btn btn-sm btn-primary">Cambiar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <h4 class="mt-4">Próxima semana</h4>
            <?php if (empty($pendientesSemana)): ?>
                <p>No hay citas pendientes para la próxima semana.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendientesSemana as $cita): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cita['nombrePaciente']) ?></td>
                                    <td><?= htmlspecialchars($cita['fecha']) ?></td>
                                    <td><?= htmlspecialchars(substr($cita['hora'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($cita['estado_cita']) ?></td>
                                    <td><?= htmlspecialchars($cita['descripcion']) ?></td>
                                    <td>
                                        <form method="post" style="display:inline-block; margin-bottom: 5px;">
                                            <input type="hidden" name="idCita" value="<?= $cita['idCita'] ?>" />
                                            <select name="nuevoEstado" class="form-select form-select-sm" style="width: auto; display: inline-block;">
                                                <option value="pendiente" <?= $cita['estado_cita'] === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                                <option value="cancelada" <?= $cita['estado_cita'] === 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                            </select>
                                            <button type="submit" name="cambiar_estado_cita" class="btn btn-sm btn-primary">Cambiar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Expediente Paciente Section -->
        <section id="expedientePaciente" class="section">
            <h2>Expediente Paciente</h2>
            <form method="get" action="../views/expediente_medico.php" class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="cedulaPaciente" class="form-label">Ingrese la cédula del paciente</label>
                    <input type="text" id="cedulaPaciente" name="cedula" class="form-control" placeholder="Cédula del paciente" required />
                </div>
                <div class="col-md-3 align-self-end">
                    <button type="submit" class="btn btn-primary">Buscar Expediente</button>
                </div>
            </form>
        </section>
        <!-- Registrar Consulta Section -->
        <section id="registrar-consulta" class="section">
            <h2>Registrar Consulta</h2>
            <form method="post" id="formRegistrarConsulta">
                <input type="hidden" name="registrar_consulta" value="1" />
                <div class="mb-3">
                    <label for="idCitaConsulta" class="form-label">Cita asociada</label>
                    <select id="idCitaConsulta" name="idCitaConsulta" class="form-select" required>
                        <option value="">Seleccione una cita</option>
                        <?php foreach ($pendientesHoy as $cita): ?>
                            <option value="<?= $cita['idCita'] ?>">
                                <?= htmlspecialchars($cita['nombrePaciente']) ?> - <?= htmlspecialchars($cita['fecha']) ?> <?= substr($cita['hora'], 0, 5) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="motivo" class="form-label">Motivo</label>
                    <textarea id="motivo" name="motivo" class="form-control" rows="2" required></textarea>
                </div>

                <div class="mb-3">
                    <label for="diagnostico" class="form-label">Diagnóstico</label>
                    <textarea id="diagnostico" name="diagnostico" class="form-control" rows="2" required></textarea>
                </div>

                <div class="mb-3">
                    <label for="tratamiento" class="form-label">Tratamiento</label>
                    <textarea id="tratamiento" name="tratamiento" class="form-control" rows="2" required></textarea>
                </div>

                <div class="mb-3">
                    <label for="observaciones" class="form-label">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" class="form-control" rows="2"></textarea>
                </div>

                <div class="mb-3">
                    <label for="presion" class="form-label">Presión</label>
                    <input type="text" id="presion" name="presion" class="form-control" />
                </div>

                <div class="mb-3">
                    <label for="temperatura" class="form-label">Temperatura</label>
                    <input type="text" id="temperatura" name="temperatura" class="form-control" />
                </div>

                <div class="mb-3">
                    <label for="peso" class="form-label">Peso</label>
                    <input type="text" id="peso" name="peso" class="form-control" />
                </div>

                <div class="mb-3">
                    <label for="altura" class="form-label">Altura</label>
                    <input type="text" id="altura" name="altura" class="form-control" />
                </div>

                <button type="submit" class="btn btn-primary">Guardar Consulta</button>
            </form>
        </section>

        <!-- Recetas Section -->
        <section id="recetas" class="section">
            <h2>Registrar Receta Médica</h2>
            <form method="post" id="formReceta">
                <input type="hidden" name="registrar_receta" value="1" />
                <?php if (!empty($successMessageReceta)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($successMessageReceta) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label for="idConsultaReceta" class="form-label">Consulta</label>
                    <select id="idConsultaReceta" name="idConsultaReceta" class="form-select" required>
                        <option value="">Seleccione una consulta</option>
                        <?php foreach ($consultasHoyParaRecetas as $consulta): ?>
                            <option value="<?= $consulta['idConsulta'] ?>"
                                data-nombre="<?= htmlspecialchars($consulta['nombrePaciente']) ?>"
                                data-fecha="<?= htmlspecialchars($consulta['fecha']) ?>"
                                data-hora="<?= htmlspecialchars(substr($consulta['fecha'], 11, 5)) ?>">
                                <?= htmlspecialchars($consulta['nombrePaciente']) ?> - <?= htmlspecialchars($consulta['fecha']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="datosConsultaSeleccionada" class="mb-3" style="display:none;">
                    <p><strong>Nombre:</strong> <span id="nombreConsulta"></span></p>
                    <p><strong>Fecha:</strong> <span id="fechaConsulta"></span></p>
                    <p><strong>Hora:</strong> <span id="horaConsulta"></span></p>
                </div>
                <div class="mb-3">
                    <label for="observacionesReceta" class="form-label">Observaciones</label>
                    <textarea id="observacionesReceta" name="observacionesReceta" class="form-control" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Guardar Receta</button>
            </form>

            <h2 class="mt-5">Registrar Detalle Receta</h2>
            <form method="post" id="formDetalleReceta">
                <input type="hidden" name="registrar_detallereceta" value="1" />
                <?php if (!empty($successMessageDetalleReceta)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($successMessageDetalleReceta) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label for="idRecetaDetalle" class="form-label">Receta</label>
                    <select id="idRecetaDetalle" name="idRecetaDetalle" class="form-select" required>
                        <option value="">Seleccione una receta</option>
                        <?php
                        foreach ($recetasHoy as $receta) {
                            echo '<option value="' . $receta['idReceta'] . '">' . htmlspecialchars($receta['nombrePaciente']) . ' - ' . htmlspecialchars($receta['fecha']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="nombreMedicamento" class="form-label">Nombre del medicamento</label>
                    <input type="text" id="nombreMedicamento" name="nombreMedicamento" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="dosisMedicamento" class="form-label">Dosis</label>
                    <input type="text" id="dosisMedicamento" name="dosisMedicamento" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="frecuenciaMedicamento" class="form-label">Frecuencia</label>
                    <input type="text" id="frecuenciaMedicamento" name="frecuenciaMedicamento" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="duracionMedicamento" class="form-label">Duración</label>
                    <input type="text" id="duracionMedicamento" name="duracionMedicamento" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label for="indicacionesMedicamento" class="form-label">Indicaciones</label>
                    <input type="text" id="indicacionesMedicamento" name="indicacionesMedicamento" class="form-control" />
                </div>
                <button type="submit" class="btn btn-primary">Guardar Detalle Receta</button>
            </form>
        </section>

        <!-- Documentos Section -->
        <section id="documentos" class="section">
            <h2>Documentos Médicos</h2>
            <?php if (empty($documentos)): ?>
                <p>No hay documentos disponibles.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Fecha</th>
                                <th>Paciente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documentos as $doc): ?>
                                <tr>
                                    <td><?= htmlspecialchars($doc['nombre']) ?></td>
                                    <td><?= htmlspecialchars($doc['fecha']) ?></td>
                                    <td><?= htmlspecialchars($doc['idPaciente']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Horario Section -->
        <section id="horario" class="section">
            <h2>Horario de Atención</h2>
            <?php if (empty($horario)): ?>
                <p>No hay horarios registrados.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover w-50">
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Hora Inicio</th>
                                <th>Hora Fin</th>
                                <th>Activo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($horario as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['diaSemana']) ?></td>
                                    <td><?= htmlspecialchars(substr($h['horaInicio'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars(substr($h['horaFin'], 0, 5)) ?></td>
                                    <td><?= $h['activo'] ? 'Sí' : 'No' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <!-- Historial de Citas Section -->
        <section id="historial-citas" class="section">
            <h2>Historial de Citas</h2>
            <?php if (empty($historialCitas)): ?>
                <p>No hay citas anteriores registradas.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialCitas as $cita): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cita['nombrePaciente']) ?></td>
                                    <td><?= htmlspecialchars($cita['fecha']) ?></td>
                                    <td><?= htmlspecialchars(substr($cita['hora'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($cita['estado_cita']) ?></td>
                                    <td><?= htmlspecialchars($cita['descripcion']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php if (!empty($alertMessage)): ?>
        <div id="modalAlert" class="modal" style="display:block; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.4);">
            <div class="modal-content" style="background-color:#fefefe; margin:15% auto; padding:20px; border:1px solid #888; width:300px; text-align:center; border-radius:8px;">
                <p><?= htmlspecialchars($alertMessage) ?></p>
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
                        window.location.reload();
                    };
                }
            });
        </script>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var modalConsulta = document.getElementById('modalSuccessConsulta');
            var btnOkConsulta = document.getElementById('btnOkConsulta');
            if (modalConsulta) {
                modalConsulta.style.display = 'block';
                btnOkConsulta.onclick = function() {
                    modalConsulta.style.display = 'none';
                    window.location.href = 'dashboard_medico.php';
                };
            }

            var modalReceta = document.getElementById('modalSuccessReceta');
            var btnOkReceta = document.getElementById('btnOkReceta');
            if (modalReceta) {
                modalReceta.style.display = 'block';
                btnOkReceta.onclick = function() {
                    modalReceta.style.display = 'none';
                    window.location.href = 'dashboard_medico.php';
                };
            }

            var modalDetalleReceta = document.getElementById('modalSuccessDetalleReceta');
            var btnOkDetalleReceta = document.getElementById('btnOkDetalleReceta');
            if (modalDetalleReceta) {
                modalDetalleReceta.style.display = 'block';
                btnOkDetalleReceta.onclick = function() {
                    modalDetalleReceta.style.display = 'none';
                    window.location.href = 'dashboard_medico.php';
                };
            }
        });
    </script>

    <script>
        // Sidebar navigation
        const links = document.querySelectorAll('.sidebar a[data-section]');
        const sections = document.querySelectorAll('.section');

        // Set active section based on PHP variable
        const activeSection = '<?= $activeSection ?? "perfil" ?>';

        links.forEach(link => {
            link.addEventListener('click', e => {
                e.preventDefault();
                const target = link.getAttribute('data-section');

                links.forEach(l => l.classList.remove('active'));
                link.classList.add('active');

                sections.forEach(section => {
                    if (section.id === target) {
                        section.classList.add('active');
                    } else {
                        section.classList.remove('active');
                    }
                });
            });
        });

        // Activate the section on page load
        sections.forEach(section => {
            if (section.id === activeSection) {
                section.classList.add('active');
            } else {
                section.classList.remove('active');
            }
        });

        // Activate the corresponding sidebar link on page load
        links.forEach(link => {
            if (link.getAttribute('data-section') === activeSection) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });

        // Add medicamento fields dynamically
        let medicamentoIndex = 1;
        document.getElementById('addMedicamentoBtn').addEventListener('click', () => {
            const container = document.getElementById('medicamentosContainer');
            const newItem = document.createElement('div');
            newItem.classList.add('medicamento-item', 'mb-3');
            newItem.innerHTML = `
                <input type="text" name="medicamentos[\${medicamentoIndex}][nombre]" placeholder="Nombre" class="form-control mb-1" required />
                <input type="text" name="medicamentos[\${medicamentoIndex}][dosis]" placeholder="Dosis" class="form-control mb-1" required />
                <input type="text" name="medicamentos[\${medicamentoIndex}][frecuencia]" placeholder="Frecuencia" class="form-control mb-1" required />
                <input type="text" name="medicamentos[\${medicamentoIndex}][duracion]" placeholder="Duración" class="form-control mb-1" required />
                <input type="text" name="medicamentos[\${medicamentoIndex}][indicaciones]" placeholder="Indicaciones" class="form-control" />
            `;
            container.appendChild(newItem);
            medicamentoIndex++;
        });
    </script>
</body>

</html>