<?php
// sistema/controls/agent/OllamaClient.php

/**
 * Cliente HTTP cURL para comunicarse con la API compatible /v1/chat/completions de Ollama.
 */
class OllamaClient
{
    private string $baseUrl;
    private string $apiKey;
    private string $model;
    private int $timeout;

    public function __construct(string $baseUrl, string $model, string $apiKey = '', int $timeout = 30)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->model = $model;
        $this->apiKey = $apiKey;
        $this->timeout = max(5, $timeout);
    }

    public function getEndpoint(): string
    {
        return $this->baseUrl . '/chat/completions';
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function buildPayload(array $messages, array $tools = []): array
    {
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.2,
            'max_tokens' => 350
        ];

        if (!empty($tools)) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        return $payload;
    }

    public function chat(array $messages, array $tools = []): ?array
    {
        if (!function_exists('curl_init')) {
            error_log('OllamaClient: extensión cURL no disponible.');
            return null;
        }

        $payloadJson = json_encode($this->buildPayload($messages, $tools), JSON_UNESCAPED_UNICODE);
        if ($payloadJson === false) {
            error_log('OllamaClient json_encode error: ' . json_last_error_msg());
            return null;
        }

        $headers = ['Content-Type: application/json'];
        if ($this->apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->apiKey;
        }

        $ch = curl_init($this->getEndpoint());
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);

        $result = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $connectTime = (float)curl_getinfo($ch, CURLINFO_CONNECT_TIME);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($result === false || $curlErr !== '') {
            error_log("OllamaClient cURL error (connect={$connectTime}s): " . $curlErr);
            return null;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            error_log("OllamaClient HTTP {$httpCode}: " . substr((string)$result, 0, 300));
            return null;
        }

        $decoded = json_decode((string)$result, true);
        return is_array($decoded) ? $decoded : null;
    }
}
