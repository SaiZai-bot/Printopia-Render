<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order Form - Printopia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            background: #fff; 
        }
        .main-content { 
            width: 60vw; 
            margin: 40px auto; 
            background: #fff; 
            border-radius: 12px; 
            box-shadow: 0 2px 16px #0001; 
            padding: 32px 36px; 
        }
        h1 { 
            font-size: 2rem; 
            font-weight: 800; 
            margin-bottom: 0.5em; 
        }
        p { 
            color: #444; 
            margin-bottom: 2em; 
        }
        label { 
            display: block; 
            margin-bottom: 1em; 
            font-weight: 600; 
            color: #1f2430; 
        }
        input[type="text"], input[type="number"], input[type="date"], select, textarea {
            width: 100%; 
            padding: 8px 10px; 
            border: 1.5px solid #bbb; 
            border-radius: 6px; 
            font-size: 1rem; 
            margin-top: 4px; 
            margin-bottom: 0.5em;
        }
        textarea { 
            min-height: 90px; 
        }
        .radio-group { 
            margin-bottom: 1.5em; 
        }
        .radio-group label { 
            display: inline-block; 
            margin-right: 18px; 
            font-weight: 500; 
        }
        button[type="submit"] {
            background: #8b1818; 
            color: #fff; 
            border: none; 
            border-radius: 6px; 
            padding: 10px 32px; 
            font-size: 1.1rem; 
            font-weight: 700; 
            margin-top: 1.5em; 
            cursor: pointer;
        }
        button[type="submit"]:hover { 
            background: #a32b2b; 
        }
    </style>
