<?php
/**
 * Device detail page.
 *
 * Data contract (provided by the future Devices controller):
 * $device = [
 *   'serial_number' => '', 'product_class' => '', 'parameter_prefix' => '',
 *   'tags' => [], 'active_devices' => [], 'active_device_count' => 0,
 *   'temperature' => null, 'rx_power' => null, 'last_inform' => '',
 *   'wan' => [], 'ssid' => [], 'system' => [],
 * ];
 *
 * This is a view only. Routing, GenieACS requests and action buttons will be
 * connected in the next development stage.
 */
$device = is_array($device ?? null) ? $device : [];
$tags = is_array($device['tags'] ?? null) ? $device['tags'] : [];
$activeDevices = is_array($device['active_devices'] ?? null) ? $device['active_devices'] : [];
$wanItems = is_array($device['wan'] ?? null) ? $device['wan'] : [];
$ssidItems = is_array($device['ssid'] ?? null) ? $device['ssid'] : [];
$systemItems = is_array($device['system'] ?? null) ? $device['system'] : [];
$mappedParameters = is_array($device['mapped_parameters'] ?? null) ? $device['mapped_parameters'] : [];
$vendorProfile = is_array($device['vendor_profile'] ?? null) ? $device['vendor_profile'] : null;

$showValue = static function ($value, string $fallback = '—'): string {
    if ($value === null || $value === '') return $fallback;
    if (is_bool($value)) return $value ? 'Yes' : 'No';
    if (is_scalar($value)) return (string) $value;
    return $fallback;
};
$rxPower = $device['rx_power'] ?? null;
$rxNumber = is_numeric($rxPower) ? (float) $rxPower : null;
$rxExcellent = is_numeric($device['rx_excellent'] ?? null) ? (float) $device['rx_excellent'] : -25;
$rxFair = is_numeric($device['rx_fair'] ?? null) ? (float) $device['rx_fair'] : -26;
$signalLabel = $rxNumber === null ? 'Unknown' : ($rxNumber >= $rxExcellent ? 'Excellent' : ($rxNumber >= $rxFair ? 'Fair' : 'Poor'));
$signalClass = $signalLabel === 'Excellent' ? 'good' : ($signalLabel === 'Fair' ? 'fair' : ($signalLabel === 'Poor' ? 'poor' : 'neutral'));
$activeCount = isset($device['active_device_count']) && is_numeric($device['active_device_count'])
    ? (int) $device['active_device_count'] : count($activeDevices);
