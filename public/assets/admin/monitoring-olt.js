(() => {
    'use strict';

    const $ = id => document.getElementById(id);

    const elements = {
        refresh: $('refreshHiosoOnus'),
        dot: $('hiosoConnectionDot'),
        connection: $('hiosoConnectionStatus'),
        updated: $('hiosoLastUpdated'),
        total: $('hiosoTotal'),
        online: $('hiosoOnline'),
        offline: $('hiosoOffline'),
        pon: $('hiosoPonFilter'),
        status: $('hiosoStatusFilter'),
        search: $('hiosoSearch'),
        message: $('hiosoOnuMessage'),
        count: $('hiosoOnuCount'),
        table: $('hiosoOnuTable')
    };

    let onuData = [];
    let loading = false;

    function setCell(row, value) {
        const cell = document.createElement('td');
        cell.textContent = value === null || value === undefined || value === ''
            ? '-'
            : String(value);
        row.appendChild(cell);
    }

    function formatPower(value) {
        if (value === null || value === undefined || value === '') {
            return '-';
        }

        const number = Number(value);
        return Number.isFinite(number) ? number.toFixed(2) + ' dBm' : '-';
    }

    function renderTable() {
        const pon = elements.pon.value;
        const status = elements.status.value;
        const search = elements.search.value.trim().toLowerCase();

        const filtered = onuData.filter(onu => {
            if (pon !== 'all' && onu.pon !== pon) return false;
            if (status !== 'all' && onu.status !== status) return false;

            const searchable = [
                onu.onuId,
                onu.name,
                onu.macAddress,
                onu.pon
            ].join(' ').toLowerCase();

            return !search || searchable.includes(search);
        });

        elements.table.replaceChildren();

        if (!filtered.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 9;
            cell.className = 'otp-empty';
            cell.textContent = onuData.length
                ? 'Tidak ada ONU yang cocok dengan filter.'
                : 'Belum ada data ONU.';
            row.appendChild(cell);
            elements.table.appendChild(row);
        } else {
            filtered.forEach(onu => {
                const row = document.createElement('tr');

                setCell(row, onu.onuId);
                setCell(row, onu.name);
                setCell(row, onu.macAddress);
                setCell(row, onu.pon);

                const statusCell = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'otp-status ' +
                    (onu.status === 'up' ? 'ok' :
                    onu.status === 'down' ? 'fail' : '');
                badge.textContent = onu.status === 'up'
                    ? 'Online'
                    : onu.status === 'down'
                        ? 'Offline'
                        : 'Tidak diketahui';
                statusCell.appendChild(badge);
                row.appendChild(statusCell);

                setCell(row, onu.version);
                setCell(row, onu.temperature === null
                    ? '-'
                    : Number(onu.temperature).toFixed(2));
                setCell(row, formatPower(onu.txPower));
                setCell(row, formatPower(onu.rxPower));

                elements.table.appendChild(row);
            });
        }

        elements.count.textContent =
            filtered.length + ' dari ' + onuData.length + ' perangkat ONU';
    }

    async function loadOnus() {
        if (loading) return;

        loading = true;
        elements.refresh.disabled = true;
        elements.message.textContent = 'Mengambil data ONU dari HIOSO...';

        try {
            const response = await fetch('/api/admin/hioso/onus', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json'
                },
                cache: 'no-store'
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Gagal mengambil data ONU.');
            }

            onuData = Array.isArray(result.onus) ? result.onus : [];

            const summary = result.summary || {};

            elements.total.textContent = summary.total ?? onuData.length;
            elements.online.textContent = summary.online ?? 0;
            elements.offline.textContent = summary.offline ?? 0;

            elements.dot.className = 'dot ok';
            elements.connection.textContent = 'Terhubung ke HIOSO OLT';
            elements.updated.textContent =
                'Diperbarui: ' + new Date().toLocaleString('id-ID');

            elements.message.textContent = 'Data ONU berhasil diperbarui.';
            renderTable();
        } catch (error) {
            elements.dot.className = 'dot bad';
            elements.connection.textContent = 'Koneksi HIOSO gagal';
            elements.message.textContent = error.message;

            if (!onuData.length) {
                elements.table.replaceChildren();
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 9;
                cell.className = 'otp-empty';
                cell.textContent = 'Data ONU tidak dapat dimuat.';
                row.appendChild(cell);
                elements.table.appendChild(row);
            }
        } finally {
            loading = false;
            elements.refresh.disabled = false;
        }
    }

    elements.refresh.addEventListener('click', loadOnus);
    elements.pon.addEventListener('change', renderTable);
    elements.status.addEventListener('change', renderTable);
    elements.search.addEventListener('input', renderTable);

    loadOnus();
})();
