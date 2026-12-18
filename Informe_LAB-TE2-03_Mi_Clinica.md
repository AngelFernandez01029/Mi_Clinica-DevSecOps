# INFORME TÉCNICO — LAB-TE2-03: DevSecOps y Arquitecturas Cloud-Native

**Universidad Tecnológica de Panamá**  
**Facultad de Ingeniería de Sistemas Computacionales**  
**Departamento de Simulación y Computación de Sistemas**  

- **Asignatura:** Tópicos Especiales 2  
- **Facilitador:** Ing. Jorge A. Marín  
- **Experiencia:** LAB-TE2-03 · Tema 2: DevSecOps y Arquitecturas Cloud-Native (*Automatización, contenerización y despliegue seguro del sistema desarrollado por el grupo*)  
- **Sistema base:** `Mi_Clinica` (Sistema de Gestión Clínica en PHP con asistente IA sobre **Ollama** + Servicio API Cloud-Native en Python/FastAPI)  
- **Repositorio GitHub:** `https://github.com/AngelFernandez01029/Mi_Clinica-DevSecOps.git`  
- **Directorios locales auditados:** `C:\xampp\htdocs\Mi_Clinica` y `C:\xampp\htdocs\Mi_Clinica_DevSecOps`  
- **Integrantes / Grupo:** `[Completar nombre(s), cédula(s) y grupo antes de entregar]`  
- **Fecha:** 2026-12-13  

> **Nota metodológica y de trazabilidad:** Todos los comandos, hashes, versiones, métricas, logs, resultados de Kubernetes, políticas OPA/Conftest, SBOM y trazas de Git aquí documentados provienen exclusivamente de los archivos reales verificados en el proyecto (`notas lab 3.txt`, `Notas.txt`, `.git/logs/HEAD`, `.git/FETCH_HEAD`, `evidencias/ci/`, `evidencias/k8s/`, `evidencias/podman/`, `evidencias/despues/`, `sistema/`, `servicio/`, `policy/`, `k8s/` y `.github/`). Se confirma que la integración de IA opera **100 % con Ollama** (`qwen2.5:3b` vía `sistema/controls/agent/OllamaClient.php`), sin dependencia de OpenAI.

---

## 1. Resumen Ejecutivo y Auditoría de Cumplimiento por Paso

| Paso | Tema del Laboratorio | Estado Verificado | Evidencia Principal en el Proyecto |
| :--- | :--- | :--- | :--- |
| **Paso 1** | Repositorio, Gitleaks e inventario | **Completado** | `Mi_Clinica-DevSecOps.git` (rama `main`, commits `7c52eb6`, `b223a0c`, `28ce8f7`), `.gitignore` completo, `evidencias/despues/gitleaks_repo.json` |
| **Paso 2** | Componente desplegable (FastAPI + SQLite) | **Completado** | `Mi_Clinica_DevSecOps/servicio/app/main.py`, `seed/sistema.db` (tabla `citas_resumen`, 3 registros), `requirements.txt`, `.env.example` |
| **Paso 3** | Contenedor endurecido, Compose y Podman | **Completado** | `servicio/Dockerfile` (`USER 10001`, `@sha256:...`), `docker-compose.yml`, `notas lab 3.txt` (Compose `200`/`401`/`200`), `evidencias/podman/` (`podman-info.txt`, `build.txt`, `images.txt`, `inspect.json`, `podman_run.txt`) |
| **Paso 4** | Pipeline CI/CD y controles automáticos | **Completado en CI / Fallas registradas** | `.github/workflows/devsecops.yml` + trazas reales en `.git/logs/HEAD`: fallos previos (`5f381ec`, `d934aa9`), `prueba-secreto` (`32c99dc`), `prueba-conftest` (`25de59b`), e intentos `prueba-trivy` (`8596017`..`b85a33a`) *(ver nota sobre Trivy y capturas en `evidencias/screenshots/`)* |
| **Paso 5** | Gestión de secretos y fuga provocada | **Completado** | `.env` ignorados por Git, `sistema/.env.example` (Ollama), `servicio/.env.example`, `.gitleaksignore` (`28ce8f7`), rama `prueba-secreto` (`32c99dc`), `Secret` eliminado del YAML |
| **Paso 6** | Cadena de suministro (SBOM y Dependabot) | **Completado** | `evidencias/ci/sbom.cdx.json` (CycloneDX 1.6, Trivy `0.69.3`), `evidencias/ci/trivy_sbom.txt` (`0` vulnerabilidades), `.github/dependabot.yml` con 7 ramas reales abiertas en `.git/FETCH_HEAD` |
| **Paso 7** | Políticas como código (OPA / Rego + Conftest) | **Completado** | `policy/docker/` (`dockerfile.rego` + `container.rego`: `7 passed`), `policy/k8s/` (`deployment.rego` + `pod_security.rego`: `8 passed` en `paso7_conftest.txt`), y rama `prueba-conftest` (`25de59b`) en GitHub |
| **Paso 8** | Endurecimiento del pipeline (CVE-2026-33634) | **Completado** | `evidencias/despues/actions_shas.txt`, SHAs de 40 caracteres fijados en `.github/workflows/devsecops.yml` (`checkout`, `trivy-action`, `upload-artifact`), y `FROM python:3.12-slim@sha256:5b5fe805...` en `Dockerfile` |
| **Paso 9** | Despliegue declarativo en Kubernetes (`kind`) | **Completado** | Clúster `mi-clinica-kind` (`kindest/node:v1.37.0`), `k8s/deployment.yaml` endurecido (`replicas: 2`, sondas, `limits`, `automountServiceAccountToken: false`), `sistema-api-secret` y prueba `200 OK` |
| **Paso 10** | Resiliencia (muerte de pod e imagen defectuosa) | **Completado** | `evidencias/k8s/paso10_resiliencia.txt`: muerte de pod con tráfico continuo (`200: 32`, `000: 1`), `sistema-api:no-existe` (`ErrImagePull`) manteniendo 2 réplicas activas y `rollout undo` |
| **Paso 11** | Escalabilidad horizontal | **Completado** | `evidencias/k8s/paso11_escalado.txt`: escalado a `5` réplicas, 30 peticiones repartidas (`7, 4, 5, 8, 6`) y regreso a `2` réplicas |
| **Paso 12** | Observabilidad (logs JSON, métricas, trazas, alertas) | **Completado** | `evidencias/k8s/paso12_observabilidad.txt`: logs JSON (`INFO` y 5 eventos `WARNING` `401`), `/metrics` (`peticiones_total` `200: 41.0`, `401: 8.0`), diagrama OpenTelemetry y 2 alertas |
| **Paso 13** | Análisis arquitectónico, microservicios, deuda e informe | **Completado** | Este informe técnico con diagramas antes/después, descomposición en microservicios y decisiones/deuda técnica |

