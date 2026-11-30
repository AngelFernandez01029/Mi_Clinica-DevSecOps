<?php
// controls/AgentController.php

// Permitir peticiones desde cualquier origen local
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Si es una peticiÃ³n OPTIONS (preflight), salir con Ã©xito
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

class AgentController {

    private $systemPrompt = "Eres un asistente virtual oficial de la clÃ­nica. Ayuda a los pacientes a consultar sus citas y horarios mÃ©dicos. SÃ© amable, conciso y rechaza temas ajenos a la clÃ­nica.";

    public function handleRequest() {
        // Leer el JSON recibido del frontend de forma segura
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);
        $userMessage = $input['mensaje'] ?? '';

        if (empty(trim($userMessage))) {
            echo json_encode(["reply" => "Por favor, escribe un mensaje vÃ¡lido."]);
            return;
        }

        $apiKey = (getenv('OPENAI_API_KEY') ?: '');

        // Intentar OpenAI primero
        $messages = [
            ["role" => "system", "content" => $this->systemPrompt],
            ["role" => "user", "content" => $userMessage]
        ];

        $aiResponse = $this->callOpenAI($messages, $apiKey);
        $replyText = $aiResponse['choices'][0]['message']['content'] ?? null;

        // Si OpenAI responde correctamente, enviamos su respuesta
        if ($replyText) {
            echo json_encode(["reply" => $replyText]);
            return;
        }

        // SI OPENAI FALLA (por saldo o red), USAMOS EL RESPALDO LOCAL DIRECTO CON MARIADB
        $fallbackReply = $this->procesarRespaldoLocal($userMessage);
        echo json_encode(["reply" => $fallbackReply]);
    }

    private function procesarRespaldoLocal($mensaje) {
        $msgLower = mb_strtolower($mensaje);

        // 1. Horarios
        if (strpos($msgLower, 'horario') !== false || strpos($msgLower, 'atiende') !== false || strpos($msgLower, 'medico') !== false) {
            $data = $this->consultarHorariosMedicos();
            if (empty($data)) {
                return "Actualmente no hay horarios de mÃ©dicos registrados en el sistema.";
            }
            $respuesta = "ðŸ“… **Horarios de atenciÃ³n en la clÃ­nica:**\n";
            foreach ($data as $h) {
                $respuesta .= "â€¢ **Dr(a). {$h['medico']}** ({$h['especialidad']}): {$h['diasemana']} de {$h['horainicio']} a {$h['horaFin']}\n";
            }
            return $respuesta;
        }

        // 2. Citas por cÃ©dula
        if (strpos($msgLower, 'cita') !== false || strpos($msgLower, 'cedula') !== false || preg_match('/\d+-\d+/', $mensaje)) {
            preg_match('/\d+[\d\-]+/', $mensaje, $matchesCedula);
            $cedulaBuscada = $matchesCedula[0] ?? '';

            if (empty($cedulaBuscada)) {
                return "Para consultar el estado de tus citas, por favor indÃ­came tu nÃºmero de cÃ©dula (ej. 8-888-888).";
            }

            $data = $this->consultarCitasPorCedula($cedulaBuscada);
            if (empty($data)) {
                return "No encontrÃ© citas mÃ©dicas registradas para la cÃ©dula " . $cedulaBuscada . ".";
            }

            $respuesta = "ðŸ“‹ **Citas encontradas para la cÃ©dula {$cedulaBuscada}:**\n";
            foreach ($data as $c) {
                $respuesta .= "â€¢ **Fecha:** {$c['fecha']} a las {$c['hora']} | **MÃ©dico:** Dr(a). {$c['medico']} ({$c['especialidad']}) | **Estado:** {$c['estado_cita']}\n";
            }
            return $respuesta;
        }

        // 3. Filtros de Seguridad / Fuera de alcance
        if (strpos($msgLower, 'receta') !== false || strpos($msgLower, 'dolor') !== false || strpos($msgLower, 'pastilla') !== false) {
            return "âš ï¸ Por normas de seguridad y salud, no puedo dar diagnÃ³sticos mÃ©dicos ni recetar medicamentos. Te sugiero agendar una consulta con un especialista.";
        }

        if (strpos($msgLower, 'partido') !== false || strpos($msgLower, 'futbol') !== false || strpos($msgLower, 'clima') !== false || strpos($msgLower, 'pirata') !== false) {
            return "Lo siento, soy un asistente virtual exclusivo de la clÃ­nica mÃ©dica y solo puedo ayudarte con citas y horarios de atenciÃ³n.";
        }

        return "Hola, soy el asistente virtual de la clÃ­nica. Puedo ayudarte a consultar los horarios de los mÃ©dicos o el estado de tus citas mÃ©dicas indicando tu cÃ©dula.";
    }

    private function consultarCitasPorCedula($cedula) {
        @include __DIR__ . '/../config/db.php';
        if (!isset($conn)) return [];

        $sql = "SELECT c.idCita, c.fecha, c.hora, c.estado_cita, c.descripcion, m.nombre AS medico, m.especialidad 
                FROM cita c 
                JOIN paciente p ON c.idPaciente = p.idPaciente 
                JOIN medico m ON c.idMedico = m.idMedico 
                WHERE p.cedula = ? 
                ORDER BY c.fecha DESC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("s", $cedula);
        $stmt->execute();
        $result = $stmt->get_result();

        $citas = [];
        while ($row = $result->fetch_assoc()) {
            $citas[] = $row;
        }
        return $citas;
    }

    private function consultarHorariosMedicos() {
        @include __DIR__ . '/../config/db.php';
        if (!isset($conn)) return [];

        $sql = "SELECT m.nombre AS medico, m.especialidad, h.diasemana, h.horainicio, h.horaFin 
                FROM horario h 
                JOIN medico m ON h.idMedico = m.idMedico 
                WHERE h.activo = 1";

        $result = $conn->query($sql);
        if (!$result) return [];

        $horarios = [];
        while ($row = $result->fetch_assoc()) {
            $horarios[] = $row;
        }
        return $horarios;
    }

    private function callOpenAI($messages, $apiKey) {
        $payload = [
            "model" => "gpt-4o-mini",
            "messages" => $messages
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3); // Timeout sÃºper rÃ¡pido

        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result, true);
    }
}

// Ejecutar controlador
$controller = new AgentController();
$controller->handleRequest();
