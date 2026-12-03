<nav class="settings-tabs" role="tablist" aria-label="Vendor configuration" style="grid-template-columns:repeat(2,minmax(0,180px));justify-content:start">
    <button type="button" class="settings-tab" data-vendor-subtab="vendors" aria-selected="true">▤ Vendors</button>
    <button type="button" class="settings-tab" data-vendor-subtab="wifi" aria-selected="false">♧ WiFi Security Config</button>
</nav>
<div class="card" data-vendor-subpanel="vendors" style="margin-bottom:18px">
    <div class="settings-card-heading">
        <div>
            <h2>Profil Vendor ONT / ONU</h2>
            <p class="muted">Kelompokkan model perangkat berdasarkan pola Manufacturer dan Product. Satu profil vendor dapat mencakup beberapa model.</p>
        </div>
    </div>
    <input type="hidden" id="acsVendorProfileId" value="">
    <div class="row">
        <div class="field"><label>Vendor Name *</label><input id="acsVendorName" maxlength="100" placeholder="Contoh: ZTE CT-COM" required></div>
        <div class="field"><label>Parameter Prefix *</label><input id="acsVendorParameterPrefix" maxlength="100" placeholder="Contoh: X_CT-COM"></div>
    </div>
    <div class="row">
        <div class="field"><label>Manufacturer Patterns (Comma-separated) *</label><input id="acsVendorManufacturerPatterns" maxlength="2000" placeholder="zigc, ciot, ggcl, hwtc" required></div>
        <div class="field"><label>Product Patterns (Comma-separated) *</label><input id="acsVendorProductPatterns" maxlength="2000" placeholder="F663NV3a, GM219, G665 XPON" required></div>
    </div>
    <div class="row">
        <div class="field"><label>OUI (opsional)</label><input id="acsVendorOui" maxlength="12" placeholder="001A2B"></div>
        <div class="field"><label>Product Class (opsional)</label><input id="acsVendorProductClass" maxlength="150" placeholder="Product class spesifik"></div>
        <div class="field"><label>Model (opsional)</label><input id="acsVendorModel" maxlength="150" placeholder="Model spesifik"></div>
    </div>
    <div style="border-top:1px solid var(--border);margin:14px 0;padding-top:12px">
        <h3 style="font-size:13px;margin:0 0 10px">WAN Connection Parameters</h3>
        <div class="row">
            <div class="field"><label>Service List Path</label><input id="acsVendorServiceListPath" maxlength="500" placeholder="X_CT-COM_ServiceList"></div>
            <div class="field"><label>LAN Binding Path</label><input id="acsVendorLanBindingPath" maxlength="500" placeholder="X_CT-COM_LanInterface"></div>
            <div class="field"><label>VLAN ID Path</label><input id="acsVendorVlanIdPath" maxlength="500" placeholder="X_CT-COM_WAN...VLAN"></div>
        </div>
    </div>
    <div style="border-top:1px solid var(--border);margin:14px 0;padding-top:12px">
        <h3 style="font-size:13px;margin:0 0 10px">Security Parameters</h3>
        <div class="row">
            <div class="field"><label>HTTP WAN Enable Path</label><input id="acsVendorHttpWanEnablePath" maxlength="500" placeholder="InternetGatewayDevice..."></div>
            <div class="field"><label>Firewall Level Path</label><input id="acsVendorFirewallLevelPath" maxlength="500" placeholder="InternetGatewayDevice..."></div>
        </div>
    </div>
    <div class="row">
        <div class="field"><label>Priority</label><input id="acsVendorPriority" type="number" min="0" max="9999" value="10"></div>
        <div class="field"><label>Status</label><select id="acsVendorActive"><option value="1">Enabled</option><option value="0">Disabled</option></select></div>
        <div class="field"><label>Description</label><input id="acsVendorDescription" maxlength="255" placeholder="Catatan varian vendor"></div>
    </div>
    <div class="connection-actions" style="margin-top:12px">
        <button type="button" id="saveAcsVendorProfile">Simpan Profil Vendor</button>
        <button type="button" id="resetAcsVendorProfile" class="secondary">Batal / Form Baru</button>
    </div>
    <p class="message" id="acsVendorProfileMsg"></p>
    <div style="overflow-x:auto;margin-top:16px">
        <table style="width:100%;border-collapse:collapse;min-width:760px">
            <thead><tr>
                <th style="text-align:left;padding:9px">Vendor Group</th>
                <th style="text-align:left;padding:9px">Manufacturer Patterns</th>
                <th style="text-align:left;padding:9px">Product Patterns</th>
                <th style="text-align:center;padding:9px">Priority</th>
                <th style="text-align:center;padding:9px">Status</th>
                <th style="text-align:right;padding:9px">Aksi</th>
            </tr></thead>
            <tbody id="acsVendorProfilesBody"><tr><td colspan="6" class="muted">Memuat kelompok vendor...</td></tr></tbody>
        </table>
    </div>
