<?php
namespace App\Controllers;

use App\Models\inventory_model;

class Admin extends BaseController {
    public function index() {
        // Fetch total inventory items count
        $inventoryModel = new inventory_model();
        $totalInventoryItems = $inventoryModel->countAllResults();

        $data = array(
            'title' => 'Printopia - Admin Dashboard',
            'totalInventory' => $totalInventoryItems
        );

        return view('admin_view', $data);
    }

    public function trelloTaskIndex() {
        return $this->trelloTaskAsset('index.html');
    }

    public function trelloTaskLibAsset(string $asset = '') {
        return $this->trelloTaskAsset('lib/' . ltrim($asset, '/\\'));
    }

    public function trelloTaskProxy() {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $endpoint = isset($payload['endpoint']) ? trim((string) $payload['endpoint']) : '';
        $method = strtoupper((string) ($payload['method'] ?? 'GET'));
        $body = $payload['body'] ?? null;

        if ($endpoint === '' || str_contains($endpoint, '..') || $endpoint[0] !== '/') {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Invalid Trello endpoint.',
            ]);
        }

        $apiUrl = rtrim((string) env('TRELLO_API_URL', 'https://api.trello.com/1'), '/');
        $apiKey = (string) env('TRELLO_API_KEY', '');
        $apiToken = (string) env('TRELLO_API_TOKEN', '');

        if ($apiKey === '' || $apiToken === '') {
            return $this->response->setStatusCode(500)->setJSON([
                'error' => 'Trello credentials are not configured on the server.',
            ]);
        }

        $url = $apiUrl . $endpoint;
        $separator = str_contains($url, '?') ? '&' : '?';
        $url .= $separator . http_build_query([
            'key' => $apiKey,
            'token' => $apiToken,
        ]);

        $headers = ['Accept: application/json'];
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ];

        if ($body !== null && !in_array($method, ['GET', 'HEAD'], true)) {
            if (is_array($body)) {
                $options[CURLOPT_POSTFIELDS] = http_build_query($body);
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            } else {
                $options[CURLOPT_POSTFIELDS] = (string) $body;
                $headers[] = 'Content-Type: application/json';
            }

            $options[CURLOPT_HTTPHEADER] = $headers;
        }

        $curl = curl_init($url);
        curl_setopt_array($curl, $options);
        $response = curl_exec($curl);

        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);

            return $this->response->setStatusCode(502)->setJSON([
                'error' => 'Failed to reach Trello.',
                'details' => $error,
            ]);
        }

        $statusCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE) ?: 200;
        $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE) ?: 0;
        $contentType = curl_getinfo($curl, CURLINFO_CONTENT_TYPE) ?: 'application/json';
        curl_close($curl);

        $responseBody = substr($response, $headerSize);

        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType($contentType)
            ->setBody($responseBody);
    }

    public function trelloTaskAsset(string $asset = '') {
        $safeAsset = ltrim(str_replace('..', '', $asset), '/\\');
        $basePath = APPPATH . 'Models' . DIRECTORY_SEPARATOR . 'trello-task' . DIRECTORY_SEPARATOR;
        $filePath = realpath($basePath . $safeAsset);
        $realBase = realpath($basePath);

        if (!$realBase || !$filePath || strpos($filePath, $realBase) !== 0 || !is_file($filePath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'html' => 'text/html; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'css' => 'text/css; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
        ];
        $mimeType = $mimeTypes[$extension] ?? (mime_content_type($filePath) ?: 'application/octet-stream');

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mimeType)
            ->setBody(file_get_contents($filePath));
    }

    public function get_unread_chats()
    {
        try {
            $db = \Config\Database::connect();
            
            // 1. Subquery to get the latest message ID per user (Read or Unread)
            $subQuery = $db->table('messages')
                        ->select('MAX(id)')
                        ->where('sender', 'user')
                        ->groupBy('user_id');

            // 2. Main Query joining with users_tbl
            $messages = $db->table('messages as m')
                        ->select("
                                m.id, 
                                m.user_id, 
                                m.content, 
                                m.created_at, 
                                m.is_read,
                                CONCAT(u.first_name, ' ', u.last_name) as sender_name
                        ") 
                        ->join('users_tbl as u', 'u.user_id = m.user_id')
                        ->whereIn('m.id', $subQuery)
                        ->orderBy('m.created_at', 'DESC')
                        ->get()
                        ->getResultArray();

            return $this->response->setJSON($messages);
        } catch (\Exception $e) {
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    public function toggle_read_status($userId)
    {
        $db = \Config\Database::connect();
        
        // Find the latest message status to determine if we are marking as read or unread
        $latest = $db->table('messages')
                    ->where('user_id', $userId)
                    ->where('sender', 'user')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRow();

        if (!$latest) return $this->response->setJSON(['status' => 'error']);

        $newStatus = $latest->is_read ? 0 : 1; // Toggle logic

        $db->table('messages')
           ->where('user_id', $userId)
           ->where('sender', 'user')
           ->update(['is_read' => $newStatus]);

        return $this->response->setJSON(['status' => 'success', 'is_read' => $newStatus]);
    }

    // Fetch full history for the chat window
    public function get_chat_history($userId) {
        $db = \Config\Database::connect();
        $messages = $db->table('messages as m')
                    ->select("m.*, CONCAT(u.first_name, ' ', u.last_name) as sender_name")
                    ->join('users_tbl as u', 'u.user_id = m.user_id', 'left')
                    ->where('m.user_id', $userId)
                    ->orderBy('m.created_at', 'ASC')
                    ->get()
                    ->getResultArray();
        return $this->response->setJSON($messages);
    }

    // Send admin reply
    public function send_admin_reply() {
        // Force the response to be JSON immediately to help prevent redirects
        $this->response->setHeader('Content-Type', 'application/json');

        $userId  = $this->request->getPost('user_id');
        $content = $this->request->getPost('content');

        $supabaseUrl = 'https://minktbutnmxwcinfxwpa.supabase.co'; 
        $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs'; // Your key
        $tableName   = 'messages'; 

        $data = [
            'user_id'         => $userId,
            'content'         => $content,
            'sender'          => 'admin', 
            'is_read'         => true,
            'is_admin_reply'  => true, // Matches your table definition!
            'created_at'      => date('c') 
        ];

        $ch = curl_init($supabaseUrl . "/rest/v1/" . $tableName);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return $this->response->setJSON(['status' => 'success']);
        }
        
        return $this->response->setJSON([
            'status' => 'error', 
            'details' => json_decode($response) // Decode it so it's clean JSON
        ])->setStatusCode(500);
    }

    // Server-side proxy: load all task_status_tbl entries (for employee pages)
    public function taskStatusLoad()
    {
        $supabaseUrl = 'https://minktbutnmxwcinfxwpa.supabase.co';
        $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs';

        $ch = curl_init($supabaseUrl . '/rest/v1/task_status_tbl?select=card_id,item_id,checker_name,check_at');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $this->response->setStatusCode($httpCode ?: 200)->setContentType('application/json')->setBody($response);
    }

    // Get specific task_status row id by card_id + item_id
    public function taskStatusGet()
    {
        $cardId = $this->request->getPost('card_id');
        $itemId = $this->request->getPost('item_id');

        $supabaseUrl = 'https://minktbutnmxwcinfxwpa.supabase.co';
        $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs';

        $url = $supabaseUrl . '/rest/v1/task_status_tbl?select=task_status_id&card_id=eq.' . rawurlencode($cardId) . '&item_id=eq.' . rawurlencode($itemId);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $this->response->setStatusCode($httpCode ?: 200)->setContentType('application/json')->setBody($response);
    }

    // Save (insert or update) a task_status row
    public function taskStatusSave()
    {
        $cardId = $this->request->getPost('card_id');
        $itemId = $this->request->getPost('item_id');
        $checkerName = $this->request->getPost('checker_name');
        $checkAt = $this->request->getPost('check_at') ?: date('c');

        $supabaseUrl = 'https://minktbutnmxwcinfxwpa.supabase.co';
        $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs';

        // Lookup existing
        $lookupUrl = $supabaseUrl . '/rest/v1/task_status_tbl?select=task_status_id&card_id=eq.' . rawurlencode($cardId) . '&item_id=eq.' . rawurlencode($itemId);
        $ch = curl_init($lookupUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Content-Type: application/json'
        ]);

        $lookupResp = curl_exec($ch);
        $lookupCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $existing = json_decode($lookupResp, true);
        $payload = [
            'card_id' => $cardId,
            'item_id' => $itemId,
            'checker_name' => $checkerName,
            'check_at' => $checkAt,
            'task_status_name' => 'checked'
        ];

        if (!empty($existing) && isset($existing[0]['task_status_id'])) {
            $id = $existing[0]['task_status_id'];
            $url = $supabaseUrl . '/rest/v1/task_status_tbl?task_status_id=eq.' . rawurlencode($id);
            $ch2 = curl_init($url);
            curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch2, CURLOPT_CUSTOMREQUEST, 'PATCH');
            curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch2, CURLOPT_HTTPHEADER, [
                'apikey: ' . $supabaseKey,
                'Authorization: Bearer ' . $supabaseKey,
                'Content-Type: application/json',
                'Prefer: return=representation'
            ]);
            $resp = curl_exec($ch2);
            $code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);
            return $this->response->setStatusCode($code ?: 200)->setContentType('application/json')->setBody($resp);
        }

        // Insert
        $insUrl = $supabaseUrl . '/rest/v1/task_status_tbl';
        $ch3 = curl_init($insUrl);
        curl_setopt($ch3, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch3, CURLOPT_POST, true);
        curl_setopt($ch3, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch3, CURLOPT_HTTPHEADER, [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Content-Type: application/json',
            'Prefer: return=representation'
        ]);
        $resp2 = curl_exec($ch3);
        $code2 = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
        curl_close($ch3);
        return $this->response->setStatusCode($code2 ?: 200)->setContentType('application/json')->setBody($resp2);
    }

    // Delete a task_status row by card_id + item_id
    public function taskStatusDelete()
    {
        $cardId = $this->request->getPost('card_id');
        $itemId = $this->request->getPost('item_id');

        $supabaseUrl = 'https://minktbutnmxwcinfxwpa.supabase.co';
        $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs';

        $url = $supabaseUrl . '/rest/v1/task_status_tbl?card_id=eq.' . rawurlencode($cardId) . '&item_id=eq.' . rawurlencode($itemId);
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Content-Type: application/json'
        ]);

        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $this->response->setStatusCode($code ?: 200)->setContentType('application/json')->setBody($resp);
    }

    // In your Admin Controller
    public function delete_conversation($userId = null)
    {
        if (!$userId) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'No User ID provided']);
        }

        try {
            $db = \Config\Database::connect();
            
            // IMPORTANT: Make sure 'messages' is the correct table name
            $builder = $db->table('messages'); 
            
            // Delete all messages where this user is the sender OR receiver
            $builder->where('user_id', $userId);
            $builder->delete();

            return $this->response->setJSON(['status' => 'success']);
        } catch (\Exception $e) {
            // This will show you the ACTUAL error in the browser Network tab
            return $this->response->setJSON([
                'status' => 'error', 
                'message' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    public function mark_all_as_read()
    {
        $db = \Config\Database::connect();
        $db->table('messages')
        ->where('sender', 'user')
        ->where('is_read', false)
        ->update(['is_read' => true]);

        return $this->response->setJSON(['status' => 'success']);
    }
}
?>