import hmac
import json
import logging
import os
import re
import socket
import sqlite3
from pathlib import Path
from fastapi import FastAPI, Header, HTTPException, Request, Response
from prometheus_client import CONTENT_TYPE_LATEST, Counter, generate_latest

API_KEY = os.environ["API_KEY"]
DB_PATH = os.getenv("DB_PATH", "/data/sistema.db")

class JsonFormatter(logging.Formatter):
    def format(self, record):
        return json.dumps({
            "ts": self.formatTime(record),
            "nivel": record.levelname,
            "mensaje": record.getMessage(),
        })

handler = logging.StreamHandler()
handler.setFormatter(JsonFormatter())
log = logging.getLogger("servicio")
log.addHandler(handler)
log.setLevel(logging.INFO)

app = FastAPI(title="Servicio Mi_Clinica")
PETICIONES = Counter("peticiones_total", "Peticiones por ruta y codigo", ["ruta", "codigo"])
VALID_TABLE_RE = re.compile(r"^[A-Za-z_][A-Za-z0-9_]*$")


@app.middleware("http")
async def add_security_headers(request: Request, call_next):
    """Agrega cabeceras de seguridad HTTP para mitigar alertas DAST (OWASP ZAP)."""
    response = await call_next(request)
    response.headers["X-Content-Type-Options"] = "nosniff"
    response.headers["X-Frame-Options"] = "DENY"
    response.headers["Content-Security-Policy"] = "default-src 'none'; frame-ancestors 'none'"
    response.headers["Referrer-Policy"] = "no-referrer"
    response.headers["Cache-Control"] = "no-store"
    return response


@app.get("/health")
def health():
    return {"estado": "ok"}

@app.get("/api/resumen")
def resumen(x_api_key: str = Header(default="")):
    if not hmac.compare_digest(x_api_key, API_KEY):
        PETICIONES.labels("/api/resumen", "401").inc()
        log.warning("acceso no autorizado a /api/resumen")
        raise HTTPException(status_code=401, detail="No autorizado")
    total = 0
    if Path(DB_PATH).exists():
        con = sqlite3.connect(f"file:{DB_PATH}?mode=ro", uri=True)
        try:
            fila = con.execute("SELECT name FROM sqlite_master WHERE type='table' LIMIT 1").fetchone()
            if fila and VALID_TABLE_RE.match(fila[0]):
                table_name = fila[0]
                total = con.execute(f'SELECT COUNT(*) FROM "{table_name}"').fetchone()[0]
        finally:
            con.close()
    PETICIONES.labels("/api/resumen", "200").inc()
    log.info("resumen consultado")
    return {"total_registros": total, "instancia": socket.gethostname()}

@app.get("/metrics")
def metrics():
    return Response(generate_latest(), media_type=CONTENT_TYPE_LATEST)
