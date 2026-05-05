<?php

namespace App\Controllers;

class Customer extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $userId = session()->get('user_id'); 

        // ===============================
        // USER INFO
        // ===============================
        $user = $db->table('users_tbl')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        $displayName = (!empty($user['first_name'])) 
            ? $user['first_name'] . ' ' . $user['last_name'] 
            : (session()->get('user_name') ?? 'Guest');

        // ===============================
        // ORDERS (FOLDERS SOURCE)
        // ===============================
        $ordersRaw = $db->table('order_tbl')
            ->where('user_id', $userId)
            ->orderBy('order_date', 'DESC')
            ->get()
            ->getResultArray();

        // ===============================
        // DESIGNS (FILES INSIDE FOLDERS)
        // ===============================
        $designs = $db->table('gallery_designs')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        // ===============================
        // MAP DESIGNS TO ORDERS
        // ===============================
        $designMap = [];

        foreach ($designs as $d) {
            if (!isset($d['order_id'])) continue;
            $designMap[$d['order_id']][] = $d;
        }

        // ===============================
        // BUILD FOLDER STRUCTURE
        // ===============================
        $orders = [];

        foreach ($ordersRaw as $order) {

            $oid = $order['order_id'] ?? $order['id'] ?? null;
            if (!$oid) continue;

            $orders[] = [
                'order_id'   => $oid,
                'order_date' => $order['order_date'] ?? date('Y-m-d'),
                'files'      => $designMap[$oid] ?? []
            ];
        }

        // ===============================
        // DATA SENT TO VIEW
        // ===============================
        $data = [
            'title'        => 'Customer Dashboard | Printopia',
            'orderCount'   => count($orders),
            'designCount'  => count($designs),
            'notifCount'   => 0,

            // 🔥 IMPORTANT: THIS FIXES YOUR EMPTY FOLDERS
            'orders'       => $orders,

            'designs'      => $designs,

            'username'     => $displayName,
            'first_name'   => $user['first_name'] ?? '',
            'middle_name'  => $user['middle_name'] ?? '',
            'last_name'    => $user['last_name'] ?? '',
            'email'        => $user['email'] ?? '',
            'phone_number' => $user['phone_number'] ?? ''
        ];

        return view('customer_view', $data);
    }

    public function update_settings()
    {
        if (!$this->request->isAJAX()) return redirect()->to('/customer');

        $db = \Config\Database::connect();
        $userId = session()->get('user_id');

        $data = [
            'first_name'   => $this->request->getPost('first_name'),
            'middle_name'  => $this->request->getPost('middle_name'),
            'last_name'    => $this->request->getPost('last_name'),
            'email'        => $this->request->getPost('email'),
            'phone_number' => $this->request->getPost('phone_number'),
            'date_updated' => date('Y-m-d')
        ];

        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($db->table('users_tbl')->where('user_id', $userId)->update($data)) {

            session()->set('user_name', $data['first_name'] . ' ' . $data['last_name']);

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Profile updated successfully!'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Unable to save changes.'
        ]);
    }
}