?>
<script>
(function(){
 try {
  const saved=localStorage.getItem('admin-theme');
  document.documentElement.dataset.theme=saved==='light'?'light':'dark';
 } catch(e) { document.documentElement.dataset.theme='dark'; }
})();
</script>
<style>
 .dd-password-wrap{display:flex;align-items:center;gap:9px;min-height:34px}
 .dd-password-toggle{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;flex:0 0 30px;padding:5px;border:1px solid var(--border);border-radius:7px;background:var(--surface);color:var(--muted);cursor:pointer}
 .dd-password-toggle:hover{color:var(--text);background:var(--bg)}
 .dd-password-toggle svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
 .dd-password-toggle:focus-visible{outline:2px solid var(--primary,#4778ff);outline-offset:2px}
 .dd-password-input-wrap{position:relative;display:flex;align-items:center}
 .dd-password-input-wrap input{width:100%;padding-right:44px!important}
 .dd-password-input-wrap .dd-password-toggle{position:absolute;right:7px;top:50%;transform:translateY(-50%);z-index:1}
.device-detail-page{
 --dd-bg:var(--bg,#0b1220);
 --dd-card:var(--surface,#111c2e);
 --dd-card-alt:var(--surface2,#192840);
 --dd-text:var(--text,#e8eef8);
 --dd-muted:var(--muted,#91a1b9);
 --dd-line:var(--border,#263750);
 --dd-blue:#3b82f6;--dd-purple:#9333ea;--dd-green:#16a34a;--dd-orange:#ea580c;
 color:var(--dd-text);background:var(--dd-bg);min-height:100vh;padding:22px;
 box-sizing:border-box;font:14px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif
}
.device-detail-page *{box-sizing:border-box}.dd-container{max-width:1500px;margin:0 auto}.dd-titlebar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.dd-titlebar h1{font-size:21px;margin:0;font-weight:750}.dd-card{background:var(--dd-card);border:1px solid var(--dd-line);border-radius:12px;margin-bottom:14px;overflow:hidden;box-shadow:var(--shadow,0 8px 30px rgba(0,0,0,.16))}.dd-card-head{min-height:48px;padding:13px 16px;border-bottom:1px solid var(--dd-line);display:flex;align-items:center;justify-content:space-between;gap:12px}.dd-card-head h2{font-size:14px;margin:0;font-weight:700}.dd-card-body{padding:16px}.dd-btn{border:0;border-radius:7px;padding:8px 12px;background:#7c20dc;color:#fff;font-size:12px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:6px;opacity:.92;cursor:pointer;transition:transform .16s ease,filter .16s ease,box-shadow .16s ease,opacity .16s ease}.dd-btn:not(:disabled):not([aria-disabled=true]):hover{filter:brightness(1.13);transform:translateY(-1px);box-shadow:0 5px 16px rgba(124,58,237,.22)}.dd-btn:not(:disabled):not([aria-disabled=true]):active{transform:scale(.96)}.dd-btn:disabled,.dd-btn.is-loading{opacity:.72;cursor:wait}.dd-btn.is-loading{pointer-events:none}.dd-btn.is-loading::before{content:"";width:13px;height:13px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:dd-spin .7s linear infinite;flex:none}@keyframes dd-spin{to{transform:rotate(360deg)}}@keyframes dd-feedback{0%{box-shadow:0 0 0 0 rgba(147,51,234,.45)}100%{box-shadow:0 0 0 8px rgba(147,51,234,0)}}.dd-btn.is-feedback{animation:dd-feedback .45s ease-out}.dd-ssid-save-one{transition:transform .16s ease,filter .16s ease,box-shadow .16s ease}.dd-ssid-save-one:hover:not(:disabled){filter:brightness(1.12);transform:translateY(-1px)}.dd-ssid-save-one:active:not(:disabled){transform:scale(.94)}.dd-ssid-save-one:disabled{opacity:.7;cursor:wait}.dd-ssid-save-one.is-loading{font-size:0}.dd-ssid-save-one.is-loading::after{content:"";display:block;width:16px;height:16px;margin:auto;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:dd-spin .7s linear infinite}.dd-ssid-toggle-row.is-loading{opacity:.65;pointer-events:none}.dd-grid{display:grid;gap:12px}.dd-info-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.dd-info,.dd-stat,.dd-tag,.dd-active-device,.dd-data-item{border:1px solid var(--dd-line);border-radius:9px;background:var(--dd-card);min-width:0}.dd-info{padding:12px;display:flex;align-items:center;gap:11px;border-top:3px solid var(--dd-blue)}.dd-info:nth-child(2){border-top-color:var(--dd-purple)}.dd-info:nth-child(3){border-top-color:var(--dd-green)}.dd-info-icon{width:34px;height:34px;flex:0 0 34px;border-radius:9px;background:var(--dd-card-alt);color:var(--dd-blue);display:grid;place-items:center;font-size:17px}.dd-info small,.dd-stat small{display:block;color:var(--dd-muted);font-size:10px;text-transform:uppercase;letter-spacing:.035em}.dd-info strong{display:block;font-size:13px;overflow-wrap:anywhere}.dd-tags{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,260px));justify-content:center;gap:10px}.dd-tag{padding:12px;max-width:260px;border-top:3px solid var(--dd-blue)}.dd-tag small{color:var(--dd-muted);font-size:10px}.dd-tag strong{display:block;font-size:12px;overflow-wrap:anywhere}.dd-tag-remove{display:inline-block;margin-top:6px;padding:0;border:0;background:transparent;color:#dc2626;font-size:10px;cursor:pointer}.dd-tags{justify-content:center}.dd-tag{position:relative;padding-bottom:42px}.dd-tag-actions{position:absolute;left:12px;right:12px;bottom:10px;display:flex;align-items:center;gap:14px}.dd-tag-action{display:inline-flex;align-items:center;justify-content:center;gap:5px;border:0;background:transparent;padding:3px 0;font-size:11px;font-weight:600;cursor:pointer;transition:opacity .15s ease,transform .15s ease}.dd-tag-action:hover{opacity:.78;transform:translateY(-1px)}.dd-tag-edit{color:var(--dd-blue)}.dd-tag-delete{color:#ef4444}.dd-tag-action:disabled{opacity:.55;cursor:wait}.dd-stats{grid-template-columns:repeat(4,minmax(0,1fr))}.dd-stat{padding:12px;border-top:3px solid var(--dd-blue);display:flex;justify-content:space-between;align-items:center;gap:8px}.dd-stat:nth-child(2){border-top-color:var(--dd-orange)}.dd-stat:nth-child(3){border-top-color:var(--dd-green)}.dd-stat:nth-child(4){border-top-color:var(--dd-purple)}.dd-stat strong{display:block;font-size:18px;line-height:1.2;margin:3px 0}.dd-stat-icon{width:34px;height:34px;border-radius:9px;background:#eff6ff;color:var(--dd-blue);display:grid;place-items:center}.dd-pill{display:inline-block;border-radius:20px;padding:2px 7px;font-size:10px;font-weight:700;background:rgba(34,197,94,.16);color:#22c55e}.dd-pill.fair{background:rgba(234,179,8,.16);color:#eab308}.dd-pill.poor{background:rgba(239,68,68,.16);color:#f87171}.dd-pill.neutral{background:var(--dd-card-alt);color:var(--dd-muted)}.dd-active-grid{grid-template-columns:repeat(auto-fill,minmax(210px,1fr))}.dd-active-device{padding:12px}.dd-active-top{display:flex;justify-content:space-between;gap:8px;font-weight:700;font-size:12px;margin-bottom:10px}.dd-kv{display:flex;justify-content:space-between;gap:12px;padding:5px 0;border-top:1px solid var(--dd-line);font-size:11px}.dd-kv span:first-child{color:var(--dd-muted)}.dd-tabs{display:flex;justify-content:center;gap:24px;border-bottom:1px solid var(--dd-line);padding:0 14px}.dd-tab{border:0;border-bottom:2px solid transparent;background:transparent;padding:12px 5px;color:var(--dd-muted);font-weight:650;font-size:12px;cursor:pointer}.dd-tab[aria-selected=true]{color:var(--dd-blue);border-bottom-color:var(--dd-blue)}.dd-tab-panel{padding:16px}.dd-data-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.dd-data-item{padding:12px}.dd-data-item small{display:block;color:var(--dd-muted);font-size:10px;margin-bottom:4px}.dd-data-item strong{font-size:12px;overflow-wrap:anywhere}.dd-empty{padding:18px;text-align:center;color:var(--dd-muted);font-size:12px;border:1px dashed var(--dd-line);border-radius:9px}.dd-muted{color:var(--dd-muted)}@media(max-width:760px){.device-detail-page{padding:12px}.dd-info-grid{grid-template-columns:1fr}.dd-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dd-data-grid{grid-template-columns:1fr}.dd-card-body{padding:12px}.dd-titlebar h1{font-size:18px}}@media(max-width:420px){.dd-stats{grid-template-columns:1fr}.dd-tags{grid-template-columns:1fr}.dd-titlebar{align-items:flex-start}}
 
/* WAN and System detail layouts */
.dd-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 16px}
.dd-section-heading h3,.dd-config-group h3{font-size:13px;margin:0;font-weight:750}
.dd-inline-actions{display:flex;gap:8px;flex-wrap:wrap}
.dd-config-group{margin:0 0 18px}
.dd-config-group>h3{margin:0 0 12px}
.dd-wan-card{border:1px solid var(--dd-line);border-radius:11px;padding:14px;margin:0 0 14px;background:var(--dd-card);border-top:3px solid #06b6d4}
.dd-wan-card.ppp{border-top-color:var(--dd-purple)}
.dd-wan-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px}
.dd-wan-card-head>div{display:flex;align-items:center;gap:10px;min-width:0}
.dd-wan-card-head strong,.dd-wan-card-head small{display:block}
.dd-wan-card-head small{font-size:10px;color:var(--dd-muted);margin-top:3px}
.dd-wan-icon,.dd-system-heading>span{width:34px;height:34px;display:grid;place-items:center;border-radius:9px;background:var(--dd-card-alt);color:var(--dd-blue);font-weight:800;flex:none}
.dd-wan-card.ppp .dd-wan-icon{color:var(--dd-purple)}
.dd-wan-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}
.dd-wan-field{min-width:0;border:1px solid var(--dd-line);border-radius:8px;padding:10px}
.dd-wan-field small{display:block;color:var(--dd-muted);font-size:10px;margin-bottom:4px}
.dd-wan-field strong{display:block;font-size:11px;overflow-wrap:anywhere}
.dd-notice{margin-top:12px;padding:11px;border:1px solid rgba(234,179,8,.45);background:rgba(234,179,8,.07);color:#eab308;border-radius:8px;font-size:10px}
.dd-notice span{color:var(--dd-muted)}
.dd-wan-footer{margin-top:14px;padding-top:12px;border-top:1px solid var(--dd-line);display:flex;align-items:center;gap:12px;flex-wrap:wrap;font-size:11px}
.dd-wan-footer .dd-inline-actions{margin-left:auto}
 .dd-wan-bindings{display:block}
 .dd-binding-title{font-weight:700;font-size:11px;margin-bottom:10px}
 .dd-binding-panel{border:1px solid var(--dd-line);border-radius:8px;padding:10px;margin:8px 0}
 .dd-binding-panel>strong{display:block;font-size:10px;margin-bottom:9px}
 .dd-binding-tiles{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
 .dd-binding-tile{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-height:46px}
 .dd-binding-tile span{display:grid;place-items:center;width:30px;height:30px;border:1px solid var(--dd-line);border-radius:4px;font-size:10px}
 .dd-binding-tile small{font-size:8px;color:var(--dd-muted)}
 .dd-binding-empty{font-size:10px;color:var(--dd-muted);padding:8px 0}
 .dd-ip-link{color:var(--dd-blue);text-decoration:underline}
 .dd-wan-footer .dd-inline-actions{margin-top:12px}
 @media(max-width:520px){.dd-binding-tiles{grid-template-columns:repeat(2,minmax(0,1fr))}}.dd-binding-groups{display:flex;gap:14px;flex:1;min-width:180px;flex-wrap:wrap}.dd-binding-row{display:flex;gap:7px;align-items:center}.dd-binding-row small{color:var(--dd-muted);font-size:10px}
.dd-system-stack{display:grid;gap:14px}
.dd-system-card{border:1px solid var(--dd-line);border-radius:11px;padding:14px;background:var(--dd-card);border-top:3px solid var(--dd-purple)}
.dd-system-card.user{border-top-color:var(--dd-green)}
.dd-system-card.reboot{border-top-color:var(--dd-danger,#ef4444)}
.dd-system-card.faults{border-top-color:#f59e0b}
.dd-system-heading{display:flex;align-items:center;gap:10px;margin-bottom:14px}
.dd-system-heading h3{font-size:13px;margin:0}
.dd-system-heading p{font-size:10px;color:var(--dd-muted);margin:5px 0 0}
.dd-system-heading>div{min-width:0;flex:1}
.dd-system-card label{display:block;color:var(--dd-muted);font-size:9px;text-transform:uppercase;margin:9px 0 4px}
.dd-system-value{padding:9px 10px;border:1px solid var(--dd-line);border-radius:7px;background:var(--dd-card-alt);font-size:11px;min-height:34px;overflow-wrap:anywhere}
.dd-system-actions{display:flex;justify-content:flex-end;margin-top:10px}
.dd-btn.danger{background:#dc2626;color:#fff}.dd-btn.add-wan{background:#16a34a;color:#fff}.dd-btn.summon{background:#7c3aed;color:#fff}
.dd-fault-empty{min-height:120px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;color:var(--dd-muted);font-size:10px}
.dd-fault-empty strong{font-size:24px;color:#22c55e;background:rgba(34,197,94,.12);width:42px;height:42px;border-radius:50%;display:grid;place-items:center}
.dd-fault-empty b{color:var(--dd-text);font-size:11px}
@media(max-width:760px){.dd-wan-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.dd-system-heading{align-items:flex-start}.dd-system-heading .dd-btn{white-space:nowrap}}
@media(max-width:480px){.dd-wan-fields{grid-template-columns:1fr}.dd-system-heading{flex-wrap:wrap}.dd-system-heading>.dd-btn{margin-left:44px}}

.dd-modal-backdrop{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(2,6,23,.72);backdrop-filter:blur(4px)}
.dd-modal-backdrop.is-open{display:flex}
.dd-modal{width:min(100%,440px);background:var(--dd-card,#111c2e);color:var(--dd-text,#e5edf9);border:1px solid var(--dd-border,#2b3b55);border-radius:16px;box-shadow:0 24px 70px rgba(0,0,0,.45);padding:22px}
.dd-modal h3{margin:0 0 8px;font-size:17px}
.dd-modal p{margin:0 0 16px;color:var(--dd-muted,#94a3b8);font-size:12px;line-height:1.5}
.dd-modal input{width:100%;box-sizing:border-box;border:1px solid var(--dd-border,#34445e);background:rgba(2,6,23,.35);color:var(--dd-text,#e5edf9);border-radius:9px;padding:12px;font:inherit;outline:none}
.dd-modal input:focus{border-color:#8b5cf6;box-shadow:0 0 0 3px rgba(139,92,246,.18)}
.dd-modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:18px}
.dd-modal-actions .dd-btn.secondary{background:transparent;border:1px solid var(--dd-border,#34445e);color:var(--dd-text,#e5edf9)}
.dd-modal-error{display:none;color:#fca5a5;font-size:12px;margin-top:8px}
.dd-modal-error.is-visible{display:block}
.dd-toast{position:fixed;top:20px;right:20px;z-index:10050;display:flex;align-items:center;gap:10px;max-width:min(420px,calc(100vw - 40px));padding:13px 17px;border:1px solid rgba(34,197,94,.35);border-radius:12px;background:#10251f;color:#d1fae5;box-shadow:0 12px 35px rgba(0,0,0,.3);font-size:13px;opacity:0;transform:translateY(-10px);pointer-events:none;transition:opacity .2s ease,transform .2s ease}
.dd-toast.is-visible{opacity:1;transform:translateY(0)}
.dd-toast.is-error{border-color:rgba(248,113,113,.4);background:#2a151b;color:#fee2e2}
.dd-toast.is-error .dd-toast-icon{background:rgba(248,113,113,.18);color:#fca5a5}
.dd-toast-icon{width:22px;height:22px;display:grid;place-items:center;border-radius:50%;background:rgba(34,197,94,.18);color:#4ade80;font-weight:700;flex:none}
.dd-ssid-modal{width:min(100%,560px);max-height:min(90vh,760px);overflow:auto;background:#fff;color:#172033;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 24px 70px rgba(0,0,0,.35);padding:0}
.dd-ssid-modal-head{display:flex;align-items:center;justify-content:space-between;padding:20px 26px;border-bottom:1px solid #e5e7eb}
.dd-ssid-modal-head h3{margin:0;font-size:19px;color:#111827}
.dd-ssid-modal-close{border:0;background:transparent;color:#9ca3af;font-size:25px;cursor:pointer}
.dd-ssid-modal-body{padding:20px 26px}
.dd-ssid-field{margin-bottom:17px}
.dd-ssid-field label{display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:7px}
.dd-ssid-field input,.dd-ssid-field select{width:100%;height:46px;box-sizing:border-box;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;background:#fff;color:#111827;font:inherit}
.dd-ssid-field input:focus,.dd-ssid-field select:focus{outline:none;border-color:#8b5cf6;box-shadow:0 0 0 3px rgba(139,92,246,.12)}
.dd-ssid-inline{display:flex;gap:10px}
.dd-ssid-inline input,.dd-ssid-inline select{flex:1;min-width:0}
.dd-ssid-save-one{width:50px;flex:none;border:0;border-radius:9px;background:#8b12ed;color:#fff;font-size:20px;cursor:pointer}
.dd-ssid-toggle-row{display:flex;justify-content:space-between;align-items:center}
.dd-ssid-toggle{position:relative;width:54px;height:30px;flex:none}
.dd-ssid-toggle input{position:absolute;opacity:0;width:1px;height:1px}
.dd-ssid-toggle span{position:absolute;inset:0;border-radius:30px;background:#cbd5e1;cursor:pointer;transition:.2s}
.dd-ssid-toggle span:after{content:"";position:absolute;width:22px;height:22px;left:4px;top:4px;border-radius:50%;background:#fff;transition:.2s}
.dd-ssid-toggle input:checked+span{background:#9814ed}
.dd-ssid-toggle input:checked+span:after{transform:translateX(24px)}
.dd-ssid-help{font-size:12px;color:#6b7280;margin-top:6px}
.dd-ssid-modal-foot{display:flex;justify-content:flex-end;padding:18px 26px;border-top:1px solid #e5e7eb}
.dd-ssid-error{display:none;color:#b91c1c;font-size:12px;margin-top:12px}
.dd-ssid-error.is-visible{display:block}
@media(max-width:560px){.dd-ssid-modal-head,.dd-ssid-modal-body,.dd-ssid-modal-foot{padding-left:17px;padding-right:17px}.dd-ssid-inline{gap:7px}}

</style>

<div class="device-detail-page" data-device-id="<?= esc((string) ($device['device_id'] ?? '')) ?>" data-device-refresh-min="<?= esc((string) ($device['auto_refresh_intervals']['deviceData'] ?? 5)) ?>">
 <div class="dd-modal-backdrop" id="ddSystemCredentialModal" aria-hidden="true">
  <form class="dd-modal" id="ddSystemCredentialForm" role="dialog" aria-modal="true" aria-labelledby="ddSystemCredentialTitle">
   <h3 id="ddSystemCredentialTitle">Edit System Admin</h3>
   <p>Perubahan akan dikirim ke ONT melalui GenieACS menggunakan parameter path pada Vendor Profile perangkat.</p>
   <label for="ddSystemUsername">Username</label>
   <input id="ddSystemUsername" name="username" type="text" maxlength="128" autocomplete="off" required>
   <label for="ddSystemPassword">Password Baru</label>
   <div class="dd-password-input-wrap">
    <input id="ddSystemPassword" name="ont_new_password" type="password" maxlength="128" autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" readonly placeholder="Kosongkan jika tidak ingin mengubah password">
    <button class="dd-password-toggle" type="button" id="ddSystemPasswordToggle" aria-label="Tampilkan password" title="Tampilkan password"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
   </div>
   <div class="dd-modal-error" id="ddSystemCredentialError" role="alert"></div>
   <div class="dd-modal-actions">
    <button class="dd-btn secondary" type="button" id="ddSystemCredentialCancel">Batal</button>
    <button class="dd-btn" type="submit" id="ddSystemCredentialSubmit">Kirim Perubahan</button>
   </div>
  </form>
 </div>
 <div class="dd-modal-backdrop" id="ddAddTagModal" aria-hidden="true">
  <form class="dd-modal" id="ddAddTagForm" role="dialog" aria-modal="true" aria-labelledby="ddAddTagTitle">
   <h3 id="ddAddTagTitle">Tambah Tag Perangkat</h3>
   <p>Masukkan tag yang ingin ditambahkan ke perangkat GenieACS. Contoh: <strong>customer:628123456789</strong></p>
   <input id="ddAddTagInput" name="tag" type="text" maxlength="128" autocomplete="off" placeholder="contoh: customer:628123456789" required>
   <div class="dd-modal-error" id="ddAddTagError" role="alert"></div>
   <div class="dd-modal-actions">
    <button class="dd-btn secondary" type="button" id="ddAddTagCancel">Batal</button>
    <button class="dd-btn" type="submit" id="ddAddTagSubmit">Tambah Tag</button>
   </div>
  </form>
 </div>
 <div class="dd-modal-backdrop" id="ddSsidModal" aria-hidden="true">
  <form class="dd-ssid-modal" id="ddSsidForm" role="dialog" aria-modal="true" aria-labelledby="ddSsidTitle">
   <div class="dd-ssid-modal-head"><h3 id="ddSsidTitle">Edit SSID Configuration</h3><button type="button" class="dd-ssid-modal-close" id="ddSsidClose" aria-label="Close">×</button></div>
   <div class="dd-ssid-modal-body">
    <div class="dd-ssid-field" data-ssid-field-group="ssid_enable"><div class="dd-ssid-toggle-row"><div><label for="ddSsidEnabled">Enable SSID</label><div class="dd-ssid-help" id="ddSsidEnabledHelp">WiFi network status</div><div class="dd-ssid-help dd-ssid-mapping-note" hidden>Parameter Enable SSID belum diatur pada Device & WiFi Parameter Paths di Vendor Profile.</div></div><label class="dd-ssid-toggle"><input id="ddSsidEnabled" type="checkbox"><span></span></label></div></div>
    <div class="dd-ssid-field" data-ssid-field-group="ssid_channel"><label for="ddSsidChannel">Channel</label><div class="dd-ssid-inline"><input id="ddSsidChannel" type="number" min="0" max="196" step="1" value="0" inputmode="numeric"><button class="dd-ssid-save-one" type="button" data-ssid-save-field="ssid_channel" aria-label="Save channel">✓</button></div><div class="dd-ssid-help">Nilai Channel dan path penyimpanan mengikuti Device & WiFi Parameter Paths pada Vendor Profile.</div><div class="dd-ssid-help dd-ssid-mapping-note" hidden>Parameter Channel belum diatur pada Device & WiFi Parameter Paths di Vendor Profile.</div></div>
    <div class="dd-ssid-field" data-ssid-field-group="ssid_name"><label for="ddSsidName">Network Name (SSID)</label><div class="dd-ssid-inline"><input id="ddSsidName" maxlength="32" required><button class="dd-ssid-save-one" type="button" data-ssid-save-field="ssid_name" aria-label="Save network name">✓</button></div><div class="dd-ssid-help dd-ssid-mapping-note" hidden>Parameter SSID Name belum diatur pada Device & WiFi Parameter Paths di Vendor Profile.</div></div>
    <div class="dd-ssid-field" data-ssid-field-group="ssid_security"><label for="ddSsidSecurity">Security Type</label><div class="dd-ssid-inline"><select id="ddSsidSecurity"><option value="">Select security type</option></select><button class="dd-ssid-save-one" type="button" data-ssid-save-field="ssid_security" aria-label="Save security type">✓</button></div><div class="dd-ssid-help">Pilihan Security Type mengikuti WiFi Security Config yang sesuai dengan Vendor Profile dan Product Class perangkat.</div><div class="dd-ssid-help dd-ssid-mapping-note" hidden>Parameter Security Type belum tersedia pada Device & WiFi Parameter Paths di Vendor Profile.</div></div>
    <div class="dd-ssid-field" data-ssid-field-group="ssid_password"><label for="ddSsidPassword">Password</label><div class="dd-ssid-inline"><input id="ddSsidPassword" type="password" minlength="8" maxlength="63" placeholder="Enter new password (leave empty to keep current)"><button class="dd-ssid-save-one" type="button" data-ssid-save-field="ssid_password" aria-label="Save password">✓</button></div><div class="dd-ssid-help">Password Parameter Path mengikuti WiFi Security Config pada pengaturan ACS. Kosongkan jika ingin mempertahankan password saat ini. Panjang password harus 8–63 karakter.</div><div class="dd-ssid-help dd-ssid-mapping-note" hidden>Password Parameter Path belum diatur pada WiFi Security Config ACS.</div></div>
    <div class="dd-ssid-error" id="ddSsidError" role="alert"></div>
   </div>
   <div class="dd-ssid-modal-foot"><button class="dd-btn secondary" type="button" id="ddSsidCancel">Close</button></div>
  </form>
 </div>
 <div class="dd-toast" id="ddToast" role="status" aria-live="polite"><span class="dd-toast-icon">✓</span><span id="ddToastMessage"></span></div>
 <div class="dd-modal-backdrop" id="ddActionModal" aria-hidden="true">
  <div class="dd-modal" role="dialog" aria-modal="true" aria-labelledby="ddActionTitle">
   <h3 id="ddActionTitle">Informasi</h3>
   <p id="ddActionMessage"></p>
   <div class="dd-modal-actions" id="ddActionButtons">
    <button class="dd-btn" type="button" id="ddActionOk">OK</button>
   </div>
  </div>
 </div>
 <div class="dd-container">
  <div class="dd-titlebar"><h1>Device Details</h1><button class="dd-btn" type="button" data-device-action="refresh">▣ Summon All</button></div>

  <section class="dd-card">
   <div class="dd-card-head"><h2>Device Information</h2><button class="dd-btn" type="button" data-device-action="refresh">▣ Summon</button></div>
   <div class="dd-card-body">
    <div class="dd-grid dd-info-grid">
     <div class="dd-info"><span class="dd-info-icon">⚙</span><div><small>Serial Number</small><strong><?= esc($showValue($device['serial_number'] ?? null)) ?></strong></div></div>
     <div class="dd-info"><span class="dd-info-icon">▣</span><div><small>Product Class</small><strong><?= esc($showValue($device['product_class'] ?? null)) ?></strong></div></div>
     <div class="dd-info"><span class="dd-info-icon">⌂</span><div><small>Manufacturer</small><strong><?= esc($showValue($device['manufacturer'] ?? null)) ?></strong></div></div>
     <div class="dd-info"><span class="dd-info-icon">‹/›</span><div><small>Parameter Prefix</small><strong><?= esc($showValue($device['parameter_prefix'] ?? null)) ?></strong></div></div>
     <div class="dd-info"><span class="dd-info-icon">⌁</span><div><small>PPPoE Username</small><strong><?= esc($showValue($device['pppoe_username'] ?? null)) ?></strong></div></div>
    </div>
   </div>
  </section>

  <section class="dd-card">
   <div class="dd-card-head"><h2>Device Logs</h2><div class="dd-muted" style="font-size:11px"><?= count($tags) ?> tags &nbsp; ◇ &nbsp; <button class="dd-btn" type="button" data-device-action="add-tag">＋ Add</button></div></div>
   <div class="dd-card-body">
    <?php if ($tags): ?><div class="dd-tags">
     <?php foreach ($tags as $tag): ?>
      <?php $rawTag = (string) ($tag['raw'] ?? (($tag['name'] ?? 'Tag') . (isset($tag['value']) ? ':' . (string) $tag['value'] : ''))); ?>
      <div class="dd-tag">
       <small><?= esc($showValue($tag['name'] ?? null, 'TAG')) ?></small>
       <strong><?= esc($showValue($tag['value'] ?? null)) ?></strong>
       <div class="dd-tag-actions">
        <button class="dd-tag-action dd-tag-edit" type="button" data-device-action="edit-tag" data-tag="<?= esc($rawTag, 'attr') ?>" aria-label="Edit tag" title="Edit tag"><span aria-hidden="true">✎</span> Edit</button>
        <button class="dd-tag-action dd-tag-delete" type="button" data-device-action="remove-tag" data-tag="<?= esc($rawTag, 'attr') ?>" aria-label="Hapus tag" title="Hapus tag"><span aria-hidden="true">⌫</span> Hapus</button>
       </div>
      </div>
     <?php endforeach ?>
    </div><?php else: ?><div class="dd-empty">Belum ada tag perangkat.</div><?php endif ?>
   </div>
  </section>

  <div class="dd-grid dd-stats">
   <div class="dd-stat"><div><small>Active Devices</small><strong><?= esc((string) $activeCount) ?></strong><span class="dd-muted" style="font-size:10px">devices connected</span></div><span class="dd-stat-icon">♧</span></div>
   <div class="dd-stat"><div><small>Temperature</small><strong><?= esc($showValue($device['temperature'] ?? null)) ?></strong><span class="dd-muted" style="font-size:10px">degrees Celsius</span></div><span class="dd-stat-icon">▥</span></div>
   <div class="dd-stat"><div><small>RX Power</small><strong><?= $rxNumber === null ? '—' : esc(rtrim(rtrim(number_format($rxNumber, 2, '.', ''), '0'), '.')) ?></strong><span class="dd-muted" style="font-size:10px">dBm &nbsp; <span class="dd-pill <?= esc($signalClass) ?>"><?= esc($signalLabel) ?></span></span></div><span class="dd-stat-icon">ϟ</span></div>
   <div class="dd-stat"><div><small>Last Inform</small><strong><?= esc($showValue($device['last_inform'] ?? null, 'Unknown')) ?></strong><span class="dd-muted" style="font-size:10px">last contact</span></div><span class="dd-stat-icon">◷</span></div>
  </div>

  <section class="dd-card" style="margin-top:14px">
   <div class="dd-card-head"><h2>Active Device List</h2><button class="dd-btn" type="button" data-device-action="refresh">▣ Summon</button></div>
   <div class="dd-card-body">
    <?php if ($activeDevices): ?><div class="dd-grid dd-active-grid">
     <?php foreach ($activeDevices as $index => $item): ?>
      <article class="dd-active-device">
       <div class="dd-active-top"><span><?= esc($showValue($item['name'] ?? null, 'Unknown')) ?></span><span class="dd-pill"><?= esc($showValue($item['status'] ?? null, 'Active')) ?></span></div>
       <div class="dd-kv"><span>IP</span><strong><?= esc($showValue($item['ip'] ?? null)) ?></strong></div>
       <div class="dd-kv"><span>MAC</span><strong><?= esc($showValue($item['mac'] ?? null)) ?></strong></div>
      </article>
     <?php endforeach ?>
    </div><?php else: ?><div class="dd-empty">Data active device belum tersedia.</div><?php endif ?>
   </div>
  </section>

  <section class="dd-card">
   <div class="dd-tabs" role="tablist" aria-label="Device configuration">
    <button class="dd-tab" type="button" role="tab" aria-selected="false" data-device-tab="wan">WAN</button>
    <button class="dd-tab" type="button" role="tab" aria-selected="true" data-device-tab="ssid">SSID</button>
    <button class="dd-tab" type="button" role="tab" aria-selected="false" data-device-tab="system">System</button>
   </div>
   <div class="dd-card-head" id="deviceTabHeading" hidden><h2 id="deviceTabTitle">SSID Configuration</h2><button class="dd-btn summon" type="button" data-device-action="refresh">▣ Summon</button></div>
   <div class="dd-tab-panel" data-device-panel="wan" hidden>
    <div class="dd-section-heading"><h3>WAN Connections</h3><div class="dd-inline-actions"><button class="dd-btn add-wan" type="button" aria-disabled="true">＋ Add WAN</button><button class="dd-btn summon" type="button" aria-disabled="true">⟳ Summon</button></div></div>
    <?php
      $wanIpItems = array_values(array_filter($wanItems, static fn($item) => strtoupper((string) ($item['kind'] ?? 'IP')) === 'IP'));
      $wanPppItems = array_values(array_filter($wanItems, static fn($item) => strtoupper((string) ($item['kind'] ?? '')) === 'PPP'));
      $renderBindingTiles = static function(array $items, string $title, string $prefix): void {
        echo '<div class="dd-binding-panel"><strong>' . esc($title) . '</strong>';
        if (!$items) {
          echo '<div class="dd-binding-empty">Data binding belum tersedia dari GenieACS.</div>';
        } else {
          echo '<div class="dd-binding-tiles">';
          foreach ($items as $item) {
            $itemLabel = trim((string) $item);
            $itemNumber = preg_match('/^(?:LAN|SSID)(\\d+)$/i', $itemLabel, $tileMatch)
              ? $tileMatch[1] : $itemLabel;
            echo '<div class="dd-binding-tile"><span>' . esc($itemNumber) . '</span><small>' . esc($itemLabel) . '</small></div>';
          }
          echo '</div>';
        }
        echo '</div>';
      };
      $renderWanGroup = static function(array $items, string $heading, string $kind) use ($showValue, $renderBindingTiles): void {
        echo '<section class="dd-config-group"><h3>' . esc($heading) . '</h3>';
        if (!$items) { echo '<div class="dd-empty">Data ' . esc($heading) . ' belum tersedia.</div></section>'; return; }
        foreach ($items as $entry) {
          $instance = (string) ($entry['name'] ?? ($kind . ' Connection'));
          $fields = is_array($entry['fields'] ?? null) ? $entry['fields'] : [];
          $orderedFields = $kind === 'PPP' ? ['VLAN','Username','IP Address','Service','Type','NAT'] : ['VLAN','IP Address','Service','Type','NAT'];
          $fieldCount = 0;
          $statusLabel = !array_key_exists('active', $entry) || $entry['active'] === null
            ? 'Unknown' : (!empty($entry['active']) ? 'Active' : 'Inactive');
          $statusClass = $statusLabel === 'Active' ? '' : 'neutral';
          echo '<article class="dd-wan-card ' . ($kind === 'PPP' ? 'ppp' : 'ip') . '"><div class="dd-wan-card-head"><div><span class="dd-wan-icon">' . ($kind === 'PPP' ? 'ϟ' : '◎') . '</span><div><strong>' . esc($instance) . '</strong><small>' . ($kind === 'PPP' ? 'PPP Connection' : 'IP Connection') . '</small></div></div><span class="dd-pill ' . $statusClass . '">● ' . esc($statusLabel) . '</span></div><div class="dd-wan-fields">';
          foreach ($orderedFields as $fieldName) {
            $fieldValue = $fields[$fieldName] ?? 'N/A';
            if ($fieldName === 'NAT') {
              $natText = is_bool($fieldValue)
                ? ($fieldValue ? 'Enabled' : 'Disabled')
                : (in_array(strtolower((string) $fieldValue), ['true','1','enabled'], true) ? 'Enabled'
                  : (in_array(strtolower((string) $fieldValue), ['false','0','disabled'], true) ? 'Disabled' : $fieldValue));
              $fieldValue = $natText;
            }
            echo '<div class="dd-wan-field"><small>' . esc($fieldName) . '</small><strong>';
            if ($fieldName === 'IP Address' && filter_var((string) $fieldValue, FILTER_VALIDATE_IP)) {
              $scheme = filter_var((string) $fieldValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? 'http://' : 'http://';
              echo '<a class="dd-ip-link" href="' . esc($scheme . (string) $fieldValue) . '" target="_blank" rel="noopener noreferrer">' . esc((string) $fieldValue) . '</a>';
            } else {
              echo esc($showValue($fieldValue));
            }
            echo '</strong></div>';
            $fieldCount++;
          }
          echo '</div>';
          if (!empty($entry['management'])) {
            echo '<div class="dd-notice">ⓘ TR-069 Management Interface<br><span>This connection is reserved for device management and cannot be modified or assigned to interfaces.</span></div>';
          } elseif ($kind === 'PPP') {
            $bindings = is_array($entry['bindings'] ?? null) ? $entry['bindings'] : [];
            echo '<div class="dd-wan-footer dd-wan-bindings"><div class="dd-binding-title">ϟ &nbsp; Interface Bindings</div>';
            $renderBindingTiles(is_array($bindings['lan'] ?? null) ? $bindings['lan'] : [], 'LAN Ports', 'LAN');
            $renderBindingTiles(is_array($bindings['wifi'] ?? null) ? $bindings['wifi'] : [], 'WiFi Networks', 'SSID');
            echo '<div class="dd-inline-actions"><button class="dd-btn danger" type="button" aria-disabled="true">▣ Delete</button><button class="dd-btn" type="button" aria-disabled="true">✎ Edit Configuration</button></div></div>';
          }
          echo '</article>';
        }
        echo '</section>';
      };
      $renderWanGroup($wanIpItems, 'WAN IP Configuration', 'IP');
      $renderWanGroup($wanPppItems, 'WAN PPP Configuration', 'PPP');
    ?>
   </div>
   <div class="dd-tab-panel" data-device-panel="ssid">
    <?php if ($ssidItems): ?><div class="dd-grid dd-data-grid"><?php foreach ($ssidItems as $index => $item): ?>
     <?php
       $ssidSecurityOptions = (array) ($item['security_options'] ?? []);
       $ssidSecurityOptions[] = (string) ($item['security'] ?? '');
       $ssidSecurityOptionsJson = json_encode(array_values(array_unique(array_filter($ssidSecurityOptions))) ?: []);
       if (! is_string($ssidSecurityOptionsJson)) $ssidSecurityOptionsJson = '[]';
       $ssidFieldMappingsJson = json_encode((array) ($item['field_mappings'] ?? []));
       if (! is_string($ssidFieldMappingsJson)) $ssidFieldMappingsJson = '{}';
     ?>
     <article class="dd-data-item"><div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:10px"><strong><?= esc($showValue($item['name'] ?? null, 'SSID ' . ($index + 1))) ?></strong><span class="dd-pill <?= !empty($item['active']) ? '' : 'neutral' ?>"><?= !empty($item['active']) ? 'Active' : 'Inactive' ?></span></div>
      <div class="dd-kv"><span>Network Name</span><strong><?= esc($showValue($item['network_name'] ?? null)) ?></strong></div>
      <div class="dd-kv"><span>Security</span><strong><?= esc($showValue($item['security'] ?? null)) ?></strong></div>
      <div class="dd-kv"><span>WiFi Password</span><strong><?= esc($showValue($item['password'] ?? null)) ?></strong></div>
      <div class="dd-kv"><span>Connected</span><strong><?= esc($showValue($item['connected_devices'] ?? null, '0')) ?></strong></div>
      <div style="display:flex;justify-content:flex-end;margin-top:10px">
       <button class="dd-btn" type="button" data-ssid-edit
        data-ssid-label="<?= esc((string) ($item['name'] ?? 'SSID ' . ($index + 1))) ?>"
        data-ssid-family="<?= esc((string) ($item['family'] ?? '')) ?>"
        data-ssid-index="<?= esc((string) ($item['index'] ?? '')) ?>"
        data-ssid-name="<?= esc((string) ($item['network_name'] ?? '')) ?>"
        data-ssid-security="<?= esc((string) ($item['security'] ?? '')) ?>"
        data-ssid-active="<?= !empty($item['active']) ? 'true' : 'false' ?>"
        data-ssid-channel="<?= esc((string) ($item['channel'] ?? '')) ?>"
        data-ssid-field-mappings="<?= esc($ssidFieldMappingsJson, 'attr') ?>"
        data-ssid-security-options="<?= esc($ssidSecurityOptionsJson, 'attr') ?>">✎ Edit SSID</button>
      </div>
     </article>
    <?php endforeach ?></div><?php else: ?><div class="dd-empty">Data SSID belum tersedia.</div><?php endif ?>
   </div>
   <div class="dd-tab-panel" data-device-panel="system" hidden>
    <?php
      $systemMap = [];
      foreach ($systemItems as $systemItem) {
        $key = strtolower((string) ($systemItem['key'] ?? ''));
        $label = strtolower((string) ($systemItem['label'] ?? $systemItem['name'] ?? ''));
        if ($key !== '') $systemMap[$key] = $systemItem['value'] ?? null;
        if ($label !== '') $systemMap[$label] = $systemItem['value'] ?? null;
      }
      $findSystemValue = static function(array $needles, $fallback = null) use ($systemMap) {
        foreach ($systemMap as $key => $value) foreach ($needles as $needle) if (str_contains($key, strtolower($needle))) return $value;
        return $fallback;
      };
      $superUser = $findSystemValue(['superadmin.username','super admin username','superadmin']);
      $superPass = $findSystemValue(['superadmin.password','super admin password','superpassword']);
      $userUser = $findSystemValue(['useradmin.username','user admin username','useradmin']);
      $userPass = $findSystemValue(['useradmin.password','user admin password','userpassword']);
      $faultItems = array_values(array_filter($systemItems, static function($item) {
        $label = strtolower((string) ($item['label'] ?? $item['key'] ?? ''));
        return str_contains($label, 'fault') || str_contains($label, 'alarm');
      }));
      $securityItems = array_values(array_filter($systemItems, static function($item) {
        return in_array((string) ($item['key'] ?? ''), ['http_wan_enable_path', 'firewall_level_path'], true);
      }));
    ?>
    <?php if ($securityItems): ?>
     <section class="dd-config-group"><h3>Vendor Security Configuration</h3><div class="dd-grid dd-data-grid">
      <?php foreach ($securityItems as $securityItem): ?>
       <article class="dd-data-item"><small><?= esc($showValue($securityItem['label'] ?? null, 'Security Parameter')) ?></small><strong><?= esc($showValue($securityItem['value'] ?? null)) ?></strong></article>
      <?php endforeach ?>
     </div></section>
    <?php endif ?>
    <div class="dd-system-stack">
     <section class="dd-system-card super"><div class="dd-system-heading"><span>⬡</span><div><h3>Super Admin</h3></div></div><label>Username</label><div class="dd-system-value"><?= esc($showValue($superUser, 'N/A')) ?></div><label>Password</label><div class="dd-system-value dd-password dd-password-wrap"><?php if ($superPass !== null && $superPass !== ''): ?><span data-password-value="<?= esc((string) $superPass, 'attr') ?>" data-password-hidden="true">••••••</span><button class="dd-password-toggle" type="button" data-password-toggle aria-label="Tampilkan password Super Admin" title="Tampilkan password"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button><?php else: ?>N/A<?php endif ?></div><div class="dd-system-actions"><button class="dd-btn" type="button" data-system-account="super_admin">✎ Edit Configuration</button></div></section>
     <section class="dd-system-card user"><div class="dd-system-heading"><span>♙</span><div><h3>User Admin</h3></div></div><label>Username</label><div class="dd-system-value"><?= esc($showValue($userUser, 'N/A')) ?></div><label>Password</label><div class="dd-system-value dd-password-wrap"><?php if ($userPass !== null && $userPass !== ''): ?><span data-password-value="<?= esc((string) $userPass, 'attr') ?>" data-password-hidden="true">••••••</span><button class="dd-password-toggle" type="button" data-password-toggle aria-label="Tampilkan password User Admin" title="Tampilkan password"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button><?php else: ?>N/A<?php endif ?></div><div class="dd-system-actions"><button class="dd-btn" type="button" data-system-account="user_admin">✎ Edit Configuration</button></div></section>
     <section class="dd-system-card reboot"><div class="dd-system-heading"><span>⟳</span><div><h3>Reboot Device</h3><p>Restart the device to apply changes or resolve issues. This will temporarily disconnect all connected clients.</p></div><button class="dd-btn danger" type="button" data-device-action="reboot">⟳ Reboot Now</button></div><div class="dd-notice">⚠ Warning<br><span>Make sure you have saved all configurations before rebooting. Active connections will be interrupted during the reboot process.</span></div></section>
     <section class="dd-system-card faults"><div class="dd-system-heading"><span>⚠</span><div><h3>Device Faults</h3><p><?= count($faultItems) ?> faults detected</p></div></div><?php if ($faultItems): ?><div class="dd-data-grid"><?php foreach ($faultItems as $fault): ?><div class="dd-data-item"><small><?= esc($showValue($fault['label'] ?? $fault['key'] ?? null, 'Fault')) ?></small><strong><?= esc($showValue($fault['value'] ?? null)) ?></strong></div><?php endforeach ?></div><?php else: ?><div class="dd-fault-empty"><strong>✓</strong><b>No faults detected</b><span>The device is operating normally</span></div><?php endif ?></section>
    </div>
   </div>
  </section>
 </div>
</div>
<script>
(function(){
 const root=document.querySelector('.device-detail-page');
 if(!root) return;
 const titles={wan:'WAN Configuration',ssid:'SSID Configuration',system:'System Information'};
 const heading=root.querySelector('#deviceTabHeading');
 if(heading) heading.hidden=true;

 // Device detail follows the Device Data Refresh interval configured in ACS.
 const refreshMinutes=Number(root.dataset.deviceRefreshMin||5);
 if(Number.isFinite(refreshMinutes)&&refreshMinutes>0){
  const refreshMs=Math.max(30000,refreshMinutes*60000);
  window.setInterval(()=>{
   if(!document.hidden) window.location.reload();
  },refreshMs);
 }


 const toast=root.querySelector('#ddToast');
 const toastMessage=root.querySelector('#ddToastMessage');
 let toastTimer=null;
 const showToast=(message,type='success')=>{
  toastMessage.textContent=message;
  toast.classList.toggle('is-error',type==='error');
  const icon=toast.querySelector('.dd-toast-icon');
  if(icon)icon.textContent=type==='error'?'!':'✓';
  toast.classList.add('is-visible');
  if(toastTimer)window.clearTimeout(toastTimer);
  toastTimer=window.setTimeout(()=>toast.classList.remove('is-visible','is-error'),3000);
 };
 const setButtonLoading=(button,label='Memproses...')=>{if(!button)return ()=>{};const original=button.textContent;button.disabled=true;button.classList.add('is-loading');button.setAttribute('aria-busy','true');button.textContent=label;return ()=>{button.disabled=false;button.classList.remove('is-loading');button.removeAttribute('aria-busy');button.textContent=original;};};
 const showButtonFeedback=button=>{if(!button)return;button.classList.remove('is-feedback');void button.offsetWidth;button.classList.add('is-feedback');window.setTimeout(()=>button.classList.remove('is-feedback'),500);};
 const actionModal=root.querySelector('#ddActionModal');
 const actionTitle=root.querySelector('#ddActionTitle');
 const actionMessage=root.querySelector('#ddActionMessage');
 const actionButtons=root.querySelector('#ddActionButtons');
 const showActionDialog=(title,message,confirmMode=false)=>{
  // Popup hanya digunakan untuk konfirmasi tindakan yang membutuhkan pilihan pengguna.
  // Informasi berhasil/gagal ditampilkan sebagai toast dan hilang otomatis.
  if(!confirmMode){
   const isError=/gagal|error|tidak valid|belum|failed/i.test(String(title));
   showToast(String(title)+': '+String(message),isError?'error':'success');
   return new Promise(resolve=>window.setTimeout(()=>resolve(true),3000));
  }
  actionTitle.textContent=title;actionMessage.textContent=message;actionButtons.innerHTML='';
  return new Promise(resolve=>{
   const finish=value=>{actionModal.classList.remove('is-open');actionModal.setAttribute('aria-hidden','true');resolve(value);};
   const cancel=document.createElement('button');cancel.type='button';cancel.className='dd-btn secondary';cancel.textContent='Batal';cancel.addEventListener('click',()=>finish(false));
   const yes=document.createElement('button');yes.type='button';yes.className='dd-btn';yes.textContent='Ya, lanjutkan';yes.addEventListener('click',()=>finish(true));
   actionButtons.append(cancel,yes);
   actionModal.classList.add('is-open');actionModal.setAttribute('aria-hidden','false');
   actionButtons.querySelector('button:last-child')?.focus();
  });
 };
 actionModal.addEventListener('click',event=>{if(event.target===actionModal){actionModal.classList.remove('is-open');actionModal.setAttribute('aria-hidden','true');}});
 const deviceId=root.dataset.deviceId||'';
 const sendDeviceAction=async(action,payload={})=>{
  if(!deviceId){await showActionDialog('Perangkat tidak valid','Device ID GenieACS tidak tersedia.');throw new Error('Device ID GenieACS tidak tersedia.');}
  const endpoint=action==='refresh'?"<?= site_url('api/admin/genieacs/device/refresh') ?>":"<?= site_url('api/admin/genieacs/device/tag') ?>";
  const fallbackEndpoint=action==='refresh'?"<?= base_url('index.php/api/admin/genieacs/device/refresh') ?>":"<?= base_url('index.php/api/admin/genieacs/device/tag') ?>";
  const headers={'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'<?= esc(csrf_hash(), 'js') ?>'};
  const options={method:'POST',credentials:'same-origin',headers,body:JSON.stringify({deviceId,...payload})};
  let response=await fetch(endpoint,options);
  if(response.status===404&&!String(response.headers.get('content-type')||'').includes('application/json')){
   response=await fetch(fallbackEndpoint,options);
  }
  const raw=await response.text();
  let result;
  try{result=JSON.parse(raw);}catch(e){
   const detail=raw.replace(/<[^>]*>/g,' ').replace(/\\s+/g,' ').trim().slice(0,220);
   throw new Error('Server tidak mengirim JSON (HTTP '+response.status+'). '+(detail||'Periksa log CodeIgniter/PHP.'));
  }
  if(!response.ok||!result.success)throw new Error(result.message||('Permintaan gagal (HTTP '+response.status+').'));
  return result;
 };
 root.querySelectorAll('[data-device-action="refresh"]').forEach(button=>button.addEventListener('click',async()=>{
  const finishLoading=setButtonLoading(button,'Mengirim...');
  try{const result=await sendDeviceAction('refresh');showToast(result.message||'Permintaan refresh berhasil dikirim ke GenieACS.');}
  catch(error){await showActionDialog('Summon gagal',error.message||'Gagal mengirim refresh ke GenieACS.');}
  finally{finishLoading();}
 }));
 const systemCredentialModal=root.querySelector('#ddSystemCredentialModal');
 const systemCredentialForm=root.querySelector('#ddSystemCredentialForm');
 root.querySelectorAll('[data-password-toggle]').forEach(toggle=>toggle.addEventListener('click',()=>{
  const value=toggle.parentElement.querySelector('[data-password-value]');
  if(!value)return;
  const visible=value.dataset.passwordHidden==='true';
  value.textContent=visible?value.dataset.passwordValue:'••••••';
  value.dataset.passwordHidden=visible?'false':'true';
  toggle.setAttribute('aria-label',(visible?'Sembunyikan':'Tampilkan')+' password');
  toggle.title=visible?'Sembunyikan password':'Tampilkan password';
  toggle.innerHTML=visible
   ?'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>'
   :'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
 }));
 const systemCredentialUsername=root.querySelector('#ddSystemUsername');
 const systemCredentialPassword=root.querySelector('#ddSystemPassword');
 const systemCredentialPasswordToggle=root.querySelector('#ddSystemPasswordToggle');
 const setSystemPasswordVisibility=visible=>{
  systemCredentialPassword.type=visible?'text':'password';
  systemCredentialPasswordToggle.setAttribute('aria-label',visible?'Sembunyikan password':'Tampilkan password');
  systemCredentialPasswordToggle.title=visible?'Sembunyikan password':'Tampilkan password';
  systemCredentialPasswordToggle.innerHTML=visible
   ?'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7s-3.6 7-10 7a10 10 0 0 1-4-.8"/></svg>'
   :'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
 };
 systemCredentialPassword.addEventListener('focus',()=>systemCredentialPassword.removeAttribute('readonly'),{once:true});
 systemCredentialPasswordToggle.addEventListener('click',()=>setSystemPasswordVisibility(systemCredentialPassword.type==='password'));
 const systemCredentialError=root.querySelector('#ddSystemCredentialError');
 const systemCredentialSubmit=root.querySelector('#ddSystemCredentialSubmit');
 let activeSystemAccount='super_admin';
 const closeSystemCredentialModal=()=>{
  systemCredentialModal.classList.remove('is-open');
  systemCredentialModal.setAttribute('aria-hidden','true');
  systemCredentialForm.reset();systemCredentialPassword.value='';systemCredentialPassword.setAttribute('readonly','readonly');setSystemPasswordVisibility(false);systemCredentialError.textContent='';systemCredentialError.classList.remove('is-visible');
 };
 root.querySelectorAll('[data-system-account]').forEach(button=>button.addEventListener('click',()=>{
  activeSystemAccount=button.dataset.systemAccount||'super_admin';
  const card=button.closest('.dd-system-card');
  const values=card?.querySelectorAll('.dd-system-value')||[];
  systemCredentialUsername.value=values[0]?.textContent.trim()==='N/A'?'':(values[0]?.textContent.trim()||'');
  systemCredentialPassword.value='';systemCredentialPassword.setAttribute('readonly','readonly');setSystemPasswordVisibility(false);
  root.querySelector('#ddSystemCredentialTitle').textContent='Edit '+(activeSystemAccount==='super_admin'?'Super Admin':'User Admin');
  systemCredentialError.textContent='';systemCredentialError.classList.remove('is-visible');
  systemCredentialModal.classList.add('is-open');systemCredentialModal.setAttribute('aria-hidden','false');
  window.setTimeout(()=>systemCredentialUsername.focus(),30);
 }));
 root.querySelector('#ddSystemCredentialCancel').addEventListener('click',closeSystemCredentialModal);
 systemCredentialModal.addEventListener('click',event=>{if(event.target===systemCredentialModal)closeSystemCredentialModal();});
 systemCredentialForm.addEventListener('submit',async event=>{
  event.preventDefault();
  const username=systemCredentialUsername.value.trim();
  const password=systemCredentialPassword.value;
  if(!username){systemCredentialError.textContent='Username wajib diisi.';systemCredentialError.classList.add('is-visible');return;}
  if(password.length>128){systemCredentialError.textContent='Password maksimal 128 karakter.';systemCredentialError.classList.add('is-visible');return;}
  const finishLoading=setButtonLoading(systemCredentialSubmit,'Mengirim...');
  try{
   const endpoint="<?= base_url('index.php/api/admin/genieacs/device/system-credentials') ?>";
   const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'<?= esc(csrf_hash(), 'js') ?>'},body:JSON.stringify({deviceId,account:activeSystemAccount,username,password})});
   const raw=await response.text();let result;
   try{result=JSON.parse(raw);}catch(e){throw new Error('Server tidak mengirim JSON (HTTP '+response.status+').');}
   if(!response.ok||!result.success)throw new Error(result.message||('Permintaan gagal (HTTP '+response.status+').'));
   closeSystemCredentialModal();
   await showActionDialog('Perubahan dikirim',result.message||'Perubahan kredensial telah dikirim ke GenieACS.');
   window.location.reload();
  }catch(error){systemCredentialError.textContent='';systemCredentialError.classList.remove('is-visible');showToast('Perubahan gagal: '+(error.message||'Gagal mengirim perubahan.'),'error');}
  finally{finishLoading();}
 });
 const rebootButton=root.querySelector('[data-device-action="reboot"]');
 if(rebootButton)rebootButton.addEventListener('click',async()=>{
  const confirmed=await showActionDialog('Konfirmasi Reboot','Perangkat akan restart dan koneksi pelanggan terputus sementara. Lanjutkan?',true);
  if(!confirmed)return;
  const finishLoading=setButtonLoading(rebootButton,'Mengirim...');
  try{
   const endpoint="<?= base_url('index.php/api/admin/genieacs/device/reboot') ?>";
   const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'<?= esc(csrf_hash(), 'js') ?>'},body:JSON.stringify({deviceId})});
   const raw=await response.text();let result;
   try{result=JSON.parse(raw);}catch(e){throw new Error('Server tidak mengirim JSON (HTTP '+response.status+').');}
   if(!response.ok||!result.success)throw new Error(result.message||('Permintaan gagal (HTTP '+response.status+').'));
   await showActionDialog('Reboot dikirim',result.message||'Perintah reboot berhasil dikirim ke GenieACS.');
  }catch(error){await showActionDialog('Reboot gagal',error.message||'Gagal mengirim perintah reboot.');}
  finally{finishLoading();}
 });
 const addTagModal=root.querySelector('#ddAddTagModal');
 const addTagForm=root.querySelector('#ddAddTagForm');
 const addTagInput=root.querySelector('#ddAddTagInput');
 const addTagError=root.querySelector('#ddAddTagError');
 const addTagSubmit=root.querySelector('#ddAddTagSubmit');
 let editingTag=null;
 const closeAddTagModal=()=>{
  addTagModal.classList.remove('is-open');
  addTagModal.setAttribute('aria-hidden','true');
  addTagForm.reset();editingTag=null;root.querySelector('#ddAddTagTitle').textContent='Tambah Tag Perangkat';addTagSubmit.textContent='Tambah Tag';addTagError.textContent='';addTagError.classList.remove('is-visible');
 };
 root.querySelectorAll('[data-device-action="add-tag"]').forEach(button=>button.addEventListener('click',()=>{
  editingTag=null;addTagForm.reset();root.querySelector('#ddAddTagTitle').textContent='Tambah Tag Perangkat';addTagSubmit.textContent='Tambah Tag';
  addTagModal.classList.add('is-open');addTagModal.setAttribute('aria-hidden','false');
  addTagError.textContent='';addTagError.classList.remove('is-visible');
  window.setTimeout(()=>addTagInput.focus(),30);
 }));
 root.querySelectorAll('[data-device-action="edit-tag"]').forEach(button=>button.addEventListener('click',()=>{
  editingTag=button.dataset.tag||'';addTagInput.value=editingTag;
  root.querySelector('#ddAddTagTitle').textContent='Edit Tag Perangkat';addTagSubmit.textContent='Simpan Perubahan';
  addTagError.textContent='';addTagError.classList.remove('is-visible');
  addTagModal.classList.add('is-open');addTagModal.setAttribute('aria-hidden','false');
  window.setTimeout(()=>{addTagInput.focus();addTagInput.select();},30);
 }));
 root.querySelector('#ddAddTagCancel').addEventListener('click',closeAddTagModal);
 addTagModal.addEventListener('click',event=>{if(event.target===addTagModal)closeAddTagModal();});
 addTagForm.addEventListener('submit',async event=>{
  event.preventDefault();
  const tag=addTagInput.value.trim();
  if(!tag){addTagError.textContent='Tag wajib diisi.';addTagError.classList.add('is-visible');return;}
  const previousTag=editingTag;
  const finishLoading=setButtonLoading(addTagSubmit,'Menyimpan...');
  try{
   if(previousTag){
    if(previousTag===tag){closeAddTagModal();return;}
    await sendDeviceAction('tag',{action:'remove',tag:previousTag});
    try{await sendDeviceAction('tag',{action:'add',tag});}
    catch(addError){
     try{await sendDeviceAction('tag',{action:'add',tag:previousTag});}
     catch(restoreError){throw new Error('Tag baru gagal disimpan dan tag lama gagal dipulihkan. Periksa Device Logs di GenieACS.');}
     throw addError;
    }
    await showActionDialog('Tag berhasil diperbarui','Tag perangkat berhasil diperbarui.');
   }else{
    const result=await sendDeviceAction('tag',{action:'add',tag});
    await showActionDialog('Tag berhasil ditambahkan',result.message||'Tag berhasil ditambahkan ke perangkat.');
   }
   closeAddTagModal();window.location.reload();
  }catch(error){addTagError.textContent=error.message||'Gagal menyimpan tag.';addTagError.classList.add('is-visible');}
  finally{finishLoading();}
 });
 root.querySelectorAll('[data-device-action="remove-tag"]').forEach(button=>button.addEventListener('click',async()=>{
  const tag=button.dataset.tag||'';
  if(!tag||!(await showActionDialog('Hapus tag?', 'Tag '+tag+' akan dihapus dari perangkat GenieACS.', true)))return;
  const finishLoading=setButtonLoading(button,'Menghapus...');
  try{const result=await sendDeviceAction('tag',{action:'remove',tag});await showActionDialog('Tag dihapus',result.message||'Tag berhasil dihapus.');window.location.reload();}
  catch(error){await showActionDialog('Gagal menghapus tag',error.message||'Gagal menghapus tag dari GenieACS.');}
  finally{finishLoading();}
 }));

 const ssidModal=root.querySelector('#ddSsidModal');
 const ssidForm=root.querySelector('#ddSsidForm');
 const ssidNameInput=root.querySelector('#ddSsidName');
 const ssidChannelInput=root.querySelector('#ddSsidChannel');
 const ssidSecurityInput=root.querySelector('#ddSsidSecurity');
 const ssidPasswordInput=root.querySelector('#ddSsidPassword');
 const ssidEnabledInput=root.querySelector('#ddSsidEnabled');
 const ssidError=root.querySelector('#ddSsidError');
 let activeSsidButton=null;
 const closeSsidModal=()=>{ssidModal.classList.remove('is-open');ssidModal.setAttribute('aria-hidden','true');activeSsidButton=null;};
 const openSsidModal=button=>{
  activeSsidButton=button;
  root.querySelector('#ddSsidTitle').textContent='Edit '+(button.dataset.ssidLabel||'SSID')+' Configuration';
  ssidNameInput.value=button.dataset.ssidName||'';
  const fieldMappings=(()=>{try{return JSON.parse(button.dataset.ssidFieldMappings||'{}');}catch(e){return {};}})();
  root.querySelectorAll('[data-ssid-field-group]').forEach(group=>{
   const key=group.dataset.ssidFieldGroup;
   const available=fieldMappings[key]===true;
   // Data input must remain editable even while an ACS mapping is incomplete.
   // Only the save action is blocked until a safe GenieACS parameter path exists.
   group.querySelectorAll('input,select').forEach(control=>control.disabled=false);
   // Keep save buttons clickable so missing parameter paths are reported explicitly.
   group.querySelectorAll('[data-ssid-save-field]').forEach(control=>control.disabled=false);
   const note=group.querySelector('.dd-ssid-mapping-note');
   if(note)note.hidden=available;
  });
  const channelInput=root.querySelector('#ddSsidChannel');
  channelInput.value=button.dataset.ssidChannel||'0';
  const securityOptions=(()=>{try{return JSON.parse(button.dataset.ssidSecurityOptions||'[]');}catch(e){return [];}})();
  ssidSecurityInput.innerHTML='<option value="">Select security type</option>';
  securityOptions.forEach(option=>{const element=document.createElement('option');element.value=option;element.textContent=option;ssidSecurityInput.append(element);});
  const currentSecurity=button.dataset.ssidSecurity||'';
  if(currentSecurity&&!securityOptions.includes(currentSecurity)){const element=document.createElement('option');element.value=currentSecurity;element.textContent=currentSecurity;ssidSecurityInput.append(element);}
  ssidSecurityInput.value=currentSecurity;
  ssidPasswordInput.value='';
  ssidEnabledInput.checked=button.dataset.ssidActive==='true';
  root.querySelector('#ddSsidEnabledHelp').textContent=ssidEnabledInput.checked?'WiFi network is active':'WiFi network is inactive';
  ssidError.textContent='';ssidError.classList.remove('is-visible');
  ssidModal.classList.add('is-open');ssidModal.setAttribute('aria-hidden','false');
 };
 root.querySelectorAll('[data-ssid-edit]').forEach(button=>button.addEventListener('click',()=>{showButtonFeedback(button);openSsidModal(button);}));
 const saveSsidValues=async(values,submitButton=null)=>{
  if(!activeSsidButton||!Object.keys(values).length)return;
  const family=activeSsidButton.dataset.ssidFamily||'';
  const index=activeSsidButton.dataset.ssidIndex||'';
  const fieldKey=Object.keys(values)[0]||'';
  const fieldGroup=root.querySelector('[data-ssid-field-group="'+fieldKey+'"]');
  const mappingNote=fieldGroup?.querySelector('.dd-ssid-mapping-note');
  if(fieldGroup&&mappingNote&&!mappingNote.hidden){
   const message=mappingNote.textContent.trim()||('Parameter '+fieldKey+' belum dikonfigurasi pada Vendor Profile / WiFi Security Config.');
   ssidError.textContent=message;
   ssidError.classList.add('is-visible');
   showToast(message);
   return;
  }
  if(values.ssid_password!==undefined&&(values.ssid_password.length<8||values.ssid_password.length>63)){
   ssidError.textContent='Password WiFi harus 8–63 karakter.';ssidError.classList.add('is-visible');return;
  }
  if(values.ssid_name!==undefined&&(!values.ssid_name.trim()||values.ssid_name.length>32)){
   ssidError.textContent='Nama SSID harus 1–32 karakter.';ssidError.classList.add('is-visible');return;
  }
  ssidError.classList.remove('is-visible');
  const finishLoading=submitButton?setButtonLoading(submitButton,'Menyimpan...'):()=>{};
  const toggleRow=root.querySelector('.dd-ssid-toggle-row');if(!submitButton&&toggleRow)toggleRow.classList.add('is-loading');if(!submitButton)ssidEnabledInput.disabled=true;
  try{
   const headers={'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'<?= esc(csrf_hash(), 'js') ?>'};
   const options={method:'POST',credentials:'same-origin',headers,body:JSON.stringify({deviceId,family,index,values})};
   // aaPanel/Nginx does not reliably rewrite extensionless API paths.
   // Route through front controller explicitly, matching the verified admin status URL.
   const endpoint="<?= base_url('index.php/api/admin/genieacs/device/ssid') ?>";
   const response=await fetch(endpoint,options);
   const raw=await response.text();let result;
   try{result=JSON.parse(raw);}catch(e){throw new Error('Server tidak mengirim JSON (HTTP '+response.status+').');}
   if(!response.ok||!result.success)throw new Error(result.message||('Permintaan gagal (HTTP '+response.status+').'));
   showToast(result.message||'Konfigurasi SSID berhasil dikirim.');
   // Keep the SSID editor open after each successful field save so the admin
   // can continue editing other SSID settings without reopening the modal.
   if(values.ssid_name!==undefined)activeSsidButton.dataset.ssidName=values.ssid_name;
   if(values.ssid_channel!==undefined)activeSsidButton.dataset.ssidChannel=values.ssid_channel;
   if(values.ssid_security!==undefined)activeSsidButton.dataset.ssidSecurity=values.ssid_security;
   if(values.ssid_enable!==undefined)activeSsidButton.dataset.ssidActive=values.ssid_enable;
   if(values.ssid_password!==undefined)ssidPasswordInput.value='';
  }catch(error){
   const message=error.message||'Gagal mengubah konfigurasi SSID.';
   ssidError.textContent=message;ssidError.classList.add('is-visible');
   showToast(message);
  }
  finally{finishLoading();if(!submitButton){ssidEnabledInput.disabled=false;if(toggleRow)toggleRow.classList.remove('is-loading');}}
 };
 root.querySelectorAll('[data-ssid-save-field]').forEach(button=>button.addEventListener('click',()=>{
  const key=button.dataset.ssidSaveField;
  const values={};
  if(key==='ssid_name')values.ssid_name=ssidNameInput.value.trim();
  if(key==='ssid_channel')values.ssid_channel=ssidChannelInput.value.trim();
  if(key==='ssid_security')values.ssid_security=ssidSecurityInput.value.trim();
  if(key==='ssid_password'){if(ssidPasswordInput.value===''){ssidError.textContent='Masukkan password baru atau biarkan tanpa menekan tombol simpan.';ssidError.classList.add('is-visible');return;}values.ssid_password=ssidPasswordInput.value;}
  saveSsidValues(values,button);
 }));
 ssidEnabledInput.addEventListener('change',()=>{
  root.querySelector('#ddSsidEnabledHelp').textContent=ssidEnabledInput.checked?'WiFi network is active':'WiFi network is inactive';
  saveSsidValues({ssid_enable:ssidEnabledInput.checked?'true':'false'});
 });
 ssidForm.addEventListener('submit',event=>event.preventDefault());
 root.querySelector('#ddSsidClose').addEventListener('click',closeSsidModal);
 root.querySelector('#ddSsidCancel').addEventListener('click',closeSsidModal);
 ssidModal.addEventListener('click',event=>{if(event.target===ssidModal)closeSsidModal();});
;
 root.querySelectorAll('[data-device-tab]').forEach(tab=>tab.addEventListener('click',()=>{
  const selected=tab.dataset.deviceTab;
  root.querySelectorAll('[data-device-tab]').forEach(item=>item.setAttribute('aria-selected',String(item===tab)));
  root.querySelectorAll('[data-device-panel]').forEach(panel=>panel.hidden=panel.dataset.devicePanel!==selected);
  const title=root.querySelector('#deviceTabTitle'); if(title) title.textContent=titles[selected]||'Device Details';
  const heading=root.querySelector('#deviceTabHeading'); if(heading) heading.hidden=false;
 }));
})();
</script>
