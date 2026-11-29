<div class="card" id="waPairingCard" hidden>
    <h2>Tambah Device WhatsApp Baru</h2>
    <p class="muted">
        Buat sesi WhatsApp khusus Customer Portal. Device baru akan memiliki
        ID dengan awalan <strong>portal-</strong> dan tidak mengubah device billing.
    </p>
    <div class="actions">
        <button id="createWaDevice" type="button">
            Buat Device &amp; Tampilkan QR
        </button>
    </div>
</div>

<div class="wa-modal" id="newWaPairModal" hidden>
    <div class="wa-modal-backdrop" data-wa-modal-close></div>

    <section class="wa-modal-dialog" role="dialog"
             aria-modal="true" aria-labelledby="waModalTitle">

        <header class="wa-modal-header">
            <div>
                <h2 id="waModalTitle">Hubungkan WhatsApp</h2>
                <p class="muted">Pindai QR Code menggunakan WhatsApp di ponsel Anda.</p>
            </div>
            <button class="wa-modal-close" id="closeNewWaModal"
                    type="button" aria-label="Tutup popup">×</button>
        </header>

        <div class="wa-modal-body">
            <div class="message wa-pair-message" id="newWaDeviceMsg" aria-live="polite">
                Belum ada proses pairing.
            </div>

            <div hidden id="newWaQrPanel" class="wa-pair-panel">
                <strong id="newWaDeviceId"></strong>
                <p class="muted">
                    WhatsApp → Perangkat tertaut → Tautkan perangkat.
                </p>

                <img alt="QR WhatsApp untuk device baru"
                     id="newWaQrImage" class="wa-modal-qr"/>

                <p class="muted" id="newWaQrCountdown"></p>

                <button class="secondary" id="refreshNewWaQr" type="button">
                    Muat Ulang QR
                </button>

                <p class="wa-modal-link">
                    <button id="showPhonePairing" type="button">
                        Login dengan nomor telepon ›
                    </button>
                </p>
            </div>

            <div hidden id="waPairPhoneField" class="wa-pair-panel">
                <label for="waPairPhone">Nomor WhatsApp</label>
                <input autocomplete="tel" id="waPairPhone"
                       inputmode="tel" placeholder="Contoh: 6281234567890"
                       type="tel"/>
                <small>
                    Masukkan nomor WhatsApp aktif. Nomor 08 akan otomatis diubah menjadi 62.
                </small>
                <div class="actions">
                    <button id="requestWaPairCode" type="button">
                        Lanjutkan dengan nomor
                    </button>
                </div>
            </div>

            <div hidden id="waPairCodePanel" class="wa-pair-panel">
                <strong id="waPairCodeDevice"></strong>
                <p class="muted">
                    Masukkan kode berikut di WhatsApp pada ponsel yang menggunakan nomor tersebut.
                </p>
                <div id="waPairCodeValue" class="wa-pair-code"></div>
                <p class="muted">
                    WhatsApp → Perangkat tertaut → Tautkan perangkat →
                    Tautkan dengan nomor telepon.
                </p>
                <button class="secondary" id="copyWaPairCode" type="button">
                    Salin Kode
                </button>
                <p class="wa-modal-link">
                    <button id="backToWaQr" type="button">
                        Kembali ke QR Code
                    </button>
                </p>
            </div>
        </div>

        <footer class="wa-modal-footer">
            <span class="muted">Menutup popup akan membatalkan pairing dan menghapus sesi sementara yang belum terhubung.</span>
            <button class="secondary" type="button" data-wa-modal-close>
                Tutup
            </button>
        </footer>
    </section>
</div>
