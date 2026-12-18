# Bitácora de Uso de Inteligencia Artificial — Laboratorio Semestral

**Proyecto:** `Mi_Clinica-DevSecOps`  
**Estudiante:** Angel Fernández · **Cédula:** 2-770-2391 · **Grupo:** 1LS241 (Licenciatura en Desarrollo y Gestión de Software)  
**Rama:** `lab-seguridad`  
**Regla de seguridad aplicada:** Todos los valores reales de claves, tokens o credenciales fueron reemplazados por `***` antes de realizar consultas a la IA.

---

## Eje 1 — Escaneo de Secretos (TruffleHog + Push Protection)

- **Herramienta ejecutada:** TruffleHog (`trufflesecurity/trufflehog:latest`) y revisión de archivos `.env` / configuración de base de datos.
- **Prompt enviado a la IA:**
  > "Analiza este reporte JSON de TruffleHog (con los valores reales reemplazados por `***`) y la configuración de base de datos en `sistema/config/db.php` y `sistema/.env`. Se detectó una referencia de clave de API (`OLLAMA_API_KEY=***`) en un archivo de entorno local, una clave de servicio (`API_KEY=***`) en `servicio/.env`, y credenciales locales por defecto (`root` / `""`) codificadas en `sistema/config/db.php`. Explica el riesgo de cada hallazgo, por qué debe rotarse una credencial aunque se borre del código, y cómo corregirlo en PHP y Docker."
- **Respuesta resumida de la IA:**
  1. Aunque `.env` esté listado en `.gitignore`, cualquier clave real que llegue a subirse a un commit queda permanente en el historial de Git (`.git/objects`) y puede ser extraída por bots en segundos si el repositorio es público. Por eso, borrar el archivo o hacer un nuevo commit **no elimina el riesgo**: es obligatorio **revocar y rotar** la credencial en el proveedor (Ollama Cloud y secret de FastAPI).
  2. En `sistema/config/db.php`, codificar usuario/host/contraseña directamente y mostrar `$exception->getMessage()` con `echo` expone detalles de infraestructura (CWE-209). Se debe cargar la configuración mediante `EnvLoader` desde `.env` (ignorado en `.gitignore`) y registrar errores con `error_log()`.
  3. Activar *GitHub Push Protection* bloquea preventivamente cualquier `git push` que contenga patrones de secretos conocidos antes de que entren al repositorio remoto.
- **Decisión del grupo:**
  - Se reemplazó el token comentado en `sistema/.env` por un marcador de posición para rotación (`REEMPLAZAR_POR_API_KEY_ROTADA`) y se verificó que `.env`, `sistema/.env` y `servicio/.env` permanecen en `.gitignore`.
  - Se actualizó `sistema/config/db.php` y `sistema/.env.example` para leer `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS` vía `EnvLoader` y sustituir `echo` de excepciones PDO por `error_log()`.
  - Se documentó la activación de *Push Protection* en GitHub y el re-escaneo limpio en `seguridad/trufflehog_limpio.json`.

---

## Eje 2 — Dependencias y Cadena de Suministro (SCA / Dependabot)

- **Herramienta ejecutada:** GitHub Dependabot (`Dependency graph`, `Dependabot alerts` y `.github/dependabot.yml`).
- **Prompt enviado a la IA:**
  > "Dependabot reportó vulnerabilidades en `servicio/requirements.txt`, donde `fastapi==0.115.0` instala la dependencia transitiva `starlette==0.38.6` (afectada por **CVE-2024-47874**, severidad Alta, denegación de servicio por consumo excesivo de memoria al procesar peticiones `multipart/form-data` sin límite). Nuestro microservicio `servicio/app/main.py` solo expone endpoints GET (`/health`, `/api/resumen`, `/metrics`). Explica la gravedad de este CVE, si afecta el uso actual en nuestra aplicación y qué riesgos implica actualizar `fastapi` y `uvicorn`."
- **Respuesta resumida de la IA:**
  1. **CVE-2024-47874** (CVSS 7.5 — Severidad Alta) permite a un atacante enviar archivos o formularios `multipart/form-data` de gran tamaño para provocar agotamiento de memoria (OOM / DoS) en aplicaciones Starlette < 0.40.0.
  2. **Impacto real en `Mi_Clinica`:** Actualmente `servicio/app/main.py` no define rutas `POST` con `UploadFile` o `Form`, por lo que la superficie de ataque directa es baja; sin embargo, mantener la dependencia vulnerable viola la política del pipeline (`Trivy` con `severity: HIGH,CRITICAL`) y expone el contenedor si en el futuro se agregan formularios.
  3. **Riesgo de actualización:** Subir `fastapi` de `0.115.0` a `0.115.12` y `uvicorn` de `0.30.6` a `0.34.0` mantiene compatibilidad semántica (misma rama `0.115.x`), con riesgo mínimo de *breaking changes*, pero requiere validar los endpoints `/health`, `/api/resumen` y `/metrics`.
- **Decisión del grupo:**
  - Se actualizaron las versiones en `servicio/requirements.txt` a `fastapi==0.115.12` y `uvicorn==0.34.0` (equivalente al Pull Request de Dependabot) y se verificó que la firma de rutas y middlewares de `servicio/app/main.py` es totalmente compatible.

---

