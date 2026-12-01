<div class="card">
    <div class="settings-card-heading">
        <h2>HIOSO OLT</h2>
        <span id="hiosoConnectionStatus" class="connection-pill is-checking"><span class="connection-dot"></span>Memeriksa...</span>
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

    <div class="row" style="gap:8px;flex-wrap:wrap">
        <button type="button" id="saveHiosoSettings">
            Simpan Pengaturan HIOSO
        </button>

        <button type="button" id="testHiosoConnection" class="secondary">
            Uji Koneksi
        </button>
    </div>

    <p class="message" id="hiosoSettingsMsg"></p>
    <p class="message" id="hiosoConnectionMsg"></p>
</div>
