<?php
class Documento {
    private $conn;
    private $table_name = "Documento";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerPorPaciente($idPaciente) {
        $query = "SELECT idDocumento, nombre, fecha, idPaciente, idMedico FROM " . $this->table_name . " WHERE idPaciente = :idPaciente ORDER BY fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener documentos por medico
    public function obtenerPorMedico($idMedico) {
        $query = "SELECT idDocumento, nombre, fecha, idPaciente, idMedico FROM " . $this->table_name . " WHERE idMedico = :idMedico ORDER BY fecha DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
