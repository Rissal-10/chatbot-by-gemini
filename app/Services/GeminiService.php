<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected string $apiKey;
    protected string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
    }

    /**
     * Send a message to Gemini and get a response
     */
    public function chat(string $message, array $history = []): array
    {
        try {
            // Build conversation contents
            $contents = [];

            // Add chat history (only if not empty)
            if (!empty($history)) {
                foreach ($history as $chat) {
                    $contents[] = [
                        'role' => $chat['role'],
                        'parts' => [['text' => $chat['message']]]
                    ];
                }
            }

            // Add current message
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $message]]
            ];

            $response = Http::timeout(30)->withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '?key=' . $this->apiKey, [
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 2048,
                ],
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Maaf, saya tidak bisa memproses permintaan Anda.';

                return [
                    'success' => true,
                    'message' => $text,
                ];
            }

            Log::error('Gemini API Error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            // Handle specific error codes
            if ($response->status() === 429) {
                return [
                    'success' => false,
                    'message' => '⏳ Rate limit tercapai. Tunggu 1-2 menit lalu coba lagi. (Gemini API gratis memiliki batasan 15 request/menit)',
                ];
            }

            if ($response->status() === 400) {
                return [
                    'success' => false,
                    'message' => '❌ Request tidak valid. Silakan coba dengan pesan yang berbeda.',
                ];
            }

            if ($response->status() === 403) {
                return [
                    'success' => false,
                    'message' => '🔑 API Key tidak valid. Silakan periksa kembali API key di file .env',
                ];
            }

            return [
                'success' => false,
                'message' => '❌ Gagal menghubungi Gemini API. Status: ' . $response->status(),
            ];

        } catch (\Exception $e) {
            Log::error('Gemini Service Exception', [
                'message' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ];
        }
    }
}
