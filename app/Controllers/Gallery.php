<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class Gallery extends BaseController
{
    use ResponseTrait;

    public function delete_folder()
    {
        $folder = service('request')->getPost('folder');
        if (!$folder) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'No folder specified',
                'token' => csrf_hash()
            ]);
        }

        try {
            $builder = $this->getGalleryTableBuilder();
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
                'token' => csrf_hash(),
            ]);
        }

        // Get all files in the folder
        $files = $builder->like('public_id', $folder . '/', 'after')->get()->getResult();
        $cfg = $this->getCloudinaryConfig();
        $cloudName = $cfg['cloudName'];
        $apiKey = $cfg['apiKey'];
        $apiSecret = $cfg['apiSecret'];
        $timestamp = time();
        $errors = [];

        foreach ($files as $file) {
            if (!empty($file->public_id)) {
                $params = [
                    'public_id' => $file->public_id,
                    'timestamp' => $timestamp,
                ];
                ksort($params);
                $sign_string = "";
                foreach ($params as $key => $value) {
                    $sign_string .= "$key=$value&";
                }
                $sign_string = rtrim($sign_string, "&") . $apiSecret;
                $signature = sha1($sign_string);
                $url = "https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy";
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, [
                    'public_id' => $file->public_id,
                    'timestamp' => $timestamp,
                    'api_key'   => $apiKey,
                    'signature' => $signature
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $response = json_decode(curl_exec($ch), true);
                curl_close($ch);
                if (empty($response['result']) || $response['result'] !== 'ok') {
                    $errors[] = $file->public_id;
                }
            }
        }

        // Delete from database
        $builder->like('public_id', $folder . '/', 'after')->delete();

        if (count($errors) === 0) {
            return $this->response->setJSON([
                'status' => 'success',
                'token' => csrf_hash()
            ]);
        } else {
            return $this->response->setJSON([
                'status' => 'partial',
                'message' => 'Some files could not be deleted from Cloudinary',
                'errors' => $errors,
                'token' => csrf_hash()
            ]);
        }
    }

    private array $galleryColumns = [];

    private function getCloudinaryConfig(): array
    {
        return [
            'cloudName' => 'dik33xzef',
            'apiKey' => '561229386672246',
            'apiSecret' => 'hkjnNoLn0PwITfBszyy6nTGQoYs',
        ];
    }

    private function buildCloudinarySignedDownloadUrl(string $publicId, string $format): string
    {
        $cfg = $this->getCloudinaryConfig();
        $timestamp = time();

        $params = [
            'format' => $format,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
            'type' => 'upload',
        ];
        ksort($params);

        // Cloudinary signatures must use unescaped key=value pairs.
        $signatureParts = [];
        foreach ($params as $key => $value) {
            $signatureParts[] = $key . '=' . $value;
        }
        $toSign = implode('&', $signatureParts);
        $signature = sha1($toSign . $cfg['apiSecret']);

        $query = $params;
        $query['signature'] = $signature;
        $query['api_key'] = $cfg['apiKey'];

        return 'https://api.cloudinary.com/v1_1/' . $cfg['cloudName'] . '/image/download?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private function getGalleryTableBuilder()
    {
        $dbConfig = config('Database');
        $defaultParams = $dbConfig->default;

        try {
            $defaultDb = \Config\Database::connect();
            if ($defaultDb->tableExists('gallery_designs')) {
                return $defaultDb->table('gallery_designs');
            }
        } catch (\Throwable $e) {
            // Fallback to schema discovery below when default DB is invalid.
        }

        $serverParams = $defaultParams;
        $serverParams['database'] = '';
        $serverDb = \Config\Database::connect($serverParams, false);

        $query = $serverDb->query(
            "SELECT TABLE_SCHEMA FROM information_schema.tables WHERE TABLE_NAME = 'gallery_designs' LIMIT 1"
        );
        $row = $query->getRowArray();

        if (!$row || empty($row['TABLE_SCHEMA'])) {
            throw new \RuntimeException('Could not locate gallery_designs table in any database schema.');
        }

        $galleryParams = $defaultParams;
        $galleryParams['database'] = $row['TABLE_SCHEMA'];
        $galleryDb = \Config\Database::connect($galleryParams, false);

        return $galleryDb->table('gallery_designs');
    }

    private function getGalleryTableColumns(): array
    {
        if ($this->galleryColumns !== []) {
            return $this->galleryColumns;
        }

        $builder = $this->getGalleryTableBuilder();
        $db = $builder->db();
        $fields = $db->getFieldNames('gallery_designs');

        $this->galleryColumns = array_map(static fn ($field) => strtolower((string) $field), $fields);
        return $this->galleryColumns;
    }

    private function resolveUploaderUserId(): ?int
    {
        $session = session();

        $candidates = [
            $session->get('user_id'),
            $session->get('id'),
            $session->get('uid'),
        ];

        foreach ($candidates as $candidate) {
            if (is_numeric($candidate) && (int) $candidate > 0) {
                return (int) $candidate;
            }
        }

        $defaultDb = \Config\Database::connect();
        if (!$defaultDb->tableExists('users_tbl')) {
            return null;
        }

        $adminRow = $defaultDb->table('users_tbl')
            ->select('user_id')
            ->where('role_id', 1)
            ->orderBy('user_id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!empty($adminRow['user_id']) && is_numeric($adminRow['user_id'])) {
            return (int) $adminRow['user_id'];
        }

        $anyUserRow = $defaultDb->table('users_tbl')
            ->select('user_id')
            ->orderBy('user_id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!empty($anyUserRow['user_id']) && is_numeric($anyUserRow['user_id'])) {
            return (int) $anyUserRow['user_id'];
        }

        return null;
    }

    public function files() {
        try {
            $builder = $this->getGalleryTableBuilder();
        } catch (\Throwable $e) {
            return $this->respond([
                'files' => [],
                'summary' => [
                    'totalImages' => 0,
                    'storageBytes' => 0,
                    'categories' => 0,
                    'thisMonth' => 0,
                ],
                'error' => $e->getMessage(),
            ], 500);
        }
        
        // Fetch all records ordered by newest first
        $files = $builder->orderBy('created_at', 'DESC')->get()->getResult();

        return $this->response->setJSON([
            'files' => $files,
            'summary' => [
                'totalImages' => count($files),
                'storageBytes' => array_sum(array_column($files, 'bytes')),
                'categories' => 1, // Adjust if you have categories
                'thisMonth' => count($files) 
            ]
        ]);
    }

    public function save_to_db() {
        
        /** @var \CodeIgniter\HTTP\IncomingRequest $request */
        $request = $this->request;
        // Now Intelephense will recognize getJSON()
        $json = $request->getJSON(true);

        if (empty($json)) {
            return $this->response->setJSON([
                'status' => 'error', 
                'message' => 'No data received',
                'token' => csrf_hash() // Return token even on error
            ]);
        }

        try {
            $builder = $this->getGalleryTableBuilder();
            $columns = $this->getGalleryTableColumns();
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
                'token' => csrf_hash(),
            ]);
        }

        $items = isset($json['image_url']) ? [$json] : $json;
        $insertData = [];
        $resolvedUserId = $this->resolveUploaderUserId();

        foreach ($items as $item) {
            if (empty($item['image_url']) || empty($item['public_id'])) {
                continue;
            }

            $row = [];

            if (in_array('filename', $columns, true)) {
                $row['filename'] = $item['filename'] ?? 'Untitled';
            }

            if (in_array('image_url', $columns, true)) {
                $row['image_url'] = $item['image_url'];
            }

            if (in_array('public_id', $columns, true)) {
                $row['public_id'] = $item['public_id'];
            }

            if (in_array('format', $columns, true)) {
                $row['format'] = $item['format'] ?? 'jpg';
            }

            if (in_array('bytes', $columns, true)) {
                $row['bytes'] = $item['bytes'] ?? 0;
            }

            if (in_array('customer_name', $columns, true)) {
                $row['customer_name'] = 'Admin Upload';
            }

            if (in_array('user_id', $columns, true) && !array_key_exists('user_id', $row)) {
                if ($resolvedUserId === null) {
                    return $this->response->setJSON([
                        'status' => 'error',
                        'message' => 'No valid uploader user found. Please create an admin account first.',
                        'token' => csrf_hash(),
                    ]);
                }

                $row['user_id'] = $resolvedUserId;
            }

            if ($row !== []) {
                $insertData[] = $row;
            }
        }

        if ($insertData === []) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'No valid upload items to save.',
                'token' => csrf_hash(),
            ]);
        }

        if ($builder->insertBatch($insertData)) {
            return $this->response->setJSON([
                'status' => 'success', 
                'count'  => count($insertData),
                'token'  => csrf_hash() // <--- NEW FRESH TOKEN
            ]);
        }

        $dbError = $builder->db()->error();
        $dbMessage = is_array($dbError) ? ($dbError['message'] ?? '') : '';

        // Return the full error for debugging
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Database insert failed: ' . $dbMessage,
            'token'  => csrf_hash(),
            'debug_insert_data' => $insertData,
            'debug_columns' => $columns,
        ]);
    }

