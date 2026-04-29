<style>
    .notification-tab {
        background: #ffffff;
        border: 1px solid #d6dfed;
        border-radius: 14px;
        box-shadow: 0 12px 22px rgba(16, 34, 79, 0.08);
        padding: clamp(16px, 2vw, 24px);
    }

    .notification-toolbar {
        border: 1px solid #f0c9c9;
        border-radius: 10px;
        padding: 10px;
        display: grid;
        grid-template-columns: minmax(220px, 1.35fr) minmax(150px, 0.9fr) auto;
        gap: 10px;
        margin-bottom: 14px;
        background: #fffdfd;
    }

    .notification-field {
        min-height: 40px;
        border: 1px solid #d1daeb;
        border-radius: 8px;
        background: #ffffff;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0 12px;
        color: #4f5b7d;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .notification-field input,
    .notification-field select {
        width: 100%;
        border: 0;
        outline: none;
        background: transparent;
        font: inherit;
        color: #2f3e64;
    }

    .notification-action-btn {
        border: 1px solid #cfd8ea;
        color: #2e3c61;
        background: #f3f6fc;
        border-radius: 8px;
        min-height: 40px;
        padding: 0 14px;
        font-family: inherit;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
    }

    .notification-action-btn:hover {
        background: #e9f0fa;
        border-color: #b8c5df;
    }

    .notification-list {
        display: grid;
        gap: 8px;
    }

    .notification-item {
        border: 1px solid #d8e1f1;
        border-radius: 10px;
        background: #ffffff;
        padding: 12px;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 12px;
        align-items: start;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .notification-item.unread {
        background: #f5f8ff;
        border-color: #c5d9f1;
    }

    .notification-item:hover {
        background: #f9fbff;
        border-color: #bfd0e8;
    }

    .notification-icon {
        min-width: 36px;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: grid;
        place-items: center;
        font-size: 1.1rem;
        font-weight: 700;
    }

    .notification-icon.order {
        background: #fff0f0;
        color: #c92929;
    }

    .notification-icon.system {
        background: #f0f4ff;
        color: #1a588f;
    }

    .notification-icon.customer {
        background: #f0fff5;
        color: #188a4b;
    }

    .notification-icon.alert {
        background: #fff8f0;
        color: #c85f00;
    }

    .notification-content {
        display: grid;
        gap: 4px;
    }

    .notification-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        gap: 8px;
    }

    .notification-title {
        margin: 0;
        color: #1d2e59;
        font-size: 0.95rem;
        font-weight: 700;
    }

    .notification-time {
        color: #8899b0;
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .notification-message {
        color: #536184;
        font-size: 0.86rem;
        line-height: 1.4;
    }

    .notification-meta {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }

    .notification-badge {
        display: inline-block;
        font-size: 0.72rem;
        font-weight: 700;
        color: #ffffff;
        background: #1a588f;
        padding: 3px 8px;
        border-radius: 999px;
    }

    .notification-actions {
        display: flex;
        gap: 6px;
        justify-content: flex-end;
    }

    .notification-action {
        border: 0;
        background: transparent;
        color: #667493;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 4px 8px;
        cursor: pointer;
        transition: color 0.12s ease;
    }

    .notification-action:hover {
        color: #1a588f;
    }

    .notification-unread-badge {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #c92929;
        margin-right: 0;
    }

    .notification-pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 12px;
        padding-top: 14px;
        color: #667493;
        font-size: 0.9rem;
    }

    .notification-pagination .current {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        display: inline-grid;
        place-items: center;
        background: #162b5e;
        color: #fff;
        font-weight: 700;
    }

    .notification-empty {
        text-align: center;
        padding: 40px 20px;
        color: #677493;
    }

    .notification-empty strong {
        display: block;
        margin-bottom: 6px;
        color: #1f2f63;
        font-size: 1rem;
    }

    /* Modern Admin Chat Modal */
    .chat-modal {
        position: fixed; 
        bottom: 20px; 
        right: 20px; 
        width: 380px; 
        height: 500px; 
        background: #ffffff; 
        border-radius: 16px;
        box-shadow: 0 15px 35px rgba(16, 34, 79, 0.2); 
        display: flex; 
        flex-direction: column; 
        z-index: 1000;
        border: 1px solid #d6dfed;
        overflow: hidden;
        font-family: 'Sora', sans-serif;
    }

    .chat-header { 
        background: linear-gradient(135deg, #1a588f 0%, #162b5e 100%); 
        color: white; 
        padding: 16px; 
        display: flex; 
        justify-content: space-between; 
        align-items: center;
    }

    .chat-header span {
        font-weight: 700;
        font-size: 1rem;
    }

    .chat-header button {
        background: rgba(255,255,255,0.1);
        border: none;
        color: white;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        display: grid;
        place-items: center;
        transition: 0.2s;
    }

    .chat-header button:hover { background: rgba(255,255,255,0.2); }

    .chat-body { 
        flex: 1; 
        padding: 20px; 
        overflow-y: auto; 
        display: flex; 
        flex-direction: column; 
        gap: 12px; 
        background-color: #f8faff;
    }

    /* Message Bubbles */
    .msg { 
        max-width: 85%; 
        padding: 10px 14px; 
        font-size: 0.9rem; 
        line-height: 1.5;
        position: relative;
    }

    .msg.user { 
        align-self: flex-start; 
        background: #ffffff; 
        color: #2f3e64;
        border: 1px solid #d6dfed;
        border-radius: 4px 18px 18px 18px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.03);
    }

    .msg.admin { 
        align-self: flex-end; 
        background: #1a588f; 
        color: white; 
        border-radius: 18px 18px 4px 18px;
        box-shadow: 0 4px 10px rgba(26, 88, 143, 0.2);
    }

    .msg-time {
        display: block;
        font-size: 0.7rem;
        margin-top: 5px;
        opacity: 0.7;
    }

    /* Chat Footer */
    .chat-footer { 
        padding: 15px; 
        background: white;
        border-top: 1px solid #eee; 
        display: flex; 
        gap: 10px;
        align-items: center;
    }

    .chat-footer input { 
        flex: 1; 
        border: 1px solid #d1daeb; 
        border-radius: 25px; 
        padding: 10px 18px; 
        outline: none;
        font-size: 0.9rem;
        transition: border-color 0.2s;
    }

    .chat-footer input:focus { border-color: #1a588f; }

    .chat-footer button { 
        background: #1a588f;
        color: white;
        border: none;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        cursor: pointer;
        display: grid;
        place-items: center;
        transition: transform 0.2s, background 0.2s;
    }

    .chat-footer button:hover { 
        background: #162b5e;
        transform: scale(1.05);
    }

    @media (max-width: 900px) {
        .notification-toolbar {
            grid-template-columns: 1fr;
        }

        .notification-item {
            grid-template-columns: auto minmax(0, 1fr);
        }

        .notification-actions {
            grid-column: 1 / -1;
            margin-top: 8px;
        }
    }

    @media (max-width: 620px) {
        .notification-item {
            grid-template-columns: 1fr;
        }

        .notification-icon {
            width: 32px;
            height: 32px;
            font-size: 1rem;
        }

        .notification-actions {
            grid-column: 1 / -1;
            margin-top: 8px;
        }
    }
</style>

<article class="content-section" id="notification-management">
    <section class="notification-tab" data-notification-tab>
        <div class="notification-toolbar">
            <div class="notification-field">🔍 <input id="notificationSearchInput" type="text" placeholder="Search notifications..."></div>
            <div class="notification-field">▾ <select id="notificationFilterSelect">
                <option value="all">All Notifications</option>
                <option value="unread">Unread</option>
                <option value="order">Order Updates</option>
                <option value="customer">Customer Messages</option>
                <option value="system">System Alerts</option>
            </select></div>
            <button type="button" class="notification-action-btn" id="notificationMarkAllReadBtn">Mark all as read</button>
        </div>

        <div class="notification-list" id="notificationList"></div>

        <div class="notification-pagination" id="notificationPaginationLine"></div>
    </section>
</article>

<!-- Admin Chat Modal -->
<div id="chatModal" class="chat-modal" style="display:none;">
    <div class="chat-header">
        <span id="chatUserName">Customer Chat</span>
        <button type="button" onclick="closeChat()">✕</button>
    </div>
    <div id="chatBody" class="chat-body">
        <!-- Messages will load here -->
    </div>
    <div class="chat-footer">
        <input type="text" id="adminReplyInput" placeholder="Write a message...">
        <button type="button" id="sendReplyBtn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
        </button>
    </div>
</div>

<?php include APPPATH . 'Controllers/admin_function/notification_function.php'; ?>
