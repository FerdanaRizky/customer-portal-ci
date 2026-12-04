<div class="card" id="telegramBotSettings">
 <div class="settings-card-heading" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
  <h2 style="margin:0">Telegram Bot</h2>
  <span id="telegramBotStatusPill" class="connection-pill is-checking"><span class="connection-dot"></span><span id="telegramBotStatusText">Memeriksa konfigurasi...</span></span>
 </div>
 <div style="border-top:1px solid var(--border);margin:18px -18px;padding-top:18px"></div>
 <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px">
  <div>
   <strong>Enable Telegram Bot</strong>
   <p class="muted" style="margin:4px 0 0">Aktifkan bot interaktif untuk mencari ONT, melihat detail perangkat, dan menjalankan tindakan GenieACS dari Telegram.</p>
  </div>
  <label class="check" style="margin:0;white-space:nowrap">
   <input id="telegramBotEnabled" type="checkbox"/>
   <span>Aktif</span>
  </label>
 </div>
 <div class="field">
  <label for="telegramBotToken">Bot Token</label>
  <div class="password-field" style="display:flex;gap:8px">
   <input id="telegramBotToken" type="password" placeholder="Masukkan token dari @BotFather" autocomplete="new-password" style="flex:1;min-width:0"/>
   <button type="button" class="secondary" id="toggleTelegramBotToken" title="Tampilkan/sembunyikan token" aria-label="Tampilkan token">◉</button>
  </div>
  <small class="muted" id="telegramBotTokenHelp">Token disimpan terenkripsi. Kosongkan bila ingin mempertahankan token yang sudah tersimpan.</small>
  <label class="check" style="margin-top:8px"><input id="clearTelegramBotToken" type="checkbox"/> Hapus token yang tersimpan</label>
 </div>
 <div class="field" style="margin-top:20px">
  <label for="telegramAuthorizedChatIds">Authorized Chat IDs</label>
  <input id="telegramAuthorizedChatIds" type="text" placeholder="Contoh: 8544036870, -1001234567890" autocomplete="off"/>
  <small class="muted">Pisahkan beberapa Chat ID dengan koma. Mendukung ID pengguna, grup, dan supergroup.</small>
 </div>
 <div class="actions" style="justify-content:flex-end;gap:10px;margin-top:22px;flex-wrap:wrap">
  <button type="button" class="secondary" id="testTelegramBotToken">◎ Test Token</button>
  <button type="button" id="saveTelegramBotSettings">✓ Save Bot Settings</button>
 </div>
 <p class="message" id="telegramBotSettingsMsg" role="status" aria-live="polite"></p>
 <div class="status" style="margin-top:14px">
  <span class="dot ok"></span>
  <div><strong>Alur interaksi</strong><p class="muted" style="margin:5px 0 0">Bot menerima perintah melalui webhook HTTPS. Chat ID yang diizinkan dapat membuka menu ONT, mencari PPPoE atau Serial Number, melihat detail, Summon, mengelola tag, dan meminta Reboot dengan konfirmasi.</p></div>
 </div>
</div>
