<?php
class Medico {
    private $conn;
    private $table_name = "medico";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerTodos() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorIdUser($idUsuario) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE idUsuario = :idUsuario LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerEspecialidades() {
        $query = "SELECT DISTINCT especialidad FROM " . $this->table_name . " WHERE especialidad IS NOT NULL AND especialidad <> '' ORDER BY especialidad ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function obtenerPorEspecialidad($especialidad) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE especialidad = :especialidad ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':especialidad', $especialidad);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($idMedico) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE idMedico = :idMedico LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idMedico', $idMedico, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function registrarMedico($idUsuario, $nombre, $fecha_nacimiento, $sexo, $telefono, $especialidad) {
        $query = "INSERT INTO " . $this->table_name . " (idUsuario, nombre, fecha_nacimiento, sexo, telefono, especialidad) VALUES (:idUsuario, :nombre, :fecha_nacimiento, :sexo, :telefono, :especialidad)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':especialidad', $especialidad);
        return $stmt->execute();
    }
}
?>
