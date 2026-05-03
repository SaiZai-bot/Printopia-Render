<style>
    .design-card {
        position: relative;
        background: white;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        transition: transform 0.2s;
    }

    .design-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }

    /* Delete Button Styling */
    .delete-btn {
        position: absolute;
        top: 8px;
        right: 8px;
        background: rgba(239, 68, 68, 0.9); /* Red */
        color: white;
        border: none;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        cursor: pointer;
        display: none; /* Hidden by default */
        align-items: center;
        justify-content: center;
        font-weight: bold;
        z-index: 10;
        transition: background 0.2s;
    }
    .design-card:hover .delete-btn { display: flex; }
    .delete-btn:hover { background: #dc2626; }

    .image-container { 
        width: 100%; 
        aspect-ratio: 1/1; 
        background: #f8fafc; /* Matches your grid empty state */
        display: flex; 
        align-items: center; 
        justify-content: center; 
        overflow: hidden; 
        border-bottom: 1px solid #e2e8f0;
    }

    .image-container img { 
        width: 100%; 
        height: 100%; 
        object-fit: contain; /* Professional look for designs */
        padding: 10px; /* Breathing room */
    }
    
    .loading-overlay {
        display: none; 
        position: fixed; 
        top: 0; left: 0; 
        width: 100%; height: 100%; 
        background: rgba(255,255,255,0.8); 
        z-index: 9999; 
        place-items: center;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
</style>

<div id="loadingOverlay" class="loading-overlay">
    <div style="text-align: center;">
        <div style="border: 4px solid #f3f3f3; border-top: 4px solid #1a2b5f; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 0 auto;"></div>
        <p id="loadingText" style="margin-top: 10px; color: #1a2b5f; font-weight: 600;">Processing...</p>
    </div>
</div>

<article class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <div>
            <h3 style="color: #1a2b5f; font-weight: 700; margin: 0;">My Designs</h3>
            <!-- Using the name from the $username variable passed from the controller -->
            <p style="font-size: 0.8rem; color: #64748b;">Gallery for <?= esc($username) ?></p>
        </div>
        <button id="uploadBtn" onclick="uploadDesign()" 
                style="background: #1a2b5f; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600;">
            + Upload New
        </button>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px;">
        <!-- Upload Placeholder -->
        <div onclick="uploadDesign()" 
            style="border: 2px dashed #cbd5e1; border-radius: 12px; aspect-ratio: 1/1; display: grid; place-items: center; color: #94a3b8; cursor: pointer; background: #f8fafc;">
            <div style="text-align: center;">
                <span style="font-size: 2rem;">+</span>
                <p>New Design</p>
            </div>
        </div>

        <?php if (!empty($designs)): ?>
            <?php foreach ($designs as $design): ?>
                <div class="design-card">
                    <button class="delete-btn" onclick="openDeleteModal(<?= $design['id'] ?>)" title="Delete Design">×</button>                    
                    <div class="image-container">
                        <!-- Cloudinary handles the image_url -->
                        <img src="<?= $design['image_url'] ?>" alt="Design" loading="lazy">
                    </div>
                    <div style="padding: 12px;">
                        <p style="font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= esc($design['filename']) ?>
                        </p>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.65rem; background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; font-weight: bold;">
                                <?= strtoupper(esc($design['format'])) ?>
                            </span>
                            <small style="font-size: 0.7rem; color: #94a3b8;"><?= date('M d', strtotime($design['created_at'])) ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column: 1/-1; text-align: center; color: #94a3b8; padding: 40px;">No designs found. Start by uploading one!</p>
        <?php endif; ?>
    </div>

    <div id="deleteModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); place-items: center;">
        <div style="background-color: white; padding: 25px; border-radius: 12px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
            <h3 style="margin-top: 0; color: #1e293b;">Delete Design?</h3>
            <p style="color: #64748b; margin-bottom: 25px;">This action cannot be undone. The file will be removed from both the gallery and the cloud.</p>
            
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button onclick="closeDeleteModal()" style="padding: 10px 20px; border-radius: 6px; border: 1px solid #cbd5e1; background: white; cursor: pointer;">Cancel</button>
                <button id="confirmDeleteBtn" style="padding: 10px 20px; border-radius: 6px; border: none; background: #ef4444; color: white; cursor: pointer; font-weight: 600;">Delete Now</button>
            </div>
        </div>
    </div>
</article>

<script src="https://upload-widget.cloudinary.com/global/all.js" type="text/javascript"></script>

<script>
    const overlay = document.getElementById('loadingOverlay');
    const loadingText = document.getElementById('loadingText');

    // Now this function calls the Cloudinary Browse window directly
    function uploadDesign() {
        const userId = <?= session()->get('user_id') ?>;
        const customerName = "<?= session()->get('user_name') ?>"; // ✅ correct key

        const safeName = customerName
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, '')
            .replace(/\s+/g, '_');

        const customerFolder = `customers/${safeName}_${userId}/designs`;

        console.log("UPLOAD FOLDER:", customerFolder); // 🔍 DEBUG

        var myWidget = cloudinary.createUploadWidget({
            cloudName: 'dik33xzef', 
            uploadPreset: 'ml_default',
            folder: customerFolder,
            multiple: false,
            clientAllowedFormats: ["png", "jpg", "jpeg"] 
        }, (error, result) => { 
            if (!error && result && result.event === "success") { 
                saveToSupabase(result.info);
            }
        });

        myWidget.open();
    }

    async function saveToSupabase(info) {
        const overlay = document.getElementById('loadingOverlay');
        const loadingText = document.getElementById('loadingText');
        
        loadingText.innerText = "Finalizing design...";
        overlay.style.display = 'grid';
        
        const formData = new FormData();
        // The widget provides info.original_filename automatically
        formData.append('filename', info.original_filename);
        formData.append('image_url', info.secure_url);
        formData.append('public_id', info.public_id);
        formData.append('format', info.format);
        formData.append('bytes', info.bytes);
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        try {
            const response = await fetch('<?= base_url('designs/save-info') ?>', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const res = await response.json();
            if (res.status === 'success') {
                window.location.reload();
            } else {
                alert("Database error: " + res.message);
                overlay.style.display = 'none';
            }
        } catch (err) {
            alert("Network error.");
            overlay.style.display = 'none';
        }
    }

    let designIdToDelete = null; // Variable to store the ID temporarily

    // 1. Function called by your delete icon/button
    function openDeleteModal(id) {
        designIdToDelete = id;
        document.getElementById('deleteModal').style.display = 'grid';
    }

    // 2. Function to hide the modal
    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        designIdToDelete = null;
    }

    // 3. The actual execution logic
    document.getElementById('confirmDeleteBtn').onclick = async function() {
        if (!designIdToDelete) return;

        const id = designIdToDelete;
        closeDeleteModal(); // Close modal immediately to show loading overlay

        const formData = new FormData();
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        loadingText.innerText = "Processing deletion...";
        overlay.style.display = 'grid';

        try {
            const response = await fetch('<?= base_url('designs/delete/') ?>' + id, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            const result = await response.json();
            if (result.status === 'success') {
                window.location.reload();
            } else {
                alert("Delete failed: " + result.message);
                overlay.style.display = 'none';
            }
        } catch (err) {
            console.error(err);
            alert("Network error.");
            overlay.style.display = 'none';
        }
    };
</script>