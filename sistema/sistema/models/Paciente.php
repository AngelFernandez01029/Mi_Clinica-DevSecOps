<?php
class Paciente {
    private $conn;
    private $table_name = "paciente";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerPorCedula($cedula) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE cedula = :cedula LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':cedula', $cedula);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function registrarPacienteNuevo($nombre, $fecha_nacimiento, $sexo, $cedula, $telefono, $metodoRegistro) {
        $query = "INSERT INTO " . $this->table_name . " (nombre, fecha_nacimiento, sexo, cedula, telefono, metodoRegistro) VALUES (:nombre, :fecha_nacimiento, :sexo, :cedula, :telefono, :metodoRegistro)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':cedula', $cedula);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':metodoRegistro', $metodoRegistro);
        return $stmt->execute();
    }

    public function actualizarTelefono($idPaciente, $telefono) {
        $query = "UPDATE " . $this->table_name . " SET telefono = :telefono WHERE idPaciente = :idPaciente";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        return $stmt->execute();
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

    public function obtenerIdPaciente($idUsuario) {
        $query = "SELECT idPaciente FROM " . $this->table_name . " WHERE idUsuario = :idUsuario LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['idPaciente'] : null;
    }

    public function obtenerPorId($idPaciente) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE idPaciente = :idPaciente LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idPaciente', $idPaciente, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function registrarPaciente($idUsuario, $nombre, $cedula, $telefono, $fecha_nacimiento, $sexo, $metodoRegistro, $idPersonal = null) {
        $query = "INSERT INTO " . $this->table_name . " (idUsuario, nombre, cedula, telefono, fecha_nacimiento, sexo, metodoRegistro, idPersonal) VALUES (:idUsuario, :nombre, :cedula, :telefono, :fecha_nacimiento, :sexo, :metodoRegistro, :idPersonal)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':cedula', $cedula);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':metodoRegistro', $metodoRegistro);
        $stmt->bindParam(':idPersonal', $idPersonal);
        return $stmt->execute();
    }

    public function obtenerIdPorCedula($cedula) {
        $paciente = $this->obtenerPorCedula($cedula);
        return $paciente ? $paciente['idPaciente'] : null;
    }
}
?>
