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
        
        // Ensure this session key matches your login logic
        $userName = session()->get('user_name') ?? 'Guest';

        $data['designs'] = $db->table('gallery_designs')
                              ->where('customer_name', $userName)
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
        $userName = session()->get('user_name') ?? 'Guest';

        // Security: Only allow users to delete their own designs
        $design = $db->table('gallery_designs')
                    ->where('id', $id)
                    ->where('customer_name', $userName)
                    ->get()
                    ->getRowArray();

        if ($design) {
            // We delete the record from Supabase
            $db->table('gallery_designs')->where('id', $id)->delete();
            return $this->response->setJSON(['status' => 'success']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Design not found or unauthorized.']);
    }
}