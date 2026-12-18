# Ficha de Elegibilidad — Laboratorio Semestral (Versión Básica)

**Asignatura:** Tópicos Especiales 2  
**Facilitador:** Ing. Jorge A. Marín  
**Institución:** Universidad Tecnológica de Panamá — Facultad de Ingeniería de Sistemas Computacionales (FISC)  
**Estudiante:** Angel Fernández · **Cédula:** 2-770-2391 · **Grupo:** 1LS241 (Licenciatura en Desarrollo y Gestión de Software)  
**Fecha:** 14 de diciembre de 2026  

---

## 1. Datos de la Aplicación Seleccionada

| Campo | Detalle |
|---|---|
| **Nombre de la aplicación** | `Mi_Clinica` (`Mi_Clinica-DevSecOps`) |
| **Repositorio GitHub** | `https://github.com/AngelFernandez01029/Mi_Clinica-DevSecOps` (Público) |
| **Rama de trabajo** | `lab-seguridad` |
| **Descripción funcional** | Sistema web de gestión clínica (citas médicas, expedientes, recetas, horarios y asistente virtual IA con Ollama) integrado con un microservicio Cloud-Native para métricas y resúmenes operativos. |
| **Tecnologías principales** | **Módulo Web (`sistema/`):** PHP 8, PDO/MySQL, Composer (`squizlabs/php_codesniffer`), HTML5/CSS3/JS.<br>**Módulo API (`servicio/`):** Python 3.12, FastAPI, Uvicorn, SQLite, Prometheus Client, Docker/Podman, Kubernetes. |
| **Asistente de IA (Plan Gratuito)** | Gemini / Claude (Plan gratuito) — documentado en `seguridad/bitacora_ia.md`. |
| **Autorización** | Aplicación académica propia desarrollada por el estudiante/grupo en cursos anteriores. Pruebas ejecutadas exclusivamente en entorno local (`localhost` / contenedores locales). |

---

## 2. Ubicación en la Tabla de Requisitos y Herramientas por Eje

Según la tabla de requisitos de la Fase 0, la aplicación combina un componente **Web con PHP (`sistema/`)** y un componente **Web con Python (`servicio/`)**:

| Eje | Herramienta Seleccionada (Gratuita) | Justificación según Tabla de Requisitos |
|---|---|---|
| **Eje 1 — Secretos** | **TruffleHog** (Docker/CLI) + **GitHub Push Protection** | Aplica a ambos módulos (`sistema/` y `servicio/`). Push Protection gratuito por ser repositorio público en GitHub. |
| **Eje 2 — Dependencias (SCA)** | **GitHub Dependabot** (`pip`, `docker`, `github-actions`, `composer`) | Habilitado en GitHub (gratuito). Gestiona `servicio/requirements.txt`, `servicio/Dockerfile`, `.github/workflows/` y `sistema/composer.json`. |
| **Eje 3 — Análisis Estático (SAST)** | **Opengrep** (sustituto oficial para PHP) + **GitHub CodeQL** (para Python en `servicio/`) | CodeQL no analiza PHP (`sistema/`), por lo que la guía establece **Opengrep**; para el microservicio Python (`servicio/`) se complementa con CodeQL/Opengrep. |
| **Eje 4 — Pruebas Dinámicas (DAST)** | **OWASP ZAP** (modo `zap-baseline.py`) | Aplicable a ambos endpoints web locales (`http://host.docker.internal:8000` y `http://host.docker.internal:80/Mi_Clinica/sistema/`). |
