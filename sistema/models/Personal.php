<?php
class Personal {
    private $conn;
    private $table_name = "personal";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerPoridUser($idUsuario) {
        $query = "SELECT idPersonal FROM " . $this->table_name . " WHERE idUsuario = :idUsuario LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row['idPersonal'];
        } else {
            return null;
        }
    }

    public function obtenerPorId($id) {
        $query = "SELECT idPersonal, nombre, fecha_nacimiento, sexo, telefono FROM " . $this->table_name . " WHERE idPersonal = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function registrarPersonal($nombre, $fecha_nacimiento, $sexo, $telefono) {
        $query = "INSERT INTO " . $this->table_name . " (nombre, fecha_nacimiento, sexo, telefono) VALUES (:nombre, :fecha_nacimiento, :sexo, :telefono)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':telefono', $telefono);
        return $stmt->execute();
    }

    public function actualizarDatosPersonal($idPersonal, $nombre, $fecha_nacimiento, $sexo, $telefono) {
        $query = "UPDATE " . $this->table_name . " SET nombre = :nombre, fecha_nacimiento = :fecha_nacimiento, sexo = :sexo, telefono = :telefono WHERE idPersonal = :idPersonal";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':idPersonal', $idPersonal, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
