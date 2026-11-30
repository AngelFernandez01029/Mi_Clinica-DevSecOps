<?php
require_once '../controls/ExpedienteMedicoController.php';
$rol = $_SESSION['user']['rol'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Expediente Médico</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/expediente_medico.css" />
</head>
<body>
    <nav class="sidebar">
        <h3 class="text-center mb-4">Expediente Médico</h3>
        <?php if ($rol === 'medico'): ?>
            <a href="../controls/DashboardMedicoController.php">Dashboard</a>
        <?php elseif ($rol === 'paciente'): ?>
            <a href="dashboard_paciente.php">Dashboard</a>
        <?php endif; ?>
        <a href="../index.php" class="mt-4 text-danger">Cerrar sesión</a>
    </nav>
    <main class="content">
        <div class="buttons-container mb-4">
            <button class="btn btn-primary me-2" onclick="mostrarSeccion('consultas')">Consultas</button>
            <button class="btn btn-primary me-2" onclick="mostrarSeccion('citas')">Citas</button>
            <button class="btn btn-primary me-2" onclick="mostrarSeccion('documentos')">Documentos</button>
            <button class="btn btn-primary" onclick="mostrarSeccion('recetas')">Recetas</button>
        </div>

        <section id="consultas" class="data-section" style="display:none;">
            <h2>Consultas</h2>
            <?php if (empty($consultas)): ?>
                <p>No hay consultas disponibles.</p>
            <?php else: ?>
                <?php foreach ($consultas as $consulta): ?>
                    <div class="data-list mb-3 p-3 border rounded">
                        <?php foreach ($consulta as $key => $value): ?>
                            <?php if (stripos($key, 'id') === false): ?>
                                <p><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($value) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section id="citas" class="data-section" style="display:none;">
            <h2>Citas</h2>
            <?php if (empty($citas)): ?>
                <p>No hay citas disponibles.</p>
            <?php else: ?>
                <?php foreach ($citas as $cita): ?>
                    <div class="data-list mb-3 p-3 border rounded">
                        <?php foreach ($cita as $key => $value): ?>
                            <?php if (stripos($key, 'id') === false): ?>
                                <p><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($value) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section id="documentos" class="data-section" style="display:none;">
            <h2>Documentos Médicos</h2>
            <?php if (empty($documentos)): ?>
                <p>No hay documentos disponibles.</p>
            <?php else: ?>
                <?php foreach ($documentos as $documento): ?>
                    <div class="data-list mb-3 p-3 border rounded">
                        <?php foreach ($documento as $key => $value): ?>
                            <?php if (stripos($key, 'id') === false): ?>
                                <p><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($value) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section id="recetas" class="data-section" style="display:none;">
            <h2>Recetas</h2>
            <?php if (empty($recetasConDetalles)): ?>
                <p>No hay recetas disponibles.</p>
            <?php else: ?>
                <?php foreach ($recetasConDetalles as $item): ?>
                    <div class="data-list mb-3 p-3 border rounded">
                        <?php foreach ($item['receta'] as $key => $value): ?>
                            <?php if (stripos($key, 'id') === false): ?>
                                <p><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($value) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <h3>Detalles:</h3>
                        <?php if (empty($item['detalles'])): ?>
                            <p>No hay detalles disponibles.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($item['detalles'] as $detalle): ?>
                                    <li>
                                        <?php foreach ($detalle as $key => $value): ?>
                                            <strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key))) ?>:</strong> <?= htmlspecialchars($value) ?>; 
                                        <?php endforeach; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
    <script>
        function mostrarSeccion(seccion) {
            const secciones = ['consultas', 'citas', 'documentos', 'recetas'];
            secciones.forEach(id => {
                document.getElementById(id).style.display = (id === seccion) ? 'block' : 'none';
            });
        }
        // Mostrar la primera sección por defecto
        mostrarSeccion('consultas');
    </script>
</body>
</html>