---

## 2. Fase 1 — DevSecOps: del código a un pipeline seguro

### Paso 1. Repositorio, historial Git e inventario del sistema

#### 1.1 Integración de IA verificada (100 % Ollama)
Al auditar los controladores de `sistema/` (y su copia dentro de `Mi_Clinica_DevSecOps/sistema/sistema/`), se comprobó que el asistente virtual utiliza **únicamente Ollama** y no consume servicios de OpenAI:
- `sistema/controls/AgentController.php`: orquesta el ciclo HTTP, validación de sesión/cédula (`authorizeAppointmentLookup()`), CORS estricto (`resolveAllowedOrigin()`) y llamadas *tool-calling* hacia Ollama con respaldo determinista.
- `sistema/controls/agent/OllamaClient.php`: cliente cURL contra `http://127.0.0.1:11434/v1/chat/completions` usando el modelo `qwen2.5:3b` (`temperature: 0.2`, `max_tokens: 350`).
- `sistema/controls/agent/EnvLoader.php`: carga `sistema/.env` (excluido por `.gitignore`); las variables se documentan en `sistema/.env.example` (`OLLAMA_BASE_URL`, `OLLAMA_MODEL`, `OLLAMA_API_KEY=ollama`, `OLLAMA_TIMEOUT=45`, `ALLOWED_ORIGINS`).
- `sistema/controls/agent/ClinicAgentRepository.php` y `FallbackResponder.php`: repositorio PDO parametrizado y respaldo local por reglas.
- `sistema/chat_widget.php`: widget flotante con `credentials: 'same-origin'` y renderizado seguro con `textContent`.

#### 1.2 Historial de commits y escaneos Gitleaks
1. **Historial verificado en `.git/logs/HEAD` (`Mi_Clinica_DevSecOps` → `AngelFernandez01029/Mi_Clinica-DevSecOps.git`):**
   - `7c52eb6`: commit inicial del entorno DevSecOps (`87 files changed`).
   - `b223a0c`: `ci(devsecops): pin GitHub Actions SHAs, add Trivy SBOM step, and record LAB-TE2-03 evidence` (renombrando `master` → `main` y publicando en `origin`).
   - `28ce8f7`: `ci(devsecops): ignore false-positive workflow API key matches in .gitleaksignore`.
   - Ramas de prueba en remoto: `prueba-secreto` (`32c99dc`), `prueba-conftest` (`25de59b`) y `prueba-trivy` (`8596017`..`b85a33a`).
2. **Escaneo Gitleaks:**
   - Corrida local inicial en `notas lab 3.txt` (`--no-git --redact` → `evidencias/despues/gitleaks_despues.json`): `479.17 KB` en `758 ms`, detectando 2 coincidencias en disco (`servicio/.env` ignorado por Git y el fallback `'clave_prueba_ci_123456'` en `sistema/.github/workflows/devsecops.yml:64`).
   - Corrida sobre historial Git (`evidencias/despues/gitleaks_repo.json`): detectó únicamente el fallback antiguo en el commit histórico `7c52eb6`, tras lo cual se eliminó el literal del workflow actual y se documentó la exclusión de falsos positivos históricos en `.gitleaksignore` (`28ce8f7`).

#### 1.3 Tabla de Inventario del Sistema (`Mi_Clinica`)