</head>
<body>
    <?= view('include/head_view', ['title' => $title]); ?>
    <?= view('include/nav_view', ['activePage' => 'products']); ?>
    <?php
    // Ensure $product_key is always defined. If the controller didn't provide it,
    // try to infer from the URI (e.g. 'custom-mug' -> 'mug'), otherwise fall back to 'mug'.
    if (! isset($product_key) || empty($product_key)) {
        $firstSeg = service('uri')->getSegment(1) ?? '';
        $product_key = preg_replace('/^custom-/', '', $firstSeg);
    }
    ?>
    <div class="main-content" id="main-content">
        <h1>Purchase Order Form</h1>
        <p>Fill in the details to complete the Order</p>
        <div class="success-message" id="successMsg" style="display:none;">
            ✓ Your order has been submitted successfully!
        </div>
        <div class="error-message" id="errorMsg" style="display:none;">
            ✗ Please fill in all required fields.
        </div>
        <form id="purchaseOrderForm" action="<?= base_url('custom-' . ($product_key) . '/purchase-order-form/submit'); ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <label>Project Title:
                <input type="text" class="form-control" name="project_title" required>
            </label>
            <label>Type of Material:
                <select class="form-select" name="material_type" required>
                    <option value="">Select</option>
                    <option value="ceramic">Ceramic</option>
                    <option value="stainless-steel">Stainless Steel</option>
                    <option value="plastic">Plastic</option>
                </select>
            </label>
            <label>Quantity:
                <input type="number" class="form-control" name="quantity" min="1" required>
            </label>
            <label>Estimated Deadline:
                <input type="date" class="form-control" name="deadline" required>
            </label>
            <div class="radio-group">
                Delivery method:
                <label><input type="radio" class="form-check-input" name="delivery" value="pickup" required> Pick up</label>
                <label><input type="radio" class="form-check-input" name="delivery" value="deliver"> Deliver</label>
            </div>
            <div class="radio-group">
                Payment method:
                <label><input type="radio" class="form-check-input" name="payment" value="cash" required> Cash</label>
                <label><input type="radio" class="form-check-input" name="payment" value="gcash"> Gcash</label>
            </div>
            <label>Detailed Description
                <textarea class="form-control" name="description" required></textarea>
            </label>
            <input type="hidden" name="project_type" value="<?= esc($product_key) ?>">
            <input type="hidden" name="design_info" id="design_info" value="">
            <input type="file" id="generatedDesignFile" name="design_files[]" accept=".glb,.gltf,.obj,.stl,.zip,.json" style="display:none;">
            <div class="form-actions">
                <button type="submit" class="btn-submit"><i class="bi bi-check-lg"></i> Submit Order</button>
            </div>
        </form>
    
    </div>
    <script>
        const productKey = '<?= esc($product_key ?? 'mug') ?>';

        function attachGeneratedFileFromString(fileContent, filename = 'design-data.json', mime = 'application/json') {
            if (!fileContent) {
                return;
            }

            const blob = new Blob([fileContent], { type: mime });
            attachGeneratedFileToInput(blob, filename, mime);
        }

        // On page load, set the hidden input with design info from localStorage
        document.addEventListener('DOMContentLoaded', function() {
            const design = localStorage.getItem(`${productKey}DesignData`) || localStorage.getItem('designData') || localStorage.getItem('mugDesignData');
            if (design) {
                document.getElementById('design_info').value = design;
            }

            const storedBase64 =
                localStorage.getItem(`${productKey}DesignFileBase64`) ||
                localStorage.getItem('designFileBase64') ||
                localStorage.getItem('mugDesignFileBase64');
            if (storedBase64) {
                const storedName =
                    localStorage.getItem(`${productKey}DesignFileName`) ||
                    localStorage.getItem('designFileName') ||
                    localStorage.getItem('mugDesignFileName') ||
                    'design.glb';
                const storedType =
                    localStorage.getItem(`${productKey}DesignFileType`) ||
                    localStorage.getItem('designFileType') ||
                    localStorage.getItem('mugDesignFileType') ||
                    'model/gltf-binary';
                const blob = base64ToBlob(storedBase64, storedType);
                attachGeneratedFileToInput(blob, storedName, storedType);
            } else if (design) {
                attachGeneratedFileFromString(design, `${productKey}-design.json`, 'application/json');
            }
        });

        function base64ToBlob(base64, mimeType) {
            const raw = atob(base64.replace(/^data:.*;base64,/, ''));
            const arr = new Uint8Array(raw.length);
            for (let i = 0; i < raw.length; i++) {
                arr[i] = raw.charCodeAt(i);
            }
            return new Blob([arr], { type: mimeType });
        }

        function attachGeneratedFileToInput(fileBlob, filename = 'design.glb', mime = 'model/gltf-binary') {
            const fileInput = document.getElementById('generatedDesignFile');
            if (!fileInput || !fileBlob) {
                return;
            }
            const generatedFile = new File([fileBlob], filename, { type: mime });
            const dt = new DataTransfer();
            dt.items.add(generatedFile);
            fileInput.files = dt.files;
        }

        window.attachGeneratedFileToInput = attachGeneratedFileToInput;

        // Robust AJAX form submission (copied and adapted from custom_prints_view)
        const form = document.getElementById('purchaseOrderForm');
        const successMsg = document.getElementById('successMsg');
        const errorMsg = document.getElementById('errorMsg');
        const submitBtn = form.querySelector('.btn-submit');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            // Validation logic
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            requiredFields.forEach(field => {
                if (field.type === 'radio') {
                    if (!form.querySelector(`input[name="${field.name}"]:checked`)) isValid = false;
                } else if (!field.value.trim()) {
                    isValid = false;
                }
            });

            if (!isValid) {
                errorMsg.style.display = 'block';
                successMsg.style.display = 'none';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

            const generatedFileInput = document.getElementById('generatedDesignFile');
            if (generatedFileInput && (!generatedFileInput.files || generatedFileInput.files.length === 0)) {
                const designInfoValue = document.getElementById('design_info')?.value;
                if (designInfoValue) {
                    attachGeneratedFileFromString(designInfoValue, `${productKey || 'design'}-design.json`, 'application/json');
                }
            }

            const formData = new FormData(form);
            const csrfInput = form.querySelector('input[name][type="hidden"]');
            if (csrfInput) {
                formData.append(csrfInput.name, csrfInput.value);
            }
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                let result;
                try {
                    result = await response.json();
                } catch {
                    result = {};
                }

                if (result.status === 'success') {
                    successMsg.style.display = 'block';
                    errorMsg.style.display = 'none';
                    form.reset();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    throw new Error(result.message || 'Server error');
                }
            } catch (err) {
                errorMsg.innerText = "✗ Error: " + err.message;
                errorMsg.style.display = 'block';
                successMsg.style.display = 'none';
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check-lg"></i> Submit Order';
            }
        });
    </script>
</body>
</html>