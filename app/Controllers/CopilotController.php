<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Services\CopilotAgent;

class CopilotController
{
    public function ask(Request $request)
    {
        $message = trim((string) $request->input('message', ''));
        $path = trim((string) $request->input('path', ''));

        if (mb_strlen($message) > 1000) {
            return json([
                'success' => false,
                'message' => 'Please keep your question under 1,000 characters.',
            ], 422);
        }

        $agent = new CopilotAgent();
        $result = $agent->respond($message, [
            'path' => $path,
            'input_mode' => (string) $request->input('input_mode', 'text'),
        ]);

        return json([
            'success' => true,
            'reply' => $result['reply'],
            'tools_used' => $result['tools_used'],
            'cards' => $result['cards'],
            'actions' => $result['actions'],
            'suggestions' => $result['suggestions'],
        ]);
    }
}
