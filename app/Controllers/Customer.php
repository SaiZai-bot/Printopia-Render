<?php

namespace App\Controllers;

class Customer extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $userId = session()->get('user_id'); 
        
        // Always fetch fresh data to ensure refresh shows latest changes
        $user = $db->table('users_tbl')->where('user_id', $userId)->get()->getRowArray();

        // Use the DB first name/last name if available, fallback to session/Guest
        $displayName = (!empty($user['first_name'])) 
            ? $user['first_name'] . ' ' . $user['last_name'] 
            : (session()->get('user_name') ?? 'Guest');

        $designs = $db->table('gallery_designs')
                    ->where('customer_name', $displayName)
                    ->orderBy('created_at', 'DESC')
                    ->get()
                    ->getResultArray();

        $data = [
            'title'        => 'Customer Dashboard | Printopia',
            'orderCount'   => 0, 
            'designCount'  => count($designs),
            'notifCount'   => 0,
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
            // Update session so the Sidebar/Header update upon reload
            session()->set('user_name', $data['first_name'] . ' ' . $data['last_name']);
            
            return $this->response->setJSON(['status' => 'success', 'message' => 'Profile updated successfully!']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Unable to save changes.']);
    }
}