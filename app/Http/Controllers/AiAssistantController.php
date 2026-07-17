<?php

namespace App\Http\Controllers;

use App\Services\AI\AiRouter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AiAssistantController extends Controller
{
    public function chat(Request $request, AiRouter $aiRouter): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $result = $aiRouter->handle($validated['message']);

            return response()->json([
                'reply' => $result['reply'] ?? 'Hindi ko nasagot ang tanong.',
                'source' => $result['source'] ?? null,
                'debug' => config('app.debug') ? ($result['debug'] ?? null) : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('RS8 AI Assistant error', [
                'message' => $e->getMessage(),
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'reply' => 'May pansamantalang problema sa pagkuha ng sagot. Pakisubukan muli.',
            ], 500);
        }
    }

    public function reset(AiRouter $aiRouter): JsonResponse
    {
        $aiRouter->resetConversation();

        return response()->json([
            'success' => true,
            'message' => 'Nagsimula na tayo ng bagong usapan.',
        ]);
    }
}
