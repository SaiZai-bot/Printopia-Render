<style>
    /* SEARCH BAR STYLING */
    .search-container {
        background: #fff;
        padding: 15px;
        border: 1px solid #f0f4f8;
        border-radius: 10px;
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
    }

    .search-input {
        flex: 1;
        padding: 10px 15px;
        border: 1px solid #dbe3f2;
        border-radius: 6px;
        outline: none;
    }

    /* FOLDER GRID (Admin-style consistency) */
    .folder-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); /* Reduced min-width */
        gap: 20px;
    }

    .folder-card {
        border: 1px solid #e2eaf8;
        border-radius: 12px;
        background: #fff;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: 0.3s;
        max-width: 320px; /* Prevents the card from becoming too "fat" */
    }

    .folder-card:hover {
        box-shadow: 0 8px 25px rgba(0,0,0,0.05);
    }

    .folder-thumb {
        width: 100%;
        aspect-ratio: 16 / 9; /* Changed from 1/1 to be more compact */
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        border-bottom: 1px solid #f1f5f9;
    }

    /* Badge styling for "15 FILES" */
    .badge-row {
        display: flex;
        gap: 5px;
        margin-top: 8px;
    }

    .badge {
        font-size: 0.65rem;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 4px;
        text-transform: uppercase;
    }

    .badge-folder { background: #fff4e5; color: #b45309; }
    .badge-count { background: #f1f5f9; color: #475569; }

    .folder-body {
        padding: 15px;
        flex-grow: 1;
    }

    .folder-title {
        font-weight: 700;
        color: #1e293b;
        font-size: 0.95rem;
        word-break: break-all;
        line-height: 1.4;
    }

    .folder-btn {
        width: 100%;
        border: none;
        padding: 12px;
        background: #8b2323; /* Matching your screenshot's dark red */
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
    }

    .folder-btn:hover { background: #6b1b1b; }

    /* MODAL & FILE CARDS */
    .folder-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.5);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }

    .folder-modal-box {
        width: min(900px, 95%);
        max-height: 85vh;
        background: #fff;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
    }

    .folder-modal-head {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .folder-files {
        padding: 20px;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 15px;
        overflow-y: auto;
        background: #f8fafc;
    }

    /* FILE CARD REFACTORED */
    .file-card {
        background: #fff;
        border: 1px solid #e2eaf8;
        border-radius: 8px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .file-thumb-box {
        width: 100%;
        aspect-ratio: 1/1;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .file-thumb-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .file-info {
        padding: 10px;
        border-top: 1px solid #f1f5f9;
    }

    .file-name {
        font-size: 0.75rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .file-actions {
        display: flex;
        gap: 5px;
    }

    .file-open-btn {
        flex: 1;
        background: #fff;
        border: 1px solid #dbe3f2;
        padding: 5px;
        border-radius: 4px;
        font-size: 0.7rem;
        font-weight: 700;
        cursor: pointer;
    }

    .file-del-btn {
        background: #ff5c5c;
        color: white;
        border: none;
        padding: 5px 8px;
        border-radius: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }

</style>

<article class="panel">
    <h3 style="margin-bottom:15px;">My Project Designs</h3>

    <!-- SEARCH BAR -->
    <div class="search-container">
        <input type="text" id="orderSearch" class="search-input" placeholder="🔍 Search by Order ID (e.g. 59)..." onkeyup="filterOrders()">
    </div>

    <div class="folder-grid" id="folderGrid">
        <?php foreach ($orders as $order): ?>
            <div class="folder-card" data-id="<?= $order['order_id'] ?>">
                <div class="folder-thumb">
                    <!-- Icon placeholder like your screenshot -->
                    <img src="<?= base_url('assets/img/folder_placeholder.png') ?>" style="width: 50px; opacity: 0.2;">
                </div>

                <div class="folder-body">
                    <div class="folder-title">
                        Order #<?= $order['order_id'] ?>
                    </div>
                    
                    <div class="badge-row">
                        <span class="badge badge-folder">📁 FOLDER</span>
                        <span class="badge badge-count"><?= count($order['files']) ?> FILES</span>
                    </div>
                </div>

                <button class="folder-btn"
                    onclick='openFolder(<?= $order["order_id"] ?>, <?= json_encode($order["files"]) ?>)'>
                    Open Folder
                </button>
            </div>
        <?php endforeach; ?>
    </div>
</article>

<!-- MODAL REMAINING THE SAME -->
<div id="folderModal" class="folder-modal">
    <div class="folder-modal-box">
        <div class="folder-modal-head">
            <strong id="folderTitle">Folder</strong>
            <div style="display:flex; gap:8px;">
                <button class="upload-btn" id="uploadBtn" style="background:#8b2323; color:#fff; border:none; padding:8px 15px; border-radius:5px; cursor:pointer;">+ Upload Images</button>
                <button class="close-btn" onclick="closeFolder()" style="border:none; background:none; font-size:20px; cursor:pointer;">✕</button>
            </div>
        </div>
        <div id="folderFiles" class="folder-files"></div>
    </div>
</div>

<!-- Custom Delete Confirmation Modal -->
<div id="deleteModal" class="folder-modal" style="background: rgba(0,0,0,0.7);">
    <div class="folder-modal-box" style="width: 350px; text-align: center; padding: 20px;">
        <h3 style="color: #1e293b;">Confirm Delete</h3>
        <p style="color: #64748b; margin: 15px 0;">Are you sure you want to remove this design? This cannot be undone.</p>
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button id="confirmDeleteBtn" style="background: #ff5c5c; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 700;">Delete</button>
            <button onclick="closeDeleteModal()" style="background: #e2eaf8; color: #1e293b; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 700;">Cancel</button>
        </div>
    </div>
</div>

<script src="https://widget.cloudinary.com/v2.0/global/all.js"></script>
<script>
    let currentOrderId = null;
    let fileToDelete = null;

    // SEARCH FILTER LOGIC
    function filterOrders() {
        const input = document.getElementById('orderSearch').value.toLowerCase();
        const cards = document.querySelectorAll('.folder-card');

        cards.forEach(card => {
            const orderId = card.getAttribute('data-id').toString();
            if (orderId.includes(input)) {
                card.style.display = "flex";
            } else {
                card.style.display = "none";
            }
        });
    }

    function openFolder(orderId, files) {
        currentOrderId = orderId;

        document.getElementById('folderModal').style.display = 'flex';
        document.getElementById('folderTitle').innerText = "Order #" + orderId;

        const box = document.getElementById('folderFiles');
        box.innerHTML = "";

        if (!files || files.length === 0) {
            box.innerHTML = "<p style='padding:20px; color:#64748b;'>No designs found in this folder.</p>";
            return;
        }

        files.forEach(file => {
            // Handle PDF placeholder like in your screenshot
            const isPdf = file.format === 'pdf' || file.image_url.endsWith('.pdf');
            const displayImg = isPdf 
                ? `<div style="font-weight:800; color:#475569; font-size:0.8rem;">PDF FILE</div>`
                : `<img src="${file.image_url}">`;

            box.innerHTML += `
                <div class="file-card">
                    <div class="file-thumb-box">
                        ${displayImg}
                    </div>
                    <div class="file-info">
                        <div class="file-name" title="${file.filename}">${file.filename}</div>
                        <div class="file-actions">
                            <button class="file-open-btn" onclick="window.open('${file.image_url}', '_blank')">Open</button>
                            <button class="file-del-btn" onclick="deleteFile(${file.id})">
                                <i class="fa fa-trash"></i> 🗑️
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
    }

    function closeFolder() {
        document.getElementById('folderModal').style.display = 'none';
    }

    document.getElementById('uploadBtn').onclick = function () {
        const userId = "<?= session()->get('user_id') ?>";
        const name = "<?= session()->get('user_name') ?>";
        const safe = name.toLowerCase().replace(/[^a-z0-9]/g,'_');

        const widget = cloudinary.createUploadWidget({
            cloudName: 'dik33xzef',
            uploadPreset: 'ml_default',
            folder: `customers/${safe}_${userId}/order_${currentOrderId}`,
            multiple: true
        }, async (err, res) => {
            if (!err && res && res.event === "success") {
                const form = new FormData();
                // ADD CSRF TOKEN HERE - This is usually why fetch POST fails in CI4
                form.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>'); 
                
                form.append('order_id', currentOrderId);
                form.append('filename', res.info.original_filename);
                form.append('image_url', res.info.secure_url);
                form.append('public_id', res.info.public_id);
                form.append('format', res.info.format);
                form.append('bytes', res.info.bytes);

                try {
                    const response = await fetch("<?= base_url('designs/save_info') ?>", {
                        method: "POST",
                        body: form
                    });

                    const data = await response.json();

                    if (data.status === "success") {
                        // Pass the ID from the database so delete works on new items
                        addFileToUI(res.info, data.id); 
                    } else {
                        alert("Error saving to database: " + (data.message || "Unknown error"));
                    }
                } catch (error) {
                    console.error("Upload Error:", error);
                }
            }
        });

        widget.open();
    };

    function deleteFile(id) {
        fileToDelete = id;
        document.getElementById('deleteModal').style.display = 'flex';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        fileToDelete = null;
    }

    document.getElementById('confirmDeleteBtn').onclick = async function() {
        if (!fileToDelete) return;
        
        const form = new FormData();
        form.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        try {
            const res = await fetch("<?= base_url('designs/delete/') ?>" + fileToDelete, {
                method: "POST",
                body: form
            });
            const data = await res.json();

            if (data.status === "success") {
                document.querySelectorAll('.file-card').forEach(card => {
                    if (card.innerHTML.includes(fileToDelete)) {
                        card.remove();
                    }
                });
                closeDeleteModal();
            }
        } catch (err) {
            console.error(err);
        }
    };

    function addFileToUI(info, newId) {
        const box = document.getElementById('folderFiles');
        
        // Remove the "No designs found" message if it exists
        if (box.querySelector('p')) box.innerHTML = "";

        const el = document.createElement('div');
        el.className = "file-card";

        const isPdf = info.format === 'pdf' || info.secure_url.endsWith('.pdf');
        const displayImg = isPdf 
            ? `<div style="font-weight:800; color:#475569; font-size:0.8rem;">PDF FILE</div>`
            : `<img src="${info.secure_url}">`;

        el.innerHTML = `
            <div class="file-thumb-box">
                ${displayImg}
            </div>
            <div class="file-info">
                <div class="file-name" title="${info.original_filename}">${info.original_filename}</div>
                <div class="file-actions">
                    <button class="file-open-btn" onclick="window.open('${info.secure_url}', '_blank')">Open</button>
                    <button class="file-del-btn" onclick="deleteFile(${newId})">
                        <i class="fa fa-trash"></i> 🗑️
                    </button>
                </div>
            </div>
        `;

        box.prepend(el);
    }
</script>