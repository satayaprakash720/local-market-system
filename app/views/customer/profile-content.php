<div class="profile-container">
    <div class="profile-card">
        <div class="profile-avatar">
            <i class="fa-solid fa-user"></i>
        </div>
        
        <div class="profile-field">
            <label>Full Name</label>
            <div class="value"><?= htmlspecialchars($customer['name']) ?></div>
        </div>

        <div class="profile-field">
            <label>Email Address</label>
            <div class="value"><?= htmlspecialchars($customer['email']) ?></div>
        </div>

        <div class="profile-field">
            <label>Phone Number</label>
            <div class="value"><?= htmlspecialchars($customer['phone'] ?? 'Not provided') ?></div>
        </div>

        <div class="profile-field">
            <label>Delivery Address</label>
            <div class="value"><?= htmlspecialchars($customer['address'] ?? 'Not provided') ?></div>
        </div>

        <div class="profile-field">
            <label>Member Since</label>
            <div class="value"><?= date('F d, Y', strtotime($customer['created_at'] ?? 'now')) ?></div>
        </div>

        <button class="edit-profile-btn" onclick="editProfile()">
            <i class="fa-solid fa-pen-to-square"></i> Edit Profile
        </button>
    </div>
</div>

<script>
function editProfile() {
    Swal.fire({
        title: 'Edit Profile',
        html: `
            <input type="text" id="name" class="swal2-input" placeholder="Full Name" value="<?= htmlspecialchars($customer['name']) ?>">
            <input type="tel" id="phone" class="swal2-input" placeholder="Phone Number" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
            <textarea id="address" class="swal2-textarea" placeholder="Delivery Address"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
        `,
        confirmButtonText: 'Save Changes',
        showCancelButton: true,
        confirmButtonColor: 'var(--gold-harvest)',
        cancelButtonColor: 'var(--primary-deep)',
        preConfirm: () => {
            const name = document.getElementById('name').value;
            const phone = document.getElementById('phone').value;
            const address = document.getElementById('address').value;
            
            return fetch('<?= $base_url ?>/customer/updateProfile', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'name=' + encodeURIComponent(name) + 
                      '&phone=' + encodeURIComponent(phone) + 
                      '&address=' + encodeURIComponent(address)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    throw new Error(data.message || 'Failed to update profile');
                }
            })
            .catch(error => {
                Swal.showValidationMessage(error.message);
            });
        }
    });
}
</script>