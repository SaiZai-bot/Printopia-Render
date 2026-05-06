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

        // Email validation
        $email = trim($data['email'] ?? '');
        $emailPattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        if (!preg_match($emailPattern, $email)) {
            return $this->respond([
                'status' => 'error',
                'message' => "Invalid email format"
            ], 400);
        }
        
        // Philippine and International mobile number validation:
        // Example: +639123456789
        $phone = trim($data['phone_number'] ?? '');
        $phonePattern = '/^\+\d{11,15}$/';

        if (!is_string($phone) || !preg_match($phonePattern, $phone)) {
            return $this->respond([
                'status' => 'error',
                'message' => "Mobile number must be in 10 digits and should not start with 0. Format: 9123456789"
            ], 400);
        }

        // Password policy: min 8 chars, at least one uppercase, one lowercase,
        // one digit, and one special char among ! @ # $
        $password = $data['password'] ?? '';
        $pwdPattern = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[!@#$]).{8,}$/';
        if (!is_string($password) || !preg_match($pwdPattern, $password)) {
        return $this->respond([
            'status' => 'error',
            'message' => "Password must be at least 8 characters, include uppercase, lowercase, digit, and special char (! @ # $)"
        ], 400);        
        }

        $existing = $this->model->where('email', $data['email'])->first();
        if ($existing) return $this->respond([
            'status' => 'error',
            'message' => "Email already registered"
        ], 400);

        log_message('debug', 'REACHED INSERT STEP');

        $result = $this->model->insert([ // palitan fields for Fname Lname cannot be null
            'first_name' => trim($data['first_name']),
            'middle_name' => trim($data['middle_name'] ?? ''),
            'last_name'  => trim($data['last_name']),
            'email'      => trim($data['email']),
            'password'   => password_hash($data['password'], PASSWORD_DEFAULT),
            'phone_number' => trim($data['phone_number']),
            'role_id' => 3, // 3 is Customers, 2 is Employee, 1 is Admin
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

        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '' || $password === '') {
            return $this->fail("Email and password required");
        }

        // Cache-backed lockout: 5 failed attempts => 2 minute lock
        $cache = \Config\Services::cache();
        $failKey = "login_fail:" . $email;
        $lockKey = "login_lock:" . $email;

        // If locked, reject early
        $lockedUntil = $cache->get($lockKey);
        if ($lockedUntil) {
            $remaining = (int) $lockedUntil - time();
            if ($remaining > 0) {
                return $this->failForbidden("Account temporarily locked. Try again in {$remaining} seconds.");
            }
            // Lock expired, remove
            $cache->delete($lockKey);
        }

        $user = $this->model->getUserWithRoleByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            // increment failure counter (2 minute window)
            $failCount = (int) ($cache->get($failKey) ?? 0);
            $failCount++;
            if ($failCount >= 5) {
                // set lock for 2 minutes
                $cache->delete($failKey);
                $cache->save($lockKey, time() + 120, 120);
                return $this->failForbidden("Account locked due to too many failed attempts. Try again in 120 seconds.");
            }

            // save updated fail count with 2-minute TTL
            $cache->save($failKey, $failCount, 120);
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

        $db = db_connect();
        $dbHost = (string) ($db->hostname ?? '');
        $dbName = (string) ($db->database ?? '');
        $dbPlatform = method_exists($db, 'getPlatform') ? (string) $db->getPlatform() : '';
        $isSupabase = stripos($dbHost, 'supabase') !== false || stripos($dbName, 'postgres') !== false;

        log_message(
            'info',
            'Login DB check: host={host}, database={database}, platform={platform}, supabase={supabase}, email={email}',
            [
                'host' => $dbHost,
                'database' => $dbName,
                'platform' => $dbPlatform,
                'supabase' => $isSupabase ? 'yes' : 'no',
                'email' => $data['email'],
            ]
        );

        $roleKey = $this->resolveRoleKey($user);
        $roleId = $this->roleKeyToId($roleKey);
        $userName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));

        session()->set([
            'user_id' => $user['user_id'],
            'user_name' => $userName !== '' ? $userName : ($user['first_name'] ?? $user['email']),
            'username' => $userName !== '' ? $userName : ($user['first_name'] ?? $user['email']),
            'email' => $user['email'],
            'role_id' => $roleId,
            'role_key' => $roleKey,
            'role_name' => $user['role_type_name'] ?? $roleKey,
        ]);

        if ($roleId === 1) {
            $redirectUrl = '/printopia/admin';
        } elseif ($roleId === 2) {
            $redirectUrl = '/printopia/employee';
        } else {
            $redirectUrl = '/printopia/customer/dashboard';
        }


        return $this->respond([
            'status' => 'success',
            'token' => $jwt,
            'redirect' => $redirectUrl,
            'debug' => [
                'hostname' => $dbHost,
                'database' => $dbName,
                'platform' => $dbPlatform,
                'is_supabase' => $isSupabase,
                'email' => $data['email']
            ],
            'user' => [
                'id' => $user['user_id'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'middle_name' => $user['middle_name'] ?? '',
                'last_name' => $user['last_name'],
                'phone_number' => $user['phone_number'] ?? '',
                'role_id' => $user['role_id'] ?? NULL,
                'role_name' => $user['role_type_name'] ?? NULL
            ]
        ]);
    }

    private function resolveRoleKey(array $user): string
    {
        $rawRole = $user['role_id'] ?? $user['role'] ?? $user['account_type'] ?? null;

        if (is_numeric($rawRole)) {
            $roleId = (int) $rawRole;
            if ($roleId === 1 || $roleId === "1") { // Treat role_id 3 as admin for backward compatibility
                return 'admin';
            }

            if ($roleId === 2 || $roleId === "2") { // Treat role_id 3 as employee for backward compatibility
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