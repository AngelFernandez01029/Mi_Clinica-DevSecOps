# Mi_Clinica — DevSecOps y Arquitecturas Cloud-Native (LAB-TE2-03)

Implementación de prácticas DevSecOps y despliegue Cloud-Native sobre el sistema **Mi Clínica**, correspondiente al laboratorio **LAB-TE2-03** (Asignatura: *Tópicos Especiales 2*, Universidad Tecnológica de Panamá).

## Estructura del Repositorio

- `sistema/`: Código fuente original del sistema web en PHP (`Mi_Clinica`), configuración de base de datos, controladores, modelos, vistas y configuración de análisis estático (`composer.json`, `composer.lock`, `linea_base_phpstan.txt`).
- `servicio/`: Componente desplegable Cloud-Native en Python + FastAPI (`app/main.py`, `requirements.txt`, `Dockerfile`, `docker-compose.yml`, `.dockerignore`, `.env.example`) con endpoints `/health`, `/api/resumen` (protegido por `X-API-Key` con `hmac.compare_digest`) y `/metrics` (Prometheus), logs en JSON y ejecución no privilegiada (`USER 10001`).
- `policy/`: Políticas como código en OPA/Rego evaluadas con Conftest (`policy/docker/dockerfile.rego` y `policy/k8s/deployment.rego`).
- `k8s/`: Manifiestos declarativos de Kubernetes (`deployment.yaml` y `service.yaml`) con sondas `readinessProbe`/`livenessProbe`, `securityContext` endurecido, límites de recursos y consumo de secretos vía `Secret`.
- `evidencias/podman/`: Evidencias de construcción y ejecución *rootless* con Podman (`podman-info.txt`, `build.txt`, `images.txt`, `inspect.json`, `logs.txt`).
- `.github/`: Pipeline CI/CD DevSecOps (`.github/workflows/devsecops.yml`) y actualizaciones automáticas (`.github/dependabot.yml`).

## Ejecución Rápida Local

### Con Docker Compose
```bash
cd servicio
cp .env.example .env
# Edite .env con una clave generada (ej. openssl rand -hex 24)
docker compose up --build -d
curl -i http://localhost:8000/health
```

### Con Podman (rootless)
```bash
podman build -t sistema-api:podman-1.0 servicio
podman run -d --name sistema-api-podman -p 8001:8000 -e API_KEY="CLAVE_DE_PRUEBA_FALSA" sistema-api:podman-1.0
```

### Validación de Políticas como Código (Conftest)
```bash
docker run --rm -v "${PWD}:/project" openpolicyagent/conftest test servicio/Dockerfile --policy policy/docker
docker run --rm -v "${PWD}:/project" openpolicyagent/conftest test k8s --policy policy/k8s
```
