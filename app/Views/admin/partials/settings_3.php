<div class="card">
<h2>WhatsApp GOWA</h2>

<div class="row">
    <div class="field">
        <label>URL GOWA</label>
        <input id="gowaBaseUrl" placeholder="https://wa.example.com" type="url"/>
    </div>
    <div class="field">
        <label>Device aktif untuk Portal</label>
        <div class="wa-status-value" id="gowaDeviceId">-</div>
        <small>Device dipilih melalui menu WhatsApp.</small>
    </div>
</div>

<div class="row">
    <div class="field">
        <label>Username GOWA</label>
        <input autocomplete="off" id="gowaUsername" type="text"/>
    </div>
    <div class="field">
        <label>Password GOWA</label>
        <div class="password-field" style="display:flex;gap:8px">
            <input id="gowaPassword" type="password" autocomplete="off"
                   style="flex:1;min-width:0"/>
            <button type="button" id="toggleGowaPassword"
                    class="secondary" aria-label="Tampilkan password">👁</button>
        </div>
    </div>
</div>

<button type="button" id="saveGowaSettings">Simpan Pengaturan WhatsApp</button>
<p class="message" id="gowaSettingsMsg"></p>
</div>
