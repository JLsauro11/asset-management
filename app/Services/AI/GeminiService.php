<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;

class GeminiService
{
    public function ask(string $prompt): string { return $this->askWithContext($prompt, []); }

    public function askWithContext(string $prompt, array $plan): string
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-3.1-flash-lite');
        if (!$apiKey) return $this->localFallback($plan);

        $system = "You are the RS8 Asset Management System Assistant. Only answer about this system. Modules: Dashboard, Assets, Categories, Branches, Departments, Positions, Employees, QR property tags, warranty and assignment. Never invent live records or counts. The deterministic planner could not safely execute this question. Explain system usage when possible. If exact live data is needed, ask one precise clarification. Reply in concise Filipino/Taglish.";
        $response = Http::timeout(30)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['parts' => [['text' => "Question: {$prompt}\nDetected plan: ".json_encode($plan, JSON_UNESCAPED_UNICODE)]]]],
            'generationConfig' => ['temperature' => 0.1, 'maxOutputTokens' => 350],
        ]);
        return $response->successful()
            ? ($response->json('candidates.0.content.parts.0.text') ?: $this->localFallback($plan))
            : $this->localFallback($plan);
    }

    private function localFallback(array $plan): string
    {
        if (empty($plan['entity'])) return 'Ano ang tinutukoy mong module o record: asset, employee, branch, category, department, o position?';
        return 'Nauunawaan ko na tungkol ito sa '.$plan['entity'].', pero kailangan ko ng mas tiyak na record o detalye para makuha ang tamang sagot mula sa system.';
    }
}