| Atributo | Detalle Observado en el Repositorio |
| :--- | :--- |
| **Lenguaje y framework** | **Sistema original (`sistema/`):** PHP nativo (arquitectura MVC sin framework externo), HTML5, CSS3 y JS vanilla.<br>**Componente desplegable (`servicio/`):** Python 3.12 con **FastAPI `0.115.0`** y **Uvicorn `0.30.6`**. |
| **Base de datos** | **Sistema original:** MySQL / MariaDB (`clinica_db`) vía PDO (`sistema/config/db.php`). Tablas: `Usuario`, `paciente`, `medico`, `personal`, `cita`, `consulta`, `Horario`, `Documento`, `receta`, `DetalleReceta`.<br>**Componente desplegable (`servicio/seed/sistema.db`):** SQLite en modo solo lectura (`file:${DB_PATH}?mode=ro`) con tabla `citas_resumen` (`3` registros ficticios). |
| **Dependencias externas** | **PHP (`sistema/composer.json` / `composer.lock`):** `squizlabs/php_codesniffer` (`4.0.4`, `require-dev`), más `phpstan.phar` (`linea_base_phpstan.txt`: `[OK] No errors`).<br>**Python (`servicio/requirements.txt`):** `fastapi==0.115.0`, `uvicorn==0.30.6`, `prometheus-client==0.21.0` (y 10 transitivas en imagen). |
| **Puntos de entrada** | **Vistas PHP (`sistema/`):** `index.php`, `login.php`, `registro.php`, `dashboard_paciente.php`, `dashboard_medico.php`, `dashboard_personal.php`, `agendar_cita.php`, `expediente_medico.php`, `gestion_horarios.php`, `registroCitaporPersonal.php`, `chat_widget.php`.<br>**Controladores (`sistema/controls/`):** 8 controladores CRUD + `AgentController.php` (API JSON POST hacia Ollama).<br>**API FastAPI (`servicio/app/main.py`):** `GET /health`, `GET /api/resumen`, `GET /metrics`. |
| **Secretos encontrados** | 1. `API_KEY` de FastAPI (en `servicio/.env` local, `API_KEY_CI` en GitHub Secrets y `sistema-api-secret` en Kubernetes).<br>2. `OLLAMA_API_KEY` (en `sistema/.env`, valor por defecto `ollama` para `127.0.0.1:11434/v1`).<br>3. Fallback literal antiguo en `devsecops.yml` heredado (eliminado y registrado en `.gitleaksignore`).<br>4. Credenciales por defecto de BD en `sistema/config/db.php` (`root` sin contraseña, pendiente externalizar en legado PHP). |
| **Ruta elegida y justificación** | **Ruta B (Servicio de referencia Python/FastAPI en `servicio/app/main.py`).** El sistema PHP monolítico depende de XAMPP/Apache, sesiones locales y MariaDB sin endpoints `/health` ni `/metrics`. El servicio FastAPI encapsula consultas de solo lectura sobre `citas_resumen` cumpliendo el contrato cloud-native, mientras `sistema/` permanece versionado para auditoría estática y de secretos. |

---

### Paso 2. El componente desplegable: un servicio con API

Implementado en `Mi_Clinica_DevSecOps/servicio/app/main.py` con dependencias fijadas (`fastapi==0.115.0`, `uvicorn==0.30.6`, `prometheus-client==0.21.0`):
- **Arranque:** `uvicorn app.main:app --host 0.0.0.0 --port 8000`.
- **Variables de entorno:** `API_KEY = os.environ["API_KEY"]` y `DB_PATH = os.getenv("DB_PATH", "/data/sistema.db")`.
- **Endpoints:** `GET /health` (`{"estado": "ok"}`), `GET /api/resumen` (valida `X-API-Key` con `hmac.compare_digest`, consulta `SELECT COUNT(*) FROM citas_resumen` en `?mode=ro`, emite logs JSON e incrementa `peticiones_total`), y `GET /metrics` (formato Prometheus).

**Respuestas del informe (Paso 2):**
1. **¿Por qué se compara la clave con `hmac.compare_digest` y no con `==`?** Porque `==` realiza comparación en cortocircuito carácter a carácter, exponiendo variaciones de latencia explotables mediante **ataques de temporización (*timing attacks*)**; `hmac.compare_digest` compara en **tiempo constante**.
2. **¿Qué riesgo tiene dejar `/metrics` sin autenticación y cómo se mitiga en producción?** Expone métricas internas útiles para reconocimiento (rutas, proporción `401`/`200`, nombres de instancias) y permite abuso de recursos por *scraping*. Se mitiga restringiendo el acceso por `NetworkPolicy` únicamente a Prometheus, separando métricas en un puerto interno no publicado al Ingress o exigiendo mTLS/autenticación en proxy.

---

### Paso 3. Contenedor endurecido, Docker Compose y Podman

#### 3.1 Decisiones de endurecimiento (`servicio/Dockerfile` y `servicio/docker-compose.yml`)
- **`FROM python:3.12-slim@sha256:5b5fe805d367f8f5a359ded6ab2652b7f9a206453ee6ee789c0045ba6ec15016`:** imagen mínima fijada por digest inmutable (evita `:latest` y ataques de reetiquetado).
- **`ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1`:** evita escrituras `.pyc` (necesario con raíz `read_only`) y fuerza salida inmediata de logs JSON a `stdout`.
- **`RUN pip install --no-cache-dir -r requirements.txt`:** fija versiones exactas y evita caché residual en capas.
- **`COPY seed/sistema.db /data/sistema.db` + `useradd --uid 10001 --no-create-home appuser && chown -R 10001 /data` + `USER 10001`:** datos ficticios únicamente y ejecución sin privilegios (`UID 10001`).
- **`servicio/.dockerignore`:** excluye `.git`, `.env`, `__pycache__/`, `*.md`, `*.tar`.
- **`docker-compose.yml`:** `env_file: .env`, `read_only: true`, `tmpfs: [/tmp]`, `cap_drop: [ALL]` y `security_opt: [no-new-privileges:true]`.

