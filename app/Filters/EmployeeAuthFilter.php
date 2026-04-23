<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class EmployeeAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId = $session->get('user_id');
        $roleId = (int) ($session->get('role_id') ?? 0);
        $roleKey = strtolower(trim((string) ($session->get('role_key') ?? '')));
        $allowedRole = in_array($roleId, [1, 2], true) || in_array($roleKey, ['admin', 'employee'], true);

        if (!empty($userId) && $allowedRole) {
            return null;
        }

        $acceptHeader = strtolower((string) $request->getHeaderLine('Accept'));
        $isAjax = $request instanceof IncomingRequest ? $request->isAJAX() : false;
        $expectsJson = $isAjax || str_contains($acceptHeader, 'application/json');

        if ($expectsJson) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized. Employee access is required.',
                ]);
        }

        return redirect()->to('/login');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
