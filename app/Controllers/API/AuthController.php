<?php
namespace App\Controllers\Api;

use App\Models\User_model;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\RESTful\ResourceController;
use Firebase\JWT\JWT;

class AuthController extends ResourceController
{
    protected $modelName = User_model::class;
    protected $format = 'json';
    private $key;

    public function __construct()
    {
        $this->key = getenv('JWT_SECRET');
    }

    public function register()
    {
        $request = $this->request;
        $data = [];
        if ($request instanceof IncomingRequest) {
            $data = $request->getJSON(true) ?? $request->getPost();
        }

            if (
                empty($data['first_name']) ||
                empty($data['last_name']) ||
                empty($data['email']) ||
                empty($data['phone_number']) ||
                empty($data['password'])
            ) {
                return $this->fail("All fields are required");
            }
            unset($data['confirm_password']); // Remove confirm_password from validation

        if(strlen($data['password']) < 6){
            return $this->fail("Password must be at least 6 characters");
        }

        $existing = $this->model->where('email', $data['email'])->first();
        if ($existing) return $this->fail("Email already registered");

        log_message('debug', 'REACHED INSERT STEP');

        $result = $this->model->insert([ // palitan fields for Fname Lname cannot be null
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? '',
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'password'   => password_hash($data['password'], PASSWORD_DEFAULT),
            'phone_number' => $data['phone_number'],
            'role_id' => 3,
            'date_created' => date('Y-m-d H:i:s'),
            'date_updated' => date('Y-m-d H:i:s'),
        ]);

        if (!$result) {
            return $this->respond([
                'MODEL_ERRORS' => $this->model->errors(),
                'DB_ERROR'     => db_connect()->error()
            ]);
        }

        return $this->respond([
            'status' => 'success',
            'message' => 'User registered successfully'
        ]);

    }

    public function showSignupForm()
    {
        $data = ['title' => 'Sign Up - Printopia'];

        echo view('include/head_view', $data);
        echo view('include/nav_view');
        echo view('logins/signup_view');
        echo view('include/foot_view');
    }

    public function login()
    {
        $request = $this->request;
        $data = [];
        if ($request instanceof IncomingRequest) {
            $data = $request->getJSON(true) ?? $request->getPost();
        }

        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->fail("Email and password required");
        }

        $user = $this->model->where('email', $data['email'])->first();

        if (!$user || !password_verify($data['password'], $user['password'])) {
            return $this->failUnauthorized("Invalid email or password");
        }

        $payload = [
            'iss' => base_url(),
            'aud' => base_url(),
            'iat' => time(),
            'exp' => time() + 86400,
            'uid' => $user['user_id'],
        ];

        $jwt = JWT::encode($payload, $this->key, 'HS256');

        $roleKey = $this->resolveRoleKey($user);
        $normalizedRoleId = $this->roleKeyToId($roleKey);

        $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($fullName === '') {
            $fullName = (string) ($user['email'] ?? 'User');
        }

        $session = session();
        $session->regenerate();
        $session->set([
            'is_logged_in' => true,
            'user_id' => $user['user_id'],
            'user_name' => $fullName,
            'email' => $user['email'],
            'role_id' => $normalizedRoleId,
            'role_key' => $roleKey,
        ]);

        // Default redirect
        $redirectUrl = base_url('dashboard');

        if ($roleKey === 'admin') {
            $redirectUrl = base_url('admin');
        } elseif ($roleKey === 'employee') {
            $redirectUrl = base_url('employee');
        }

        return $this->respond([
            'status' => 'success',
            'token' => $jwt,
            'redirect' => $redirectUrl,
            'user' => [
                'id' => $user['user_id'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'role_id' => $normalizedRoleId,
                'role' => $roleKey,
                'raw_role_id' => $user['role_id'] ?? null,
            ]
        ]);
    }

    private function resolveRoleKey(array $user): string
    {
        $rawRole = $user['role_id'] ?? $user['role'] ?? $user['account_type'] ?? null;

        if (is_numeric($rawRole)) {
            $roleId = (int) $rawRole;
            if ($roleId === 1) {
                return 'admin';
            }

            if ($roleId === 2) {
                return 'employee';
            }

            return 'customer';
        }

        $roleText = strtolower(trim((string) $rawRole));

        if (in_array($roleText, ['admin', 'administrator', 'superadmin', 'super admin'], true)) {
            return 'admin';
        }

        if (in_array($roleText, ['employee', 'staff', 'worker'], true)) {
            return 'employee';
        }

        return 'customer';
    }

    private function roleKeyToId(string $roleKey): int
    {
        if ($roleKey === 'admin') {
            return 1;
        }

        if ($roleKey === 'employee') {
            return 2;
        }

        return 3;
    }

    public function logout()
    {
        $session = session();
        $session->destroy();

        return redirect()->to('/login');
    }

        public function showLoginform()
    {
        $data = ['title' => 'Sign Up - Printopia'];

        echo view('include/head_view', $data);
        echo view('include/nav_view');
        echo view('logins/login_view');
        echo view('include/foot_view');
    }

}