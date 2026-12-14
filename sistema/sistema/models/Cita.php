<?php
class Cita
{
    private $conn;
    private $table_name = "cita";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function obtenerAgendaDiariaPersonal($fecha)
    {
        $query = "SELECT c.idCita, p.nombre AS nombrePaciente, p.cedula AS cedulaPaciente, m.nombre AS nombreMedico, c.fecha, c.hora, c.estado_cita, c.descripcion
              FROM " . $this->table_name . " c
              JOIN paciente p ON c.idPaciente = p.idPaciente
              JOIN medico m ON c.idMedico = m.idMedico
              WHERE c.fecha = :fecha AND c.estado_cita = 'pendiente'
              ORDER BY c.hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerAgendaSemanalPersonal($fechaInicio, $fechaFin)
    {
        $query = "SELECT c.idCita, p.nombre AS nombrePaciente, p.cedula AS cedulaPaciente, m.nombre AS nombreMedico, c.fecha, c.hora, c.estado_cita, c.descripcion
              FROM " . $this->table_name . " c
              JOIN paciente p ON c.idPaciente = p.idPaciente
              JOIN medico m ON c.idMedico = m.idMedico
              WHERE c.fecha BETWEEN :fechaInicio AND :fechaFin AND c.estado_cita = 'pendiente'
              ORDER BY c.fecha ASC, c.hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fechaInicio', $fechaInicio);
        $stmt->bindParam(':fechaFin', $fechaFin);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerAgendaMensualPersonal($fechaInicio, $fechaFin)
    {
        $query = "SELECT c.idCita, p.nombre AS nombrePaciente, p.cedula AS cedulaPaciente, m.nombre AS nombreMedico, c.fecha, c.hora, c.estado_cita, c.descripcion
              FROM " . $this->table_name . " c
              JOIN paciente p ON c.idPaciente = p.idPaciente
              JOIN medico m ON c.idMedico = m.idMedico
              WHERE c.fecha BETWEEN :fechaInicio AND :fechaFin AND c.estado_cita = 'pendiente'
              ORDER BY c.fecha ASC, c.hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fechaInicio', $fechaInicio);
        $stmt->bindParam(':fechaFin', $fechaFin);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }




    public function obtenerPorMedicoFecha($idMedico, $fecha)
    {
        $query = "SELECT c.*, p.nombre AS nombrePaciente FROM " . $this->table_name . " c
                  JOIN paciente p ON c.idPaciente = p.idPaciente
                  WHERE c.idMedico = :idMedico AND c.fecha = :fecha AND c.estado_cita = 'pendiente'
                  ORDER BY c.hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorMedicoRangoFechas($idMedico, $fechaInicio, $fechaFin)
    {
        $query = "SELECT c.*, p.nombre AS nombrePaciente FROM " . $this->table_name . " c
                  JOIN paciente p ON c.idPaciente = p.idPaciente
                  WHERE c.idMedico = :idMedico AND c.fecha BETWEEN :fechaInicio AND :fechaFin AND c.estado_cita = 'pendiente'
                  ORDER BY c.fecha ASC, c.hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->bindParam(':fechaInicio', $fechaInicio);
        $stmt->bindParam(':fechaFin', $fechaFin);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerHistorialCitas($idMedico)
    {
        $query = "SELECT c.*, p.nombre AS nombrePaciente FROM " . $this->table_name . " c
                  JOIN paciente p ON c.idPaciente = p.idPaciente
                  WHERE c.idMedico = :idMedico AND c.estado_cita != 'pendiente'
                  ORDER BY c.fecha DESC, c.hora DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorFecha($fecha)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE fecha = :fecha ORDER BY hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorRangoFechas($fechaInicio, $fechaFin)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE fecha BETWEEN :fechaInicio AND :fechaFin ORDER BY fecha ASC, hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fechaInicio', $fechaInicio);
        $stmt->bindParam(':fechaFin', $fechaFin);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarCita($idPaciente, $idMedico, $fecha, $hora, $estado, $descripcion)
    {
        $query = "INSERT INTO " . $this->table_name . " (idPaciente, idMedico, fecha, hora, estado_cita, descripcion) VALUES (:idPaciente, :idMedico, :fecha, :hora, :estado, :descripcion)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->bindParam(':hora', $hora);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':descripcion', $descripcion);
        return $stmt->execute();
    }

    public function crear($idPaciente, $idMedico, $fecha, $hora, $descripcion)
    {
        $estado = 'pendiente';
        return $this->registrarCita($idPaciente, $idMedico, $fecha, $hora, $estado, $descripcion);
    }

    public function obtenerHorasAgendadas($idMedico, $fecha)
    {
        $query = "SELECT hora FROM " . $this->table_name . " WHERE idMedico = :idMedico AND fecha = :fecha";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return $result ?: [];
    }

    public function reprogramarCita($idCita, $nuevaFecha, $nuevaHora)
    {
        $query = "UPDATE " . $this->table_name . " SET fecha = :fecha, hora = :hora WHERE idCita = :idCita";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fecha', $nuevaFecha);
        $stmt->bindParam(':hora', $nuevaHora);
        $stmt->bindParam(':idCita', $idCita, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function actualizarEstado($idCita, $nuevoEstado)
    {
        $query = "UPDATE " . $this->table_name . " SET estado_cita = :estado WHERE idCita = :idCita";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':estado', $nuevoEstado);
        $stmt->bindParam(':idCita', $idCita, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function obtenerHistorialPorPaciente($idPaciente)
    {
        $query = "SELECT c.*, m.nombre AS medico_nombre FROM " . $this->table_name . " c
                  JOIN medico m ON c.idMedico = m.idMedico
                  WHERE c.idPaciente = :idPaciente
                  ORDER BY c.fecha DESC, c.hora DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($idCita)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE idCita = :idCita LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idCita', $idCita, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerProximasPorPaciente($idPaciente)
    {
        $query = "SELECT c.*, m.nombre AS medico_nombre, m.especialidad AS medico_especialidad FROM " . $this->table_name . " c
                  JOIN medico m ON c.idMedico = m.idMedico
                  WHERE c.idPaciente = :idPaciente AND c.fecha >= CURDATE() AND c.estado_cita = 'pendiente'
                  ORDER BY c.fecha ASC, c.hora ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarPorPaciente($idPaciente)
    {
        $query = "SELECT c.*, m.nombre AS medico_nombre, m.especialidad AS medico_especialidad FROM " . $this->table_name . " c
                  JOIN medico m ON c.idMedico = m.idMedico
                  WHERE c.idPaciente = :idPaciente
                  ORDER BY c.fecha DESC, c.hora DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cancelarCita($idCita)
    {
        $query = "UPDATE " . $this->table_name . " SET estado_cita = 'cancelada' WHERE idCita = :idCita";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idCita', $idCita, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