public function delete($id = null)
    {
        // Always ensure a token is returned even on early errors
        if (!$id) {
            return $this->response->setJSON([
                'status' => 'error', 
                'message' => 'No ID provided',
                'token'  => csrf_hash()
            ]);
        }

        try {
            $builder = $this->getGalleryTableBuilder();
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
                'token' => csrf_hash(),
            ]);
        }
        
        // 1. Get file details first
        $file = $builder->where('id', $id)->get()->getRow();

        if ($file && !empty($file->public_id)) {
            $cfg = $this->getCloudinaryConfig();
            $cloudName = $cfg['cloudName'];
            $apiKey = $cfg['apiKey'];
            $apiSecret = $cfg['apiSecret'];
            $timestamp = time();
            
            // 2. Optimized Signature Generation
            // Cloudinary expects: parameter1=value1&parameter2=value2SECRET
            $params = [
                'public_id' => $file->public_id,
                'timestamp' => $timestamp,
            ];
            ksort($params);

            $sign_string = "";
            foreach ($params as $key => $value) {
                $sign_string .= "$key=$value&";
            }
            $sign_string = rtrim($sign_string, "&") . $apiSecret;
            $signature = sha1($sign_string);

            // 3. API Call
            $url = "https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy";
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'public_id' => $file->public_id,
                'timestamp' => $timestamp,
                'api_key'   => $apiKey,
                'signature' => $signature
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $response = json_decode(curl_exec($ch), true); // Decode to check result
            curl_close($ch);
            
            // Log for your own debugging if needed
            // log_message('debug', 'Cloudinary result: ' . json_encode($response));
        }

        // 4. Delete from local database (printopia_database)
        if ($builder->where('id', $id)->delete()) {
            return $this->response->setJSON([
                'status' => 'success',
                'token'  => csrf_hash() 
            ]);
        }

        return $this->response->setJSON([
            'status' => 'error', 
            'message' => 'Database delete failed',
            'token'  => csrf_hash()
        ]);
    }

    public function open($id = null)
    {
        if (!$id) {
            return redirect()->back();
        }

        try {
            $builder = $this->getGalleryTableBuilder();
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $file = $builder->where('id', $id)->get()->getRow();
        if (!$file) {
            return redirect()->back()->with('error', 'File not found.');
        }

        $format = strtolower((string) ($file->format ?? ''));
        $fileUrl = trim((string) ($file->image_url ?? ''));
        $publicId = trim((string) ($file->public_id ?? ''));

        if ($format === 'pdf' && $publicId !== '') {
            $signedUrl = $this->buildCloudinarySignedDownloadUrl($publicId, 'pdf');
            return redirect()->to($signedUrl);
        }

        if ($fileUrl !== '') {
            return redirect()->to($fileUrl);
        }

        return redirect()->back()->with('error', 'File URL is missing.');
    }
}