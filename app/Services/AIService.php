<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class AIService
{
    public const GEMINI_URL = 'https://generativelanguage.googleapis.com/v1beta';
    public const GEMINI_MODEL = 'gemini-flash-lite-latest';

    public static function profiles(): array
    {
        $user = auth()->user();
        $settings = self::settings();
        $profiles = [
            'gemini' => [
                'base_url' => self::GEMINI_URL,
                'model' => $settings['gemini_model'] ?? self::GEMINI_MODEL,
                'saved' => ! empty($user?->gemini_api_key),
            ],
        ];
        foreach (['openai' => AIEndpoint::OPENAI, 'anthropic' => AIEndpoint::ANTHROPIC] as $id => $url) {
            $profiles[$id] = [
                'base_url' => $settings[$id.'_url'] ?? $url,
                'model' => $settings[$id.'_model'] ?? '',
                'saved' => ! empty($settings[$id.'_key']),
            ];
        }
        $profiles['anthropic']['auth_type'] = $settings['anthropic_auth'] ?? 'x-api-key';

        return $profiles;
    }

    public static function settings(): array
    {
        $settings = auth()->user()?->ai_settings ?? [];
        // Older accounts stored 9Router separately from other OpenAI-compatible endpoints.
        $activeRouter = ($settings['provider'] ?? null) === '9router';
        if ($activeRouter || (! isset($settings['openai_url']) && isset($settings['router_url']))) {
            $settings['openai_url'] = $settings['router_url'] ?? config('services.router_urls.0');
            $settings['openai_model'] = $settings['9router_model'] ?? '';
            $settings['openai_key'] = $settings['router_key'] ?? null;
            if ($activeRouter) {
                $settings['provider'] = 'openai';
            }
        }

        return $settings;
    }

    private string $lastError = '';

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function resolveApiKey(?string $apiKey = null, ?string $provider = null): ?string
    {
        $settings = self::settings();
        $provider ??= $settings['provider'] ?? 'gemini';
        if ($apiKey === null && $provider !== 'gemini') {
            return $settings[$provider.'_key'] ?? null;
        }
        if ($apiKey !== null) {
            $trimmed = trim($apiKey);
            return $trimmed !== '' ? $trimmed : null;
        }

        if (auth()->check() && ! empty(auth()->user()->gemini_api_key)) {
            return trim(auth()->user()->gemini_api_key);
        }

        $globalSetting = Setting::get('gemini_api_key');
        if (! empty($globalSetting)) {
            return trim($globalSetting);
        }

        $envKey = config('services.gemini.api_key', env('GEMINI_API_KEY'));
        if (! empty($envKey)) {
            return trim($envKey);
        }

        return null;
    }

    private function generate(string $prompt, ?string $apiKey, array $options = []): string|false
    {
        $provider = $options['provider'] ?? self::settings()['provider'] ?? 'gemini';
        $profile = $options + self::profiles()[$provider];
        $model = $profile['model'];
        $url = $profile['base_url'];
        $key = $this->resolveApiKey($apiKey, $provider);
        if (! $key) {
            $this->lastError = 'API Key belum diatur untuk akun Anda.';
            return false;
        }

        try {
            $client = Http::withoutRedirecting()->timeout(45)->acceptJson();
            if ($provider !== 'gemini') {
                $client->withOptions(AIEndpoint::options($url));
                $payload = [
                    'model' => $model,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                    'stream' => false,
                ];
                if ($provider === 'anthropic') {
                    $client->withHeaders(['anthropic-version' => '2023-06-01']);
                    if ($profile['auth_type'] === 'bearer') {
                        $client->withToken($key);
                    } else {
                        $client->withHeaders(['x-api-key' => $key]);
                    }
                    $payload['max_tokens'] = 4096;
                    $response = $client->post($url.'/messages', $payload);
                } else {
                    $response = $client->withToken($key)->post($url.'/chat/completions', $payload);
                }
            } else {
                $client->withHeaders(['x-goog-api-key' => $key]);
                $payload = ['contents' => [['parts' => [['text' => $prompt]]]]];
                $response = $client->post(self::GEMINI_URL."/models/{$model}:generateContent", $payload);
                if ($model === self::GEMINI_MODEL && in_array($response->status(), [404, 429, 500, 503])) {
                    $response = $client->post(self::GEMINI_URL.'/models/gemini-3.6-flash:generateContent', $payload);
                }
            }

            if (! $response->successful()) {
                $message = $response->json('error.message');
                $this->lastError = is_string($message) ? str_replace($key, '***', $message) : 'HTTP '.$response->status();
                return false;
            }

            if ($provider !== 'gemini') {
                $content = $provider === 'anthropic'
                    ? collect($response->json('content', []))->where('type', 'text')->implode('text', "\n")
                    : $response->json('choices.0.message.content');
                if (! is_string($content) || trim($content) === '') {
                    $this->lastError = 'Provider tidak mengembalikan teks. Periksa model dan Base URL.';
                    return false;
                }
                return $content;
            }

            if (is_array($response->json('candidates'))) {
                return implode('', array_column($response->json('candidates.0.content.parts', []), 'text'));
            }
            $this->lastError = 'Respons Gemini tidak valid.';
        } catch (\Throwable $e) {
            $this->lastError = 'Gagal menghubungi server AI: '.str_replace($key, '***', $e->getMessage());
        }
        return false;
    }

    public function testConnection(?string $apiKey = null, array $options = []): array
    {
        $success = $this->generate('Ping', $apiKey, $options) !== false;
        return ['success' => $success, 'message' => $success ? 'Connection successful! API Key valid.' : $this->lastError];
    }

    public function extractCER(string $text, ?string $apiKey = null): array|false
    {
        if (trim($text) === '') {
            $this->lastError = 'Teks bacaan tidak boleh kosong.';
            return false;
        }

        $prompt = "Extract Scientific Argumentation triplets (Claim, Evidence, Reasoning) from the following text. 
Identify and extract ALL meaningful and logically complete triplets present in the text. 
Do not invent information; if a claim lacks evidence or reasoning in the text, do not include it. Make a very short but sharply focused text for the Claim, Evidence, and Reasoning.
Use text origin's language for the extracted CER.

IMPORTANT: Your response MUST be ONLY a raw JSON array of objects. Do not include any markdown formatting, backticks, or extra text.
Each object MUST have exactly these keys: 'claim', 'evidence', 'reasoning'.

Text:
" . $text;

        $fullText = $this->generate($prompt, $apiKey);
        if ($fullText === false) {
            return false;
        }

        // Clean up markdown code blocks if present
        $jsonText = preg_replace('/^```(?:json)?\s*|\s*```$/is', '', trim($fullText));

        // If extra text surrounds JSON array, isolate array
        if (preg_match('/\[\s*\{.*\}\s*\]/s', $jsonText, $matches)) {
            $jsonText = $matches[0];
        }

        $triplets = json_decode($jsonText, true);
        if (is_array($triplets)) {
            // Normalize keys
            $normalized = [];
            foreach ($triplets as $t) {
                if (is_array($t) && isset($t['claim'], $t['evidence'], $t['reasoning'])) {
                    $normalized[] = [
                        'claim'     => (string) $t['claim'],
                        'evidence'  => (string) $t['evidence'],
                        'reasoning' => (string) $t['reasoning'],
                    ];
                }
            }

            if (! empty($normalized)) {
                return $normalized;
            }
        }

        $this->lastError = 'Format respon AI tidak dapat dibaca sebagai JSON CER.';
        return false;
    }
}
