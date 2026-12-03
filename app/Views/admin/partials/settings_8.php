<nav class="settings-tabs" role="tablist" aria-label="Vendor configuration" style="grid-template-columns:repeat(3,minmax(0,210px));justify-content:start">
    <button type="button" class="settings-tab" data-vendor-subtab="vendors" aria-selected="true">▤ Vendor Profile</button>
    <button type="button" class="settings-tab" data-vendor-subtab="mapping" aria-selected="false">⌘ Vendor Parameter Mapping</button>
    <button type="button" class="settings-tab" data-vendor-subtab="wifi" aria-selected="false">♧ WiFi Security Config</button>
</nav>
<div class="card" data-vendor-subpanel="mapping" hidden style="margin-bottom:18px">
    <div class="settings-card-heading">
        <div>
            <h2>Vendor Parameter Mapping</h2>
            <p class="muted">Atur path parameter GenieACS berdasarkan profil vendor. Gunakan tanda * untuk instance dinamis, misalnya WLANConfiguration.*.SSID.</p>
        </div>
    </div>
    <div class="row" style="align-items:end">
        <div class="field" style="flex:1">
            <label for="acsVendorMappingProfile">Profil Vendor *</label>
            <select id="acsVendorMappingProfile"><option value="">Memuat profil vendor...</option></select>
        </div>
        <div class="connection-actions">
            <button type="button" class="secondary" id="loadAcsVendorMappings">Muat Mapping</button>
            <button type="button" id="saveAcsVendorMappings">Simpan Mapping</button>
        </div>
    </div>
    <p class="muted" id="acsVendorMappingProfileInfo">Pilih profil vendor untuk mengatur mapping parameter.</p>
    <div style="overflow-x:auto;margin-top:12px">
        <table style="width:100%;border-collapse:collapse;min-width:760px">
            <thead><tr>
                <th style="text-align:left;padding:9px">Grup</th>
                <th style="text-align:left;padding:9px">Parameter</th>
                <th style="text-align:left;padding:9px">Parameter Path GenieACS</th>
                <th style="text-align:center;padding:9px">Aktif</th>
            </tr></thead>
            <tbody id="acsVendorMappingsBody"><tr><td colspan="4" class="muted">Pilih profil vendor terlebih dahulu.</td></tr></tbody>
        </table>
    </div>
    <p class="message" id="acsVendorMappingsMsg"></p>
</div>
<div class="card" data-vendor-subpanel="vendors" style="margin-bottom:18px">
    <div class="settings-card-heading vendor-list-heading">
        <div>
            <h2>Vendors</h2>
            <p class="muted">All vendor parameter paths in one place!</p>
        </div>
        <div class="connection-actions">
            <button type="button" id="exportAcsVendorProfiles" class="vendor-export-btn">⇩ Export</button>
            <button type="button" id="importAcsVendorProfiles" class="vendor-import-btn">♧ Import</button>
            <button type="button" id="addAcsVendorProfile" class="vendor-add-btn">＋ Add Vendor</button>
            <input type="file" id="importAcsVendorProfilesFile" accept="application/json,.json" hidden>
        </div>
    </div>
    <div style="overflow-x:auto;margin-top:18px">
        <table class="vendor-management-table" style="width:100%;border-collapse:separate;border-spacing:0;min-width:900px">
            <thead><tr>
                <th>VENDOR INFORMATION</th><th>CONFIGURATION</th><th>DETECTION PATTERNS</th>
                <th>PRIORITY</th><th>STATUS</th><th style="text-align:center">ACTIONS</th>
            </tr></thead>
            <tbody id="acsVendorProfilesBody"><tr><td colspan="6" class="muted">Memuat kelompok vendor...</td></tr></tbody>
        </table>
    </div>
</div>

