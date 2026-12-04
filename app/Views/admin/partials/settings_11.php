<div class="card" id="telegramBotSettings">
 <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
  <h2 style="margin:0">Telegram Bot</h2>
  <span style="display:inline-flex;align-items:center;gap:7px;padding:5px 11px;border-radius:999px;background:var(--surface2);color:var(--muted);font-size:12px;font-weight:650">
   <span style="width:9px;height:9px;border-radius:50%;background:#94a3b8"></span>
   Belum dikonfigurasi
  </span>
 </div>
 <hr style="border:0;border-top:1px solid var(--border);margin:18px -18px">
 <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px">
  <div>
   <strong>Enable Telegram Bot</strong>
   <p class="muted" style="margin:4px 0 0">Aktifkan bot Telegram untuk menerima notifikasi aplikasi.</p>
  </div>
  <label class="check" style="margin:0;white-space:nowrap">
   <input id="telegramBotEnabled" type="checkbox" disabled/>
   <span class="muted">Nonaktif</span>
  </label>
 </div>
 <div class="field">
  <label for="telegramBotToken">Bot Token</label>
  <input id="telegramBotToken" type="password" placeholder="Masukkan token dari @BotFather" autocomplete="off" disabled/>
  <small class="muted">Dapatkan token bot melalui @BotFather di Telegram.</small>
 </div>
 <div class="field" style="margin-top:20px">
  <label for="telegramAuthorizedChatIds">Authorized Chat IDs</label>
  <input id="telegramAuthorizedChatIds" type="text" placeholder="Contoh: 8544036870,8255081663" autocomplete="off" disabled/>
  <small class="muted">Pisahkan beberapa Chat ID dengan koma. Dapatkan Chat ID melalui @userinfobot.</small>
 </div>
 <div class="actions" style="justify-content:flex-end;gap:10px;margin-top:22px;flex-wrap:wrap">
  <button type="button" class="secondary" disabled title="Akan diaktifkan pada tahap integrasi">◎ Test Token</button>
  <button type="button" disabled title="Akan diaktifkan pada tahap integrasi">✓ Save Bot Settings</button>
 </div>
 <p class="muted" style="margin:14px 0 0;font-size:12px">Struktur tampilan sudah disiapkan. Penyimpanan token, pengujian koneksi, status bot, dan pengiriman notifikasi akan diintegrasikan pada tahap berikutnya.</p>
</div>
