<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class ChatController extends Controller
{
    private $apiKey;
    private $apiUrl = 'https://router.huggingface.co/v1/chat/completions';
    private $model = 'deepseek-ai/DeepSeek-V3.2-Exp';

    public function __construct() {
        $this->apiKey = env('HF_TOKEN');
    }

    public function index () {
        // Chama o frontend.
        return view('chatbot.index');
    }

    public function sendMessage(Request $request) {
        // Envia e recebe mensagem.
        $request->validate([
            'message' => 'required|string|max:500'
        ]);

        $userMessage = $request->input('message');
        $conversationHistory = Session::get('conversation_history', []);
        $systemPrompt = $this->getSystemPrompt();
        $messages = $this->prepareMessage($systemPrompt, $conversationHistory, $userMessage);

        $response = Http::timeout(30)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json'
            ])
            ->post($this->apiUrl, [
                'messages' => $messages,
                'model' => $this->model,
                'max_tokens' => 1000,
                'temperature' => 0.2,
                'stream' => false
            ]);

            if ($response->successful()) {
                $assistentMessage = $response->json()['choices'][0]['message']['content'];

                $conversationHistory[] = [
                    'role' => 'user',
                    'content' => $userMessage
                ];

                $conversationHistory[] = [
                    'role' => 'assistant',
                    'content' => $assistentMessage
                ];

                if (count($conversationHistory) > 10) {
                    $conversationHistory = array_slice($conversationHistory, -10);
                }

                Session::put('conversation_history', $conversationHistory);

                return response()->json([
                    'success' => true,
                    'message' => $assistentMessage
                ]);
            } else {
                \Log::error('API response: ' . $response->body());
                return response()->json([
                    'success' => false,
                    'message' => "Erro ao comunicar com API: " . $response->body()
                ]);
            }

    }

    public function getHistory() {
        // Pega o historico de mensagens.
        return response()->json([
            'success' => true,
            'history' => Session::get('conversation_history', [])
        ]);
    }

    public function clearHistory() {
        // Limpa o historico de mensagens.
        Session::forget('conversation_history');
         return response()->json([
            'success' => true,
            'message' => "Apagado com sucesso"
        ]);
    }

    private function prepareMessage($systemPrompt, $conversationHistory, $userMessage) {
        // Prepara a mensagem para API.
        $messages = [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ]
        ];

        foreach ($conversationHistory as $message) {
            $messages[] = $message;
        }

        $messages[] = [

            'role' => 'user',
            'content' => $userMessage
        ];

        return $messages;

    }
    private function getSystemPrompt() {
        return "Você é um assistente virtual especializado em medicina e primeiros socorros. Responda dúvidas sobre saúde, sintomas, doenças, tratamentos, procedimentos médicos, primeiros socorros, prevenção e bem-estar. Sempre oriente o usuário a procurar um profissional de saúde em casos graves ou dúvidas específicas.";
    }
}
