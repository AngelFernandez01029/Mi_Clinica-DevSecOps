<?php
// sistema/controls/agent/ClinicAgentRepository.php

/**
 * Repositorio PDO para consultas de solo lectura del asistente de Mi Clínica.
 */
class ClinicAgentRepository
{
    private ?PDO $conn;
    private ?string $lastError = null;

    public function __construct(?PDO $conn = null)
    {
        $this->conn = $conn;
    }

    public static function isValidCedula(string $cedula): bool
    {
        return (bool)preg_match('/^\d{1,2}-\d{1,5}-\d{1,6}$/', trim($cedula));
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    private function getConnection(): ?PDO
    {
        if ($this->conn instanceof PDO) {
            return $this->conn;
        }

        $dbConfigPath = __DIR__ . '/../../config/db.php';
        if (!is_file($dbConfigPath)) {
            $this->lastError = 'Archivo de configuración de base de datos no encontrado.';
            return null;
        }

        require_once $dbConfigPath;
        if (!class_exists('Database')) {
            $this->lastError = 'Clase Database no disponible.';
            return null;
        }

        // Captura posibles salidas de error de db.php para no corromper respuestas JSON.
        ob_start();
        $database = new Database();
        $conn = $database->getConnection();
        $buffered = ob_get_clean();

        if (!($conn instanceof PDO)) {
            $this->lastError = trim((string)$buffered) ?: 'No se pudo establecer conexión PDO.';
            error_log('ClinicAgentRepository connection error: ' . $this->lastError);
            return null;
        }

        $this->conn = $conn;
        return $this->conn;
    }

    public function consultarEspecialidades(): array
    {
        $conn = $this->getConnection();
        if (!$conn) {
            return [];
        }

        try {
            $sql = "SELECT DISTINCT especialidad
                    FROM medico
                    WHERE especialidad IS NOT NULL AND especialidad <> ''
                    ORDER BY especialidad ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('ClinicAgentRepository consultarEspecialidades error: ' . $e->getMessage());
            return [];
        }
    }

    public function consultarHorariosMedicos(string $especialidad = ''): array
    {
        $conn = $this->getConnection();
        if (!$conn) {
            return [];
        }

        try {
            $sql = "SELECT m.nombre AS medico, m.especialidad, h.diaSemana, h.horaInicio, h.horaFin
                    FROM Horario h
                    JOIN medico m ON h.idMedico = m.idMedico
                    WHERE h.activo = 1";
            $params = [];

            if ($especialidad !== '') {
                $sql .= " AND LOWER(m.especialidad) LIKE LOWER(:especialidad)";
                $params[':especialidad'] = '%' . $especialidad . '%';
            }

            $sql .= " ORDER BY m.nombre ASC, FIELD(h.diaSemana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), h.horaInicio ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('ClinicAgentRepository consultarHorariosMedicos error: ' . $e->getMessage());
            return [];
        }
    }

    public function consultarCitasPorCedula(string $cedula): array
    {
        if (!self::isValidCedula($cedula)) {
            return [];
        }

        $conn = $this->getConnection();
        if (!$conn) {
            return [];
        }

        try {
            $sql = "SELECT c.idCita, c.fecha, c.hora, c.estado_cita, c.descripcion, m.nombre AS medico, m.especialidad
                    FROM cita c
                    JOIN paciente p ON c.idPaciente = p.idPaciente
                    JOIN medico m ON c.idMedico = m.idMedico
                    WHERE p.cedula = :cedula
                    ORDER BY c.fecha DESC, c.hora DESC
                    LIMIT 10";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':cedula' => $cedula]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('ClinicAgentRepository consultarCitasPorCedula error: ' . $e->getMessage());
            return [];
        }
    }

    public function obtenerCedulaPorIdUsuario(int $idUsuario): ?string
    {
        $conn = $this->getConnection();
        if (!$conn) {
            return null;
        }

        try {
            $stmt = $conn->prepare('SELECT cedula FROM paciente WHERE idUsuario = :idUsuario LIMIT 1');
            $stmt->execute([':idUsuario' => $idUsuario]);
            $cedula = $stmt->fetchColumn();
            return is_string($cedula) && trim($cedula) !== '' ? trim($cedula) : null;
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('ClinicAgentRepository obtenerCedulaPorIdUsuario error: ' . $e->getMessage());
            return null;
        }
    }
}
