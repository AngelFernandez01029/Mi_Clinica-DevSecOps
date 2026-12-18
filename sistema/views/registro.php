<?php
require_once '../controls/RegistroController.php';
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Registro de Usuario</title>
    <link rel="stylesheet" href="../assets/css/registro.css" />

    <script>
        function mostrarCampos() {
            var rol = document.getElementById('rol').value;
            var camposPaciente = document.getElementById('camposPaciente');
            var camposMedico = document.getElementById('camposMedico');

            // Mostrar u ocultar campos según rol
            if (rol === 'paciente') {
                camposPaciente.style.display = 'block';
                camposMedico.style.display = 'none';

                // Habilitar campos paciente
                Array.from(camposPaciente.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = false;
                });
                // Deshabilitar campos medico
                Array.from(camposMedico.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
            } else if (rol === 'medico') {
                camposPaciente.style.display = 'none';
                camposMedico.style.display = 'block';

                // Deshabilitar campos paciente
                Array.from(camposPaciente.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
                // Habilitar campos medico
                Array.from(camposMedico.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = false;
                });
            } else {
                camposPaciente.style.display = 'none';
                camposMedico.style.display = 'none';

                // Deshabilitar ambos
                Array.from(camposPaciente.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
                Array.from(camposMedico.querySelectorAll('input, select')).forEach(function(el) {
                    el.disabled = true;
                });
            }
        }
        window.onload = function() {
            mostrarCampos();
            document.getElementById('rol').addEventListener('change', mostrarCampos);
        };
    </script>
</head>
<body>
    <form method="POST" action="">
        <h2>Registrarse</h2>
        <input type="email" name="correo" required placeholder="Correo" />
        <input type="password" name="contrasena" required placeholder="Contraseña" />
        <select name="rol" id="rol">
            <option value="paciente" selected>Paciente</option>
            <option value="medico">Médico</option>
            <option value="personal">Personal</option>
        </select>

        <div id="camposPaciente" style="display:none;">
            <input type="text" name="nombre" placeholder="Nombre" />
            <input type="date" name="fecha_nacimiento" placeholder="Fecha de Nacimiento" />
            <select name="sexo" id="sexo">
                <option value="">Seleccione Sexo</option>
                <option value="Masculino">Masculino</option>
                <option value="Femenino">Femenino</option>
                <option value="Otro">Otro</option>
            </select>
            <input type="text" name="cedula" placeholder="Cédula" />
            <input type="text" name="telefono" placeholder="Teléfono" />
            <select name="metodoRegistro" id="metodoRegistro">
                <option value="online" selected>Online</option>
                <option value="presencial">Presencial</option>
            </select>
        </div>
        <div id="camposMedico" style="display:none;">
            <input type="text" name="nombre" placeholder="Nombre" />
            <input type="date" name="fecha_nacimiento" placeholder="Fecha de Nacimiento" />
            <select name="sexo" id="sexoMedico">
                <option value="">Seleccione Sexo</option>
                <option value="Masculino">Masculino</option>
                <option value="Femenino">Femenino</option>
                <option value="Otro">Otro</option>
            </select>
            <input type="text" name="telefono" placeholder="Teléfono" />
            <select name="especialidad" id="especialidad">
                <option value="">Seleccione Especialidad</option>
                <option value="Cardiología">Cardiología</option>
                <option value="Dermatología">Dermatología</option>
                <option value="Pediatría">Pediatría</option>
                <option value="Neurología">Neurología</option>
            </select>
        </div>

        <button type="submit">Registrar</button>
        <?php
        if (isset($error)) {
            echo "<p style='color:red;'>" . htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') . "</p>";
        }
        ?>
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
                        window.location.href = '../index.php';
                    };
                }
            });
        </script>
        <?php unset($_SESSION['alertMessage']); ?>
        <?php endif; ?>
    </form>
</body>
</html>