<div id="acsVendorProfileModal" class="vendor-profile-modal" hidden>
    <div class="vendor-profile-dialog" role="dialog" aria-modal="true" aria-labelledby="acsVendorProfileModalTitle">
        <div class="vendor-modal-header"><h2 id="acsVendorProfileModalTitle">Add New Vendor</h2><button type="button" id="closeAcsVendorProfileModal" class="vendor-modal-close" aria-label="Tutup">×</button></div>
        <input type="hidden" id="acsVendorProfileId" value="">
        <input type="hidden" id="acsVendorOui" value=""><input type="hidden" id="acsVendorProductClass" value=""><input type="hidden" id="acsVendorModel" value="">
        <div class="vendor-form-grid">
            <div class="field"><label>Vendor Name *</label><input id="acsVendorName" maxlength="100" placeholder="e.g., Huawei, ZTE CT-COM" required></div>
            <div class="field"><label>Parameter Prefix *</label><input id="acsVendorParameterPrefix" maxlength="100" placeholder="e.g., X_HW, X_CT-COM" required></div>
            <div class="field"><label>Manufacturer Patterns (Comma-separated) *</label><input id="acsVendorManufacturerPatterns" maxlength="2000" placeholder="huawei, HUAWEI" required></div>
            <div class="field"><label>Product Patterns (Comma-separated) *</label><input id="acsVendorProductPatterns" maxlength="2000" placeholder="eg8, hg8, hs8" required></div>
        </div>
        <div class="vendor-form-section"><h3>WAN Connection Parameters</h3><div class="vendor-form-grid vendor-form-three">
            <div class="field"><label>Service List Path</label><input id="acsVendorServiceListPath" maxlength="500" placeholder="X_HW_SERVICELIST"></div>
            <div class="field"><label>LAN Binding Path</label><input id="acsVendorLanBindingPath" maxlength="500" placeholder="X_HW_LANBIND"></div>
            <div class="field"><label>VLAN ID Path</label><input id="acsVendorVlanIdPath" maxlength="500" placeholder="X_HW_VLAN"></div>
        </div></div>
        <div class="vendor-form-section"><h3>Security Parameters</h3><div class="vendor-form-grid">
            <div class="field"><label>HTTP WAN Enable Path</label><input id="acsVendorHttpWanEnablePath" maxlength="500" placeholder="InternetGatewayDevice.X_HW_Security..."></div>
            <div class="field"><label>Firewall Level Path</label><input id="acsVendorFirewallLevelPath" maxlength="500" placeholder="InternetGatewayDevice.X_HW_Security..."></div>
        </div></div>
        <div class="vendor-form-section"><h3>System Admin Credential Paths</h3>
            <p class="muted">Path username dan password perangkat untuk tab System. Gunakan parameter GenieACS sesuai model/vendor; password tidak akan ditampilkan sebagai teks.</p>
            <div class="vendor-form-grid">
                <div class="field"><label>Super Admin Username Path</label><input id="acsVendorSuperAdminUsernamePath" maxlength="500" placeholder="InternetGatewayDevice.X_...SuperAdminUsername"></div>
                <div class="field"><label>Super Admin Password Path</label><input id="acsVendorSuperAdminPasswordPath" maxlength="500" placeholder="InternetGatewayDevice.X_...SuperAdminPassword"></div>
                <div class="field"><label>User Admin Username Path</label><input id="acsVendorUserAdminUsernamePath" maxlength="500" placeholder="InternetGatewayDevice.X_...UserAdminUsername"></div>
                <div class="field"><label>User Admin Password Path</label><input id="acsVendorUserAdminPasswordPath" maxlength="500" placeholder="InternetGatewayDevice.X_...UserAdminPassword"></div>
            </div>
        </div>
        <div class="vendor-form-grid vendor-form-three vendor-form-footer">
            <div class="field"><label>Priority</label><input id="acsVendorPriority" type="number" min="0" max="9999" value="10"></div>
            <div class="field"><label>Status</label><select id="acsVendorActive"><option value="1">Enabled</option><option value="0">Disabled</option></select></div>
            <div class="field"><label>Description</label><input id="acsVendorDescription" maxlength="255" placeholder="Optional description"></div>
        </div>
        <p class="message" id="acsVendorProfileMsg"></p>
        <div class="vendor-modal-actions"><button type="button" id="resetAcsVendorProfile" class="secondary">Cancel</button><button type="button" id="saveAcsVendorProfile">Create Vendor</button></div>
    </div>
