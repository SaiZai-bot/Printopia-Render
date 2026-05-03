<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class AiImage extends ResourceController
{
    public function generate()
    {
        $json = $this->request->getJSON();
        
        if (!isset($json->prompt) || empty(trim($json->prompt))) {
            return $this->failValidationError('Please provide a prompt');
        }

        $prompt = trim($json->prompt);
        
        $accountId = getenv('CLOUDFLARE_ACCOUNT_ID');
        $apiToken = getenv('CLOUDFLARE_API_TOKEN');
        $model = "@cf/stabilityai/stable-diffusion-xl-base-1.0";

        if (!$accountId || !$apiToken) {
            return $this->failServerError('Cloudflare AI credentials are not configured');
        }
        
        $url = "https://api.cloudflare.com/client/v4/accounts/{$accountId}/ai/run/{$model}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['prompt' => $prompt]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$apiToken}",
            "Content-Type: application/json",
            "Accept: image/png, image/jpeg, application/json"
        ]);
        
        // Disable SSL verification for local dev if needed, though best to keep true
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'image/png';
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return $this->failServerError('cURL Error: ' . $error);
        }
        
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = $this->extractCloudflareError($response);

            return $this->response
                        ->setStatusCode($httpCode)
                        ->setJSON([
                            'error' => $message ?: 'Failed to generate image'
                        ]);
        }

        if (stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode($response, true);
            $imageBase64 = $decoded['result']['image'] ?? $decoded['result']['image_b64'] ?? $decoded['image'] ?? null;

            if (!$imageBase64) {
                return $this->failServerError('Cloudflare did not return image data');
            }

            $response = base64_decode($imageBase64, true);
            if ($response === false) {
                return $this->failServerError('Cloudflare returned invalid image data');
            }

            $contentType = 'image/png';
        }
        
        // Return the binary image data.
        return $this->response
                    ->setContentType(str_contains($contentType, 'jpeg') || str_contains($contentType, 'jpg') ? 'image/jpeg' : 'image/png')
                    ->setBody($response);
    }

    private function extractCloudflareError(?string $response): string
    {
        $decoded = json_decode((string) $response, true);

        if (!$decoded) {
            return trim((string) $response);
        }

        if (isset($decoded['errors'][0]['message'])) {
            return $decoded['errors'][0]['message'];
        }

        if (isset($decoded['message'])) {
            return $decoded['message'];
        }

        return 'Failed to generate image';
    }
}