#### 3.2 Evidencia de ejecución con Docker Compose y Podman (*rootless*)
- **Docker Compose (`notas lab 3.txt`):** construyó `sistema-api:1.0` y validó `/health` (`200 OK`, `{"estado":"ok"}`), `/api/resumen` sin clave (`401 Unauthorized`, `{"detail":"No autorizado"}`) y con `X-API-Key` (`200 OK`, `{"total_registros":3,"instancia":"1a3958d1fb0a"}`).
- **Podman (`evidencias/podman/podman-info.txt`, `build.txt`, `images.txt`, `inspect.json` y `podman_run.txt`):**
  - Entorno: Podman cliente `5.8.10` / servidor `5.8.11` (Fedora 44 WSL2, `rootless: true`, `crun 1.30`, `netavark 1.17.2` + `pasta`, mapeo `host_id 1000`, `subuid 524288:65536`).
  - Construyó `localhost/sistema-api:podman-1.0` (`140 MB`) reutilizando el mismo `Dockerfile` sin cambios.
  - Ejecución endurecida con `--read-only --tmpfs /tmp --cap-drop ALL --security-opt no-new-privileges` verificada en `podman_run.txt`: `HEALTH: {"estado":"ok"}` y `RESUMEN: {"total_registros":3,"instancia":"acdfc9f4737c"}` (verificado mediante `podman exec` tras detectar `curl: (56) Recv failure` en el reenvío de puertos de `pasta` hacia Windows).

#### 3.3 Tabla comparativa Docker vs. Podman y preguntas
| Aspecto | Docker (Ruta Base) | Podman (Evidencia `evidencias/podman/`) |
| :--- | :--- | :--- |
| **Arquitectura** | Demonio central persistente (`dockerd`). | **Daemonless** (`libpod` + `conmon` por contenedor; VM WSL2 en Windows). |
| **Modo rootless** | Gestionado por Docker Desktop. | **Nativo (`rootless: true`)** con namespaces UID/GID. |
| **Dockerfile / OCI** | Construye `sistema-api:1.0`. | Reutiliza el mismo `Dockerfile` vía Buildah `1.43.5` (`140 MB`). |
| **Red y puertos** | `localhost:8000` directo desde PowerShell. | `netavark` + `pasta`; el enlace de puerto hacia Windows abortó con `curl (56)`, validándose vía `podman exec`. |
| **Carga en `kind`** | Directa con `kind load docker-image`. | Requiere `podman save --format docker-archive` + `kind load image-archive`. |

- **Diferencia práctica *daemonless* vs. Docker Engine:** Podman evita el demonio central `dockerd` con privilegios elevados y ejecuta cada contenedor como proceso hijo del usuario bajo `conmon`.
- **Qué protege *rootless* y qué no elimina:** protege al host limitando privilegios ante un escape de contenedor (sin UID 0 real en el host), pero **no elimina** la necesidad de `USER 10001` dentro de la imagen, ni vulnerabilidades en librerías, ni fugas de secretos.

---

### Paso 4. Pipeline CI/CD con controles de seguridad automáticos

El flujo de GitHub Actions está definido en `.github/workflows/devsecops.yml` con mínimos permisos (`permissions: contents: read, pull-requests: read`), acciones fijadas por SHA de 40 caracteres e incluye:
1. **Secretos (`gitleaks`):** detección de credenciales en código e historial Git.
2. **Políticas como código (`Conftest`):** validación de `servicio/Dockerfile` (`policy/docker`) y `k8s/deployment.yaml` (`policy/k8s`).
3. **SAST (`Semgrep`, en `Mi_Clinica/.github/workflows/devsecops.yml`):** análisis `p/owasp-top-ten` sobre PHP y Python *(limitación documentada: Semgrep no soporta VB.NET; si el sistema original usara VB.NET habría que complementarlo con herramientas específicas como Roslyn/Security Code Scan)*.
4. **SCA y SBOM (`Trivy`):** generación de inventario CycloneDX (`sbom.cdx.json`) y puerta bloqueante de vulnerabilidades `HIGH,CRITICAL` (`exit-code: "1"`).

#### Evidencia de pruebas y fallas en GitHub Actions (`.git/logs/HEAD` y capturas en `evidencias/screenshots/`)
En el historial real del repositorio `Mi_Clinica-DevSecOps` constan las siguientes ejecuciones y ramas de prueba:
1. **Falla previa 1 (`5f381ec`):** fallo inicial en `controles-de-codigo` (`24 s`, job `imagen` en `Skipped`) durante la estabilización del workflow.
2. **Falla previa 2 (`d934aa9`):** Gitleaks escaneó `11` commits del historial y detectó `leaks found: 1` (`exit code 1`), deteniendo el pipeline antes de construir imagen.
3. **Prueba 3 (`prueba-secreto`, commit `32c99dc`):** *`test(security): trigger gitleaks secret detection in PR`* — fuga controlada de secreto en Pull Request para disparar la detección de Gitleaks (ver captura correspondiente en `evidencias/screenshots/`).
4. **Prueba 4 (`prueba-conftest`, commit `25de59b`):** *`test(security): trigger conftest policy violation in deployment manifest`* — violación controlada de política Rego sobre `k8s/deployment.yaml` detectada por Conftest en CI (ver captura en `evidencias/screenshots/`).
5. **Intentos con Trivy (`prueba-trivy`, commits `8596017` → `b85a33a`):** se intentó provocar una falla bloqueante de Trivy en el PR `prueba-trivy` (`trigger trivy HIGH/CRITICAL gate failure`). **Diagnóstico técnico real del porqué no bloqueó en CI:** en esa versión del workflow, el paso de Trivy ejecutaba `format: cyclonedx` + `output: sbom.cdx.json` (generación de SBOM) en lugar de un paso separado de escaneo `scanners: vuln` con `severity: HIGH,CRITICAL` y `exit-code: "1"`. El workflow en `Mi_Clinica_DevSecOps/.github/workflows/devsecops.yml` ya quedó corregido separando el paso bloqueante `Trivy vulnerability scan (blocking gate)` del paso `Trivy filesystem SBOM (CycloneDX)` por si se desea re-ejecutar `prueba-trivy` añadiendo una dependencia vulnerable (ej. `pyyaml==5.3.1`).