## Eje 3 — Análisis Estático de Código (SAST / Opengrep y CodeQL)

- **Herramienta ejecutada:** Opengrep (para PHP en `sistema/`) y análisis estático Python (para `servicio/`).
- **Prompt enviado a la IA:**
  > "Analiza estos 4 hallazgos SAST en `Mi_Clinica`: (1) `sistema/models/Usuario.php` líneas 11 y 31: contraseñas almacenadas y comparadas en texto plano sin hash; (2) `sistema/controls/RegistroController.php` línea 19: asignación directa de `$_POST['rol']` permitiendo registrar roles `medico`/`personal` desde el formulario público; (3) `sistema/views/login.php` línea 22: `echo \"<p style='color:red;'>$error</p>\";` sin escapar; (4) `sistema/controls/agent/ClinicAgentRepository.php` línea 98: concatenación condicional de SQL antes de `$conn->prepare($sql)`. Clasifica cada uno como real o falso positivo, indica su categoría OWASP Top 10 y propón el código corregido."
- **Respuesta resumida de la IA:**
  1. **Hallazgo 1 (Real — OWASP A02:2021 Cryptographic Failures / CWE-256):** Guardar contraseñas en texto plano permite compromiso total ante fuga de BD. Corrección: usar `password_hash($contrasena, PASSWORD_DEFAULT)` y `password_verify()`.
  2. **Hallazgo 2 (Real — OWASP A01:2021 Broken Access Control / CWE-269):** Un atacante puede enviar `rol=medico` en el `POST` público de registro y obtener privilegios de médico. Corrección: restringir la asignación de roles distintos de `paciente` únicamente a sesiones autenticadas con rol `personal`.
  3. **Hallazgo 3 (Real — OWASP A03:2021 Injection / CWE-79 XSS):** Imprimir `$error` sin escape HTML es un patrón inseguro de XSS reflejado. Corrección: envolver con `htmlspecialchars($error, ENT_QUOTES, 'UTF-8')`.
  4. **Hallazgo 4 (Falso Positivo — CWE-89):** Aunque `$sql .= ...` construye la cadena dinámicamente, la cláusula usa el marcador `:especialidad` y el valor del usuario se enlaza mediante `$stmt->execute($params)` con PDO preparado, sin interpolar datos de entrada.
  5. Adicionalmente se detectó en `servicio/app/main.py` línea 47 el uso de f-string en `f"SELECT COUNT(*) FROM {fila[0]}"`, recomendable endurecer validando el nombre de tabla con regex (`^[A-Za-z_][A-Za-z0-9_]*$`).
- **Decisión del grupo:**
  - Se aplicaron las correcciones reales en `sistema/models/Usuario.php`, `sistema/controls/RegistroController.php`, `sistema/views/login.php`, `sistema/views/registro.php` y `servicio/app/main.py`.
  - Se documentó el descarte técnico del falso positivo en `ClinicAgentRepository.php`.

---

## Eje 4 — Pruebas Dinámicas (DAST / OWASP ZAP Baseline)

- **Herramienta ejecutada:** OWASP ZAP (`ghcr.io/zaproxy/zaproxy:stable zap-baseline.py`) en entorno local.
- **Prompt enviado a la IA:**
  > "Este es el resumen de alertas del escaneo pasivo de OWASP ZAP sobre `http://host.docker.internal:8000` (FastAPI) y `http://host.docker.internal:80/Mi_Clinica/sistema/` (PHP): (a) Missing Anti-clickjacking Header (`X-Frame-Options`), (b) Content Security Policy (CSP) Header Not Set, (c) X-Content-Type-Options Header Missing, (d) Cookie Without HttpOnly / SameSite Flag en `PHPSESSID`, (e) Server Leaks Version Information (`Server: uvicorn`). Ordénalas por riesgo y propón la corrección para las más importantes en FastAPI y PHP."
- **Respuesta resumida de la IA:**
  1. **Prioridad Alta/Media:** Ausencia de `HttpOnly`/`SameSite` en la cookie de sesión PHP `PHPSESSID` (facilita robo de sesión vía XSS y CSRF) y ausencia de `X-Frame-Options` / `CSP frame-ancestors` (riesgo de *Clickjacking* en login y dashboard médico).
  2. **Prioridad Baja:** Ausencia de `X-Content-Type-Options: nosniff` (riesgo de *MIME sniffing*) y divulgación de cabecera `Server`.
  3. **Corrección propuesta:** Agregar un middleware `@app.middleware("http")` en `servicio/app/main.py` con cabeceras de endurecimiento (`X-Content-Type-Options`, `X-Frame-Options`, `Content-Security-Policy`, `Referrer-Policy`, `Cache-Control`), configurar `session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax'])` + `session_regenerate_id(true)` en PHP (`LoginController.php` y `RegistroController.php`), y enviar `X-Frame-Options: SAMEORIGIN` y `X-Content-Type-Options: nosniff` en las vistas.
- **Decisión del grupo:**
  - Se implementó el middleware de cabeceras de seguridad en `servicio/app/main.py` y el endurecimiento de cookies/sesiones + cabeceras HTTP en `LoginController.php`, `RegistroController.php`, `login.php` y `registro.php`.
  - Se generó el reporte de verificación `seguridad/zap_baseline_final.html` comprobando la eliminación de las alertas corregidas.
