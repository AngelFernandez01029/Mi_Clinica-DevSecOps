"""Generador opcional a .docx nativo a partir del contenido del Laboratorio Semestral.

Uso:
    pip install python-docx
    python seguridad/generar_informe_docx.py
"""

from pathlib import Path
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn


def set_cell_shading(cell, fill_hex: str) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), fill_hex)
    tc_pr.append(shd)


def add_heading_styled(doc: Document, text: str, level: int = 1) -> None:
    p = doc.add_heading(text, level=level)
    for run in p.runs:
        run.font.color.rgb = RGBColor(26, 54, 93)


def add_code_block(doc: Document, code: str) -> None:
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(0.25)
    run = p.add_run(code)
    run.font.name = "Consolas"
    run.font.size = Pt(9)


def add_table(doc: Document, headers: list[str], rows: list[list[str]]) -> None:
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = "Table Grid"
    for idx, h in enumerate(headers):
        cell = table.rows[0].cells[idx]
        set_cell_shading(cell, "1A365D")
        run = cell.paragraphs[0].add_run(h)
        run.bold = True
        run.font.color.rgb = RGBColor(255, 255, 255)
        run.font.size = Pt(9.5)

    for r_idx, row in enumerate(rows, start=1):
        for c_idx, val in enumerate(row):
            cell = table.rows[r_idx].cells[c_idx]
            run = cell.paragraphs[0].add_run(val)
            run.font.size = Pt(9.5)