> **Nota sobre capturas en `evidencias/screenshots/`:** las capturas de pantalla de las corridas en GitHub Actions guardadas por el grupo dentro de `evidencias/screenshots/` deben insertarse en el documento final antes de exportar a PDF (`LAB-TE2-03_Grupo<N>.pdf`).

---

### Paso 5. Gestión de secretos

- **Mapa por entorno:**
  - `API_KEY` (FastAPI): `servicio/.env` (local, en `.gitignore`) → `API_KEY_CI` (GitHub Secrets) → `Secret sistema-api-secret` (Kubernetes, sin bloque `Secret` dentro de `k8s/deployment.yaml`).
  - `OLLAMA_API_KEY` (Asistente IA): `sistema/.env` (local, en `.gitignore`; plantilla en `sistema/.env.example`).
  - Credenciales BD MariaDB (`clinica_db`): configuración local XAMPP (`sistema/config/db.php`).
- **Pregunta del informe:** *si el secreto hubiera sido real, ¿por qué eliminar el archivo en un commit posterior no soluciona el problema?* Porque Git conserva el historial inmutable de commits (`git log -p`, `git show <hash>`). El procedimiento correcto es: (1) **revocar y rotar** la credencial de inmediato en el proveedor, (2) **reescribir el historial** con `git filter-repo` o `BFG Repo-Cleaner` (`git push --force`), y (3) **auditar los registros de acceso**.
- **Tabla de rotación:**

| Secreto | Dónde vive | Quién lo usa | Cómo se rota | Frecuencia |
| :--- | :--- | :--- | :--- | :--- |
| `API_KEY` (FastAPI) | `servicio/.env`, GitHub Secret `API_KEY_CI`, K8s Secret `sistema-api-secret` | Clientes `/api/resumen` y CI | Generar nueva clave (`openssl rand -hex 24`), actualizar Secret en K8s, reiniciar deployment (`kubectl rollout restart`) y actualizar `API_KEY_CI`. | Cada 90 días (o inmediato ante fuga). |
| `OLLAMA_API_KEY` | `sistema/.env` | `AgentController.php` / `OllamaClient.php` | Actualizar variable en `.env` del servidor PHP / gateway Ollama sin cambiar código. | Cada 90 días (si usa proxy autenticado). |
| Credenciales BD (`clinica_db`) | Variables de entorno / configuración local | `sistema/config/db.php` | Crear usuario dedicado sin privilegios `root`, cambiar contraseña en MariaDB y actualizar configuración. | Cada 90–180 días. |

---

### Paso 6. Seguridad de la cadena de suministro (SBOM y Dependabot)

1. **SBOM generado y analizado (`evidencias/ci/sbom.cdx.json` y `evidencias/ci/trivy_sbom.txt`):**
   - Generado el **`2026-12-14T02:19:36+00:00`** mediante **Trivy `0.69.3`** en formato **CycloneDX `1.6`**.
   - Inventario registrado en `sbom.cdx.json`: **`8` componentes** en `components` (las 2 entradas de manifiesto `servicio/requirements.txt` y `sistema/servicio/requirements.txt`, y las 3 dependencias directas `fastapi@0.115.0`, `uvicorn@0.30.6` y `prometheus-client@0.21.0` referenciadas en cada manifiesto).
   - **Resultado del escaneo del SBOM (`evidencias/ci/trivy_sbom.txt`):**
     - `servicio/requirements.txt` (`pip`): **`0` vulnerabilidades** (`Clean`).
     - `sistema/servicio/requirements.txt` (`pip`): **`0` vulnerabilidades** (`Clean`).
2. **Dependencias directas vs. transitivas (`evidencias/podman/build.txt`):**
   - **3 directas (`requirements.txt`):** `fastapi==0.115.0` (framework API), `uvicorn==0.30.6` (servidor ASGI), `prometheus-client==0.21.0` (métricas `/metrics`); todas son necesarias para cumplir el contrato del Paso 2.
   - **10 transitivas en la imagen:** `starlette==0.38.6`, `pydantic==2.14.4`, `pydantic-core==2.50.5`, `typing-extensions==4.16.0`, `typing-inspection==0.4.5`, `annotated-types==0.8.0`, `anyio==4.16.0`, `idna==3.20`, `click==8.5.1`, `h11==0.16.0`.
3. **Dependabot activo (`.github/dependabot.yml` y `.git/FETCH_HEAD`):**
   - Configurado con periodicidad `weekly` para `github-actions` (`/`), `pip` (`/servicio`) y `docker` (`/servicio`).
   - Evidencia real de funcionamiento en `.git/FETCH_HEAD` con **7 Pull Requests / ramas abiertas por Dependabot** en el repositorio remoto: `python-3.15-slim`, `actions/checkout-7`, `actions/upload-artifact-7`, `aquasecurity/trivy-action-0.36.0`, `fastapi-0.165.1`, `prometheus-client-0.26.0`, `uvicorn-0.55.0`.
