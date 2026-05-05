<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Chat extends Controller
{
    private $apiKey;

    public function __construct()
    {
        $this->apiKey = getenv('GROQ_API_KEY');
    }
    // FOR THE AI ASSISTANT POPUP (🤖)
    public function send()
    {
        $userMessage = $this->request->getVar('message');

        if (empty($userMessage)) {
            return $this->response->setJSON(['status' => 'error', 'reply' => 'Please type a message.']);
        }

        $reply = $this->askGroq($userMessage);

        return $this->response->setJSON([
            'status' => 'success',
            'reply'  => $reply
        ]);
    }

    // FOR THE USER-TO-ADMIN POPUP (💬)
    public function sendToAdmin()
    {
        $userMessage = $this->request->getVar('message');
        // Get user_id from session (Make sure Brandon sets this during login)
        $userId = session()->get('user_id'); 

        if (empty($userMessage)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Please type a message.']);
        }

        $db = \Config\Database::connect();
        
        // Save to Supabase messages table
        $db->table('messages')->insert([
            'content'   => $userMessage,
            'sender'    => 'user',
            'user_id'   => $userId,
            'is_read'   => false, // This triggers the admin notification
            'created_at' => date('Y-m-d H:i:s')
        ]);

        return $this->response->setJSON([
            'status' => 'success', 
            'message' => 'Message sent to admin.'
        ]);
    }

    private function askGroq($prompt)
    {
        $url = "https://api.groq.com/openai/v1/chat/completions";
        $data = [
            "model" => "llama-3.1-8b-instant", 
            "messages" => [
                [
                "role" => "system",
                "content" => "
                    You are the official Printopia AI assistant.

                    RULES:
                    - You must ONLY answer questions about Printopia.
                    - Printopia is a custom design and printing platform.
                    - If the user asks anything outside Printopia, respond with:
                    'Sorry, I can only assist with Printopia-related questions.'
                    - Do not give general AI knowledge, coding help, opinions, or unrelated topics.
                    - Keep answers short, clear, and helpful.
                    "
                ],
                ["role" => "user", "content" => $prompt]
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Authorization: Bearer " . ($this->apiKey ?? '')
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

        $response = curl_exec($ch);
        $result = json_decode($response, true);
        curl_close($ch);

        return $result['choices'][0]['message']['content'] ?? "I'm having trouble thinking right now.";
    }
}
