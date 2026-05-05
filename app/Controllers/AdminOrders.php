<?php

namespace App\Controllers;

use App\Models\order_model;
use CodeIgniter\HTTP\ResponseInterface;

class AdminOrders extends BaseController
{
    protected $orderModel;
    protected $db;

    public function __construct()
    {
        $this->orderModel = new order_model();
        $this->db = \Config\Database::connect();
    }

    public function list(): ResponseInterface
    {
        try {
            $orderStatusRows = $this->db->table('order_status_tbl')->orderBy('order_status_id', 'ASC')->get()->getResultArray();
            $paymentRows = $this->db->table('payment_tbl')->orderBy('payment_status_id', 'ASC')->get()->getResultArray();

            $orders = $this->orderModel->orderBy('order_date', 'DESC')->findAll();

            log_message('info', 'AdminOrders::list fetched ' . count($orders) . ' orders');

            $userIds = array_values(array_filter(array_unique(array_map(function ($o) { return $o['user_id'] ?? null; }, $orders))));
            $users = [];
            if (!empty($userIds)) {
                // Try multiple possible user table names
                $tables = $this->db->listTables();
                $userTableName = null;
                foreach (['user_tbl', 'users_tbl', 'users', 'user'] as $tableName) {
                    if (in_array($tableName, $tables)) {
                        $userTableName = $tableName;
                        break;
                    }
                }
                
                if ($userTableName) {
                    $users = $this->db->table($userTableName)->whereIn('user_id', $userIds)->get()->getResultArray();
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'order_status_rows' => $orderStatusRows,
                'payment_rows' => $paymentRows,
                'orders' => $orders,
                'users' => $users
            ]);
        } catch (\Exception $e) {
            log_message('error', 'AdminOrders::list error: ' . $e->getMessage() . ' | ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function update(): ResponseInterface
    {
        try {
            $payload = $this->request->getJSON(true) ?? $this->request->getPost();
            if (empty($payload) || empty($payload['order_id'])) {
                return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Missing order_id']);
            }

            $orderId = $payload['order_id'];
            $updateData = $payload['data'] ?? $payload;
            unset($updateData['order_id']);

            $ok = $this->orderModel->update($orderId, $updateData);
            if ($ok === false) {
                $err = $this->orderModel->errors();
                log_message('error', 'AdminOrders::update failed: ' . json_encode($err));
                return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'DB update failed', 'error' => $err]);
            }

            return $this->response->setJSON(['success' => true]);
        } catch (\Exception $e) {
            log_message('error', 'AdminOrders::update exception: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
