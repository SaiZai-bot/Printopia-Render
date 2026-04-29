<?php
namespace App\Controllers;

use CodeIgniter\Controller;
use App\Models\order_model;

class PurchaseOrderForm extends Controller
{
    public function index()
    {
        $data = array(
            'title' => 'Purchase Order Form - Products'
        );
        return view('purchase_order_form_view', $data);
    }
}
