<?php

namespace App\Controllers;

use App\Models\order_model;
use CodeIgniter\Controller;

class Orders extends Controller
{
    public function custom_order()
    {
        $data['title'] = "Custom Prints";
        return view('products/custom_prints_view', $data);
    }
    public function paper_prints()
    {
        $data['title'] = "Paper Prints";
        return view('products/paper_prints_view', $data);
    }

    public function purchase_order_form($product)
    {
        $data['product_key'] = strtolower($product);           
        $data['product_name'] = ucwords(str_replace(['-', '_'], ' ', $product));
        $data['title'] = 'Custom ' . $data['product_name'] . ' Purchase Order Form';

        return view('purchase_order_form_view', $data);
    }

    public function submit_custom($product = null)
    {
        try {
            $db = \Config\Database::connect();
            $orderModel = new order_model();
            
            // 1. Validation & File Check
            $projectTitle = $this->request->getPost('project_title');
            $designInfo = $this->request->getPost('design_info');
            $files = $this->request->getFileMultiple('design_files') ?? [];
            $hasValidFile = ! empty($files) && isset($files[0]) && $files[0]->isValid();

            if (empty($projectTitle) || (! $hasValidFile && empty($designInfo))) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Missing project title or design data.']);
            }

            // 2. Upload to Cloudinary
            $uploadedUrls = [];
            $cloudinaryName = "dik33xzef";
            $uploadPreset = "ml_default"; 

            foreach ($files as $file) {
                if ($file && $file->isValid() && ! $file->hasMoved()) {
                    $mimeType = strtolower((string) $file->getMimeType());
                    $extension = strtolower((string) $file->getClientExtension());

                    if (in_array($mimeType, ['application/json', 'text/plain'], true) || $extension === 'json') {
                        $storedName = $file->getRandomName();
                        $file->move(WRITEPATH . 'uploads', $storedName);
                        $uploadedUrls[] = 'uploads/' . $storedName;
                        continue;
                    }

                    $url = $this->uploadToCloudinary($file->getRealPath(), $cloudinaryName, $uploadPreset);
                    if ($url) {
                        $uploadedUrls[] = $url;
                    }
                }
            }

            if (empty($uploadedUrls) && ! empty($designInfo)) {
                $uploadedUrls[] = $designInfo;
            }

            // 3. Prepare Order Data
            $dbData = [
                'user_id'           => session()->get('user_id') ?? 1,
                'order_name'        => $projectTitle, 
                'order_type'        => $this->request->getPost('project_type') ?: ($product ?: 'custom-order'),
                'material_type'     => $this->request->getPost('material_type'),
                'description'       => $this->request->getPost('description'),
                'delivery_method'   => $this->request->getPost('delivery'),
                'quantity'          => (int)$this->request->getPost('quantity'),
                'order_date'        => date('Y-m-d'),
                'image_file'        => implode(',', $uploadedUrls),
                'order_status_id'   => 1, // Status: Pending
                'payment_status_id' => 1, // Status: Unpaid
                'product_id'        => null,
                '3D_design_id'      => null,
                'internal_notes'    => 'Deadline: ' . $this->request->getPost('deadline'),
            ];

            // 4. Save to order_tbl
            if ($orderModel->insert($dbData)) {
                
                // 5. THE CLONE: Save to gallery_designs using Query Builder
                $builder = $db->table('gallery_designs');

                foreach ($uploadedUrls as $fileUrl) {
                    $galleryData = [
                        'filename'      => $projectTitle . " (Custom)", // Maps to your 'filename' column
                        'image_url'     => $fileUrl,                  // Maps to your 'image_url' column
                        'user_id'       => session()->get('user_id') ?? 1,
                        'customer_name' => session()->get('username') ?? 'Guest', // Uses session name or 'Guest'
                        'format'        => strtolower(pathinfo($fileUrl, PATHINFO_EXTENSION)), // Gets jpg, png, etc.
                        'created_at'    => date('Y-m-d H:i:s'),
                        // You can leave public_id and bytes as null/default if you aren't tracking them yet
                    ];
                    $builder->insert($galleryData);
                }
                return $this->response->setJSON(['status' => 'success']);
            }

            return $this->response->setJSON(['status' => 'error', 'message' => 'Failed to save order.']);

        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'System Error: ' . $e->getMessage()
            ]);
        }
    }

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

    private function getFileType($url) {
        $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) return 'image';
        if (in_array($ext, ['glb', 'gltf', 'obj', 'stl'])) return '3d';
        return 'document';
    }
}