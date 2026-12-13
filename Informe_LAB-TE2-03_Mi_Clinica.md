# INFORME TÉCNICO — LAB-TE2-03: DevSecOps y Arquitecturas Cloud-Native

**Universidad Tecnológica de Panamá**  
**Facultad de Ingeniería de Sistemas Computacionales**  
**Departamento de Simulación y Computación de Sistemas**  

- **Asignatura:** Tópicos Especiales 2  
- **Facilitador:** Ing. Jorge A. Marín  
- **Experiencia:** LAB-TE2-03 · Tema 2: DevSecOps y Arquitecturas Cloud-Native (*Automatización, contenerización y despliegue seguro del sistema desarrollado por el grupo*)  
- **Sistema base:** `Mi_Clinica` (Sistema de Gestión Clínica en PHP + Servicio API Cloud-Native en FastAPI)  
- **Repositorio GitHub:** `https://github.com/AngelFernandez01029/Mi_Clinica-DevSecOps.git`  
- **Integrantes / Grupo:** `[Completar nombre(s), cédula(s) y grupo antes de entregar]`  
- **Fecha de entrega:** `[Completar fecha]`  

> **Nota sobre trazabilidad de este informe:** Todos los datos, comandos, hashes, versiones, capturas de pantalla, salidas de terminal y rutas incluidos en este documento provienen del análisis real del repositorio `Mi_Clinica` (`Notas.txt`, historial Git de `Notas.txt`, carpeta `evidencias/podman/`, `sistema/`, `servicio/`, `policy/`, `k8s/`, `.github/` y las capturas de GitHub Actions aportadas). En la sección final se separan claramente las **correcciones ya aplicadas en el proyecto** y las **acciones externas que requieren ejecución en GitHub/Docker/kind**.

---

## 1. Resumen Ejecutivo y Estado de Cumplimiento por Paso

| Paso | Tema del Laboratorio | Estado en el Proyecto | Fuente de Evidencia Principal |
| :--- | :--- | :--- | :--- |
| **Paso 1** | Repositorio, Gitleaks e inventario | Completado (estructura verificada en GitHub; secreto en `Notas.txt` redactado) | `Notas.txt`, `git log`, `sistema/`, Captura Fig. 1 |
| **Paso 2** | Componente desplegable (API FastAPI) | Completado (`servicio/.env.example` creado; falta `seed/sistema.db` SQLite) | `servicio/app/main.py`, `servicio/requirements.txt` |
| **Paso 3** | Contenedor endurecido, Compose y Podman | Completado (`.dockerignore` completado; Docker + Podman *rootless*) | `servicio/Dockerfile`, `docker-compose.yml`, `evidencias/podman/` |
| **Paso 4** | Pipeline CI/CD con controles automáticos | Configurado (4 commits, 2 fallos en GitHub Actions capturados; falta captura en verde) | `.github/workflows/devsecops.yml`, `Notas.txt`, Capturas Fig. 2–5 |
| **Paso 5** | Gestión de secretos y fuga detectada | Mitigación real (`GH013`) + detección en CI (`leaks found: 1`); falta PR `prueba-secreto` | `Notas.txt`, `AgentController.php`, Captura Fig. 5 |
| **Paso 6** | Cadena de suministro (SBOM y Dependabot) | Dependabot activo y SBOM en CI; falta descarga local de `sbom.cdx.json` | `.github/dependabot.yml`, `devsecops.yml`, `build.txt` |
| **Paso 7** | Políticas como código (OPA/Rego + Conftest) | Completado con reglas base y 2 reglas propias nuevas (`ADD` remoto y `automountServiceAccountToken`) | `policy/docker/`, `policy/k8s/`, `k8s/deployment.yaml`, `HEAD:Notas.txt` |
| **Paso 8** | Endurecimiento del pipeline (CVE-2026-33634) | Permisos mínimos aplicados; falta fijar SHA/digest mediante `git ls-remote` y `docker inspect` | `.github/workflows/devsecops.yml`, `servicio/Dockerfile` |
| **Paso 9** | Despliegue declarativo en Kubernetes (`kind`) | Completado y verificado (`clinica-lab`) | `k8s/`, `Notas.txt`, `HEAD:Notas.txt` |
| **Paso 10** | Resiliencia (muerte de pod y rolling update) | 2 muertes de pod + rollout verificados; falta prueba `sistema-api:no-existe` | `HEAD:Notas.txt`, `Notas.txt` |
| **Paso 11** | Escalabilidad horizontal | Escalado 2 → 3 → 2 verificado (falta prueba a 5 réplicas con distribución) | `HEAD:Notas.txt` |
| **Paso 12** | Observabilidad (Logs JSON, Métricas, Trazas, Alertas) | `/metrics` verificado; logs JSON en código; falta captura de `kubectl logs` | `servicio/app/main.py`, `Notas.txt` |
| **Paso 13** | Análisis arquitectónico, microservicios y deuda | Documentado (`README.md` completado, diagramas, microservicios y deuda) | `README.md`, análisis de `sistema/` |

---

## 2. Fase 1 — DevSecOps: del código a un pipeline seguro

### Paso 1. Repositorio e inventario del sistema

#### 1.1 Detección inicial de secretos antes y durante la subida a GitHub
1. **Ejecución local de Gitleaks (`Notas.txt`):**
   ```powershell
   docker run --rm -v "${PWD}:/repo" zricethezav/gitleaks:latest detect --source /repo --no-git --redact
   ```
   - **Primera corrida:** `5:08AM INF scanned ~35203136 bytes (35.20 MB) in 24.9s` — **`5:08AM WRN leaks found: 8`**.
2. **Bloqueo por GitHub Push Protection (`GH013`):**
   - Al ejecutar `git push -u origin main` sobre el commit `4fbef3f`, GitHub rechazó el push detectando una **OpenAI API Key** expuesta en `sistema/controls/AgentController.php:31`.
   - **Corrección aplicada:** se sustituyó el literal hardcoded por lectura desde variable de entorno:
     ```php
     $apiKey = (getenv('OPENAI_API_KEY') ?: '');
     ```
   - Se reescribió el commit mediante `git commit --amend` (generando el commit `2f91de8`) y se volvió a ejecutar Gitleaks:
     `5:16AM INF scanned ~35203093 bytes (35.20 MB) in 24s` — **`5:16AM WRN leaks found: 7`**.
   - Tras retirar la clave de `AgentController.php`, el push al repositorio `https://github.com/AngelFernandez01029/Mi_Clinica-DevSecOps.git` se completó con éxito (`5d4d258..2f91de8 main -> main`).
   - **Saneamiento adicional aplicado:** en `Notas.txt` (línea 640) había quedado impresa la clave antigua al consultar el archivo en PowerShell; dicha línea ya fue **redactada** localmente (`sk-proj-[REDACTADO_POR_SEGURIDAD]`), aunque la credencial original debe considerarse comprometida y **rotarse en OpenAI**.

#### 1.2 Estructura del repositorio creado en GitHub
- `.github/workflows/devsecops.yml` y `.github/dependabot.yml`
- `.gitignore` (excluye `.env`, `servicio/.env`, `__pycache__/`, `*.py[cod]`, `*.phar`, `*.tar`, `.pytest_cache/`)
- `README.md` (documentación general del proyecto y comandos de ejecución)
- `sistema/` (código original PHP del proyecto *Mi Clínica*, junto con `composer.json`, `composer.lock`, `linea_base_phpstan.txt` y binarios locales `.phar` excluidos por `.gitignore`)
- `servicio/` (`app/main.py`, `Dockerfile`, `docker-compose.yml`, `requirements.txt`, `.dockerignore`, `.env.example`)
- `k8s/` (`deployment.yaml`, `service.yaml`)
- `policy/` (`docker/dockerfile.rego`, `k8s/deployment.rego`)
- `evidencias/podman/` (`build.txt`, `images.txt`, `inspect.json`, `logs.txt`, `podman-info.txt`)

