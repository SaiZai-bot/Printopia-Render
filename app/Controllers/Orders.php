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
            $hasValidFile = !empty($files) && isset($files[0]) && $files[0]->isValid();

            if (empty($projectTitle) || (!$hasValidFile && empty($designInfo))) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Missing project title or design data.']);
            }

            // 2. Upload to Cloudinary
            $uploadedUrls = [];
            $cloudinaryMetadata = [];
            $cloudinaryName = "dik33xzef";
            $uploadPreset = "ml_default";

            foreach ($files as $file) {
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $extension = strtolower((string) $file->getClientExtension());

                    if ($extension === 'json') {
                        $storedName = $file->getRandomName();
                        $file->move(WRITEPATH . 'uploads', $storedName);
                        $uploadedUrls[] = 'uploads/' . $storedName;
                        continue;
                    }

                    $result = $this->uploadToCloudinary($file, $cloudinaryName, $uploadPreset);

                    if ($result && isset($result['secure_url'])) {
                        $uploadedUrls[] = $result['secure_url'];
                        $cloudinaryMetadata[] = $result;
                    } else {
                        return $this->response->setJSON([
                            'status' => 'error',
                            'message' => 'Failed to upload ' . $file->getClientName() . ' to Cloudinary.'
                        ]);
                    }
                }
            }

            if (empty($uploadedUrls) && !empty($designInfo)) {
                $uploadedUrls[] = $designInfo;
            }

            $deliveryMethod = $this->request->getPost('delivery');
            $address = $this->request->getPost('address');

            // --- ADDED: DISCOUNT LOOKUP LOGIC ---
            $discountCode = $this->request->getPost('discount');
            $discountId = null;

            if (!empty($discountCode)) {
                $discountRow = $db->table('discount_tbl')
                    ->where('code', $discountCode)
                    ->get()
                    ->getRow();
                if ($discountRow) {
                    $discountId = $discountRow->discount_id;
                }
            }
            // ------------------------------------

            // 3. Prepare Order Data for order_tbl
            $dbData = [
                'user_id' => session()->get('user_id') ?? 1,
                'order_name' => $projectTitle,
                'order_type' => $this->request->getPost('project_type') ?: ($product ?: 'custom-order'),
                'material_type' => $this->request->getPost('material_type'),
                'description' => $this->request->getPost('description'),
                'delivery_method' => $deliveryMethod,
                'address' => ($deliveryMethod === 'deliver') ? $address : null,
                'discount_id' => $discountId, // CHANGED: Now uses the looked-up ID (bigint)
                'quantity' => (int) $this->request->getPost('quantity'),
                'order_date' => date('Y-m-d'),
                'image_file' => implode(',', $uploadedUrls),
                'order_status_id' => 1,
                'payment_status_id' => 1,
                'product_id' => null,
                '3D_design_id' => null,
                'internal_notes' => 'Deadline: ' . $this->request->getPost('deadline'),
            ];

            // 4. Save to order_tbl
            if ($orderModel->insert($dbData)) {

                // 5. THE CLONE: Save each design into gallery_designs
                $builder = $db->table('gallery_designs');
                $newOrderId = $orderModel->getInsertID();

                foreach ($cloudinaryMetadata as $data) {
                    $galleryData = [
                        'order_id'      => $newOrderId,
                        'filename' => $projectTitle . " (Custom)",
                        'image_url' => $data['secure_url'],
                        'public_id' => $data['public_id'],
                        'user_id' => session()->get('user_id') ?? 1,
                        'customer_name' => session()->get('username') ?? 'Guest',
                        'format' => $data['format'] ?? 'jpg',
                        'bytes' => $data['bytes'] ?? 0,
                        'created_at' => date('Y-m-d H:i:s'),
                    ];
                    $builder->insert($galleryData);
                }
                // Add this line to send a fresh token for the next attempt
                $this->response->setHeader('X-CSRF-TOKEN', csrf_hash());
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

    private function uploadToCloudinary($file, $cloudName, $preset)
    {
        $url = "https://api.cloudinary.com/v1_1/{$cloudName}/upload";

        // Create a folder path: customers/customer_name_id/
        $userName = session()->get('username') ?? 'Guest';
        $userId = session()->get('user_id') ?? '0';
        $folderPath = "customers/" . url_title($userName, '_', true) . "_{$userId}";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'file' => new \CURLFile($file->getRealPath(), $file->getMimeType(), $file->getClientName()),
            'upload_preset' => $preset,
            'folder' => $folderPath, // This creates the separate folder in Cloudinary
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $result = json_decode($response, true);
        curl_close($ch);

        if (!isset($result['secure_url'])) {
            log_message('error', 'Cloudinary Error: ' . json_encode($result));
            return null;
        }

        // Return the whole array so we can get public_id, bytes, etc.
        return $result;
    }

    private function getFileType($url)
    {
        $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']))
            return 'image';
        if (in_array($ext, ['glb', 'gltf', 'obj', 'stl']))
            return '3d';
        return 'document';
    }
}
