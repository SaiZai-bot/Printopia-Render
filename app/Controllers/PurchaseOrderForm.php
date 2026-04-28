<?php
namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\order_model;

class PurchaseOrderForm extends Controller
{
    public function index()
    {
        return view('purchase_order_form_view');
    }

    public function submit()
    {
        require_once(APPPATH . 'Helpers/supabase_helper.php');
        $request = service('request');
        $orderModel = new order_model();

        $projectTitle = $request->getPost('projectTitle');
        $materialType = $request->getPost('materialType');
        $quantity = $request->getPost('quantity');
        $deadline = $request->getPost('deadline');
        $delivery = $request->getPost('delivery');
        $payment = $request->getPost('payment');
        $description = $request->getPost('description');
        $designInfo = $request->getPost('design_info');

        // Save to database (order_tbl)
        $data = [
            'order_name' => $projectTitle,
            'material_type' => $materialType,
            'quantity' => $quantity,
            'order_date' => date('Y-m-d'),
            'delivery_method' => $delivery,
            'description' => $description,
            'installments' => $payment,
            'order_status_id' => 1,
            '3d_design_id' => $designInfo,
            'deadline' => $deadline
        ];
        $orderModel->insert($data);

        // Send to Supabase
        $supabaseData = [
            'order_name' => $projectTitle,
            'material_type' => $materialType,
            'quantity' => $quantity,
            'order_date' => date('Y-m-d'),
            'delivery_method' => $delivery,
            'description' => $description,
            'installments' => $payment,
            'order_status_id' => 1,
            'design_info' => $designInfo,
            'deadline' => $deadline
        ];
        $success = sendToSupabase($supabaseData);

        return $this->response->setJSON(['status' => $success ? 'success' : 'error']);
    }
}