</div>


<div class="card" data-vendor-subpanel="wifi" hidden style="margin-bottom:18px">
    <div class="settings-card-heading">
        <div>
            <h2>WiFi Security Config</h2>
            <p class="muted">Atur path password WiFi dan pemetaan tipe keamanan berdasarkan Product Class perangkat ONT/ONU.</p>
        </div>
        <div class="connection-actions">
            <button type="button" class="secondary" id="exportAcsWifiConfig">Export</button>
            <button type="button" class="secondary" id="importAcsWifiConfig">Import</button>
            <button type="button" id="addAcsWifiConfig">＋ Add WiFi Config</button>
            <input type="file" id="importAcsWifiConfigFile" accept="application/json,.json" hidden>
        </div>
    </div>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;min-width:760px">
            <thead><tr>
                <th style="text-align:left;padding:9px">Product Class</th>
                <th style="text-align:left;padding:9px">Password Parameter Path</th>
                <th style="text-align:left;padding:9px">Security Types</th>
                <th style="text-align:right;padding:9px">Actions</th>
            </tr></thead>
            <tbody id="acsWifiSecurityConfigsBody"><tr><td colspan="4" class="muted">Memuat konfigurasi WiFi...</td></tr></tbody>
        </table>
    </div>
</div>

<div id="acsWifiConfigModal" hidden style="position:fixed;inset:0;z-index:10000;background:rgba(15,23,42,.52);display:flex;align-items:center;justify-content:center;padding:16px">
    <div role="dialog" aria-modal="true" aria-labelledby="acsWifiConfigModalTitle" style="width:min(100%,680px);max-height:90vh;overflow:auto;background:var(--surface);color:var(--text);border:1px solid var(--border);border-radius:12px;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.25)">
        <h2 id="acsWifiConfigModalTitle" style="font-size:18px;margin:0 0 16px">Add WiFi Security Config</h2>
        <input type="hidden" id="acsWifiConfigId" value="">
        <div class="field">
            <label>Product Class *</label>
            <input id="acsWifiProductClasses" maxlength="3000" placeholder="e.g., HS8145C, hg8245h, EG8145V5">
            <small class="muted">Pisahkan beberapa Product Class dengan koma.</small>
        </div>
        <div class="field" style="margin-top:12px">
            <label>Password Parameter Path *</label>
            <input id="acsWifiPasswordPath" maxlength="1000" placeholder="KeyPassphrase atau PreSharedKey.1.KeyPassphrase">
            <small class="muted">Gunakan path relatif atau lengkap sesuai parameter GenieACS.</small>
        </div>
        <div class="field" style="margin-top:12px">
            <label>Security Types Mapping</label>
            <input id="acsWifiSecurityTypes" maxlength="1000" placeholder="WPA/WPA2-PSK, WPA2-PSK">
            <small class="muted">Pisahkan beberapa nilai dengan koma. Contoh: WPA/WPA2-PSK, WPA2-PSK, 11i, Basic, None.</small>
        </div>
        <p class="message" id="acsWifiConfigMsg"></p>
        <div class="connection-actions" style="justify-content:flex-end;margin-top:16px">
            <button type="button" class="secondary" id="cancelAcsWifiConfig">Cancel</button>
            <button type="button" id="saveAcsWifiConfig">Create Config</button>
        </div>
    </div>
</div>

<div class="card" data-vendor-subpanel="vendors" style="margin-bottom:18px">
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

<div class="card" data-vendor-subpanel="vendors">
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
