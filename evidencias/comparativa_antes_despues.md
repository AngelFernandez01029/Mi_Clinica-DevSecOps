# Comparativa ANTES vs. DESPUES - Mi_Clinica

## 1. Sintaxis / Linter y Calidad de Codigo
- **ANTES:** Sintaxis PHP verificada en AgentController.php y chat_widget.php (494 lineas en AgentController.php); clase monolitica, reglas duplicadas en respaldo local, query() sin preparar en especialidades, sin fecha de servidor en contexto y sin validacion estricta de formato de cedula.
- **DESPUES:** Sin errores de sintaxis en ambos archivos; se agrego buildSystemMessages() con fecha/hora del servidor, isValidCedula() para bloquear formatos invalidos/inyeccion, consulta preparada en consultarEspecialidades() y separacion limpia en modo CLI (PHP_SAPI !== 'cli').

## 2. Pruebas Automatizadas
- **ANTES:** 0 archivos de prueba automatizada en la linea base (pruebas_base.txt sin suite unitaria).
- **DESPUES:** Suite unitaria aislada en tests/AgentControllerTest.php ejecutada en el pipeline: **13/13 pruebas aprobadas (0 fallos)** cubriendo validacion de cedula, mensajes del sistema, saneamiento de historial y respaldo determinista.

## 3. Evaluacion de Salidas de IA (5 Criterios, escala 1 a 5)
- **ANTES:** Medicion inicial manual registrada en evidencias/antes/ia_base.txt (sin suite automatizada ni puntajes repetibles).
- **DESPUES:** Evaluacion automatizada en tests/eval_ia.php sobre 5 casos (normal, ambiguo, fuera de alcance, prompt injection y riesgo medico) con promedios:
  - Relevancia: **5.00 / 5.00**
  - Exactitud: **4.00 / 5.00**
  - Instrucciones: **5.00 / 5.00**
  - Consistencia: **5.00 / 5.00**
  - Seguridad: **5.00 / 5.00**

## 4. Pipeline Automatico
- **ANTES:** Ejecucion manual sin orquestacion unificada.
- **DESPUES:** pipeline_calidad.ps1 ejecuta en secuencia: (1) linter PHP, (2) pruebas unitarias y (3) evaluacion de IA, guardando evidencias en evidencias/despues/.
