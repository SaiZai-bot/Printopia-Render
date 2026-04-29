<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId = $session->get('user_id');
        $roleId = (int) ($session->get('role_id') ?? 0);
        $roleKey = strtolower(trim((string) ($session->get('role_key') ?? '')));

        if (!empty($userId) && ($roleId === 1 || $roleKey === 'admin')) {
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
                    'message' => 'Unauthorized. Admin access is required.',
                ]);
        }

        return redirect()->to('/login');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
