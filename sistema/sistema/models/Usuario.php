<?php
class Usuario {
    private $conn;
    private $table_name = "Usuario";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login($correo, $contrasena) {
        $query = "SELECT idUsuario, correo, contrasena, rol FROM " . $this->table_name . " WHERE correo = :correo AND contrasena = :contrasena";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':contrasena', $contrasena);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function existeCorreo($correo) {
        $query = "SELECT idUsuario FROM " . $this->table_name . " WHERE correo = :correo";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $correo);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function registrar($correo, $contrasena, $rol) {
        try {
            $this->conn->beginTransaction();

            $query = "INSERT INTO " . $this->table_name . " (correo, contrasena, rol) VALUES (:correo, :contrasena, :rol)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':correo', $correo);
            $stmt->bindParam(':contrasena', $contrasena);
            $stmt->bindParam(':rol', $rol);

            $stmt->execute();

            $lastId = $this->conn->lastInsertId();

            $this->conn->commit();
            return $lastId;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    public function actualizarDatosUsuario($idUsuario, $correo, $contrasena, $rol, $fecha_nacimiento = null, $sexo = null) {
        $query = "UPDATE " . $this->table_name . " SET correo = :correo, contrasena = :contrasena, rol = :rol, fecha_nacimiento = :fecha_nacimiento, sexo = :sexo WHERE idUsuario = :idUsuario";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':contrasena', $contrasena);
        $stmt->bindParam(':rol', $rol);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
