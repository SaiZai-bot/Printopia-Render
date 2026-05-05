<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class Designs extends Controller
{
    public function index()
    {
        $db = \Config\Database::connect();
        $userId = session()->get('user_id');

        // ===== DASHBOARD COUNTS (keep yours if you already have) =====
        $orderCount = $db->table('order_tbl')->where('user_id', $userId)->countAllResults();
        $designCount = $db->table('gallery_designs')->where('user_id', $userId)->countAllResults();
        $notifCount = 0; // adjust if you have notifications

        // ===== GET ORDERS =====
        $ordersRaw = $db->table('order_tbl')
            ->where('user_id', $userId)
            ->orderBy('order_date', 'DESC')
            ->get()
            ->getResultArray();

        // ===== GET DESIGNS =====
        $designs = $db->table('gallery_designs')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'ASC') // keep order inside folder stable
            ->get()
            ->getResultArray();
        $validOrders = array_column($ordersRaw, 'order_id');

        // ===== MAP DESIGNS INTO ORDERS =====
        $designMap = [];

        foreach ($designs as $d) {
            if (!in_array($d['order_id'], $validOrders)) continue;

            $designMap[$d['order_id']][] = $d;
        }

        // ===== BUILD FINAL STRUCTURE =====
        $orders = [];
        foreach ($ordersRaw as $order) {
            $oid = $order['order_id'];

            $orders[] = [
                'order_id'   => $oid,
                'order_date' => $order['order_date'],
                'files'      => $designMap[$oid] ?? []
            ];
        }

        $data = [
            'title'        => 'Customer Dashboard',
            'username'     => session()->get('user_name'),
            'orderCount'   => $orderCount,
            'designCount'  => $designCount,
            'notifCount'   => $notifCount,
            'orders'       => $orders // 🔥 THIS FIXES YOUR ERROR
        ];

        return view('customer/dashboard', $data);
    }

    public function save_info()
    {
        $db = \Config\Database::connect();
        $userId = session()->get('user_id');

        $data = [
            'user_id'       => $userId ?: null,
            'order_id'      => (int) $this->request->getPost('order_id'),
            'filename'      => $this->request->getPost('filename'),
            'image_url'     => $this->request->getPost('image_url'),
            'public_id'     => $this->request->getPost('public_id'),
            'format'        => $this->request->getPost('format'),
            'customer_name' => session()->get('user_name') ?? 'Guest',
            'bytes'         => (int)$this->request->getPost('bytes'),
            'created_at'    => date('Y-m-d H:i:s')
        ];

        $db->table('gallery_designs')->insert($data);

        return $this->response->setJSON([
            'status' => 'success',
            'id' => $db->insertID()   // ✅ THIS FIXES DELETE + UI
        ]);
    }

    public function delete($id)
    {
        $db = \Config\Database::connect();
        $userId = session()->get('user_id');

        $design = $db->table('gallery_designs')
                    ->where('id', $id)
                    ->where('user_id', $userId)
                    ->get()
                    ->getRowArray();

        if ($design) {
            $this->deleteFromCloudinary($design['public_id']);
            $db->table('gallery_designs')->where('id', $id)->delete();
            return $this->response->setJSON(['status' => 'success']);
        }

        return $this->response->setJSON(['status' => 'error']);
    }

    private function deleteFromCloudinary($publicId)
    {
        $cloudName = env('CLOUDINARY_CLOUD_NAME');
        $apiKey    = env('CLOUDINARY_API_KEY');
        $apiSecret = env('CLOUDINARY_API_SECRET');

        $timestamp = time();
        $signature = sha1("public_id=$publicId&timestamp=$timestamp$apiSecret");

        $ch = curl_init("https://api.cloudinary.com/v1_1/$cloudName/image/destroy");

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