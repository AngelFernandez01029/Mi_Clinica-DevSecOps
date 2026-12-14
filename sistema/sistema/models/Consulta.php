<?php
class Consulta {
    private $conn;
    private $table_name = "consulta";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Obtener consultas por idPaciente
    public function obtenerPorPaciente($idPaciente) {
        $query = "SELECT idConsulta, fecha, motivo, idCita, idMedico, diagnostico, tratamiento, observaciones, presion, temperatura, peso, altura FROM " . $this->table_name . " WHERE idPaciente = :idPaciente ORDER BY fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Crear nueva consulta
    public function crear($idPaciente, $fecha, $motivo, $idCita = null, $idMedico = null, $diagnostico = null, $tratamiento = null, $observaciones = null, $presion = null, $temperatura = null, $peso = null, $altura = null) {
        $query = "INSERT INTO " . $this->table_name . " (idPaciente, fecha, motivo, idCita, idMedico, diagnostico, tratamiento, observaciones, presion, temperatura, peso, altura) VALUES (:idPaciente, :fecha, :motivo, :idCita, :idMedico, :diagnostico, :tratamiento, :observaciones, :presion, :temperatura, :peso, :altura)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->bindParam(':motivo', $motivo);
        $stmt->bindParam(':idCita', $idCita);
        $stmt->bindParam(':idMedico', $idMedico);
        $stmt->bindParam(':diagnostico', $diagnostico);
        $stmt->bindParam(':tratamiento', $tratamiento);
        $stmt->bindParam(':observaciones', $observaciones);
        $stmt->bindParam(':presion', $presion);
        $stmt->bindParam(':temperatura', $temperatura);
        $stmt->bindParam(':peso', $peso);
        $stmt->bindParam(':altura', $altura);
        return $stmt->execute();
    }

    // Marcar consulta como atendida
    public function marcarAtendida($idConsulta) {
        $query = "UPDATE " . $this->table_name . " SET estado = 'atendida' WHERE idConsulta = :idConsulta";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idConsulta', $idConsulta, PDO::PARAM_INT);
        return $stmt->execute();
    }

    // Obtener consultas por medico con filtros opcionales
    public function obtenerPorMedico($idMedico, $fecha = null, $idPaciente = null) {
        $query = "SELECT c.idConsulta, c.fecha, c.motivo, c.idPaciente, c.idCita, c.idMedico, c.diagnostico, c.tratamiento, c.observaciones, c.presion, c.temperatura, c.peso, c.altura, p.nombre AS nombrePaciente 
                  FROM " . $this->table_name . " c 
                  JOIN paciente p ON c.idPaciente = p.idPaciente 
                  WHERE c.idMedico = :idMedico";
        if ($fecha) {
            $query .= " AND DATE(c.fecha) = :fecha";
        }
        if ($idPaciente) {
            $query .= " AND c.idPaciente = :idPaciente";
        }
        $query .= " ORDER BY c.fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        if ($fecha) {
            $stmt->bindParam(':fecha', $fecha);
        }
        if ($idPaciente) {
            $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarConsulta($data) {
        $query = "INSERT INTO consulta (
                    fecha, motivo, idPaciente, idCita, idMedico, 
                    diagnostico, tratamiento, observaciones, 
                    presion, temperatura, peso, altura
                  ) VALUES (
                    :fecha, :motivo, :idPaciente, :idCita, :idMedico, 
                    :diagnostico, :tratamiento, :observaciones, 
                    :presion, :temperatura, :peso, :altura
                  )";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fecha', $data['fecha']);
        $stmt->bindParam(':motivo', $data['motivo']);
        $stmt->bindParam(':idPaciente', $data['idPaciente'], PDO::PARAM_INT);
        $stmt->bindParam(':idCita', $data['idCita'], PDO::PARAM_INT);
        $stmt->bindParam(':idMedico', $data['idMedico'], PDO::PARAM_INT);
        $stmt->bindParam(':diagnostico', $data['diagnostico']);
        $stmt->bindParam(':tratamiento', $data['tratamiento']);
        $stmt->bindParam(':observaciones', $data['observaciones']);
        $stmt->bindParam(':presion', $data['presion']);
        $stmt->bindParam(':temperatura', $data['temperatura']);
        $stmt->bindParam(':peso', $data['peso']);
        $stmt->bindParam(':altura', $data['altura']);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function obtenerPorId($idConsulta) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE idConsulta = :idConsulta LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idConsulta', $idConsulta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorMedicoYCedula($idMedico, $cedula) {
        $query = "SELECT c.*, p.nombre AS nombrePaciente, p.cedula, r.idReceta, r.fecha AS fechaReceta, r.observaciones,
                         dr.nombreMedicamento, dr.dosis, dr.frecuencia, dr.duracion, dr.indicaciones
                  FROM consulta c
                  JOIN paciente p ON c.idPaciente = p.idPaciente
                  LEFT JOIN receta r ON c.idConsulta = r.idConsulta
                  LEFT JOIN detallereceta dr ON r.idReceta = dr.idReceta
                  WHERE c.idMedico = :idMedico AND p.cedula = :cedula
                  ORDER BY c.fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->bindParam(':cedula', $cedula);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorMedicoConCedula($idMedico, $fecha = null, $idPaciente = null) {
        $query = "SELECT c.idConsulta, c.fecha, c.motivo, c.idPaciente, c.idCita, c.idMedico, c.diagnostico, c.tratamiento, c.observaciones, c.presion, c.temperatura, c.peso, c.altura, p.nombre AS nombrePaciente, p.cedula
                  FROM " . $this->table_name . " c
                  JOIN paciente p ON c.idPaciente = p.idPaciente
                  WHERE c.idMedico = :idMedico";
        if ($fecha) {
            $query .= " AND DATE(c.fecha) = :fecha";
        }
        if ($idPaciente) {
            $query .= " AND c.idPaciente = :idPaciente";
        }
        $query .= " ORDER BY c.fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        if ($fecha) {
            $stmt->bindParam(':fecha', $fecha);
        }
        if ($idPaciente) {
            $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