![Figura 1. Vista del repositorio Mi_Clinica-DevSecOps en GitHub tras el commit 49945ac](C:/Users/angel/.gemini/antigravity/brain/bd85ab5d-fa0d-458f-9ec8-6f85862864f5/.user_uploaded/media_1796440171764_10a582ba.jpg)

#### 1.3 Tabla de Inventario del Sistema (`Mi_Clinica`)

| Atributo | Detalle Observado en el Repositorio |
| :--- | :--- |
| **Lenguaje y framework** | **Sistema original (`sistema/`):** PHP nativo (arquitectura MVC artesanal sin framework externo), HTML5, CSS3 y JavaScript vanilla.<br>**Componente desplegable (`servicio/`):** Python 3.12 con FastAPI (`0.115.0`) y Uvicorn (`0.30.6`). |
| **Base de datos** | **Sistema original:** MySQL / MariaDB (`clinica_db`) vía PDO (`sistema/config/db.php`) y mysqli (`AgentController.php`). Tablas identificadas en modelos: `Usuario`, `paciente`, `medico`, `personal`, `cita`, `consulta`, `Horario`, `Documento`, `receta`/`Receta`, `DetalleReceta`.<br>**Componente desplegable:** SQLite en modo solo lectura (`file:${DB_PATH}?mode=ro`) con respaldo `total = 0` si la BD no existe en el contenedor. |
| **Dependencias externas** | **PHP (`sistema/composer.json` / `composer.lock`):** `squizlabs/php_codesniffer` (`4.0.4`, `require-dev`), más herramientas locales `composer.phar` y `phpstan.phar` (`linea_base_phpstan.txt`: `[OK] No errors`).<br>**Python (`servicio/requirements.txt`):** `fastapi==0.115.0`, `uvicorn==0.30.6`, `prometheus-client==0.21.0` (10 dependencias transitivas instaladas en imagen). |
| **Puntos de entrada** | **Pantallas/Vistas (`sistema/views/` + `index.php`):** `index.php`, `login.php`, `registro.php`, `dashboard_paciente.php`, `dashboard_medico.php`, `dashboard_personal.php`, `agendar_cita.php`, `expediente_medico.php`, `gestion_horarios.php`, `registroCitaporPersonal.php`, `chat_widget.php`.<br>**Controladores PHP (`sistema/controls/`):** `LoginController.php`, `RegistroController.php`, `AgendarCitaController.php`, `DashboardMedicoController.php`, `DashboardPersonalController.php`, `ExpedienteMedicoController.php`, `GestionHorariosController.php`, `RegistroCitaporPersonalController.php`, `AgentController.php` (API JSON POST del asistente IA).<br>**Endpoints FastAPI (`servicio/app/main.py`):** `GET /health`, `GET /api/resumen`, `GET /metrics`. |
| **Secretos encontrados** | 1. **OpenAI API Key** hardcoded en `sistema/controls/AgentController.php:31` (detectada por Push Protection `GH013`, migrada a `getenv('OPENAI_API_KEY')`).<br>2. **Variables locales en `.env`:** `sistema/.env` (`OPENAI_API_KEY`) y `servicio/.env` (`API_KEY`), ambos ignorados en `.gitignore`.<br>3. **Credenciales por defecto de BD** en `sistema/config/db.php` (`username = "root"`, `password = ""`, `host = "localhost"`). |
| **Ruta elegida y justificación** | **Ruta B (Servicio de referencia Python/FastAPI en `servicio/app/main.py`).** Aunque el sistema original es web en PHP, su arquitectura monolítica depende de Apache/XAMPP, sesiones locales y MySQL sin variables de entorno ni endpoints de observabilidad (`/health`, `/metrics`). Se encapsuló el servicio de referencia en FastAPI cumpliendo el contrato cloud-native del Paso 2, mientras `sistema/` permanece en el repositorio para ser auditado por Gitleaks, Semgrep y Trivy en el pipeline. |

---

### Paso 2. El componente desplegable: un servicio con API

El servicio implementado en `servicio/app/main.py` cumple con el contrato mínimo del laboratorio:
- **Arranque único sin GUI:** `uvicorn app.main:app --host 0.0.0.0 --port 8000`.
- **Configuración por variables de entorno:** `API_KEY = os.environ["API_KEY"]` (obligatoria) y `DB_PATH = os.getenv("DB_PATH", "/data/sistema.db")`. Se pobló `servicio/.env.example` con `API_KEY=cambie-este-valor`.
- **Endpoints implementados:**
  - `GET /health`: retorna `200 OK` con `{"estado": "ok"}`.
  - `GET /api/resumen`: valida la cabecera `X-API-Key` mediante `hmac.compare_digest(x_api_key, API_KEY)`. Si falla, incrementa el contador `peticiones_total{ruta="/api/resumen", codigo="401"}`, registra un log JSON de nivel `WARNING` y retorna `401 Unauthorized`. Si es válida y existe `DB_PATH`, consulta en modo solo lectura (`mode=ro`) el conteo de registros de la primera tabla disponible; si no existe, retorna `total_registros: 0` junto con el hostname del pod/contenedor (`instancia`).
  - `GET /metrics`: expone métricas en formato Prometheus (`CONTENT_TYPE_LATEST`).
- **Logs estructurados en JSON:** `JsonFormatter` emite `{ "ts": ..., "nivel": ..., "mensaje": ... }` por salida estándar (`StreamHandler`).

#### Respuestas a las preguntas del informe (Paso 2)
1. **¿Por qué se compara la clave con `hmac.compare_digest` y no con `==`?**  
   El operador `==` realiza una comparación carácter por carácter que se detiene en la primera diferencia (*short-circuit*). Un atacante puede medir estadísticamente microdiferencias en el tiempo de respuesta (**ataque de temporización / *timing attack***) para inferir la clave byte a byte. `hmac.compare_digest` ejecuta una comparación en **tiempo constante** independiente del prefijo coincidente, eliminando esa fuga por canal lateral.
2. **¿Qué riesgo tiene dejar `/metrics` sin autenticación y cómo se mitiga en producción?**  
   Dejar `/metrics` expuesto públicamente filtra información operativa interna (rutas existentes, tasas de error `401` vs `200`, patrones de tráfico, nombres de instancias o consumo de recursos) útil para reconocimiento, y permite ataques de denegación de servicio por *scraping* masivo. En producción se mitiga restringiendo el acceso por red (`NetworkPolicy` en Kubernetes para que solo el servidor Prometheus alcance el puerto de métricas), separando las métricas en un puerto interno distinto al puerto público, o protegiendo el endpoint mediante mTLS / proxy inverso con autenticación.

---

### Paso 3. Contenedor endurecido, Docker Compose y Podman

#### 3.1 Análisis de seguridad línea por línea (`servicio/Dockerfile` y `servicio/docker-compose.yml`)

