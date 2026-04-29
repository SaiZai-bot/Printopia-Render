<?php
namespace App\Controllers;

use App\Models\User_model;

class Employee extends BaseController {
    public function index() {
        $employeeName = trim((string) (session()->get('user_name') ?? ''));
        $employeeRole = trim((string) (session()->get('role_name') ?? 'Employee'));

        $email = trim((string) (session()->get('email') ?? ''));
        if ($email !== '') {
            try {
                $userModel = new User_model();
                $user = $userModel->getUserWithRoleByEmail($email);

                if (is_array($user)) {
                    $fullName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
                    if ($fullName !== '') {
                        $employeeName = $fullName;
                    }

                    $employeeRole = trim((string) ($user['role_type_name'] ?? $employeeRole));
                }
            } catch (\Throwable $error) {
                // Fall back to the session values when the user lookup is unavailable.
            }
        }

        $data = array(
            'title' => 'Printopia - Employee Dashboard'
            , 'employeeName' => $employeeName !== '' ? $employeeName : 'Employee User'
            , 'employeeRole' => $employeeRole !== '' ? $employeeRole : 'Employee'
        );

        return view('employee_tab/index', $data);
    }
}
?>