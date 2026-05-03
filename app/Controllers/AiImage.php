<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class AiImage extends ResourceController
{
    public function generate()
    {
        // Try multiple ways to get the request body
        $body = $this->request->getBody();
        if (empty($body)) {
            $body = file_get_contents('php://input');
        }
        
        $payload = json_decode($body);
        
        if (!$payload || !isset($payload->prompt)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid request']);
        }
        
        $prompt = trim((string)$payload->prompt);
        if (empty($prompt)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Prompt required']);
        }
        
        // Call Pollinations AI fallback directly
        return $this->generateFromPollinations($prompt);
    }
    
    private function generateFromPollinations($prompt)
    {
        // Use Cloudflare Workers AI with environment variables
        $accountId = env('CLOUDFLARE_ACCOUNT_ID') ?? getenv('CLOUDFLARE_ACCOUNT_ID');
        $apiToken = env('CLOUDFLARE_API_TOKEN') ?? getenv('CLOUDFLARE_API_TOKEN');
        
        if (!$accountId || !$apiToken) {
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Cloudflare credentials not configured']);
        }
        
        $model = '@cf/stabilityai/stable-diffusion-xl-base-1.0';
        $url = "https://api.cloudflare.com/client/v4/accounts/{$accountId}/ai/run/{$model}";
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['prompt' => $prompt]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "Authorization: Bearer {$apiToken}"
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'image/png';
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            // Check if response is JSON with base64 image
            $data = json_decode($response, true);
            if (isset($data['result']['image'])) {
                $base64Image = $data['result']['image'];
                $imageData = base64_decode($base64Image, true);
                if ($imageData) {
                    return $this->response->setContentType('image/png')->setBody($imageData);
                }
            }
            // If response is already binary image
            return $this->response->setContentType($contentType)->setBody($response);
        }
        
        return $this->response->setStatusCode(500)->setJSON(['error' => 'Image generation failed']);
    }
}