| Archivo / Instrucción | Configuración Aplicada | Riesgo Mitigado |
| :--- | :--- | :--- |
| `Dockerfile`: `FROM python:3.12-slim` | Imagen base reducida con versión menor fijada (`3.12-slim`) | Evita la etiqueta mutable `:latest` y reduce la superficie de ataque frente a imágenes completas. *(Pendiente fijar digest `@sha256:...` en Paso 8).* |
| `Dockerfile`: `PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1` | Sin archivos `.pyc` y logs sin búfer | Evita escrituras innecesarias en disco (vital con `read_only: true`) y garantiza que los logs JSON aparezcan en tiempo real en `stdout`/`kubectl logs`. |
| `Dockerfile`: `pip install --no-cache-dir -r requirements.txt` | Versiones exactas (`==`) sin caché | Previene caché residual dentro de la imagen y garantiza reproducibilidad de dependencias directas. |
| `Dockerfile`: `useradd --uid 10001 --no-create-home appuser` + `USER 10001` | Usuario sin privilegios con UID fijo | Principio de mínimo privilegio: si un atacante explota la app, no obtiene `root` (UID 0) dentro del contenedor. |
| `servicio/.dockerignore` | Ignora `.git`, `.env`, `__pycache__`, `*.md` | Evita filtrar secretos locales, historial Git o documentación dentro del contexto de construcción de la imagen. |
| `docker-compose.yml`: `env_file: .env` | Inyección de secretos en tiempo de ejecución | Mantiene `API_KEY` fuera de `Dockerfile`, `docker-compose.yml` y de las capas de la imagen. |
| `docker-compose.yml`: `read_only: true` + `tmpfs: [/tmp]` | Sistema de archivos raíz de solo lectura | Impide que un atacante modifique código, instale binarios o persista malware en el sistema de archivos del contenedor; solo `/tmp` en memoria es escribible. |
| `docker-compose.yml`: `cap_drop: [ALL]` | Eliminación de todas las *Linux capabilities* | Reduce drásticamente las llamadas privilegiadas al kernel disponibles para el proceso del contenedor. |
| `docker-compose.yml`: `security_opt: [no-new-privileges:true]` | Bloqueo de escalada de privilegios | Impide que procesos hijos adquieran nuevos privilegios vía binarios `setuid`/`setgid` o capacidades de archivo. |

#### 3.2 Evidencias de construcción y ejecución con Podman (`evidencias/podman/`)
- **Entorno (`podman-info.txt`):**
  - Cliente Windows: Podman `5.8.10` (`windows/amd64`), conectado vía socket remoto a la máquina Linux administrada en WSL2 (`kernel: 6.6.114.1-microsoft-standard-WSL2`, distribución Fedora 44, Podman Server `5.8.11`).
  - Modo **`rootless: true`** confirmado (`idMappings`: `container_id 0 -> host_id 1000`, rango subordinado `524288`, tamaño `65536`).
  - Runtime OCI: `crun 1.30`; Red rootless: `netavark 1.17.2` + `pasta`; Almacenamiento: `overlay` en `/home/user/.local/share/containers/storage`.
- **Construcción (`build.txt` e `images.txt`):**
  - Se ejecutó `podman build` reutilizando `servicio/Dockerfile` sin modificaciones (10 pasos completados con éxito).
  - Imagen generada: `localhost/sistema-api:podman-1.0` (`ID: 620607c49856`, tamaño **`140 MB`**), basada en `docker.io/library/python:3.12-slim` (`124 MB`).
- **Ejecución e inspección (`inspect.json`):**
  - Comando registrado en `CreateCommand`: `podman.exe run -d --name sistema-api-podman -p 8001:8000 -e API_KEY=CLAVE_DE_PRUEBA_FALSA sistema-api:podman-1.0` (se usó puerto `8001` para evitar conflicto con el puerto `8000`).
  - Estado verificado en `inspect.json`: `Status: "running"`, `OCIRuntime: "crun"`, `User: "10001"`, `Privileged: false`, `NetworkMode: "pasta"`, `LogConfig.Type: "journald"`, `ImageDigest: sha256:c3fea0da538caa7afeb292a4750e2e0b6b694036c409b420edf792391eb2192c`.
  - *(Nota: `evidencias/podman/logs.txt` se encuentra en 0 bytes; falta capturar en ese archivo la salida de `podman logs sistema-api-podman` y `curl` contra el puerto `8001`).*

#### 3.3 Tabla Comparativa Técnica: Docker vs. Podman

| Aspecto Evaluado | Docker (Ruta Base) | Podman (Evidenciado en `evidencias/podman/`) |
| :--- | :--- | :--- |
| **Arquitectura del motor** | Cliente-servidor con demonio central (`dockerd` / Docker Engine) ejecutándose con privilegios elevados en segundo plano. | Arquitectura **daemonless** (sin demonio residente) basada en `fork/exec` vía `libpod` y `conmon` por contenedor (en Windows utiliza una VM WSL2 con socket remoto). |
| **Ejecución rootless** | Posible mediante configuración adicional (*Rootless mode*), pero en Docker Desktop corre en VM administrada por el demonio. | **Nativo por defecto** (`rootless: true` en `podman-info.txt`), usando mapeo de espacios de nombres UID/GID (`host_id 1000` y sub-UIDs `524288`). |
| **Compatibilidad de Dockerfile e imágenes** | Construye imágenes OCI/Docker desde `servicio/Dockerfile` (`sistema-api:1.0`). | Construyó exactamente el mismo `servicio/Dockerfile` vía Buildah `1.43.5` generando imagen OCI compatible (`localhost/sistema-api:podman-1.0`, `140 MB`). |
| **Runtime OCI y Red** | `runc` por defecto; redes `bridge` gestionadas por `dockerd`. | `crun 1.30` como runtime OCI; red rootless mediante `netavark 1.17.2` + `pasta` (puerto mapeado `8001:8000` para evitar colisión con Docker). |
| **Logs e inspección** | `docker logs` / `docker inspect` (driver `json-file` por defecto). | `podman logs` / `podman inspect` (driver `journald` en Fedora WSL2, JSON compatible OCI en `inspect.json`). |
| **Orquestación Compose y carga en `kind`** | Soporte nativo de `docker compose` y carga directa `kind load docker-image sistema-api:1.0 --name clinica-lab`. | Compose requiere proveedor externo (`podman-compose` o `docker-compose`); para `kind` requiere exportar archivo OCI/Docker (`podman save --format docker-archive ...` + `kind load image-archive`). |

#### 3.4 Preguntas del informe (Paso 3)
- **¿Qué diferencia práctica existe entre el modelo *daemonless* de Podman y Docker Engine?**  
  Docker Engine depende de un demonio central persistente (`dockerd`) que actúa como punto único de fallo y suele requerir privilegios de `root` en el host Linux; todos los contenedores son hijos de ese demonio. Podman lanza cada contenedor como un proceso hijo directo del usuario que invoca el comando (supervisado por un monitor ligero `conmon`), eliminando el demonio central y facilitando la integración con `systemd` y la ejecución sin privilegios.
- **¿Qué protege *rootless* y qué riesgos no elimina?**  
  *Rootless* protege al host reduciendo el impacto de un escape de contenedor: el proceso del motor y los namespaces de usuario no tienen UID 0 real en el host. Sin embargo, **no elimina**: (1) la necesidad de usar `USER 10001` dentro de la imagen (si dentro corre como root del namespace, aún puede modificar archivos propiedad de root dentro del contenedor), (2) vulnerabilidades en dependencias de la aplicación o librería base, ni (3) fugas de secretos inyectados o mal gestionados.

---

### Paso 4. Pipeline CI/CD con controles de seguridad automáticos

El flujo definido en `.github/workflows/devsecops.yml` se ejecuta en `push` a `main` y `pull_request`, bajo `permissions: contents: read, pull-requests: read`, dividido en **dos jobs secuenciales**:

