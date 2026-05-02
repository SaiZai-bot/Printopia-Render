<?php
namespace App\Controllers;

class Index extends BaseController {
    public function index() {
        $data = array(
            'title' => 'Printopia - Custom Design Prints'
        );

        return view('landing_view', $data);
    }

    public function customPrints() {
        $data = array(
            'title' => 'Custom Prints - Printopia'
        );

        return view('products/custom_prints_view', $data);
    }

    public function paperPrints() { 
        $data = array(
            'title' => 'Paper Prints - Printopia'
        );

        return view('products/paper_prints_view', $data);
    }

}
?>