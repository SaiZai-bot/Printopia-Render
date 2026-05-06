<?php
$viteManifestPath = ROOTPATH . 'dist/.vite/manifest.json';
$viteEntry = null;

if (is_file($viteManifestPath)) {
    $manifest = json_decode(file_get_contents($viteManifestPath), true);
    $viteEntry = $manifest['src/main.jsx'] ?? $manifest['index.html'] ?? null;
}

if (!$viteEntry) {
    $distIndex = ROOTPATH . 'dist/index.html';
    $distHtml = is_file($distIndex) ? file_get_contents($distIndex) : '';
    preg_match('/<script[^>]+src="\/printopia\/([^"]+)"/', $distHtml, $scriptMatch);
    preg_match('/<link[^>]+href="\/printopia\/([^"]+)"/', $distHtml, $styleMatch);

    $viteEntry = [
        'file' => $scriptMatch[1] ?? null,
        'css' => isset($styleMatch[1]) ? [$styleMatch[1]] : [],
    ];
}

$product_key = $product_key ?? 'mug';
$product_title = $product_title ?? 'Custom Product';
?>
<?= view('include/head_view', ['title' => $title]); ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <?php foreach (($viteEntry['css'] ?? []) as $cssFile): ?>
        <link rel="stylesheet" crossorigin href="<?= base_url('dist/' . ltrim($cssFile, '/')); ?>">
    <?php endforeach; ?>
    <style>
        :root {
            --brand-gold: #e7a821;
            --brand-navy: #10224f;
            --white: #ffffff;
            --text: #1f2430;
            --muted: #596074;
            --surface: #f2f4f9;
            --shadow: 0 10px 30px rgba(16, 34, 79, 0.12);
            --line: #e0e8f0;
        }
        body {
            margin: 0;
            font-family: "Sora", sans-serif;
            color: var(--text);
            background: linear-gradient(180deg, #f7f8fb 0%, #eef1f8 100%);
            min-height: 100vh;
        }
        .main-content {
            max-width: 100%;
            margin: 0 auto;
            padding: 40px clamp(20px, 4vw, 60px);
        }
        .page-header {
            margin-bottom: 30px;
            text-align: center;
        }
        .page-header h1 {
            font-size: clamp(1.5rem, 4vw, 2.2rem);
            font-weight: 800;
            margin-bottom: 5px;
            color: var(--brand-navy);
        }
        .page-header p {
            font-size: 0.95rem;
            color: var(--muted);
        }
        .form-card {
            background: var(--white);
            border-radius: 16px;
            padding: 30px;
            box-shadow: var(--shadow);
            max-width: 100%;
            margin: 0 auto;
        }
    </style>
    <?= view('include/nav_view', ['activePage' => 'products']); ?>

    <div id="mugdesign" data-product="<?= esc($product_key) ?>" data-product-title="<?= esc($product_title) ?>"></div>
  
    <?php if (!empty($viteEntry['file'])): ?>
        <script type="module" src="<?= base_url('dist/' . ltrim($viteEntry['file'], '/')); ?>"></script>
    <?php endif; ?>
    <?= view('include/foot_view'); ?>
