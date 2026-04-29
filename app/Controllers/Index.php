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

    public function customTshirt() { 
        $data = array(
            'title' => 'Custom T-Shirts - Printopia'
        );

        return view('custom_tshirt_view', $data);
    }

    public function customMug() { 
        $data = array(
            'title' => 'Custom Mugs - Printopia'
        );

        return view('products/custom_mug_view', $data);
    }

    public function customPlaque() { 
        $data = array(
            'title' => 'Custom Plaques - Printopia'
        );

        return view('custom_plaque_view', $data);
    }

    public function customTotebag() { 
        $data = array(
            'title' => 'Custom Tote Bags - Printopia'
        );

        return view('custom_totebag_view', $data);
    }

    public function customPoster() { 
        $data = array(
            'title' => 'Custom Posters - Printopia'
        );

        return view('custom_poster_view', $data);
    }
}
?>