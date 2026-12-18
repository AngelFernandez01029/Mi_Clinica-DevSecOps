# Matriz de Hallazgos - Auditoria de Calidad IA (Mi_Clinica)

## Code Smells (7 identificados)
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad | Estado |
|---|---|---|---|---|---|
| CS-01 | `sistema/controls/AgentController.php` | Clase monolitica con HTTP/CORS, `.env`, bucle LLM, cURL, fallback y consultas PDO juntas | Dificulta mantenimiento y pruebas unitarias | Alta | **Corregido** (modularizado en `EnvLoader`, `OllamaClient`, `ClinicAgentRepository`, `FallbackResponder`) |
| CS-02 | `sistema/controls/AgentController.php` | Reglas de negocio y autorizacion duplicadas entre flujo LLM y `procesarRespaldoLocal()` | Riesgo de inconsistencia entre modo Ollama y respaldo | Alta | **Corregido** (politica unificada en `authorizeAppointmentLookup()`) |
| CS-03 | `sistema/controls/AgentController.php` | Cadena extensa de `strpos()` y `preg_match()` en `procesarRespaldoLocal()` | Reglas fragiles y dificiles de ampliar | Media | **Corregido** (`FallbackResponder::INTENT_RULES` basado en tabla) |
| CS-04 | `sistema/controls/AgentController.php` | Uso de `query()` vs `prepare()`, y `catch (Throwable)` ocultando fallos de BD | Oculta errores reales de conexion o consulta | Media | **Corregido** (PDO `prepare()`/`execute()` + `lastError` en `ClinicAgentRepository`) |
| CS-05 | `sistema/controls/AgentController.php` | `require_once` + `ob_start()` dentro de `getDbConnection()` y `json_encode` sin validar errores | Acoplamiento y posible error silencioso | Media | **Corregido** (inyeccion opcional de PDO/repositorio + `sendJson()` validado) |
| CS-06 | `sistema/chat_widget.php` | Manejo de historial y errores de red en el widget sin reinicio ni timeout explicito | Posible arrastre de contexto entre usuarios | Media | **Corregido** (boton "Nueva", `AbortController` y `credentials: 'same-origin'`) |
| CS-07 | `sistema/controls/AgentController.php` | Falta de fecha/hora actual del servidor en el `systemPrompt` para resolver "hoy" o "manana" | Ambiguedad temporal en Ollama | Media | **Corregido** (`buildSystemMessages()`) |

## Seguridad y Vulnerabilidades (4 identificadas)
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad | Estado |
|---|---|---|---|---|---|
| SEC-01 | `sistema/controls/AgentController.php` | Encabezado `Access-Control-Allow-Origin: *` abierto en endpoint de consulta clinica | Permite llamadas cross-origin amplias | Media | **Corregido** (`resolveAllowedOrigin()` + `ALLOWED_ORIGINS` sin `*`) |
| SEC-02 | `sistema/controls/AgentController.php` | Consulta de citas por cedula sin validar formato estricto | Posible consulta con cadenas arbitrarias o SQLi | Alta | **Corregido** (`isValidCedula()`) |
| SEC-03 | `sistema/controls/AgentController.php` | Mitigacion de prompt injection apoyada en instrucciones y palabras clave literales | Posible evasion mediante reformulacion | Media | Mitigacion reforzada (`systemPrompt` + `sanitizeHistory()` + reglas + pruebas en vivo Ollama) |
| SEC-04 | `sistema/controls/AgentController.php` / widget | Consulta de citas por cedula sin validar sesion activa ni pertenencia | Exposicion potencial de datos de citas entre usuarios | Alta | **Corregido** (`authorizeAppointmentLookup()` exige `$_SESSION['user']` y valida cedula propia para rol `paciente`) |

## Test Smells (3 identificados)
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad | Estado |
|---|---|---|---|---|---|
| TS-01 | Repositorio / `AgentController.php` | Sin pruebas automatizadas unitarias ni de integracion en la linea base | No hay red de seguridad ante regresiones | Alta | **Corregido** (`tests/AgentControllerTest.php`, 22 pruebas PASS) |
| TS-02 | `sistema/controls/AgentController.php` | Dependencia directa de cURL, BD real, headers HTTP y `php://input` sin inyeccion/aislamiento | Pruebas fragiles y warnings CLI | Alta | **Corregido** (inyeccion de dependencias + guardas `PHP_SAPI !== 'cli'`) |
| TS-03 | `sistema/controls/AgentController.php` | Falta de pruebas para fallback, CORS, sesion, limites de historial y casos borde | Posibles fallos silenciosos en produccion | Media | **Corregido** (22 aserciones + `tests/eval_ia.php --mode=auto`) |
