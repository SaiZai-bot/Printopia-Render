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
    <div class="main-content" id="main-content">
        <h1>Purchase Order Form</h1>
        <p>Fill in the details to complete the Order</p>
        <form id="purchaseOrderForm" enctype="multipart/form-data">
            <label>Project Title:
                <input type="text" name="projectTitle" required>
            </label>
            <label>Type of Material:
                <select name="materialType" required>
                    <option value="">Select</option>
                    <option value="standard-paper">Ceramic</option>
                    <option value="glossy-paper">Stainless Steel</option>
                    <option value="matte-paper">Plastic</option>
                </select>
            </label>
            <label>Quantity:
                <input type="number" name="quantity" min="1" required>
            </label>
            <label>Estimated Deadline:
                <input type="date" name="deadline" required>
            </label>
            <div class="radio-group">
                Delivery method:
                <label><input type="radio" name="delivery" value="pickup" required> Pick up</label>
                <label><input type="radio" name="delivery" value="deliver"> Deliver</label>
            </div>
            <div class="radio-group">
                Payment method:
                <label><input type="radio" name="payment" value="cash" required> Cash</label>
                <label><input type="radio" name="payment" value="gcash"> Gcash</label>
            </div>
            <label>Detailed Description
                <textarea name="description" required></textarea>
            </label>
            <input type="hidden" name="design_info" id="design_info" value="">
            <button type="submit">Submit</button>
        </form>
    
    </div>
    <script>

        // On page load, set the hidden input with design info from localStorage
        document.addEventListener('DOMContentLoaded', function() {
            const design = localStorage.getItem('mugDesignData');
            if (design) {
                document.getElementById('design_info').value = design;
            }
        });

        // Submit via AJAX to order_function.php
        document.getElementById('purchaseOrderForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const response = await fetch(baseUrl + 'custom-mug/purchase-order-form/submit', {
                method: 'POST',
                body: formData
            });
            if (response.ok) {
                alert('Order submitted!');
                this.reset();
            } else {
                alert('Submission failed.');
            }
        });
    </script>
</body>
</html>