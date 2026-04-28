<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Chat extends Controller
{
    private $apiKey = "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";

    public function send()
    {
        // Use $this->request->getVar() to handle both POST and JSON inputs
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

    private function askGroq($prompt)
    {
        $url = "https://api.groq.com/openai/v1/chat/completions";

        $data = [
            // Using a current, active model
            "model" => "llama-3.1-8b-instant", 
            "messages" => [
                [
                    "role" => "system", 
                    "content" => "You are the Printopia AI Assistant. You help users with 3D printing (PLA, ABS, Resin). Keep answers concise and friendly."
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
            "Authorization: Bearer " . $this->apiKey
        ]);
        
        // Keep this for localhost development
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return "cURL Error: " . $err;
        }

        $result = json_decode($response, true);

        // Check if the API returned an error message instead of a completion
        if (isset($result['error'])) {
            return "AI Error: " . $result['error']['message'];
        }

        return $result['choices'][0]['message']['content'] ?? "I'm having trouble thinking right now.";
    }
}