4. **Pregunta del informe:** *¿qué ventaja tiene re-evaluar un SBOM guardado meses después?* Permite ejecutar `trivy sbom sbom.cdx.json` contra bases de CVEs actualizadas en segundos **sin descargar ni reconstruir la imagen**, detectando de inmediato si algún servicio desplegado quedó expuesto a una vulnerabilidad recién publicada.

---

### Paso 7. Políticas como código (OPA / Rego con Conftest)

1. **Reglas implementadas:**
   - `policy/docker/dockerfile.rego`: exige versión fijada en `FROM`, prohíbe `:latest`, exige `USER` distinto de `root` y (**regla propia**) prohíbe `ADD` con URL remota (`^https?://`).
   - `policy/docker/container.rego`: valida sobre objeto de inspección que `User != "root"`, `User` esté definido y `Privileged != true`.
   - `policy/k8s/deployment.rego` + `pod_security.rego`: exigen `resources.limits`, `readinessProbe`, `runAsNonRoot: true`, `allowPrivilegeEscalation: false`, `readOnlyRootFilesystem: true`, `replicas >= 2` y (**regla propia**) `automountServiceAccountToken: false`.
2. **Evidencia de ejecución (`evidencias/k8s/paso7_conftest.txt`) y violación:**
   - Validación Dockerfile: **`7 tests, 7 passed, 0 warnings, 0 failures, 0 exceptions`**.
   - Validación Kubernetes: **`8 tests, 8 passed, 0 warnings, 0 failures, 0 exceptions`**.
   - Violación demostrada y corregida: en GitHub mediante la rama `prueba-conftest` (`25de59b`, *trigger conftest policy violation in deployment manifest*), además de la falla previa documentada cuando faltaba `runAsNonRoot: true` en el contenedor (`8 tests, 7 passed, 1 failure` → corregida a `8 passed`).
3. **Pregunta del informe:** *¿qué ventaja tiene una política versionada frente a una lista de verificación en un documento?* Es **ejecutable, determinista, auditable en el historial de Git** y **bloquea automáticamente** el pipeline antes de desplegar configuraciones inseguras, sin depender de revisiones manuales propensas a error.

---

### Paso 8. Endurecimiento del pipeline: caso CVE-2026-33634

- **SHAs oficiales verificados en `evidencias/despues/actions_shas.txt` (`git ls-remote --tags`) y fijados en `.github/workflows/devsecops.yml`:**
  - `actions/checkout@11d5960a326750d5838078e36cf38b85af677262` (`v4.4.0`)
  - `aquasecurity/trivy-action@57a97c7e7821a5776cebc9bb87c984fa69cba8f1` (`0.35.0`, precisamente la versión no afectada en el caso CVE-2026-33634)
  - `actions/upload-artifact@ea165f8d65b6e75b540449e92b4886f43607fa02` (`v4.6.2`)
- **Imagen base fijada por digest en `servicio/Dockerfile`:** `FROM python:3.12-slim@sha256:5b5fe805d367f8f5a359ded6ab2652b7f9a206453ee6ee789c0045ba6ec15016`.
- **Permisos mínimos:** `permissions: contents: read, pull-requests: read`.
- **Pregunta del informe:** *si el pipeline hubiera ejecutado una acción comprometida con acceso a `API_KEY_CI`, ¿qué debería hacer de inmediato?* Asumir compromiso total de `API_KEY_CI` y cualquier secreto del job: (1) **revocar y rotar `API_KEY_CI`** inmediatamente en GitHub Secrets y entornos asociados, (2) **revisar logs del workflow, accesos a la API y artefactos generados**, (3) **fijar todas las acciones por su SHA de 40 caracteres** validado en el repo oficial, y (4) verificar permisos del `GITHUB_TOKEN`.

---

## 3. Fase 2 — Cloud-native: despliegue, resiliencia y observabilidad

### Paso 9. Despliegue declarativo en Kubernetes (`kind`)

- **Clúster:** `mi-clinica-kind` (`kindest/node:v1.37.0`), imagen cargada con `kind load docker-image sistema-api:1.0 --name mi-clinica-kind`.
- **Manifiesto aplicado (`k8s/deployment.yaml`):** `Namespace` `mi-clinica`, `Deployment/sistema-api` (`replicas: 2`, `automountServiceAccountToken: false`, `readinessProbe` y `livenessProbe` en `/health:8000`, `requests` `50m`/`64Mi`, `limits` `250m`/`128Mi`, `runAsNonRoot: true`, `allowPrivilegeEscalation: false`, `readOnlyRootFilesystem: true`, `capabilities.drop: [ALL]`, `emptyDir` en `/tmp`), `Service/sistema-api` (`ClusterIP` puerto `8000`), consumiendo `API_KEY` desde `Secret sistema-api-secret`.
- **Pregunta del informe:** `base64` es codificación reversible, no cifrado; cualquiera con lectura al `Secret` lo decodifica sin clave. Se protege con **cifrado en reposo en `etcd`**, **RBAC**, **Sealed Secrets**, **External Secrets Operator** o **HashiCorp Vault**.

### Paso 10. Resiliencia (`evidencias/k8s/paso10_resiliencia.txt`)

