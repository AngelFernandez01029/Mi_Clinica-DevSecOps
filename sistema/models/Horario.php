<?php
class Horario {
    private $conn;
    private $table_name = "Horario";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear nuevo horario (activo por defecto)
    public function crear($idMedico, $diaSemana, $horaInicio, $horaFin, $activo = true) {
        $query = "INSERT INTO " . $this->table_name . " 
                (idMedico, diaSemana, horaInicio, horaFin, activo)
                VALUES (:idMedico, :diaSemana, :horaInicio, :horaFin, :activo)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":idMedico", $idMedico);
        $stmt->bindParam(":diaSemana", $diaSemana);
        $stmt->bindParam(":horaInicio", $horaInicio);
        $stmt->bindParam(":horaFin", $horaFin);
        $stmt->bindParam(":activo", $activo, PDO::PARAM_BOOL);
        
        return $stmt->execute();
    }

    // Listar todos los horarios de un médico
    public function obtenerPorMedico($idMedico, $soloActivos = false) {
        $query = "SELECT * FROM " . $this->table_name . " 
                WHERE idMedico = :idMedico";
        
        if ($soloActivos) {
            $query .= " AND activo = TRUE";
        }
        
        $query .= " ORDER BY FIELD(diaSemana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), horaInicio";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":idMedico", $idMedico);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cambiar estado de un horario
    public function actualizarEstado($idHorario, bool $activo) {
        $query = "UPDATE " . $this->table_name . " 
                SET activo = :activo 
                WHERE idHorario = :idHorario";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":activo", $activo, PDO::PARAM_BOOL);
        $stmt->bindParam(":idHorario", $idHorario);
        
        return $stmt->execute();
    }

    // Verificar disponibilidad para una cita
    public function verificarDisponibilidad($idMedico, $diaSemana, $hora) {
        $query = "SELECT idHorario FROM " . $this->table_name . " 
                WHERE idMedico = :idMedico 
                AND diaSemana = :diaSemana 
                AND :hora BETWEEN horaInicio AND horaFin
                AND activo = TRUE";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":idMedico", $idMedico);
        $stmt->bindParam(":diaSemana", $diaSemana);
        $stmt->bindParam(":hora", $hora);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    // Obtener horas disponibles para un día específico
    public function getHorasDisponibles($idMedico, $diaSemana) {
        $query = "SELECT horaInicio, horaFin FROM " . $this->table_name . " 
                WHERE idMedico = :idMedico 
                AND diaSemana = :diaSemana
                AND activo = TRUE";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":idMedico", $idMedico);
        $stmt->bindParam(":diaSemana", $diaSemana);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener todos los horarios con información del médico
    public function obtenerTodosHorariosConMedicos() {
        $query = "SELECT h.*, m.nombre AS nombreMedico, m.especialidad 
                  FROM " . $this->table_name . " h
                  JOIN medico m ON h.idMedico = m.idMedico
                  ORDER BY m.nombre, FIELD(h.diaSemana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), h.horaInicio";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
