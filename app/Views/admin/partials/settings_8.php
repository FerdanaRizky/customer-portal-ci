<div class="card" style="margin-bottom:18px">
    <div class="settings-card-heading">
        <div>
            <h2>Profil Vendor ONT / ONU</h2>
            <p class="muted">Daftarkan identitas perangkat berdasarkan Manufacturer, OUI, Product Class, dan Model. Prioritas lebih kecil diperiksa lebih dahulu.</p>
        </div>
    </div>
    <input type="hidden" id="acsVendorProfileId" value="">
    <div class="row">
        <div class="field"><label>Nama Vendor / Profil *</label><input id="acsVendorName" maxlength="100" placeholder="Contoh: Huawei HG8245H" required></div>
        <div class="field"><label>Manufacturer</label><input id="acsVendorManufacturer" maxlength="150" placeholder="Contoh: Huawei Technologies Co., Ltd."></div>
    </div>
    <div class="row">
        <div class="field"><label>OUI (6–12 digit heksadesimal)</label><input id="acsVendorOui" maxlength="12" placeholder="Contoh: 001A2B"></div>
        <div class="field"><label>Product Class</label><input id="acsVendorProductClass" maxlength="150" placeholder="Contoh: HG8245H"></div>
        <div class="field"><label>Model</label><input id="acsVendorModel" maxlength="150" placeholder="Contoh: HG8245H5"></div>
    </div>
    <div class="row">
        <div class="field"><label>Prioritas pencocokan</label><input id="acsVendorPriority" type="number" min="0" max="9999" value="100"></div>
        <div class="field"><label>Deskripsi</label><input id="acsVendorDescription" maxlength="255" placeholder="Catatan opsional"></div>
    </div>
    <label class="check"><input id="acsVendorActive" type="checkbox" checked> Profil aktif</label>
    <div class="connection-actions" style="margin-top:12px">
        <button type="button" id="saveAcsVendorProfile">Simpan Profil Vendor</button>
        <button type="button" id="resetAcsVendorProfile" class="secondary">Batal / Form Baru</button>
    </div>
    <p class="message" id="acsVendorProfileMsg"></p>
    <div style="overflow-x:auto;margin-top:16px">
        <table style="width:100%;border-collapse:collapse;min-width:760px">
            <thead><tr>
                <th style="text-align:left;padding:9px">Profil</th>
                <th style="text-align:left;padding:9px">Manufacturer / OUI</th>
                <th style="text-align:left;padding:9px">Product Class / Model</th>
                <th style="text-align:center;padding:9px">Prioritas</th>
                <th style="text-align:center;padding:9px">Status</th>
                <th style="text-align:right;padding:9px">Aksi</th>
            </tr></thead>
            <tbody id="acsVendorProfilesBody"><tr><td colspan="6" class="muted">Memuat profil vendor...</td></tr></tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-bottom:18px">
    <div class="settings-card-heading">
        <div>
            <h2>Mapping Parameter GenieACS per Vendor</h2>
            <p class="muted">Hubungkan setiap Master Parameter ACS dengan path parameter pada perangkat vendor yang dipilih. Isi beberapa path dipisahkan koma sebagai urutan alternatif.</p>
        </div>
    </div>
    <div class="row" style="align-items:end">
        <div class="field" style="flex:1">
            <label>Pilih Profil Vendor</label>
            <select id="acsVendorMappingProfile"><option value="">Pilih profil vendor...</option></select>
        </div>
        <button type="button" class="secondary" id="loadAcsVendorMappings">Muat Mapping</button>
    </div>
    <p class="muted" id="acsVendorMappingProfileInfo">Pilih profil vendor untuk mengatur path GenieACS.</p>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;min-width:680px">
            <thead><tr>
                <th style="text-align:left;padding:9px">Grup</th>
                <th style="text-align:left;padding:9px">Master Parameter</th>
                <th style="text-align:left;padding:9px">Path GenieACS (bisa alternatif koma)</th>
                <th style="text-align:center;padding:9px">Aktif</th>
            </tr></thead>
            <tbody id="acsVendorMappingsBody"><tr><td colspan="4" class="muted">Pilih profil vendor terlebih dahulu.</td></tr></tbody>
        </table>
    </div>
    <div style="margin-top:12px">
        <button type="button" id="saveAcsVendorMappings">Simpan Mapping Parameter</button>
        <span class="message" id="acsVendorMappingsMsg"></span>
    </div>
</div>

<div class="card">
    <div class="settings-card-heading">
        <h2>HIOSO OLT</h2>
        <div class="connection-actions">
            <span id="hiosoConnectionStatus" class="connection-pill is-checking"><span class="connection-dot"></span>Memeriksa...</span>
            <button type="button" id="checkHiosoConnection" class="secondary connection-refresh" title="Uji koneksi HIOSO OLT" aria-label="Uji koneksi HIOSO OLT">↻</button>
        </div>
    </div>

    <div class="field">
        <label>URL HIOSO OLT</label>
        <input
            id="hiosoUrl"
            type="url"
            placeholder="http://pesonawifi.my.id:45126"
            autocomplete="url"
        />
    </div>

    <div class="row">
        <div class="field">
            <label>Username HIOSO</label>
            <input
                id="hiosoUsername"
                type="text"
                autocomplete="off"
            />
        </div>

        <div class="field">
            <label>Password HIOSO</label>
            <div class="password-field" style="display:flex;gap:8px">
                <input
                    id="hiosoPassword"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Kosongkan jika tidak ingin mengganti"
                    style="flex:1;min-width:0"
                />
                <button
                    type="button"
                    id="toggleHiosoPassword"
                    class="secondary"
                    aria-label="Tampilkan password"
                >👁</button>
            </div>
        </div>
    </div>

    <p class="message" id="hiosoCredentialStatus">
        Memeriksa konfigurasi...
    </p>

    <button type="button" id="saveHiosoSettings">
        Simpan Pengaturan HIOSO
    </button>

    <p class="message" id="hiosoSettingsMsg"></p>
</div>