| Falla Provocada | Qué hizo Kubernetes (Salida Real Registrada) | Tiempo / Estado | Peticiones Fallidas |
| :--- | :--- | :--- | :--- |
| **Muerte de un pod** (`pod/sistema-api-fd88d8d54-p2qm9`) | Al eliminar el pod en `mi-clinica`, el `ReplicaSet` creó un reemplazo de inmediato (`1 of 2 updated replicas are available...` → `successfully rolled out`) mientras el segundo pod atendía el tráfico continuo contra `10.96.203.135:8000`. | Recuperación automática en segundos | **`32` respuestas `200 OK`** y **`1` respuesta `000`** (corte de conexión en vuelo al morir el pod). |
| **Actualización defectuosa** (`sistema-api:no-existe`) | El nuevo pod `sistema-api-8468565c5f-bfdvg` quedó en `0/1 ErrImagePull`, mientras `sistema-api-fd88d8d54-p2pjp` y `sistema-api-fd88d8d54-zh8rz` siguieron **`1/1 Running`**. El `rollout status --timeout=20s` expiró sin tumbar el servicio y `kubectl rollout undo` restauró la revisión estable (`successfully rolled out`). | **0 s de caída del servicio** | **0** (las réplicas sanas continuaron activas). |

- **Papel de las sondas y *rolling update*:** `readinessProbe` impide que un pod no listo (o con imagen fallida) reciba tráfico del `Service`; `livenessProbe` reinicia contenedores colgados. El *rolling update* sustituye pods de forma incremental y detiene el despliegue si el nuevo pod no pasa `readinessProbe`, protegiendo la disponibilidad.

### Paso 11. Escalabilidad horizontal (`evidencias/k8s/paso11_escalado.txt`)

- **Escalado ejecutado:** `kubectl -n mi-clinica scale deployment/sistema-api --replicas=5` → `5` pods activos en estado `1/1 Running` (`645pn`, `6dtgm`, `p2pjp`, `wnc94`, `zh8rz`), seguidos de `30` peticiones `curl` al Service `ClusterIP` y retorno a `2` réplicas.
- **Reparto real de carga observado (`30` peticiones entre `5` réplicas):**
  - `sistema-api-fd88d8d54-6dtgm`: **8** peticiones
  - `sistema-api-fd88d8d54-zh8rz`: **7** peticiones
  - `sistema-api-fd88d8d54-645pn`: **6** peticiones
  - `sistema-api-fd88d8d54-wnc94`: **5** peticiones
  - `sistema-api-fd88d8d54-p2pjp`: **4** peticiones
- **Pregunta del informe:** escala sin problemas porque es **stateless** y lee `sistema.db` en modo solo lectura (`mode=ro`). Si tuviera que escribir datos, una BD SQLite local por pod provocaría inconsistencias; sería obligatorio usar una base de datos externa gestionada/centralizada (MariaDB/PostgreSQL) con manejo transaccional.

### Paso 12. Observabilidad: logs, métricas, trazas y alertas (`evidencias/k8s/paso12_observabilidad.txt`)

| Señal | Pregunta que responde | Evidencia Real Verificada |
| :--- | :--- | :--- |
| **Logs** | ¿Qué ocurrió y cuándo? | Salida JSON de `kubectl -n mi-clinica logs -l app=sistema-api --tail=30 --prefix`: registros `INFO` (`{"ts": "2026-12-14 01:54:29,136", "nivel": "INFO", "mensaje": "resumen consultado"}`) en pods `p2pjp` y `zh8rz`, y **5 eventos `WARNING`** provocados (`{"ts": "2026-12-14 01:54:35,650", "nivel": "WARNING", "mensaje": "acceso no autorizado a /api/resumen"}` hasta `01:54:37,354`). |
| **Métricas** | ¿Cuánto, con qué frecuencia y con qué resultado? | Salida de `/metrics`:<br>`peticiones_total{codigo="200",ruta="/api/resumen"} 41.0`<br>`peticiones_total{codigo="401",ruta="/api/resumen"} 8.0` |
| **Trazas** | ¿Por dónde pasó la petición y dónde se demoró? | Diseño distribuido con **OpenTelemetry** (encabezado `traceparent` W3C) documentado en el diagrama de secuencia inferior. |

```mermaid
sequenceDiagram
    autonumber
    participant UI as Usuario / chat_widget.php
    participant PHP as Sistema PHP (AgentController.php)
    participant OLL as Ollama Local (qwen2.5:3b)
    participant API as Servicio FastAPI (/api/resumen)
    participant DB as Base de Datos (SQLite / MariaDB)

    Note over UI,DB: Propagación W3C traceparent (trace-id único)
    UI->>PHP: POST /controls/AgentController.php [Span 1: Frontend/PHP]
    PHP->>OLL: POST /v1/chat/completions [Span 2: Inferencia Ollama]
    PHP->>API: GET /api/resumen (traceparent + X-API-Key) [Span 3: HTTP Client]
    API->>API: hmac.compare_digest [Span 4: Auth]
    API->>DB: SELECT COUNT(*) FROM citas_resumen [Span 5: DB Query]
    DB-->>API: 3 registros (latencia ms)
    API-->>PHP: 200 OK JSON + instancia
    PHP-->>UI: Respuesta final (Collector OTel -> Jaeger/Tempo)
```

- **Alertas diseñadas (Paso 12):**
  1. **Posible ataque de fuerza bruta:** > **20 %** de respuestas `peticiones_total{codigo="401"}` durante **5 minutos** (o > 15 fallos `401` en 5 min).
  2. **Degradación de disponibilidad:** > **50 %** de réplicas de `sistema-api` no `Ready` durante **2 minutos**, o latencia p95 > **500 ms** durante **3 minutos**.