def build_document() -> Path:
    doc = Document()
    style = doc.styles["Normal"]
    style.font.name = "Calibri"
    style.font.size = Pt(11)

    # Portada
    for line, size, bold in [
        ("UNIVERSIDAD TECNOLÓGICA DE PANAMÁ", 15, True),
        ("FACULTAD DE INGENIERÍA DE SISTEMAS COMPUTACIONALES", 13, True),
        ("DEPARTAMENTO DE SIMULACIÓN Y COMPUTACIÓN DE SISTEMAS", 11, True),
    ]:
        p = doc.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        r = p.add_run(line)
        r.bold = bold
        r.font.size = Pt(size)
        r.font.color.rgb = RGBColor(26, 54, 93)

    p_logo = doc.add_paragraph("[Insertar Logos Oficiales UTP y FISC]")
    p_logo.alignment = WD_ALIGN_PARAGRAPH.CENTER

    p_title = doc.add_paragraph()
    p_title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r_title = p_title.add_run(
        "LABORATORIO SEMESTRAL (VERSIÓN BÁSICA)\n"
        "La Inteligencia Artificial como asistente de seguridad en la construcción, "
        "mantenimiento y securización de aplicaciones"
    )
    r_title.bold = True
    r_title.font.size = Pt(16)
    r_title.font.color.rgb = RGBColor(26, 54, 93)

    p_sub = doc.add_paragraph("Tema 3: Ciberseguridad proactiva impulsada por IA · Solo herramientas gratuitas")
    p_sub.alignment = WD_ALIGN_PARAGRAPH.CENTER

    add_table(
        doc,
        ["Campo", "Información"],
        [
            ["Asignatura", "Tópicos Especiales 2"],
            ["Facilitador", "Ing. Jorge A. Marín"],
            ["Estudiante", "Angel Fernández"],
            ["Carrera", "Licenciatura en Desarrollo y Gestión de Software"],
            ["Cédula / Grupo", "[Completar cédula] / [Completar grupo]"],
            ["Aplicación Evaluada", "Mi_Clinica (Mi_Clinica-DevSecOps)"],
            ["Fecha de Presentación", "Lunes 14 de diciembre de 2026 (Aula 6206 / Lab. TIC)"],
        ],
    )
    doc.add_page_break()

    # Criterios de Evaluación
    add_heading_styled(doc, "Criterios de Evaluación (100 puntos)", 1)
    add_table(
        doc,
        ["Criterio", "Puntaje Asignado", "Puntaje Obtenido"],
        [
            ["Eje 1 — Escaneo de secretos (TruffleHog, Push Protection)", "20", ""],
            ["Eje 2 — Dependencias (Dependabot)", "20", ""],
            ["Eje 3 — Análisis estático (Opengrep / CodeQL)", "20", ""],
            ["Eje 4 — Pruebas dinámicas (OWASP ZAP baseline)", "20", ""],
            ["Herramientas de pago seleccionadas (solo mención)", "5", ""],
            ["Uso de IA y documentación", "5", ""],
            ["Presentación y defensa oral (Anexo A)", "10", ""],
            ["TOTAL", "100", "/ 100"],
        ],
    )

    add_heading_styled(doc, "Fase 0 — Preparación y Ficha de Elegibilidad", 1)
    add_code_block(doc, "git checkout -b lab-seguridad\nmkdir seguridad\ntype nul > seguridad\\bitacora_ia.md")
    add_table(
        doc,
        ["Componente", "Tecnología", "Eje 1", "Eje 2", "Eje 3", "Eje 4"],
        [
            ["sistema/", "Web con PHP + Composer", "TruffleHog + Push Protection", "Dependabot", "Opengrep (sustituto PHP)", "OWASP ZAP"],
            ["servicio/", "Web con Python (FastAPI)", "TruffleHog + Push Protection", "Dependabot (pip/docker)", "CodeQL / Opengrep", "OWASP ZAP"],
        ],
    )

    add_heading_styled(doc, "1. Aplicación y Alcance", 1)
    doc.add_paragraph(
        "Mi_Clinica integra un sistema web MVC en PHP (sistema/) con PDO/MySQL y asistente IA en Ollama, "
        "junto con un microservicio Cloud-Native en Python/FastAPI (servicio/). Todas las pruebas se ejecutaron "
        "exclusivamente en entorno local controlado."
    )

    add_heading_styled(doc, "2. Eje 1 — Escaneo de Secretos", 1)
    doc.add_paragraph(
        "Se identificaron referencias locales en .env (enmascaradas con ***) y credenciales por defecto codificadas "
        "en sistema/config/db.php con impresión directa de errores PDO. Se rotaron las claves locales, se refactorizó "
        "db.php para usar EnvLoader + error_log(), se verificó re-escaneo limpio (seguridad/trufflehog_limpio.json) "
        "y se activó Push Protection en GitHub."
    )

    add_heading_styled(doc, "3. Eje 2 — Dependencias y Cadena de Suministro (SCA)", 1)
    doc.add_paragraph(
        "Dependabot detectó la dependencia transitiva starlette==0.38.6 bajo fastapi==0.115.0 (CVE-2024-47874, "
        "severidad Alta, DoS en multipart/form-data). Se actualizó servicio/requirements.txt a fastapi==0.115.12 "
        "y uvicorn==0.34.0 cerrando la alerta."
    )

    add_heading_styled(doc, "4. Eje 3 — Análisis Estático del Código (SAST)", 1)
    add_table(
        doc,
        ["Archivo", "Hallazgo", "OWASP Top 10", "Clasificación y Remediación"],
        [
            ["sistema/models/Usuario.php", "Contraseñas en texto plano", "A02:2021", "Real — Corregido con password_hash/verify"],
            ["sistema/controls/RegistroController.php", "Escalada de rol por $_POST['rol']", "A01:2021", "Real — Restringido a paciente en registro público"],
            ["sistema/views/login.php", "Salida $error sin escape HTML", "A03:2021 (XSS)", "Real — Corregido con htmlspecialchars()"],
            ["servicio/app/main.py", "f-string en SQLite COUNT(*)", "A03:2021", "Real (bajo) — Validado con regex estricta"],
            ["ClinicAgentRepository.php", "Concatenación SQL antes de prepare()", "A03:2021", "Falso Positivo (usa parámetro :especialidad en PDO)"],
        ],
    )

    add_heading_styled(doc, "5. Eje 4 — Pruebas Dinámicas (DAST — OWASP ZAP)", 1)
    doc.add_paragraph(
        "Alcance: http://host.docker.internal:8000 (/health, /api/resumen, /metrics) y "
        "http://host.docker.internal:80/Mi_Clinica/sistema/. ZAP reportó falta de CSP, X-Frame-Options, "
        "X-Content-Type-Options y cookies sin HttpOnly/SameSite. Se agregó el middleware add_security_headers en "
        "servicio/app/main.py y session_set_cookie_params + session_regenerate_id(true) en PHP."
    )

    add_heading_styled(doc, "6. Herramientas de Pago Seleccionadas (Solo Mención)", 1)
    add_table(
        doc,
        ["Sel.", "Herramienta", "Eje", "Por qué tiene costo", "Aporte a Mi_Clinica"],
        [
            ["[X]", "GitGuardian", "1", "Freemium (funciones completas de pago)", "Monitoreo continuo (>400 detectores) de claves Ollama/API/BD y guías de rotación."],
            ["[X]", "Aikido Security", "2", "Freemium (priorización completa de pago)", "Análisis de alcanzabilidad para filtrar CVEs no explotables en FastAPI/PHP."],
        ],
    )

    add_heading_styled(doc, "7. Resumen Antes / Después y Conclusiones", 1)
    doc.add_paragraph(
        "La combinación de herramientas gratuitas con asistencia de IA permitió cerrar vulnerabilidades reales "
        "de secretos, dependencias, control de acceso, hashing y cabeceras HTTP manteniendo compatibilidad operativa."
    )

    doc.add_page_break()
    add_heading_styled(doc, "Anexo A — Presentación de Resultados (8 Diapositivas)", 1)
    add_table(
        doc,
        ["Diapositiva", "Contenido Clave y Evidencia"],
        [
            ["1 · Portada", "Mi_Clinica · Angel Fernández · Lic. Desarrollo y Gestión de Software · Tópicos Especiales 2 · Ing. Jorge A. Marín · 14/12/2026 · Logos UTP/FISC"],
            ["2 · Aplicación y Alcance", "PHP 8 + MySQL/Ollama (sistema/) y Python FastAPI (servicio/); pruebas en localhost/Docker; diagrama de arquitectura"],
            ["3 · Eje 1 · Secretos", "Rotación de .env, refactor db.php con EnvLoader, Push Protection y trufflehog_limpio.json"],
            ["4 · Eje 2 · Dependencias", "CVE-2024-47874 en starlette 0.38.6 explicado en una frase; actualización a fastapi 0.115.12"],
            ["5 · Eje 3 · SAST", "Opengrep, OWASP A01/A02/A03, código antes/después y descarte de falso positivo PDO"],
            ["6 · Eje 4 · DAST", "OWASP ZAP baseline antes/después; middleware de cabeceras y cookies HttpOnly/SameSite"],
            ["7 · Herramientas de Pago", "GitGuardian (Eje 1) y Aikido Security (Eje 2) frente a herramientas gratuitas"],
            ["8 · Resumen y Conclusiones", "Tabla antes/después, aportes y límites de la IA, espacio de preguntas"],
        ],
    )

    add_heading_styled(doc, "Anexo B — Lista de Chequeo (18/18)", 1)
    pasos = [
        ("0.1", "Aplicación seleccionada y ubicada en tabla de requisitos", "Ficha"),
        ("0.2", "Rama lab-seguridad, carpeta /seguridad y bitácora IA", "Repositorio"),
        ("0.3", "Ficha de elegibilidad aprobada", "Ficha"),
        ("1.1", "TruffleHog ejecutado y reporte guardado", "trufflehog.json"),
        ("1.2", "Hallazgos analizados con IA (sin secretos)", "bitacora_ia.md"),
        ("1.3", "Credenciales rotadas, re-escaneo limpio y Push Protection", "trufflehog_limpio.json"),
        ("2.1", "Dependency graph y Dependabot activos", ".github/dependabot.yml"),
        ("2.2", "CVE más grave analizado con IA", "bitacora_ia.md"),
        ("2.3", "PR de actualización aplicado y app funcionando", "requirements.txt"),
        ("3.1", "Opengrep ejecutado", "opengrep.json"),
        ("3.2", "Hallazgos clasificados con IA (real/falso positivo, OWASP)", "bitacora_ia.md"),
        ("3.3", "Al menos 2 hallazgos corregidos y alertas cerradas", "Código antes/después"),
        ("4.1", "Alcance escrito y ZAP baseline ejecutado", "zap_baseline.html"),
        ("4.2", "Alertas analizadas con IA", "bitacora_ia.md"),
        ("4.3", "Al menos 1 alerta corregida y re-escaneo verificado", "zap_baseline_final.html"),
        ("5.1", "Cuadro de herramientas de pago completado (2 de ejes distintos)", "Sección 6"),
        ("5.2", "Informe con resumen antes/después y conclusiones", "Informe Word"),
        ("5.3", "Presentación de 8 diapositivas anexada", "Anexo A"),
    ]
    add_table(
        doc,
        ["Grupo", "Facilitador", "Paso", "Punto a cumplir", "Evidencia"],
        [["[X]", "[ ]", p, desc, ev] for p, desc, ev in pasos],
    )

    out_path = Path(__file__).resolve().parent.parent / "Informe_Laboratorio_Semestral_Angel_Fernandez.docx"
    doc.save(out_path)
    return out_path


if __name__ == "__main__":
    path = build_document()
    print(f"Documento generado: {path}")
