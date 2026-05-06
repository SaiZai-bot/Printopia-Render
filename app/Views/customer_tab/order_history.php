<style>
    .order-history {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* HEADER */
    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .order-header h3 {
        margin: 0;
        font-size: 1.3rem;
        color: #1a2b5f;
    }

    .order-header p {
        margin: 2px 0 0;
        font-size: 0.8rem;
        color: #64748b;
    }

    .order-count {
        background: #eef4ff;
        color: #1e40af;
        font-weight: 700;
        font-size: 0.75rem;
        padding: 6px 12px;
        border-radius: 20px;
    }

    /* CARD */
    .order-card {
        background: #fff;
        border: 1px solid #dbe3f1;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 10px 20px rgba(16,34,79,0.05);
    }

    /* TABLE HEAD */
    .order-table-head {
        display: grid;
        grid-template-columns: 70px 2fr 130px 120px 130px 60px;
        padding: 14px 18px;
        background: linear-gradient(135deg, #f5f8ff, #eef3ff);
        font-size: 0.7rem;
        font-weight: 700;
        color: #3d5480;
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    /* ROW */
    .order-item {
        display: grid;
        grid-template-columns: 70px 2fr 130px 120px 130px 60px;
        padding: 16px 18px;
        align-items: center;
        border-top: 1px solid #eef2f7;
        transition: all 0.2s ease;
    }

    .order-item:hover {
        background: #f8fbff;
        transform: translateY(-1px);
    }

    /* CELLS */
    .order-id {
        font-family: monospace;
        color: #94a3b8;
        font-weight: 600;
    }

    .order-project strong {
        display: block;
        color: #1e293b;
        font-size: 0.95rem;
    }

    .order-project small {
        color: #94a3b8;
        font-size: 0.75rem;
        text-transform: capitalize;
    }

    .order-price {
        font-weight: 700;
        color: #1e293b;
    }

    .order-date {
        color: #64748b;
        font-size: 0.85rem;
    }

    /* STATUS */
    .status {
        padding: 5px 10px;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 800;
    }

    .status.pending { background: #fef3c7; color: #92400e; }
    .status.processing { background: #e0f2fe; color: #075985; }
    .status.completed { background: #dcfce7; color: #166534; }
    .status.cancelled { background: #fee2e2; color: #991b1b; }

    /* BUTTON */
    .order-action button {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid #dbe3f1;
        background: #fff;
        cursor: pointer;
        font-size: 0.85rem;
        transition: all 0.2s;
    }

    .order-action button:hover {
        border-color: #1e91d6;
        color: #1e91d6;
        background: #f0f9ff;
    }

    /* EMPTY */
    .order-empty {
        text-align: center;
        padding: 70px 20px;
        color: #94a3b8;
    }

    .order-empty div {
        font-size: 2.5rem;
        margin-bottom: 10px;
    }

    .order-toolbar {
    display: flex;
    gap: 10px;
    margin-bottom: 10px;
}

    .order-toolbar input,
    .order-toolbar select {
        padding: 8px 10px;
        border: 1px solid #dbe3f1;
        border-radius: 8px;
        font-size: 0.8rem;
    }

    .order-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 12px;
        margin-top: 12px;
    }

    .order-pagination button {
        padding: 6px 12px;
        border: 1px solid #dbe3f1;
        background: #fff;
        border-radius: 6px;
        cursor: pointer;
    }

    .order-pagination button:hover {
        background: #f1f5f9;
    }

    /* Spinner Animation */
    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .loader-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9); /* Slightly more opaque to hide the form */
        display: none; 
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border-radius: 16px;
        z-index: 9999; /* Higher than form inputs */
    }

    .modal-content-wrapper {
        position: relative; /* This is crucial for absolute positioning to work */
        background: #fff;
        padding: 30px;
        border-radius: 16px;
        width: 450px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    .spinner {
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #1e91d6;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin-bottom: 10px;
    }

    .loading-text {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1e293b;
    }
</style>

<article class="order-history">
    <div class="order-header">
        <div>
            <h3>My Order History</h3>
            <p>Track and manage your previous orders</p>
        </div>
        <span class="order-count">
            <?= count($orderHistory) ?> orders
        </span>
    </div>

    <div class="order-toolbar">
        <input type="text" id="orderSearch" placeholder="Search orders...">

        <select id="orderFilter">
            <option value="all">All Status</option>
            <option value="Pending">Pending</option>
            <option value="Processing">Processing</option>
            <option value="Completed">Completed</option>
            <option value="Cancelled">Cancelled</option>
        </select>
    </div>

    <div class="order-card">
        <!-- HEADER -->
        <div class="order-table-head">
            <span>ID</span>
            <span>Project</span>
            <span>Status</span>
            <span>Total</span>
            <span>Date</span>
            <span></span>
        </div>

        <!-- BODY -->
        <div class="order-table-body">
            <?php if (!empty($orderHistory)): ?>
                <?php foreach ($orderHistory as $order): ?>

                    <?php
                        $statusName = strtolower($order['order_status_name'] ?? 'pending');

                        $statusClass = match($statusName) {
                            'pending' => 'pending',
                            'processing' => 'processing',
                            'completed' => 'completed',
                            'cancelled' => 'cancelled',
                            default => 'pending'
                        };
                    ?>

                    <div class="order-item">

                        <!-- ID -->
                        <div class="order-id">
                            #<?= esc($order['order_id']) ?>
                        </div>

                        <!-- PROJECT -->
                        <div class="order-project">
                            <strong><?= esc($order['order_name'] ?: 'Untitled Project') ?></strong>
                            <small><?= esc($order['order_type'] ?? 'General Order') ?></small>
                        </div>

                        <!-- STATUS -->
                        <div>
                            <span class="status <?= $statusClass ?>">
                                <?= ucfirst($statusName) ?>
                            </span>
                        </div>

                        <!-- PRICE -->
                        <div class="order-price">
                            ₱<?= number_format($order['total_price'] ?? 0, 2) ?>
                        </div>

                        <!-- DATE -->
                        <div class="order-date">
                            <?= date('M d, Y', strtotime($order['order_date'])) ?>
                        </div>

                        <!-- ACTION -->
                        <div class="order-action">
                            <button class="edit-order-btn"
                                data-id="<?= $order['order_id'] ?>"
                                data-name="<?= esc($order['order_name']) ?>"
                                data-desc="<?= esc($order['description'] ?? '') ?>">
                                ✎
                            </button>
                        </div>

                    </div>

                <?php endforeach; ?>
            <?php else: ?>
                <div class="order-empty">
                    <div>📦</div>
                    <p>No order history yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="order-pagination">
        <button id="prevPage">Prev</button>
        <span id="pageInfo">Page 1</span>
        <button id="nextPage">Next</button>
    </div>
</article>

<!-- Modal for Editing (Keep your original script) -->
<div id="editOrderModal" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; background:rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); align-items:center; justify-content:center;">
    
    <!-- This wrapper is now the reference for the loader -->
    <div class="modal-content-wrapper">
        
        <!-- The Loader Overlay is now inside the wrapper -->
        <div id="modalLoader" class="loader-overlay">
            <div class="spinner"></div>
            <div class="loading-text">Updating Order...</div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h4 style="margin:0; color:#1e293b; font-size:1.25rem;">Edit Order</h4>
            <button onclick="closeEditModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:1.2rem;">&times;</button>
        </div>

        <form id="editOrderForm">
            <!-- ... keep your existing form inputs here ... -->
            <input type="hidden" id="edit_order_id" name="order_id">
            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#64748b; margin-bottom:8px; text-transform:uppercase;">Project Name</label>
                <input type="text" id="edit_order_name" name="order_name" style="width:100%; padding:12px; border:1px solid #e2e8f0; border-radius:8px; outline:none; font-size:0.95rem;">
            </div>
            <div style="margin-bottom:25px;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:#64748b; margin-bottom:8px; text-transform:uppercase;">Description / Instructions</label>
                <textarea id="edit_order_desc" name="description" style="width:100%; padding:12px; border:1px solid #e2e8f0; border-radius:8px; height:120px; outline:none; font-size:0.95rem; resize:none;"></textarea>
            </div>
            <div style="display:flex; gap:12px;">
                <button type="button" onclick="closeEditModal()" style="flex:1; padding:12px; border-radius:8px; border:1px solid #e2e8f0; background:#f8fafc; color:#64748b; font-weight:600; cursor:pointer;">Cancel</button>
                <button type="submit" style="flex:2; padding:12px; border-radius:8px; border:none; background:#1e91d6; color:#fff; font-weight:600; cursor:pointer; box-shadow: 0 4px 6px -1px rgba(30, 145, 214, 0.3);">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Logic remains identical to your original code
    const modal = document.getElementById('editOrderModal');
    document.querySelectorAll('.edit-order-btn').forEach(btn => {
        btn.onclick = function() {
            document.getElementById('edit_order_id').value = this.dataset.id;
            document.getElementById('edit_order_name').value = this.dataset.name;
            document.getElementById('edit_order_desc').value = this.dataset.desc;
            modal.style.display = 'flex';
        }
    });
    function closeEditModal() { modal.style.display = 'none'; }
    document.getElementById('editOrderForm').onsubmit = async function(e) {
        e.preventDefault();
        
        // 1. Show the loading overlay
        const loader = document.getElementById('modalLoader');
        loader.style.display = 'flex';

        const formData = new FormData(this);
        const csrfToken = '<?= csrf_hash() ?>';
        const csrfHeader = '<?= csrf_header() ?>';

        try {
            const response = await fetch('<?= site_url('customer/update_order') ?>', {
                method: 'POST',
                body: formData,
                headers: { 
                    'X-Requested-With': 'XMLHttpRequest',
                    [csrfHeader]: csrfToken
                }
            });

            const res = await response.json();
            
            if(res.status === 'success') {
                // No need to hide loader, the page will refresh
                location.reload();
            } else {
                // 2. Hide loader if there is a validation/logic error
                loader.style.display = 'none';
                alert(res.message);
            }
        } catch (error) {
            // 3. Hide loader if there is a network error
            loader.style.display = 'none';
            console.error('Error:', error);
            alert('An error occurred while updating the order.');
        }
    };

    const rows = Array.from(document.querySelectorAll('.order-item'));

    let currentPage = 1;
    const rowsPerPage = 5;

    function renderTable() {
        const search = document.getElementById('orderSearch').value.toLowerCase();
        const filter = document.getElementById('orderFilter').value;

        let filtered = rows.filter(row => {
            const text = row.innerText.toLowerCase();
            const status = row.querySelector('.status').innerText;

            const matchSearch = text.includes(search);
            const matchFilter = (filter === 'all' || status === filter);

            return matchSearch && matchFilter;
        });

        const start = (currentPage - 1) * rowsPerPage;
        const paginated = filtered.slice(start, start + rowsPerPage);

        rows.forEach(r => r.style.display = 'none');
        paginated.forEach(r => r.style.display = 'grid');

        // update page info
        const totalPages = Math.ceil(filtered.length / rowsPerPage) || 1;
        document.getElementById('pageInfo').innerText = `Page ${currentPage} of ${totalPages}`;

        document.getElementById('prevPage').disabled = currentPage === 1;
        document.getElementById('nextPage').disabled = currentPage === totalPages;
    }

    // EVENTS
    document.getElementById('orderSearch').addEventListener('input', () => {
        currentPage = 1;
        renderTable();
    });

    document.getElementById('orderFilter').addEventListener('change', () => {
        currentPage = 1;
        renderTable();
    });

    document.getElementById('prevPage').onclick = () => {
        currentPage--;
        renderTable();
    };

    document.getElementById('nextPage').onclick = () => {
        currentPage++;
        renderTable();
    };

    // INIT
    renderTable();
</script>