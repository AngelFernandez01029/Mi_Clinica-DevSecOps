<?php
class Receta {
    private $conn;
    private $table_name = "Receta";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerUltimasPorPaciente($idPaciente, $limit = 5) {
        $limit = (int)$limit;
        $query = "SELECT r.*, p.nombre as nombrePaciente FROM " . $this->table_name . " r
                  JOIN paciente p ON r.idPaciente = p.idPaciente
                  WHERE r.idPaciente = :idPaciente
                  ORDER BY r.fecha DESC LIMIT $limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorMedico($idMedico) {
        $query = "SELECT r.*, p.nombre as nombrePaciente FROM " . $this->table_name . " r
                  JOIN consulta c ON r.idConsulta = c.idConsulta
                  JOIN paciente p ON r.idPaciente = p.idPaciente
                  WHERE c.idMedico = :idMedico
                  ORDER BY r.fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorMedicoFecha($idMedico, $fecha) {
        $query = "SELECT r.*, p.nombre as nombrePaciente FROM " . $this->table_name . " r
                  JOIN consulta c ON r.idConsulta = c.idConsulta
                  JOIN paciente p ON r.idPaciente = p.idPaciente
                  WHERE c.idMedico = :idMedico AND DATE(r.fecha) = :fecha
                  ORDER BY r.fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerDetalles($idReceta) {
        $query = "SELECT nombreMedicamento, dosis, frecuencia, duracion, indicaciones FROM DetalleReceta WHERE idReceta = :idReceta";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idReceta', $idReceta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Crear nueva receta vinculada a una consulta
   public function crearReceta($recetaData) {
    $query = "INSERT INTO receta (
        idConsulta,
        fecha,
        idPaciente,
        idMedico,
        observaciones
    ) VALUES (
        :idConsulta,
        :fecha,
        :idPaciente,
        :idMedico,
        :observaciones
    )";

    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':idConsulta', $recetaData['idConsulta'], PDO::PARAM_INT);
    $stmt->bindParam(':fecha', $recetaData['fecha']);
    $stmt->bindParam(':idPaciente', $recetaData['idPaciente'], PDO::PARAM_INT);
    $stmt->bindParam(':idMedico', $recetaData['idMedico'], PDO::PARAM_INT);
    $stmt->bindParam(':observaciones', $recetaData['observaciones']);

    if ($stmt->execute()) {
        return $this->conn->lastInsertId();
    }

    return false;
}


    // Agregar detalle a la receta
    public function agregarDetalleReceta($idReceta, $nombre, $dosis, $frecuencia, $duracion, $indicaciones = null) {
        $query = "INSERT INTO DetalleReceta (idReceta, nombreMedicamento, dosis, frecuencia, duracion, indicaciones) VALUES (:idReceta, :nombre, :dosis, :frecuencia, :duracion, :indicaciones)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idReceta', $idReceta, PDO::PARAM_INT);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':dosis', $dosis);
        $stmt->bindParam(':frecuencia', $frecuencia);
        $stmt->bindParam(':duracion', $duracion);
        $stmt->bindParam(':indicaciones', $indicaciones);
        return $stmt->execute();
    }
}
