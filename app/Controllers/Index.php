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

    private function renderProductStudio(string $title, string $productKey, string $productLabel, string $viewName = 'products/custom_product_view') {
        return view($viewName, [
            'title' => $title,
            'product_key' => $productKey,
            'product_title' => $productLabel,
        ]);
    }

    public function customTshirt() {
        return $this->renderProductStudio('Custom T-Shirts - Printopia', 'tshirt', 'Custom T-Shirt');
    }

    public function customPlaque() {
        return $this->renderProductStudio('Custom Plaques - Printopia', 'plaque', 'Custom Plaque', 'products/custom_plaque_view');
    }

    public function customTotebag() {
        return view('products/custom_totebag_view', [
            'title' => 'Custom Tote Bags - Printopia',
            'product_key' => 'totebag',
            'product_title' => 'Custom Tote Bag',
        ]);
    }

    public function customPoster() {
        return $this->renderProductStudio('Custom Posters - Printopia', 'poster', 'Custom Poster', 'products/custom_poster_view');
    }

    public function customPen() {
        return $this->renderProductStudio('Custom Pens - Printopia', 'pen', 'Custom Pen');
    }

    public function customTrophy() {
        return $this->renderProductStudio('Custom Trophies - Printopia', 'trophy', 'Custom Trophy');
    }

}
?>