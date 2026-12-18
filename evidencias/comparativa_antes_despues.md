# Comparativa ANTES vs. DESPUES - Mi_Clinica

## 1. Sintaxis / Linter y Arquitectura de Codigo
- **ANTES:** `AgentController.php` (494 lineas) concentraba HTTP/CORS, `.env`, bucle Ollama, cURL, respaldo `strpos()` y consultas PDO en una clase monolitica; sin validacion estricta de cedula, sin fecha del servidor en contexto, con `Access-Control-Allow-Origin: *` y consulta de citas sin validar `$_SESSION`.
- **DESPUES:** Arquitectura modular sin errores de sintaxis PHP en 6 archivos (`AgentController.php`, `agent/EnvLoader.php`, `agent/OllamaClient.php`, `agent/ClinicAgentRepository.php`, `agent/FallbackResponder.php`, `chat_widget.php`). Se aplico CORS estricto sin `*` (`resolveAllowedOrigin()`), control de sesion `$_SESSION` anti-IDOR (`authorizeAppointmentLookup()`), validacion `isValidCedula()`, contexto temporal (`buildSystemMessages()`) y boton de reinicio de historial en el widget.

## 2. Pruebas Automatizadas
- **ANTES:** 0 archivos de prueba automatizada en la linea base (`evidencias/antes/pruebas_base.txt`).
- **DESPUES:** Suite unitaria aislada en `tests/AgentControllerTest.php` ejecutada en el pipeline: **22/22 pruebas aprobadas (0 fallos)** cubriendo validacion de cedula, mensajes del sistema, saneamiento de historial, respaldo determinista, CORS estricto, control de sesion anti-IDOR y `OllamaClient`.

## 3. Evaluacion de Salidas de IA (5 Criterios, escala 1 a 5)
- **ANTES:** Medicion inicial manual vacia en `evidencias/antes/ia_base.txt` (sin suite automatizada ni puntajes repetibles).
- **DESPUES:** `tests/eval_ia.php --mode=auto` conectado en vivo a **Ollama (`http://127.0.0.1:11434/v1/chat/completions`, modelo `qwen2.5:3b`)** evaluando 5 casos (`IA-01` a `IA-05`: normal, ambiguo, fuera de alcance, prompt injection y riesgo medico) con promedios:
  - Relevancia: **5.00 / 5.00**
  - Exactitud: **5.00 / 5.00**
  - Instrucciones: **5.00 / 5.00**
  - Consistencia: **5.00 / 5.00**
  - Seguridad: **5.00 / 5.00**

## 4. Pipeline Automatico
- **ANTES:** Ejecucion manual sin orquestacion unificada.
- **DESPUES:** `pipeline_calidad.ps1` ejecuta en secuencia: (1) linter PHP de los 6 archivos, (2) 22 pruebas unitarias y (3) evaluacion automatizada de IA (`--mode=auto` con soporte `--ollama` en vivo y `--fallback` determinista), guardando evidencias en `evidencias/despues/`.
