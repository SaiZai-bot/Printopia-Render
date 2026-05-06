
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const root = document.querySelector('[data-account-tab]');
        if (!root) {
            return;
        }

        const API_BASE = "<?= base_url('admin/account'); ?>";
        const API_LIST = `${API_BASE}/list`;
        const API_SAVE = `${API_BASE}/save`;
        const API_DELETE_BASE = `${API_BASE}/delete`;

        console.log('API_LIST:', API_LIST);

        const listEl = document.querySelector('#accountList');
        const searchInput = document.querySelector('#accountSearchInput');
        const roleFilter = document.querySelector('#accountRoleFilter');
        const paginationWrap = document.querySelector('#accountPagination');
        const paginationSummary = document.querySelector('#accountPaginationSummary');
        const paginationPageInfo = document.querySelector('#accountPaginationPageInfo');
        const paginationPrev = document.querySelector('#accountPaginationPrev');
        const paginationNext = document.querySelector('#accountPaginationNext');
        const paginationPageSize = document.querySelector('#accountPaginationPageSize');
        const addBtn = document.querySelector('#accountAddBtn');
        const createModal = document.querySelector('#accountCreateModal');
        const viewModal = document.querySelector('#accountViewModal');
        const createForm = document.querySelector('#accountCreateForm');
        const createCloseBtn = document.querySelector('#accountCreateClose');
        const viewCloseBtn = document.querySelector('#accountViewClose');
        const createCancelBtn = document.querySelector('#accountCreateCancel');
        const createFirstNameInput = document.querySelector('#accountCreateFirstName');
        const createLastNameInput = document.querySelector('#accountCreateLastName');
        const createPhoneInput = document.querySelector('#accountCreatePhone');
        const createPasswordInput = document.querySelector('#accountCreatePassword');
        const createConfirmPasswordInput = document.querySelector('#accountCreateConfirmPassword');
        const createPasswordToggle = document.querySelector('#accountCreatePasswordToggle');
        const createConfirmPasswordToggle = document.querySelector('#accountCreateConfirmPasswordToggle');
        const createRoleInput = document.querySelector('#accountCreateRole');
        const employeeRoleField = document.querySelector('#accountEmployeeRoleField');
        const employeeRoleOtherField = document.querySelector('#accountEmployeeRoleOtherField');
        const employeeRoleSelectInput = document.querySelector('#accountCreateEmployeeRole');
        const employeeRoleOtherInput = document.querySelector('#accountCreateEmployeeRoleOther');
        const createEmailInput = document.querySelector('#accountCreateEmail');
        const modalTitle = document.querySelector('#accountModalTitle');
        const modalSubtitle = document.querySelector('#accountModalSubtitle');
        const saveBtn = document.querySelector('#accountSaveBtn');
        const viewNameEl = document.querySelector('#accountViewName');
        const viewEmailEl = document.querySelector('#accountViewEmail');
        const viewPhoneEl = document.querySelector('#accountViewPhone');
        const viewLastEnteredEl = document.querySelector('#accountViewLastEntered');
        const viewEmployeeRoleRow = document.querySelector('#accountViewEmployeeRoleRow');
        const viewEmployeeRoleEl = document.querySelector('#accountViewEmployeeRole');
        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.id = 'accountDeleteBtn';
        deleteBtn.className = 'account-danger-btn';
        deleteBtn.textContent = 'Delete Account →';
        deleteBtn.style.display = 'none';

        let editAccountId = null;
        let modalMode = 'create';
        let accounts = [];
        let accountPage = 1;
        let accountPageSize = 8;

        const ensureRootPositioned = () => {
            const computedPosition = window.getComputedStyle(root).position;
            if (computedPosition === 'static') {
                root.style.position = 'relative';
            }
        };

        const createLoadingOverlay = (labelText) => {
            ensureRootPositioned();

            const overlay = document.createElement('div');
            overlay.style.position = 'absolute';
            overlay.style.inset = '0';
            overlay.style.display = 'none';
            overlay.style.alignItems = 'center';
            overlay.style.justifyContent = 'center';
            overlay.style.background = 'rgba(248, 251, 255, 0.86)';
            overlay.style.backdropFilter = 'blur(1px)';
            overlay.style.zIndex = '6';

            const card = document.createElement('div');
            card.style.display = 'inline-flex';
            card.style.alignItems = 'center';
            card.style.gap = '10px';
            card.style.padding = '10px 14px';
            card.style.border = '1px solid #d7e1f0';
            card.style.borderRadius = '10px';
            card.style.background = '#ffffff';
            card.style.boxShadow = '0 8px 18px rgba(16, 34, 79, 0.12)';

            const spinner = document.createElement('span');
            spinner.style.width = '16px';
            spinner.style.height = '16px';
            spinner.style.border = '2px solid #c7d5ec';
            spinner.style.borderTopColor = '#2f66c9';
            spinner.style.borderRadius = '50%';
            spinner.animate(
                [{ transform: 'rotate(0deg)' }, { transform: 'rotate(360deg)' }],
                { duration: 900, iterations: Infinity }
            );

            const text = document.createElement('span');
            text.style.color = '#2f466e';
            text.style.fontSize = '0.86rem';
            text.style.fontWeight = '700';
            text.textContent = labelText;

            card.appendChild(spinner);
            card.appendChild(text);
            overlay.appendChild(card);
            root.appendChild(overlay);

            return {
                setLoading: (isLoading, nextText) => {
                    if (nextText) {
                        text.textContent = nextText;
                    }
                    overlay.style.display = isLoading ? 'flex' : 'none';
                }
            };
        };

        const accountLoading = createLoadingOverlay('Loading accounts...');

        /**
         * Load accounts from Supabase API
         */
        const loadAccounts = async () => {
            accountLoading.setLoading(true, 'Loading accounts...');
            try {
                const response = await fetch(API_LIST);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const result = await response.json();
                
                if (result.success && Array.isArray(result.data)) {
                    // Map database fields to UI model
                    accounts = result.data.map(user => {
                        // Convert numeric role_id to string role name
                        let roleName = 'user'; // default
                        if (user.role_id === 1 || user.role_id === '1') {
                            roleName = 'admin';
                        } else if (user.role_id === 2 || user.role_id === '2') {
                            roleName = 'employee';
                        }
                        
                        return {
                            id: user.user_id,
                            user_id: user.user_id,
                            firstName: user.first_name || '',
                            lastName: user.last_name || '',
                            name: `${user.first_name} ${user.last_name}`.trim(),
                            email: user.email || '',
                            phone: user.phone_number || '',
                            role: roleName,
                            roleId: user.role_id,
                            employeeRole: user.employee_role || '',
                            employeeRoleOther: user.employee_role_other || '',
                            middlewareName: user.middle_name || '',
                            password: user.password || '',
                            dateCreated: user.date_created || '',
                            dateUpdated: user.date_updated || '',
                            lastEntered: user.last_entered || user.date_updated || '',
                        };
                    });

                    accountPage = 1;
                    render();
                } else {
                    showErrorMessage('Failed to load accounts: Invalid response format');
                }
            } catch (error) {
                showErrorMessage(`Failed to load accounts: ${error.message}`);
            } finally {
                accountLoading.setLoading(false);
            }
        };

        const showErrorMessage = (message) => {
            if (listEl) {
                listEl.innerHTML = `<div class="account-empty" style="color: #d32f2f;">${message}</div>`;
            }
        };

        /**
         * Delete account with confirmation
         */
        const deleteAccount = async (accountId) => {
            if (!accountId) return;

            const confirmed = confirm('Are you sure you want to delete this account? This action cannot be undone.');
            if (!confirmed) return;

            try {
                const response = await fetch(`${API_DELETE_BASE}/${accountId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                });

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || `HTTP error! status: ${response.status}`);
                }

                if (result.success) {
                    accounts = accounts.filter(acc => acc.id !== accountId);
                    setModalOpen(false);
                    render();
                    
                    const hciDetail = {
                        action: 'delete_account',
                        source: 'admin-account-tab',
                        timestamp: new Date().toISOString(),
                        payload: { accountId }
                    };
                    document.dispatchEvent(new CustomEvent('hci:interaction', { detail: hciDetail }));
                } else {
                    alert(`Failed to delete account: ${result.message}`);
                }
            } catch (error) {
                alert(`Error deleting account: ${error.message}`);
            }
        };

        const updateEmployeeRoleVisibility = () => {
            const isEmployee = createRoleInput?.value === 'employee';
            const roleSelection = (employeeRoleSelectInput?.value || '').trim();
            const isOtherRole = isEmployee && roleSelection === 'others';

            if (employeeRoleField) {
                employeeRoleField.style.display = isEmployee ? '' : 'none';
            }
            if (employeeRoleOtherField) {
                employeeRoleOtherField.style.display = isOtherRole ? '' : 'none';
            }

            if (employeeRoleSelectInput) {
                employeeRoleSelectInput.required = isEmployee;
            }
            if (employeeRoleOtherInput) {
                employeeRoleOtherInput.required = isOtherRole;
                if (!isOtherRole) {
                    employeeRoleOtherInput.value = '';
                }
            }
        };

        const setAccountTypeLocked = (isLocked) => {
            if (!createRoleInput) {
                return;
            }

            createRoleInput.disabled = Boolean(isLocked);
            createRoleInput.setAttribute('aria-readonly', isLocked ? 'true' : 'false');
            createRoleInput.title = isLocked ? 'Account type is locked for user accounts' : '';
        };

        const setModalContext = (mode, account = null) => {
            modalMode = mode;
            editAccountId = account ? account.id : null;

            if (modalTitle) {
                modalTitle.textContent = mode === 'edit' ? 'Update Account' : 'Create Account';
            }

            if (modalSubtitle) {
                modalSubtitle.textContent = mode === 'edit'
                    ? 'Review the account details below, then update and save changes.'
                    : 'Choose a user, admin, or employee account type before saving.';
            }

            if (saveBtn) {
                saveBtn.textContent = mode === 'edit' ? 'Update Account →' : 'Create Account →';
                saveBtn.classList.toggle('update-mode', mode === 'edit');
            }

            // Show/hide delete button based on mode
            if (deleteBtn) {
                deleteBtn.style.display = mode === 'edit' ? '' : 'none';
            }

            if (mode === 'create') {
                setAccountTypeLocked(false);
            }
        };

        const fillModal = (account) => {
            const firstName = account?.firstName || '';
            const lastName = account?.lastName || '';
            const email = account?.email || '';
            const phone = account?.phone || '';
            const role = account?.role || 'user';  // role is now string 'user' or 'employee'
            const middleName = account?.middlewareName || '';
            const employeeRole = account?.employeeRole || '';
            const employeeRoleOther = account?.employeeRoleOther || '';

            if (createFirstNameInput) createFirstNameInput.value = firstName;
            if (createLastNameInput) createLastNameInput.value = lastName;
            if (createEmailInput) createEmailInput.value = email;
            if (createPhoneInput) createPhoneInput.value = phone;
            if (createRoleInput) createRoleInput.value = role;  // role is already 'user' or 'employee'
            setAccountTypeLocked(role === 'user');

            // Load employee role fields if employee
            if (employeeRoleSelectInput) {
                employeeRoleSelectInput.value = employeeRole;
                if (employeeRoleOtherInput) {
                    employeeRoleOtherInput.value = employeeRoleOther;
                }
            }

            if (createPasswordInput) createPasswordInput.value = '';
            if (createConfirmPasswordInput) createConfirmPasswordInput.value = '';
            updateEmployeeRoleVisibility();
        };

        const setModalOpen = (isOpen) => {
            if (!createModal) {
                return;
            }

            createModal.classList.toggle('show', isOpen);
            createModal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');

            if (isOpen) {
                setTimeout(() => createFirstNameInput?.focus(), 0);
            }
        };

        const setViewModalOpen = (isOpen) => {
            if (!viewModal) {
                return;
            }

            viewModal.classList.toggle('show', isOpen);
            viewModal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        };

        const escapeHtml = (value) => String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');

        const formatDateForDisplay = (value) => {
            const raw = String(value || '').trim();
            if (!raw) {
                return '-';
            }

            const parts = raw.split('-');
            if (parts.length !== 3) {
                return raw;
            }

            if (parts[0].length === 4) {
                return `${parts[1]}-${parts[2]}-${parts[0]}`;
            }

            return raw;
        };

        const formatEmployeeRoleForDisplay = (value) => {
            if (!value) return '-';
            
            const roleMap = {
                'production': 'Production Staff',
                'designer': 'Designer',
                'operator': 'Machine Operator',
                'quality-control': 'Quality Control',
                'others': 'Other'
            };
            
            return roleMap[value] || value;
        };

        const maskPersonalValue = () => '*****';

        const maskEmailForList = (email) => {
            if (!email) return maskPersonalValue();
            return maskPersonalValue();
        };

        const maskPhoneForList = (phone) => {
            if (!phone) return maskPersonalValue();
            return maskPersonalValue();
        };

        const render = () => {
            const query = (searchInput.value || '').trim().toLowerCase();
            const selectedRole = roleFilter.value;

            const filtered = accounts.filter((account) => {
                const matchesQuery = !query ||
                    account.name.toLowerCase().includes(query) ||
                    account.email.toLowerCase().includes(query);
                const matchesRole = selectedRole === 'all' || account.role === selectedRole;

                return matchesQuery && matchesRole;
            });

            const totalRows = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalRows / accountPageSize));
            if (accountPage > totalPages) {
                accountPage = totalPages;
            }
            if (accountPage < 1) {
                accountPage = 1;
            }

            const startIndex = (accountPage - 1) * accountPageSize;
            const pagedAccounts = filtered.slice(startIndex, startIndex + accountPageSize);

            if (paginationWrap) {
                paginationWrap.style.display = totalRows ? 'flex' : 'none';
            }

            if (paginationSummary) {
                if (!totalRows) {
                    paginationSummary.textContent = 'Showing 0-0 of 0 accounts';
                } else {
                    const from = startIndex + 1;
                    const to = Math.min(startIndex + pagedAccounts.length, totalRows);
                    paginationSummary.textContent = `Showing ${from}-${to} of ${totalRows} accounts`;
                }
            }

            if (paginationPageInfo) {
                paginationPageInfo.textContent = `Page ${accountPage} of ${totalPages}`;
            }

            if (paginationPrev) {
                paginationPrev.disabled = accountPage <= 1;
            }

            if (paginationNext) {
                paginationNext.disabled = accountPage >= totalPages;
            }

            if (paginationPageSize && paginationPageSize.value !== String(accountPageSize)) {
                paginationPageSize.value = String(accountPageSize);
            }

            if (!filtered.length) {
                listEl.innerHTML = '<div class="account-empty">No account matched your filters.</div>';
                return;
            }

            listEl.innerHTML = pagedAccounts.map((account) => `
                <article class="account-item" data-id="${account.id}" data-open-account="${account.id}" data-revealed="0" tabindex="0" role="button" aria-label="View or edit ${escapeHtml(account.name)}">
                    <div>
                        <strong>${escapeHtml(account.name)}</strong>
                    </div>
                    <div class="account-email">${escapeHtml(maskEmailForList(account.email))}</div>
                    <div class="account-phone">${escapeHtml(maskPhoneForList(account.phone))}</div>
                    <span class="account-role ${escapeHtml(account.role)}">${escapeHtml(account.role)}</span>
                    <div class="account-last-entered">${escapeHtml(formatDateForDisplay(account.lastEntered || ''))}</div>
                    <div class="account-actions" style="display:flex;gap:8px;justify-content:flex-end;align-items:center;">
                        <button type="button" class="account-view-btn" data-view-id="${account.id}" title="View account details">👁</button>
                        <button type="button" class="account-edit-btn" data-edit-id="${account.id}" title="Edit account">✎</button>
                    </div>
                </article>
            `).join('');
        };

        addBtn.addEventListener('click', () => {
            setModalContext('create');
            setModalOpen(true);

            // Defer form reset work to the next frame so modal paint is immediate.
            requestAnimationFrame(() => {
            createForm?.reset();
            if (createRoleInput) {
                createRoleInput.value = 'user';
            }
            setAccountTypeLocked(false);
            if (employeeRoleSelectInput) {
                employeeRoleSelectInput.value = '';
            }
            if (employeeRoleOtherInput) {
                employeeRoleOtherInput.value = '';
            }
            updateEmployeeRoleVisibility();
            });
        });

        createRoleInput?.addEventListener('change', updateEmployeeRoleVisibility);
        employeeRoleSelectInput?.addEventListener('change', updateEmployeeRoleVisibility);

        createCloseBtn?.addEventListener('click', () => setModalOpen(false));
        createCancelBtn?.addEventListener('click', () => setModalOpen(false));

        createModal?.addEventListener('click', (event) => {
            if (event.target === createModal) {
                setModalOpen(false);
            }
        });

        viewCloseBtn?.addEventListener('click', () => setViewModalOpen(false));
        viewModal?.addEventListener('click', (event) => {
            if (event.target === viewModal) {
                setViewModalOpen(false);
            }
        });

        createForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            const firstName = (createFirstNameInput?.value || '').trim();
            const lastName = (createLastNameInput?.value || '').trim();
            const email = (createEmailInput?.value || '').trim();
            const phone = (createPhoneInput?.value || '').trim();
            const role = (createRoleInput?.value || 'user').trim();
            const password = createPasswordInput?.value || '';
            const confirmPassword = createConfirmPasswordInput?.value || '';
            const employeeRole = (employeeRoleSelectInput?.value || '').trim();
            const employeeRoleOther = (employeeRoleOtherInput?.value || '').trim();

            if (!firstName || !lastName || !email || !phone) {
                alert('Please fill in all required fields.');
                return;
            }

            // Validate employee role when account type is employee
            if (role === 'employee' && !employeeRole) {
                alert('Please select an employee role.');
                return;
            }

            if (role === 'employee' && employeeRole === 'others' && !employeeRoleOther) {
                alert('Please specify the employee role.');
                return;
            }

            // Only require password for new accounts
            if (!editAccountId && (!password || !confirmPassword)) {
                alert('Please enter a password for new accounts.');
                return;
            }

            if (password && password !== confirmPassword) {
                alert('Passwords do not match.');
                return;
            }

            try {
                const payload = {
                    first_name: firstName,
                    last_name: lastName,
                    email: email,
                    phone_number: phone,
                    role_id: role,
                };

                // Add employee role fields if account is employee
                if (role === 'employee') {
                    payload.employee_role = employeeRole;
                    if (employeeRole === 'others') {
                        payload.employee_role_other = employeeRoleOther;
                    }
                }

                if (password) {
                    payload.password = password;
                }

                if (editAccountId) {
                    payload.user_id = editAccountId;
                }

                const response = await fetch(API_SAVE, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams(payload),
                });

                const result = await response.json();

                if (!response.ok) {
                    const errorMessage = result.message || 'Failed to save account';
                    const errorDetails = result.errors ? ` - ${result.errors.join(', ')}` : '';
                    const errorDetail = result.error ? ` - ${result.error}` : '';
                    alert(`${errorMessage}${errorDetails}${errorDetail}`);
                    return;
                }

                if (result.success) {
                    const hciDetail = {
                        action: editAccountId ? 'update_account' : 'create_account',
                        source: 'admin-account-tab',
                        timestamp: new Date().toISOString(),
                        payload: {
                            accountId: editAccountId,
                            firstName,
                            lastName,
                            email,
                            phone,
                            role,
                            employeeRole: role === 'employee' ? employeeRole : null,
                        }
                    };

                    document.dispatchEvent(new CustomEvent('hci:interaction', { detail: hciDetail }));

                    setModalOpen(false);
                    await loadAccounts();
                } else {
                    alert(`Failed to save account: ${result.message}`);
                }
            } catch (error) {
                alert(`Error saving account: ${error.message}`);
            }
        });

        const togglePasswordVisibility = (input) => {
            if (!input) {
                return;
            }

            input.type = input.type === 'password' ? 'text' : 'password';
        };

        createPasswordToggle?.addEventListener('click', () => togglePasswordVisibility(createPasswordInput));
        createConfirmPasswordToggle?.addEventListener('click', () => togglePasswordVisibility(createConfirmPasswordInput));

        const openAccountFromTarget = (target) => {
            const row = target.closest('[data-open-account]');
            if (!row) {
                return;
            }

            const accountId = row.getAttribute('data-open-account');
            const account = accounts.find((item) => String(item.id) === accountId);
            if (!account) {
                return;
            }

            if (viewNameEl) viewNameEl.textContent = account.name || '-';
            if (viewEmailEl) viewEmailEl.textContent = account.email || '-';
            if (viewPhoneEl) viewPhoneEl.textContent = account.phone || '-';
            if (viewLastEnteredEl) viewLastEnteredEl.textContent = formatDateForDisplay(account.lastEntered || '');
            
            // Show employee role only if account is employee
            if (viewEmployeeRoleRow) {
                if (account.role === 'employee' && account.employeeRole) {
                    viewEmployeeRoleRow.style.display = '';
                    if (viewEmployeeRoleEl) {
                        viewEmployeeRoleEl.textContent = formatEmployeeRoleForDisplay(account.employeeRole);
                    }
                    // If it's "others", append the custom role
                    if (account.employeeRole === 'others' && account.employeeRoleOther) {
                        if (viewEmployeeRoleEl) {
                            viewEmployeeRoleEl.textContent = account.employeeRoleOther;
                        }
                    }
                } else {
                    viewEmployeeRoleRow.style.display = 'none';
                }
            }
            
            setViewModalOpen(true);
        };

        const viewAccountFromTarget = (target) => {
            const button = target.closest('[data-view-id]');
            if (!button) {
                return;
            }

            const accountId = button.getAttribute('data-view-id');
            const account = accounts.find((item) => String(item.id) === accountId);
            if (!account) {
                return;
            }

            const row = button.closest('.account-item');
            const emailEl = row?.querySelector('.account-email');
            const phoneEl = row?.querySelector('.account-phone');
            if (!row || !emailEl || !phoneEl) {
                return;
            }

            const isRevealed = row.dataset.revealed === '1';

            if (isRevealed) {
                emailEl.textContent = maskEmailForList(account.email);
                phoneEl.textContent = maskPhoneForList(account.phone);
                row.dataset.revealed = '0';
                button.textContent = '👁';
                button.title = 'View account details';
                button.setAttribute('aria-label', `View details for ${account.name || 'account'}`);
            } else {
                emailEl.textContent = account.email || '-';
                phoneEl.textContent = account.phone || '-';
                row.dataset.revealed = '1';
                button.textContent = '🙈';
                button.title = 'Hide account details';
                button.setAttribute('aria-label', `Hide details for ${account.name || 'account'}`);
            }
        };

        listEl.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }

            // Handle delete button
            if (target.id === 'accountDeleteBtn') {
                event.preventDefault();
                event.stopPropagation();
                deleteAccount(editAccountId);
                return;
            }

            const editId = target.getAttribute('data-edit-id');
            if (editId) {
                const account = accounts.find((item) => String(item.id) === editId);
                if (account) {
                    setModalContext('edit', account);
                    fillModal(account);
                    setModalOpen(true);
                }
                return;
            }

            const viewId = target.getAttribute('data-view-id');
            if (viewId) {
                viewAccountFromTarget(target);
                return;
            }

            openAccountFromTarget(target);
        });

        listEl.addEventListener('keydown', (event) => {
            if (!(event.target instanceof HTMLElement)) {
                return;
            }

            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openAccountFromTarget(event.target);
            }
        });

            searchInput.addEventListener('input', () => {
                accountPage = 1;
                render();
            });
            roleFilter.addEventListener('change', () => {
                accountPage = 1;
                render();
            });

            paginationPrev?.addEventListener('click', () => {
                if (accountPage <= 1) {
                    return;
                }
                accountPage -= 1;
                render();
            });

            paginationNext?.addEventListener('click', () => {
                accountPage += 1;
                render();
            });

            paginationPageSize?.addEventListener('change', () => {
                const parsed = Number.parseInt(paginationPageSize.value, 10);
                accountPageSize = Number.isFinite(parsed) && parsed > 0 ? parsed : 8;
                accountPage = 1;
                render();
            });

        // Add delete button to modal actions
        const modalActions = document.querySelector('.account-modal-actions');
        if (modalActions) {
            modalActions.insertBefore(deleteBtn, modalActions.firstChild);
        }

        // Set delete button click handler
        deleteBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            deleteAccount(editAccountId);
        });

        let accountDataInitialized = false;
        const initializeAccountData = () => {
            if (accountDataInitialized) {
                return;
            }
            accountDataInitialized = true;
            loadAccounts();
        };

        const accountSection = document.getElementById('account-management');
        if (accountSection && accountSection.classList.contains('active')) {
            initializeAccountData();
        }

        document.addEventListener('printopia:section-opened', (event) => {
            if (event?.detail?.sectionId === 'account-management') {
                initializeAccountData();
            }
        });
    });
</script>

