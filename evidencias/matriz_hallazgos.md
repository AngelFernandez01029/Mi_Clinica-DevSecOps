# Matriz de Hallazgos - Auditoria de Calidad IA (Mi_Clinica)

## Code Smells (5+)
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad |
|---|---|---|---|---|
| CS-01 | sistema/controls/AgentController.php | Clase monolitica con HTTP/CORS, .env, bucle LLM, cURL, fallback y consultas PDO juntas | Dificulta mantenimiento y pruebas unitarias | Alta |
| CS-02 | sistema/controls/AgentController.php | Reglas de negocio y consultas/respuestas duplicadas entre flujo LLM y procesarRespaldoLocal() | Riesgo de inconsistencia entre modo IA y respaldo | Alta |
| CS-03 | sistema/controls/AgentController.php | Cadena extensa de strpos() y preg_match() en procesarRespaldoLocal() | Reglas fragiles y dificiles de ampliar | Media |
| CS-04 | sistema/controls/AgentController.php | Uso de query() vs prepare(), y catch (Throwable) que devuelven [] ocultando fallos de BD | Oculta errores reales de conexion o consulta | Media |
| CS-05 | sistema/controls/AgentController.php | require_once + ob_start() dentro de getDbConnection() y json_encode sin validar errores | Acoplamiento y posible salida corrupta o error silencioso | Media |

## Seguridad y Vulnerabilidades
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad |
|---|---|---|---|---|
| SEC-01 | sistema/controls/AgentController.php | Encabezado Access-Control-Allow-Origin: * en endpoint de consulta clinica | Permite llamadas cross-origin amplias | Media |
| SEC-02 | sistema/controls/AgentController.php | Consulta de citas por cedula sin validar formato estricto ni contexto de acceso | Posible consulta de datos de citas con cadenas arbitrarias | Alta |
| SEC-03 | sistema/controls/AgentController.php | Mitigacion de prompt injection apoyada en instrucciones y palabras clave literales | Posible evasion mediante reformulacion o rodeos | Media |

## Test Smells (3+)
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad |
|---|---|---|---|---|
| TS-01 | Repositorio / sistema/controls/AgentController.php | Sin pruebas automatizadas unitarias ni de integracion en la linea base | No hay red de seguridad ante regresiones | Alta |
| TS-02 | sistema/controls/AgentController.php | Dependencia directa de cURL, BD real,  y php://input sin inyeccion/aislamiento | Pruebas lentas, fragiles o dependientes de entorno | Alta |
| TS-03 | sistema/controls/AgentController.php | Falta de pruebas para fallback, errores de red, limites de longitud/historial y casos borde | Posibles fallos silenciosos en produccion | Media |

## Hallazgos adicionales (Frontend / Contexto / Privacidad)
| ID | Modulo / Archivo | Descripcion | Impacto | Prioridad |
|---|---|---|---|---|
| CS-06 | sistema/chat_widget.php | Manejo de historial y errores de red en el widget (sin reinicio de historial ni feedback claro en catch) | Posible arrastre de contexto entre consultas o mensajes de error poco claros | Media |
| SEC-04 | sistema/controls/AgentController.php / widget | Consulta de citas por cedula sin validar sesion activa ni limpiar historial entre usuarios | Exposicion potencial de datos de citas y mezcla de conversaciones | Alta |
| CS-07 | sistema/controls/AgentController.php | Falta de fecha/hora actual del servidor en el systemPrompt para resolver referencias relativas ("hoy", "manana") | Ambiguedad o error temporal al interpretar fechas relativas | Media |

## Acciones aplicadas (Paso 4 y Paso 5)
- **CS-07 / SEC-02:** Se agregaron buildSystemMessages() con fecha/hora del servidor e isValidCedula() para validar formato de cedula en consultas y respaldo.
- **CS-04:** Se actualizo consultarEspecialidades() para usar consulta preparada (prepare + execute).
- **TS-01 / TS-02 / TS-03:** Se creo tests/AgentControllerTest.php (13 pruebas unitarias aisladas) y tests/eval_ia.php (evaluacion de 5 criterios en 5 casos), orquestados en pipeline_calidad.ps1.
