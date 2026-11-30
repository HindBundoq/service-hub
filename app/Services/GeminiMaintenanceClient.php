<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeminiMaintenanceClient
{
    public function generate(array $payload, callable $interpret): ?array
    {
        $key = config('services.gemini.key');
        $models = array_unique(array_filter([config('instant.suggestion_model'), config('instant.suggestion_backup_model')]));
        if (! $key || ! $models) {
            return null;
        }

        $client = Http::withHeaders(['x-goog-api-key' => $key])->timeout(12)->connectTimeout(3);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $client->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        $rateLimited = false;
        foreach ($models as $model) {
            $quotaKey = 'instant-suggestion-quota:'.hash('sha256', $model.'|'.$key);
            if (Cache::has($quotaKey)) {
                $rateLimited = true;
                continue;
            }

            $body = $payload;
            if (in_array($model, ['gemini-3-flash-preview', 'gemini-3.1-flash-lite'], true)) {
                $body['generationConfig']['thinkingConfig'] = ['thinkingLevel' => 'minimal'];
            }
            try {
                $response = $client->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', $body);
            } catch (ConnectionException) {
                continue;
            }

            if ($response->status() === 429) {
                $rateLimited = true;
                $retryAfter = $response->header('Retry-After') ?? '';
                Cache::put($quotaKey, true, ctype_digit($retryAfter) ? min(3600, max(60, (int) $retryAfter)) : 60);
                continue;
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            $result = $response->successful() && is_string($text) ? json_decode($text, true) : null;
            if (is_array($result) && ($decision = $interpret($result)) !== null) {
                return $decision;
            }
        }

        return $rateLimited ? ['status' => 'quota'] : null;
    }
}