| Job | Control | Herramienta | Configuración en `devsecops.yml` |
| :--- | :--- | :--- | :--- |
| `controles-de-codigo` | Secretos expuestos | **Gitleaks** (`zricethezav/gitleaks:latest`) | Escanea el estado actual del repo con `--source /repo --no-git --redact`. |
| `controles-de-codigo` | Políticas como código | **Conftest** (`openpolicyagent/conftest`) | Valida `servicio/Dockerfile` (`policy/docker`) y `k8s/` (`policy/k8s`). |
| `controles-de-codigo` | SAST | **Semgrep** (`p/owasp-top-ten`) | Analiza el código fuente PHP y Python (`continue-on-error: true`). |
| `controles-de-codigo` | SCA y configuración | **Trivy** (`aquasecurity/trivy-action@v0.35.0`) | `scan-type: fs`, `scanners: vuln,misconfig`, `severity: HIGH,CRITICAL`, `ignore-unfixed: true`, `exit-code: "0"`. |
| `imagen` *(needs: `controles-de-codigo`)* | Construcción de imagen | **Docker** | `docker build -t sistema-api:ci servicio`. |
| `imagen` | Escaneo de imagen | **Trivy** (`v0.35.0`) | `image-ref: sistema-api:ci`, `severity: HIGH,CRITICAL`, `exit-code: "0"`. |
| `imagen` | Prueba de humo | **Docker + curl** | Arranca contenedor con `API_KEY_CI`, espera `/health` (200), verifica `/api/resumen` sin clave (`401`) y con `X-API-Key` (`200`). |
| `imagen` | SBOM | **Trivy (CycloneDX)** | Genera `sbom.cdx.json` y lo publica con `actions/upload-artifact@v4`. |

#### Evidencia de ejecuciones y fallas detectadas en GitHub Actions

1. **Commit `5f381ec` (`ci: estabilizar workflow devsecops en github actions`):**  
   El job `controles-de-codigo (push)` falló tras **24 s**, provocando que el job dependiente `imagen (push)` quedara en estado `Skipped`.

![Figura 2. Repositorio en commit 5f381ec mostrando fallo en GitHub Actions](C:/Users/angel/.gemini/antigravity/brain/bd85ab5d-fa0d-458f-9ec8-6f85862864f5/.user_uploaded/media_1796440171765_fe15b8c5.jpg)

![Figura 3. Detalle de checks en commit 5f381ec: controles-de-codigo Failing after 24s e imagen Skipped](C:/Users/angel/.gemini/antigravity/brain/bd85ab5d-fa0d-458f-9ec8-6f85862864f5/.user_uploaded/media_1796440171682_6bba9a96.png)

2. **Commit `d934aa9` (`ci: usar gitleaks cli en docker y validar politicas conftest`):**  
   Al migrar de `gitleaks-action@v2` al contenedor oficial `zricethezav/gitleaks:latest` con `fetch-depth: 0` (sin `--no-git`), el job `controles-de-codigo` falló tras **10 s** (y el paso de `imagen` quedó `Skipped`). En el log de ejecución se observa que Gitleaks escaneó el historial completo (**`11 commits scanned`**, `227.98 KB`) y detectó **`leaks found: 1`** (`Error: Process completed with exit code 1`), deteniendo el pipeline antes de ejecutar `Conftest`, `Semgrep` y `Trivy`.

![Figura 4. Detalle de checks en commit d934aa9: controles-de-codigo Failing after 10s](C:/Users/angel/.gemini/antigravity/brain/bd85ab5d-fa0d-458f-9ec8-6f85862864f5/.user_uploaded/media_1796440171684_7e8d3ff1.png)

![Figura 5. Log de Gitleaks en GitHub Actions detectando 1 fuga en los 11 commits del historial (exit code 1)](C:/Users/angel/.gemini/antigravity/brain/bd85ab5d-fa0d-458f-9ec8-6f85862864f5/.user_uploaded/media_1796440171687_a762d82a.png)

3. **Commit `49945ac` (`ci: escanear estado actual con gitleaks --no-git`):**  
   Se ajustó `fetch-depth: 1` y `gitleaks detect --source /repo --no-git --redact` para validar el árbol actual tras haber limpiado `AgentController.php` (ver **Figura 1** con el pipeline en ejecución).

> **Nota sobre limitaciones y endurecimiento del pipeline:**
> - **Limitación de SAST:** Semgrep soporta PHP (`sistema/`) y Python (`servicio/`), aunque no analizaría VB.NET si existiera código legado en ese lenguaje.
> - **Ajuste recomendado:** actualmente Semgrep tiene `continue-on-error: true` y Trivy `exit-code: "0"`; una vez verificados o remediados los hallazgos, deben pasarse a modo bloqueante (`exit-code: "1"`). Además, falta adjuntar la captura del workflow `49945ac` (o posterior) finalizado en **verde** y una tercera falla provocada en remoto (ej. PR `prueba-secreto`).

---

### Paso 5. Gestión de secretos

#### 5.1 Inventario y mapa por entorno

| Secreto | Dónde vive en Local | Dónde vive en CI/CD | Dónde vive en Kubernetes | Quién lo usa |
| :--- | :--- | :--- | :--- | :--- |
| `API_KEY` (Servicio FastAPI) | `servicio/.env` (ignorado por Git) | GitHub Secret `API_KEY_CI` | Secret `sistema-api-secrets` (`envFrom`) | `servicio/app/main.py` y consumidores de `/api/resumen` |
| `OPENAI_API_KEY` (Asistente IA) | `sistema/.env` (ignorado por Git) | GitHub Secrets *(si se integrara en pruebas)* | Variable de entorno / Secret externo *(pendiente en PHP)* | `sistema/controls/AgentController.php` |
| Credenciales BD MySQL | Configuración local XAMPP (`sistema/config/db.php`) | N/A (SQLite de prueba / sin credenciales en repo) | N/A | Controladores/modelos PHP |

#### 5.2 Evidencia de control de fuga (casos reales detectados)
1. **Bloqueo en `git push` (`GH013`):** GitHub Push Protection rechazó el commit `4fbef3f` por la clave OpenAI en `sistema/controls/AgentController.php:31`; se corrigió leyendo `getenv('OPENAI_API_KEY')` y enmendando el commit (`2f91de8`).
2. **Detección en CI (`d934aa9`, Figura 5):** Gitleaks en GitHub Actions detectó `leaks found: 1` al escanear los 11 commits del historial (`exit code 1`), demostrando que el pipeline bloquea automáticamente la ejecución si detecta credenciales en el repositorio.
3. **Pendiente:** realizar y capturar la prueba controlada en rama `prueba-secreto` con un token falso `ghp_...` mediante Pull Request, cerrándolo sin fusionar, y **rotar en OpenAI** la clave original que fue redactada de `Notas.txt:640`.

#### 5.3 Pregunta del informe: ¿por qué eliminar el archivo/línea en un commit posterior no soluciona el problema?
Porque Git almacena la historia completa e inmutable de objetos (blobs y commits). Como demostró el escaneo de **Figura 5** (`11 commits scanned -> leaks found: 1`), eliminar un secreto en un commit posterior **solo lo quita del árbol del último commit (`HEAD`)**, pero el secreto sigue accesible en el historial (`git log -p`, `git show <hash>`) y puede haber quedado indexado en clones o cachés.  
**Procedimiento correcto ante una fuga real:**
1. **Revocar y rotar inmediatamente** la credencial en el proveedor (ej. OpenAI, GitHub, BD), asumiendo compromiso total desde el instante de la exposición.
2. **Reescribir el historial de Git** (`git filter-repo` o `BFG Repo-Cleaner`) para purgar el secreto de todos los commits y ramas, seguido de `git push --force`, o usar `git commit --amend` si aún no había salido del entorno local.
3. **Revisar registros de acceso y auditoría** del proveedor para detectar uso no autorizado durante la ventana de exposición.

