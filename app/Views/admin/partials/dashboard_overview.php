<section class="dashboard-overview">
    <div class="dashboard-section-heading">
        <div>
            <h2>Ringkasan Sistem</h2>
            <p class="muted">Kondisi layanan dan penggunaan sumber daya server.</p>
        </div>
        <button type="button" class="secondary" id="dashboardOverviewRefresh">
            ↻ Perbarui
        </button>
    </div>

    <div class="dashboard-service-grid">
        <article class="dashboard-info-card">
            <div class="dashboard-info-icon"><span>▤</span></div>
            <div class="muted">Database</div>
            <strong id="overviewDatabase">Memeriksa...</strong>
            <small id="overviewDatabaseDetail">Menunggu pemeriksaan</small>
        </article>

        <article class="dashboard-info-card">
            <div class="dashboard-info-icon"><span>⌘</span></div>
            <div class="muted">GenieACS API</div>
            <strong id="overviewGenieacs">Memeriksa...</strong>
            <small id="overviewGenieacsDetail">Menunggu pemeriksaan</small>
        </article>

        <article class="dashboard-info-card">
            <div class="dashboard-info-icon"><span>◉</span></div>
            <div class="muted">WhatsApp GOWA</div>
            <strong id="overviewGowa">Memeriksa...</strong>
            <small id="overviewGowaDetail">Menunggu pemeriksaan</small>
        </article>
    </div>

    <div class="dashboard-section-heading dashboard-monitor-heading">
        <div>
            <h2>Monitoring Server</h2>
            <p class="muted">Penggunaan sumber daya berdasarkan data PHP aktual.</p>
        </div>
    </div>

    <div class="dashboard-resource-grid">
        <article class="dashboard-info-card">
            <div class="muted">Penyimpanan Disk</div>
            <strong id="overviewDisk">Memuat...</strong>
            <div class="dashboard-progress">
                <span id="overviewDiskBar"></span>
            </div>
            <small id="overviewDiskDetail">Mengambil data penyimpanan</small>
        </article>

        <article class="dashboard-info-card">
            <div class="muted">Memori PHP</div>
            <strong id="overviewMemory">Memuat...</strong>
            <div class="dashboard-progress">
                <span id="overviewMemoryBar"></span>
            </div>
            <small id="overviewMemoryDetail">Mengambil data memori</small>
        </article>
    </div>

    <p class="message" id="dashboardOverviewMessage" aria-live="polite">
        Mengambil informasi sistem...
    </p>
</section>
