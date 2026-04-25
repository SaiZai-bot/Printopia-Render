<?php

namespace App\Controllers;

use App\Models\order_model;
use CodeIgniter\Controller;

class Orders extends Controller
{
    public function custom_order()
    {
        $data['title'] = "Custom Prints";
        return view('custom_prints_view', $data);
    }

    public function submit_custom()
    {
        try {
            $model = new \App\Models\order_model();
            
            // 1. Check if files exist BEFORE uploading to Cloudinary
            $files = $this->request->getFileMultiple('design_files');
            if (empty($files) || !$files[0]->isValid()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'No valid files uploaded.']);
            }

            $uploadedUrls = [];
            $cloudinaryName = "dik33xzef";
            $uploadPreset = "ml_default"; 

            foreach ($files as $file) {
                if ($file->isValid() && !$file->hasMoved()) {
                    $url = $this->uploadToCloudinary($file->getRealPath(), $cloudinaryName, $uploadPreset);
                    if ($url) {
                        $uploadedUrls[] = $url;
                    }
                }
            }

            // 2. Prepare Data
            $dbData = [
                'user_id'           => session()->get('user_id') ?? 1,
                'order_name'        => $this->request->getPost('project_title'), 
                'order_type'        => $this->request->getPost('project_type'),
                'material_type'     => $this->request->getPost('material_type'),
                'description'       => $this->request->getPost('description'),
                'delivery_method'   => $this->request->getPost('delivery'),
                'quantity'          => (int)$this->request->getPost('quantity'),
                'order_date'        => date('Y-m-d'),
                'image_file'        => implode(',', $uploadedUrls),
                'order_status_id'   => 1, 
                'payment_status_id' => 1,
                'product_id'        => null,
                '3D_design_id'      => null, // This is the likely culprit
                'internal_notes'    => 'Deadline: ' . $this->request->getPost('deadline'),
            ];

            // 3. The Database Insert
            if ($model->insert($dbData)) {
                return $this->response->setJSON(['status' => 'success']);
            } else {
                // This grabs database errors if the insert fails but doesn't "crash"
                return $this->response->setJSON([
                    'status' => 'error', 
                    'message' => 'DB Error: ' . json_encode($model->errors())
                ]);
            }

        } catch (\Exception $e) {
            // This catches the "Silent Death" and sends it to your F12 tab
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Server Crash: ' . $e->getMessage()
            ]);
        }
    }

    // Native PHP CURL function to avoid using Composer SDK
    private function uploadToCloudinary($filePath, $cloudName, $preset)
    {
        $url = "https://api.cloudinary.com/v1_1/{$cloudName}/image/upload";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'file' => new \CURLFile($filePath),
            'upload_preset' => $preset
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        
        $result = json_decode($response, true);
        return $result['secure_url'] ?? null;
    }
}