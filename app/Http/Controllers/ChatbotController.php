<?php

namespace App\Http\Controllers;

use App\Services\Chatbot\GeminiChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ChatbotController extends Controller
{
    public function send(Request $request, GeminiChatbotService $chatbot): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.sender' => ['required_with:history', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'max:2000'],
        ]);

        try {
            $reply = $chatbot->reply(
                $request->user(),
                $validated['message'],
                $validated['history'] ?? [],
            );

            return response()->json([
                'reply' => $reply,
            ]);
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [429, 502, 503], true) ? $e->getCode() : 502;

            return response()->json([
                'message' => $e->getMessage(),
            ], $status);
        }
    }
}
