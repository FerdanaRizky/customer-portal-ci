<div class="card">
<div class="settings-card-heading">
    <h2>GenieACS</h2>
    <div class="connection-actions">
        <span id="genieacsConnectionStatus" class="connection-pill is-checking"><span class="connection-dot"></span>Memeriksa...</span>
        <button type="button" id="checkGenieacsConnection" class="secondary connection-refresh" title="Uji koneksi GenieACS" aria-label="Uji koneksi GenieACS">↻</button>
    </div>
</div>

<div class="field">
    <label>URL GenieACS</label>
    <input id="genieacsUrl" placeholder="https://acs.example.com:7557" type="url"/>
</div>

<div class="row">
    <div class="field">
        <label>Username API</label>
        <input autocomplete="off" id="genieacsUsername" type="text"/>
    </div>
    <div class="field">
        <label>Password API</label>
        <div class="password-field" style="display:flex;gap:8px">
            <input id="genieacsPassword" type="password" autocomplete="off"
                   style="flex:1;min-width:0"/>
            <button type="button" id="toggleGenieacsPassword"
                    class="secondary" aria-label="Tampilkan password">👁</button>
        </div>
    </div>
</div>

<button type="button" id="saveGenieacsSettings">Simpan Pengaturan GenieACS</button>
<p class="message" id="genieacsSettingsMsg"></p>
</div>

<div class="card">
 <div class="settings-card-heading"><h2>Virtual Parameters Configuration (Required)</h2></div>
 <p class="muted">Atur nama Virtual Parameters GenieACS yang digunakan untuk mengambil data perangkat pada halaman Device Details dan ONT Devices.</p>
 <div class="row">
  <div class="field"><label>PPPoE Username Parameter <span class="required">*</span></label><input id="vpPppoe" type="text" value="VirtualParameters.pppoeUsername2"></div>
  <div class="field"><label>WAN Bridge Parameter <span class="required">*</span></label><input id="vpWanBridge" type="text" value="VirtualParameters.WANBridge"></div>
  <div class="field"><label>RX Power Parameter <span class="required">*</span></label><input id="vpRxPower" type="text" value="VirtualParameters.RXPower"></div>
  <div class="field"><label>Temperature Parameter <span class="required">*</span></label><input id="vpTemperature" type="text" value="VirtualParameters.gettemp"></div>
  <div class="field"><label>Active Devices Parameter <span class="required">*</span></label><input id="vpActiveDevices" type="text" value="VirtualParameters.activedevices"></div>
  <div class="field"><label>Super Admin Parameter <span class="required">*</span></label><input id="vpSuperAdmin" type="text" value="VirtualParameters.superAdmin"></div>
  <div class="field"><label>Super Password Parameter <span class="required">*</span></label><input id="vpSuperPassword" type="text" value="VirtualParameters.superPassword"></div>
  <div class="field"><label>User Admin Parameter <span class="required">*</span></label><input id="vpUserAdmin" type="text" value="VirtualParameters.userAdmin"></div>
  <div class="field"><label>User Password Parameter <span class="required">*</span></label><input id="vpUserPassword" type="text" value="VirtualParameters.userPassword"></div>
 </div>
 <div class="actions" style="justify-content:flex-end"><button type="button" id="saveVirtualParameters">Simpan Virtual Parameters</button></div>
 <p class="message" id="virtualParametersMsg"></p>
</div>

<div class="card">
 <div class="settings-card-heading"><h2>WAN Connection Parameter Mapping</h2></div>
 <p class="muted">Sesuaikan nama parameter WAN dengan struktur data ONT di GenieACS. Isi nama parameter tanpa prefix InternetGatewayDevice. Jika perangkat memakai nama vendor yang berbeda, masukkan beberapa alternatif dan pisahkan dengan koma. Nilai pertama yang ditemukan akan digunakan.</p>
 <div class="row">
  <div class="field"><label>Connection Name Parameter</label><input id="wanParamName" type="text" placeholder="Name"></div>
  <div class="field"><label>VLAN Parameter</label><input id="wanParamVlan" type="text" placeholder="X_CT-COM_VLANID,X_HW_VLAN,VLANID,VLANIdentifier"></div>
  <div class="field"><label>IP Address Parameter</label><input id="wanParamIpAddress" type="text" placeholder="ExternalIPAddress"></div>
  <div class="field"><label>Username Parameter</label><input id="wanParamUsername" type="text" placeholder="Username"></div>
  <div class="field"><label>Service Parameter</label><input id="wanParamService" type="text" placeholder="X_CT-COM_ServiceList,X_HW_SERVICELIST,X_CT-COM_ServiceName"></div>
  <div class="field"><label>Connection Type Parameter</label><input id="wanParamType" type="text" placeholder="ConnectionType"></div>
  <div class="field"><label>NAT Parameter</label><input id="wanParamNat" type="text" placeholder="NATEnabled"></div>
  <div class="field"><label>Connection Status Parameter</label><input id="wanParamStatus" type="text" placeholder="ConnectionStatus"></div>
  <div class="field"><label>LAN Binding Parameter</label><input id="wanParamLanBindings" type="text" placeholder="X_CT-COM_LANBIND,X_HW_LANBIND,X_CT-COM_LANInterface,X_CT-COM_LANBinding"></div>
  <div class="field"><label>WiFi Binding Parameter</label><input id="wanParamWifiBindings" type="text" placeholder="X_CT-COM_WLANBIND,X_HW_WLANBIND,X_CT-COM_WLANInterface,X_CT-COM_WLANBinding"></div>
 </div>
 <div class="status"><span class="dot ok"></span><div><strong>Catatan</strong><p class="muted" style="margin:6px 0 0">WAN IP menampilkan VLAN, IP Address, Service, Type, dan NAT. WAN PPP menampilkan VLAN, Username, IP Address, Service, Type, NAT, serta LAN/WiFi bindings. Parameter yang tidak tersedia pada GenieACS akan ditampilkan sebagai N/A atau tidak ditampilkan sebagai binding aktif.</p></div></div>
 <div class="actions" style="justify-content:flex-end"><button type="button" id="saveWanParameters">Simpan WAN Parameter Mapping</button></div>
 <p class="message" id="wanParametersMsg"></p>
