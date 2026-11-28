<div class="card">
<h2>Identitas Aplikasi</h2>
<div class="row">
<div class="field"><label>Nama aplikasi</label><input id="appName" type="text"/></div>
<div class="field"><label>URL aplikasi</label><input id="appUrl" type="url"/></div>
</div>
<div class="field"><label>Logo aplikasi</label>
<div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
<img alt="Logo" class="logo-preview" hidden="" id="logoPreview"/>
<div class="logo-empty" id="logoEmpty">Belum ada logo</div>
<div>
<input accept="image/png,image/jpeg,image/gif,image/webp" id="logoFile" type="file"/>
<small>PNG, JPG, GIF, WebP. Maksimal 2 MB.</small>
<div class="actions">
<button id="uploadLogo" type="button">Unggah Logo</button>
<button class="danger" id="deleteLogo" type="button">Hapus Logo</button>
</div>
</div>
</div>
<p class="message" id="logoMsg"></p>
</div>
</div>
