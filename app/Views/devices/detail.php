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

$showValue = static function ($value, string $fallback = '—'): string {
    if ($value === null || $value === '') return $fallback;
    if (is_bool($value)) return $value ? 'Yes' : 'No';
    if (is_scalar($value)) return (string) $value;
    return $fallback;
};
$rxPower = $device['rx_power'] ?? null;
$rxNumber = is_numeric($rxPower) ? (float) $rxPower : null;
$signalLabel = $rxNumber === null ? 'Unknown' : ($rxNumber >= -23 ? 'Excellent' : ($rxNumber >= -26 ? 'Fair' : 'Poor'));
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
.device-detail-page *{box-sizing:border-box}.dd-container{max-width:1500px;margin:0 auto}.dd-titlebar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.dd-titlebar h1{font-size:21px;margin:0;font-weight:750}.dd-card{background:var(--dd-card);border:1px solid var(--dd-line);border-radius:12px;margin-bottom:14px;overflow:hidden;box-shadow:var(--shadow,0 8px 30px rgba(0,0,0,.16))}.dd-card-head{min-height:48px;padding:13px 16px;border-bottom:1px solid var(--dd-line);display:flex;align-items:center;justify-content:space-between;gap:12px}.dd-card-head h2{font-size:14px;margin:0;font-weight:700}.dd-card-body{padding:16px}.dd-btn{border:0;border-radius:7px;padding:8px 12px;background:#7c20dc;color:#fff;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:6px;opacity:.82;cursor:default}.dd-grid{display:grid;gap:12px}.dd-info-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.dd-info,.dd-stat,.dd-tag,.dd-active-device,.dd-data-item{border:1px solid var(--dd-line);border-radius:9px;background:var(--dd-card);min-width:0}.dd-info{padding:12px;display:flex;align-items:center;gap:11px;border-top:3px solid var(--dd-blue)}.dd-info:nth-child(2){border-top-color:var(--dd-purple)}.dd-info:nth-child(3){border-top-color:var(--dd-green)}.dd-info-icon{width:34px;height:34px;flex:0 0 34px;border-radius:9px;background:var(--dd-card-alt);color:var(--dd-blue);display:grid;place-items:center;font-size:17px}.dd-info small,.dd-stat small{display:block;color:var(--dd-muted);font-size:10px;text-transform:uppercase;letter-spacing:.035em}.dd-info strong{display:block;font-size:13px;overflow-wrap:anywhere}.dd-tags{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}.dd-tag{padding:12px;max-width:260px;border-top:3px solid var(--dd-blue)}.dd-tag small{color:var(--dd-muted);font-size:10px}.dd-tag strong{display:block;font-size:12px;overflow-wrap:anywhere}.dd-tag em{font-size:10px;color:#dc2626;font-style:normal}.dd-stats{grid-template-columns:repeat(4,minmax(0,1fr))}.dd-stat{padding:12px;border-top:3px solid var(--dd-blue);display:flex;justify-content:space-between;align-items:center;gap:8px}.dd-stat:nth-child(2){border-top-color:var(--dd-orange)}.dd-stat:nth-child(3){border-top-color:var(--dd-green)}.dd-stat:nth-child(4){border-top-color:var(--dd-purple)}.dd-stat strong{display:block;font-size:18px;line-height:1.2;margin:3px 0}.dd-stat-icon{width:34px;height:34px;border-radius:9px;background:#eff6ff;color:var(--dd-blue);display:grid;place-items:center}.dd-pill{display:inline-block;border-radius:20px;padding:2px 7px;font-size:10px;font-weight:700;background:rgba(34,197,94,.16);color:#22c55e}.dd-pill.fair{background:rgba(234,179,8,.16);color:#eab308}.dd-pill.poor{background:rgba(239,68,68,.16);color:#f87171}.dd-pill.neutral{background:var(--dd-card-alt);color:var(--dd-muted)}.dd-active-grid{grid-template-columns:repeat(auto-fill,minmax(210px,1fr))}.dd-active-device{padding:12px}.dd-active-top{display:flex;justify-content:space-between;gap:8px;font-weight:700;font-size:12px;margin-bottom:10px}.dd-kv{display:flex;justify-content:space-between;gap:12px;padding:5px 0;border-top:1px solid var(--dd-line);font-size:11px}.dd-kv span:first-child{color:var(--dd-muted)}.dd-tabs{display:flex;justify-content:center;gap:24px;border-bottom:1px solid var(--dd-line);padding:0 14px}.dd-tab{border:0;border-bottom:2px solid transparent;background:transparent;padding:12px 5px;color:var(--dd-muted);font-weight:650;font-size:12px;cursor:pointer}.dd-tab[aria-selected=true]{color:var(--dd-blue);border-bottom-color:var(--dd-blue)}.dd-tab-panel{padding:16px}.dd-data-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.dd-data-item{padding:12px}.dd-data-item small{display:block;color:var(--dd-muted);font-size:10px;margin-bottom:4px}.dd-data-item strong{font-size:12px;overflow-wrap:anywhere}.dd-empty{padding:18px;text-align:center;color:var(--dd-muted);font-size:12px;border:1px dashed var(--dd-line);border-radius:9px}.dd-muted{color:var(--dd-muted)}@media(max-width:760px){.device-detail-page{padding:12px}.dd-info-grid{grid-template-columns:1fr}.dd-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dd-data-grid{grid-template-columns:1fr}.dd-card-body{padding:12px}.dd-titlebar h1{font-size:18px}}@media(max-width:420px){.dd-stats{grid-template-columns:1fr}.dd-tags{grid-template-columns:1fr}.dd-titlebar{align-items:flex-start}}
</style>

<div class="device-detail-page">
 <div class="dd-container">
  <div class="dd-titlebar"><h1>Device Details</h1><button class="dd-btn" type="button" aria-disabled="true">▣ Summon All</button></div>

  <section class="dd-card">
   <div class="dd-card-head"><h2>Device Information</h2><button class="dd-btn" type="button" aria-disabled="true">▣ Summon</button></div>
   <div class="dd-card-body">
    <div class="dd-grid dd-info-grid">
     <div class="dd-info"><span class="dd-info-icon">⚙</span><div><small>Serial Number</small><strong><?= esc($showValue($device['serial_number'] ?? null)) ?></strong></div></div>
     <div class="dd-info"><span class="dd-info-icon">▣</span><div><small>Product Class</small><strong><?= esc($showValue($device['product_class'] ?? null)) ?></strong></div></div>
     <div class="dd-info"><span class="dd-info-icon">‹/›</span><div><small>Parameter Prefix</small><strong><?= esc($showValue($device['parameter_prefix'] ?? null)) ?></strong></div></div>
    </div>
   </div>
  </section>

  <section class="dd-card">
   <div class="dd-card-head"><h2>Device Logs</h2><div class="dd-muted" style="font-size:11px"><?= count($tags) ?> tags &nbsp; ◇ &nbsp; <button class="dd-btn" type="button" aria-disabled="true">＋ Add</button></div></div>
   <div class="dd-card-body">
    <?php if ($tags): ?><div class="dd-tags">
     <?php foreach ($tags as $tag): ?>
      <div class="dd-tag"><small><?= esc($showValue($tag['name'] ?? null, 'TAG')) ?></small><strong><?= esc($showValue($tag['value'] ?? null)) ?></strong><em>▣ Remove</em></div>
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
   <div class="dd-card-head"><h2>Active Device List</h2><button class="dd-btn" type="button" aria-disabled="true">▣ Summon</button></div>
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
   <div class="dd-card-head"><h2 id="deviceTabTitle">SSID Configuration</h2><button class="dd-btn" type="button" aria-disabled="true">▣ Summon</button></div>
   <div class="dd-tab-panel" data-device-panel="wan" hidden>
    <?php if ($wanItems): ?><div class="dd-data-grid"><?php foreach ($wanItems as $item): ?><div class="dd-data-item"><small><?= esc($showValue($item['label'] ?? null, 'WAN Parameter')) ?></small><strong><?= esc($showValue($item['value'] ?? null)) ?></strong></div><?php endforeach ?></div><?php else: ?><div class="dd-empty">Data WAN belum tersedia.</div><?php endif ?>
   </div>
   <div class="dd-tab-panel" data-device-panel="ssid">
    <?php if ($ssidItems): ?><div class="dd-grid dd-data-grid"><?php foreach ($ssidItems as $index => $item): ?>
     <article class="dd-data-item"><div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:10px"><strong><?= esc($showValue($item['name'] ?? null, 'SSID ' . ($index + 1))) ?></strong><span class="dd-pill <?= !empty($item['active']) ? '' : 'neutral' ?>"><?= !empty($item['active']) ? 'Active' : 'Inactive' ?></span></div>
      <div class="dd-kv"><span>Network Name</span><strong><?= esc($showValue($item['network_name'] ?? null)) ?></strong></div>
      <div class="dd-kv"><span>Security</span><strong><?= esc($showValue($item['security'] ?? null)) ?></strong></div>
      <div class="dd-kv"><span>Connected</span><strong><?= esc($showValue($item['connected_devices'] ?? null, '0')) ?></strong></div>
     </article>
    <?php endforeach ?></div><?php else: ?><div class="dd-empty">Data SSID belum tersedia.</div><?php endif ?>
   </div>
   <div class="dd-tab-panel" data-device-panel="system" hidden>
    <?php if ($systemItems): ?><div class="dd-data-grid"><?php foreach ($systemItems as $item): ?><div class="dd-data-item"><small><?= esc($showValue($item['label'] ?? null, 'System Parameter')) ?></small><strong><?= esc($showValue($item['value'] ?? null)) ?></strong></div><?php endforeach ?></div><?php else: ?><div class="dd-empty">Data System belum tersedia.</div><?php endif ?>
   </div>
  </section>
 </div>
</div>
<script>
(function(){
 const root=document.querySelector('.device-detail-page');
 if(!root) return;
 const titles={wan:'WAN Configuration',ssid:'SSID Configuration',system:'System Information'};
 root.querySelectorAll('[data-device-tab]').forEach(tab=>tab.addEventListener('click',()=>{
  const selected=tab.dataset.deviceTab;
  root.querySelectorAll('[data-device-tab]').forEach(item=>item.setAttribute('aria-selected',String(item===tab)));
  root.querySelectorAll('[data-device-panel]').forEach(panel=>panel.hidden=panel.dataset.devicePanel!==selected);
  const title=root.querySelector('#deviceTabTitle'); if(title) title.textContent=titles[selected]||'Device Details';
 }));
})();
</script>