---

## 4. Paso 13 — Análisis Arquitectónico, Microservicios y Deuda Técnica

### 4.1 Diagrama Antes y Después (con Ollama)

```mermaid
flowchart LR
    subgraph ANTES["Arquitectura Original (Entrega Manual)"]
        U1[Usuario] --> APACHE[XAMPP / Apache + PHP Monolito]
        APACHE --> AG[AgentController.php + OllamaClient.php<br/>Ollama 127.0.0.1:11434 qwen2.5:3b]
        APACHE --> MYSQL[(MariaDB clinica_db<br/>usuario root sin clave)]
    end

    subgraph DESPUES["Arquitectura DevSecOps & Cloud-Native"]
        DEV[GitHub: Mi_Clinica-DevSecOps] --> CI[GitHub Actions SHA-pinned<br/>Gitleaks + Conftest + Trivy + SBOM + Dependabot]
        CI --> IMG[Imagen Endurecida OCI @sha256<br/>Docker / Podman Rootless USER 10001]
        IMG --> K8S[Clúster kind: mi-clinica-kind]
        K8S --> SEC[K8s Secret: sistema-api-secret]
        K8S --> PODS[Deployment sistema-api 2-5 réplicas<br/>readOnlyRootFilesystem + Probes + Limits]
        PODS --> SQLITE[(SQLite seed/sistema.db<br/>mode=ro citas_resumen)]
        PODS --> OBS[Logs JSON stdout + /metrics Prometheus]
    end
```

### 4.2 Descomposición en Microservicios (desde `sistema/`)

| Microservicio Propuesto | Módulos Originales | API que Expondría | Datos que Gestiona | Nuevos Riesgos de Seguridad al Separarlo |
| :--- | :--- | :--- | :--- | :--- |
| **1. Servicio de Agendamiento y Horarios** | `AgendarCitaController.php`, `GestionHorariosController.php`, `Cita.php`, `Horario.php`, `Medico.php` | `GET /medicos/{id}/horarios`, `POST /citas`, `PATCH /citas/{id}/estado` | Citas médicas, disponibilidad y cédula. | **IDOR/BOLA** entre pacientes si no se valida titularidad vía token entre servicios; exigencia de TLS/mTLS y validación estricta de contratos. |
| **2. Servicio de Asistente Virtual IA (Ollama)** | `AgentController.php`, `OllamaClient.php`, `ClinicAgentRepository.php`, `FallbackResponder.php`, `chat_widget.php` | `POST /asistente/consulta`, `GET /health`, `GET /metrics` | Prompts del paciente, historial, citas autorizadas e inferencia en **Ollama** (`qwen2.5:3b`). | **Prompt injection**, saturación de CPU/GPU en Ollama sin *rate limiting*, y exposición de datos clínicos si se reenvían sin validar `$_SESSION`/JWT. |

### 4.3 Tres Decisiones Técnicas Justificadas y Tres Riesgos Pendientes

**Decisiones técnicas justificadas:**
1. **Encapsular el componente desplegable en FastAPI (Ruta B) conservando `sistema/` en el repo:** permitió contenerización endurecida (`USER 10001`, `read_only`, `cap_drop`), probes, métricas Prometheus y pruebas de resiliencia en `kind` sin reescribir el sistema PHP.
2. **Migración del asistente IA a Ollama local (`OllamaClient.php` + `.env`) y controles en `AgentController.php`:** eliminó dependencia de APIs externas de pago en la nube e incorporó validación de sesión/cédula (`authorizeAppointmentLookup()`), CORS estricto y renderizado seguro con `textContent`.
3. **Políticas como código (OPA/Rego + Conftest) y fijado inmutable (SHA de 40 caracteres + `@sha256:...`):** garantizó cumplimiento automático de `runAsNonRoot`, límites, sondas y `automountServiceAccountToken: false` antes del clúster, mitigando ataques a la cadena de suministro tipo CVE-2026-33634.

**Tres riesgos de seguridad que siguen pendientes en el sistema legado:**
1. **Contraseñas en texto plano en `sistema/models/Usuario.php`:** `login()` compara `contrasena = :contrasena` directamente en SQL y `registrar()` guarda contraseñas sin `password_hash()` / `password_verify()`.
2. **Credenciales por defecto y mensajes de error en `sistema/config/db.php`:** utiliza `root` sin contraseña y expone `$exception->getMessage()` en pantalla.
3. **Ausencia de autenticación en `/metrics` dentro del servicio FastAPI en entorno productivo:** aunque aceptable en laboratorio local, en producción debe aislarse mediante `NetworkPolicy` o proxy autenticado.

---

## 5. Cierre antes de exportar el PDF (`LAB-TE2-03_Grupo<N>.pdf`)
1. Insertar en el documento Word las capturas ubicadas en `evidencias/screenshots/` (ejecución verde en GitHub Actions, `prueba-secreto`, `prueba-conftest`, y opcionalmente re-ejecutar `prueba-trivy` con el nuevo paso bloqueante agregado a `.github/workflows/devsecops.yml` agregando temporalmente un paquete vulnerable en `requirements.txt`).
2. Completar nombres, cédulas, grupo y enlaces a commits en la portada, y exportar el archivo final como `LAB-TE2-03_Grupo<N>.pdf` (6 a 10 páginas).