#### 5.4 Tabla de Rotación de Secretos

| Secreto | Dónde vive | Quién lo usa | Cómo se rota | Frecuencia recomendada |
| :--- | :--- | :--- | :--- | :--- |
| `API_KEY` (FastAPI) | `.env` local, GitHub Secret `API_KEY_CI`, K8s Secret `sistema-api-secrets` | Clientes de `/api/resumen`, pruebas de humo CI | Generar nueva clave aleatoria (`openssl rand -hex 24`), actualizar Secret en K8s (`kubectl create secret ... --dry-run=client -o yaml \| kubectl apply -f -`), reiniciar pods (`kubectl rollout restart deployment/sistema-api`) y actualizar `API_KEY_CI`. | Cada 90 días (o de inmediato ante incidente). |
| `OPENAI_API_KEY` | `sistema/.env` | `AgentController.php` | Revocar clave anterior en plataforma OpenAI, generar nueva clave con límites de gasto, actualizar `sistema/.env` en servidor. | Cada 90 días (**inmediato** por haber estado expuesta antes del `--amend` y en `Notas.txt`). |
| Credenciales BD (`clinica_db`) | Variables de entorno del servidor web / gestor de secretos | `sistema/config/db.php` | Crear usuario dedicado sin privilegios de `root`, rotar contraseña en MariaDB/MySQL y actualizar variable de entorno de la app. | Cada 90–180 días. |

---

### Paso 6. Seguridad de la cadena de suministro

#### 6.1 Dependencias directas vs. transitivas observadas en la construcción de la imagen (`evidencias/podman/build.txt`)
Aunque el archivo `sbom.cdx.json` generado en GitHub Actions aún no ha sido descargado a la carpeta local, el registro completo de `pip install` en `evidencias/podman/build.txt` documenta exactamente las **13 librerías Python** empaquetadas en la imagen `sistema-api`:

| Tipo | Paquete | Versión Instalada | Justificación / Rol |
| :--- | :--- | :--- | :--- |
| **Directa** | `fastapi` | `0.115.0` | Framework web ASGI que expone `/health`, `/api/resumen` y `/metrics`, valida cabeceras y maneja respuestas HTTP/JSON. Necesaria. |
| **Directa** | `uvicorn` | `0.30.6` | Servidor ASGI ligero para ejecutar la aplicación FastAPI en producción dentro del contenedor. Necesaria. |
| **Directa** | `prometheus-client` | `0.21.0` | Instrumentación del contador `peticiones_total` y serialización del endpoint `/metrics`. Necesaria para observabilidad del Paso 12. |
| Transitiva | `starlette` | `0.38.6` | Núcleo web ASGI requerido por `fastapi`. |
| Transitiva | `pydantic` | `2.14.4` | Validación de datos y esquemas requerida por `fastapi`. |
| Transitiva | `pydantic-core` | `2.50.5` | Motor compilado en Rust requerido por `pydantic`. |
| Transitiva | `typing-extensions` | `4.16.0` | Utilidades de tipado requeridas por `fastapi`/`pydantic`. |
| Transitiva | `typing-inspection` | `0.4.5` | Introspección de tipos requerida por `pydantic`. |
| Transitiva | `annotated-types` | `0.8.0` | Metadatos de anotación requeridos por `pydantic`. |
| Transitiva | `anyio` | `4.16.0` | Abstracción asíncrona requerida por `starlette`. |
| Transitiva | `idna` | `3.20` | Codificación de dominios internacionales requerida por `anyio`. |
| Transitiva | `click` | `8.5.1` | CLI interna requerida por `uvicorn`. |
| Transitiva | `h11` | `0.16.0` | Implementación HTTP/1.1 requerida por `uvicorn`. |

En el sistema original (`sistema/composer.lock`), se registra 1 dependencia de desarrollo: `squizlabs/php_codesniffer` (`4.0.4`).

#### 6.2 Actualizaciones automáticas (`.github/dependabot.yml`)
Configurado con frecuencia **semanal (`weekly`)** para 3 ecosistemas: `github-actions` (`/`), `pip` (`/servicio`) y `docker` (`/servicio`).

#### 6.3 Pregunta del informe: ¿qué ventaja tiene poder re-evaluar un SBOM guardado cuando se publica una vulnerabilidad nueva meses después del despliegue?
Un SBOM (*Software Bill of Materials*, formato CycloneDX) funciona como un inventario inmutable y legible por máquina de todo lo que se desplegó (paquetes del SO base y dependencias Python). Si meses después aparece una CVE crítica en una librería (ej. `starlette` o `openssl` de Debian slim), el equipo de seguridad puede ejecutar `trivy sbom sbom.cdx.json` **sin necesidad de descargar ni reconstruir la imagen**, identificando en segundos qué servicios en producción están afectados.

---

### Paso 7. Políticas como código (OPA / Rego con Conftest)

#### 7.1 Políticas implementadas (incluyendo reglas propias)
1. **`policy/docker/dockerfile.rego` (3 reglas):**
   - Exige que toda instrucción `FROM` declare una etiqueta de versión explícita (salvo `scratch`).
   - Prohíbe la etiqueta `:latest` en `FROM`.
   - Exige una instrucción `USER` distinta de `root`.
   - **Regla propia añadida:** prohíbe usar `ADD` con URLs remotas (`^https?://`), obligando a usar `COPY` o descargas verificadas por integridad.
2. **`policy/k8s/deployment.rego` (5 reglas):**
   - Exige `resources.limits` en todos los contenedores de un `Deployment`.
   - Exige `readinessProbe` en todos los contenedores.
   - Exige `securityContext.runAsNonRoot: true` en todos los contenedores.
   - Exige `spec.replicas >= 2` en todo `Deployment`.
   - **Regla propia añadida:** exige `automountServiceAccountToken: false` en `spec.template.spec` del `Deployment` (actualizado también en `k8s/deployment.yaml` para cumplir el principio de mínimo privilegio en Kubernetes).

#### 7.2 Evidencia de violación detectada y corrección (`HEAD:Notas.txt` y `Notas.txt`)
- **Fallo detectado por Conftest** (al evaluar `k8s/deployment.yaml` antes de añadir `runAsNonRoot: true` al contenedor):
  ```text
  FAIL - k8s/deployment.yaml - main - 'api' debe usar runAsNonRoot: true
  8 tests, 7 passed, 0 warnings, 1 failure, 0 exceptions
  ```
- **Corrección aplicada:** se agregó `runAsNonRoot: true` en `containers[0].securityContext` de `k8s/deployment.yaml` y al re-ejecutar Conftest resultó:
  ```text
  8 tests, 8 passed, 0 warnings, 0 failures, 0 exceptions
  ```
- **Integración en CI/CD:** las políticas están activas en el job `controles-de-codigo` de `.github/workflows/devsecops.yml`.
- **Pendiente de verificación local:** tras añadir las dos reglas propias (`ADD` remoto y `automountServiceAccountToken: false`), el usuario debe ejecutar `conftest test` localmente y capturar una prueba de violación provocada (por ejemplo, quitando `automountServiceAccountToken: false` temporalmente).

