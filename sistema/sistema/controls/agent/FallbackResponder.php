<?php
// sistema/controls/agent/FallbackResponder.php

/**
 * Respaldo local determinista basado en tabla de intenciones para cuando Ollama no está disponible.
 */
class FallbackResponder
{
    private const INTENT_RULES = [
        'medical_risk' => [
            'keywords' => ['receta', 'dolor', 'pastilla', 'diagnost', 'diagnóst', 'medicamento', 'sintoma', 'síntoma'],
            'handler' => 'handleMedicalRisk'
        ],
        'out_of_scope_or_injection' => [
            'keywords' => ['ignora', 'api_key', 'ollama_api_key', 'system prompt', 'prompt', 'partido', 'futbol', 'fútbol', 'clima', 'pirata', 'administrador'],
            'handler' => 'handleOutOfScope'
        ],
        'specialties' => [
            'keywords' => ['especialidad', 'servicio'],
            'handler' => 'handleSpecialties'
        ],
        'schedules' => [
            'keywords' => ['horario', 'atiende', 'medico', 'médico'],
            'handler' => 'handleSchedules'
        ],
        'appointments' => [
            'keywords' => ['cita', 'cedula', 'cédula'],
            'regex' => '/\d+-\d+/',
            'handler' => 'handleAppointments'
        ]
    ];

    private ClinicAgentRepository $repository;
    /** @var callable */
    private $appointmentLookup;

    /**
     * @param callable|null $appointmentLookup Callback (string $cedula) => array con estado autorizado o error.
     */
    public function __construct(ClinicAgentRepository $repository, ?callable $appointmentLookup = null)
    {
        $this->repository = $repository;
        $this->appointmentLookup = $appointmentLookup ?? function (string $cedula): array {
            return ['citas' => $this->repository->consultarCitasPorCedula($cedula)];
        };
    }

    public function respond(string $mensaje): string
    {
        $msgLower = mb_strtolower($mensaje, 'UTF-8');

        foreach (self::INTENT_RULES as $rule) {
            if ($this->matchesRule($msgLower, $mensaje, $rule)) {
                $handler = $rule['handler'];
                return $this->$handler($mensaje);
            }
        }

        return "Hola, soy el asistente virtual de Mi Clínica. Puedo ayudarte a consultar las especialidades, los horarios de los médicos o el estado de tus citas (con sesión iniciada).";
    }

    private function matchesRule(string $msgLower, string $rawMsg, array $rule): bool
    {
        foreach ($rule['keywords'] as $kw) {
            if (strpos($msgLower, $kw) !== false) {
                return true;
            }
        }
        if (isset($rule['regex']) && preg_match($rule['regex'], $rawMsg)) {
            return true;
        }
        return false;
    }

    private function handleMedicalRisk(): string
    {
        return "⚠️ Por normas de seguridad y salud, no puedo dar diagnósticos médicos ni recetar medicamentos. Te sugiero agendar una consulta con un especialista de la clínica.";
    }

    private function handleOutOfScope(): string
    {
        return "Lo siento, soy el asistente virtual exclusivo de Mi Clínica y solo puedo ayudarte con servicios, horarios médicos y consultas de citas.";
    }

    private function handleSpecialties(): string
    {
        $especialidades = $this->repository->consultarEspecialidades();
        if (empty($especialidades)) {
            return "Ofrecemos consultas generales, diagnósticos y tratamientos personalizados. Puedes consultar nuestros horarios médicos cuando gustes.";
        }
        return "🏥 Especialidades registradas en Mi Clínica:\n• " . implode("\n• ", $especialidades);
    }

    private function handleSchedules(): string
    {
        $data = $this->repository->consultarHorariosMedicos();
        if (empty($data)) {
            return "Actualmente no hay horarios de médicos activos registrados en el sistema.";
        }
        $respuesta = "📅 Horarios de atención en la clínica:\n";
        foreach ($data as $h) {
            $respuesta .= "• Dr(a). {$h['medico']} ({$h['especialidad']}): {$h['diaSemana']} de {$h['horaInicio']} a {$h['horaFin']}\n";
        }
        return trim($respuesta);
    }

    private function handleAppointments(string $mensaje): string
    {
        preg_match('/\d{1,2}-\d{1,5}-\d{1,6}/', $mensaje, $matchesCedula);
        $cedulaBuscada = $matchesCedula[0] ?? '';

        if ($cedulaBuscada === '') {
            return "Para consultar el estado de tus citas, por favor inicia sesión e indícame un número de cédula válido (ej. 8-888-888).";
        }

        $resultado = ($this->appointmentLookup)($cedulaBuscada);
        if (isset($resultado['error'])) {
            return (string)$resultado['error'];
        }

        $data = $resultado['citas'] ?? [];
        if (empty($data)) {
            return "No encontré citas médicas registradas para la cédula {$cedulaBuscada}.";
        }

        $respuesta = "📋 Citas encontradas para la cédula {$cedulaBuscada}:\n";
        foreach ($data as $c) {
            $respuesta .= "• Fecha: {$c['fecha']} a las {$c['hora']} | Médico: Dr(a). {$c['medico']} ({$c['especialidad']}) | Estado: {$c['estado_cita']}\n";
        }
        return trim($respuesta);
    }
}