</div>

<div class="card" id="acsParameterDefinitionsCard">
 <div class="settings-card-heading"><h2>ACS Master Parameter Definitions</h2></div>
 <p class="muted">Kelola daftar field standar yang akan digunakan oleh mapping vendor. Master ini tersimpan di database dan tidak mengubah parameter perangkat GenieACS secara langsung. Tambahkan field baru di sini tanpa mengubah kode PHP.</p>
 <div style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;min-width:760px">
   <thead><tr>
    <th style="text-align:left;padding:10px">Parameter Key</th><th style="text-align:left;padding:10px">Label</th>
    <th style="text-align:left;padding:10px">Grup</th><th style="text-align:left;padding:10px">Tipe</th>
    <th style="text-align:center;padding:10px">Aktif</th><th style="text-align:left;padding:10px">Urutan</th>
    <th style="padding:10px"></th>
   </tr></thead>
   <tbody id="acsParameterDefinitionsBody"></tbody>
  </table>
 </div>
 <div class="actions">
  <button type="button" class="secondary" id="addAcsParameterDefinition">＋ Tambah Field</button>
  <button type="button" id="saveAcsParameterDefinitions">Simpan Master Parameter</button>
 </div>
 <p class="message" id="acsParameterDefinitionsMsg"></p>
 <small>Key hanya menggunakan huruf kecil, angka, dan underscore. Key yang sudah tersimpan akan diperbarui, bukan dihapus, agar konfigurasi yang sudah merujuknya tetap aman.</small>
</div>

<div class="card">
 <div class="settings-card-heading"><h2>Range RX Power Configuration</h2></div>
 <p class="muted">Atur batas kategori kualitas sinyal ONT berdasarkan nilai RX Power dalam dBm.</p>
 <div class="row">
  <div class="field"><label>Excellent Signal (≥ dBm) <span class="required">*</span></label><input id="rxExcellent" type="number" step="0.1" value="-25"></div>
  <div class="field"><label>Fair Signal (≥ dBm) <span class="required">*</span></label><input id="rxFair" type="number" step="0.1" value="-26"></div>
  <div class="field"><label>Poor Signal (&lt; dBm)</label><input id="rxPoor" type="text" value="< -26" readonly></div>
 </div>
 <div class="status"><span class="dot ok"></span><div><strong>Aturan kategori RX Power</strong><p class="muted" style="margin:6px 0 0">Excellent: nilai ≥ batas Excellent · Fair: nilai ≥ batas Fair dan di bawah Excellent · Poor: nilai di bawah batas Fair</p></div></div>
 <div class="actions" style="justify-content:flex-end"><button type="button" id="saveRxPowerRanges">Simpan RX Power Settings</button></div>
 <p class="message" id="rxPowerRangesMsg"></p>
</div>