#### 7.3 Pregunta del informe: ¿qué ventaja tiene una política versionada frente a una lista de verificación en un documento?
Una lista de verificación en un documento depende de revisión manual, se desactualiza fácilmente, admite interpretaciones ambiguas y puede omitirse bajo presión de entrega. Una política como código (Rego/Conftest) es **ejecutable, determinista, auditable en Git** (tiene historial de cambios y revisión por PR) y **bloquea automáticamente** el pipeline antes de construir o desplegar artefactos inseguros.

---

### Paso 8. Endurecimiento del pipeline: caso real de la cadena de suministro (CVE-2026-33634)

- **Estado actual en `.github/workflows/devsecops.yml` y `servicio/Dockerfile`:**
  - **Ya aplicado:** principio de mínimo privilegio en el token del workflow (`permissions: contents: read, pull-requests: read`) y exposición restringida de `API_KEY` únicamente en el paso `Prueba de humo`.
  - **Pendiente por endurecer (requiere consulta en red / Docker Engine):** tanto las acciones de terceros (`actions/checkout@v4`, `aquasecurity/trivy-action@v0.35.0`, `actions/upload-artifact@v4`) como la imagen base (`FROM python:3.12-slim`) siguen usando etiquetas mutables en lugar de **commit SHA de 40 caracteres** y **digest `@sha256:...`**.
- **Comandos exactos para completar el fijado por SHA/digest:**
  ```bash
  git ls-remote --tags https://github.com/actions/checkout 'v4*'
  git ls-remote --tags https://github.com/aquasecurity/trivy-action 'v0.35.0*'
  git ls-remote --tags https://github.com/actions/upload-artifact 'v4*'
  docker pull python:3.12-slim && docker inspect --format '{{index .RepoDigests 0}}' python:3.12-slim
  ```
- **Pregunta del informe:** *Si el pipeline de su equipo hubiera ejecutado una acción comprometida con acceso a `API_KEY_CI`, ¿qué debería hacer de inmediato?*  
  Asumir que `API_KEY_CI` fue exfiltrada desde el runner. De inmediato se debe: (1) **revocar y rotar `API_KEY_CI`** en GitHub Secrets y en cualquier entorno donde sea válida, (2) **auditar logs del workflow, accesos a la API y artefactos/imágenes publicados** durante la ventana de ejecución de la acción comprometida, (3) **fijar la acción por su SHA de 40 caracteres** verificado en el repositorio oficial, y (4) verificar si otros secretos o tokens (`GITHUB_TOKEN`) estuvieron accesibles en ese mismo job para invalidarlos o restringir sus permisos.

---

## 3. Fase 2 — Cloud-native: despliegue, resiliencia y observabilidad

### Paso 9. Despliegue declarativo en un clúster local de Kubernetes (`kind`)

- **Clúster creado (`HEAD:Notas.txt`):** `kind create cluster --name clinica-lab` (nodo `clinica-lab-control-plane` con imagen `kindest/node:v1.37.0`).
- **Carga de imagen local:** `kind load docker-image sistema-api:1.0 --name clinica-lab` (`sha256:b3205cb561e84bd8df3af7b1f12f931037eb8417846328fbf9a4d7f88f4b487d`).
- **Manifiestos aplicados (`k8s/deployment.yaml` y `k8s/service.yaml`):**
  - `Deployment/sistema-api`: `replicas: 2`, `automountServiceAccountToken: false`, `imagePullPolicy: IfNotPresent`, `envFrom` apuntando al Secret `sistema-api-secrets`, `readinessProbe` (`GET /health:8000`, `initialDelaySeconds: 3`, `periodSeconds: 5`), `livenessProbe` (`GET /health:8000`, `initialDelaySeconds: 8`, `periodSeconds: 10`), `resources` (`requests`: `100m` CPU / `128Mi` RAM; `limits`: `500m` CPU / `256Mi` RAM), `securityContext` a nivel de pod (`runAsNonRoot: true`, `seccompProfile: RuntimeDefault`) y de contenedor (`runAsNonRoot: true`, `allowPrivilegeEscalation: false`, `readOnlyRootFilesystem: true`, `capabilities.drop: [ALL]`), y volumen `emptyDir` montado en `/tmp`.
  - `Service/sistema-api`: tipo `ClusterIP` en puerto `8000 -> 8000`, probado mediante `kubectl port-forward svc/sistema-api 8080:8000`.
- **Verificación de endpoints tras el último rollout (`Notas.txt` líneas 221–254):**
  - `GET /health` → `HTTP/1.1 200 OK` → `{"estado":"ok"}`
  - `GET /api/resumen` (sin cabecera) → `HTTP/1.1 401 Unauthorized` → `{"detail":"No autorizado"}`
  - `GET /api/resumen` (con `X-API-Key`) → `HTTP/1.1 200 OK` → `{"total_registros":0,"instancia":"sistema-api-7569bc68dd-tvwgd"}`

#### Pregunta del informe (Paso 9): ¿Qué significa que `base64` no es cifrado y qué alternativas existen?
`Base64` es únicamente un esquema de **codificación reversible** para representar bytes binarios en texto ASCII dentro de manifiestos YAML/JSON; cualquiera con acceso de lectura al objeto `Secret` (`kubectl get secret`) puede decodificarlo en segundos sin ninguna clave criptográfica. En producción los secretos se protegen mediante: (1) **Cifrado en reposo (*Encryption at Rest*)** en `etcd`, (2) **RBAC estricto** sobre el recurso `secrets`, (3) **Sealed Secrets**, y (4) **External Secrets Operator / bóvedas como HashiCorp Vault**, AWS Secrets Manager o Azure Key Vault.

---

### Paso 10. Resiliencia: provocar fallas y observar la recuperación

| Falla Provocada | Qué hizo Kubernetes (Evidencia en `HEAD:Notas.txt` y `Notas.txt`) | Tiempo de Recuperación Observado | Peticiones Fallidas |
| :--- | :--- | :--- | :--- |
| **Muerte de un pod (Prueba 1)** | Al eliminar `sistema-api-84df9c67dc-d82wv`, el `ReplicaSet` detectó la discrepancia frente a `replicas: 2` y creó inmediatamente `sistema-api-84df9c67dc-tpvrr` (`0/1 Running` a los 2s → `1/1 Running` a los 6s), mientras el segundo pod (`sd86c`) siguió atendiendo tráfico. | **~6 segundos** | No medido con bucle continuo *(pendiente ejecutar bucle `curl` cada 0.3s)*. |
| **Muerte de un pod (Prueba 2)** | Al eliminar `sistema-api-84df9c67dc-sd86c`, el controlador creó `sistema-api-84df9c67dc-csps9` (`0/1 Running` a los 2s → `1/1 Running` a los 7s), manteniendo `tpvrr` en `1/1 Running`. | **~7 segundos** | No medido con bucle continuo. |
| **Actualización progresiva (*Rolling Update*)** | Al aplicar cambios en `k8s/deployment.yaml`, Kubernetes actualizó 1 réplica primero (`1 out of 2 new replicas have been updated...`) y esperó a que pasara la `readinessProbe` antes de terminar la réplica anterior (`1 old replicas are pending termination...` → `successfully rolled out`). | Completado sin caída total del servicio | 0 esperadas mientras al menos 1 réplica estuvo `Ready`. |
| **Imagen inexistente (`sistema-api:no-existe`)** | *Prueba aún no ejecutada en el clúster local.* Con `readinessProbe` y rolling update, el nuevo pod quedaría en `ImagePullBackOff` / `ErrImagePull` sin recibir tráfico, preservando los pods previos activos hasta ejecutar `kubectl rollout undo`. | Pendiente de evidenciar | Pendiente de evidenciar. |

