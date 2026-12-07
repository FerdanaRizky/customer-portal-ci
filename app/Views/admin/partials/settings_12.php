<?php if (($adminRole ?? '') === 'superadmin'): ?>
<div class="card" id="applicationUpdateCard">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap">
        <div>
            <h2>Update Aplikasi</h2>
            <p class="muted" style="margin:0">Periksa dan pasang pembaruan Customer Portal langsung dari GitHub tanpa menjalankan perintah SSH.</p>
        </div>
        <button type="button" id="applicationUpdateButton">Periksa &amp; Update</button>
    </div>
    <p class="message" id="applicationUpdateMessage" role="status" aria-live="polite">Update hanya dapat dijalankan oleh Superadmin. Pastikan koneksi server ke GitHub dan database tersedia.</p>
    <pre id="applicationUpdateLog" hidden style="max-height:260px;overflow:auto;padding:12px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;margin-top:12px"></pre>
</div>

<?php endif; ?>