<style>
 .refresh-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0 16px}
 .refresh-field{min-width:0;margin:13px 0}
 .refresh-input-wrap{display:flex;align-items:center;gap:10px}
 .refresh-input-wrap input{flex:1;min-width:0}
 .refresh-spinner-only{cursor:default;caret-color:transparent;user-select:none;-webkit-user-select:none}
 .refresh-spinner-only:focus{outline:2px solid var(--accent);outline-offset:1px}
 .refresh-spinner-only::-webkit-inner-spin-button,.refresh-spinner-only::-webkit-outer-spin-button{-webkit-appearance:inner-spin-button;opacity:1}
 .refresh-unit{color:var(--muted);min-width:24px;font-size:13px}
 .refresh-default{display:block;margin-top:5px;color:var(--muted);font-size:12px}
 .refresh-help{display:flex;gap:12px;align-items:flex-start;padding:14px 16px;margin-top:14px;border:1px solid var(--border);border-radius:10px;background:var(--surface2)}
 .refresh-help .refresh-info-icon{font-size:17px;line-height:1.4}
 .refresh-help strong{display:block;margin-bottom:7px}
 .refresh-help ul{margin:0;padding-left:19px;line-height:1.85}
 .refresh-help .refresh-note{margin:8px 0 0;font-size:12px}
 @media(max-width:760px){.refresh-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
 @media(max-width:520px){.refresh-grid{grid-template-columns:minmax(0,1fr)}}
 </style>
 <div class="card">
 <div class="settings-card-heading"><h2>Auto Refresh Intervals Configuration</h2></div>
 <p class="muted">Configure how often the application refreshes data automatically. Lower values provide more real-time updates but may increase server load.</p>
 <div class="refresh-grid">
  <div class="refresh-field">
   <label for="refreshDeviceData">Device Data Refresh <span class="required">*</span></label>
   <div class="refresh-input-wrap"><input id="refreshDeviceData" class="refresh-spinner-only" type="number" min="0.5" max="1440" step="0.1" inputmode="none" autocomplete="off" spellcheck="false" aria-label="Gunakan tombol panah untuk mengubah nilai" title="Gunakan tombol panah naik/turun untuk mengubah nilai" required><span class="refresh-unit">min</span></div>
   <small class="refresh-default">🔄 Default: 5 minutes</small>
  </div>
  <div class="refresh-field">
   <label for="refreshMappingData">Mapping Data Refresh <span class="required">*</span></label>
   <div class="refresh-input-wrap"><input id="refreshMappingData" class="refresh-spinner-only" type="number" min="0.5" max="1440" step="0.1" inputmode="none" autocomplete="off" spellcheck="false" aria-label="Gunakan tombol panah untuk mengubah nilai" title="Gunakan tombol panah naik/turun untuk mengubah nilai" required><span class="refresh-unit">min</span></div>
   <small class="refresh-default">🔄 Default: 5 minutes</small>
  </div>
  <div class="refresh-field">
   <label for="refreshDashboardData">Dashboard Data Refresh <span class="required">*</span></label>
   <div class="refresh-input-wrap"><input id="refreshDashboardData" class="refresh-spinner-only" type="number" min="0.5" max="1440" step="0.1" inputmode="none" autocomplete="off" spellcheck="false" aria-label="Gunakan tombol panah untuk mengubah nilai" title="Gunakan tombol panah naik/turun untuk mengubah nilai" required><span class="refresh-unit">min</span></div>
   <small class="refresh-default">🔄 Default: 5 minutes</small>
  </div>
  <div class="refresh-field">
   <label for="refreshDeviceStatus">Device Status Refresh <span class="required">*</span></label>
   <div class="refresh-input-wrap"><input id="refreshDeviceStatus" class="refresh-spinner-only" type="number" min="0.5" max="1440" step="0.1" inputmode="none" autocomplete="off" spellcheck="false" aria-label="Gunakan tombol panah untuk mengubah nilai" title="Gunakan tombol panah naik/turun untuk mengubah nilai" required><span class="refresh-unit">min</span></div>
   <small class="refresh-default">⚡ Default: 0.5 min (30 seconds)</small>
  </div>
  <div class="refresh-field">
   <label for="deviceOnlineThreshold">Device Online Threshold <span class="required">*</span></label>
   <div class="refresh-input-wrap"><input id="deviceOnlineThreshold" class="refresh-spinner-only" type="number" min="1" max="10080" step="1" inputmode="none" autocomplete="off" spellcheck="false" aria-label="Gunakan tombol panah untuk mengubah nilai" title="Gunakan tombol panah naik/turun untuk mengubah nilai" required><span class="refresh-unit">min</span></div>
   <small class="refresh-default">⏱ Default: 10 minutes</small>
  </div>
 </div>
 <div class="refresh-help">
  <span class="refresh-info-icon">ℹ️</span>
  <div>
   <strong>How Auto Refresh Works:</strong>
   <ul>
    <li><b>Device Data:</b> Auto-refresh device list every 0.5 minutes</li>
    <li><b>Mapping Data:</b> Auto-refresh mapping table every 5.5 minutes</li>
    <li><b>Dashboard Data:</b> Auto-refresh statistics every 5.5 minutes</li>
    <li><b>Device Status:</b> Real-time status check every 30 seconds</li>
    <li><b>Online Threshold:</b> Devices are marked offline after 10 minutes of inactivity</li>
   </ul>
   <p class="refresh-note">💡 Lower intervals = more real-time updates but higher server load. Recommended: Keep status check ≤ 1 minute for real-time monitoring.</p>
  </div>
 </div>
 <div class="actions" style="justify-content:flex-end"><button type="button" id="saveOntRefreshIntervals">✓ Simpan Refresh Intervals</button></div>
 <p class="message" id="ontRefreshIntervalsMsg" role="status" aria-live="polite"></p>
</div>
