<div class="card" id="hiosoSettingsCard">
    <div class="settings-card-heading">
        <div><h2>Manajemen HIOSO OLT</h2><p class="muted">Kelola alamat server dan kredensial koneksi HIOSO untuk integrasi perangkat OLT.</p></div>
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
            placeholder="http://domainolt.com"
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

