<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Designs extends Controller
{
    /**
     * Note: We removed the Cloudinary Configuration and Construct
     * because the JavaScript Widget handles the connection now. 
     * This prevents the Composer "stream" errors.
     */

    public function index()
    {
        $db = \Config\Database::connect();
        
        // Use user_id for a reliable filter
        $userId = session()->get('user_id');

        $data['designs'] = $db->table('gallery_designs')
                            ->where('user_id', $userId) // Changed from customer_name
                            ->orderBy('created_at', 'DESC')
                            ->get()
                            ->getResultArray();

        return view('customer_tab/my_designs', $data);
    }

    /**
     * Saves information received from the Cloudinary JS Widget
     */
    public function save_info()
    {
        $db = \Config\Database::connect();
        
        // We try to get the ID, but we don't block the code if it's missing
        $userId = session()->get('user_id'); 

        $dbData = [
            'user_id'       => $userId ?: null, // If no ID, set as NULL in DB
            'filename'      => $this->request->getPost('filename'),
            'image_url'     => $this->request->getPost('image_url'),
            'public_id'     => $this->request->getPost('public_id'),
            'format'        => $this->request->getPost('format'),
            // If not logged in, we label them as 'Guest'
            'customer_name' => session()->get('user_name') ?? 'Guest', 
            'bytes'         => (int)$this->request->getPost('bytes'),
            'created_at'    => date('Y-m-d H:i:s')
        ];

        if ($db->table('gallery_designs')->insert($dbData)) {
            return $this->response->setJSON(['status' => 'success']);
        }
        
        return $this->response->setJSON(['status' => 'error', 'message' => 'Database rejected the guest upload.']);
    }

    public function delete($id)
    {
        $db = \Config\Database::connect();
        $userId = session()->get('user_id'); // Get the unique ID

        // 1. Find the design using ID and User ID for security
        $design = $db->table('gallery_designs')
                    ->where('id', $id)
                    ->where('user_id', $userId) // Changed from customer_name
                    ->get()
                    ->getRowArray();

        if ($design) {
            $publicId = $design['public_id'];

            // 2. Delete from Cloudinary
            $this->deleteFromCloudinary($publicId);

            // 3. Delete from Supabase
            $db->table('gallery_designs')->where('id', $id)->delete();
            
            return $this->response->setJSON(['status' => 'success']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Design not found.']);
    }

    /**
     * Helper function to handle Cloudinary deletion via API
     */
    private function deleteFromCloudinary($publicId) {
        $cloudName = 'dik33xzef';
        $apiKey    = '561229386672246';
        $apiSecret = 'hkjnNoLn0PwITfBszyy6nTGQoYs';
        $timestamp = time();

        // Cloudinary requires a signature for deletions
        $signature = sha1("public_id=$publicId&timestamp=$timestamp$apiSecret");

        $url = "https://api.cloudinary.com/v1_1/$cloudName/image/destroy";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
            'api_key'   => $apiKey,
            'signature' => $signature
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch);
        curl_close($ch);
    }
}