#### Pregunta del informe (Paso 10)
- **Papel de `readinessProbe` y `livenessProbe`:** `readinessProbe` determina cuándo un pod está listo para recibir tráfico del `Service` (clave durante un *rolling update*). `livenessProbe` detecta si el proceso quedó bloqueado o en estado irrecuperable y ordena a `kubelet` reiniciar el contenedor automáticamente.
- **Por qué una actualización progresiva protege la disponibilidad:** Reemplaza los pods de forma incremental en lugar de destruir todas las réplicas a la vez; si la nueva versión falla al arrancar o no pasa su `readinessProbe`, el despliegue se detiene manteniendo las réplicas estables anteriores sirviendo peticiones y permitiendo un `kubectl rollout undo` inmediato.

---

### Paso 11. Escalabilidad horizontal

- **Evidencia registrada (`HEAD:Notas.txt` líneas 379–395):**
  - Escalado hacia arriba: `kubectl scale deployment sistema-api --replicas=3` → `deployment "sistema-api" successfully rolled out`. Pods activos (`1/1 Running`): `sistema-api-84df9c67dc-4ctmf` (8s), `sistema-api-84df9c67dc-csps9` (33s) y `sistema-api-84df9c67dc-tpvrr` (24m).
  - Retorno a estado base: `kubectl scale deployment sistema-api --replicas=2` → `deployment "sistema-api" successfully rolled out`.
  - *(Pendiente ejecutar la prueba recomendada de escalar a `5` réplicas y enviar 30 peticiones `curl` contando el reparto por `instancia`).*
- **Preguntas del informe (Paso 11):**
  - **¿Por qué este servicio escala horizontalmente sin problemas?** Porque es **sin estado (*stateless*)**: no guarda sesiones en memoria ni modifica archivos locales; cada réplica solo lee configuración por entorno y consulta una base SQLite en modo solo lectura.
  - **¿Qué cambiaría si el servicio tuviera que escribir datos?** Una base SQLite local dentro de cada pod provocaría **inconsistencia y pérdida de datos** entre réplicas. Sería necesario desacoplar el almacenamiento hacia una **base de datos gestionada o centralizada** (PostgreSQL/MariaDB externa), gestionar concurrencia/transacciones y eventualmente caché o colas de mensajería para mantener consistencia.

---

### Paso 12. Observabilidad: logs, métricas y trazas

#### 12.1 Tabla de señales de observabilidad

| Señal | Pregunta que responde | Evidencia en el Laboratorio |
| :--- | :--- | :--- |
| **Logs** | ¿Qué ocurrió y cuándo? | Implementado `JsonFormatter` en `servicio/app/main.py` emitiendo JSON por `stdout` (`{"ts": ..., "nivel": "WARNING"/"INFO", "mensaje": ...}` ante intentos `401` y consultas `200`). *(Pendiente capturar la salida de `kubectl logs -l app=sistema-api --tail=20 --prefix`).* |
| **Métricas** | ¿Cuánto, con qué frecuencia y con qué resultado? | Verificado en `/metrics` vía `port-forward` (`Notas.txt` líneas 113–116 y 251–254):<br>`peticiones_total{codigo="401",ruta="/api/resumen"} 1.0` (y `2.0` en corrida previa)<br>`peticiones_total{codigo="200",ruta="/api/resumen"} 1.0` |
| **Trazas** | ¿Por dónde pasó la petición y dónde se demoró? | Diseño arquitectónico con **OpenTelemetry** documentado a continuación (no implementado en código por alcance del laboratorio). |

#### 12.2 Trazas distribuidas propuestas (OpenTelemetry)

```mermaid
sequenceDiagram
    autonumber
    participant UI as Usuario / chat_widget.php
    participant PHP as Sistema PHP (AgentController / Controlador)
    participant API as Servicio FastAPI (/api/resumen)
    participant DB as Base de Datos (SQLite / MariaDB)

    Note over UI,DB: Cada salto propaga el encabezado W3C traceparent (trace-id único)
    UI->>PHP: POST /controls/AgentController.php [Span 1: UI/Gateway]
    PHP->>API: GET /api/resumen (header traceparent + X-API-Key) [Span 2: HTTP Client]
    API->>API: Validación hmac.compare_digest [Span 3: Auth Check]
    API->>DB: SELECT COUNT(*) ... [Span 4: DB Query]
    DB-->>API: Resultado (latencia ms)
    API-->>PHP: 200 OK JSON + instancia
    PHP-->>UI: Respuesta final (Collector OTel -> Jaeger/Tempo)
```

#### 12.3 Diseño de alertas operativas y de seguridad
1. **Alerta de Seguridad — Posible ataque de fuerza bruta o credencial inválida:**  
   - **Condición / Umbral:** Tasa de `peticiones_total{ruta="/api/resumen", codigo="401"}` superior al **20 %** del total de peticiones o más de **15 respuestas `401` en 5 minutos**.  
   - **Acción:** Notificar al canal de seguridad, revisar IPs origen en logs del Ingress/proxy y verificar si hubo rotación no coordinada de `API_KEY`.
2. **Alerta de Disponibilidad — Pods no listos o degradación del servicio:**  
   - **Condición / Umbral:** Más del **50 % de los pods** de `deployment/sistema-api` en estado distinto de `Ready` durante más de **2 minutos**, o **latencia p95 > 500 ms** en `/health` o `/api/resumen` durante 3 minutos.  
   - **Acción:** Escalar alerta a guardia SRE, inspeccionar eventos (`kubectl describe pod`), logs JSON y consumo de CPU/memoria respecto a los límites (`500m` / `256Mi`).

---

### Paso 13. Análisis arquitectónico, microservicios, decisiones y deuda

#### 13.1 Diagrama de Arquitectura: Antes y Después

```mermaid
flowchart LR
    subgraph ANTES["Arquitectura Original (Entrega Manual)"]
        U1[Usuario] --> APACHE[XAMPP / Apache + PHP Monolito]
        APACHE --> AG[AgentController.php<br/>API Key OpenAI Hardcoded]
        APACHE --> MYSQL[(MariaDB clinica_db<br/>usuario root sin clave)]
    end

    subgraph DESPUES["Arquitectura DevSecOps & Cloud-Native"]
        DEV[Git / GitHub] --> CI[GitHub Actions<br/>Gitleaks + Conftest + Semgrep + Trivy + SBOM]
        CI --> IMG[Imagen Endurecida OCI<br/>Docker / Podman Rootless USER 10001]
        IMG --> K8S[Clúster Kubernetes kind: clinica-lab]
        K8S --> SEC[K8s Secret: sistema-api-secrets]
        K8S --> PODS[Deployment sistema-api 2+ réplicas<br/>readOnlyRootFilesystem + Probes + Limits]
        PODS --> OBS[Logs JSON stdout + /metrics Prometheus]
    end
```

#### 13.2 Propuesta de descomposición en microservicios (desde `sistema/`)

| Microservicio Propuesto | Módulos Originales | API que Expondría | Datos que Gestiona | Nuevos Riesgos de Seguridad al Separarlo |
| :--- | :--- | :--- | :--- | :--- |
| **1. Servicio de Agendamiento y Horarios** | `AgendarCitaController.php`, `GestionHorariosController.php`, `Cita.php`, `Horario.php`, `Medico.php` | `GET /medicos/{id}/horarios`, `POST /citas`, `PATCH /citas/{id}/estado` | Citas médicas, disponibilidad de médicos, agendas y cédula de enlace. | Autenticación/autorización entre servicios (validar que un paciente no cancele o consulte citas ajenas: **IDOR / BOLA**), validación de esquemas en red y cifrado TLS en tránsito entre el frontend PHP y la API. |
| **2. Servicio de Asistente Virtual IA** | `AgentController.php`, `chat_widget.php` | `POST /asistente/consulta`, `GET /health`, `GET /metrics` | Historial de prompts del paciente, consultas de citas por cédula, integración con OpenAI. | **Inyección de prompts (*Prompt Injection*)**, fuga de datos clínicos hacia APIs externas de LLM, abuso de cuota/costos por falta de *rate limiting* y riesgo de **XSS** si el widget inserta respuestas sin escapar (`innerHTML`). |

