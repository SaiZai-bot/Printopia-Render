<?php
namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\order_model;

class PurchaseOrderForm extends Controller
{
    public function viewform()
    {
        $data = array(
            'title' => 'Purchase Order Form - Products'
        );
        return view('purchase_order_form_view', $data);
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

        $data = [
            'user_id' => 1, // TODO: Replace with actual user ID
            'product_id' => 1, // TODO: Replace with actual product ID
            '3d_design_id' => 1, // TODO: Replace with actual design ID or logic
            'discount_id' => 0,
            'transaction_id' => 0,
            'order_name' => $projectTitle,
            'order_type' => 'custom',
            'material_type' => $materialType,
            'description' => $description,
            'delivery_method' => $delivery,
            'address' => '',
            'image_file' => '',
            'internal_notes' => '',
            'installments' => $payment,
            'order_date' => date('Y-m-d'),
            'total_price' => 0,
            'quantity' => $quantity,
            'order_status_id' => 1,
            'payment_status_id' => 1
        ];

        $dbResult = $orderModel->insert($data);
        $dbError = $orderModel->errors();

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

        return $this->response->setJSON([
            'status' => $success ? 'success' : 'error',
            'dbResult' => $dbResult,
            'dbError' => $dbError,
            'supabase' => $success
        ]);
    }
}