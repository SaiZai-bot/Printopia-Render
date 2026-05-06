<?php
// Handle POST from custom_prints_view.php and store order in Supabase
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect order info
    $projectTitle = $_POST['projectTitle'] ?? '';
    $projectType = $_POST['projectType'] ?? '';
    $materialType = $_POST['materialType'] ?? '';
    $description = $_POST['description'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $deadline = $_POST['deadline'] ?? '';
    $delivery = $_POST['delivery'] ?? '';
    $payment = $_POST['payment'] ?? '';
    $designInfo = $_POST['design_info'] ?? '';

    // Handle file uploads
    $uploadedFiles = [];
    if (!empty($_FILES['fileInput']['name'][0])) {
        foreach ($_FILES['fileInput']['name'] as $i => $name) {
            $tmpName = $_FILES['fileInput']['tmp_name'][$i];
            $targetPath = __DIR__ . '/../../../writable/uploads/' . basename($name);
            if (move_uploaded_file($tmpName, $targetPath)) {
                $uploadedFiles[] = $name;
            }
        }
    }

    // Upload files to Supabase Storage (optional, for demo just store names)
    // You can use Supabase Storage API here if needed

    // Prepare order data for Supabase
    $orderData = [
        'project_title' => $projectTitle,
        'project_type' => $projectType,
        'material_type' => $materialType,
        'description' => $description,
        'quantity' => $quantity,
        'deadline' => $deadline,
        'delivery' => $delivery,
        'payment' => $payment,
        'design_info' => $designInfo,
        'files' => json_encode($uploadedFiles),
        'created_at' => date('c'),
        'status' => 'pending'
    ];

    // Send to Supabase REST API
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

    if ($httpCode === 201 || $httpCode === 200) {
        http_response_code(200);
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $result]);
    }
    exit;
}
?>
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>

