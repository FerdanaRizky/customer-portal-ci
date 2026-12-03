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

<div class="card">
 <div class="settings-card-heading"><h2>Auto Refresh Intervals Configuration</h2></div>
 <p class="muted">Atur interval pembaruan data ONT. Nilai lebih rendah membuat data lebih sering diperbarui dan dapat meningkatkan beban server serta GenieACS.</p>
 <div class="row">
  <div class="field"><label>Device Data Refresh (minutes) <span class="required">*</span></label><input id="refreshDeviceData" type="number" min="0.1" max="1440" step="0.1" value="5.5"></div>
  <div class="field"><label>Mapping Data Refresh (minutes) <span class="required">*</span></label><input id="refreshMappingData" type="number" min="0.1" max="1440" step="0.1" value="5.5"></div>
  <div class="field"><label>Dashboard Data Refresh (minutes) <span class="required">*</span></label><input id="refreshDashboardData" type="number" min="0.1" max="1440" step="0.1" value="5.5"></div>
  <div class="field"><label>Device Status Refresh (minutes) <span class="required">*</span></label><input id="refreshDeviceStatus" type="number" min="0.1" max="1440" step="0.1" value="0.5"></div>
  <div class="field"><label>Device Online Threshold (minutes) <span class="required">*</span></label><input id="deviceOnlineThreshold" type="number" min="1" max="10080" step="1" value="10"></div>
 </div>
 <div class="status"><span class="dot ok"></span><div><strong>Catatan</strong><p class="muted" style="margin:6px 0 0">Device Online Threshold menentukan batas waktu Last Inform untuk menentukan status online atau offline.</p></div></div>
 <div class="actions" style="justify-content:flex-end"><button type="button" id="saveOntRefreshIntervals">Simpan Refresh Intervals</button></div>
 <p class="message" id="ontRefreshIntervalsMsg"></p>
</div>
