<?= $this->include('admin/partials/layout_start') ?>

<style>
.settings-tabs{
 display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px;
 padding:5px;margin:0 0 18px;background:var(--surface);
 border:1px solid var(--border);border-radius:12px;
 box-shadow:var(--shadow,0 3px 12px rgba(0,0,0,.06))
}
.settings-tab{
 display:flex;align-items:center;justify-content:center;gap:9px;
 min-height:42px;padding:9px 12px;border:1px solid transparent;
 border-radius:8px;background:transparent;color:var(--text);
 font-weight:650;cursor:pointer;transition:background .18s ease,color .18s ease
}
.settings-tab:hover{background:var(--surface2)}
.settings-tab[aria-selected="true"]{background:#4b5df5;color:#fff;border-color:#4b5df5}
.settings-panel[hidden]{display:none!important}
@media(max-width:560px){
 .settings-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}
 .settings-tab{font-size:13px}
}
</style>

<nav class="settings-tabs" role="tablist" aria-label="Kategori pengaturan">
 <button class="settings-tab" type="button" role="tab" id="settingsTabApp" aria-controls="settingsPanelApp" aria-selected="true" data-settings-tab="app"><span aria-hidden="true">⚙</span> App</button>
 <button class="settings-tab" type="button" role="tab" id="settingsTabAcs" aria-controls="settingsPanelAcs" aria-selected="false" data-settings-tab="acs"><span aria-hidden="true">▤</span> ACS</button>
 <button class="settings-tab" type="button" role="tab" id="settingsTabVendor" aria-controls="settingsPanelVendor" aria-selected="false" data-settings-tab="vendor"><span aria-hidden="true">⚙</span> Vendor</button>
 <button class="settings-tab" type="button" role="tab" id="settingsTabUser" aria-controls="settingsPanelUser" aria-selected="false" data-settings-tab="user"><span aria-hidden="true">♙</span> User</button>
 <button class="settings-tab" type="button" role="tab" id="settingsTabOlt" aria-controls="settingsPanelOlt" aria-selected="false" data-settings-tab="olt"><span aria-hidden="true">▣</span> Manajemen OLT</button>
</nav>

<section class="settings-panel" id="settingsPanelApp" role="tabpanel" aria-labelledby="settingsTabApp" data-settings-panel="app">
 <?= $this->include('admin/partials/settings_1') ?>
 <?= $this->include('admin/partials/settings_4') ?>
 <?= $this->include('admin/partials/settings_11') ?>
 <?= $this->include('admin/partials/settings_7') ?>
 <?= $this->include('admin/partials/settings_12') ?>
</section>

<section class="settings-panel" id="settingsPanelAcs" role="tabpanel" aria-labelledby="settingsTabAcs" data-settings-panel="acs" hidden>
 <?= $this->include('admin/partials/settings_2') ?>
</section>

<section class="settings-panel" id="settingsPanelVendor" role="tabpanel" aria-labelledby="settingsTabVendor" data-settings-panel="vendor" hidden>
 <?= $this->include('admin/partials/settings_8') ?>
</section>

<section class="settings-panel" id="settingsPanelOlt" role="tabpanel" aria-labelledby="settingsTabOlt" data-settings-panel="olt" hidden>
 <?= $this->include('admin/partials/settings_9') ?>
</section>

<section class="settings-panel" id="settingsPanelUser" role="tabpanel" aria-labelledby="settingsTabUser" data-settings-panel="user" hidden>
 <?= $this->include('admin/partials/settings_5') ?>
 <?= $this->include('admin/partials/settings_6') ?>
 <?= $this->include('admin/partials/settings_10') ?>
</section>


<script>
(function(){
 const tabs=[...document.querySelectorAll('[data-settings-tab]')];
 const panels=[...document.querySelectorAll('[data-settings-panel]')];
 if(!tabs.length||!panels.length)return;
 function activate(name,focus){
  tabs.forEach(tab=>{
   const active=tab.dataset.settingsTab===name;
   tab.setAttribute('aria-selected',String(active));
   tab.tabIndex=active?0:-1;
   if(active&&focus)tab.focus();
  });
  panels.forEach(panel=>{panel.hidden=panel.dataset.settingsPanel!==name;});
 }
 tabs.forEach((tab,index)=>{
  tab.addEventListener('click',()=>activate(tab.dataset.settingsTab,false));
  tab.addEventListener('keydown',event=>{
   let next=index;
   if(event.key==='ArrowRight')next=(index+1)%tabs.length;
   else if(event.key==='ArrowLeft')next=(index-1+tabs.length)%tabs.length;
   else if(event.key==='Home')next=0;
   else if(event.key==='End')next=tabs.length-1;
   else return;
   event.preventDefault();activate(tabs[next].dataset.settingsTab,true);
  });
 });
 activate('app',false);
})();
</script>

<?= $this->include('admin/partials/layout_end') ?>
