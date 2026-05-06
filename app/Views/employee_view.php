<?php $title = $title ?? 'Printopia - Employee Dashboard'; ?>
<?php $employeeName = $employeeName ?? (session()->get('user_name') ?? 'Employee User'); ?>
<?php $employeeRole = $employeeRole ?? (session()->get('role_name') ?? 'Employee'); ?>
<?= view('include/head_view', ['title' => $title]); ?>

    <style>
        .dashboard {
            flex: 1 0 auto;
            padding: 28px 0 38px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 24px;
            align-items: start;
        }

        .sidebar,
        .card,
        .panel {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        .sidebar {
            padding: 18px 16px;
            position: sticky;
            top: 96px;
        }

        .profile {
            border-bottom: 1px solid #edf2f8;
            padding: 8px 8px 14px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 2px solid #dbe4f4;
            display: grid;
            place-items: center;
            font-size: 1.2rem;
            color: #21356d;
            background: linear-gradient(160deg, #f7faff 0%, #e9eef8 100%);
        }

        .profile h4 {
            margin: 0 0 6px;
            color: #1f2f63;
            font-size: 1.16rem;
        }

        .profile .badge {
            display: inline-block;
            font-size: 0.74rem;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(180deg, #dca218 0%, #be870c 100%);
            padding: 4px 10px;
            border-radius: 999px;
        }

        .menu {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 6px;
        }

        .menu li a {
            display: block;
            border-radius: 8px;
            padding: 11px 12px;
            color: #2f3857;
            font-weight: 600;
            font-size: 0.95rem;
            border-left: 3px solid transparent;
            transition: all 0.16s ease;
        }

        .menu li a.active {
            background: linear-gradient(90deg, #e8f1ff 0%, #f2f6ff 100%);
            color: #152a5e;
            border-left-color: #1e91d6;
            border-color: #dde6f7;
            box-shadow: inset 0 2px 8px rgba(30, 145, 214, 0.08);
        }

        .menu li a:hover {
            background: #f2f6ff;
            color: #152a5e;
            border-color: #dde6f7;
            border-left-color: #b8d7f5;
            transform: translateX(2px);
        }

        .employee-picker {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #edf2f8;
        }

        .employee-picker label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: #4f5d7f;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .employee-picker select {
            width: 100%;
            border: 1px solid #d7e0f1;
            border-radius: 8px;
            padding: 8px 10px;
            font-family: inherit;
            font-size: 0.88rem;
            color: #24345f;
            background: #fff;
        }

        .content {
            display: grid;
            gap: 14px;
        }

        .tab-section {
            display: none;
            gap: 14px;
        }

        .tab-section.active {
            display: grid;
        }

        .task-frame-panel {
            background: transparent;
            border: 0;
            border-radius: 0;
            padding: 0;
            box-shadow: none;
        }

        .task-frame-panel h3 {
            margin: 0 0 8px;
            color: #1f2430;
            font-size: 1.5rem;
        }

        .task-embed {
            width: 100%;
            min-height: 680px;
            height: 78vh;
            border: 1px solid #d6dfef;
            border-radius: 12px;
            background: #ffffff;
            display: block;
            box-shadow: 0 12px 22px rgba(16, 34, 79, 0.08);
        }

        .panel-empty {
            padding: 26px 18px;
            border: 1px dashed #d8e2f3;
            border-radius: 10px;
            color: #64708a;
            font-size: 0.9rem;
            text-align: center;
            background: #f9fbff;
        }

        .status-msg {
            font-size: 0.82rem;
            color: #5d6b88;
            margin-top: 8px;
            line-height: 1.4;
        }

        .status-msg strong {
            color: #1f2f63;
        }

        .heading {
            margin: 0;
            color: #2b3346;
            font-size: 2.2rem;
            letter-spacing: 0.2px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            max-width: 1040px;
        }

        .card {
            padding: 16px 18px;
            border-color: #e8edf8;
            box-shadow: var(--soft-shadow);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: "";
            position: absolute;
            inset: 0;
            border-top: 3px solid transparent;
        }

        .card.task::before {
            border-top-color: #f0b0a8;
        }

        .card.completed::before {
            border-top-color: #86d39a;
        }

        .card.notification::before {
            border-top-color: #f3c972;
        }

        .card h5 {
            margin: 0;
            color: #596079;
            font-size: 0.93rem;
            font-weight: 600;
        }

        .card strong {
            display: block;
            margin-top: 4px;
            color: #29355d;
            font-size: 2.2rem;
            line-height: 1;
        }

        .card .icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 1.4rem;
            color: #2a3150;
            background: #f4f7fd;
            border: 1px solid #e2e9f7;
        }

        .panels {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .panel {
            padding: 18px;
            min-height: 340px;
        }

        .panel h3 {
            margin: 0 0 14px;
            color: #2a3348;
            font-size: 1.15rem;
            letter-spacing: 0.2px;
        }

        .task-list {
            display: grid;
            gap: 12px;
        }

        /* Make task container blend with surrounding UI and ensure clickability */
        .task-list-container {
            background: transparent;
            border: none;
            padding: 0;
        }

        .task-item {
            border: 1px solid #e8edf7;
            border-radius: 12px;
            padding: 12px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: linear-gradient(180deg, #fbfdff 0%, #f6f9ff 100%);
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }

        .task-item:hover {
            transform: translateY(-1px);
            box-shadow: var(--soft-shadow);
        }

        .task-button {
            width: 100%;
            border: 0;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
            color: inherit;
            pointer-events: auto;
            position: relative;
            z-index: 2;
        }

        .employee-task-modal {
            position: fixed;
            inset: 0;
            background: rgba(18, 28, 48, 0.55);
            z-index: 120;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }

        .employee-task-modal.show {
            display: flex;
        }

        .employee-task-modal-card {
            width: min(780px, 96vw);
            max-height: 85vh;
            overflow: auto;
            background: #fff;
            border-radius: 14px;
            border: 1px solid #dfe7f5;
            box-shadow: 0 20px 42px rgba(16, 34, 79, 0.24);
        }

        .employee-task-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 14px 16px;
            background: #0f1b35;
            color: #fff;
            border-top-left-radius: 14px;
            border-top-right-radius: 14px;
        }

        .employee-task-modal-head h4 {
            margin: 0;
            font-size: 1.12rem;
        }

        .employee-task-modal-close {
            border: 0;
            background: transparent;
            color: #fff;
            font-size: 1.5rem;
            line-height: 1;
            cursor: pointer;
        }

        .employee-task-modal-body {
            padding: 14px 16px 18px;
        }

        .employee-task-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 12px;
            color: #2a3553;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .employee-task-box {
            border: 1px solid #e2e9f5;
            border-radius: 10px;
            background: #f9fbff;
            padding: 12px;
            white-space: pre-wrap;
            line-height: 1.55;
            color: #263251;
            font-size: 0.9rem;
            margin-bottom: 12px;
        }

        #employeeChecklistContainer {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 10px;
            white-space: normal;
            line-height: 1.25;
        }

        .employee-task-checklist-item {
            display: grid;
            grid-template-columns: 18px minmax(0, 1fr) auto;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            color: #2a3552;
            font-size: 0.88rem;
            border-radius: 10px;
            border: 1px solid #e4ebf7;
            background: linear-gradient(180deg, #ffffff 0%, #f7faff 100%);
            margin-bottom: 0;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease;
        }

        .employee-task-checklist-item[data-is-assigned="yes"] {
            cursor: pointer;
        }

        .employee-task-checklist-item[data-is-assigned="yes"]:hover {
            background: linear-gradient(180deg, #f9fcff 0%, #edf5ff 100%);
            border-color: #c7dbf7;
            color: #1d66c2;
            box-shadow: 0 10px 18px rgba(26, 60, 117, 0.08);
            transform: translateY(-1px);
        }

        .employee-task-checklist-item.done {
            border-color: rgba(47, 179, 68, 0.22);
            background: linear-gradient(180deg, #f3fbf4 0%, #eaf8ed 100%);
        }

        .employee-task-checklist-item.done .employee-task-checklist-text {
            text-decoration: line-through;
            color: #4d8b59;
        }

        .employee-task-checklist-item[data-is-assigned="yes"].done:hover {
            background: linear-gradient(180deg, #eef8f0 0%, #e1f3e5 100%);
            border-color: rgba(47, 179, 68, 0.28);
            color: #2f7a3d;
            box-shadow: 0 10px 18px rgba(47, 179, 68, 0.08);
            transform: translateY(-1px);
        }

        .employee-task-checklist-mark {
            width: 18px;
            text-align: center;
            font-size: 1rem;
            line-height: 1;
            flex: 0 0 auto;
        }

        .employee-task-checklist-text {
            min-width: 0;
            line-height: 1.4;
        }

        .employee-task-checklist-by {
            white-space: nowrap;
            margin-left: 8px;
            color: #6a748d;
            font-size: 0.8rem;
            text-decoration: none;
        }

        .task-meta {
            color: #65708a;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .task-name {
            margin-top: 2px;
            color: #2b344d;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .tag {
            display: inline-block;
            border-radius: 999px;
            padding: 6px 14px;
            color: #ffffff;
            font-size: 0.74rem;
            font-weight: 700;
            min-width: 74px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        }

        .tag.pending {
            background: linear-gradient(180deg, #f4b324 0%, #d89209 100%);
            box-shadow: 0 4px 10px rgba(212, 146, 9, 0.3);
        }

        .tag.todo {
            background: var(--danger);
        }

        .tag.done {
            background: linear-gradient(180deg, #2fb344 0%, #208637 100%);
            box-shadow: 0 4px 10px rgba(47, 179, 68, 0.28);
        }

        .site-footer {
            margin-top: auto;
            background: var(--brand-gold);
            border-top: 1px solid #cc9516;
            color: #172a5d;
            padding: 40px 0 18px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
            gap: 34px;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.3rem;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .site-footer h5 {
            margin: 0 0 12px;
            font-size: 1.08rem;
        }

        .site-footer p,
        .site-footer li {
            margin: 0;
            font-size: 0.92rem;
            line-height: 1.65;
        }

        .site-footer ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 7px;
        }

        .footer-bottom {
            margin-top: 24px;
            padding-top: 14px;
            border-top: 1px solid rgba(16, 34, 79, 0.35);
            text-align: center;
            font-size: 0.88rem;
            font-weight: 600;
        }

        @media (max-width: 1180px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
            }

            .panels {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .topbar .container,
            .site-footer .container {
                padding-left: 14px;
                padding-right: 14px;
            }

            .topbar-inner {
                flex-wrap: wrap;
                min-height: auto;
                padding: 14px 0;
            }

            .main-nav {
                width: 100%;
                flex-wrap: wrap;
                gap: 16px;
                justify-content: center;
            }

            .logo,
            .user-menu {
                flex: 0 0 auto;
                margin-left: 0;
            }

            .stats {
                grid-template-columns: 1fr;
                max-width: 100%;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <?= view('include/nav_view', ['activePage' => '', 'userLabel' => 'Employee User']); ?>

    <main class="dashboard">
        <div class="container dashboard-grid">
            <aside class="sidebar">
                <div class="profile">
                    <div class="profile-avatar">EMP</div>
                    <div>
                        <h4>Employee User</h4>
                        <span class="badge">Employee</span>
                    </div>
                </div>

                <ul class="menu" id="employeeTabMenu">
                    <li><a href="#" data-tab="overview" class="active">Dashboard Overview</a></li>
                    <li><a href="#" data-tab="tasks">Task</a></li>
                    <li><a href="#" data-tab="notifications">Notification</a></li>
                    <li><a href="#" data-tab="notification-management" style="display:none;">Notification Management</a></li>
                    <li><a href="#" data-tab="calendar-management" style="display:none;">Calendar</a></li>
                    <li><a href="#" data-tab="gallery-management" style="display:none;">Gallery Management</a></li>
                    <li><a href="#" data-tab="order-management" style="display:none;">Order Management</a></li>
                    <li><a href="#" data-tab="inventory-management" style="display:none;">Inventory Management</a></li>
                    <li><a href="#" data-tab="account-management" style="display:none;">Account Management</a></li>
                    <li><a href="#" data-tab="task-management" style="display:none;">Task Management</a></li>
                    <li><a href="#" data-tab="discount-management" style="display:none;">Discount Management</a></li>
                    <li><a href="#" data-tab="control-management" style="display:none;">Control Management</a></li>
                </ul>

                <div class="employee-picker">
                    <label>Employee</label>
                    <div class="status-msg" id="employeeIdentityMsg"></div>
                    <div class="status-msg" id="employeeStatusMsg">Loading tasks from Trello...</div>
                </div>
            </aside>

            <section class="content">
                <?= view('employee_tab/dashboard_tab'); ?>
                <?= view('employee_tab/task_tab'); ?>
                <?= view('employee_tab/notification_tab'); ?>

                <div class="tab-section" id="tab-calendar-management">
                    <?= view('admin_tab/calendar_tab'); ?>
                </div>

                <div class="tab-section" id="tab-notification-management">
                    <?= view('admin_tab/notification_tab'); ?>
                </div>

                <div class="tab-section" id="tab-gallery-management">
                    <?= view('admin_tab/gallery_tab'); ?>
                </div>

                <div class="tab-section" id="tab-order-management">
                    <?= view('admin_tab/order_tab'); ?>
                </div>

                <div class="tab-section" id="tab-inventory-management">
                    <?= view('admin_tab/inventory_tab'); ?>
                </div>

                <div class="tab-section" id="tab-account-management">
                    <?= view('admin_tab/account_tab'); ?>
                </div>

                <div class="tab-section" id="tab-task-management">
                    <?= view('admin_tab/task_tab'); ?>
                </div>

                <div class="tab-section" id="tab-discount-management">
                    <?= view('admin_tab/discount_tab'); ?>
                </div>

                <div class="tab-section" id="tab-control-management">
                    <?= view('admin_tab/control_tab'); ?>
                </div>

            </section>
        </div>
    </main>

    <?= view('include/foot_view'); ?>
    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>

    <div class="employee-task-modal" id="employeeTaskModal" aria-hidden="true">
        <div class="employee-task-modal-card">
            <div class="employee-task-modal-head">
                <h4 id="employeeTaskModalTitle">Task Details</h4>
                <button type="button" class="employee-task-modal-close" id="employeeTaskModalClose" aria-label="Close">&times;</button>
            </div>
            <div class="employee-task-modal-body" id="employeeTaskModalBody"></div>
        </div>
    </div>

    <?php include APPPATH . 'Controllers/employee_employee_function/employee_page_script.php'; ?>
</body>
</html>

