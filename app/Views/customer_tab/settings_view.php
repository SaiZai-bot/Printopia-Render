<article class="panel" style="border: 1px solid #d1d9e6; background: var(--white); border-radius: 16px; box-shadow: var(--shadow-card); padding: 25px;">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px; border-bottom: 2px solid var(--surface); padding-bottom: 20px;">
        <div style="width: 55px; height: 55px; background: var(--brand-navy); color: var(--brand-gold); border-radius: 12px; display: grid; place-items: center; font-weight: 800; font-size: 1.4rem;">
            <?= strtoupper(substr(esc($first_name ?? $username), 0, 1)) ?>
        </div>
        <div>
            <h3 style="margin: 0; color: var(--brand-navy); font-size: 1.25rem;">Account Settings</h3>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.85rem;">Manage your personal information and security</p>
        </div>
    </div>
    
    <form id="settings-form" style="display: grid; gap: 20px;">
        <?= csrf_field() ?>
        
        <!-- Name Row -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="input-group">
                <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">First Name</label>
                <input type="text" name="first_name" value="<?= esc($first_name ?? '') ?>" required style="width:100%; padding:12px; border:1px solid #d1d9e6; border-radius:10px;">
            </div>
            <div class="input-group">
                <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">Middle Name (Optional)</label>
                <input type="text" name="middle_name" value="<?= esc($middle_name ?? '') ?>" style="width:100%; padding:12px; border:1px solid #d1d9e6; border-radius:10px;">
            </div>
        </div>

        <div class="input-group">
            <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">Last Name</label>
            <input type="text" name="last_name" value="<?= esc($last_name ?? '') ?>" required style="width:100%; padding:12px; border:1px solid #d1d9e6; border-radius:10px;">
        </div>

        <!-- Contact Row -->
        <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px;">
            <div class="input-group">
                <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">Email Address</label>
                <input type="email" name="email" value="<?= esc($email ?? '') ?>" required style="width:100%; padding:12px; border:1px solid #d1d9e6; border-radius:10px;">
            </div>
            <div class="input-group">
                <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">Phone Number</label>
                <div style="display: flex; align-items: center; position: relative;">
                    <span style="position: absolute; left: 12px; color: var(--text-muted); font-weight: 600; font-size: 0.9rem; border-right: 1px solid #d1d9e6; padding-right: 8px;">
                        +63
                    </span>
                    <input type="text" 
                        name="phone_number" 
                        value="<?= esc($phone_number ?? '') ?>" 
                        placeholder="917 123 4567" 
                        maxlength="10"
                        style="width:100%; padding:12px 12px 12px 55px; border:1px solid #d1d9e6; border-radius:10px;">
                </div>
            </div>
        </div>

        <hr style="border: 0; border-top: 1px dashed #cfd8ea;">

        <!-- Password Row -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="input-group">
                <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">New Password</label>
                <input type="password" name="password" id="acc_pass" placeholder="Leave blank to keep current" style="width:100%; padding:12px; border:1px solid #d1d9e6; border-radius:10px;">
            </div>
            <div class="input-group">
                <label style="display:block; margin-bottom:8px; font-weight:700; color: var(--brand-navy); font-size:0.8rem;">Confirm Password</label>
                <input type="password" name="confirm_password" id="acc_confirm" placeholder="••••••••" style="width:100%; padding:12px; border:1px solid #d1d9e6; border-radius:10px;">
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 10px;">
            <button type="submit" id="save-settings-btn" style="background: var(--brand-gold); color: var(--brand-navy); border: none; padding: 14px 40px; font-weight: 800; border-radius: 10px; cursor: pointer;">
                Save Changes
            </button>
        </div>
    </form>
</article>

<style>
    /* Adding some interactivity for the inputs */
    input:focus {
        border-color: var(--brand-gold) !important;
        box-shadow: 0 0 0 3px rgba(231, 168, 33, 0.1);
    }
    #save-settings-btn:hover {
        background: var(--brand-gold-deep);
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(231, 168, 33, 0.4);
    }
    #save-settings-btn:active {
        transform: translateY(0);
    }
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // --- TAB PERSISTENCE LOGIC ---
    // If the URL has #settings, find the sidebar link and click it
    if (window.location.hash === '#settings') {
        // We use a small delay to ensure the dashboard's own tab scripts have loaded
        setTimeout(function() {
            $('.sidebar-link[href="#settings"], [data-tab="settings"]').trigger('click');
        }, 100);
    }

    $('#settings-form').on('submit', function(e) {
        e.preventDefault();
        
        const pass = $('#acc_pass').val();
        const confirm = $('#acc_confirm').val();

        if (pass !== "" && pass !== confirm) {
            Swal.fire('Error', 'Passwords do not match!', 'error');
            return;
        }

        const btn = $('#save-settings-btn');
        btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: '<?= base_url('customer/update_settings') ?>',
            method: 'POST',
            data: $(this).serialize() + '&<?= csrf_token() ?>=<?= csrf_hash() ?>',
            dataType: 'json',
            success: function(res) {
                if(res.status === 'success') {
                    Swal.fire({
                        title: 'Success',
                        text: res.message,
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        // Set the hash so we return to this tab after refresh
                        window.location.hash = 'account-settings';
                        // Force refresh to update session and UI everywhere
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', res.message, 'error');
                    btn.prop('disabled', false).text('Save Changes');
                }
            },
            error: function() {
                Swal.fire('Error', 'Something went wrong on the server.', 'error');
                btn.prop('disabled', false).text('Save Changes');
            }
        });
    });
});
</script>