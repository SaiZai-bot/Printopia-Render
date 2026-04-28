<?php
// Helper for Supabase REST API insert
function sendToSupabase($orderData) {
    $supabaseUrl = 'https://minktbutnmxwcinfxwpa.supabase.co/rest/v1/orders';
    $supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs';
    $ch = curl_init($supabaseUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'apikey: ' . $supabaseKey,
        'Authorization: Bearer ' . $supabaseKey
    ]);
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $httpCode === 201 || $httpCode === 200;
}
