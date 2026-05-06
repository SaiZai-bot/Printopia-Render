<?php
namespace App\Controllers\API;

use App\Services\SupabaseAPI;

use CodeIgniter\RESTful\ResourceController;

class Profile extends ResourceController {
    protected $SupabaseAPI;

    public function __construct() {
        $this->SupabaseAPI = new SupabaseAPI();
    }

// For Mobile App: Update user profile information
    public function updateProfileMobile($id)
    {
        log_message('debug', 'UPDATE PROFILE HIT: ' . $id);

        $data = $this->request->getJSON(true);

        log_message('debug', 'REQUEST DATA: ' . json_encode($data));

        $user = $this->SupabaseAPI->updateUserProfile($id, $data);

        log_message('debug', 'SUPABASE RESULT: ' . json_encode($user));

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Profile updated successfully',
            'data' => $user
        ]);
    }

}