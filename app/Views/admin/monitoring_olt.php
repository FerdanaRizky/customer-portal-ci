<?= $this->include('admin/partials/head') ?>

<div class="admin-shell">
    <?= $this->include('admin/partials/sidebar') ?>

    <div class="admin-content">
        <?= $this->include('admin/partials/header') ?>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <div>
                    <h2 style="margin-bottom:5px">Monitoring HIOSO OLT</h2>
                    <p class="message" style="margin:0">
                        Monitoring perangkat ONU secara real-time (read-only).
                    </p>
                </div>

                <button type="button" id="refreshHiosoOnus">
                    ↻ Refresh Data
                </button>
            </div>

            <div class="status" style="margin-top:18px">
                <span class="dot" id="hiosoConnectionDot"></span>
                <span id="hiosoConnectionStatus">Belum melakukan pemeriksaan.</span>
                <span style="margin-left:auto" id="hiosoLastUpdated">-</span>
            </div>

            <div class="monitor-grid hioso-summary-grid">
                <div class="monitor-box">
                    <div class="muted">Total ONU</div>
                    <div class="monitor-value" id="hiosoTotal">-</div>
                </div>

                <div class="monitor-box">
                    <div class="muted">ONU Online</div>
                    <div class="monitor-value" style="color:var(--success)" id="hiosoOnline">-</div>
                </div>

                <div class="monitor-box">
                    <div class="muted">ONU Offline</div>
                    <div class="monitor-value" style="color:var(--danger)" id="hiosoOffline">-</div>
                </div>
            </div>

            <div class="monitor-filters" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
                <div>
                    <label for="hiosoPonFilter">Port PON</label>
                    <select id="hiosoPonFilter">
                        <option value="all">Semua PON</option>
                        <option value="0/1/1">PON 0/1/1</option>
                        <option value="0/1/2">PON 0/1/2</option>
                    </select>
                </div>

                <div>
                    <label for="hiosoStatusFilter">Status ONU</label>
                    <select id="hiosoStatusFilter">
                        <option value="all">Semua Status</option>
                        <option value="up">Online</option>
                        <option value="down">Offline</option>
                        <option value="unknown">Tidak diketahui</option>
                    </select>
                </div>

                <div>
                    <label for="hiosoSearch">Cari ONU</label>
                    <input type="text" id="hiosoSearch" placeholder="ID, nama, atau MAC">
                </div>
            </div>

            <p class="message" id="hiosoOnuMessage" aria-live="polite">
                Mengambil data ONU...
            </p>

            <div class="otp-table-wrap">
                <table class="otp-table" style="min-width:1050px">
                    <thead>
                        <tr>
                            <th>ONU ID</th>
                            <th>Nama</th>
                            <th>MAC Address</th>
                            <th>PON</th>
                            <th>Status</th>
                            <th>Versi</th>
                            <th>Suhu (°C)</th>
                            <th>TX Power</th>
                            <th>RX Power</th>
                        </tr>
                    </thead>
                    <tbody id="hiosoOnuTable">
                        <tr>
                            <td colspan="9" class="otp-empty">Memuat data ONU...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="message" id="hiosoOnuCount">0 perangkat ONU</p>
        </div>
    </div>
</div>

<?= $this->include('admin/partials/footer') ?>

<script src="<?= base_url('assets/admin/monitoring-olt.js') ?>"></script>
