<?php
    namespace App\Services;

    use App\Models\User_Model;

    class SupabaseAPI {
        protected $usermodel;

        public function __construct() {
            $this->usermodel = new User_Model();
        }

        public function updateUserProfile($id, $data) {
            $updateData = [
                'first_name' => $data['first_name'] ?? '',
                'middle_name' => $data['middle_name'] ?? '',
                'last_name' => $data['last_name'] ?? '',
                'phone_number' => $data['phone_number'] ?? '',
                'email' => $data['email'] ?? '',
            ];
            if (!empty($data['password'])) {
                $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            $this->usermodel->update($id, $updateData);

            return $this->usermodel->find($id);
        }

        public function getUserbyEmail($email) {
            return $this->usermodel->where('email', $email)->first();
        }
    }
