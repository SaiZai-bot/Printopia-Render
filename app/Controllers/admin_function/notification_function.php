<script>
    (function () {
        if (window.__notificationTabBound) return;
        window.__notificationTabBound = true;

        const root = document.querySelector('[data-notification-tab]');
        if (!root) return;

        // --- 1. NOTIFICATIONS DATA ---
        const notifications = [
            {
                id: 'notif-001',
                type: 'order',
                title: 'Order #ORD-2026-001 Status Updated',
                message: 'Maria Santos\'s tote bag order is ready for approval.',
                timestamp: 'Just now',
                read: false,
                icon: '📦'
            },
            {
                id: 'notif-002',
                type: 'customer',
                title: 'Message from John Reyes',
                message: 'Can you check if my order has shipped yet?',
                timestamp: '5 minutes ago',
                read: false,
                icon: '💬'
            },
            {
                id: 'notif-003',
                type: 'order',
                title: 'New Custom Order Received',
                message: 'Alex Tan submitted a new custom shirt order.',
                timestamp: '12 minutes ago',
                read: false,
                icon: '📦'
            },
            {
                id: 'notif-004',
                type: 'system',
                title: 'System Backup Completed',
                message: 'Daily backup was successfully completed at 02:00 AM.',
                timestamp: '2 hours ago',
                read: true,
                icon: '⚙️'
            },
            {
                id: 'notif-005',
                type: 'alert',
                title: 'Low Stock Alert',
                message: 'Canvas material inventory is below threshold (5 units).',
                timestamp: '3 hours ago',
                read: true,
                icon: '⚠️'
            },
            {
                id: 'notif-006',
                type: 'order',
                title: 'Order #ORD-2026-007 Completed',
                message: 'Iris Mendoza\'s order has been released to customer.',
                timestamp: '4 hours ago',
                read: true,
                icon: '✓'
            },
            {
                id: 'notif-007',
                type: 'customer',
                title: 'Customer Feedback: Dana Villanueva',
                message: 'Positive review received for the white dri-fit shirt order.',
                timestamp: '5 hours ago',
                read: true,
                icon: '⭐'
            },
            {
                id: 'notif-008',
                type: 'system',
                title: 'New Admin User Added',
                message: 'A new admin account has been created by the system admin.',
                timestamp: '1 day ago',
                read: true,
                icon: '👤'
            }
        ];

        // --- 2. SUPABASE/DB SYNC LOGIC ---
        async function syncDatabaseNotifications() {
            try {
                const response = await fetch('<?= base_url("admin/get_unread_chats") ?>');
                if (!response.ok) return;
                
                const dbMessages = await response.json();

                // Inside your syncDatabaseNotifications function
                dbMessages.forEach(msg => {
                    const userId = msg.user_id;
                    const dbId = `db-user-${userId}`; // Unique ID per Customer
                    
                    const existingNotif = notifications.find(n => n.id === dbId);

                    if (existingNotif) {
                        // Update the existing notification with the newest message
                        existingNotif.message = msg.content;
                        existingNotif.timestamp = formatDbTime(msg.created_at);
                        existingNotif.read = false;
                        existingNotif.title = `Message from ${msg.sender_name}`;
                    } else {
                        // Create a new notification for this specific customer
                        notifications.unshift({
                            id: dbId,
                            type: 'customer',
                            title: `Message from ${msg.sender_name}`, 
                            message: msg.content,
                            timestamp: formatDbTime(msg.created_at),
                            read: false,
                            icon: '💬',
                            is_from_db: true,
                            db_user_id: userId // Used for the "Mark as Read" function
                        });
                    }
                });
                render(); 
            } catch (err) {
                console.error("Notification Sync Error:", err);
            }
        }

        // Helper to make DB timestamps look like your hardcoded ones
        function formatDbTime(dateString) {
            if (!dateString) return 'Just now';
            const date = new Date(dateString);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        // Check for new database messages every 10 seconds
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
                notificationList.innerHTML = '<div class="notification-empty"><strong>No notifications</strong><span>Check back later for updates</span></div>';
                return;
            }

            notificationList.innerHTML = rows.map((notif) => {
                return `
                    <article class="notification-item ${notif.read ? '' : 'unread'}" data-notification-id="${notif.id}">
                        <div class="notification-icon ${notif.type}">${notif.icon}</div>
                        <div class="notification-content">
                            <div class="notification-header">
                                <h3 class="notification-title">${notif.title}</h3>
                                <span class="notification-time">${notif.timestamp}</span>
                            </div>
                            <p class="notification-message">${notif.message}</p>
                            <div class="notification-meta">
                                ${notif.read ? '' : '<div class="notification-unread-badge"></div>'}
                                <span class="notification-badge">${notif.type.charAt(0).toUpperCase() + notif.type.slice(1)}</span>
                            </div>
                        </div>
                        <div class="notification-actions">
                            <button type="button" class="notification-action" data-action="mark-read" data-id="${notif.id}">${notif.read ? 'Unread' : 'Mark read'}</button>
                            <button type="button" class="notification-action" data-action="delete" data-id="${notif.id}">Delete</button>
                        </div>
                    </article>
                `;
            }).join('');
        };

        const renderPagination = (totalRows) => {
            const totalPages = Math.max(1, Math.ceil(totalRows / state.pageSize));
            
            // Sync page state if rows decreased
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

            // Attach listeners to the new buttons
            document.getElementById('prevPage').onclick = () => {
                if (state.page > 1) {
                    state.page--;
                    render();
                }
            };

            document.getElementById('nextPage').onclick = () => {
                if (state.page < totalPages) {
                    state.page++;
                    render();
                }
            };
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

        markAllReadBtn.addEventListener('click', () => {
            notifications.forEach((notif) => {
                notif.read = true;
            });
            state.filter = 'all';
            filterSelect.value = 'all';
            state.page = 1;
            render();
        });

        notificationList.addEventListener('click', async (event) => {
            const actionBtn = event.target.closest('[data-action]');
            if (!actionBtn) return;

            const action = actionBtn.dataset.action;
            const id = actionBtn.dataset.id;
            const notif = notifications.find((n) => n.id === id);

            if (!notif) return;

            if (action === 'mark-read') {
                if (notif.is_from_db && notif.db_user_id) {
                    // Call the new "mark_user_as_read" function using the user_id
                    await fetch(`<?= base_url("admin/mark_user_as_read") ?>/${notif.db_user_id}`);
                }
                notif.read = !notif.read;
                render();
            } else if (action === 'delete') {
                const idx = notifications.indexOf(notif);
                if (idx > -1) {
                    notifications.splice(idx, 1);
                    render();
                }
            }
        });

        render();
    })();
</script>