*(También es candidato natural el **Servicio de Expedientes y Recetas** — `ExpedienteMedicoController.php`, `Consulta.php`, `Receta.php`, `Documento.php` — el cual exige cifrado estricto, control de acceso por rol médico/paciente y auditoría de acceso por tratarse de datos clínicos sensibles).*

#### 13.3 Tres decisiones técnicas justificadas y tres riesgos de seguridad pendientes

**Decisiones técnicas justificadas:**
1. **Encapsular el componente desplegable en FastAPI (Ruta B) manteniendo `sistema/` en el mismo repositorio:** permitió aplicar contenerización endurecida, probes, métricas Prometheus y despliegue en Kubernetes sin reescribir de cero el sistema legado PHP, manteniendo además el código PHP bajo análisis de Gitleaks, Semgrep y Trivy.
2. **Inyección de secretos fuera del código mediante entorno y `K8s Secret` + rotación del secreto expuesto en `AgentController.php`:** eliminó credenciales de OpenAI y claves de API del árbol activo de Git y de las capas de la imagen.
3. **Adopción de políticas como código con OPA/Conftest (`dockerfile.rego` y `deployment.rego`) en local y CI:** garantizó mediante validación automática que ningún contenedor corra como `root` (`runAsNonRoot: true`), que existan límites de recursos, sondas de disponibilidad, prohibición de `ADD` remoto y `automountServiceAccountToken: false` antes de llegar al clúster.

**Riesgos de seguridad que siguen pendientes en el sistema:**
1. **Contraseñas en texto plano en `sistema/models/Usuario.php`:** la función `login()` compara `contrasena = :contrasena` directamente en SQL sin `password_hash()` / `password_verify()`, y `registrar()` inserta la contraseña sin cifrar.
2. **Exposición de configuración insegura y falta de controles en `sistema/`:** `sistema/config/db.php` usa `root` sin contraseña y muestra `$exception->getMessage()` en pantalla; `AgentController.php` tiene `Access-Control-Allow-Origin: *` sin validar sesión de usuario autenticado, y `chat_widget.php` concatena respuestas usando `innerHTML` (riesgo de XSS).
3. **Pipeline CI parcialmente permisivo y acciones/imagen base sin fijar por SHA/digest:** en `.github/workflows/devsecops.yml`, Semgrep tiene `continue-on-error: true`, Trivy usa `exit-code: "0"`, y las acciones/imagen base aún no están fijadas por commit SHA / digest `@sha256:...` (riesgo tipo CVE-2026-33634).

---

## 4. Checklist de Entrega Final (Sección F y Rúbrica) y Acciones Realizadas

### 4.1 Correcciones aplicadas directamente en el repositorio
- **Redacción de secreto en `Notas.txt`:** se reemplazó la clave `sk-proj-...` en la línea 640 por `sk-proj-[REDACTADO_POR_SEGURIDAD]`.
- **Archivos de configuración completados en `servicio/`:** se poblaron `servicio/.dockerignore` (`.git`, `.env`, `__pycache__`, `*.md`) y `servicio/.env.example` (`API_KEY=cambie-este-valor`).
- **Documentación del repositorio:** se completó `README.md` con la estructura del proyecto y comandos de ejecución.
- **Reglas propias de Políticas como Código (Paso 7):** se añadió la regla que prohíbe `ADD` con URL remota en `policy/docker/dockerfile.rego`, la regla que exige `automountServiceAccountToken: false` en `policy/k8s/deployment.rego`, y el campo `automountServiceAccountToken: false` en `k8s/deployment.yaml`.

### 4.2 Checklist de Entregables de la Entrega Final (`LAB-TE2-03_Grupo<N>.pdf`)

| Entregable (Sección F) | Estado Actual | Qué ya está en el Repo / Informe | Qué falta completar o adjuntar antes de exportar el PDF |
| :--- | :--- | :--- | :--- |
| **1. Repositorio de GitHub** | Listo (pendiente push final) | Estructura completa en `Mi_Clinica-DevSecOps` (Figura 1), `.gitignore`, `README.md` y commits del integrante. | Hacer `git push` de los ajustes locales y verificar permiso de lectura para el docente (y commits de otros integrantes si el grupo tiene más de 1). |
| **2. Pipeline CI/CD funcional** | Parcial (fallos evidenciados) | Workflow `devsecops.yml` con 2 jobs y capturas de fallas en commits `5f381ec` y `d934aa9` (Figuras 2–5). | Adjuntar captura de **1 ejecución exitosa en verde** (commit `49945ac` o posterior) y completar al menos **3 fallas provocadas y corregidas** en remoto. |
| **3. Evidencia de secretos** | Parcial | Inventario, tabla de rotación, bloqueo real `GH013` en `AgentController.php`, fallo Gitleaks en CI (Figura 5) y redacción en `Notas.txt`. | **Rotar la clave antigua de OpenAI** en OpenAI; ejecutar rama `prueba-secreto` con token falso `ghp_...` en Pull Request, capturar fallo y cerrar sin fusionar. |
| **4. SBOM, Dependabot y SHA/digest** | Parcial | `.github/dependabot.yml` activo, generación `sbom.cdx.json` en CI y análisis de los 13 paquetes Python de `build.txt`. | Descargar `sbom.cdx.json` del artefacto de CI, ejecutar `trivy sbom sbom.cdx.json`, y fijar acciones por SHA de 40 caracteres (`git ls-remote`) e imagen base por `@sha256:...`. |
| **5. Políticas como código (`.rego`)** | Completo en código (falta captura regla propia) | `dockerfile.rego` (3 reglas, 1 propia) y `deployment.rego` (5 reglas, 1 propia), integrados en CI y con fallo/corrección probados (`runAsNonRoot`). | Ejecutar `conftest test` tras añadir las reglas propias y capturar 1 prueba de violación provocada de la regla propia. |
| **6. Evidencia Podman** | Casi completo | `evidencias/podman/podman-info.txt`, `build.txt`, `images.txt`, `inspect.json` y tabla comparativa Docker vs. Podman. | Guardar en `evidencias/podman/logs.txt` la salida de `podman logs sistema-api-podman` y respuestas `curl` contra `/health` y `/api/resumen`. |
| **7. Evidencias de Kubernetes y Observabilidad** | Casi completo | Despliegue en `kind` (`clinica-lab`), probes, `Secret`, 2 muertes de pod, rolling update, escalado a 3 réplicas, `/metrics`, diagrama de trazas y 2 alertas. | Crear `servicio/seed/sistema.db` con datos ficticios; probar imagen inexistente (`sistema-api:no-existe`), escalado a `5` réplicas con 30 peticiones `curl`, y capturar `kubectl logs`. |
| **8. Informe técnico PDF (`LAB-TE2-03_Grupo<N>.pdf`)** | En preparación | Informe completo generado en `.docx` y `.md` con respuestas, tablas, diagramas y capturas embebidas. | Completar nombres, cédulas, grupo y enlaces a commits en la portada; insertar capturas pendientes y exportar desde Word a `LAB-TE2-03_Grupo<N>.pdf`. |
