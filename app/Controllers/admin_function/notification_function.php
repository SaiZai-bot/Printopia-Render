<script>
    (function () {
        if (window.__notificationTabBound) return;
        window.__notificationTabBound = true;

        const root = document.querySelector('[data-notification-tab]');
        if (!root) return;

        // --- 1. NOTIFICATIONS DATA (Dummies Removed) ---
        const notifications = []; 

        // --- 2. SUPABASE/DB SYNC LOGIC ---
        async function syncDatabaseNotifications() {
            try {
                const response = await fetch('<?= base_url("admin/get_unread_chats") ?>');
                if (!response.ok) return;
                
                const dbMessages = await response.json();

                    dbMessages.forEach(msg => {
                    const userId = msg.user_id;
                    const dbId = `db-user-${userId}`; 
                    const existingNotif = notifications.find(n => n.id === dbId);

                    if (existingNotif) {
                        existingNotif.message = msg.content;
                        existingNotif.timestamp = formatDbTime(msg.created_at);
                        // Use the status directly from the database!
                        existingNotif.read = (msg.is_read == 1); 
                        existingNotif.title = `Message from ${msg.sender_name}`;
                    } else {
                        notifications.unshift({
                            id: dbId,
                            type: 'customer',
                            title: `Message from ${msg.sender_name}`, 
                            message: msg.content,
                            timestamp: formatDbTime(msg.created_at),
                            read: (msg.is_read == 1), // 1 = true, 0 = false
                            is_from_db: true,
                            db_user_id: userId 
                        });
                    }
                });
                render(); 
            } catch (err) {
                console.error("Notification Sync Error:", err);
            }
        }

        function formatDbTime(dateString) {
            if (!dateString) return 'Just now';
            const date = new Date(dateString);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        setInterval(syncDatabaseNotifications, 10000);
        syncDatabaseNotifications();

        // --- 3. STATE & ELEMENTS ---
        const state = {
            search: '',
            filter: 'all',
            page: 1,
            pageSize: 8
        };

        const searchInput = document.getElementById('notificationSearchInput');
        const filterSelect = document.getElementById('notificationFilterSelect');
        const markAllReadBtn = document.getElementById('notificationMarkAllReadBtn');
        const notificationList = document.getElementById('notificationList');
        const paginationLine = document.getElementById('notificationPaginationLine');

        // --- 4. CORE FUNCTIONS ---
        const getFilteredNotifications = () => {
            const keyword = state.search.toLowerCase();
            return notifications.filter((notif) => {
                const matchSearch = !keyword ||
                    notif.title.toLowerCase().includes(keyword) ||
                    notif.message.toLowerCase().includes(keyword);
                const matchFilter = state.filter === 'all' ||
                    (state.filter === 'unread' && !notif.read) ||
                    notif.type === state.filter;
                return matchSearch && matchFilter;
            });
        };

        const renderNotifications = (rows) => {
            if (!rows.length) {
                notificationList.innerHTML = '<div class="notification-empty"><strong>No notifications</strong><span>Your inbox is clear.</span></div>';
                return;
            }

            notificationList.innerHTML = rows.map((notif) => {
                // FALLBACK: Use a default icon if notif.icon is missing or undefined
                const displayIcon = notif.icon || '💬'; 
                
                return `
                    <article class="notification-item ${notif.read ? '' : 'unread'}" data-notification-id="${notif.id}">
                        <!-- Use displayIcon here to prevent "undefined" -->
                        <div class="notification-icon ${notif.type}">${displayIcon}</div>
                        <div class="notification-content">
                            <div class="notification-header">
                                <h3 class="notification-title">${notif.title}</h3>
                                <span class="notification-time">${notif.timestamp}</span>
                            </div>
                            <p class="notification-message">${notif.message}</p>
                            <div class="notification-meta">
                                ${notif.read ? '' : '<div class="notification-unread-badge"></div>'}
                                <span class="notification-badge">${notif.type ? (notif.type.charAt(0).toUpperCase() + notif.type.slice(1)) : 'Customer'}</span>
                            </div>
                        </div>
                        <div class="notification-actions">
                            <button type="button" class="notification-action" data-action="mark-read" data-id="${notif.id}">
                                ${notif.read ? 'Mark unread' : 'Mark read'}
                            </button>
                            <button type="button" class="notification-action" data-action="delete" data-id="${notif.id}">Delete</button>
                        </div>
                    </article>
                `;
            }).join('');
        };

        const renderPagination = (totalRows) => {
            const totalPages = Math.max(1, Math.ceil(totalRows / state.pageSize));
            if (state.page > totalPages) state.page = totalPages;

            paginationLine.innerHTML = `
                <button type="button" class="pagination-btn" id="prevPage" ${state.page === 1 ? 'disabled' : ''}>&laquo; Prev</button>
                <div class="pagination-info">
                    <span>Page</span>
                    <span class="current">${state.page}</span>
                    <span>of ${totalPages}</span>
                </div>
                <button type="button" class="pagination-btn" id="nextPage" ${state.page === totalPages ? 'disabled' : ''}>Next &raquo;</button>
            `;

            document.getElementById('prevPage').onclick = () => { if (state.page > 1) { state.page--; render(); } };
            document.getElementById('nextPage').onclick = () => { if (state.page < totalPages) { state.page++; render(); } };
        };

        const render = () => {
            const filtered = getFilteredNotifications();
            const start = (state.page - 1) * state.pageSize;
            const paginated = filtered.slice(start, start + state.pageSize);
            renderNotifications(paginated);
            renderPagination(filtered.length);
        };

        // --- 5. EVENT LISTENERS ---
        searchInput.addEventListener('input', () => {
            state.search = searchInput.value.trim();
            state.page = 1;
            render();
        });

        filterSelect.addEventListener('change', () => {
            state.filter = filterSelect.value;
            state.page = 1;
            render();
        });

        markAllReadBtn.addEventListener('click', async () => {
            // 1. Update the UI immediately for a fast feel
            notifications.forEach(n => n.read = true);
            render();

            // 2. Tell the database to mark EVERYTHING as read
            try {
                await fetch(`<?= base_url("admin/mark_all_as_read") ?>`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new URLSearchParams({
                        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                    })
                });
            } catch (err) {
                console.error("Mark All Read Error:", err);
            }
        });

        notificationList.addEventListener('click', async (event) => {
                    const card = event.target.closest('.notification-item');    
                    const actionBtn = event.target.closest('[data-action]');
                    
                    // If clicking the card itself, open the chat
                    if (card && !actionBtn) {
                        const id = card.dataset.notificationId;
                        const notif = notifications.find(n => n.id === id);
                        if (notif && notif.is_from_db) {
                            openChat(notif.db_user_id, notif.title);
                        }
                        return;
                    }

                    if (!actionBtn) return;
                    const action = actionBtn.dataset.action;
                    const id = actionBtn.dataset.id;
                    const notif = notifications.find((n) => n.id === id);
                    if (!notif) return;

                    if (action === 'mark-read') {
                        const notif = notifications.find((n) => n.id === id);
                        if (!notif) return;

                        // Get the FRESH token from the cookie
                        // Note: 'csrf_cookie_name' is usually the default in CI4
                        const freshToken = getCookie('csrf_cookie_name') || '<?= csrf_hash() ?>';

                        try {
                            const response = await fetch(`<?= base_url("admin/toggle_read_status") ?>/${notif.db_user_id}`, {
                                method: 'POST',
                                headers: { 
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Content-Type': 'application/x-www-form-urlencoded'
                                },
                                body: new URLSearchParams({
                                    '<?= csrf_token() ?>': freshToken
                                })
                            });

                            if (response.status === 403) {
                                console.error("CSRF Token Mismatch. Refreshing page might be needed.");
                                // Optional: window.location.reload(); 
                                return;
                            }

                            const result = await response.json();
                            if (result.status === 'success') {
                                notif.read = (result.is_read == 1 || result.is_read === true);
                                render();
                            }
                        } catch (err) {
                            console.error("Toggle Request Failed:", err);
                        }
                    } else if (action === 'delete') { // Replace your delete logic inside the event listener with this:
                        if (confirm(`Are you sure you want to delete the entire conversation?`)) {
                            try {
                                // Get fresh tokens from the page hidden inputs or global variables
                                const csrfName = '<?= csrf_token() ?>';
                                const csrfHash = '<?= csrf_hash() ?>';

                                const params = new URLSearchParams();
                                params.append(csrfName, csrfHash);

                                const response = await fetch(`<?= base_url("admin/delete_conversation") ?>/${notif.db_user_id}`, {
                                    method: 'POST',
                                    headers: { 
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Content-Type': 'application/x-www-form-urlencoded'
                                    },
                                    body: params.toString()
                                });

                                if (response.status === 403) {
                                    alert("Security token expired. Please refresh the page.");
                                    return;
                                }

                                const result = await response.json();
                                if (result.status === 'success') {
                                    const idx = notifications.indexOf(notif);
                                    if (idx > -1) {
                                        notifications.splice(idx, 1);
                                        render();
                                    }
                                }
                            } catch (err) {
                                console.error("Delete Error:", err);
                            }
                        }
                    }
                });

        async function openChat(userId, userName) {
            const modal = document.getElementById('chatModal');
            const body = document.getElementById('chatBody');
            document.getElementById('chatUserName').innerText = userName;
            modal.style.display = 'flex';
            modal.dataset.currentUserId = userId;

            const response = await fetch(`<?= base_url('admin/get_chat_history') ?>/${userId}`);
            const history = await response.json();

            // Updated with modern classes
            body.innerHTML = history.map(msg => `
                <div class="msg ${msg.sender === 'admin' ? 'admin' : 'user'}">
                    <p>${msg.content}</p>
                    <span class="msg-time">${new Date(msg.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</span>
                </div>
            `).join('');
            body.scrollTop = body.scrollHeight;
        }

        document.getElementById('sendReplyBtn').onclick = async () => {
            const input = document.getElementById('adminReplyInput');
            const modal = document.getElementById('chatModal');
            const userId = modal.dataset.currentUserId;
            
            if (!input.value.trim() || !userId) return;

            const formData = new FormData();
            formData.append('user_id', userId);
            formData.append('content', input.value);
            formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

            try {
                const response = await fetch('<?= site_url('admin/send_admin_reply') ?>', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                const result = await response.json();
                if (result.status === 'success') {
                    input.value = '';
                    openChat(userId, document.getElementById('chatUserName').innerText); 
                }
            } catch (error) {
                console.error("Fetch error:", error);
            }
        };

        window.closeChat = () => { document.getElementById('chatModal').style.display = 'none'; };
        window.openChat = openChat;
        render();

        
    })();
</script>