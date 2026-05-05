<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class DebugOrders extends BaseController
{
    public function check(): ResponseInterface
    {
        try {
            $db = \Config\Database::connect();

            // Check if tables exist
            $tables = $db->listTables();
            $hasOrderTable = in_array('order_tbl', $tables);
            $hasStatusTable = in_array('order_status_tbl', $tables);

            // Count records
            $orderCount = $db->table('order_tbl')->countAllResults();
            $statusCount = $db->table('order_status_tbl')->countAllResults();
            $paymentCount = $db->table('payment_tbl')->countAllResults();

            // Sample orders
            $sampleOrders = $db->table('order_tbl')->limit(5)->get()->getResultArray();

            return $this->response->setJSON([
                'success' => true,
                'tables' => [
                    'order_tbl_exists' => $hasOrderTable,
                    'order_status_tbl_exists' => $hasStatusTable,
                ],
                'counts' => [
                    'orders' => $orderCount,
                    'statuses' => $statusCount,
                    'payments' => $paymentCount,
                ],
                'sample_orders' => $sampleOrders
            ]);
        } catch (\Exception $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
