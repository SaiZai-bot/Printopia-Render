<?php
$product_key = $product_key ?? 'poster';
$product_title = $product_title ?? 'Custom Poster';
echo view('products/custom_product_view', [
    'title' => $title ?? 'Custom Posters - Printopia',
    'product_key' => $product_key,
    'product_title' => $product_title,
]);