</div>
<script>
(function () {
    function moveVendorProfileModalToBody() {
        const modal = document.getElementById('acsVendorProfileModal');
        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
    }
    moveVendorProfileModalToBody();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', moveVendorProfileModalToBody, { once: true });
    }
})();
</script>
<style>
.vendor-profile-modal[hidden]{display:none!important}
.vendor-management-table th{padding:16px 18px;text-align:left;background:var(--bg);color:var(--muted);font-size:12px;letter-spacing:.03em;border-top:1px solid var(--border);border-bottom:1px solid var(--border);white-space:nowrap}
.vendor-management-table th:first-child{border-left:1px solid var(--border);border-radius:9px 0 0 0}.vendor-management-table th:last-child{border-right:1px solid var(--border);border-radius:0 9px 0 0}
.vendor-management-table td{padding:17px 18px;border-bottom:1px solid var(--border);vertical-align:middle}
.vendor-management-table .vendor-ident{display:flex;align-items:center;gap:14px;min-width:220px}.vendor-avatar{width:44px;height:44px;flex:0 0 44px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#4778ff,#a020f0);color:white;font-weight:700;font-size:16px}
.vendor-management-table .vendor-name{font-weight:700;color:var(--text)}.vendor-management-table .vendor-desc{font-size:12px;color:var(--muted);margin-top:3px}
.vendor-config-label{font-size:12px;color:var(--muted);margin-bottom:5px}.vendor-prefix-chip{display:inline-block;border-radius:14px;padding:3px 10px;background:#f3e8ff;color:#7e22ce;font-size:12px;font-weight:700}
.vendor-pattern-line{display:flex;align-items:center;gap:8px;margin:3px 0;font-size:12px}.vendor-pattern-tag{padding:4px 8px;border-radius:4px;font-weight:700;background:#dbeafe;color:#1d4ed8}.vendor-pattern-tag.prod{background:#dcfce7;color:#15803d}
.vendor-priority-chip{display:inline-grid;place-items:center;min-width:36px;height:36px;border-radius:50%;background:var(--bg);font-weight:700}
.vendor-status-chip{display:inline-flex;align-items:center;gap:7px;padding:6px 12px;border-radius:18px;background:#dcfce7;color:#166534;font-size:12px;font-weight:700}.vendor-status-chip:before{content:'';width:8px;height:8px;border-radius:50%;background:#16c45b}.vendor-status-chip.off{background:#f1f5f9;color:#64748b}.vendor-status-chip.off:before{background:#94a3b8}
.vendor-row-actions{display:flex;justify-content:center;gap:8px}.vendor-row-actions button{padding:7px 12px;border-radius:7px;font-size:12px}.vendor-edit-btn{background:#2563eb!important;color:#fff!important}.vendor-delete-btn{background:#dc0015!important;color:#fff!important}
.vendor-export-btn{background:#08a34a!important;color:#fff!important}.vendor-import-btn{background:#2563eb!important;color:#fff!important}.vendor-add-btn{background:#9810ed!important;color:#fff!important}
.vendor-profile-modal{position:fixed;inset:0;z-index:10020;background:rgba(15,23,42,.52);display:flex;align-items:center;justify-content:center;padding:20px}.vendor-profile-dialog{width:min(100%,1015px);max-height:92vh;overflow:auto;background:var(--surface);color:var(--text);border-radius:12px;padding:26px;box-shadow:0 20px 60px rgba(0,0,0,.25)}
.vendor-modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.vendor-modal-header h2{font-size:19px;margin:0}.vendor-modal-close{border:0;background:transparent;color:var(--muted);font-size:27px;padding:0 6px}
.vendor-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 18px}.vendor-form-three{grid-template-columns:repeat(3,minmax(0,1fr))}
.vendor-form-section{border-top:1px solid var(--border);margin-top:16px;padding-top:16px}.vendor-form-section h3{font-size:14px;margin:0 0 14px}.vendor-form-footer{margin-top:18px}
.vendor-modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:18px}.vendor-profile-dialog .field input,.vendor-profile-dialog .field select{width:100%;box-sizing:border-box}
@media(max-width:700px){.vendor-form-grid,.vendor-form-three{grid-template-columns:1fr}.vendor-profile-dialog{padding:18px}.vendor-list-heading{align-items:flex-start;flex-direction:column}}
</style>

<div class="card" data-vendor-subpanel="wifi" hidden style="margin-bottom:18px">
    <div class="settings-card-heading vendor-list-heading">
        <div>
            <h2>WiFi Security Config</h2>
            <p class="muted">Manage WiFi password paths and security types for ONT/ONU Product Classes.</p>
        </div>
        <div class="connection-actions">
            <button type="button" id="exportAcsWifiConfig" class="vendor-export-btn">⇩ Export</button>
            <button type="button" id="importAcsWifiConfig" class="vendor-import-btn">♧ Import</button>
            <button type="button" id="addAcsWifiConfig" class="vendor-add-btn">＋ Add WiFi Config</button>
            <input type="file" id="importAcsWifiConfigFile" accept="application/json,.json" hidden>
        </div>
    </div>
    <div style="overflow-x:auto;margin-top:18px">
        <table class="vendor-management-table wifi-security-table" style="width:100%;border-collapse:separate;border-spacing:0;min-width:900px">
            <thead><tr>
                <th>WIFI CONFIGURATION</th><th>PASSWORD CONFIGURATION</th><th>SECURITY TYPES</th>
                <th>STATUS</th><th style="text-align:center">ACTIONS</th>
            </tr></thead>
            <tbody id="acsWifiSecurityConfigsBody"><tr><td colspan="5" class="muted">Memuat konfigurasi WiFi...</td></tr></tbody>
        </table>
    </div>
</div>

<div id="acsWifiConfigModal" hidden style="position:fixed;inset:0;z-index:10000;background:rgba(15,23,42,.52);display:flex;align-items:center;justify-content:center;padding:16px">
    <div role="dialog" aria-modal="true" aria-labelledby="acsWifiConfigModalTitle" style="width:min(100%,680px);max-height:90vh;overflow:auto;background:var(--surface);color:var(--text);border:1px solid var(--border);border-radius:12px;padding:20px;box-shadow:0 20px 60px rgba(0,0,0,.25)">
        <h2 id="acsWifiConfigModalTitle" style="font-size:18px;margin:0 0 16px">Add WiFi Security Config</h2>
        <input type="hidden" id="acsWifiConfigId" value="">
        <style>
            .wifi-token-box{display:flex;flex-wrap:wrap;align-items:center;gap:6px;min-height:42px;padding:6px 8px;border:1px solid var(--border);border-radius:8px;background:var(--bg);cursor:text}
            .wifi-token-box:focus-within{border-color:#9333ea;box-shadow:0 0 0 2px rgba(147,51,234,.18)}
            .wifi-token{display:inline-flex;align-items:center;gap:5px;padding:4px 7px;border-radius:5px;background:#f1e5fb;color:#6b21a8;font-size:12px;max-width:100%}
            .wifi-token button{border:0;background:transparent;color:inherit;padding:0 1px;line-height:1;cursor:pointer;font-size:14px}
            .wifi-token-input{flex:1;min-width:140px;border:0!important;outline:0!important;box-shadow:none!important;background:transparent!important;padding:5px 2px!important;color:var(--text)}
            .wifi-suggest{position:absolute;z-index:10010;left:0;right:0;top:100%;display:none;max-height:180px;overflow:auto;background:var(--surface);border:1px solid var(--border);border-radius:0 0 8px 8px;box-shadow:0 8px 20px rgba(0,0,0,.15)}
            .wifi-suggest button{display:block;width:100%;text-align:left;padding:8px 11px;border-radius:0;background:transparent;color:var(--text);font-weight:500}
            .wifi-suggest button:hover{background:#f1e5fb;color:#6b21a8}
        </style>
        <div class="field">
            <label>Vendor Profile</label>
            <select id="acsWifiVendorProfile"><option value="">Pilih vendor profile (opsional untuk konfigurasi lama)</option></select>
            <small class="muted">Pilih vendor dari Vendor Profile agar konfigurasi keamanan dan password mengikuti perangkat yang terdeteksi.</small>
        </div>
        <div class="field">
            <label>Product Class *</label>
            <input type="hidden" id="acsWifiProductClasses">
            <div class="wifi-token-box" id="acsWifiProductClassesBox"><input class="wifi-token-input" id="acsWifiProductClassesInput" placeholder="e.g., HS8145C, hg8245h, EG8145V5"></div>
            <small class="muted">Press Enter atau koma untuk menambahkan, klik × untuk menghapus.</small>
        </div>
        <div class="field" style="margin-top:12px">
            <label>Password Parameter Path *</label>
            <input type="hidden" id="acsWifiPasswordPath">
            <div style="position:relative">
                <div class="wifi-token-box" id="acsWifiPasswordPathBox"><input class="wifi-token-input" id="acsWifiPasswordPathInput" autocomplete="off" placeholder="KeyPassphrase atau PreSharedKey.1.KeyPassphrase"></div>
                <div class="wifi-suggest" id="acsWifiPasswordPathSuggestions">
                    <button type="button" data-wifi-path="KeyPassphrase">KeyPassphrase</button>
                    <button type="button" data-wifi-path="PreSharedKey.1.KeyPassphrase">PreSharedKey.1.KeyPassphrase</button>
                </div>
            </div>
            <small class="muted">Fokuskan input untuk melihat saran, klik pilihan atau ketik manual.</small>
        </div>
        <div class="field" style="margin-top:12px">
            <label>Security Types Mapping</label>
            <input type="hidden" id="acsWifiSecurityTypes">
            <div class="wifi-token-box" id="acsWifiSecurityTypesBox"><input class="wifi-token-input" id="acsWifiSecurityTypesInput" placeholder="WPA/WPA2-PSK, WPA2-PSK"></div>
            <small class="muted">Press Enter atau koma untuk menambahkan, klik × untuk menghapus.</small>
        </div>
        <p class="message" id="acsWifiConfigMsg"></p>
        <div class="connection-actions" style="justify-content:flex-end;margin-top:16px">
            <button type="button" class="secondary" id="cancelAcsWifiConfig">Cancel</button>
            <button type="button" id="saveAcsWifiConfig">Create Config</button>
        </div>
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


<style>
/* Vendor menu: compact controls with consistent visual weight. */
[data-vendor-subtab]{
    min-height:36px!important;
    padding:7px 11px!important;
    border-radius:8px!important;
    font-size:12px!important;
    line-height:1.25!important;
    font-weight:650!important;
    gap:6px!important;
}
[data-vendor-subtab]::first-letter{font-size:13px}
.vendor-list-heading{gap:12px;align-items:center}
.vendor-list-heading .connection-actions{
    display:flex;align-items:center;justify-content:flex-end;
    gap:7px;flex-wrap:wrap
}
.vendor-list-heading .connection-actions button{
    min-height:32px!important;
    padding:6px 10px!important;
    border-radius:7px!important;
    font-size:12px!important;
    line-height:1.2!important;
    font-weight:650!important;
    white-space:nowrap
}
.vendor-management-table th{
    padding:11px 13px;
    font-size:10px;
    letter-spacing:.045em
}
.vendor-management-table td{padding:12px 13px}
.vendor-management-table .vendor-ident{gap:10px;min-width:190px}
.vendor-avatar{
    width:34px;height:34px;flex:0 0 34px;
    font-size:13px;font-weight:700
}
.vendor-management-table .vendor-name{font-size:13px;line-height:1.35}
.vendor-management-table .vendor-desc{font-size:11px;line-height:1.4}
.vendor-config-label{font-size:10px;margin-bottom:4px}
.vendor-prefix-chip{padding:3px 8px;font-size:11px}
.vendor-pattern-line{gap:6px;margin:3px 0;font-size:11px;line-height:1.4}
.vendor-pattern-tag{padding:3px 6px;font-size:10px}
.vendor-priority-chip{
    min-width:28px;height:28px;
    font-size:11px
}
.vendor-status-chip{
    gap:5px;padding:4px 9px;
    font-size:11px
}
.vendor-status-chip:before{width:6px;height:6px}
.vendor-row-actions{gap:6px}
.vendor-row-actions button{
    min-height:29px!important;
    padding:5px 9px!important;
    border-radius:6px!important;
    font-size:11px!important;
    line-height:1.2!important;
    font-weight:650!important
}
.vendor-profile-dialog{padding:22px}
.vendor-modal-header{margin-bottom:15px}
.vendor-modal-header h2{font-size:17px}
.vendor-modal-close{
    display:inline-flex;align-items:center;justify-content:center;
    width:30px;height:30px;padding:0;
    border:1px solid var(--border);border-radius:7px;
    background:var(--surface2);font-size:19px;line-height:1
}
.vendor-form-grid{gap:12px 15px}
.vendor-form-section{margin-top:13px;padding-top:13px}
.vendor-form-section h3{font-size:13px;margin-bottom:10px}
.vendor-modal-actions{gap:8px;margin-top:15px}
.vendor-modal-actions button,
#saveAcsVendorProfile,
#resetAcsVendorProfile{
    min-height:34px!important;
    padding:7px 12px!important;
    border-radius:7px!important;
    font-size:12px!important
}
.wifi-security-table .vendor-ident{gap:10px}
.wifi-security-table .vendor-avatar{
    width:34px;height:34px;flex-basis:34px;font-size:13px
}
#acsWifiConfigModal [role="dialog"] button{
    min-height:32px;
    padding:6px 10px;
    border-radius:7px;
    font-size:12px
}
#acsWifiConfigModal #cancelAcsWifiConfig,
#acsWifiConfigModal #saveAcsWifiConfig{min-height:34px}
@media(max-width:700px){
    .vendor-list-heading{align-items:flex-start;flex-direction:column}
    .vendor-list-heading .connection-actions{justify-content:flex-start;width:100%}
    .vendor-list-heading .connection-actions button{flex:0 1 auto}
    .vendor-profile-dialog{padding:16px}
    .vendor-modal-actions button{flex:1}
}
</style>


<style>
/* Unified compact sizing for every tab and dialog in the Vendor section. */
#settingsPanelVendor [data-vendor-subtab]{
    min-height:32px!important;
    padding:6px 10px!important;
    gap:6px!important;
    font-size:12px!important;
    line-height:1.2!important;
}
#settingsPanelVendor button{
    min-height:30px;
    padding:6px 9px;
    border-radius:7px;
    font-size:12px;
    line-height:1.2;
    font-weight:600;
    gap:6px;
}
#settingsPanelVendor button svg,
#settingsPanelVendor button i,
#settingsPanelVendor button .icon,
#settingsPanelVendor button [class*="icon-"]{
    width:14px;
    height:14px;
    max-width:14px;
    max-height:14px;
    font-size:13px;
    line-height:1;
}
#settingsPanelVendor .connection-actions{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:6px;
}
#settingsPanelVendor .connection-actions button,
#settingsPanelVendor .vendor-list-heading .connection-actions button{
    min-height:30px!important;
    padding:5px 9px!important;
    font-size:11px!important;
    border-radius:6px!important;
}
#settingsPanelVendor .connection-refresh,
#settingsPanelVendor button[aria-label*="Tampilkan"],
#settingsPanelVendor .vendor-modal-close{
    width:30px;
    min-width:30px;
    height:30px;
    min-height:30px!important;
    padding:0!important;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-size:14px!important;
}
#settingsPanelVendor .vendor-row-actions{
    gap:5px;
}
#settingsPanelVendor .vendor-row-actions button{
    min-width:29px;
    min-height:28px!important;
    padding:4px 8px!important;
    font-size:11px!important;
}
#settingsPanelVendor .vendor-modal-actions button,
#settingsPanelVendor #saveAcsVendorProfile,
#settingsPanelVendor #resetAcsVendorProfile,
#settingsPanelVendor #cancelAcsWifiConfig,
#settingsPanelVendor #saveAcsWifiConfig{
    min-height:32px!important;
    padding:6px 11px!important;
    font-size:12px!important;
}
#settingsPanelVendor .wifi-token button{
    min-height:18px!important;
    width:18px;
    height:18px;
    padding:0!important;
    font-size:12px!important;
}
#settingsPanelVendor .wifi-suggest button{
    min-height:30px!important;
    width:100%;
    padding:7px 10px!important;
    justify-content:flex-start;
    font-size:12px!important;
}
#settingsPanelVendor .vendor-management-table th{
    padding:10px 12px;
    font-size:10px;
}
#settingsPanelVendor .vendor-management-table td{
    padding:10px 12px;
}
#settingsPanelVendor .vendor-avatar,
#settingsPanelVendor .wifi-security-table .vendor-avatar{
    width:32px;
    height:32px;
    flex-basis:32px;
    font-size:12px;
}
#settingsPanelVendor .vendor-priority-chip{
    min-width:27px;
    height:27px;
    font-size:11px;
}
@media(max-width:700px){
    #settingsPanelVendor .settings-tabs[data-vendor-tabs],
    #settingsPanelVendor nav[aria-label="Vendor configuration"]{
        grid-template-columns:repeat(2,minmax(0,1fr))!important;
    }
    #settingsPanelVendor .connection-actions button{
        min-height:30px!important;
    }
}
</style>


