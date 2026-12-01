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
