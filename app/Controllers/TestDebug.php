<?php

namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;

class TestDebug extends ResourceController
{
    public function echo_body()
    {
        $body = $this->request->getBody();
        echo "Body length: " . strlen($body) . "\n";
        echo "Body content: " . $body . "\n";
        echo "JSON error: " . json_last_error() . "\n";
        
        $decoded = json_decode($body);
        echo "Decoded: ";
        var_dump($decoded);
        
        return $this->response->setJSON(['body' => $body, 'decoded' => $decoded, 'error' => json_last_error()]);
    }
}
