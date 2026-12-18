<?php
class Usuario {
    private $conn;
    private $table_name = "Usuario";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login($correo, $contrasena) {
        $query = "SELECT idUsuario, correo, contrasena, rol FROM " . $this->table_name . " WHERE correo = :correo LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $correo);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        $storedHash = (string)$user['contrasena'];
        if (password_verify((string)$contrasena, $storedHash)) {
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                $this->actualizarHashContrasena((int)$user['idUsuario'], password_hash((string)$contrasena, PASSWORD_DEFAULT));
            }
            unset($user['contrasena']);
            return $user;
        }

        // Compatibilidad temporal para cuentas legacy sin hash; migra a password_hash al autenticar.
        $info = password_get_info($storedHash);
        if (($info['algo'] === null || $info['algo'] === 0) && hash_equals($storedHash, (string)$contrasena)) {
            $this->actualizarHashContrasena((int)$user['idUsuario'], password_hash((string)$contrasena, PASSWORD_DEFAULT));
            unset($user['contrasena']);
            return $user;
        }

        return false;
    }

    private function actualizarHashContrasena(int $idUsuario, string $nuevoHash): void {
        $stmt = $this->conn->prepare("UPDATE " . $this->table_name . " SET contrasena = :contrasena WHERE idUsuario = :idUsuario");
        $stmt->bindParam(':contrasena', $nuevoHash);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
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

            $passwordHash = password_hash((string)$contrasena, PASSWORD_DEFAULT);
            $query = "INSERT INTO " . $this->table_name . " (correo, contrasena, rol) VALUES (:correo, :contrasena, :rol)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':correo', $correo);
            $stmt->bindParam(':contrasena', $passwordHash);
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
        $passwordHash = password_hash((string)$contrasena, PASSWORD_DEFAULT);
        $query = "UPDATE " . $this->table_name . " SET correo = :correo, contrasena = :contrasena, rol = :rol, fecha_nacimiento = :fecha_nacimiento, sexo = :sexo WHERE idUsuario = :idUsuario";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':contrasena', $passwordHash);
        $stmt->bindParam(':rol', $rol);
        $stmt->bindParam(':fecha_nacimiento', $fecha_nacimiento);
        $stmt->bindParam(':sexo', $sexo);
        $stmt->bindParam(':idUsuario', $idUsuario, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>
