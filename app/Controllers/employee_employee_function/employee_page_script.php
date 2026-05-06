<script>
const TRELLO_PROXY_URL = <?= json_encode(base_url('trello-task/proxy')); ?>;
        const CURRENT_EMPLOYEE_NAME = <?= json_encode(trim((string) ($employeeName ?? session()->get('user_name') ?? ''))); ?>;
        const CHECKED_BY_STORAGE_KEY = 'checklistCheckedBy';
        const CONTROL_SETTINGS_KEY = 'printopiaControlSettingsV1';
        const EMPLOYEE_TASK_CACHE_KEY = 'printopiaEmployeeTaskCacheV1';
        const EMPLOYEE_TASK_CACHE_MAX_AGE_MS = 3 * 60 * 1000;
    const EMPLOYEE_SUPABASE_URL = 'https://minktbutnmxwcinfxwpa.supabase.co';
    const EMPLOYEE_SUPABASE_KEY = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs';
    const CHECKLIST_CHECKED_BY_TABLE = 'task_status_tbl';
    const employeeSupabaseClient = (typeof supabase !== 'undefined' && EMPLOYEE_SUPABASE_URL && EMPLOYEE_SUPABASE_KEY)
        ? supabase.createClient(EMPLOYEE_SUPABASE_URL, EMPLOYEE_SUPABASE_KEY)
        : null;
    try {
        console.log('employee-page: employeeSupabaseClient created?', !!employeeSupabaseClient, 'EMPLOYEE_SUPABASE_KEY length:', typeof EMPLOYEE_SUPABASE_KEY === 'string' ? EMPLOYEE_SUPABASE_KEY.length : 'undefined');
    } catch (e) {
        // ignore
    }
    let checklistCheckedByLoadPromise = null;

        const state = {
            selectedEmployee: CURRENT_EMPLOYEE_NAME || 'Employee',
            tasks: []
        };

        // Employee task list UI state (search + pagination)
        const employeeTaskUi = {
            search: '',
            page: 1,
            pageSize: 8
        };

        function getFilteredEmployeeTasks(tasks) {
            const q = String(employeeTaskUi.search || '').trim().toLowerCase();
            if (!q) return Array.isArray(tasks) ? tasks : [];

            return (tasks || []).filter(function (task) {
                const hay = [
                    String(task.cardName || ''),
                    String(task.orderRef || ''),
                    String(task.description || ''),
                    String(task.listName || ''),
                    ...(Array.from(extractAssigneeNamesFromCard(task) || []) )
                ].join(' ').toLowerCase();
                return hay.indexOf(q) !== -1;
            });
        }

        function renderPaginatedTasks(containerId, tasks) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const filtered = getFilteredEmployeeTasks(tasks || []);
            const total = filtered.length;
            const pageSize = Number(employeeTaskUi.pageSize) || 8;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (employeeTaskUi.page > totalPages) employeeTaskUi.page = totalPages;
            const start = (employeeTaskUi.page - 1) * pageSize;
            const pageItems = filtered.slice(start, start + pageSize);

            // Render items using existing renderTaskItems markup
            renderTaskItems(containerId, pageItems);

            // Update pagination UI
            const pageInfo = document.getElementById('employeeTaskPageInfo');
            if (pageInfo) {
                pageInfo.textContent = `Page ${employeeTaskUi.page} of ${totalPages} (${total} tasks)`;
            }

            const prev = document.getElementById('employeeTaskPrev');
            const next = document.getElementById('employeeTaskNext');
            if (prev) prev.disabled = employeeTaskUi.page <= 1;
            if (next) next.disabled = employeeTaskUi.page >= totalPages;
        }

        function setupEmployeeTaskPaginationBindings() {
            const prev = document.getElementById('employeeTaskPrev');
            const next = document.getElementById('employeeTaskNext');
            const pageSize = document.getElementById('employeeTaskPageSize');
            const searchInput = document.getElementById('employeeTaskSearchInput');

            if (prev && prev.dataset.bound !== 'true') {
                prev.dataset.bound = 'true';
                prev.addEventListener('click', function () {
                    if (employeeTaskUi.page <= 1) return;
                    employeeTaskUi.page -= 1;
                    renderPaginatedTasks('allTaskList', state.tasks);
                });
            }

            if (next && next.dataset.bound !== 'true') {
                next.dataset.bound = 'true';
                next.addEventListener('click', function () {
                    employeeTaskUi.page += 1;
                    renderPaginatedTasks('allTaskList', state.tasks);
                });
            }

            if (pageSize && pageSize.dataset.bound !== 'true') {
                pageSize.dataset.bound = 'true';
                pageSize.value = String(employeeTaskUi.pageSize);
                pageSize.addEventListener('change', function () {
                    const parsed = Number.parseInt(pageSize.value, 10);
                    employeeTaskUi.pageSize = Number.isFinite(parsed) && parsed > 0 ? parsed : 8;
                    employeeTaskUi.page = 1;
                    renderPaginatedTasks('allTaskList', state.tasks);
                });
            }

            if (searchInput && searchInput.dataset.bound !== 'true') {
                searchInput.dataset.bound = 'true';
                let debounce = null;
                searchInput.addEventListener('input', function () {
                    if (debounce) clearTimeout(debounce);
                    debounce = setTimeout(function () {
                        employeeTaskUi.search = String(searchInput.value || '').trim();
                        employeeTaskUi.page = 1;
                        renderPaginatedTasks('allTaskList', state.tasks);
                    }, 250);
                });
            }
        }

        function normalizeEmployeeName(value) {
            return normalize(value).replace(/[^a-z0-9]+/g, ' ').replace(/\s+/g, ' ').trim();
        }

        function normalizeEmployeeRole(role, customRole = '') {
            const normalizedRole = normalize(role);
            const normalizedCustomRole = String(customRole || '').trim();

            if (!normalizedRole) {
                return 'Employee';
            }

            const roleLabels = {
                production: 'Production Staff',
                designer: 'Designer',
                operator: 'Machine Operator',
                'quality-control': 'Quality Control',
                others: normalizedCustomRole || 'Employee'
            };

            return roleLabels[normalizedRole] || normalizedCustomRole || normalizedRole.replace(/-/g, ' ').replace(/\b\w/g, function (match) {
                return match.toUpperCase();
            });
        }

        function getEmployeeAvatar(role) {
            const normalizedRole = normalize(role);

            if (normalizedRole.includes('design')) return 'DES';
            if (normalizedRole.includes('print') || normalizedRole.includes('production')) return 'PRO';
            if (normalizedRole.includes('quality') || normalizedRole.includes('check')) return 'QAC';
            if (normalizedRole.includes('pack') || normalizedRole.includes('ship') || normalizedRole.includes('finishing')) return 'PKG';
            if (normalizedRole.includes('service')) return 'SRV';
            return 'EMP';
        }

        function getEmployeeColor(employeeName) {
            const palette = ['#FF6B6B', '#4ECDC4', '#95E1D3', '#F38181', '#AA96DA', '#FCBAD3', '#81A1C1', '#FFD166'];
            const value = String(employeeName || '').trim().toLowerCase();

            if (!value) {
                return palette[0];
            }

            let hash = 0;
            for (let index = 0; index < value.length; index += 1) {
                hash = (hash * 31 + value.charCodeAt(index)) >>> 0;
            }

            return palette[hash % palette.length];
        }

        function getCurrentEmployeeName() {
            return normalizeEmployeeName(state.selectedEmployee);
        }

        function getCalendarAssignments() {
            try {
                const raw = JSON.parse(localStorage.getItem(CONTROL_SETTINGS_KEY) || '{}');
                return raw?.adminEmployeeAccess?.['calendar-management'] || {};
            } catch (error) {
                return {};
            }
        }

        function getAdminEmployeeAssignments() {
            try {
                const raw = JSON.parse(localStorage.getItem(CONTROL_SETTINGS_KEY) || '{}');
                return raw?.adminEmployeeAccess || {};
            } catch (error) {
                return {};
            }
        }

        function getAssignedAdminTabsForCurrentEmployee() {
            const currentEmployee = getCurrentEmployeeName();
            const assignments = getAdminEmployeeAssignments();
            return Object.entries(assignments)
                .filter(([, map]) => map && map[currentEmployee])
                .map(([sectionKey]) => sectionKey);
        }

        function isCalendarAllowedForCurrentEmployee() {
            const assignments = getCalendarAssignments();
            const currentEmployee = getCurrentEmployeeName();
            return Boolean(assignments[currentEmployee]);
        }

        function esc(text) {
            return String(text || '').replace(/[&<>"']/g, function (m) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[m];
            });
        }

        function normalizeChecklistLabel(value) {
            let text = String(value || '').trim();
            text = text
                .replace(/\u00e2\u2020\u2019/g, '->')
                .replace(/\u2192/g, '->')
                .replace(/^\s*[^A-Za-z0-9]+\s*/, '');
            return text;
        }

        function splitChecklistLabelAndAssignees(value) {
            const raw = normalizeChecklistLabel(value);
            const parts = raw.split(/\s(?:->|=>|:|\u2014|\u2013|-)+\s/);
            if (parts.length < 2) {
                return { label: raw, assigneesText: '' };
            }

            return {
                label: String(parts[0] || '').trim(),
                assigneesText: String(parts.slice(1).join(',') || '').trim()
            };
        }

        function normalize(text) {
            return String(text || '').trim().toLowerCase();
        }

        function getEmployeeNameVariants(name) {
            const normalized = normalizeEmployeeName(name);
            if (!normalized) {
                return [];
            }

            const firstName = normalized.split(' ')[0];
            return Array.from(new Set([normalized, firstName]));
        }

        function employeeNamesMatch(leftName, rightName) {
            const leftVariants = getEmployeeNameVariants(leftName);
            const rightVariants = getEmployeeNameVariants(rightName);

            return leftVariants.some(function (leftVariant) {
                const compactLeft = String(leftVariant || '').replace(/\s+/g, '');

                return rightVariants.some(function (rightVariant) {
                    const compactRight = String(rightVariant || '').replace(/\s+/g, '');
                    return leftVariant === rightVariant || compactLeft === compactRight || compactLeft.includes(compactRight) || compactRight.includes(compactLeft);
                });
            });
        }

        function isChecklistItemAssignedToCurrentEmployee(itemName) {
            const assignees = parseChecklistAssignees(itemName);
            if (!assignees.length) {
                return false;
            }

            return assignees.some(function (assignee) {
                return employeeNamesMatch(state.selectedEmployee, assignee);
            });
        }

        function getEmployeeTaskCacheStore() {
            try {
                return JSON.parse(localStorage.getItem(EMPLOYEE_TASK_CACHE_KEY) || '{}');
            } catch (error) {
                return {};
            }
        }

        function readCachedEmployeeTasks(employeeName) {
            const normalizedEmployee = normalize(employeeName);
            if (!normalizedEmployee) {
                return null;
            }

            const store = getEmployeeTaskCacheStore();
            const cachedEntry = store[normalizedEmployee];
            if (!cachedEntry || !Array.isArray(cachedEntry.tasks)) {
                return null;
            }

            const cachedAt = Number(cachedEntry.cachedAt) || 0;
            if (!cachedAt || (Date.now() - cachedAt) > EMPLOYEE_TASK_CACHE_MAX_AGE_MS) {
                return null;
            }

            return cachedEntry;
        }

        function writeCachedEmployeeTasks(employeeName, tasks) {
            const normalizedEmployee = normalize(employeeName);
            if (!normalizedEmployee) {
                return;
            }

            try {
                const store = getEmployeeTaskCacheStore();
                store[normalizedEmployee] = {
                    cachedAt: Date.now(),
                    tasks: Array.isArray(tasks) ? tasks : []
                };
                localStorage.setItem(EMPLOYEE_TASK_CACHE_KEY, JSON.stringify(store));
            } catch (error) {
                // Ignore cache write errors so task rendering never fails.
            }
        }

        function getChecklistCheckedByMap() {
            try {
                return JSON.parse(localStorage.getItem(CHECKED_BY_STORAGE_KEY) || '{}');
            } catch (error) {
                console.warn('Failed to parse checklist checked-by map:', error);
                return {};
            }
        }

        function writeChecklistCheckedByMap(map) {
            localStorage.setItem(CHECKED_BY_STORAGE_KEY, JSON.stringify(map || {}));
        }

        async function loadChecklistCheckedByState() {
            if (checklistCheckedByLoadPromise) {
                return checklistCheckedByLoadPromise;
            }

            checklistCheckedByLoadPromise = (async function () {
                const localMap = getChecklistCheckedByMap();

                if (!employeeSupabaseClient) {
                            // Fallback to server-side proxy if supabase client not present
                            try {
                                const resp = await fetch(TRELLO_PROXY_URL.replace('/proxy', '/task_status/load'), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                });
                                if (resp.ok) {
                                    const data = await resp.json();
                                    const nextMap = {};
                                    (Array.isArray(data) ? data : []).forEach(function (row) {
                                        const cardId = String(row?.card_id || '').trim();
                                        const itemId = String(row?.item_id || '').trim();
                                        const name = String(row?.checker_name || '').trim();
                                        if (!cardId || !itemId || !name) return;
                                        if (!nextMap[cardId]) nextMap[cardId] = {};
                                        nextMap[cardId][itemId] = { name: name, checkedAt: String(row?.check_at || '').trim() };
                                    });
                                    writeChecklistCheckedByMap(nextMap);
                                    return nextMap;
                                }
                            } catch (e) {
                                console.warn('Server proxy load failed', e);
                            }
                            return localMap;
                }
                        const { data, error } = await employeeSupabaseClient
                            .from(CHECKLIST_CHECKED_BY_TABLE)
                            .select('card_id, item_id, checker_name, check_at');

                        if (error) {
                            console.warn('Failed to load checklist checked-by data from Supabase:', error.message || error);
                            // If API key invalid or other auth error, fallback to server proxy
                            try {
                                const resp = await fetch(TRELLO_PROXY_URL.replace('/proxy', '/task_status/load'), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                });
                                if (resp.ok) {
                                    const data2 = await resp.json();
                                    const nextMap = {};
                                    (Array.isArray(data2) ? data2 : []).forEach(function (row) {
                                        const cardId = String(row?.card_id || '').trim();
                                        const itemId = String(row?.item_id || '').trim();
                                        const name = String(row?.checker_name || '').trim();
                                        if (!cardId || !itemId || !name) return;
                                        if (!nextMap[cardId]) nextMap[cardId] = {};
                                        nextMap[cardId][itemId] = { name: name, checkedAt: String(row?.check_at || '').trim() };
                                    });
                                    writeChecklistCheckedByMap(nextMap);
                                    return nextMap;
                                }
                            } catch (e) {
                                console.warn('Server proxy fallback failed', e);
                            }
                            return localMap;
                        }

                        const nextMap = {};
                        (Array.isArray(data) ? data : []).forEach(function (row) {
                            const cardId = String(row?.card_id || '').trim();
                            const itemId = String(row?.item_id || '').trim();
                            const name = String(row?.checker_name || '').trim();

                            if (!cardId || !itemId || !name) {
                                return;
                            }

                            if (!nextMap[cardId]) {
                                nextMap[cardId] = {};
                            }

                            nextMap[cardId][itemId] = {
                                name: name,
                                checkedAt: String(row?.check_at || '').trim()
                            };
                        });

                        writeChecklistCheckedByMap(nextMap);
                        return nextMap;
            })();

            return checklistCheckedByLoadPromise;
        }

        function getChecklistCheckedBy(cardId, itemId) {
            const info = getChecklistCheckedByInfo(cardId, itemId);
            return info ? info.name : '';
        }

        function getChecklistCheckedByInfo(cardId, itemId) {
            const map = getChecklistCheckedByMap();
            const raw = map?.[cardId]?.[itemId];
            if (!raw) {
                return null;
            }

            if (typeof raw === 'string') {
                return { name: raw, checkedAt: '' };
            }

            if (typeof raw === 'object') {
                return {
                    name: raw.name || '',
                    checkedAt: raw.checkedAt || ''
                };
            }

            return null;
        }

        function setChecklistCheckedBy(cardId, itemId, checkedByName, checkedAt) {
            const map = getChecklistCheckedByMap();
            if (!map[cardId]) {
                map[cardId] = {};
            }
            map[cardId][itemId] = {
                name: checkedByName,
                checkedAt: checkedAt || new Date().toISOString()
            };
            writeChecklistCheckedByMap(map);

            if (!employeeSupabaseClient) {
                // Use server proxy if no client available
                void (async function () {
                    try {
                        await fetch(TRELLO_PROXY_URL.replace('/proxy', '/task_status/save'), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({ card_id: normalizedCardId, item_id: normalizedItemId, checker_name: normalizedName, check_at: normalizedCheckedAt })
                        });
                    } catch (e) {
                        console.warn('Failed to save checklist row via server proxy', e);
                    }
                })();
                return;
            }

            const normalizedCardId = String(cardId || '').trim();
            const normalizedItemId = String(itemId || '').trim();
            const normalizedName = String(checkedByName || '').trim();
            const normalizedCheckedAt = checkedAt || new Date().toISOString();

            if (!normalizedCardId || !normalizedItemId || !normalizedName) {
                return;
            }

            void (async function () {
                const payload = {
                    card_id: normalizedCardId,
                    item_id: normalizedItemId,
                    checker_name: normalizedName,
                    check_at: normalizedCheckedAt,
                    task_status_name: 'checked'
                };

                // If client exists, let it handle persistence; otherwise we already returned after calling server proxy.
                const { data: existingRow, error: lookupError } = await employeeSupabaseClient
                    .from(CHECKLIST_CHECKED_BY_TABLE)
                    .select('task_status_id')
                    .eq('card_id', normalizedCardId)
                    .eq('item_id', normalizedItemId)
                    .maybeSingle();

                if (lookupError) {
                    console.warn('Failed to look up checklist row in Supabase:', lookupError.message || lookupError);
                    // Try server proxy save fallback
                    try {
                        await fetch(TRELLO_PROXY_URL.replace('/proxy', '/task_status/save'), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({ card_id: normalizedCardId, item_id: normalizedItemId, checker_name: normalizedName, check_at: normalizedCheckedAt })
                        });
                    } catch (e) {
                        console.warn('Server proxy save fallback failed', e);
                    }
                    return;
                }

                const request = existingRow?.task_status_id
                    ? employeeSupabaseClient
                        .from(CHECKLIST_CHECKED_BY_TABLE)
                        .update(payload)
                        .eq('task_status_id', existingRow.task_status_id)
                    : employeeSupabaseClient
                        .from(CHECKLIST_CHECKED_BY_TABLE)
                        .insert([payload]);

                const { error: saveError } = await request;
                if (saveError) {
                    console.warn('Failed to save checklist row to Supabase:', saveError.message || saveError);
                }
            })();
        }

        function formatCheckedByText(info) {
            if (!info || !info.name) {
                return '';
            }

            if (!info.checkedAt) {
                return `Checked by: ${info.name}`;
            }

            const checkedAt = new Date(info.checkedAt);
            if (Number.isNaN(checkedAt.getTime())) {
                return `Checked by: ${info.name}`;
            }

            const timestamp = checkedAt.toLocaleString('en-US', {
                month: 'short',
                day: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            return `Checked by: ${info.name} - ${timestamp}`;
        }

        function getChecklistAssigneeName(itemName) {
            const raw = String(itemName || '').trim();
            if (!raw) {
                return '';
            }

            const match = raw.match(/\s(?:->|=>|:|\u2014|\u2013|-)+\s(.+)$/);
            if (!match || !match[1]) {
                return '';
            }

            return String(match[1]).split(',')[0].trim();
        }

        function resolveCheckedByDisplayName(itemName, info) {
            const storedName = String(info?.name || '').trim();
            // If it's a specific name (not "admin" or "employee"), return it
            if (storedName && !/^(admin|employee)$/i.test(storedName)) {
                return storedName;
            }

            // Try to get the assignee name from the item name
            const assigneeName = getChecklistAssigneeName(itemName);
            if (assigneeName) {
                return assigneeName;
            }

            // Fall back to selected employee or the generic "Admin"
            if (storedName && /^admin$/i.test(storedName)) {
                return 'Admin';
            }

            return state.selectedEmployee || CURRENT_EMPLOYEE_NAME || storedName;
        }

        function clearChecklistCheckedBy(cardId, itemId) {
            const map = getChecklistCheckedByMap();
            if (!map[cardId]) return;

            delete map[cardId][itemId];
            if (Object.keys(map[cardId]).length === 0) {
                delete map[cardId];
            }
            writeChecklistCheckedByMap(map);

            if (!employeeSupabaseClient) {
                // Use server proxy to delete
                void (async function () {
                    try {
                        await fetch(TRELLO_PROXY_URL.replace('/proxy', '/task_status/delete'), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({ card_id: normalizedCardId, item_id: normalizedItemId })
                        });
                    } catch (e) {
                        console.warn('Server proxy delete failed', e);
                    }
                })();
                return;
            }

            const normalizedCardId = String(cardId || '').trim();
            const normalizedItemId = String(itemId || '').trim();
            if (!normalizedCardId || !normalizedItemId) {
                return;
            }

            void (async function () {
                const { data: existingRow, error: lookupError } = await employeeSupabaseClient
                    .from(CHECKLIST_CHECKED_BY_TABLE)
                    .select('task_status_id')
                    .eq('card_id', normalizedCardId)
                    .eq('item_id', normalizedItemId)
                    .maybeSingle();

                if (lookupError || !existingRow?.task_status_id) {
                    // attempt server proxy delete whether or not row exists
                    try {
                        await fetch(TRELLO_PROXY_URL.replace('/proxy', '/task_status/delete'), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({ card_id: normalizedCardId, item_id: normalizedItemId })
                        });
                    } catch (e) {
                        console.warn('Server proxy delete fallback failed', e);
                    }
                    return;
                }

                const { error: deleteError } = await employeeSupabaseClient
                    .from(CHECKLIST_CHECKED_BY_TABLE)
                    .delete()
                    .eq('task_status_id', existingRow.task_status_id);

                if (deleteError) {
                    console.warn('Failed to delete checklist row from Supabase:', deleteError.message || deleteError);
                }
            })();
        }

        function getCurrentEmployeeDisplayName() {
            return state.selectedEmployee || CURRENT_EMPLOYEE_NAME || 'Employee';
        }

        async function trelloRequest(endpoint) {
            const response = await fetch(TRELLO_PROXY_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ endpoint, method: 'GET' })
            });

            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`Trello API error (${response.status}): ${errorText}`);
            }

            return response.json();
        }

        async function trelloRequestWithMethod(endpoint, method, body) {
            const response = await fetch(TRELLO_PROXY_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ endpoint, method, body })
            });

            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`Trello API error (${response.status}): ${errorText}`);
            }

            if (response.status === 204) {
                return null;
            }
            return response.json();
        }

        function parseChecklistAssignees(itemName) {
            const parsed = splitChecklistLabelAndAssignees(itemName);
            if (!parsed.assigneesText) {
                return [];
            }

            return parsed.assigneesText
                .split(',')
                .map(function (name) { return normalize(name); })
                .filter(function (name) { return name && name !== 'unassigned'; });
        }

        function listStatusTag(listName) {
            const name = normalize(listName);
            if (name.includes('done') || name.includes('completed') || name.includes('complete') || name.includes('finished')) {
                return 'done';
            }
            if (name.includes('todo') || name.includes('to do') || name.includes('backlog')) {
                return 'todo';
            }
            return 'pending';
        }

        function taskCompletionTag(task, employeeName) {
            const selected = normalize(employeeName || state.selectedEmployee);

            const checklists = Array.isArray(task && task.checklists) ? task.checklists : [];
            const allItems = checklists.flatMap(function (checklist) {
                return Array.isArray(checklist.checkItems) ? checklist.checkItems : [];
            });

            const assignedItems = allItems.filter(function (item) {
                return parseChecklistAssignees(item.name).some(function (assignee) {
                    return employeeNamesMatch(selected, assignee);
                });
            });

            if (assignedItems.length) {
                const assignedDone = assignedItems.filter(function (item) {
                    return item.state === 'complete';
                }).length;

                if (assignedDone >= assignedItems.length) {
                    return 'done';
                }

                if (assignedDone === 0) {
                    return 'todo';
                }

                return 'pending';
            }

            if (allItems.length && allItems.every(function (item) {
                return item.state === 'complete';
            })) {
                return 'done';
            }

            if (allItems.length) {
                const completeCount = allItems.filter(function (item) {
                    return item.state === 'complete';
                }).length;

                if (completeCount === 0) {
                    return 'todo';
                }

                if (completeCount < allItems.length) {
                    return 'pending';
                }
            }

            return listStatusTag(task && task.listName);
        }

        function getAssignedChecklistStats(task, employeeName) {
            const checklists = Array.isArray(task && task.checklists) ? task.checklists : [];
            const allItems = checklists.flatMap(function (checklist) {
                return Array.isArray(checklist.checkItems) ? checklist.checkItems : [];
            });

            const assignedItems = allItems.filter(function (item) {
                return isChecklistItemAssignedToCurrentEmployee(item.name);
            });

            const completedAssigned = assignedItems.filter(function (item) {
                return item.state === 'complete';
            }).length;

            return {
                total: assignedItems.length,
                completed: completedAssigned,
                pending: Math.max(assignedItems.length - completedAssigned, 0),
            };
        }

        function normalizeListName(name) {
            return String(name || '')
                .trim()
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function findFirstListByPriority(boardLists, namesInPriority) {
            const normalizedLists = (boardLists || []).map(function (list) {
                return {
                    raw: list,
                    normalized: normalizeListName(list.name)
                };
            });

            for (const targetName of namesInPriority) {
                const normalizedTarget = normalizeListName(targetName);

                // Prefer exact match first
                const exact = normalizedLists.find(function (entry) {
                    return entry.normalized === normalizedTarget;
                });
                if (exact) {
                    return exact.raw;
                }

                // Fall back to contains match for flexible names like "to process"
                const partial = normalizedLists.find(function (entry) {
                    return entry.normalized.includes(normalizedTarget) || normalizedTarget.includes(entry.normalized);
                });
                if (partial) {
                    return partial.raw;
                }
            }

            return null;
        }

        async function autoMoveEmployeeCardByChecklistProgress(cardId) {
            try {
                const card = await trelloRequest(`/cards/${cardId}`);
                if (!card) return;

                const boardLists = await trelloRequest(`/boards/${card.idBoard}/lists`);
                if (!boardLists || boardLists.length === 0) return;

                const checklists = await trelloRequest(`/cards/${cardId}/checklists`);
                if (!checklists) return;

                const allItems = checklists.flatMap(function (checklist) {
                    return checklist.checkItems || [];
                });
                const totalItems = allItems.length;
                const completedItems = allItems.filter(function (item) {
                    return item.state === 'complete';
                }).length;

                if (totalItems === 0) return;

                let targetList = null;
                if (completedItems === 0) {
                    targetList = findFirstListByPriority(boardLists, ['to do', 'todo', 'backlog']);
                } else if (completedItems === totalItems) {
                    targetList = findFirstListByPriority(boardLists, ['completed', 'done', 'complete']);
                } else {
                    targetList = findFirstListByPriority(boardLists, [
                        'to process',
                        'process',
                        'in progress',
                        'processing',
                        'printing',
                        'quality check',
                        'ready for pickup'
                    ]);
                }

                if (!targetList) return;
                if (card.idList === targetList.id) return;

                await trelloRequestWithMethod(`/cards/${cardId}`, 'PUT', { idList: targetList.id });
            } catch (error) {
                console.error('Employee auto-move by checklist progress failed:', error);
            }
        }

        function formatDate(rawDate) {
            if (!rawDate) {
                return 'No due date';
            }
            const d = new Date(rawDate);
            if (Number.isNaN(d.getTime())) {
                return 'No due date';
            }
            return d.toLocaleDateString('en-US', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            });
        }

        function renderTaskItems(containerId, tasks) {
            const container = document.getElementById(containerId);
            if (!container) return;

            if (!tasks.length) {
                container.innerHTML = '<div class="panel-empty">No assigned tasks for this employee yet.</div>';
                return;
            }

            container.innerHTML = tasks.map(function (task) {
                const tag = taskCompletionTag(task, state.selectedEmployee);
                const tagLabel = tag === 'done' ? 'Done' : (tag === 'todo' ? 'To Do' : 'Pending');
                return `
                    <button type="button" class="task-item task-button" data-card-id="${esc(task.cardId)}" title="Open task details">
                        <div>
                            <div class="task-meta">${esc(task.orderRef)} - ${esc(formatDate(task.due))}</div>
                            <div class="task-name">${esc(task.cardName)}</div>
                        </div>
                        <span class="tag ${tag}">${esc(tagLabel)}</span>
                    </button>
                `;
            }).join('');
        }

        function cleanChecklistNotificationLabel(itemName) {
            return splitChecklistLabelAndAssignees(itemName).label;
        }

        function buildNotificationsFromTasks(tasks, employeeName) {
            const selected = normalize(employeeName || state.selectedEmployee);
            const notifications = [];

            (tasks || []).forEach(function (task) {
                const checklists = Array.isArray(task?.checklists) ? task.checklists : [];
                const pendingItems = [];

                checklists.forEach(function (checklist) {
                    const items = Array.isArray(checklist?.checkItems) ? checklist.checkItems : [];

                    items.forEach(function (item) {
                        const assignees = parseChecklistAssignees(item?.name);
                        if (!assignees.includes(selected)) {
                            return;
                        }

                        if (item?.state === 'complete') {
                            return;
                        }

                        pendingItems.push({
                            checklistName: checklist?.name || 'Checklist',
                            itemName: cleanChecklistNotificationLabel(item?.name || 'Checklist item pending')
                        });
                    });
                });

                if (!pendingItems.length) {
                    return;
                }

                notifications.push({
                    cardId: task.cardId,
                    orderRef: task.orderRef,
                    due: task.due,
                    cardName: task.cardName,
                    checklistName: pendingItems[0].checklistName,
                    itemName: pendingItems[0].itemName,
                    pendingCount: pendingItems.length,
                });
            });

            return notifications;
        }

        function renderNotificationItems(notifications) {
            const container = document.getElementById('notificationList');
            if (!container) {
                return;
            }

            if (!notifications.length) {
                container.innerHTML = '<div class="panel-empty">No notifications right now.</div>';
                return;
            }

            container.innerHTML = notifications.map(function (notification) {
                return `
                    <button type="button" class="task-item task-button" data-card-id="${esc(notification.cardId)}" title="Open task details">
                        <div>
                            <div class="task-meta">${esc(notification.orderRef)} - ${esc(formatDate(notification.due))}</div>
                            <div class="task-name">${esc(notification.itemName)}</div>
                            <div class="task-meta">From: ${esc(notification.cardName)} - ${esc(notification.checklistName)}${notification.pendingCount > 1 ? ` - +${notification.pendingCount - 1} more` : ''}</div>
                        </div>
                        <span class="tag pending">Pending</span>
                    </button>
                `;
            }).join('');
        }

        function renderEmployeeTaskModal(task) {
            const modal = document.getElementById('employeeTaskModal');
            const title = document.getElementById('employeeTaskModalTitle');
            const body = document.getElementById('employeeTaskModalBody');
            if (!modal || !title || !body || !task) return;

            const selected = normalize(state.selectedEmployee);
            const checklistItems = (task.checklists || []).flatMap(function (checklist) {
                return (checklist.checkItems || []).map(function (item) {
                    const done = item.state === 'complete';
                    const checkedByInfo = done ? getChecklistCheckedByInfo(task.cardId, item.id) : null;
                    const checkedByDisplayName = checkedByInfo ? resolveCheckedByDisplayName(item.name, checkedByInfo) : '';
                    const checkedByText = checkedByDisplayName
                        ? formatCheckedByText({ ...checkedByInfo, name: checkedByDisplayName })
                        : '';
                    const assignees = parseChecklistAssignees(item.name);
                    const isAssigned = isChecklistItemAssignedToCurrentEmployee(item.name);
                    const itemHtml = `
                        <div class="employee-task-checklist-item ${done ? 'done' : ''}" 
                             data-card-id="${task.cardId}" 
                             data-checklist-id="${checklist.id}" 
                             data-item-id="${item.id}" 
                             data-assignees="${esc(assignees.join(', '))}"
                             data-is-assigned="${isAssigned ? 'yes' : 'no'}" 
                             ${isAssigned ? 'style="cursor: pointer;"' : 'style="cursor: not-allowed; opacity: 0.6;"'}>
                            <span class="employee-task-checklist-mark">${done ? '[x]' : '[ ]'}</span>
                            <span class="employee-task-checklist-text">${esc(normalizeChecklistLabel(item.name || ''))}</span>
                            ${checkedByText ? `<small class="employee-task-checklist-by">${esc(checkedByText)}</small>` : ''}
                        </div>
                    `;
                    return itemHtml;
                });
            });

            title.textContent = task.cardName || 'Task Details';
            body.innerHTML = `
                <div class="employee-task-meta">
                    <span><strong>List:</strong> ${esc(task.listName)}</span>
                    <span><strong>Due:</strong> ${esc(formatDate(task.due))}</span>
                    <span><strong>Ref:</strong> ${esc(task.orderRef)}</span>
                </div>
                <h4 style="margin: 0 0 8px; font-size: 0.95rem; color: #253252;">Description</h4>
                <div class="employee-task-box">${esc(task.description || 'No description')}</div>
                <h4 style="margin: 0 0 8px; font-size: 0.95rem; color: #253252;">Checklist</h4>
                <div class="employee-task-box" id="employeeChecklistContainer">${checklistItems.length ? checklistItems.join('') : '<div class="panel-empty">No checklist items available.</div>'}</div>
            `;

            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
            setupEmployeeChecklistInteraction();
        }

        function closeEmployeeTaskModal() {
            const modal = document.getElementById('employeeTaskModal');
            if (!modal) return;
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
        }

        async function updateEmployeeChecklistItem(cardId, checklistId, itemId, newState) {
            try {
                const result = await trelloRequestWithMethod(
                    `/cards/${cardId}/checkItem/${itemId}`,
                    'PUT',
                    { state: newState }
                );

                return result;
            } catch (error) {
                console.error('Checklist item update failed:', error);
                throw error;
            }
        }

        const checklistUpdateLocks = new Set();
        const checklistSyncTimers = new Map();

        function hasChecklistLockForCard(cardId) {
            const prefix = `${cardId}:`;
            for (const lockKey of checklistUpdateLocks) {
                if (lockKey.startsWith(prefix)) {
                    return true;
                }
            }
            return false;
        }

        function queueChecklistCardSync(cardId, delayMs = 1800) {
            if (!cardId) {
                return;
            }

            const existingTimer = checklistSyncTimers.get(cardId);
            if (existingTimer) {
                window.clearTimeout(existingTimer);
            }

            const timer = window.setTimeout(function () {
                if (hasChecklistLockForCard(cardId)) {
                    queueChecklistCardSync(cardId, 800);
                    return;
                }

                checklistSyncTimers.delete(cardId);
                void refreshEmployeeCardData(cardId).catch(function (error) {
                    console.error('Employee card refresh failed:', error);
                });
            }, delayMs);

            checklistSyncTimers.set(cardId, timer);
        }

        function updateChecklistItemInState(cardId, itemId, newState) {
            const taskIndex = state.tasks.findIndex(function (task) {
                return task.cardId === cardId;
            });

            if (taskIndex === -1) {
                return;
            }

            const task = state.tasks[taskIndex];
            const checklists = Array.isArray(task.checklists) ? task.checklists : [];
            let updated = false;

            checklists.forEach(function (checklist) {
                const items = Array.isArray(checklist.checkItems) ? checklist.checkItems : [];
                items.forEach(function (item) {
                    if (String(item.id) === String(itemId)) {
                        item.state = newState;
                        updated = true;
                    }
                });
            });

            if (!updated) {
                return;
            }

            const allItems = checklists.flatMap(function (checklist) {
                return Array.isArray(checklist.checkItems) ? checklist.checkItems : [];
            });

            task.checkItemTotal = allItems.length;
            task.checkItemComplete = allItems.filter(function (item) {
                return item.state === 'complete';
            }).length;

            renderDashboard();

            const modal = document.getElementById('employeeTaskModal');
            if (modal && modal.classList.contains('show')) {
                renderEmployeeTaskModal(task);
            }
        }

        function setupEmployeeChecklistInteraction() {
            const container = document.getElementById('employeeChecklistContainer');
            if (!container) return;

            function setChecklistItemView(item, isDone) {
                item.classList.toggle('done', isDone);
                const checkbox = item.querySelector('.employee-task-checklist-mark');
                if (checkbox) {
                    checkbox.textContent = isDone ? '[x]' : '[ ]';
                }
            }

            const items = container.querySelectorAll('.employee-task-checklist-item');
            items.forEach(function (item) {
                const isAssigned = item.getAttribute('data-is-assigned') === 'yes';
                const assignees = String(item.getAttribute('data-assignees') || '').trim();

                if (!isAssigned) {
                    return;
                }

                item.addEventListener('click', async function (event) {
                    event.preventDefault();
                    event.stopPropagation();

                    const cardId = item.getAttribute('data-card-id');
                    const checklistId = item.getAttribute('data-checklist-id');
                    const itemId = item.getAttribute('data-item-id');
                    const isDone = item.classList.contains('done');
                    const newState = isDone ? 'incomplete' : 'complete';
                    const nextDone = newState === 'complete';
                    const lockKey = `${cardId}:${itemId}`;

                    if (checklistUpdateLocks.has(lockKey)) {
                        return;
                    }

                    checklistUpdateLocks.add(lockKey);

                    item.setAttribute('aria-busy', 'true');
                    item.style.pointerEvents = 'none';
                    setChecklistItemView(item, nextDone);

                    try {
                        // Update in Trello
                        await updateEmployeeChecklistItem(cardId, checklistId, itemId, newState);
                        updateChecklistItemInState(cardId, itemId, newState);

                        // Mirror admin logic: persist checked-by metadata for checklist item.
                        if (newState === 'complete') {
                            setChecklistCheckedBy(cardId, itemId, getCurrentEmployeeDisplayName(item.name));
                        } else {
                            clearChecklistCheckedBy(cardId, itemId);
                        }

                        // Keep the UI responsive and sync the heavier updates in the background.
                        void autoMoveEmployeeCardByChecklistProgress(cardId).catch(function (error) {
                            console.error('Employee auto-move sync failed:', error);
                        });

                        // Trello checklist updates are eventually consistent.
                        // Coalesce refreshes so the modal does not bounce between states.
                        queueChecklistCardSync(cardId);
                        
                    } catch (error) {
                        setChecklistItemView(item, isDone);
                        alert('Failed to update checklist item. Please try again.');
                    } finally {
                        item.setAttribute('aria-busy', 'false');
                        item.style.pointerEvents = '';
                        checklistUpdateLocks.delete(lockKey);
                    }
                });
            });
        }

        async function refreshEmployeeCardData(cardId) {
            try {
                // Find the task in state and refresh its data from Trello
                const taskIndex = state.tasks.findIndex(function (t) { return t.cardId === cardId; });
                if (taskIndex === -1) return;
                // Fetch fresh card checklist data from Trello
                const freshChecklists = await trelloRequest(`/cards/${cardId}/checklists`);
                
                if (freshChecklists) {
                    // Update the task object with fresh checklist data
                    state.tasks[taskIndex].checklists = freshChecklists;

                    renderDashboard();
                    
                    // Re-render the modal if it's currently open to show latest data
                    const modal = document.getElementById('employeeTaskModal');
                    if (modal && modal.classList.contains('show')) {
                        renderEmployeeTaskModal(state.tasks[taskIndex]);
                    }
                }
            } catch (error) {
                console.error('Failed to refresh card data:', error);
                // Don't throw - silently fail so UI doesn't break
            }
        }

        function setupTaskDetailsOpen() {
            ['pendingTaskList', 'doneTaskList', 'allTaskList', 'notificationList'].forEach(function (containerId) {
                const container = document.getElementById(containerId);
                if (!container) return;

                container.addEventListener('click', async function (event) {
                    const button = event.target.closest('button[data-card-id]');
                    if (!button) return;
                    const cardId = button.dataset.cardId;
                    const task = state.tasks.find(function (item) { return item.cardId === cardId; });
                    if (task) {
                        // Ensure checklist checked-by data is loaded from Supabase before rendering
                        try {
                            await loadChecklistCheckedByState();
                        } catch (e) {
                            console.warn('Failed to load checklist state before modal render:', e);
                        }
                        renderEmployeeTaskModal(task);
                    }
                });
            });

            const closeBtn = document.getElementById('employeeTaskModalClose');
            if (closeBtn) {
                closeBtn.addEventListener('click', closeEmployeeTaskModal);
            }

            const modal = document.getElementById('employeeTaskModal');
            if (modal) {
                modal.addEventListener('click', function (event) {
                    if (event.target === modal) {
                        closeEmployeeTaskModal();
                    }
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeEmployeeTaskModal();
                }
            });
        }

        function renderDashboard() {
            const activeTasks = state.tasks.filter(function (task) {
                return taskCompletionTag(task, state.selectedEmployee) !== 'done';
            });
            const doneTasks = state.tasks.filter(function (task) {
                return taskCompletionTag(task, state.selectedEmployee) === 'done';
            });
            const notifications = buildNotificationsFromTasks(state.tasks, state.selectedEmployee);

            const checklistStats = state.tasks.reduce(function (accumulator, task) {
                const stats = getAssignedChecklistStats(task, state.selectedEmployee);
                accumulator.total += stats.total;
                accumulator.completed += stats.completed;
                accumulator.pending += stats.pending;
                return accumulator;
            }, { total: 0, completed: 0, pending: 0 });

            // Show pending checklist items as the top counter so checks decrement it immediately
            document.getElementById('taskCount').textContent = String(checklistStats.pending);
            // Completed checks count
            document.getElementById('completedTaskCount').textContent = String(checklistStats.completed);
            document.getElementById('notificationCount').textContent = String(notifications.length);
            // Update headings to reflect item counts
            document.getElementById('pendingTaskHeading').textContent = 'Pending Items (' + checklistStats.pending + ')';
            document.getElementById('completedTaskHeading').textContent = 'Completed Items (' + checklistStats.completed + ')';
            renderTaskItems('pendingTaskList', activeTasks.slice(0, 6));
            renderTaskItems('doneTaskList', doneTasks.slice(0, 6));
            renderPaginatedTasks('allTaskList', state.tasks);
            renderNotificationItems(notifications.slice(0, 20));
        }

        let employeeTasksLoadInFlight = false;
        let employeeTasksReloadQueued = false;

        async function loadEmployeeTasks(options = {}) {
            const force = Boolean(options && options.force);
            if (employeeTasksLoadInFlight) {
                employeeTasksReloadQueued = true;
                return;
            }

            employeeTasksLoadInFlight = true;
            const statusMessage = document.getElementById('employeeStatusMsg');
            const selectedEmployee = state.selectedEmployee;

            void loadChecklistCheckedByState().catch(function (error) {
                console.warn('Checklist checked-by hydration failed:', error);
            });

            if (!force) {
                const cachedEntry = readCachedEmployeeTasks(selectedEmployee);
                if (cachedEntry) {
                    state.tasks = cachedEntry.tasks;
                    renderDashboard();
                    statusMessage.innerHTML = 'Showing cached tasks for <strong>' + esc(selectedEmployee) + '</strong>...';
                }
            }

            statusMessage.innerHTML = 'Loading Trello tasks for <strong>' + esc(state.selectedEmployee) + '</strong>...';

            try {
                const boards = await trelloRequest('/members/me/boards?fields=id,name');

                if (!boards || !boards.length) {
                    state.tasks = [];
                    renderDashboard();
                    writeCachedEmployeeTasks(selectedEmployee, []);
                    statusMessage.innerHTML = 'No Trello boards found for <strong>' + esc(selectedEmployee || 'this employee') + '</strong>.';
                    return;
                }

                const boardCardPromises = boards.map(function (board) {
                    return Promise.all([
                        trelloRequest(`/boards/${board.id}/lists?fields=id,name`),
                        // Keep payload lean for faster employee dashboard renders.
                        trelloRequest(`/boards/${board.id}/cards?fields=id,name,due,idList,desc,shortLink,badges&checklists=all`)
                    ]).then(function (result) {
                        return {
                            board: board,
                            lists: result[0] || [],
                            cards: result[1] || []
                        };
                    });
                });

                const boardsData = await Promise.all(boardCardPromises);
                const selected = normalize(state.selectedEmployee);
                const collected = [];

                boardsData.forEach(function (boardData) {
                    const listMap = new Map();
                    boardData.lists.forEach(function (list) {
                        listMap.set(list.id, list.name || 'Unknown');
                    });

                    const selectedVariants = getEmployeeNameVariants(state.selectedEmployee);

                    boardData.cards.forEach(function (card) {
                        const cardChecklists = Array.isArray(card.checklists) ? card.checklists : [];
                        let isAssigned = false;

                        for (const checklist of cardChecklists) {
                            const items = Array.isArray(checklist.checkItems) ? checklist.checkItems : [];
                            for (const item of items) {
                                const assignees = parseChecklistAssignees(item.name);
                                const matchesEmployee = assignees.some(function (assignee) {
                                    const assigneeVariants = getEmployeeNameVariants(assignee);
                                    return selectedVariants.some(function (variant) {
                                        return assigneeVariants.includes(variant);
                                    });
                                });

                                if (matchesEmployee) {
                                    isAssigned = true;
                                    break;
                                }
                            }
                            if (isAssigned) break;
                        }

                        if (!isAssigned) return;

                        const orderRef = (card.name || '').split(' - ')[0] || card.shortLink || 'TASK';
                        const badges = card.badges || {};
                        collected.push({
                            cardId: card.id,
                            cardName: card.name || 'Untitled Task',
                            orderRef: orderRef,
                            due: card.due,
                            listName: listMap.get(card.idList) || 'Backlog',
                            description: card.desc || '',
                            checklists: cardChecklists,
                            checkItemTotal: Number(badges.checkItems) || 0,
                            checkItemComplete: Number(badges.checkItemsChecked) || 0
                        });
                    });
                });

                state.tasks = collected;
                writeCachedEmployeeTasks(selectedEmployee, collected);
                renderDashboard();
                statusMessage.innerHTML = 'Connected to Trello. Showing tasks for <strong>' + esc(state.selectedEmployee) + '</strong>.';
            } catch (error) {
                state.tasks = [];
                renderDashboard();
                statusMessage.innerHTML = 'Could not load Trello data. Make sure the server Trello settings are available.';
                console.error('Employee Trello load failed:', error);
            } finally {
                employeeTasksLoadInFlight = false;
                if (employeeTasksReloadQueued) {
                    employeeTasksReloadQueued = false;
                    void loadEmployeeTasks();
                }
            }
        }

        function getEmployeeTabControls() {
            try {
                const raw = JSON.parse(localStorage.getItem(CONTROL_SETTINGS_KEY) || '{}');
                return {
                    overview: raw?.employeeTabs?.overview !== false,
                    tasks: raw?.employeeTabs?.tasks !== false,
                    notifications: raw?.employeeTabs?.notifications !== false,
                    assignedAdminTabs: getAssignedAdminTabsForCurrentEmployee(),
                };
            } catch (error) {
                return {
                    overview: true,
                    tasks: true,
                    notifications: true,
                    assignedAdminTabs: [],
                };
            }
        }

        function getEmployeeGeneralSettings() {
            try {
                const raw = JSON.parse(localStorage.getItem(CONTROL_SETTINGS_KEY) || '{}');
                const enabled = raw?.generalSettings?.employeeAutoRefreshEnabled !== false;
                const parsedInterval = Number(raw?.generalSettings?.employeeAutoRefreshIntervalSec);
                const safeIntervalSec = Math.max(10, Math.min(300, Number.isFinite(parsedInterval) ? parsedInterval : 30));
                return {
                    autoRefreshEnabled: enabled,
                    autoRefreshIntervalMs: safeIntervalSec * 1000,
                };
            } catch (error) {
                return {
                    autoRefreshEnabled: true,
                    autoRefreshIntervalMs: 30000,
                };
            }
        }

        function applyEmployeeTabControls() {
            const tabMenu = document.getElementById('employeeTabMenu');
            if (!tabMenu) return;

            const controls = getEmployeeTabControls();
            const tabLinks = tabMenu.querySelectorAll('a[data-tab]');
            const assignedSet = new Set(controls.assignedAdminTabs || []);

            tabLinks.forEach(function (link) {
                const tab = link.dataset.tab;
                const isDefaultTab = tab === 'overview' || tab === 'tasks' || tab === 'notifications';
                const allowed = isDefaultTab ? controls[tab] !== false : assignedSet.has(tab);
                link.style.display = allowed ? '' : 'none';
                link.parentElement.style.display = allowed ? '' : 'none';

                const section = document.getElementById('tab-' + tab);
                if (section) {
                    section.style.display = allowed ? '' : 'none';
                }
            });

            const activeLink = Array.from(tabLinks).find(function (link) {
                return link.classList.contains('active') && link.parentElement.style.display !== 'none';
            });

            if (!activeLink) {
                const firstVisible = Array.from(tabLinks).find(function (link) {
                    return link.parentElement.style.display !== 'none';
                });

                if (firstVisible) {
                    firstVisible.click();
                }
            }
        }

        function setupTabs() {
            const tabLinks = document.querySelectorAll('#employeeTabMenu a[data-tab]');
            const sections = {};
            document.querySelectorAll('.tab-section[id^="tab-"]').forEach(function (section) {
                const key = section.id.replace(/^tab-/, '');
                sections[key] = section;
            });

            const hydrateTabEmbeds = (tab) => {
                const section = sections[tab];
                if (!section) {
                    return;
                }

                section.querySelectorAll('iframe[data-src]').forEach(function (frame) {
                    if (frame.src === 'about:blank' && frame.dataset.src) {
                        frame.src = frame.dataset.src;
                    }
                });
            };

            tabLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    const tab = link.dataset.tab;

                    if (link.parentElement.style.display === 'none') {
                        return;
                    }

                    tabLinks.forEach(function (l) { l.classList.remove('active'); });
                    Object.values(sections).forEach(function (section) {
                        if (section) {
                            section.classList.remove('active');
                        }
                    });

                    link.classList.add('active');
                    if (sections[tab]) {
                        sections[tab].classList.add('active');
                    }

                    hydrateTabEmbeds(tab);
                });
            });

            const activeLink = Array.from(tabLinks).find(function (link) {
                return link.classList.contains('active');
            });
            if (activeLink?.dataset.tab) {
                hydrateTabEmbeds(activeLink.dataset.tab);
            }
        }

        let employeeRefreshTimer = null;

        function applyEmployeeRefreshControls() {
            const settings = getEmployeeGeneralSettings();
            if (employeeRefreshTimer) {
                clearInterval(employeeRefreshTimer);
                employeeRefreshTimer = null;
            }

            if (!settings.autoRefreshEnabled) {
                return;
            }

            employeeRefreshTimer = setInterval(async function () {
                await loadEmployeeTasks();
            }, settings.autoRefreshIntervalMs);
        }

        document.addEventListener('DOMContentLoaded', async function () {
            const identityMessage = document.getElementById('employeeIdentityMsg');
            if (identityMessage) {
                identityMessage.innerHTML = '<strong>' + esc(state.selectedEmployee) + '</strong>';
            }

            const profileName = document.querySelector('.profile h4');
            if (profileName) {
                profileName.textContent = state.selectedEmployee;
            }

            setupTabs();
            applyEmployeeTabControls();
            setupTaskDetailsOpen();
            void loadEmployeeTasks();
            applyEmployeeRefreshControls();
            setupEmployeeTaskPaginationBindings();

            window.addEventListener('storage', function (event) {
                if (event.key === CONTROL_SETTINGS_KEY) {
                    applyEmployeeTabControls();
                    applyEmployeeRefreshControls();
                }
            });

            document.addEventListener('printopia:controls-updated', function () {
                applyEmployeeTabControls();
            });
        });
</script>

