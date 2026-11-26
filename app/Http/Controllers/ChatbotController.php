<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\AIChatbotService;

class ChatbotController
{
    /**
     * Send a prompt message to the AI Assistant.
     */
    public function ask(Request $request): Response
    {
        $user = Auth::user();
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        $houseId = $user['house_id'] ?? 'house_utama';

        $body = $request->json();
        $message = trim((string) ($body['message'] ?? $request->input('message') ?? ''));

        if (empty($message)) {
            return Response::json([
                'success' => false,
                'error' => 'Pesan tidak boleh kosong.',
            ], 400);
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Retrieve existing history from session (keep max 10 recent messages)
        $history = $_SESSION['chatbot_history'] ?? [];
        if (!is_array($history)) {
            $history = [];
        }
        if (count($history) > 10) {
            $history = array_slice($history, -10);
        }

        // Call AI Chatbot Service with context and failover
        $result = AIChatbotService::chat($message, $history, $houseId, $userId);

        // Append to history
        $history[] = ['role' => 'user', 'text' => $message];
        $history[] = ['role' => 'model', 'text' => $result['reply']];

        // Store back to session
        $_SESSION['chatbot_history'] = array_slice($history, -10);

        return Response::json([
            'success' => $result['success'],
            'reply' => $result['reply'],
            'model' => $result['model'],
            'key_index' => $result['key_index'] ?? 1,
            'history' => $_SESSION['chatbot_history'],
        ]);
    }

    /**
     * Get real-time house context summary.
     */
    public function context(Request $request): Response
    {
        $user = Auth::user();
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        $houseId = $user['house_id'] ?? 'house_utama';

        $context = AIChatbotService::buildKontrakanContext($houseId, $userId);

        return Response::json([
            'success' => true,
            'house_id' => $houseId,
            'context' => $context,
        ]);
    }

    /**
     * Clear user conversation session.
     */
    public function clear(Request $request): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $_SESSION['chatbot_history'] = [];

        return Response::json([
            'success' => true,
            'message' => 'Riwayat chat telah dibersihkan.',
        ]);
    }
}
