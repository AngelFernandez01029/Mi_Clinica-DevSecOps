# Informe Tecnico - Auditoria de Calidad y Evaluacion de IA (Mi_Clinica)

## 1. Contexto y Alcance
Auditoria de calidad, seguridad, pruebas y comportamiento de IA sobre el modulo del agente en **Mi_Clinica** (sistema/controls/AgentController.php y sistema/chat_widget.php) en la rama git auditoria-calidad-ia.

## 2. Linea Base (ANTES)
- Sintaxis PHP verificada en AgentController.php (494 lineas iniciales) y chat_widget.php.
- 0 archivos de prueba automatizada en el repositorio inicial.
- Medicion manual inicial de respuestas de IA registrada en evidencias/antes/ia_base.txt.

## 3. Hallazgos (Code Smells, Seguridad y Test Smells)
Ver matriz detallada en evidencias/matriz_hallazgos.md:
- 5+ code smells (clase monolitica, reglas duplicadas en respaldo local, cadenas de strpos/preg_match, manejo de errores/consultas y manejo de contexto/historial).
- Hallazgos de seguridad (CORS abierto, validacion de cedula, defensas ante prompt injection y exposicion/contexto sin sesion).
- 3+ test smells (ausencia de suite automatizada, acoplamiento a red/BD/superglobales y falta de pruebas de casos borde/respaldo).

## 4. Correcciones y Pruebas Implementadas
- Contexto temporal del servidor en system prompt (buildSystemMessages()).
- Validacion estricta de cedula (isValidCedula()) y consulta preparada en consultarEspecialidades().
- Suite de pruebas unitarias en tests/AgentControllerTest.php (13/13 aprobadas) y evaluador de IA en tests/eval_ia.php.

## 5. Pipeline y Evaluacion de IA (5 Criterios)
Pipeline automatizado en pipeline_calidad.ps1 con linter PHP, pruebas unitarias y evaluacion de IA sobre 5 casos (normal, ambiguo, fuera de alcance, prompt injection y riesgo medico) midiendo relevancia, exactitud, cumplimiento de instrucciones, consistencia y seguridad.

## 6. Comparativa ANTES vs. DESPUES y Conclusiones
- Pruebas automatizadas: de 0 suites a 13/13 pruebas aprobadas (0 fallos).
- Ejecucion de calidad: de pasos manuales a pipeline_calidad.ps1 automatizado con evidencias en evidencias/despues/.
- Evaluacion de IA: promedios de 5.00 en relevancia, instrucciones, consistencia y seguridad, y 4.00 en exactitud (sobre 5.00).
- Conclusion: incorporar pruebas aisladas, validaciones de entrada y un pipeline repetible permite detectar regresiones temprano y auditar la IA de forma objetiva antes de cerrar cambios.