<style>
/* Keep action controls inside the ACTIONS table column and align them consistently. */
#settingsPanelVendor .vendor-management-table{
    table-layout:fixed;
}
#settingsPanelVendor .vendor-management-table thead th:last-child,
#settingsPanelVendor .vendor-management-table tbody td:last-child{
    width:112px;
    min-width:112px;
    max-width:112px;
    box-sizing:border-box;
    text-align:center!important;
    vertical-align:middle;
    white-space:normal;
}
#settingsPanelVendor .vendor-management-table tbody td:last-child{
    padding:8px 6px!important;
}
#settingsPanelVendor .vendor-management-table .vendor-row-actions,
#settingsPanelVendor .vendor-management-table tbody td:last-child .vendor-row-actions{
    width:100%;
    min-width:0;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-flow:row nowrap;
    gap:5px;
    margin:0 auto;
}
#settingsPanelVendor .vendor-management-table tbody td:last-child button,
#settingsPanelVendor .vendor-management-table .vendor-row-actions button{
    display:inline-flex;
    flex:0 0 30px;
    align-items:center;
    justify-content:center;
    width:30px!important;
    min-width:30px!important;
    max-width:30px;
    height:30px;
    min-height:30px!important;
    max-height:30px;
    box-sizing:border-box;
    padding:0!important;
    margin:0!important;
    border-radius:6px!important;
    font-size:13px!important;
    line-height:1!important;
    white-space:nowrap;
}
#settingsPanelVendor .vendor-management-table tbody td:last-child button svg,
#settingsPanelVendor .vendor-management-table .vendor-row-actions button svg{
    width:14px!important;
    height:14px!important;
    min-width:14px;
    min-height:14px;
}
#settingsPanelVendor .wifi-security-table thead th:last-child,
#settingsPanelVendor .wifi-security-table tbody td:last-child{
    width:104px;
    min-width:104px;
    max-width:104px;
}
@media(max-width:700px){
    #settingsPanelVendor .vendor-management-table thead th:last-child,
    #settingsPanelVendor .vendor-management-table tbody td:last-child{
        width:104px;
        min-width:104px;
        max-width:104px;
    }
}
</style>