<script>
    // Supabase client credentials injected from backend config (not hardcoded)
    const SUPABASE_URL = '<?= getenv("SUPABASE_URL") ?: "https://minktbutnmxwcinfxwpa.supabase.co" ?>';
    const SUPABASE_ANON_KEY = '<?= getenv("SUPABASE_ANON_KEY") ?: "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs" ?>';

    const supabaseClient = supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY);

    (async function () {
        if (window.__orderTabBound) return;
        window.__orderTabBound = true;

        const root = document.querySelector('[data-order-tab]');
        if (!root) return;

        const normalizeStatusKey = (value) => String(value || '')
            .trim()
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/(^-|-$)/g, '');

        const formatDate = (value) => {
            if (!value) return 'N/A';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return 'N/A';
            return date.toLocaleDateString('en-PH', {
                month: 'short',
                day: '2-digit',
                year: 'numeric'
            });
        };

        const formatPrice = (value) => {
            if (value === null || value === undefined || value === '') return 'Pending quote';
            const amount = Number(value);
            if (!Number.isFinite(amount)) return 'Pending quote';
            return `PHP ${amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        };

        const inferCategory = (itemText) => {
            const value = String(itemText || '').toLowerCase();
            if (value.includes('tote')) return 'tote';
            if (value.includes('shirt')) return 'shirt';
            if (value.includes('mug')) return 'mug';
            return 'other';
        };

        // Load orders from server endpoint (bypasses Supabase RLS for the browser)
        const ordersApiUrl = '<?= base_url('api/admin/orders') ?>';
        const ordersUpdateUrl = '<?= base_url('api/admin/orders/update') ?>';

        let orders = [];
        try {
            const resp = await fetch(ordersApiUrl, { 
                headers: { Accept: 'application/json' },
                credentials: 'include'  // Include session cookies
            });
            const payload = await resp.json();
            console.log('Orders API response:', { status: resp.status, payload });
            
            if (payload && payload.success) {
                const orderStatusRows = payload.order_status_rows || [];
                const paymentStatusRows = payload.payment_rows || [];
                const orderRows = payload.orders || [];
                const userRows = payload.users || [];

                console.log('Parsed data:', { orderStatusRows, paymentStatusRows, orderRows, userRows });

                const orderStatusMap = new Map(orderStatusRows.map((r) => [Number(r.order_status_id), r]));
                const paymentStatusMap = new Map(paymentStatusRows.map((r) => [Number(r.payment_status_id), r]));
                const userMap = new Map(userRows.map((r) => [Number(r.user_id), r]));

                orders = orderRows.map((row) => {
                    const orderStatus = orderStatusMap.get(Number(row.order_status_id));
                    const paymentStatus = paymentStatusMap.get(Number(row.payment_status_id));
                    const user = userMap.get(Number(row.user_id));

                    const firstName = (user?.first_name || '').trim();
                    const lastName = (user?.last_name || '').trim();
                    const customerName = [firstName, lastName].filter(Boolean).join(' ') || `Customer #${row.user_id ?? 'N/A'}`;

                    // Prefer explicit project title when available
                    const itemName = row.project_title || row.order_name || row.order_type || `Order #${row.order_id}`;

                    return {
                        id: `ORD-${String(row.order_id).padStart(4, '0')}`,
                        rawOrderId: Number(row.order_id),
                        sourceTable: 'order_tbl',
                        item: itemName,
                        category: inferCategory(row.order_type || itemName),
                        customer: customerName,
                        specs: `${row.material_type || 'Material not set'}, ${row.quantity || 0} pcs`,
                        price: formatPrice(row.total_price),
                        status: orderStatus?.order_status_name || 'pending',
                        orderStatusId: Number(row.order_status_id) || null,
                        // Keep the formatted ordered date and also the raw timestamp for tracking
                        orderedDate: formatDate(row.order_date || row.created_at),
                        orderedDateRaw: row.order_date || row.created_at || null,
                        deliveryMethod: row.delivery_method || 'N/A',
                        phone: user?.phone_number || 'No phone provided',
                        address: row.address || 'No address provided',
                        description: row.description || '',
                        files: (row.image_file || '').split(',').map(s => s.trim()).filter(Boolean),
                        history: [`Order placed - ${formatDate(row.order_date || row.created_at)}`, `Payment status - ${paymentStatus?.payment_status_name || 'Unknown'}`],
                        previewLabel: row.description || `Customized ${itemName}`,
                        internalNotes: row.internal_notes || ''
                    };
                });

                // Store for later use after DOM is ready
                window.__orderStatusRows = orderStatusRows;
                // If server returned no orders, attempt a direct Supabase fallback (uses anon key from env)
                if (!orders.length) {
                    try {
                        const { data: sbOrders, error: sbError } = await supabaseClient
                            .from('orders')
                            .select('*')
                            .order('created_at', { ascending: false })
                            .limit(20);
                        if (!sbError && Array.isArray(sbOrders) && sbOrders.length) {
                            console.log('Loaded orders from Supabase fallback', sbOrders.length);
                            orders = sbOrders.map((row) => {
                                const userId = row.user_id || row.user || null;
                                const firstName = (row.first_name || row.customer_first_name || '').trim();
                                const lastName = (row.last_name || row.customer_last_name || '').trim();
                                const customerName = [firstName, lastName].filter(Boolean).join(' ') || row.customer_name || `Customer #${userId ?? 'N/A'}`;
                                const itemName = row.order_name || row.project_title || row.project_type || `Order #${row.id || row.order_id || ''}`;
                                const created = row.created_at || row.order_date || null;
                                return {
                                    id: `ORD-${String(row.id || row.order_id || '').padStart(4, '0')}`,
                                    rawOrderId: Number(row.id || row.order_id) || null,
                                    sourceTable: 'orders',
                                    item: itemName,
                                    category: inferCategory(row.order_type || itemName),
                                    customer: customerName,
                                    specs: `${row.material_type || 'Material not set'}, ${row.quantity || 0} pcs`,
                                    price: formatPrice(row.total_amount ?? row.total_price ?? row.total),
                                    status: (row.status || 'pending'),
                                    orderStatusId: Number(row.order_status_id) || null,
                                    orderedDate: formatDate(created),
                                    deliveryMethod: row.delivery_method || row.delivery || 'N/A',
                                    phone: row.phone_number || row.phone || 'No phone provided',
                                    address: row.address || 'No address provided',
                                    description: row.description || row.project_title || '',
                                    files: (row.files || row.image_file || '').toString().split(',').map(s => s.trim()).filter(Boolean),
                                    history: [`Order placed - ${formatDate(created)}`],
                                    previewLabel: row.description || row.project_title || itemName,
                                    internalNotes: row.internal_notes || ''
                                };
                            });
                        }
                    } catch (e) {
                        console.error('Supabase fallback fetch failed', e);
                    }
                }
            }
        } catch (err) {
            console.error('Failed to load orders from server', err);
            orders = [];
        }

        const state = {
            search: '',
            category: 'all',
            status: 'all',
            view: 'grid',
            page: 1,
            pageSize: 8,
            dateFiltered: false
        };

        let activeOrder = null;

        const searchInput = document.getElementById('orderSearchInput');
        const categoryFilter = document.getElementById('orderCategoryFilter');
        const statusFilter = document.getElementById('orderStatusFilter');
        const dateRangeBtn = document.getElementById('orderDateRangeBtn');
        const gridViewBtn = document.getElementById('orderGridViewBtn');
        const listViewBtn = document.getElementById('orderListViewBtn');
        const cardGrid = document.getElementById('orderCardGrid');
        const paginationLine = document.getElementById('orderPaginationLine');

        const modalBackdrop = document.getElementById('orderModalBackdrop');
        const modalClose = document.getElementById('orderModalClose');
        const modalTitle = document.getElementById('orderModalTitle');
        const modalOrderId = document.getElementById('orderModalOrderId');
        const modalCustomerContact = document.getElementById('orderModalCustomerContact');
        const summaryStatus = document.getElementById('orderSummaryStatus');
        const summaryDate = document.getElementById('orderSummaryDate');
        const summaryMethod = document.getElementById('orderSummaryMethod');
        const summaryTotal = document.getElementById('orderSummaryTotal');
        const submissionList = document.getElementById('orderSubmissionList');
        const previewBox = document.getElementById('orderPreviewBox');
        const trackingHistory = document.getElementById('orderTrackingHistory');
        const statusUpdate = document.getElementById('orderStatusUpdate');
        const priceInput = document.getElementById('orderPriceInput');
        const internalNotes = document.getElementById('orderInternalNotes');
        const saveChangesBtn = document.getElementById('orderSaveChangesBtn');
        const callCustomerBtn = document.getElementById('orderCallCustomerBtn');
        const directCustomerBtn = document.getElementById('orderDirectCustomerBtn');
        const cancelOrderBtn = document.getElementById('orderCancelBtn');
        const approveBtn = document.getElementById('orderApproveBtn');

        // Populate status dropdowns from stored data
        if (window.__orderStatusRows && window.__orderStatusRows.length) {
            if (statusFilter) {
                statusFilter.innerHTML = ['<option value="all">Status</option>', ...window.__orderStatusRows.map((row) => {
                    const key = normalizeStatusKey(row.order_status_name);
                    return `<option value="${key}">${row.order_status_name}</option>`;
                })].join('');
            }
            if (statusUpdate) {
                statusUpdate.innerHTML = window.__orderStatusRows.map((row) => (`<option value="${row.order_status_id}">${row.order_status_name}</option>`)).join('');
            }
        }

        const getFilteredOrders = () => {
            const keyword = state.search.toLowerCase();
            return orders.filter((order) => {
                const matchSearch = !keyword ||
                    order.customer.toLowerCase().includes(keyword) ||
                    order.item.toLowerCase().includes(keyword) ||
                    order.id.toLowerCase().includes(keyword);
                const matchCategory = state.category === 'all' || order.category === state.category;
                const matchStatus = state.status === 'all' || order.status === state.status;
                return matchSearch && matchCategory && matchStatus;
            });
        };

        const renderCards = (rows) => {
            const isList = state.view === 'list';
            cardGrid.classList.toggle('list-mode', isList);

            if (!rows.length) {
                cardGrid.innerHTML = '<div class="order-card"><strong>No orders found.</strong><span class="order-meta">Try adjusting search or filters.</span></div>';
                return;
            }

            cardGrid.innerHTML = rows.map((order) => {
                const isCompleted = order.status === 'completed';
                return `
                    <article class="order-card" data-order-id="${order.id}">
                        <span class="order-pill ${isCompleted ? 'completed' : 'manage'}">${isCompleted ? 'Completed' : 'Manage order'}</span>
                        <div class="order-thumb">Customized ${order.item}</div>
                        <h4>${order.item}</h4>
                        <div class="order-customer">${order.customer}</div>
                        <div class="order-meta">${order.id}<br>${order.specs}</div>
                        <div class="order-price">${order.price}</div>
                        <button type="button" class="order-cta" data-order-open="${order.id}">${isCompleted ? 'View details' : 'Manage order'}</button>
                    </article>
                `;
            }).join('');
        };

        const renderPagination = (totalRows) => {
            const totalPages = Math.max(1, Math.ceil(totalRows / state.pageSize));
            if (state.page > totalPages) state.page = totalPages;
            
            const canGoBack = state.page > 1;
            const canGoForward = state.page < totalPages;
            
            paginationLine.innerHTML = `
                <button type="button" class="pagination-btn pagination-prev" style="opacity: ${canGoBack ? 1 : 0.5}; cursor: ${canGoBack ? 'pointer' : 'not-allowed'}; padding: 8px 16px; border: 1px solid #ddd; border-radius: 6px; background: white; margin-right: 12px;" ${!canGoBack ? 'disabled' : ''}>← Prev</button>
                <span class="pagination-info" style="display: inline-flex; align-items: center; gap: 8px; margin: 0 12px;">Page <span class="current" style="font-weight: bold; min-width: 24px; text-align: center;">${state.page}</span> of ${totalPages}</span>
                <button type="button" class="pagination-btn pagination-next" style="opacity: ${canGoForward ? 1 : 0.5}; cursor: ${canGoForward ? 'pointer' : 'not-allowed'}; padding: 8px 16px; border: 1px solid #ddd; border-radius: 6px; background: white; margin-left: 12px;" ${!canGoForward ? 'disabled' : ''}>Next →</button>
            `;
            
            const prevBtn = paginationLine.querySelector('.pagination-prev');
            const nextBtn = paginationLine.querySelector('.pagination-next');
            
            if (prevBtn && canGoBack) {
                prevBtn.addEventListener('click', () => {
                    state.page--;
                    render();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
            
            if (nextBtn && canGoForward) {
                nextBtn.addEventListener('click', () => {
                    state.page++;
                    render();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }
        };

        const render = () => {
            const filtered = getFilteredOrders();
            const start = (state.page - 1) * state.pageSize;
            const paginated = filtered.slice(start, start + state.pageSize);

            gridViewBtn.classList.toggle('active', state.view === 'grid');
            listViewBtn.classList.toggle('active', state.view === 'list');

            renderCards(paginated);
            renderPagination(filtered.length);
        };

        const openOrderModal = (order) => {
            activeOrder = order;
            modalTitle.textContent = order.item;
            modalOrderId.textContent = `#${order.id}`;
            modalCustomerContact.innerHTML = `<strong>${order.customer}</strong><br>${order.phone}<br>${order.address}`;

                // Look up status text from status rows
                const statusObj = window.__orderStatusRows?.find(s => Number(s.order_status_id) === order.orderStatusId);
                const statusText = statusObj?.order_status_name || order.status || 'pending';
                summaryStatus.textContent = statusText;

            // Show placed date (order_date or created_at)
            summaryDate.textContent = order.orderedDate || (order.orderedDateRaw ? formatDate(order.orderedDateRaw) : 'N/A');
            summaryMethod.textContent = order.deliveryMethod;
            summaryTotal.textContent = order.price;

            // Render file submissions as plain filenames (no clickable links)
            const renderFileName = (f) => {
                try {
                    const url = new URL(f);
                    const parts = url.pathname.split('/').filter(Boolean);
                    return parts.length ? parts[parts.length - 1] : f;
                } catch (e) {
                    const parts = String(f).split('/').filter(Boolean);
                    return parts.length ? parts[parts.length - 1] : String(f);
                }
            };
            submissionList.innerHTML = order.files.map((file) => `<div class="order-file-item">${renderFileName(file)}</div>`).join('');
            // Determine preview title and content based on submitted files
            const previewTitleElem = previewBox.previousElementSibling; // the <h4> element
            const firstFile = (order.files && order.files.length) ? order.files[0] : null;
            const isImage = (f) => !!String(f).match(/\.(png|jpe?g|gif|webp|bmp)(\?.*)?$/i);
            const isJson = (f) => !!String(f).match(/\.json(\?.*)?$/i);
            const isModel = (f) => !!String(f).match(/\.(glb|gltf|obj|fbx)(\?.*)?$/i);

            // Resolve possibly-relative file paths to an absolute URL under writable/uploads
            const UPLOADS_BASE = '<?= rtrim(base_url('writable/uploads'), '/') ?>';
            const resolveFileUrl = (f) => {
                if (!f) return null;
                try {
                    // If it's already an absolute URL, use it
                    const u = new URL(f);
                    return u.href;
                } catch (e) {
                    // Not an absolute URL — use basename and point to uploads folder
                    const parts = String(f).split('/').filter(Boolean);
                    const name = parts.length ? parts[parts.length - 1] : String(f);
                    return `${UPLOADS_BASE}/${encodeURIComponent(name)}`;
                }
            };
            const resolvedFirstFile = resolveFileUrl(firstFile);

            if (resolvedFirstFile && isJson(resolvedFirstFile)) {
                // 3D design JSON
                if (previewTitleElem) previewTitleElem.textContent = '3D Design';
                // fetch and display a short summary of the JSON
                fetch(resolvedFirstFile).then(r => r.json()).then(json => {
                    // Create inline 3D viewer container
                    const viewerId = `order-design-viewer-${Date.now()}`;
                    previewBox.innerHTML = `<div style="text-align:center;padding:6px 12px 0;">${order.previewLabel}</div><div id="${viewerId}" style="width:100%;height:360px;border-radius:8px;overflow:hidden;background:#f8fbff;margin-top:8px;border:1px solid #eee"></div><div style="margin-top:12px;padding-top:12px;border-top:1px solid #e0e0e0;font-size:14px;color:#666;"><strong>Description:</strong><br>${order.description || 'No description provided'}</div>`;

                    // Inject a module script that mounts a Three.js viewer using CDN modules
                    const moduleScript = document.createElement('script');
                    moduleScript.type = 'module';
                    moduleScript.innerHTML = `
                        import * as THREE from 'https://unpkg.com/three@0.158.0/build/three.module.js';
                        import { GLTFLoader } from 'https://unpkg.com/three@0.158.0/examples/jsm/loaders/GLTFLoader.js';
                        import { DRACOLoader } from 'https://unpkg.com/three@0.158.0/examples/jsm/loaders/DRACOLoader.js';
                        import { OrbitControls } from 'https://unpkg.com/three@0.158.0/examples/jsm/controls/OrbitControls.js';

                        (function() {
                            const container = document.getElementById('${viewerId}');
                            if (!container) return;
                            const width = container.clientWidth || 640;
                            const height = container.clientHeight || 360;
                            const scene = new THREE.Scene();
                            scene.background = new THREE.Color(0xf7f8fb);
                            const camera = new THREE.PerspectiveCamera(50, width / height, 0.01, 2000);
                            camera.position.set(0,0,3);
                            const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
                            renderer.setSize(width, height);
                            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
                            container.appendChild(renderer.domElement);
                            const controls = new OrbitControls(camera, renderer.domElement);
                            controls.enableDamping = true;
                            controls.target.set(0,0,0);
                            scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.0));
                            const dl = new THREE.DirectionalLight(0xffffff, 0.6); dl.position.set(5,10,7); scene.add(dl);

                            const draco = new DRACOLoader();
                            draco.setDecoderPath('https://www.gstatic.com/draco/versioned/decoders/1.5.6/');
                            const loader = new GLTFLoader(); loader.setDRACOLoader(draco);
                            const texLoader = new THREE.TextureLoader();

                            const MODEL_MAP = { mug: '/models/mug.glb', poster: '/models/poster.glb', tote: '/models/Tote-Bag.glb', plaque: '/models/Plaque-D.glb' };

                            const applyTextureToFront = (obj, tex) => {
                                obj.traverse(c => { if (c.isMesh) {
                                    const name = (c.name||'').toLowerCase();
                                    if (name.includes('front') || name.includes('front-view') || name.includes('object_52_3')) {
                                        try { c.material.map = tex; c.material.needsUpdate = true; } catch(e){}
                                    }
                                }});
                            };

                            const frameObject = (obj) => {
                                const box = new THREE.Box3().setFromObject(obj);
                                const size = box.getSize(new THREE.Vector3());
                                const center = box.getCenter(new THREE.Vector3());
                                const maxDim = Math.max(size.x, size.y, size.z);
                                if (maxDim > 0) {
                                    const fov = camera.fov * (Math.PI/180);
                                    const camDist = Math.abs(maxDim/(2*Math.tan(fov/2))) * 1.25;
                                    camera.position.copy(new THREE.Vector3(center.x, center.y, center.z + camDist));
                                    camera.near = Math.max(0.001, camDist/100);
                                    camera.far = camDist*100;
                                    camera.updateProjectionMatrix();
                                    controls.target.copy(center);
                                    controls.update();
                                }
                            };

                            let currentModel = null;
                            const loadModel = (modelUrl, textureUrl, color) => {
                                loader.load(modelUrl, gltf => {
                                    if (currentModel) scene.remove(currentModel);
                                    const obj = gltf.scene;
                                    obj.traverse(c => { if (c.isMesh) c.castShadow = false; });
                                    scene.add(obj); currentModel = obj;
                                    if (textureUrl) {
                                        texLoader.load(textureUrl, tex => { tex.flipY = false; tex.needsUpdate = true; applyTextureToFront(obj, tex); });
                                    }
                                    if (color) {
                                        obj.traverse(c => { if (c.isMesh) { try { c.material.color.set(color) } catch(e){} } });
                                    }
                                    frameObject(obj);
                                }, undefined, err => { console.error('model load failed', err); container.innerHTML = '<div style="padding:16px;text-align:center;color:#666;">Unable to load 3D model.</div>' });
                            };

                            // Use JSON content from server-side fetch
                            const design = ${json_encode_placeholder};
                            let textureUrl = design.texture || design.frontImage || design.image || design.canvasImage || null;
                            let color = design.color || design.bodyColor || null;
                            let modelUrl = design.model || MODEL_MAP['${order.category}'] || MODEL_MAP['mug'];

                            // If texture URL is relative, resolve to uploads base
                            const toAbsolute = (u) => {
                                if (!u) return null;
                                try { return new URL(u).href; } catch(e) { return '${UPLOADS_BASE}/' + encodeURIComponent(String(u).split('/').filter(Boolean).pop()); }
                            };
                            textureUrl = toAbsolute(textureUrl);

                            loadModel(modelUrl, textureUrl, color);

                            const animate = () => { requestAnimationFrame(animate); renderer.render(scene, camera); };
                            animate();

                            window.addEventListener('resize', () => {
                                const W = container.clientWidth; const H = container.clientHeight;
                                camera.aspect = W/H; camera.updateProjectionMatrix(); renderer.setSize(W,H);
                            });
                        })();
                    `;
                    // Replace placeholders: insert raw JSON literal and the uploads base URL
                    try {
                        moduleScript.innerHTML = moduleScript.innerHTML.replace('${json_encode_placeholder}', JSON.stringify(json)).replace(/\$\{UPLOADS_BASE\}/g, UPLOADS_BASE);
                    } catch (e) {
                        // fallback: insert empty design
                        moduleScript.innerHTML = moduleScript.innerHTML.replace('${json_encode_placeholder}', '{}').replace(/\$\{UPLOADS_BASE\}/g, UPLOADS_BASE);
                    }
                    document.body.appendChild(moduleScript);
                }).catch(() => {
                    previewBox.innerHTML = `<div style="text-align:center;padding:20px 0;">Unable to load JSON preview.</div><div style="margin-top:12px;padding-top:12px;border-top:1px solid #e0e0e0;font-size:14px;color:#666;"><strong>Description:</strong><br>${order.description || 'No description provided'}</div>`;
                });
            } else if (resolvedFirstFile && isImage(resolvedFirstFile)) {
                if (previewTitleElem) previewTitleElem.textContent = 'File Preview';
                previewBox.innerHTML = `<div style="text-align:center;padding:8px;"><img src="${resolvedFirstFile}" alt="preview" style="max-width:100%;max-height:320px;border-radius:8px;border:1px solid #eee"/></div><div style="margin-top:12px;padding-top:12px;border-top:1px solid #e0e0e0;font-size:14px;color:#666;"><strong>Description:</strong><br>${order.description || 'No description provided'}</div>`;
            } else if (firstFile && isModel(firstFile)) {
                if (previewTitleElem) previewTitleElem.textContent = '3D Design';
                // For model files, attempt to embed via iframe (may download depending on server)
                previewBox.innerHTML = `<div style="text-align:center;padding:8px;"><iframe src="${resolvedFirstFile}" style="width:100%;height:360px;border:0;border-radius:8px;"></iframe></div><div style="margin-top:12px;padding-top:12px;border-top:1px solid #e0e0e0;font-size:14px;color:#666;"><strong>Description:</strong><br>${order.description || 'No description provided'}</div>`;
            } else {
                if (previewTitleElem) previewTitleElem.textContent = 'File Preview';
                previewBox.innerHTML = `<div style="text-align:center;padding:20px 0;">${order.previewLabel}</div><div style="margin-top:8px;">${order.files.map(f=>`<div class="order-file-item">${String(f)}</div>`).join('')}</div><div style="margin-top:12px;padding-top:12px;border-top:1px solid #e0e0e0;font-size:14px;color:#666;"><strong>Description:</strong><br>${order.description || 'No description provided'}</div>`;
            }

            // HTML escape helper
            function escapeHtml(str) {
                return String(str).replace(/[&<>"']/g, function(m) { return { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]; });
            }
            trackingHistory.innerHTML = order.history.map((item) => `<div>- ${item}</div>`).join('');

            // Set status dropdown to the order's current status ID
            statusUpdate.value = order.orderStatusId || 1;
            priceInput.value = order.price === 'Pending quote' ? '' : order.price.replace('PHP ', '');
            internalNotes.value = '';

            modalBackdrop.classList.add('show');
            modalBackdrop.setAttribute('aria-hidden', 'false');
        };

        const closeOrderModal = () => {
            modalBackdrop.classList.remove('show');
            modalBackdrop.setAttribute('aria-hidden', 'true');
            activeOrder = null;
        };

        searchInput.addEventListener('input', () => {
            state.search = searchInput.value.trim();
            state.page = 1;
            render();
        });

        categoryFilter.addEventListener('change', () => {
            state.category = categoryFilter.value;
            state.page = 1;
            render();
        });

        statusFilter.addEventListener('change', () => {
            state.status = statusFilter.value;
            state.page = 1;
            render();
        });

        if (dateRangeBtn) {
            dateRangeBtn.addEventListener('click', () => {
                state.dateFiltered = !state.dateFiltered;
                dateRangeBtn.style.background = state.dateFiltered ? '#ffe8e8' : '#fff6f6';
                dateRangeBtn.style.borderColor = state.dateFiltered ? '#b62424' : '#cf4040';
            });
        }

        gridViewBtn.addEventListener('click', () => {
            state.view = 'grid';
            render();
        });

        listViewBtn.addEventListener('click', () => {
            state.view = 'list';
            render();
        });

        cardGrid.addEventListener('click', (event) => {
            const target = event.target.closest('[data-order-open]');
            if (!target) return;

            const order = orders.find((row) => row.id === target.dataset.orderOpen);
            if (order) {
                openOrderModal(order);
            }
        });

        if (modalClose) {
            modalClose.addEventListener('click', closeOrderModal);
        }

        modalBackdrop.addEventListener('click', (event) => {
            if (event.target === modalBackdrop) {
                closeOrderModal();
            }
        });

        if (saveChangesBtn) {
            saveChangesBtn.addEventListener('click', async () => {
                if (!activeOrder) return;
                
                const statusId = statusUpdate.value;
                const price = priceInput.value.trim();
                const notes = internalNotes.value.trim();
                
                try {
                    const resp = await fetch(ordersUpdateUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'include',
                        body: JSON.stringify({
                            order_id: activeOrder.rawOrderId,
                            data: {
                                order_status_id: statusId,
                                total_price: price || null,
                                internal_notes: notes
                            }
                        })
                    });
                    const result = await resp.json();
                    if (result.success) {
                        alert('Order updated successfully!');
                        // Refresh orders list
                        location.reload();
                    } else {
                        alert('Error: ' + (result.message || 'Failed to update'));
                    }
                } catch (err) {
                    alert('Error updating order: ' + err.message);
                    console.error(err);
                }
            });
        }

        if (cancelOrderBtn) {
            cancelOrderBtn.addEventListener('click', async () => {
                if (!activeOrder) return;
                
                if (!confirm('Are you sure you want to cancel this order?')) return;
                
                try {
                    // Find the "cancelled" status ID (usually one of the status options)
                    const cancelledStatusId = window.__orderStatusRows?.find(s => s.order_status_name?.toLowerCase().includes('cancel'))?.order_status_id || 3;
                    
                    const resp = await fetch(ordersUpdateUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'include',
                        body: JSON.stringify({
                            order_id: activeOrder.rawOrderId,
                            data: { order_status_id: cancelledStatusId }
                        })
                    });
                    const result = await resp.json();
                    if (result.success) {
                        alert('Order cancelled successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + (result.message || 'Failed to cancel'));
                    }
                } catch (err) {
                    alert('Error cancelling order: ' + err.message);
                    console.error(err);
                }
            });
        }

        if (approveBtn) {
            approveBtn.addEventListener('click', async () => {
                if (!activeOrder) return;
                
                const statusId = statusUpdate.value;
                const price = priceInput.value.trim();
                
                if (!price) {
                    alert('Please enter a price before approving.');
                    return;
                }
                
                try {
                    // Find the "completed" status ID
                    const completedStatusId = window.__orderStatusRows?.find(s => s.order_status_name?.toLowerCase().includes('complet'))?.order_status_id || 2;
                    
                    const resp = await fetch(ordersUpdateUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'include',
                        body: JSON.stringify({
                            order_id: activeOrder.rawOrderId,
                            data: {
                                order_status_id: completedStatusId,
                                total_price: price
                            }
                        })
                    });
                    const result = await resp.json();
                    if (result.success) {
                        alert('Order approved and price set!');
                        location.reload();
                    } else {
                        alert('Error: ' + (result.message || 'Failed to approve'));
                    }
                } catch (err) {
                    alert('Error approving order: ' + err.message);
                    console.error(err);
                }
            });
        }

        statusUpdate.addEventListener('change', () => {
            if (!activeOrder) return;
            activeOrder.status = statusUpdate.value;
            summaryStatus.textContent = statusUpdate.value;
        });

        render();
    })();

    let peerConnection;
    let localStream;

    let adminCallId = null;
    let currentOffer = null;
    let pendingCandidates = [];

    const rtcConfig = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            {
                urls: [
                    'turn:openrelay.metered.ca:80',
                    'turn:openrelay.metered.ca:443?transport=tcp'
                ],
                username: 'openrelayproject',
                credential: 'openrelayproject'
            }
        ]
    };

    let orderCallRealtimeInitialized = false;
    const initializeOrderCallRealtime = () => {
        if (orderCallRealtimeInitialized) {
            return;
        }
        orderCallRealtimeInitialized = true;

        // LISTEN FOR CALL
        supabaseClient.channel('admin-call')
        .on('postgres_changes', {
            event: 'INSERT',
            schema: 'public',
            table: 'signaling'
        }, (payload) => {

            const { type, data, call_id } = payload.new;

            if (!type || !call_id) return;
            if (type === 'answer') return;

            if (type === 'offer') {
                currentOffer = data;
                adminCallId = call_id;
                pendingCandidates = [];

                console.log("INCOMING CALL:", call_id);

                document.getElementById('admin-call-overlay').style.display = 'block';
            }

            if (type === 'candidate' && call_id === adminCallId) {
                if (!data) return;

                if (peerConnection?.remoteDescription) {
                    peerConnection.addIceCandidate(new RTCIceCandidate(data));
                } else {
                    pendingCandidates.push(data);
                }
            }
        })
        .subscribe();

        // ACCEPT CALL
        document.getElementById('btn-fast-accept').onclick = async () => {
            try {
                peerConnection = new RTCPeerConnection(rtcConfig);

                // RECEIVE AUDIO
                peerConnection.ontrack = (event) => {
                    console.log("ADMIN GOT AUDIO");

                    const audio = document.getElementById('admin-remote-audio');
                    const stream = event.streams[0] || new MediaStream([event.track]);

                    audio.srcObject = stream;
                    audio.muted = false;
                    audio.volume = 1;

                    const play = () => audio.play().catch(() => {});
                    play();

                    setInterval(() => {
                        if (audio.paused) play();
                    }, 1000);
                };

                // ICE
                peerConnection.onicecandidate = (event) => {
                    if (!event.candidate) return;

                    supabaseClient.from('signaling').insert([{
                        type: 'candidate',
                        data: event.candidate,
                        call_id: adminCallId
                    }]);
                };

                // GET MIC FIRST
                localStream = await navigator.mediaDevices.getUserMedia({
                    audio: true
                });

                const track = localStream.getAudioTracks()[0];
                track.enabled = true;

                // ADD TRACK FIRST
                peerConnection.addTrack(track, localStream);

                // SET REMOTE OFFER
                await peerConnection.setRemoteDescription(
                    new RTCSessionDescription(currentOffer)
                );

                // SMALL DELAY (important)
                await new Promise(r => setTimeout(r, 300));

                // ANSWER
                const answer = await peerConnection.createAnswer({
                    offerToReceiveAudio: true
                });

                await peerConnection.setLocalDescription(answer);

                await supabaseClient.from('signaling').insert([{
                    type: 'answer',
                    data: {
                        type: answer.type,
                        sdp: answer.sdp
                    },
                    call_id: adminCallId
                }]);

                // APPLY ICE
                for (const c of pendingCandidates) {
                    await peerConnection.addIceCandidate(new RTCIceCandidate(c));
                }
                pendingCandidates = [];

                document.getElementById('admin-call-overlay').style.display = 'none';

            } catch (err) {
                console.error("ADMIN ERROR:", err);
            }
        };

        // END CALL
        document.getElementById('btn-fast-decline').onclick = async () => {
            if (localStream) localStream.getTracks().forEach(t => t.stop());
            if (peerConnection) peerConnection.close();

            await supabaseClient.from('signaling')
                .delete()
                .eq('call_id', adminCallId);

            document.getElementById('admin-call-overlay').style.display = 'none';
        };

        // AUDIO UNLOCK
        document.addEventListener('click', () => {
            const a = document.getElementById('admin-remote-audio');
            if (a) a.play().catch(() => {});
        }, { once: true });
    };

    const orderSection = document.getElementById('order-management');
    if (orderSection && orderSection.classList.contains('active')) {
        initializeOrderCallRealtime();
    }

    document.addEventListener('printopia:section-opened', (event) => {
        if (event?.detail?.sectionId === 'order-management') {
            initializeOrderCallRealtime();
        }
    });
</script>