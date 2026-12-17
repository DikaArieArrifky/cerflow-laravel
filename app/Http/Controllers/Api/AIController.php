<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AISettingsRequest;
use App\Services\AIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIController extends Controller
{
    /**
     * Extract CER triplets from reading text using AI.
     */
    public function extract(Request $request, AIService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string'],
        ]);

        $apiKey = $aiService->resolveApiKey();
        if (empty($apiKey)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'API Key belum diatur untuk akun Anda. Silakan atur API Key di menu Pengaturan.',
            ], 422);
        }

        $triplets = $aiService->extractCER($validated['text'], $apiKey);

        if ($triplets === false) {
            $lastErr = $aiService->getLastError();
            $msg = 'Gagal mengekstraksi komponen CER. ' . ($lastErr ?: 'Pastikan teks berisi informasi ilmiah yang cukup dan API Key valid.');

            return response()->json([
                'status'  => 'error',
                'message' => $msg,
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $triplets,
        ]);
    }

    /**
     * Test API connection with provided or saved API key.
     */
    public function test(AISettingsRequest $request, AIService $aiService): JsonResponse
    {
        $data = $request->validated();
        $result = $aiService->testConnection($data['api_key'] ?? null, $data);

        if (! $result['success']) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Koneksi gagal: ' . $result['message'],
            ], 422);
        }

        return response()->json([
            'status'  => 'success',
            'message' => $result['message'],
        ]);
    }
}