<style>
/* Correct the action column: compact labeled buttons, never clip or overlap text. */
#settingsPanelVendor .vendor-management-table{
    table-layout:auto!important;
}
#settingsPanelVendor .vendor-management-table thead th:last-child,
#settingsPanelVendor .vendor-management-table tbody td:last-child{
    width:156px!important;
    min-width:156px!important;
    max-width:156px!important;
    box-sizing:border-box;
    text-align:center!important;
    white-space:nowrap!important;
}
#settingsPanelVendor .vendor-management-table tbody td:last-child{
    padding:9px 8px!important;
}
#settingsPanelVendor .vendor-management-table .vendor-row-actions,
#settingsPanelVendor .vendor-management-table tbody td:last-child .vendor-row-actions{
    display:flex!important;
    width:100%;
    min-width:0;
    flex-direction:row!important;
    flex-wrap:nowrap!important;
    align-items:center!important;
    justify-content:center!important;
    gap:6px!important;
    margin:0!important;
}
#settingsPanelVendor .vendor-management-table .vendor-row-actions button,
#settingsPanelVendor .vendor-management-table tbody td:last-child .vendor-row-actions button,
#settingsPanelVendor .vendor-management-table tbody td:last-child button{
    display:inline-flex!important;
    flex:0 0 66px!important;
    width:66px!important;
    min-width:66px!important;
    max-width:66px!important;
    height:32px!important;
    min-height:32px!important;
    max-height:32px!important;
    box-sizing:border-box!important;
    align-items:center!important;
    justify-content:center!important;
    gap:5px!important;
    padding:0 7px!important;
    margin:0!important;
    border-radius:7px!important;
    font-size:11px!important;
    line-height:1!important;
    font-weight:600!important;
    white-space:nowrap!important;
    overflow:hidden;
}
#settingsPanelVendor .vendor-management-table .vendor-row-actions button svg,
#settingsPanelVendor .vendor-management-table tbody td:last-child button svg{
    display:block;
    flex:0 0 13px;
    width:13px!important;
    height:13px!important;
    min-width:13px!important;
    min-height:13px!important;
}
#settingsPanelVendor .wifi-security-table thead th:last-child,
#settingsPanelVendor .wifi-security-table tbody td:last-child{
    width:150px!important;
    min-width:150px!important;
    max-width:150px!important;
}
@media(max-width:700px){
    #settingsPanelVendor .vendor-management-table thead th:last-child,
    #settingsPanelVendor .vendor-management-table tbody td:last-child{
        width:150px!important;
        min-width:150px!important;
        max-width:150px!important;
    }
}
</style>


