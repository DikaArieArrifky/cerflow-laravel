<?php

namespace App\Http\Requests;

use App\Services\AIEndpoint;
use App\Services\AIService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AISettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('provider') && $this->has('gemini_api_key')) {
            $this->merge(['provider' => 'gemini', 'api_key' => $this->input('gemini_api_key')]);
        }
        if ($this->provider === 'gemini') {
            $this->merge([
                'base_url' => AIService::GEMINI_URL,
                'model' => AIService::settings()['gemini_model'] ?? AIService::GEMINI_MODEL,
            ]);
            return;
        }
        if (is_string($this->base_url)) {
            $this->merge(['base_url' => rtrim($this->base_url, '/')]);
        }
    }

    public function rules(): array
    {
        $gemini = $this->provider === 'gemini';
        $prefix = (string) $this->string('provider');
        $saved = AIService::settings();
        $needsKey = ! $gemini && (empty($saved[$prefix.'_key']) || ($saved[$prefix.'_url'] ?? null) !== $this->base_url);

        return [
            'provider' => ['required', 'string', 'in:gemini,openai,anthropic'],
            'auth_type' => ['sometimes', 'string', 'in:x-api-key,bearer'],
            'base_url' => ['bail', 'required', 'string', 'max:512', 'url:http,https',
                $gemini ? Rule::in([AIService::GEMINI_URL]) : function ($attribute, $url, $fail) {
                    try {
                        AIEndpoint::options($url);
                    } catch (\InvalidArgumentException $exception) {
                        $fail($exception->getMessage());
                    }
                }],
            'model' => ['required', 'string', 'max:200', ! $gemini ? 'regex:/^\S+$/D' : 'regex:/^[a-zA-Z0-9._-]+$/D'],
            'api_key' => [$needsKey ? 'required' : 'nullable', 'string', 'max:4096', 'regex:/^\S+$/D'],
        ];
    }

    public function messages(): array
    {
        return [
            'base_url.in' => 'Gunakan Base URL Google Gemini.',
            'api_key.required' => 'Masukkan API key untuk provider dan alamat ini.',
            'model.required' => 'Masukkan ID model.',
        ];
    }
}
