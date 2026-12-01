<div class="card">
    <div class="dashboard-section-heading">
        <div>
            <h2>Manajemen Admin</h2>
            <p>Kelola akun administrator Customer Portal.</p>
        </div>
        <div class="admin-management-heading-actions">
            <button type="button" id="openCreateAdmin" class="admin-icon-button" title="Tambah Admin" aria-label="Tambah Admin">
                <span aria-hidden="true">＋</span>
            </button>
            <button type="button" class="secondary admin-icon-button" id="refreshAdminManagement" title="Muat Ulang" aria-label="Muat Ulang">
                <span aria-hidden="true">↻</span>
            </button>
        </div>
    </div>

    <p class="message" id="adminManagementMessage">
        Memuat daftar administrator...
    </p>

    <div class="customer-table-wrap">
        <table class="customer-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>WhatsApp</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Verifikasi WA</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="adminManagementTable">
                <tr>
                    <td colspan="7">Memuat data...</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p class="customer-table-info" id="adminManagementInfo"></p>
</div>

<div class="wa-modal admin-edit-modal" id="editAdminCard" hidden>
    <div class="wa-modal-backdrop" data-admin-edit-close></div>
    <section class="wa-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="editAdminTitle">
        <header class="wa-modal-header">
            <div>
                <h2 id="editAdminTitle">Edit Akun Admin</h2>
                <p class="muted">Ubah username, nomor WhatsApp, role, atau password admin.</p>
            </div>
            <button type="button" class="wa-modal-close" id="closeAdminEdit" aria-label="Tutup">×</button>
        </header>
        <div class="wa-modal-body">
            <form id="editAdminForm">
                <div class="field">
                    <label for="editAdminUsername">Username</label>
                    <input id="editAdminUsername" type="text" minlength="3" maxlength="80" required>
                </div>
                <div class="field">
                    <label for="editAdminPhone">Nomor WhatsApp</label>
                    <input id="editAdminPhone" type="tel" inputmode="numeric" required>
                    <small>Gunakan kode negara, misalnya 62 untuk Indonesia.</small>
                </div>
                <div class="field">
                    <label for="editAdminRole">Role</label>
                    <select id="editAdminRole" required>
                        <option value="admin">Admin</option>
                        <option value="superadmin">Superadmin</option>
                    </select>
                    <small>Superadmin memiliki akses penuh ke manajemen administrator.</small>
                </div>
                <div class="field">
                    <label for="editAdminPassword">Password Baru (opsional)</label>
                    <input id="editAdminPassword" type="password" minlength="8"
                           autocomplete="new-password"
                           placeholder="Kosongkan jika tidak ingin mengganti password">
                </div>
                <div class="actions">
                    <button type="submit" id="saveAdminEdit">Simpan Perubahan</button>
                    <button type="button" class="secondary" id="cancelAdminEdit">Batal</button>
                </div>
                <p class="message" id="editAdminMessage" aria-live="polite"></p>
            </form>
        </div>
    </section>
</div>

<div class="wa-modal admin-edit-modal" id="createAdminCard" hidden>
    <div class="wa-modal-backdrop" data-create-admin-close></div>
    <section class="wa-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="createAdminTitle">
        <header class="wa-modal-header">
            <div>
                <h2 id="createAdminTitle">Tambah Admin Baru</h2>
                <p class="muted">Buat akun administrator baru dengan role Admin.</p>
            </div>
            <button type="button" class="wa-modal-close" id="closeCreateAdmin" aria-label="Tutup">×</button>
        </header>
        <div class="wa-modal-body">
    <form id="createAdminForm">
        <div class="field">
            <label for="newAdminUsername">Username</label>
            <input
                id="newAdminUsername"
                name="username"
                type="text"
                autocomplete="off"
                minlength="3"
                maxlength="80"
                required
                placeholder="Masukkan username"
            >
        </div>

        <div class="field">
            <label for="newAdminPhone">Nomor WhatsApp</label>
            <input
                id="newAdminPhone"
                name="whatsapp_phone"
                type="tel"
                inputmode="numeric"
                autocomplete="off"
                required
                placeholder="Contoh: 62812xxxxxxxx"
            >
            <small>Gunakan kode negara, misalnya 62 untuk Indonesia.</small>
        </div>

        <div class="field">
            <label for="newAdminPassword">Password</label>
            <input
                id="newAdminPassword"
                name="password"
                type="password"
                autocomplete="new-password"
                minlength="8"
                required
                placeholder="Minimal 8 karakter"
            >
        </div>

        <button type="submit" id="createAdminSubmit">
            Buat Akun Admin
        </button>

        <p class="message" id="createAdminMessage" aria-live="polite"></p>
    </form>
        </div>
    </section>
</div>