<style>
/* Final vendor action layout: icon-only controls, aligned within their own column. */
#settingsPanelVendor .vendor-management-table{table-layout:auto!important}
#settingsPanelVendor .vendor-management-table th:last-child,
#settingsPanelVendor .vendor-management-table td:last-child{
    width:104px!important;
    min-width:104px!important;
    max-width:104px!important;
    text-align:center!important;
    box-sizing:border-box;
}
#settingsPanelVendor .vendor-management-table td.vendor-row-actions,
#settingsPanelVendor .vendor-management-table td:last-child.vendor-row-actions{
    display:table-cell!important;
    padding:8px 6px!important;
    vertical-align:middle!important;
}
#settingsPanelVendor .vendor-management-table td.vendor-row-actions{
    white-space:nowrap;
}
#settingsPanelVendor .vendor-row-actions{
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    gap:7px!important;
    width:100%;
}
#settingsPanelVendor .vendor-row-actions button{
    display:inline-flex!important;
    align-items:center!important;
    justify-content:center!important;
    flex:0 0 30px!important;
    width:30px!important;
    min-width:30px!important;
    max-width:30px!important;
    height:30px!important;
    min-height:30px!important;
    max-height:30px!important;
    padding:0!important;
    margin:0!important;
    overflow:hidden;
    border-radius:7px!important;
    line-height:1!important;
    font-size:0!important;
}
#settingsPanelVendor .vendor-row-actions button svg{
    display:block;
    width:15px!important;
    height:15px!important;
    min-width:15px!important;
    min-height:15px!important;
    max-width:15px!important;
    max-height:15px!important;
}
@media(max-width:700px){
    #settingsPanelVendor .vendor-management-table th:last-child,
    #settingsPanelVendor .vendor-management-table td:last-child{
        width:88px!important;
        min-width:88px!important;
        max-width:88px!important;
    }
    #settingsPanelVendor .vendor-row-actions{gap:5px!important}
    #settingsPanelVendor .vendor-row-actions button{
        flex-basis:28px!important;
        width:28px!important;
        min-width:28px!important;
        max-width:28px!important;
        height:28px!important;
        min-height:28px!important;
        max-height:28px!important;
    }
}
</style>
