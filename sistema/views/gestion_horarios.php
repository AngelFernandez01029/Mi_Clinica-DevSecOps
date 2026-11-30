<?php
require_once '../controls/GestionHorariosController.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="stylesheet" href="../assets/css/gestion_horarios.css" />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Horarios</title>
</head>
<body>
    <div class="container">
        <h1>Gestión de Horarios</h1>
        <h2>Dr. <?= htmlspecialchars($medico['nombre']) ?? '' ?></h2>
        
        <?php if (isset($mensaje)): ?>
            <div class="alert success"><?= $mensaje ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert error"><?= $error ?></div>
        <?php endif; ?>
        
        <div class="grid-2-col">
            <section>
                <h3>Agregar Nuevo Horario</h3>
                <form method="post">
                    <input type="hidden" name="agregar_horario" value="1">
                    
                    <div class="form-group">
                        <label for="diaSemana">Día de la semana:</label>
                        <select name="diaSemana" id="diaSemana" required>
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
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="horaInicio">Hora inicio:</label>
                            <input type="time" name="horaInicio" id="horaInicio" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="horaFin">Hora fin:</label>
                            <input type="time" name="horaFin" id="horaFin" required>
                        </div>
                    </div>
                    
                    <div class="form-group checkbox">
                        <input type="checkbox" name="activo" id="activo" checked>
                        <label for="activo">Horario activo</label>
                    </div>
                    
                    <button type="submit" class="btn-primary">Agregar Horario</button>
                </form>
            </section>
            
            <section>
                <h3>Mis Horarios</h3>
                <?php if (empty($horarios)): ?>
                    <p>No hay horarios registrados</p>
                <?php else: ?>
                    <div class="horarios-list">
                        <?php foreach ($horarios as $h): ?>
                            <div class="horario-card <?= $h['activo'] ? 'active' : 'inactive' ?>">
                                <div class="horario-info">
                                    <span class="dia"><?= $h['diaSemana'] ?></span>
                                    <span class="hora">
                                        <?= substr($h['horaInicio'], 0, 5) ?> - <?= substr($h['horaFin'], 0, 5) ?>
                                    </span>
                                </div>
                                <form method="post" class="horario-actions">
                                    <input type="hidden" name="cambiar_estado" value="1">
                                    <input type="hidden" name="idHorario" value="<?= $h['idHorario'] ?>">
                                    <input type="hidden" name="nuevo_estado" value="<?= $h['activo'] ? '0' : '1' ?>">
                                    <button type="submit" class="btn-small <?= $h['activo'] ? 'btn-warning' : 'btn-success' ?>">
                                        <?= $h['activo'] ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</body>
</html>
