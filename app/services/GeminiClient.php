<?php

declare(strict_types=1);

namespace Store\Services;

use Store\Config\Environment;
use Store\Helpers\HttpError;

final class GeminiClient
{
    private Environment $environment;

    public function __construct(Environment $environment)
    {
        $this->environment = $environment;
    }

    public function isConfigured(): bool
    {
        return trim($this->environment->get('GEMINI_API_KEY')) !== '' && function_exists('curl_init');
    }

    public function chat(string $systemInstruction, array $turns, bool $jsonMode = true): array|string
    {
        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $turns,
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 1024,
            ],
        ];
        if ($jsonMode) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
            $payload['generationConfig']['responseSchema'] = [
                'type' => 'OBJECT',
                'properties' => [
                    'reply' => ['type' => 'STRING'],
                    'product_slugs' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING'], 'maxItems' => 4],
                ],
                'required' => ['reply', 'product_slugs'],
            ];
        }
        $text = $this->request($payload);
        if (!$jsonMode) {
            return $text;
        }
        $decoded = $this->decodeJsonText($text);
        if (!is_string($decoded['reply'] ?? null) || trim($decoded['reply']) === '') {
            throw new HttpError(503, 'Trợ lý AI chưa trả về câu trả lời phù hợp.');
        }
        return $decoded;
    }

    public function analyzeImage(string $binary, string $mimeType, string $prompt): array
    {
        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                    [
                        'inlineData' => [
                            'mimeType' => $mimeType,
                            'data' => base64_encode($binary),
                        ],
                    ],
                ],
            ]],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 1024,
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'category_slug' => ['type' => 'STRING', 'nullable' => true],
                        'brand_slug' => ['type' => 'STRING', 'nullable' => true],
                        'keywords' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING'], 'maxItems' => 4],
                        'summary' => ['type' => 'STRING'],
                    ],
                    'required' => ['category_slug', 'brand_slug', 'keywords', 'summary'],
                ],
                'responseMimeType' => 'application/json',
            ],
        ];
        $text = $this->request($payload);
        $decoded = $this->decodeJsonText($text);
        if (!is_array($decoded)) {
            throw new HttpError(503, 'Không thể phân tích nội dung hình ảnh lúc này.');
        }
        return $decoded;
    }

    private function request(array $payload): string
    {
        if (!function_exists('curl_init')) {
            error_log('Badminton Store: curl extension is unavailable');
            throw new HttpError(503, 'Dịch vụ AI hiện chưa sẵn sàng.');
        }
        $apiKey = trim($this->environment->get('GEMINI_API_KEY'));
        if ($apiKey === '') {
            throw new HttpError(503, 'Chưa cấu hình GEMINI_API_KEY trong config/local.php.');
        }
        $model = trim($this->environment->get('GEMINI_MODEL', 'gemini-3.5-flash-lite'));
        if (!preg_match('/\A[a-zA-Z0-9._-]{1,64}\z/D', $model)) {
            $model = 'gemini-3.5-flash-lite';
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
        $ch = curl_init($url);
        if ($ch === false) {
            throw new HttpError(503, 'Không thể khởi tạo kết nối AI.');
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => $body,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch);
        curl_close($ch);

        if ($raw === false || $curlError !== 0) {
            error_log('Badminton Store: Gemini cURL error ' . $curlError);
            throw new HttpError(503, 'Không thể kết nối tới dịch vụ AI. Hãy thử lại sau.');
        }

        $body = json_decode($raw, true);
        if ($status < 200 || $status >= 300 || !is_array($body)) {
            error_log('Badminton Store: Gemini HTTP ' . $status);
            throw new HttpError(503, 'Dịch vụ AI tạm thời gián đoạn. Hãy thử lại sau.');
        }

        $parts = $body['candidates'][0]['content']['parts'] ?? [];
        $text = '';
        foreach ($parts as $part) {
            if (empty($part['thought']) && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }
        $text = trim($text);
        if ($text === '') {
            throw new HttpError(503, 'Dịch vụ AI chưa trả về nội dung phù hợp.');
        }
        return $text;
    }

    private function decodeJsonText(string $text): ?array
    {
        $clean = trim($text);
        if (preg_match('/\A```(?:json)?\s*(.*?)\s*```\z/s', $clean, $match)) {
            $clean = $match[1];
        }
        $decoded = json_decode($clean, true);
        return is_array($decoded) ? $decoded : null;
    }
}

