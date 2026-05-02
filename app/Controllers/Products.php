<?php
namespace App\Controllers;

class Products extends BaseController {
    public function index() {
        $data = array(
            'title' => 'Printopia - Products'
        );

        return view('product_view', $data);
    }
    public function customMug() { 
        $data = array(
            'title' => 'Custom Mugs - Printopia'
        );

        return view('products/custom_mug_view', $data);
    }
}
?>
