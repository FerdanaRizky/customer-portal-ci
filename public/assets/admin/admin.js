
const missingElement = new Proxy({}, {
 get: (_, property) => {
  if (property === 'querySelectorAll') return () => [];
  if (property === 'querySelector') return () => null;
  return () => {};
 },
 set: () => true
});
const $ = id => document.getElementById(id) || missingElement;
let csrfHash = null;
let settingsCache = {};
let waDevicesCache = [];

async function getCsrfHash(){
 if(!csrfHash){
  const r=await fetch('/api/config');
  const d=await r.json();
  if(!r.ok || !d.csrfHash) throw Error('Gagal mengambil token keamanan.');
  csrfHash=d.csrfHash;
 }
 return csrfHash;
}

async function api(url, options={}){
 const method=(options.method||'GET').toUpperCase();
 const isForm=options.body instanceof FormData;
 const headers={
  ...(isForm?{}:{'Content-Type':'application/json'}),
  ...(options.headers||{})
 };
 if(['POST','PUT','PATCH','DELETE'].includes(method)){
  headers['X-CSRF-TOKEN']=await getCsrfHash();
 }
 const r=await fetch(url,{...options,headers});
 let d={};
 try{d=await r.json()}catch(e){}
 if(!r.ok || d.success===false){
  const error=new Error(d.message||('Permintaan gagal (HTTP '+r.status+').'));
  error.status=r.status;
  throw error;
 }
 return d;
}

function setLogo(url){
 const img=$('logoPreview'), empty=$('logoEmpty');
 if(url){
  img.src=url+(url.includes('?')?'&':'?')+'v='+Date.now();
  img.hidden=false;empty.hidden=true;$('deleteLogo').disabled=false;
 }else{
  img.removeAttribute('src');img.hidden=true;empty.hidden=false;
  $('deleteLogo').disabled=true;
 }
}

const adminRoutes={
 dashboard:'/admin/dashboard',
 onu:'/admin/onu',
 whatsapp:'/admin/whatsapp',
 health:'/admin/status-sistem',
 settings:'/admin/pengaturan',
 account:'/admin/akun'
};

const portalDisplayFields=[
 {key:'phone',label:'WhatsApp'},
 {key:'product',label:'Product Class'},
 {key:'serial',label:'Serial Number'},
 {key:'lastInform',label:'Last Inform'},
 {key:'manufacturer',label:'Manufacturer'},
 {key:'accessType',label:'Jenis Koneksi'},
 {key:'connected',label:'Perangkat Terhubung'},
 {key:'rxPower',label:'Optical RX Power'}
];

function renderPortalDisplayConfig(config){
 const c=config||{};
 const sections=c.sections||{};
 const features=c.features||{};
 const fields=c.fields||{};

 $('portalSectionDeviceInfo').checked=sections.deviceInfo!==false;
 $('portalSectionWifi').checked=sections.wifi!==false;

 $('portalFeatureRefresh').checked=features.refresh!==false;
 $('portalFeatureReboot').checked=features.reboot!==false;
 $('portalFeatureUpdateSsid').checked=features.updateSsid!==false;
 $('portalFeatureUpdatePassword').checked=features.updatePassword!==false;

 const container=$('portalFieldSettings');
 container.replaceChildren();

 portalDisplayFields.forEach((item,index)=>{
  const value=fields[item.key]||{};
  const row=document.createElement('div');
  row.style.cssText='display:grid;grid-template-columns:minmax(0,1fr) minmax(110px,1.5fr) 85px;gap:10px;align-items:center;padding:12px;border:1px solid var(--border);border-radius:10px';

  const visibleWrap=document.createElement('label');
  visibleWrap.className='check';
  const visible=document.createElement('input');
  visible.type='checkbox';
  visible.dataset.portalVisible=item.key;
  visible.checked=value.visible!==false;
  visibleWrap.append(visible,document.createTextNode(' '+item.label));

  const label=document.createElement('input');
  label.type='text';
  label.maxLength=50;
  label.placeholder='Nama label';
  label.value=value.label||item.label;
  label.dataset.portalLabel=item.key;
  label.style.cssText='width:100%;min-width:0';

  const order=document.createElement('input');
  order.type='number';
  order.min='1';
  order.max='99';
  order.value=value.order??(index+1);
  order.dataset.portalOrder=item.key;
  order.setAttribute('aria-label','Urutan '+item.label);
  order.style.width='100%';

  row.append(visibleWrap,label,order);
  container.append(row);
 });
}

function collectPortalDisplayConfig(){
 const fields={};

 portalDisplayFields.forEach((item,index)=>{
  const visible=document.querySelector('[data-portal-visible="'+item.key+'"]');
  const label=document.querySelector('[data-portal-label="'+item.key+'"]');
  const order=document.querySelector('[data-portal-order="'+item.key+'"]');

  fields[item.key]={
   visible:visible.checked,
   label:label.value.trim()||item.label,
   order:Math.max(1,Math.min(99,Number(order.value)||index+1))
  };
 });

 return {
  sections:{
   deviceInfo:$('portalSectionDeviceInfo').checked,
   wifi:$('portalSectionWifi').checked
  },
  fields,
  features:{
   refresh:$('portalFeatureRefresh').checked,
   reboot:$('portalFeatureReboot').checked,
   updateSsid:$('portalFeatureUpdateSsid').checked,
   updatePassword:$('portalFeatureUpdatePassword').checked
  }
 };
}

async function loadSettings(){
 const d=await api('/api/admin/settings');
  settingsCache=d;
  renderPortalDisplayConfig(d.portalDisplayConfig);
  renderAcsParameterDefinitions(d.acsParameterDefinitions||[]);
  loadAcsVendorProfiles();
  $('appName').value=d.appName||'';
 $('appUrl').value=d.appUrl||'';
 $('genieacsUrl').value=d.genieacsUrl||'';
 const vp=d.virtualParameters||{};
 const vpFields={pppoe:'vpPppoe',wanBridge:'vpWanBridge',rxPower:'vpRxPower',temperature:'vpTemperature',activeDevices:'vpActiveDevices',superAdmin:'vpSuperAdmin',superPassword:'vpSuperPassword',userAdmin:'vpUserAdmin',userPassword:'vpUserPassword'};
 Object.entries(vpFields).forEach(([key,id])=>{if($(id)&&vp[key]!==undefined)$(id).value=vp[key];});
 const wanParameters=d.wanParameters||{};
 const wanParameterFields={name:'wanParamName',vlan:'wanParamVlan',ipAddress:'wanParamIpAddress',username:'wanParamUsername',service:'wanParamService',type:'wanParamType',nat:'wanParamNat',status:'wanParamStatus',lanBindings:'wanParamLanBindings',wifiBindings:'wanParamWifiBindings'};
 Object.entries(wanParameterFields).forEach(([key,id])=>{if($(id))$(id).value=wanParameters[key]??'';});
 const ranges=d.rxPowerRanges||{};
 if($('rxExcellent'))$('rxExcellent').value=ranges.excellent??-25;
 if($('rxFair'))$('rxFair').value=ranges.fair??-26;
 const intervals=d.ontRefreshIntervals||{};
 const intervalFields={deviceData:'refreshDeviceData',mappingData:'refreshMappingData',dashboardData:'refreshDashboardData',deviceStatus:'refreshDeviceStatus',onlineThreshold:'deviceOnlineThreshold'};
 Object.entries(intervalFields).forEach(([key,id])=>{if($(id))$(id).value=intervals[key]??({deviceData:5.5,mappingData:5.5,dashboardData:5.5,deviceStatus:0.5,onlineThreshold:10}[key]);});
 if($('gowaBaseUrl')) $('gowaBaseUrl').value=d.gowaBaseUrl||'';
 $('hiosoUrl').value=d.hiosoUrl||'';
 $('hiosoUsername').value='';
 $('hiosoPassword').value='';
 $('hiosoCredentialStatus').textContent=
  d.hiosoUsernameConfigured && d.hiosoPasswordConfigured
   ? 'Username dan password HIOSO sudah tersimpan.'
   : 'Kredensial HIOSO belum lengkap.';
 if($('gowaDeviceId')) $('gowaDeviceId').textContent=d.gowaDeviceId||'-';
 $('forceHttps').checked=!!d.forceHttps;

 $('genieacsUsername').value=d.genieacsUsername||'';
 $('genieacsPassword').value=d.genieacsPassword||'';
 if($('gowaUsername')) $('gowaUsername').value=d.gowaUsername||'';
 if($('gowaPassword')) $('gowaPassword').value=d.gowaPassword||'';

 $('genieacsPassword').type='password';
 if($('gowaPassword')) $('gowaPassword').type='password';
 document.querySelectorAll('#ssidChecks input').forEach(c=>{
  c.checked=(d.ssidIndexes||[]).map(Number).includes(Number(c.value));
 });
 setLogo(d.logoUrl||'');
 if($('telegramBotEnabled'))$('telegramBotEnabled').checked=!!d.telegramBotEnabled;
 if($('telegramBotToken')){
  $('telegramBotToken').value=d.telegramBotTokenConfigured?'••••••••••••••••':'';
  $('telegramBotToken').type='password';
  $('telegramBotToken').dataset.masked=d.telegramBotTokenConfigured?'true':'false';
  telegramBotTokenOriginal='';
  if($('toggleTelegramBotToken'))$('toggleTelegramBotToken').textContent='◉';
 }
 if($('telegramAuthorizedChatIds'))$('telegramAuthorizedChatIds').value=d.telegramAuthorizedChatIds||'';
 if($('clearTelegramBotToken'))$('clearTelegramBotToken').checked=false;
 if($('telegramBotTokenHelp'))$('telegramBotTokenHelp').textContent=d.telegramBotTokenConfigured
  ? 'Token sudah tersimpan secara terenkripsi dan disamarkan. Klik ikon mata untuk melihat token.'
  : 'Token belum disimpan. Masukkan token dari @BotFather.';
 updateTelegramBotStatus(!!d.telegramBotEnabled,!!d.telegramBotTokenConfigured,!!(d.telegramAuthorizedChatIds||'').trim());
 if($('waStatusDevice')) $('waStatusDevice').textContent=d.gowaDeviceId||'';
 if($('waStatusUrl')) $('waStatusUrl').textContent=d.gowaBaseUrl||'';
}

async function loadWaDevices(){
 const select=$('waDeviceSelect');
 const msg=$('waDevicesMsg');
 select.replaceChildren(new Option('Memuat daftar device...', ''));
 msg.textContent='Mengambil daftar dari GOWA...';
 try{
  const data=await api('/api/admin/whatsapp/devices');
  const devices=Array.isArray(data.devices)?data.devices:[];
  const hiddenDevices=Array.isArray(data.hiddenDevices)?data.hiddenDevices:[];
  waDevicesCache=devices;
  const selected=data.selectedDeviceId||'';

  select.replaceChildren();
  if(!devices.length) select.add(new Option('Tidak ada device ditemukan',''));
  devices.forEach(device=>{
   const label=(device.displayName||device.id)+' ('+device.id+') — '+String(device.state||'unknown');
   select.add(new Option(label,device.id));
  });
  select.value=selected;
  if(select.value!==selected && selected){
   select.add(new Option(selected+' (tidak ditemukan di GOWA)',selected));
   select.value=selected;
  }

  $('waStatusDevice').textContent=selected;
  if($('gowaDeviceId')) $('gowaDeviceId').textContent=selected||'-';
  const active=devices.find(device=>String(device.id)===String(selected));
  const activeLabel=$('waActiveDeviceLabel');
  const activeId=$('waActiveDeviceId');
  if(activeLabel){
   activeLabel.textContent=active
    ? (active.displayName||active.id)
    : (selected||'Belum ada perangkat aktif');
   activeLabel.dataset.state=String(active?.state||'unknown').toLowerCase();
  }
  if(activeId) activeId.textContent=selected||'-';
  $('waDevicesList').textContent=(data.totalGowaDevices??devices.length)+' perangkat ditemukan di GOWA · '
   +(data.hiddenDeviceIds?.length||0)+' dilepas dari Portal.';

  const tbody=$('waDeviceTableBody');
  tbody.replaceChildren();
  if(!devices.length){
   const row=document.createElement('tr');
   const cell=document.createElement('td');
   cell.colSpan=4;cell.className='wa-device-empty';cell.textContent='Belum ada perangkat di GOWA.';
   row.appendChild(cell);tbody.appendChild(row);
  }
  devices.forEach(device=>{
   const row=document.createElement('tr');
   const name=document.createElement('td');
   name.textContent=device.displayName||device.id||'-';
   const id=document.createElement('td');
   id.className='wa-device-id';id.textContent=device.id||'-';
   const status=document.createElement('td');
   const state=String(device.state||'unknown');
   const badge=document.createElement('span');
   badge.className='wa-device-status '+(state.toLowerCase()==='logged_in'?'is-online':'is-offline');
   badge.textContent=state;
   status.appendChild(badge);
   const actions=document.createElement('td');
   const wrap=document.createElement('div');wrap.className='wa-device-row-actions';
   const isSelected=String(device.id)===String(selected);
   const activeButton=document.createElement('button');
   activeButton.type='button';
   activeButton.className='wa-active-switch'+(isSelected?' is-on':'');
   activeButton.setAttribute('role','switch');
   activeButton.setAttribute('aria-checked',isSelected?'true':'false');
   activeButton.setAttribute('aria-label',isSelected?'Perangkat aktif untuk Portal':'Jadikan perangkat ini aktif');
   activeButton.title=isSelected?'Perangkat ini sedang aktif':'Aktifkan perangkat ini untuk Portal';
   const switchThumb=document.createElement('span');
   switchThumb.className='wa-active-switch-thumb';
   activeButton.appendChild(switchThumb);
   activeButton.addEventListener('click',async()=>{
    if(isSelected||activeButton.disabled)return;
    activeButton.disabled=true;
    select.value=device.id;
    await saveWaDevice();
    await loadWaDevices();
   });
   const qrButton=document.createElement('button');
   qrButton.type='button';qrButton.className='wa-action-icon wa-action-qr';
   qrButton.title='Masuk dengan QR';qrButton.setAttribute('aria-label',qrButton.title);qrButton.textContent='▦';
   qrButton.addEventListener('click',async()=>{
    select.value=device.id;
    if(String(device.state||'').toLowerCase()==='logged_in'){showWaAlreadyConnectedWarning();return;}
    await createNewWaDevice();
   });
   const codeButton=document.createElement('button');
   codeButton.type='button';codeButton.className='wa-action-icon wa-action-code';
   codeButton.title='Kode pairing';codeButton.setAttribute('aria-label',codeButton.title);codeButton.textContent='⇥';
   codeButton.addEventListener('click',async()=>{
    select.value=device.id;
    if(String(device.state||'').toLowerCase()==='logged_in'){showWaAlreadyConnectedWarning();return;}
    await createNewWaDevice();
    if(newWaPairDeviceId) await showPhonePairing();
   });
   const refreshButton=document.createElement('button');
   refreshButton.type='button';refreshButton.className='wa-action-icon wa-action-refresh';
   refreshButton.title='Segarkan / refresh daftar';refreshButton.setAttribute('aria-label',refreshButton.title);refreshButton.textContent='↻';
   refreshButton.addEventListener('click',loadWaDevices);
   wrap.append(activeButton,refreshButton,qrButton,codeButton);
   if(String(device.id||'').startsWith('portal-')){
    const deleteButton=document.createElement('button');
    deleteButton.type='button';deleteButton.className='wa-action-icon wa-action-delete';
    deleteButton.title='Hapus sesi WhatsApp dari GOWA';deleteButton.setAttribute('aria-label',deleteButton.title);deleteButton.textContent='🗑';
    deleteButton.addEventListener('click',()=>hideWaDevice(device.id));
    wrap.appendChild(deleteButton);
   }
   actions.appendChild(wrap);
   row.append(name,id,status,actions);tbody.appendChild(row);
  });

  const hiddenBox=$('waHiddenDevices');hiddenBox.replaceChildren();
  if(hiddenDevices.length){
   const heading=document.createElement('strong');heading.textContent='Perangkat yang dilepas dari Portal';
   hiddenBox.appendChild(heading);
   hiddenDevices.forEach(device=>{
    const row=document.createElement('div');row.className='wa-hidden-device-row';
    const label=document.createElement('span');label.textContent=(device.displayName||device.id)+' — '+device.state;
    const restore=document.createElement('button');restore.type='button';restore.className='wa-text-action';
    restore.textContent='↶ Pulihkan';restore.addEventListener('click',()=>restoreWaDevice(device.id));
    row.append(label,restore);hiddenBox.appendChild(row);
   });
  }
  msg.textContent='Daftar berhasil disinkronkan.';
 }catch(e){
  select.replaceChildren(new Option('Gagal memuat daftar device',''));
  const activeLabel=$('waActiveDeviceLabel');
  if(activeLabel) activeLabel.textContent='Gagal memuat perangkat';
  $('waDeviceTableBody').innerHTML='<tr><td colspan="4" class="wa-device-empty">Gagal memuat daftar perangkat.</td></tr>';
  $('waDevicesList').textContent='';
  msg.textContent=e.message;
 }
}
function selectedWaDeviceIsConnected(){
 const selectedId=$('waDeviceSelect').value;
 const selected=waDevicesCache.find(device=>String(device.id)===String(selectedId));
 return !!selected && String(selected.state||'').toLowerCase()==='logged_in';
}

function showWaAlreadyConnectedWarning(){
 stopNewWaPairing();
 newWaPairDeviceId='';
 newWaPairCompleted=false;
 $('waModalTitle').textContent='Perangkat Sudah Terhubung';
 $('waModalSubtitle').textContent='Tidak perlu melakukan pairing ulang.';
 $('newWaDeviceMsg').classList.add('wa-pair-warning');
 $('newWaDeviceMsg').textContent='Anda sudah terhubung. Perangkat WhatsApp yang dipilih berstatus logged_in. Gunakan perangkat yang sudah aktif untuk mengirim pesan.';
 $('newWaQrPanel').hidden=true;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=true;
 $('newWaQrImage').removeAttribute('src');
 $('newWaQrImage').hidden=true;
 $('refreshNewWaQr').hidden=true;
 openNewWaPairModal();
}

let newWaPairDeviceId='';
let newWaPairCompleted=false;
let newWaPairMode='qr';
let newWaPairTimer=null;
let newWaQrTimer=null;
let newWaQrSeconds=0;

function stopNewWaPairing(){
 if(newWaPairTimer!==null){clearInterval(newWaPairTimer);newWaPairTimer=null;}
 if(newWaQrTimer!==null){clearInterval(newWaQrTimer);newWaQrTimer=null;}
}

function openNewWaPairModal(){
 const modal=$('newWaPairModal');
 if(!modal)return;
 modal.hidden=false;
 document.body.classList.add('wa-modal-open');
 $('closeNewWaModal')?.focus();
}

async function closeNewWaPairModal(){
 const modal=$('newWaPairModal');
 if(!modal)return;

 // Pairing sudah berhasil: tutup popup tanpa menghapus sesi WhatsApp.
 if(newWaPairCompleted){
  stopNewWaPairing();
  newWaPairDeviceId='';
  newWaPairCompleted=false;
  modal.hidden=true;
  document.body.classList.remove('wa-modal-open');
  return;
 }

 // Tidak ada sesi pairing: cukup tutup popup.
 if(!newWaPairDeviceId){
  modal.hidden=true;
  document.body.classList.remove('wa-modal-open');
  return;
 }

 // Hentikan timer sebelum membatalkan sesi.
 stopNewWaPairing();

 $('newWaDeviceMsg').textContent='Membatalkan pairing dan menghapus sesi sementara...';

 const closeButtons=modal.querySelectorAll('[data-wa-modal-close], #closeNewWaModal');
 closeButtons.forEach(button=>button.disabled=true);

 try{
  const result=await api('/api/admin/whatsapp/cancel-pairing',{
   method:'POST',
   body:JSON.stringify({deviceId:newWaPairDeviceId})
  });

  newWaPairDeviceId='';
  $('newWaQrImage').removeAttribute('src');
  $('newWaQrImage').hidden=true;
  $('newWaQrPanel').hidden=true;
  $('waPairCodePanel').hidden=true;
  $('waPairPhoneField').hidden=true;

  $('newWaDeviceMsg').textContent=result.message||'Pairing berhasil dibatalkan.';

  modal.hidden=true;
  document.body.classList.remove('wa-modal-open');

  await loadWaDevices();
 }catch(error){
  $('newWaDeviceMsg').textContent=
   'Pembatalan belum berhasil: '+error.message+
   '. Popup tetap dibuka agar proses dapat diperiksa atau dicoba kembali.';
 }finally{
  closeButtons.forEach(button=>button.disabled=false);
 }
}

(function initWaPairModal(){
 const modal=document.getElementById('newWaPairModal');
 if(!modal)return;

 // Pindahkan popup ke body agar tidak terpotong oleh header sticky
 // atau stacking context dari layout halaman.
 if(modal.parentElement!==document.body){
  document.body.appendChild(modal);
 }

 document.getElementById('closeNewWaModal')?.addEventListener(
  'click',closeNewWaPairModal
 );

 modal.querySelectorAll('[data-wa-modal-close]').forEach(button=>{
  button.addEventListener('click',closeNewWaPairModal);
 });

 document.addEventListener('keydown',event=>{
  if(event.key==='Escape' && !modal.hidden){
   closeNewWaPairModal();
  }
 });
})();


async function requestNewWaQr(){
 if(!newWaPairDeviceId)return;
 $('newWaDeviceMsg').textContent='Meminta QR dari GOWA...';
 $('refreshNewWaQr').disabled=true;
 try{
  const d=await api('/api/admin/whatsapp/qr',{
   method:'POST',
   body:JSON.stringify({deviceId:newWaPairDeviceId})
  });
  $('newWaQrImage').src=d.qrImage;
  newWaQrSeconds=Number(d.qrDuration)||20;
  $('newWaQrCountdown').textContent='QR berlaku sekitar '+newWaQrSeconds+' detik.';
  if(newWaQrTimer!==null)clearInterval(newWaQrTimer);
  newWaQrTimer=setInterval(()=>{
   newWaQrSeconds=Math.max(0,newWaQrSeconds-1);
   $('newWaQrCountdown').textContent=newWaQrSeconds>0
    ? 'QR berlaku sekitar '+newWaQrSeconds+' detik.'
    : 'Masa QR mungkin habis. Klik Muat Ulang QR jika belum berhasil dipindai.';
   if(newWaQrSeconds===0){clearInterval(newWaQrTimer);newWaQrTimer=null;}
  },1000);
  $('newWaDeviceMsg').textContent='QR siap. Pindai menggunakan WhatsApp di ponsel.';
 }catch(e){
  $('newWaDeviceMsg').textContent=e.message;
 }finally{
  $('refreshNewWaQr').disabled=false;
 }
}

async function checkNewWaPairing(){
 if(!newWaPairDeviceId)return;
 try{
  const d=await api('/api/admin/whatsapp/devices');
  const device=(d.devices||[]).find(x=>x.id===newWaPairDeviceId);
  if(device && String(device.state).toLowerCase()==='logged_in'){
   stopNewWaPairing();
   $('newWaDeviceMsg').textContent='Berhasil! Device '+newWaPairDeviceId+' sudah terhubung. Popup akan ditutup.';
   $('newWaQrImage').removeAttribute('src');
   $('newWaQrImage').hidden=true;
   $('refreshNewWaQr').hidden=true;
   $('newWaQrCountdown').textContent='Pairing selesai. Sesi WhatsApp tetap aktif.';
   $('waPairCodePanel').hidden=true;

   // Tandai selesai dan tutup popup langsung tanpa membatalkan sesi GOWA.
   newWaPairCompleted=true;
   stopNewWaPairing();

   const modal=$('newWaPairModal');
   if(modal){
    modal.hidden=true;
    document.body.classList.remove('wa-modal-open');
   }

   newWaPairDeviceId='';
   newWaPairCompleted=false;

   await loadWaDevices();
   return;
  }
  if(!device){
   $('newWaDeviceMsg').textContent='Menunggu device muncul di GOWA...';
  }else{
   $('newWaDeviceMsg').textContent=newWaPairMode==='phone'
    ? 'Menunggu konfirmasi kode pairing di WhatsApp. Status device: '+device.state
    : 'Menunggu pemindaian QR. Status device: '+device.state;
  }
 }catch(e){
  $('newWaDeviceMsg').textContent='Pemeriksaan pairing: '+e.message;
 }
}

async function createNewWaDevice(phone=''){
 phone=String(phone||'').trim();
 $('waModalTitle').textContent='Hubungkan WhatsApp';
 $('waModalSubtitle').textContent=phone
  ? 'Masukkan kode yang ditampilkan ke WhatsApp pada ponsel Anda.'
  : 'Pindai QR Code menggunakan WhatsApp di ponsel Anda.';
 $('newWaDeviceMsg').classList.remove('wa-pair-warning');

 if(newWaPairDeviceId){
  openNewWaPairModal();
  if(phone){
   await showPhonePairing();
   $('waPairPhone').value=phone;
   await requestWaPairCode();
  }else{
   $('newWaDeviceMsg').textContent='Melanjutkan proses pairing pada sesi device yang sama.';
  }
  return;
 }


 openNewWaPairModal();
 $('createWaDevice').disabled=true;
 $('newWaDeviceMsg').textContent='Membuat satu slot device baru di GOWA...';
 $('newWaQrPanel').hidden=true;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=true;
 newWaPairMode=phone?'phone':'qr';
 stopNewWaPairing();
 try{
  const created=await api('/api/admin/whatsapp/create',{
   method:'POST',
   body:JSON.stringify({})
  });
  newWaPairDeviceId=created.deviceId;
  newWaPairCompleted=false;
  $('newWaDeviceId').textContent='Device ID: '+newWaPairDeviceId;
  $('newWaDeviceMsg').textContent=created.reused
   ? 'Melanjutkan sesi device Portal yang sudah ada. Tidak membuat sesi GOWA baru.'
   : 'Satu sesi device Portal berhasil dibuat. Pairing menggunakan sesi yang sama.';
  if(phone){
   await showPhonePairing();
   $('waPairPhone').value=phone;
   await requestWaPairCode();
  }else{
   $('newWaQrImage').hidden=false;
   $('refreshNewWaQr').hidden=false;
   $('newWaQrPanel').hidden=false;
   await requestNewWaQr();
   newWaPairTimer=setInterval(checkNewWaPairing,5000);
  }
  await loadWaDevices();
 }catch(e){
  $('newWaDeviceMsg').textContent=e.message;
  newWaPairDeviceId='';
  await loadWaDevices();
 }finally{
  $('createWaDevice').disabled=false;
 }
}

async function showPhonePairing(){
 if(!newWaPairDeviceId){
  $('newWaDeviceMsg').textContent='Buat device terlebih dahulu dengan QR. Sesi yang sama akan digunakan untuk pairing nomor.';
  return;
 }
 $('newWaQrPanel').hidden=true;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=false;
 $('waPairPhone').focus();
 $('newWaDeviceMsg').textContent='Masukkan nomor WhatsApp untuk menggunakan device yang sama. Tidak ada sesi baru yang dibuat.';
}

async function requestWaPairCode(){
 const phone=$('waPairPhone').value.trim();
 if(!newWaPairDeviceId){
  $('newWaDeviceMsg').textContent='Device belum dibuat. Buat device terlebih dahulu melalui QR.';
  return;
 }
 if(!phone){
  $('newWaDeviceMsg').textContent='Masukkan nomor WhatsApp terlebih dahulu.';
  $('waPairPhone').focus();
  return;
 }
 $('requestWaPairCode').disabled=true;
 $('newWaDeviceMsg').textContent='Meminta kode pairing untuk device yang sama...';
 try{
  const result=await api('/api/admin/whatsapp/pair-code',{
   method:'POST',
   body:JSON.stringify({deviceId:newWaPairDeviceId,phone})
  });
  $('waPairCodeDevice').textContent='Device ID: '+newWaPairDeviceId;
  $('waPairCodeValue').textContent=result.pairCode;
  $('waPairCodePanel').hidden=false;
  $('waPairPhoneField').hidden=true;
  $('newWaDeviceMsg').textContent=result.message||'Kode pairing berhasil dibuat untuk sesi yang sama.';
  newWaPairMode='phone';
  if(newWaPairTimer===null)newWaPairTimer=setInterval(checkNewWaPairing,5000);
 }catch(e){
  $('newWaDeviceMsg').textContent=e.message;
 }finally{
  $('requestWaPairCode').disabled=false;
 }
}

async function backToWaQr(){
 if(!newWaPairDeviceId)return;
 $('waPairCodePanel').hidden=true;
 $('waPairPhoneField').hidden=true;
 $('newWaQrPanel').hidden=false;
 newWaPairMode='qr';
 await requestNewWaQr();
}

async function restoreWaDevice(deviceId){
 if(!confirm('Pulihkan '+deviceId+' ke daftar Customer Portal? Sesi GOWA tidak akan diubah.'))return;
 try{
  const result=await api('/api/admin/whatsapp/restore',{
   method:'POST',
   body:JSON.stringify({deviceId})
  });
  $('waDevicesMsg').textContent=result.message||'Device dipulihkan ke Portal.';
  await loadWaDevices();
 }catch(e){
  $('waDevicesMsg').textContent=e.message;
 }
}

async function hideWaDevice(deviceId){
 const selectedId=String($('waDeviceSelect').value||'');
 const selectedDevice=waDevicesCache.find(device=>String(device.id)===String(deviceId));
 const isPortalSender=selectedId===String(deviceId);
 const isLoggedIn=String(selectedDevice?.state||'').toLowerCase()==='logged_in';

 if(isPortalSender){
  window.alert(
   'PERANGKAT SEDANG DIGUNAKAN\n\n'+
   'Device '+deviceId+' saat ini dipilih sebagai pengirim WhatsApp Customer Portal.'+
   (isLoggedIn?' Sesi WhatsApp juga masih terhubung.':'')+
   '\n\nPilih perangkat lain melalui tombol Set Active terlebih dahulu. '+
   'Setelah perangkat ini tidak lagi digunakan, Anda dapat menghapus sesi GOWA.'
  );
  return;
 }

 if(!confirm(
  'HAPUS SESI WHATSAPP?\n\n'+
  'Device: '+deviceId+'\n'+
  (isLoggedIn?'Status: WhatsApp masih login. Penghapusan akan memutus sesi aktif.\n':'')+
  '\nSesi dan device ini akan dihapus permanen dari GOWA. Tindakan tidak dapat dibatalkan.'
 ))return;
 try{
  const result=await api('/api/admin/whatsapp/hide',{
   method:'POST',
   body:JSON.stringify({deviceId})
  });
  $('waDevicesMsg').textContent=result.message||'Device dan sesi WhatsApp berhasil dihapus dari GOWA.';
  await loadWaDevices();
 }catch(e){
  $('waDevicesMsg').textContent=e.message;
 }
}

async function saveWaDevice(){
 const deviceId=$('waDeviceSelect').value;
 if(!deviceId){$('waDevicesMsg').textContent='Pilih device terlebih dahulu.';return;}
 $('saveWaDevice').disabled=true;
 $('waDevicesMsg').textContent='Menyimpan pilihan device...';
 try{
  await api('/api/admin/whatsapp/select',{
   method:'POST',
   body:JSON.stringify({deviceId})
  });
  $('gowaDeviceId').textContent=deviceId;
  $('waStatusDevice').textContent=deviceId;
  $('waDevicesMsg').textContent='Device '+deviceId+' berhasil dipilih untuk Portal.';
  await refreshWa();
 }catch(e){
  $('waDevicesMsg').textContent=e.message;
 }finally{
  $('saveWaDevice').disabled=false;
 }
}

let waRefreshInFlight=false;
let waRefreshTimer=null;

async function refreshWa(){
 if(waRefreshInFlight || document.hidden)return;
 waRefreshInFlight=true;
 $('checkWa').disabled=true;
 $('waMessage').textContent='Memeriksa koneksi...';
 $('waDot').className='dot';
 $('waStatusPill').className='wa-gateway-status-pill is-checking';
 try{
  const d=await api('/api/admin/whatsapp/status');
  $('waStatusDevice').textContent=d.deviceId||'';
  $('waStatusUrl').textContent=d.baseURL||'';
  $('waState').textContent=d.loggedIn?'Terhubung':(d.connected?'GOWA aktif':'Tidak terhubung');
  $('waDot').className='dot '+(d.loggedIn?'ok':'bad');
  $('waStatusPill').className='wa-gateway-status-pill '+(d.loggedIn?'is-connected':'is-disconnected');
  $('waMessage').textContent=d.message||'';
  $('waDot').className='dot '+(d.loggedIn?'ok':'bad');
  $('waMsg').textContent=d.configured?'Pemeriksaan selesai.':'Konfigurasi belum lengkap.';
 }catch(e){
  $('waState').textContent='Gagal memeriksa';
  $('waMessage').textContent=e.message;
  $('waDot').className='dot bad';
  $('waStatusPill').className='wa-gateway-status-pill is-disconnected';
  $('waMsg').textContent=e.message;
 }finally{
  waRefreshInFlight=false;
  $('checkWa').disabled=false;
 }
}

function startAutoWaRefresh(){
 refreshWa();
 if(waRefreshTimer===null){
  waRefreshTimer=setInterval(refreshWa,15000);
 }
}




// Pengaturan umum: tidak menyentuh GenieACS, GOWA, atau Device ID.
$('saveSettings').onclick=async()=>{
 const indexes=[...document.querySelectorAll('#ssidChecks input:checked')]
  .map(x=>Number(x.value));

 const payload={
  appName:$('appName').value,
  appUrl:$('appUrl').value,
  forceHttps:$('forceHttps').checked,
  ssidIndexes:indexes,
  portalDisplayConfig:collectPortalDisplayConfig()
 };

 const button=$('saveSettings');
 button.disabled=true;
 $('settingsMsg').textContent='Menyimpan pengaturan umum...';

 try{
  await api('/api/admin/settings',{
   method:'PUT',
   body:JSON.stringify(payload)
  });
  showAdminToast('Pengaturan berhasil disimpan.','success');
 }catch(e){
  showAdminToast('Gagal menyimpan pengaturan: '+e.message,'error');
 }finally{
  button.disabled=false;
 }
};

let telegramBotTokenOriginal = '';
function updateTelegramBotStatus(enabled,tokenConfigured,chatIds){
 const pill=$('telegramBotStatusPill'),text=$('telegramBotStatusText');
 if(!pill||!text)return;
 const ready=tokenConfigured&&String(chatIds||'').trim()!=='';
 pill.className='connection-pill '+(enabled&&ready?'is-connected':'is-disconnected');
 text.textContent=enabled&&ready?'Aktif':'Nonaktif / belum lengkap';
}
if($('toggleTelegramBotToken'))$('toggleTelegramBotToken').addEventListener('click',async()=>{
 const input=$('telegramBotToken'),button=$('toggleTelegramBotToken'),msg=$('telegramBotSettingsMsg');
 if(input.dataset.masked==='true'){
  button.disabled=true;
  try{
   const result=await api('/api/admin/telegram/token');
   telegramBotTokenOriginal=String(result.token||'');
   input.value=telegramBotTokenOriginal;
   input.dataset.masked='false';
   input.type='text';
   button.setAttribute('aria-label','Sembunyikan token');
   button.title='Sembunyikan token';
  }catch(e){
   msg.textContent='Gagal menampilkan token: '+e.message;
   showAdminToast('Gagal menampilkan token: '+e.message,'error');
  }finally{button.disabled=false;}
  return;
 }
 if(input.value==='••••••••••••••••'){
  input.dataset.masked='true';
  input.type='password';
 }else{
  input.type=input.type==='password'?'text':'password';
 }
 button.setAttribute('aria-label',input.type==='password'?'Intip token':'Sembunyikan token');
 button.title=input.type==='password'?'Intip token':'Sembunyikan token';
});
if($('clearTelegramBotToken'))$('clearTelegramBotToken').addEventListener('change',event=>{
 if(event.target.checked){$('telegramBotToken').value='';$('telegramBotToken').disabled=true;}
 else $('telegramBotToken').disabled=false;
});
if($('saveTelegramBotSettings'))$('saveTelegramBotSettings').addEventListener('click',async()=>{
 const button=$('saveTelegramBotSettings'),msg=$('telegramBotSettingsMsg');
 button.disabled=true;msg.textContent='Menyimpan pengaturan Telegram Bot...';
 try{
  await api('/api/admin/settings',{method:'PUT',body:JSON.stringify({
   telegramBotEnabled:$('telegramBotEnabled').checked,
   telegramBotToken:$('telegramBotToken').dataset.masked==='true'?'':($('telegramBotToken').value.trim()===telegramBotTokenOriginal?'':$('telegramBotToken').value.trim()),
   telegramAuthorizedChatIds:$('telegramAuthorizedChatIds').value.trim(),
   clearTelegramBotToken:$('clearTelegramBotToken').checked
  })});
  $('telegramBotToken').value='';
  $('telegramBotToken').dataset.masked='false';
  telegramBotTokenOriginal='';
  $('clearTelegramBotToken').checked=false;
  $('telegramBotToken').disabled=false;
  msg.textContent='Pengaturan Telegram Bot berhasil disimpan.';
  showAdminToast('Pengaturan Telegram Bot berhasil disimpan.','success');
  await loadSettings();
 }catch(e){
  msg.textContent='Gagal menyimpan: '+e.message;
  showAdminToast('Gagal menyimpan Telegram Bot: '+e.message,'error');
 }finally{button.disabled=false;}
});
if($('testTelegramBotToken'))$('testTelegramBotToken').addEventListener('click',async()=>{
 const button=$('testTelegramBotToken'),msg=$('telegramBotSettingsMsg');
 button.disabled=true;msg.textContent='Memeriksa token dan memasang webhook interaktif...';
 try{
  const result=await api('/api/admin/telegram/test',{method:'POST',body:JSON.stringify({})});
  const wh=result.webhookInfo||{};
  const diag=wh.lastErrorMessage
   ? ' Webhook error terakhir: '+wh.lastErrorMessage
   : ' Pending update: '+(wh.pendingUpdateCount??0)+'.';
  msg.textContent=result.message+diag;
  showAdminToast(result.message+(wh.lastErrorMessage?' — '+wh.lastErrorMessage:''),'success');
 }catch(e){
  msg.textContent='Test Telegram gagal: '+e.message;
  showAdminToast('Test Telegram gagal: '+e.message,'error');
 }finally{button.disabled=false;}
});

// Simpan khusus pengaturan Portal User dan indeks SSID.
$('saveUserSettings').onclick=async()=>{
 const button=$('saveUserSettings');
 const payload={
  ssidIndexes:[...document.querySelectorAll('#ssidChecks input:checked')].map(x=>Number(x.value)),
  portalDisplayConfig:collectPortalDisplayConfig()
 };
 button.disabled=true;
 $('userSettingsMsg').textContent='Menyimpan pengaturan User...';
 try{
  await api('/api/admin/settings',{method:'PUT',body:JSON.stringify(payload)});
  $('userSettingsMsg').textContent='Pengaturan User berhasil disimpan.';
  showAdminToast('Pengaturan User berhasil disimpan.','success');
 }catch(e){
  $('userSettingsMsg').textContent='Gagal menyimpan: '+e.message;
  showAdminToast('Gagal menyimpan pengaturan User: '+e.message,'error');
 }finally{button.disabled=false;}
};

// Mapping parameter koneksi WAN dari GenieACS.
$('saveWanParameters').onclick=async()=>{
 const button=$('saveWanParameters');button.disabled=true;
 $('wanParametersMsg').textContent='Menyimpan WAN Parameter Mapping...';
 const wanParameters={
  name:$('wanParamName').value,
  vlan:$('wanParamVlan').value,
  ipAddress:$('wanParamIpAddress').value,
  username:$('wanParamUsername').value,
  service:$('wanParamService').value,
  type:$('wanParamType').value,
  nat:$('wanParamNat').value,
  status:$('wanParamStatus').value,
  lanBindings:$('wanParamLanBindings').value,
  wifiBindings:$('wanParamWifiBindings').value
 };
 try{
  await api('/api/admin/settings',{method:'PUT',body:JSON.stringify({wanParameters})});
  showAdminToast('WAN Parameter Mapping berhasil disimpan.','success');
  await loadSettings();
 }catch(e){
  $('wanParametersMsg').textContent=e.message;
  showAdminToast('Gagal menyimpan WAN Parameter Mapping: '+e.message,'error');
 }finally{button.disabled=false;}
};

// Master Parameter Definitions ACS — disimpan di tabel database.
function renderAcsParameterDefinitions(items){
 const body=$('acsParameterDefinitionsBody');if(!body)return;
 body.replaceChildren();(items||[]).forEach(item=>appendAcsParameterDefinitionRow(item));
}
function appendAcsParameterDefinitionRow(item={}){
 const body=$('acsParameterDefinitionsBody');if(!body)return;
 const tr=document.createElement('tr');
 const makeInput=(value,type='text',placeholder='')=>{const el=document.createElement('input');el.type=type;el.value=value??'';el.placeholder=placeholder;el.style.cssText='width:100%;min-width:90px;padding:8px;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:7px';return el;};
 const key=makeInput(item.parameter_key||'','text','contoh: optical_rx');
 const label=makeInput(item.label||'','text','Label tampilan');
 const group=document.createElement('select');
 [['wan','WAN'],['ssid','SSID / WiFi'],['system','System'],['rx_power','RX Power'],['custom','Custom']].forEach(([v,t])=>{const o=document.createElement('option');o.value=v;o.textContent=t;group.append(o);});
 group.value=item.group_key||'custom';group.style.cssText='min-width:120px;padding:8px;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:7px';
 const type=document.createElement('select');
 [['string','Text'],['number','Number'],['boolean','Boolean'],['list','List'],['object','Object']].forEach(([v,t])=>{const o=document.createElement('option');o.value=v;o.textContent=t;type.append(o);});
 type.value=item.data_type||'string';type.style.cssText=group.style.cssText;
 const active=document.createElement('input');active.type='checkbox';active.checked=item.is_active===undefined?true:!!Number(item.is_active);
 const order=makeInput(item.sort_order??((body.children.length+1)*10),'number');
 [key,label,group,type,active,order].forEach((control,index)=>{const td=document.createElement('td');td.style.cssText='padding:7px;border-top:1px solid var(--border)';if(index===4)td.style.textAlign='center';td.append(control);tr.append(td);});
 const action=document.createElement('td');action.style.cssText='padding:7px;border-top:1px solid var(--border)';
 const remove=document.createElement('button');remove.type='button';remove.className='secondary';remove.textContent='Hapus';remove.onclick=()=>tr.remove();action.append(remove);tr.append(action);
 tr.dataset.parameterRow='1';tr._controls={key,label,group,type,active,order};body.append(tr);
}
$('addAcsParameterDefinition').onclick=()=>appendAcsParameterDefinitionRow({group_key:'custom',data_type:'string',is_active:1,sort_order:($('acsParameterDefinitionsBody').children.length+1)*10});
$('saveAcsParameterDefinitions').onclick=async()=>{
 const button=$('saveAcsParameterDefinitions');button.disabled=true;$('acsParameterDefinitionsMsg').textContent='Menyimpan master parameter ACS...';
 const definitions=Array.from($('acsParameterDefinitionsBody').querySelectorAll('tr[data-parameter-row]')).map(tr=>{const x=tr._controls;return {parameter_key:x.key.value.trim(),label:x.label.value.trim(),group_key:x.group.value,data_type:x.type.value,is_active:x.active.checked,sort_order:Number(x.order.value)||0};});
 try{await api('/api/admin/settings',{method:'PUT',body:JSON.stringify({acsParameterDefinitions:definitions})});showAdminToast('Master Parameter ACS berhasil disimpan ke database.','success');await loadSettings();}
 catch(e){$('acsParameterDefinitionsMsg').textContent=e.message;showAdminToast('Gagal menyimpan Master Parameter ACS: '+e.message,'error');}
 finally{button.disabled=false;}
};

// Konfigurasi Virtual Parameters GenieACS.
$('saveVirtualParameters').onclick=async()=>{
 const button=$('saveVirtualParameters');button.disabled=true;
 $('virtualParametersMsg').textContent='Menyimpan Virtual Parameters...';
 const virtualParameters={pppoe:$('vpPppoe').value,wanBridge:$('vpWanBridge').value,rxPower:$('vpRxPower').value,temperature:$('vpTemperature').value,activeDevices:$('vpActiveDevices').value,superAdmin:$('vpSuperAdmin').value,superPassword:$('vpSuperPassword').value,userAdmin:$('vpUserAdmin').value,userPassword:$('vpUserPassword').value};
 try{await api('/api/admin/settings',{method:'PUT',body:JSON.stringify({virtualParameters})});showAdminToast('Virtual Parameters berhasil disimpan.','success');await loadSettings();}
 catch(e){$('virtualParametersMsg').textContent=e.message;showAdminToast('Gagal menyimpan Virtual Parameters: '+e.message,'error');}
 finally{button.disabled=false;}
};

$('saveRxPowerRanges').onclick=async()=>{
 const button=$('saveRxPowerRanges');button.disabled=true;
 $('rxPowerRangesMsg').textContent='Menyimpan batas RX Power...';
 const rxPowerRanges={excellent:Number($('rxExcellent').value),fair:Number($('rxFair').value)};
 try{await api('/api/admin/settings',{method:'PUT',body:JSON.stringify({rxPowerRanges})});showAdminToast('Batas RX Power berhasil disimpan.','success');}
 catch(e){$('rxPowerRangesMsg').textContent=e.message;showAdminToast('Gagal menyimpan batas RX Power: '+e.message,'error');}
 finally{button.disabled=false;}
};

$('saveOntRefreshIntervals').onclick=async()=>{
 const button=$('saveOntRefreshIntervals');button.disabled=true;
 $('ontRefreshIntervalsMsg').textContent='Menyimpan interval refresh...';
 const ontRefreshIntervals={deviceData:Number($('refreshDeviceData').value),mappingData:Number($('refreshMappingData').value),dashboardData:Number($('refreshDashboardData').value),deviceStatus:Number($('refreshDeviceStatus').value),onlineThreshold:Number($('deviceOnlineThreshold').value)};
 try{await api('/api/admin/settings',{method:'PUT',body:JSON.stringify({ontRefreshIntervals})});showAdminToast('Interval refresh berhasil disimpan.','success');}
 catch(e){$('ontRefreshIntervalsMsg').textContent=e.message;showAdminToast('Gagal menyimpan interval refresh: '+e.message,'error');}
 finally{button.disabled=false;}
};

// Pengaturan GenieACS saja.
$('saveGenieacsSettings').onclick=async()=>{
 const button=$('saveGenieacsSettings');
 button.disabled=true;
 $('genieacsSettingsMsg').textContent='Menyimpan GenieACS...';

 try{
  await api('/api/admin/settings',{
   method:'PUT',
   body:JSON.stringify({
    genieacsUrl:$('genieacsUrl').value,
    genieacsUsername:$('genieacsUsername').value,
    genieacsPassword:$('genieacsPassword').value
   })
  });

  showAdminToast('Pengaturan GenieACS berhasil disimpan.','success');
  await loadSettings();
 }catch(e){
  showAdminToast('Gagal menyimpan pengaturan GenieACS: '+e.message,'error');
 }finally{
  button.disabled=false;
 }
};

// Popup konfigurasi WhatsApp.
const waSettingsModal=$('waSettingsModal');
$('openWaSettings').onclick=()=>{
 if(waSettingsModal){waSettingsModal.hidden=false;document.body.style.overflow='hidden';}
};
document.querySelectorAll('[data-wa-settings-close]').forEach(button=>button.addEventListener('click',()=>{
 if(waSettingsModal){waSettingsModal.hidden=true;document.body.style.overflow='';}
}));
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'&&waSettingsModal&&!waSettingsModal.hidden){waSettingsModal.hidden=true;document.body.style.overflow='';}
});

// Pengaturan WhatsApp saja. Device ID tidak dikirim.
$('saveGowaSettings').onclick=async()=>{
 const button=$('saveGowaSettings');
 button.disabled=true;
 $('gowaSettingsMsg').textContent='Menyimpan WhatsApp...';

 try{
  await api('/api/admin/settings',{
   method:'PUT',
   body:JSON.stringify({
    gowaBaseUrl:$('gowaBaseUrl').value,
    gowaUsername:$('gowaUsername').value,
    gowaPassword:$('gowaPassword').value
   })
  });

  $('gowaSettingsMsg').textContent='Pengaturan WhatsApp berhasil disimpan.';
  await loadSettings();
 }catch(e){
  $('gowaSettingsMsg').textContent=e.message;
 }finally{
  button.disabled=false;
 }
};

// Ikon mata untuk password GenieACS.
$('toggleGenieacsPassword').onclick=()=>{
 const field=$('genieacsPassword');
 field.type=field.type==='password'?'text':'password';
};

// Ikon mata untuk password GOWA.
$('toggleGowaPassword').onclick=()=>{
 const field=$('gowaPassword');
 field.type=field.type==='password'?'text':'password';
};

// Manajemen profil identitas vendor ONT/ONU untuk konfigurasi ACS.
function resetAcsVendorProfileForm(){
 ['acsVendorProfileId','acsVendorName','acsVendorParameterPrefix','acsVendorManufacturerPatterns','acsVendorProductPatterns','acsVendorOui','acsVendorProductClass','acsVendorModel','acsVendorServiceListPath','acsVendorLanBindingPath','acsVendorVlanIdPath','acsVendorHttpWanEnablePath','acsVendorFirewallLevelPath','acsVendorSuperAdminUsernamePath','acsVendorSuperAdminPasswordPath','acsVendorUserAdminUsernamePath','acsVendorUserAdminPasswordPath','acsVendorParameterPaths','acsVendorDescription'].forEach(id=>{if($(id))$(id).value='';});
 $('acsVendorPriority').value='10';
 $('acsVendorActive').value='1';
}
function renderAcsVendorProfiles(profiles){
 const body=$('acsVendorProfilesBody');if(!body||!body.replaceChildren)return;
 body.replaceChildren();
 if(!profiles.length){const row=document.createElement('tr'),cell=document.createElement('td');cell.colSpan=6;cell.className='muted';cell.textContent='Belum ada vendor. Klik Add Vendor untuk menambahkan profil.';row.append(cell);body.append(row);return;}
 const groups=new Map();
 profiles.forEach(profile=>{const key=String(profile.vendor_name||'Vendor').trim().toLowerCase();if(!groups.has(key))groups.set(key,[]);groups.get(key).push(profile);});
 groups.forEach(items=>{
  const profile=items[0],row=document.createElement('tr');
  const manufacturers=[...new Set(items.flatMap(p=>String(p.manufacturer_patterns||p.manufacturer||'-').split(',').map(x=>x.trim()).filter(Boolean)))];
  const products=[...new Set(items.flatMap(p=>String(p.product_patterns||p.product_class||p.model||'-').split(',').map(x=>x.trim()).filter(Boolean)))];
  const info=document.createElement('td');info.innerHTML='<div class="vendor-ident"><span class="vendor-avatar"></span><div><div class="vendor-name"></div><div class="vendor-desc"></div></div></div>';
  info.querySelector('.vendor-avatar').textContent=String(profile.vendor_name||'V').trim().charAt(0).toUpperCase();
  info.querySelector('.vendor-name').textContent=profile.vendor_name||'-';
  info.querySelector('.vendor-desc').textContent=profile.description||((profile.manufacturer||profile.vendor_name||'')+' ONT devices');
  row.append(info);
  const config=document.createElement('td');config.innerHTML='<div class="vendor-config-label">Parameter Prefix</div><span class="vendor-prefix-chip"></span>';config.querySelector('.vendor-prefix-chip').textContent=profile.parameter_prefix||'-';row.append(config);
  const detection=document.createElement('td');
  const m=document.createElement('div');m.className='vendor-pattern-line';m.innerHTML='<span class="vendor-pattern-tag">MFR</span><span></span>';m.lastElementChild.textContent=manufacturers.join(', ')||'-';
  const p=document.createElement('div');p.className='vendor-pattern-line';p.innerHTML='<span class="vendor-pattern-tag prod">PROD</span><span></span>';p.lastElementChild.textContent=products.join(', ')||'-';
  detection.append(m,p);row.append(detection);
  const priority=document.createElement('td');priority.style.textAlign='center';const priorityChip=document.createElement('span');priorityChip.className='vendor-priority-chip';priorityChip.textContent=String(Math.min(...items.map(x=>Number(x.match_priority??10))));priority.append(priorityChip);row.append(priority);
  const status=document.createElement('td');const active=items.every(x=>Number(x.is_active));const badge=document.createElement('span');badge.className='vendor-status-chip'+(active?'':' off');badge.textContent=active?'Active':'Disabled';status.append(badge);row.append(status);
  const actions=document.createElement('td');actions.className='vendor-row-actions';
  const edit=document.createElement('button');edit.type='button';edit.className='vendor-edit-btn';edit.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>';edit.title='Edit';edit.setAttribute('aria-label','Edit');
  edit.addEventListener('click',()=>{
   const map={acsVendorProfileId:profile.id,acsVendorName:profile.vendor_name,acsVendorParameterPrefix:profile.parameter_prefix,acsVendorManufacturerPatterns:profile.manufacturer_patterns||profile.manufacturer,acsVendorProductPatterns:profile.product_patterns||profile.product_class,acsVendorOui:profile.oui,acsVendorProductClass:profile.product_class,acsVendorModel:profile.model,acsVendorServiceListPath:profile.service_list_path,acsVendorLanBindingPath:profile.lan_binding_path,acsVendorVlanIdPath:profile.vlan_id_path,acsVendorHttpWanEnablePath:profile.http_wan_enable_path,acsVendorFirewallLevelPath:profile.firewall_level_path,acsVendorSuperAdminUsernamePath:profile.super_admin_username_path,acsVendorSuperAdminPasswordPath:profile.super_admin_password_path,acsVendorUserAdminUsernamePath:profile.user_admin_username_path,acsVendorUserAdminPasswordPath:profile.user_admin_password_path,acsVendorParameterPaths:JSON.stringify((()=>{try{return JSON.parse(profile.parameter_paths||'{}');}catch(e){return {};}})(),null,2),acsVendorPriority:profile.match_priority,acsVendorDescription:profile.description};
   Object.entries(map).forEach(([id,value])=>{if($(id))$(id).value=value??'';});
   $('acsVendorActive').value=Number(profile.is_active)?'1':'0';
   $('acsVendorProfileModalTitle').textContent='Edit Vendor';
   $('saveAcsVendorProfile').textContent='Update Vendor';
   $('acsVendorProfileMsg').textContent='';$('acsVendorProfileModal').hidden=false;
  });
  const del=document.createElement('button');del.type='button';del.className='vendor-delete-btn';del.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>';del.title='Hapus';del.setAttribute('aria-label','Hapus');
  del.addEventListener('click',async()=>{
   if(!confirm('Hapus seluruh '+items.length+' profil dalam kelompok vendor '+profile.vendor_name+'? Konfigurasi pada profil terkait juga akan terhapus.'))return;
   try{for(const item of items)await api('/api/admin/acs/vendors/'+item.id,{method:'DELETE'});await loadAcsVendorProfiles();showAdminToast('Kelompok vendor berhasil dihapus.','success');}
   catch(error){showAdminToast('Gagal menghapus kelompok vendor: '+error.message,'error');}
  });
  actions.append(edit,del);row.append(actions);body.append(row);
 });
}
async function loadAcsVendorProfiles(){
 if(!$('acsVendorProfilesBody')||!$('acsVendorProfilesBody').replaceChildren)return;
 try{const result=await api('/api/admin/acs/vendors');renderAcsVendorProfiles(Array.isArray(result.profiles)?result.profiles:[]);}
 catch(error){$('acsVendorProfilesBody').textContent='Gagal memuat kelompok vendor: '+error.message;}
}
$('saveAcsVendorProfile')?.addEventListener('click',async()=>{
 const button=$('saveAcsVendorProfile');button.disabled=true;$('acsVendorProfileMsg').textContent='Menyimpan kelompok vendor...';
 const payload={
  id:Number($('acsVendorProfileId').value)||0,vendor_name:$('acsVendorName').value.trim(),
  parameter_prefix:$('acsVendorParameterPrefix').value.trim(),
  manufacturer_patterns:$('acsVendorManufacturerPatterns').value.trim(),
  product_patterns:$('acsVendorProductPatterns').value.trim(),
  manufacturer:$('acsVendorManufacturerPatterns').value.split(',')[0].trim(),
  product_class:$('acsVendorProductPatterns').value.split(',')[0].trim(),model:$('acsVendorModel').value.trim(),
  oui:$('acsVendorOui').value.trim(),service_list_path:$('acsVendorServiceListPath').value.trim(),
  lan_binding_path:$('acsVendorLanBindingPath').value.trim(),vlan_id_path:$('acsVendorVlanIdPath').value.trim(),
  http_wan_enable_path:$('acsVendorHttpWanEnablePath').value.trim(),firewall_level_path:$('acsVendorFirewallLevelPath').value.trim(),super_admin_username_path:$('acsVendorSuperAdminUsernamePath').value.trim(),super_admin_password_path:$('acsVendorSuperAdminPasswordPath').value.trim(),user_admin_username_path:$('acsVendorUserAdminUsernamePath').value.trim(),user_admin_password_path:$('acsVendorUserAdminPasswordPath').value.trim(),
  parameter_paths:$('acsVendorParameterPaths').value.trim(),
  match_priority:Number($('acsVendorPriority').value)||0,description:$('acsVendorDescription').value.trim(),
  is_active:$('acsVendorActive').value==='1'
 };
 const isGenericProfile=payload.vendor_name.toLowerCase()==='default / generic';
 if(!payload.vendor_name||(!isGenericProfile&&(!payload.manufacturer_patterns||!payload.product_patterns))){$('acsVendorProfileMsg').textContent=isGenericProfile?'Vendor Name wajib diisi. Manufacturer Patterns dan Product Patterns boleh dikosongkan untuk profil Default / Generic.':'Vendor Name, Manufacturer Patterns, dan Product Patterns wajib diisi.';button.disabled=false;return;}
 if(isGenericProfile){
  payload.manufacturer_patterns='';
  payload.product_patterns='';
  payload.manufacturer='';
  payload.product_class='';
  payload.model='';
  payload.oui='';
 }
 try{const result=await api('/api/admin/acs/vendors',{method:'POST',body:JSON.stringify(payload)});$('acsVendorProfileMsg').textContent=result.message||'Kelompok vendor berhasil disimpan.';resetAcsVendorProfileForm();$('acsVendorProfileModal').hidden=true;$('acsVendorProfileModalTitle').textContent='Add New Vendor';$('saveAcsVendorProfile').textContent='Create Vendor';await loadAcsVendorProfiles();showAdminToast('Kelompok vendor berhasil disimpan.','success');}
 catch(error){$('acsVendorProfileMsg').textContent=error.message;showAdminToast('Gagal menyimpan kelompok vendor: '+error.message,'error');}
 finally{button.disabled=false;}
});
$('resetAcsVendorProfile')?.addEventListener('click',()=>{resetAcsVendorProfileForm();$('acsVendorProfileMsg').textContent='Form siap untuk kelompok vendor baru.';});
function openAcsVendorProfileModal(){
 resetAcsVendorProfileForm();
 $('acsVendorProfileModalTitle').textContent='Add New Vendor';
 $('saveAcsVendorProfile').textContent='Create Vendor';
 $('acsVendorProfileMsg').textContent='';
 $('acsVendorProfileModal').hidden=false;
 $('acsVendorName').focus();
}
function closeAcsVendorProfileModal(){
 $('acsVendorProfileModal').hidden=true;
}
$('addAcsVendorProfile')?.addEventListener('click',openAcsVendorProfileModal);
$('closeAcsVendorProfileModal')?.addEventListener('click',closeAcsVendorProfileModal);
$('resetAcsVendorProfile')?.addEventListener('click',()=>{resetAcsVendorProfileForm();closeAcsVendorProfileModal();});
$('acsVendorProfileModal')?.addEventListener('click',event=>{if(event.target.id==='acsVendorProfileModal')closeAcsVendorProfileModal();});
$('exportAcsVendorProfiles')?.addEventListener('click',async()=>{
 try{
  const result=await api('/api/admin/acs/vendors');
  const blob=new Blob([JSON.stringify({vendors:result.profiles||[]},null,2)],{type:'application/json'});
  const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='acs-vendor-profiles-'+new Date().toISOString().slice(0,10)+'.json';link.click();URL.revokeObjectURL(url);
 }catch(error){showAdminToast('Gagal export vendor: '+error.message,'error');}
});
$('importAcsVendorProfiles')?.addEventListener('click',()=>$('importAcsVendorProfilesFile')?.click());
$('importAcsVendorProfilesFile')?.addEventListener('change',async event=>{
 const file=event.target.files?.[0];if(!file)return;
 try{
  const parsed=JSON.parse(await file.text());
  const vendors=Array.isArray(parsed)?parsed:(parsed.vendors||parsed.profiles||[]);
  if(!Array.isArray(vendors)||!vendors.length)throw new Error('File tidak berisi daftar vendor.');
  const current=await api('/api/admin/acs/vendors');
  const existing=new Map((current.profiles||[]).map(row=>[String(row.vendor_name||'').trim().toLowerCase(),row]));
  let created=0,updated=0;
  for(const vendor of vendors){
   const name=String(vendor.vendor_name??vendor.name??'').trim();
   if(!name)throw new Error('Ada vendor tanpa nama.');
   const manufacturerPatterns=Array.isArray(vendor.manufacturer_patterns)?vendor.manufacturer_patterns.join(', '):String(vendor.manufacturer_patterns??'');
   const productPatterns=Array.isArray(vendor.product_patterns)?vendor.product_patterns.join(', '):String(vendor.product_patterns??'');
   const prior=existing.get(name.toLowerCase())||{};
   const payload={
    ...prior,
    vendor_name:name,
    manufacturer:String(vendor.manufacturer??prior.manufacturer??manufacturerPatterns),
    oui:String(vendor.oui??prior.oui??''),
    product_class:String(vendor.product_class??prior.product_class??productPatterns),
    model:String(vendor.model??prior.model??''),
    description:String(vendor.description??prior.description??''),
    parameter_prefix:String(vendor.parameter_prefix??prior.parameter_prefix??''),
    manufacturer_patterns:manufacturerPatterns||String(prior.manufacturer_patterns||''),
    product_patterns:productPatterns||String(prior.product_patterns||''),
    service_list_path:String(vendor.service_list_path??prior.service_list_path??''),
    lan_binding_path:String(vendor.lan_binding_path??prior.lan_binding_path??''),
    vlan_id_path:String(vendor.vlan_id_path??prior.vlan_id_path??''),
    http_wan_enable_path:String(vendor.http_wan_enable_path??prior.http_wan_enable_path??''),
    firewall_level_path:String(vendor.firewall_level_path??prior.firewall_level_path??''),
    super_admin_username_path:String(vendor.super_admin_username_path??prior.super_admin_username_path??''),
    super_admin_password_path:String(vendor.super_admin_password_path??prior.super_admin_password_path??''),
    user_admin_username_path:String(vendor.user_admin_username_path??prior.user_admin_username_path??''),
    user_admin_password_path:String(vendor.user_admin_password_path??prior.user_admin_password_path??''),
    parameter_paths:vendor.parameter_paths??prior.parameter_paths??'{}',
    match_priority:Number(vendor.match_priority??vendor.priority??prior.match_priority??100),
    is_active:Number(vendor.is_active??vendor.enabled??prior.is_active??1)?1:0
   };
   if(prior.id){payload.id=Number(prior.id);updated++;}else{payload.id=0;created++;}
   await api('/api/admin/acs/vendors',{method:'POST',body:JSON.stringify(payload)});
   existing.set(name.toLowerCase(),{...payload,id:prior.id||undefined});
  }
  await loadAcsVendorProfiles();
  showAdminToast('Import vendor selesai: '+created+' baru, '+updated+' diperbarui.','success');
 }catch(error){showAdminToast('Gagal import vendor: '+error.message,'error');}
 finally{event.target.value='';}
});


document.querySelectorAll('[data-vendor-subtab]').forEach(tab=>{
 tab.addEventListener('click',()=>{
  const selected=tab.dataset.vendorSubtab;
  document.querySelectorAll('[data-vendor-subtab]').forEach(item=>item.setAttribute('aria-selected',String(item===tab)));
  document.querySelectorAll('[data-vendor-subpanel]').forEach(panel=>{panel.hidden=panel.dataset.vendorSubpanel!==selected;});
 });
});
/* WiFi Security Config per Product Class. */
const wifiTokenState={productClasses:[],securityTypes:[]};
function splitWifiTokens(value){return [...new Set(String(value||'').split(',').map(v=>v.trim()).filter(Boolean))];}
function renderWifiTokens(type){
 const isProduct=type==='productClasses';
 const key=isProduct?'productClasses':'securityTypes';
 const box=$(isProduct?'acsWifiProductClassesBox':'acsWifiSecurityTypesBox');
 const input=$(isProduct?'acsWifiProductClassesInput':'acsWifiSecurityTypesInput');
 const hidden=$(isProduct?'acsWifiProductClasses':'acsWifiSecurityTypes');
 if(!box||!input||!hidden)return;
 box.querySelectorAll('.wifi-token').forEach(node=>node.remove());
 wifiTokenState[key].forEach((value,index)=>{
  const chip=document.createElement('span');chip.className='wifi-token';
  const label=document.createElement('span');label.textContent=value;
  const remove=document.createElement('button');remove.type='button';remove.textContent='×';remove.setAttribute('aria-label','Hapus '+value);
  remove.addEventListener('click',()=>{wifiTokenState[key].splice(index,1);renderWifiTokens(type);});
  chip.append(label,remove);box.insertBefore(chip,input);
 });
 hidden.value=wifiTokenState[key].join(', ');
}
function addWifiToken(type,value){
 const key=type==='productClasses'?'productClasses':'securityTypes';
 const clean=String(value||'').trim();
 if(clean&&!wifiTokenState[key].some(item=>item.toLowerCase()===clean.toLowerCase()))wifiTokenState[key].push(clean);
 renderWifiTokens(type);
}
function initWifiTokenInput(type){
 const isProduct=type==='productClasses';
 const input=$(isProduct?'acsWifiProductClassesInput':'acsWifiSecurityTypesInput');
 const box=$(isProduct?'acsWifiProductClassesBox':'acsWifiSecurityTypesBox');
 if(!input||input.dataset.initialized)return;
 input.dataset.initialized='1';
 const commit=()=>{const values=input.value.split(',');values.forEach(value=>addWifiToken(type,value));input.value='';};
 input.addEventListener('keydown',event=>{
  if(event.key==='Enter'||event.key===','){event.preventDefault();commit();}
  else if(event.key==='Backspace'&&!input.value){const key=isProduct?'productClasses':'securityTypes';wifiTokenState[key].pop();renderWifiTokens(type);}
 });
 input.addEventListener('blur',()=>{if(input.value.trim())commit();});
 box?.addEventListener('click',()=>input.focus());
}
function setWifiPasswordPath(value){
 const hidden=$('acsWifiPasswordPath'),input=$('acsWifiPasswordPathInput');
 if(hidden)hidden.value=String(value||'').trim();
 if(input)input.value=String(value||'').trim();
}
function closeAcsWifiConfigModal(){
 const modal=$('acsWifiConfigModal');if(modal)modal.hidden=true;
}
function resetAcsWifiConfigForm(){
 $('acsWifiConfigId').value='';
 if($('acsWifiVendorProfile'))$('acsWifiVendorProfile').value='';
 wifiTokenState.productClasses=[];wifiTokenState.securityTypes=[];
 renderWifiTokens('productClasses');renderWifiTokens('securityTypes');
 setWifiPasswordPath('');
 $('acsWifiProductClassesInput').value='';$('acsWifiSecurityTypesInput').value='';
 $('acsWifiConfigModalTitle').textContent='Add WiFi Security Config';
 $('saveAcsWifiConfig').textContent='Create Config';
 $('acsWifiConfigMsg').textContent='';
}
async function loadAcsWifiVendorOptions(selectedId=''){
 const select=$('acsWifiVendorProfile');if(!select)return;
 try{
  const result=await api('/api/admin/acs/vendors');
  const profiles=Array.isArray(result.profiles)?result.profiles:[];
  select.replaceChildren(new Option('Default bersama — berlaku untuk semua vendor',''));
  profiles.forEach(profile=>{
   if(!Number(profile.is_active))return;
   const label=profile.vendor_name+' — '+(profile.product_patterns||profile.product_class||profile.manufacturer||'');
   select.add(new Option(label,String(profile.id)));
  });
  select.value=String(selectedId||'');
 }catch(error){
  select.replaceChildren(new Option('Gagal memuat vendor profile',''));
  $('acsWifiConfigMsg').textContent='Gagal memuat vendor profile: '+error.message;
 }
}
async function openAcsWifiConfigModal(config){
 initWifiTokenInput('productClasses');initWifiTokenInput('securityTypes');
 resetAcsWifiConfigForm();
 await loadAcsWifiVendorOptions(config?.vendor_profile_id||'');
 if(config){
  $('acsWifiConfigId').value=config.id;
  wifiTokenState.productClasses=splitWifiTokens(config.product_classes);
  wifiTokenState.securityTypes=splitWifiTokens(config.security_types_mapping);
  renderWifiTokens('productClasses');renderWifiTokens('securityTypes');
  setWifiPasswordPath(config.password_parameter_path||'');
  $('acsWifiConfigModalTitle').textContent='Edit WiFi Security Config';
  $('saveAcsWifiConfig').textContent='Update Config';
 }
 $('acsWifiConfigModal').hidden=false;
 $('acsWifiProductClassesInput').focus();
}
$('acsWifiVendorProfile')?.addEventListener('change',async()=>{
 const id=$('acsWifiVendorProfile').value;
 if(!id)return;
 try{
  const result=await api('/api/admin/acs/vendors');
  const profile=(result.profiles||[]).find(item=>String(item.id)===String(id));
  if(profile&&!wifiTokenState.productClasses.length){
   const patterns=String(profile.product_patterns||profile.product_class||'').split(',').map(v=>v.trim()).filter(Boolean);
   patterns.forEach(value=>addWifiToken('productClasses',value));
  }
 }catch(error){$('acsWifiConfigMsg').textContent='Gagal membaca profil vendor: '+error.message;}
});
initWifiTokenInput('productClasses');initWifiTokenInput('securityTypes');
const wifiPathInput=$('acsWifiPasswordPathInput');
const wifiPathSuggestions=$('acsWifiPasswordPathSuggestions');
function chooseWifiPasswordPath(value){
 if(!value)return;
 setWifiPasswordPath(value);
 if(wifiPathSuggestions)wifiPathSuggestions.style.display='none';
}
wifiPathInput?.addEventListener('focus',()=>{if(wifiPathSuggestions)wifiPathSuggestions.style.display='block';});
wifiPathInput?.addEventListener('input',()=>{if($('acsWifiPasswordPath'))$('acsWifiPasswordPath').value=wifiPathInput.value.trim();});
wifiPathInput?.addEventListener('blur',()=>setTimeout(()=>{
 if(wifiPathSuggestions&&!wifiPathSuggestions.matches(':hover'))wifiPathSuggestions.style.display='none';
},250));
wifiPathSuggestions?.querySelectorAll('[data-wifi-path]').forEach(button=>{
 // Pilih pada pointerdown agar nilai tetap terpilih meskipun input kehilangan fokus.
 button.addEventListener('pointerdown',event=>{
  event.preventDefault();
  chooseWifiPasswordPath(button.dataset.wifiPath);
 });
 button.addEventListener('click',event=>{
  event.preventDefault();
  chooseWifiPasswordPath(button.dataset.wifiPath);
 });
});
function renderAcsWifiSecurityConfigs(items){
 const body=$('acsWifiSecurityConfigsBody');if(!body)return;
 body.replaceChildren();
 if(!items.length){
  const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=5;td.className='muted';td.textContent='Belum ada WiFi Security Config. Klik Add WiFi Config untuk menambahkan.';tr.append(td);body.append(tr);return;
 }
 items.forEach(item=>{
  const tr=document.createElement('tr');
  const info=document.createElement('td');
  const ident=document.createElement('div');ident.className='vendor-ident';
  const avatar=document.createElement('span');avatar.className='vendor-avatar';
  const firstClass=String(item.product_classes||'Konfigurasi Bersama').split(',')[0].trim();
  avatar.textContent=(firstClass.match(/[A-Za-z0-9]/)?.[0]||'W').toUpperCase();
  const detail=document.createElement('div');
  const name=document.createElement('div');name.className='vendor-name';name.textContent=item.vendor_name||firstClass||'WiFi Configuration';
  const desc=document.createElement('div');desc.className='vendor-desc';desc.textContent=item.vendor_name?'Vendor Profile · '+(firstClass||'Product Class'):'Product Class / ONT-ONU';
  detail.append(name,desc);ident.append(avatar,detail);info.append(ident);tr.append(info);

  const password=document.createElement('td');
  const passLabel=document.createElement('div');passLabel.className='vendor-config-label';passLabel.textContent='Password Parameter Path';
  const passValue=document.createElement('span');passValue.className='vendor-prefix-chip';passValue.textContent=item.password_parameter_path||'-';
  password.append(passLabel,passValue);tr.append(password);

  const security=document.createElement('td');
  const tokens=String(item.security_types_mapping||'').split(',').map(value=>value.trim()).filter(Boolean);
  if(tokens.length){
   tokens.forEach(value=>{const chip=document.createElement('span');chip.className='vendor-pattern-tag prod';chip.style.cssText='display:inline-block;margin:2px 4px 2px 0';chip.textContent=value;security.append(chip);});
  }else{const empty=document.createElement('span');empty.className='vendor-desc';empty.textContent='Belum ditentukan';security.append(empty);}
  tr.append(security);

  const status=document.createElement('td');
  const active=document.createElement('span');active.className='vendor-status-chip';active.textContent='Configured';status.append(active);tr.append(status);

  const actions=document.createElement('td');actions.className='vendor-row-actions';
  const edit=document.createElement('button');edit.type='button';edit.className='vendor-edit-btn';edit.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20h9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';edit.title='Edit';edit.setAttribute('aria-label','Edit');edit.addEventListener('click',()=>openAcsWifiConfigModal(item));
  const del=document.createElement('button');del.type='button';del.className='vendor-delete-btn';del.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 11v5m4-5v5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';del.title='Hapus';del.setAttribute('aria-label','Hapus');
  del.addEventListener('click',async()=>{if(!confirm('Hapus konfigurasi WiFi untuk Product Class '+item.product_classes+'?'))return;try{await api('/api/admin/acs/wifi-security/'+item.id,{method:'DELETE'});await loadAcsWifiSecurityConfigs();showAdminToast('WiFi Security Config berhasil dihapus.','success');}catch(e){showAdminToast('Gagal menghapus konfigurasi: '+e.message,'error');}});
  actions.append(edit,del);tr.append(actions);body.append(tr);
 });
}
async function loadAcsWifiSecurityConfigs(){
 const body=$('acsWifiSecurityConfigsBody');if(!body)return;
 try{const result=await api('/api/admin/acs/wifi-security');renderAcsWifiSecurityConfigs(Array.isArray(result.configs)?result.configs:[]);}
 catch(e){body.textContent='Gagal memuat WiFi Security Config: '+e.message;}
}
$('addAcsWifiConfig')?.addEventListener('click',()=>openAcsWifiConfigModal());
$('cancelAcsWifiConfig')?.addEventListener('click',closeAcsWifiConfigModal);
$('acsWifiConfigModal')?.addEventListener('click',e=>{if(e.target===$('acsWifiConfigModal'))closeAcsWifiConfigModal();});
$('saveAcsWifiConfig')?.addEventListener('click',async()=>{
 const button=$('saveAcsWifiConfig');
 const payload={id:Number($('acsWifiConfigId').value)||0,vendor_profile_id:Number($('acsWifiVendorProfile')?.value)||0,product_classes:$('acsWifiProductClasses').value.trim(),password_parameter_path:$('acsWifiPasswordPath').value.trim(),security_types_mapping:$('acsWifiSecurityTypes').value.trim()};
 if(payload.vendor_profile_id>0&&!payload.product_classes){$('acsWifiConfigMsg').textContent='Product Class wajib diisi untuk konfigurasi khusus vendor.';return;}
 if(!payload.password_parameter_path){$('acsWifiConfigMsg').textContent='Password Parameter Path wajib diisi.';return;}
 button.disabled=true;$('acsWifiConfigMsg').textContent='Menyimpan konfigurasi...';
 try{const result=await api('/api/admin/acs/wifi-security',{method:'POST',body:JSON.stringify(payload)});closeAcsWifiConfigModal();await loadAcsWifiSecurityConfigs();showAdminToast(result.message||'WiFi Security Config berhasil disimpan.','success');}
 catch(e){$('acsWifiConfigMsg').textContent=e.message;showAdminToast('Gagal menyimpan konfigurasi: '+e.message,'error');}
 finally{button.disabled=false;}
});
$('exportAcsWifiConfig')?.addEventListener('click',async()=>{
 try{const result=await api('/api/admin/acs/wifi-security');const blob=new Blob([JSON.stringify({format:'acs-wifi-security-config',version:1,configs:result.configs||[]},null,2)],{type:'application/json'});const url=URL.createObjectURL(blob);const link=document.createElement('a');link.href=url;link.download='acs-wifi-security-config.json';link.click();URL.revokeObjectURL(url);}
 catch(e){showAdminToast('Export gagal: '+e.message,'error');}
});
$('importAcsWifiConfig')?.addEventListener('click',()=>$('importAcsWifiConfigFile')?.click());
$('importAcsWifiConfigFile')?.addEventListener('change',async event=>{
 const file=event.target.files?.[0];if(!file)return;
 try{
  // Accept current exports and legacy JSON field names (including spaced/PascalCase keys).
  // Remove UTF-8 BOM correctly before parsing JSON (legacy exports may include it).
  const raw=(await file.text()).replace(/^\uFEFF/,'').trim();
  const parsed=JSON.parse(raw);
  const pick=(object,aliases)=>{
   if(!object||typeof object!=='object'||Array.isArray(object))return '';
   const normalizeKey=key=>String(key).normalize('NFKC').toLowerCase().replace(/[^a-z0-9]/g,'');
   const wanted=new Set(aliases.map(normalizeKey));
   for(const [key,value] of Object.entries(object)){
    if(wanted.has(normalizeKey(key))&&value!==null&&value!==undefined&&typeof value!=='object')return String(value).trim();
   }
   return '';
  };
  // Support current exports, legacy exports, and common wrapper names.
  const findItems=(value,depth=0)=>{
   if(depth>3||value==null)return [];
   if(Array.isArray(value))return value;
   if(typeof value!=='object')return [];
   const keys=['configs','wifi_security_configs','wifiSecurityConfigs','wifi_configs','wifiConfigs','items','records','data'];
   for(const key of keys){
    if(Object.prototype.hasOwnProperty.call(value,key)){
     const found=findItems(value[key],depth+1);
     if(found.length)return found;
    }
   }
   // A single configuration object is also accepted.
   const hasProduct=['product_classes','product_class','productClasses','productClass','Product Class','ProductClass'].some(key=>Object.prototype.hasOwnProperty.call(value,key));
   const hasPath=['password_parameter_path','password_param_path','passwordParameterPath','passwordParamPath','Password Parameter Path','PasswordParameterPath','password_path'].some(key=>Object.prototype.hasOwnProperty.call(value,key));
   return hasProduct&&hasPath?[value]:[];
  };
  const items=findItems(parsed);
  if(!Array.isArray(items)||!items.length)throw new Error('Format file tidak memiliki daftar konfigurasi WiFi.');
  const current=await api('/api/admin/acs/wifi-security');
  const normalize=value=>String(value||'').split(',').map(v=>v.trim().toLowerCase()).filter(Boolean).sort().join(',');
  const existing=new Map((current.configs||[]).map(row=>[String(Number(row.vendor_profile_id)||0)+'|'+normalize(row.product_classes),row]));
  let created=0,updated=0;
  for(let index=0;index<items.length;index++){
   const item=items[index];
   const classes=pick(item,['product_classes','product_class','productClasses','productClass','Product Class','ProductClass','product_class_name']);
   const path=pick(item,['password_parameter_path','password_param_path','passwordParameterPath','passwordParamPath','Password Parameter Path','PasswordParameterPath','password_path']);
   const security=pick(item,['security_types_mapping','security_types','securityTypesMapping','securityTypes','Security Types','SecurityTypes']);
   const vendorProfileId=Number(pick(item,['vendor_profile_id','vendorProfileId','Vendor Profile ID']))||0;
   // Product Class is optional for shared/default configs; vendor-scoped configs require it.
   if((vendorProfileId>0&&!classes)||!path){
    const missing=[vendorProfileId>0&&!classes?'Product Class':'',!path?'Password Parameter Path':''].filter(Boolean).join(' dan ');
    throw new Error('Konfigurasi ke-'+(index+1)+' tidak memiliki '+missing+'. Periksa nama kolom pada file JSON.');
   }
   const prior=existing.get(String(vendorProfileId)+'|'+normalize(classes));
   const payload={vendor_profile_id:vendorProfileId,product_classes:classes,password_parameter_path:path,security_types_mapping:security};
   if(prior){payload.id=Number(prior.id);updated++;}else{created++;}
   await api('/api/admin/acs/wifi-security',{method:'POST',body:JSON.stringify(payload)});
   existing.set(String(vendorProfileId)+'|'+normalize(classes),{...payload,id:prior?.id});
  }
  await loadAcsWifiSecurityConfigs();
  showAdminToast('Import WiFi selesai: '+created+' baru, '+updated+' diperbarui.','success');
 }catch(e){showAdminToast('Import gagal: '+e.message,'error');}
 finally{event.target.value='';}
});
if($('acsWifiSecurityConfigsBody'))loadAcsWifiSecurityConfigs();


// Pengaturan HIOSO OLT.
$('saveHiosoSettings').onclick=async()=>{
 const button=$('saveHiosoSettings');
 button.disabled=true;
 $('hiosoSettingsMsg').textContent='Menyimpan pengaturan HIOSO...';

 try{
  await api('/api/admin/settings',{
   method:'PUT',
   body:JSON.stringify({
    hiosoUrl:$('hiosoUrl').value,
    hiosoUsername:$('hiosoUsername').value,
    hiosoPassword:$('hiosoPassword').value
   })
  });

  showAdminToast('Pengaturan HIOSO berhasil disimpan.','success');
  await loadSettings();
 }catch(e){
  showAdminToast('Gagal menyimpan pengaturan HIOSO: '+e.message,'error');
 }finally{
  button.disabled=false;
 }
};

$('toggleHiosoPassword').onclick=()=>{
 const field=$('hiosoPassword');
 field.type=field.type==='password'?'text':'password';
 const visible=field.type==='text';
 $('toggleHiosoPassword').setAttribute('aria-label',visible?'Sembunyikan password':'Tampilkan password');
};

// Pemeriksaan koneksi manual dari sisi kanan status pada setiap kartu.
function setSettingsConnectionBadge(id,state,label){
 const el=$(id);
 if(!el)return;
 el.className='connection-pill '+state;
 el.replaceChildren();
 const dot=document.createElement('span');
 dot.className='connection-dot';
 el.append(dot,document.createTextNode(label));
}
async function checkGenieacsConnection(){
 const button=$('checkGenieacsConnection');
 if(button)button.disabled=true;
 setSettingsConnectionBadge('genieacsConnectionStatus','is-checking','Memeriksa...');
 try{
  const health=await api('/api/admin/genieacs/test');
  const connected=health.checks?.genieacs?.status==='healthy';
  setSettingsConnectionBadge('genieacsConnectionStatus',connected?'is-connected':'is-disconnected',connected?'Terhubung':'Terputus');
 }catch(error){
  setSettingsConnectionBadge('genieacsConnectionStatus','is-disconnected','Terputus');
 }finally{if(button)button.disabled=false;}
}
async function checkHiosoConnection(){
 const button=$('checkHiosoConnection');
 if(button)button.disabled=true;
 setSettingsConnectionBadge('hiosoConnectionStatus','is-checking','Memeriksa...');
 try{
  const result=await api('/api/admin/hioso/test',{method:'POST'});
  setSettingsConnectionBadge('hiosoConnectionStatus',result.success?'is-connected':'is-disconnected',result.success?'Terhubung':'Terputus');
 }catch(error){
  setSettingsConnectionBadge('hiosoConnectionStatus','is-disconnected','Terputus');
 }finally{if(button)button.disabled=false;}
}
$('checkGenieacsConnection')?.addEventListener('click',checkGenieacsConnection);
$('checkHiosoConnection')?.addEventListener('click',checkHiosoConnection);
if($('genieacsConnectionStatus'))checkGenieacsConnection();
if($('hiosoConnectionStatus'))checkHiosoConnection();

$('uploadLogo').onclick=async()=>{
 const file=$('logoFile').files[0];
 if(!file){showAdminToast('Pilih file logo terlebih dahulu.','error');return;}
 if(file.size>2*1024*1024){showAdminToast('Ukuran maksimal logo 2 MB.','error');return;}
 const form=new FormData();form.append('logo',file);
 $('uploadLogo').disabled=true;
 try{
  const d=await api('/api/admin/logo',{method:'POST',body:form});
  setLogo(d.logoUrl);$('logoFile').value='';
  showAdminToast('Logo berhasil diperbarui.','success');
 }catch(e){showAdminToast('Gagal mengunggah logo: '+e.message,'error');}
 finally{$('uploadLogo').disabled=false;}
};

$('deleteLogo').onclick=async()=>{
 if(!confirm('Yakin ingin menghapus logo aplikasi?'))return;
 try{
  await api('/api/admin/logo',{method:'DELETE'});
  setLogo('');showAdminToast('Logo berhasil dihapus.','success');
 }catch(e){showAdminToast('Gagal menghapus logo: '+e.message,'error');}
};

$('saveCredentials').onclick=async()=>{
 $('saveCredentials').disabled=true;
 try{
  await api('/api/admin/credentials',{method:'PUT',body:JSON.stringify({
   username:$('newUsername').value,
   currentPassword:$('currentPassword').value,
   newPassword:$('newPassword').value
  })});
  $('currentAdminUsername').value=$('newUsername').value;
  $('credentialMsg').textContent='Akun berhasil diperbarui.';
  $('currentPassword').value='';$('newPassword').value='';
 }catch(e){$('credentialMsg').textContent=e.message;}
 finally{$('saveCredentials').disabled=false;}
};


function formatBytes(bytes){
 const value=Number(bytes);
 if(!Number.isFinite(value)||value<0)return '-';
 if(value===0)return '0 B';
 const units=['B','KB','MB','GB','TB'];
 const index=Math.min(Math.floor(Math.log(value)/Math.log(1024)),units.length-1);
 return (value/Math.pow(1024,index)).toFixed(index===0?0:2)+' '+units[index];
}

async function loadMonitoringMetrics(){
 const target=$('monitoringMetrics');
 const message=$('metricsMessage');
 const button=$('refreshMetrics');
 if(button)button.disabled=true;
 message.textContent='Mengambil metrik server...';

 try{
  const d=await api('/api/admin/monitoring/metrics');
  const disk=d.disk||{};
  const memory=d.phpMemory||{};
  target.replaceChildren();

  const grid=document.createElement('div');
  grid.className='monitor-grid';

  function addMetric(title,value,detail,percent,kind){
   const box=document.createElement('div');
   box.className='monitor-box';

   const heading=document.createElement('div');
   heading.className='muted';
   heading.textContent=title;

   const number=document.createElement('div');
   number.className='monitor-value';
   number.textContent=value;

   const track=document.createElement('div');
   track.className='monitor-track';

   const fill=document.createElement('div');
   fill.className='monitor-fill';
   fill.style.width=Math.max(0,Math.min(100,Number(percent)||0))+'%';
   if(kind)fill.classList.add(kind);
   track.appendChild(fill);

   const meta=document.createElement('div');
   meta.className='monitor-meta';
   meta.textContent=detail;

   box.append(heading,number,track,meta);
   grid.appendChild(box);
  }

  if(disk.available){
   const used=Number(disk.usedPercent)||0;
   addMetric(
    'Penyimpanan Disk',
    used.toFixed(2)+'% terpakai',
    formatBytes(disk.usedBytes)+' digunakan · '+formatBytes(disk.freeBytes)+' tersedia',
    used,
    used>=90?'danger':(used>=75?'warning':'')
   );
   const total=document.createElement('p');
   total.className='muted';
   total.textContent='Total kapasitas: '+formatBytes(disk.totalBytes);
   grid.lastChild.appendChild(total);
  }else{
   addMetric('Penyimpanan Disk','Tidak tersedia','Informasi disk tidak dapat dibaca.',0,'');
  }

  const used=Number(memory.usedBytes)||0;
  const limit=Number(memory.limitBytes)||0;
  const percent=limit>0?(used/limit)*100:0;
  addMetric(
   'Memori PHP',
   formatBytes(used),
   'Batas PHP: '+(memory.limit||'Tidak diketahui')+' · Puncak: '+formatBytes(memory.peakBytes),
   percent,
   percent>=90?'danger':(percent>=75?'warning':'')
  );

  target.appendChild(grid);

  const runtime=document.createElement('p');
  runtime.className='muted';
  runtime.style.marginTop='14px';
  runtime.textContent='PHP '+(d.runtime?.phpVersion||'-')+
   ' · SAPI '+(d.runtime?.sapi||'-')+
   ' · Pemeriksaan '+(d.checkedAt||'-');
  target.appendChild(runtime);

  message.textContent='Metrik berhasil diperbarui.';
 }catch(e){
  target.textContent='Gagal mengambil metrik: '+e.message;
  message.textContent='Periksa koneksi aplikasi dan coba kembali.';
 }finally{
  if(button)button.disabled=false;
 }
}

async function loadApplicationLogs(){
 const result=$('appLogResults');
 const message=$('appLogMessage');
 const button=$('searchAppLogs');
 if(button)button.disabled=true;

 message.textContent='Memuat log aplikasi...';
 result.replaceChildren();

 try{
  const params=new URLSearchParams();
  params.set('date',$('appLogDate').value);
  params.set('level',$('appLogLevel').value);
  params.set('q',$('appLogSearch').value.trim());
  params.set('limit',$('appLogLimit').value);

  const d=await api('/api/admin/monitoring/application-logs?'+params.toString());
  const logs=Array.isArray(d.logs)?d.logs:[];

  const summary=document.createElement('p');
  summary.className='muted';
  summary.textContent='Tanggal '+d.date+' · '+d.count+' baris ditemukan'+
   (d.truncated?' · Pembacaan dibatasi pada 512 KB terakhir':'');
  result.appendChild(summary);

  if(!logs.length){
   const empty=document.createElement('div');
   empty.className='otp-empty';
   empty.textContent=d.message||'Tidak ada log yang sesuai dengan filter.';
   result.appendChild(empty);
  }else{
   const list=document.createElement('div');
   list.className='monitor-log-list';

   logs.forEach(item=>{
    const card=document.createElement('div');
    card.className='monitor-log';

    const head=document.createElement('div');
    head.className='monitor-log-head';

    const level=document.createElement('span');
    level.className='monitor-log-level '+String(item.level||'info').toLowerCase();
    level.textContent=String(item.level||'info');

    head.appendChild(level);

    const content=document.createElement('div');
    content.className='monitor-log-message';
    content.textContent=String(item.message||'');

    card.append(head,content);
    list.appendChild(card);
   });

   result.appendChild(list);
  }

  message.textContent='Log berhasil dimuat.';
 }catch(e){
  result.textContent='Gagal membaca log: '+e.message;
  message.textContent='Pemeriksaan log gagal.';
 }finally{
  if(button)button.disabled=false;
 }
}

function resetApplicationLogFilters(){
 const now=new Date();
 const localDate=new Date(now.getTime()-now.getTimezoneOffset()*60000)
  .toISOString().slice(0,10);
 $('appLogDate').value=localDate;
 $('appLogLevel').value='all';
 $('appLogSearch').value='';
 $('appLogLimit').value='50';
 loadApplicationLogs();
}

function healthLabel(status){
 return status==='healthy'?'Normal':(status==='warning'?'Perlu perhatian':'Tidak tersedia');
}
async function loadSystemHealth(){
 const button=$('refreshHealth');
 const list=$('healthChecks');
 if(button)button.disabled=true;
 $('healthMessage').textContent='Memeriksa layanan...';
 try{
  const data=await api('/api/admin/health');
  const status=data.status||'down';
  $('healthOverall').textContent=status==='healthy'?'Semua layanan normal':(status==='warning'?'Ada layanan perlu perhatian':'Ada layanan tidak tersedia');
  $('healthOverallDot').className='dot '+(status==='healthy'?'ok':(status==='warning'?'warning':'bad'));
  $('healthCheckedAt').textContent='Pemeriksaan: '+(data.checkedAt||'-');
  list.replaceChildren();
  const labels={database:'Database',genieacs:'GenieACS API',gowa:'WhatsApp GOWA',hioso:'OLT HIOSO',telegram:'Telegram Bot'};
  Object.entries(data.checks||{}).forEach(([key,item])=>{
   const row=document.createElement('div');
   row.className='status';
   const dot=document.createElement('span');
   dot.className='dot '+(item.status==='healthy'?'ok':(item.status==='warning'?'warning':'bad'));
   const body=document.createElement('div');
   const title=document.createElement('strong');
   title.textContent=labels[key]||key;
   const detail=document.createElement('div');
   detail.className='muted';
   detail.textContent=(item.message||healthLabel(item.status))+' · '+Number(item.durationMs||0)+' ms · '+healthLabel(item.status);
   body.append(title,detail);
   row.append(dot,body);
   if(key==='hioso'||key==='telegram'){
    const configButton=document.createElement('button');
    configButton.type='button';
    configButton.className='secondary';
    configButton.textContent='Konfigurasi';
    configButton.setAttribute('aria-label','Buka konfigurasi '+labels[key]);
    configButton.style.cssText='margin-left:auto;white-space:nowrap;flex:none';
    configButton.addEventListener('click',()=>{
     const settingsTab=document.querySelector('.tab[data-tab="settings"]');
     if(settingsTab)settingsTab.click();
     window.setTimeout(()=>{
      const target=document.getElementById(key==='hioso'?'hiosoSettingsCard':'telegramBotSettings');
      if(target)target.scrollIntoView({behavior:'smooth',block:'start'});
     },120);
    });
    row.appendChild(configButton);
   }
   list.appendChild(row);
  });
  $('healthRuntime').textContent='PHP '+(data.runtime?.phpVersion||'-')+' · Environment '+(data.runtime?.environment||'-');
  $('healthMessage').textContent='Pemeriksaan selesai.';
 }catch(e){
  $('healthOverall').textContent='Pemeriksaan gagal';
  $('healthOverallDot').className='dot bad';
  $('healthCheckedAt').textContent='Status tidak dapat dimuat.';
  list.textContent=e.message;
  $('healthRuntime').textContent='';
  $('healthMessage').textContent='Periksa koneksi aplikasi dan coba kembali.';
 }finally{
  if(button)button.disabled=false;
 }
}
$('checkWa').onclick=refreshWa;
$('refreshHealth').onclick=loadSystemHealth;
$('refreshMetrics').onclick=loadMonitoringMetrics;
$('searchAppLogs').onclick=loadApplicationLogs;
$('resetAppLogs').onclick=resetApplicationLogFilters;
$('appLogSearch').addEventListener('keydown',e=>{
 if(e.key==='Enter')loadApplicationLogs();
});


$('refreshWaDevices').onclick=loadWaDevices;
$('saveWaDevice').onclick=saveWaDevice;
$('waCreateDeviceAlt').onclick=()=>createNewWaDevice();
$('createWaDevice').onclick=async()=>{
 if(selectedWaDeviceIsConnected()){showWaAlreadyConnectedWarning();return;}
 await createNewWaDevice();
};
$('waPairByPhone').onclick=async()=>{
 if(selectedWaDeviceIsConnected()){showWaAlreadyConnectedWarning();return;}
 await createNewWaDevice();
 if(newWaPairDeviceId)await showPhonePairing();
};
$('showPhonePairing').onclick=showPhonePairing;
$('requestWaPairCode').onclick=requestWaPairCode;
$('backToWaQr').onclick=backToWaQr;
$('copyWaPairCode').onclick=()=>GenUI.copy($('waPairCodeValue').textContent);
$('refreshNewWaQr').onclick=requestNewWaQr;
let customerCache=[];
let customerSummary={excellent:0,fair:0,poor:0,offline:0};
let customerRxRanges={excellent:-25,fair:-26};
function customerRxClass(value){
 const rx=Number(value);
 if(value===null||value===undefined||value===''||!Number.isFinite(rx))return 'unavailable';
 if(rx>=customerRxRanges.excellent)return 'excellent';
 if(rx>=customerRxRanges.fair)return 'fair';
 return 'poor';
}
let customerPage=1;
let customerHasMore=false;
let customerPerPage=10;
let customerAllCache=[];
let customerTotal=0;
let customerSearchTimer=null;
let customerFilterTimer=null;
let customerOdpOptionsLoaded=false;

function customerDeviceDetailUrl(item){
 const deviceId=String(item.id??'').trim();
 if(!deviceId)return '';
 const bytes=new TextEncoder().encode(deviceId);
 let binary='';
 bytes.forEach(byte=>{binary+=String.fromCharCode(byte);});
 const encoded=btoa(binary).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');
 return '/admin/devices/device-'+encoded;
}

function updateCustomerOdpOptions(){
 const select=$('customerOdpFilter');
 if(!select)return;
 const current=select.value;
 const values=[...new Set(customerAllCache.map(item=>String(item.odp||'').trim()).filter(Boolean))]
  .sort((a,b)=>a.localeCompare(b,'id'));
 select.innerHTML='<option value="">All ODP</option>'+values.map(value=>'<option value="'+escapeOtpHtml(value)+'">'+escapeOtpHtml(value)+'</option>').join('');
 if(values.includes(current))select.value=current;
 else if(current)select.value='';
 customerOdpOptionsLoaded=true;
}

function formatLastInformRelative(value){
 const date=value instanceof Date?value:new Date(value);
 if(Number.isNaN(date.getTime()))return '-';
 const seconds=Math.max(0,Math.floor((Date.now()-date.getTime())/1000));
 if(seconds<60)return 'now';
 const minutes=Math.floor(seconds/60);
 if(minutes<60)return minutes+' menit lalu';
 const hours=Math.floor(minutes/60);
 if(hours<24){
  const remainingMinutes=minutes%60;
  return hours+' jam'+(remainingMinutes?' '+remainingMinutes+' menit':'')+' lalu';
 }
 const days=Math.floor(hours/24);
 if(days<30){
  const remainingHours=hours%24;
  return days+' hari'+(remainingHours?' '+remainingHours+' jam':'')+' lalu';
 }
 return date.toLocaleString('id-ID');
}

function updateLastInformLabels(){
 document.querySelectorAll('[data-last-inform]').forEach(element=>{
  element.textContent=formatLastInformRelative(element.getAttribute('data-last-inform'));
 });
}

let customerSelectedIds=new Set();
function renderCustomers(){
 const result=$('customerResult');
 const query=$('customerSearch').value.trim();
 const filtered=customerCache; // server sudah mencari pada SELURUH perangkat GenieACS sebelum pagination

 const summary=customerSummary||{excellent:0,fair:0,poor:0,offline:0};
 $('customerExcellentCount').textContent=summary.excellent??0;
 $('customerFairCount').textContent=summary.fair??0;
 $('customerPoorCount').textContent=summary.poor??0;
 $('customerOfflineCount').textContent=summary.offline??0;
 $('customerFooterInfo').textContent='Menampilkan '+filtered.length+' dari '+customerTotal+' perangkat'+(query?' yang cocok':'');

 if(!filtered.length){
  result.innerHTML='<div class="customer-empty">'+(query?'Tidak ditemukan perangkat yang cocok di seluruh data GenieACS.':'Belum ada perangkat pada halaman ini.')+'</div>';
 }else{
  const rows=filtered.map(item=>{
   const lastInform=item.lastInform
    ? '<span data-last-inform="'+escapeOtpHtml(item.lastInform)+'" title="'+escapeOtpHtml(new Date(item.lastInform).toLocaleString('id-ID'))+'">'+escapeOtpHtml(formatLastInformRelative(item.lastInform))+'</span>'
    : '-';
   const rx=Number.isFinite(Number(item.rxPower)) && item.rxPower!==null
    ? Number(item.rxPower) : null;
   const signalClass=customerRxClass(rx);
   const signalText=rx===null?'—':escapeOtpHtml(rx+' dBm');
   const status=String(item.status||'offline').toLowerCase()==='online';
   const tag=item.phone
    ? '<span class="customer-tag">'+escapeOtpHtml(item.phone)+'</span>'
    : '<span class="customer-na">N/A</span>';
   const checked=customerSelectedIds.has(String(item.id||''))?' checked':'';
   return '<tr>'+
    '<td class="customer-select-cell"><input type="checkbox" class="customer-row-select" data-device-id="'+escapeOtpHtml(item.id||'')+'" aria-label="Pilih ONT" '+(!item.id?'disabled':'')+checked+'></td>'+
    '<td>'+tag+'</td>'+
    '<td><strong>'+escapeOtpHtml(item.model||'-')+'</strong></td>'+
    '<td>'+escapeOtpHtml(item.odp||'-')+'</td>'+
    '<td><span class="customer-power '+signalClass+'">'+signalText+'</span></td>'+
    '<td><span class="customer-device-status '+(status?'online':'offline')+'">'+(status?'online':'offline')+'</span></td>'+
    '<td>'+escapeOtpHtml(item.pppoe||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.ssid||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.device??'-')+'</td>'+
    '<td>'+(item.wanBridge!==null&&item.wanBridge!==undefined&&String(item.wanBridge).trim()!==''
     ? '<span class="customer-bridge">'+escapeOtpHtml(item.wanBridge)+'</span>'
     : '<span class="customer-bridge unavailable">—</span>')+'</td>'+
    '<td>'+lastInform+'</td>'+
    '<td><div class="customer-row-actions">'+
     '<button type="button" class="customer-action refresh" data-device-id="'+escapeOtpHtml(item.id||'')+'" title="Summon All - Refresh seluruh parameter" aria-label="Summon All" '+(!item.id?'disabled':'')+'>↻</button>'+
     (customerDeviceDetailUrl(item)
      ? '<a class="customer-action view" title="Lihat detail ONT" aria-label="Lihat detail ONT" href="'+escapeOtpHtml(customerDeviceDetailUrl(item))+'">⌕</a>'
      : '<button type="button" class="customer-action view" title="ID perangkat GenieACS belum tersedia" aria-label="Detail ONT belum tersedia" disabled>⌕</button>')+
     '<button type="button" class="customer-action delete" data-device-id="'+escapeOtpHtml(item.id||'')+'" title="Hapus ONT dari GenieACS" aria-label="Hapus ONT" '+(!item.id?'disabled':'')+'>🗑</button>'+
    '</div></td>'+
   '</tr>';
  }).join('');
  result.innerHTML='<div class="customer-table-wrap"><table class="customer-table customer-ont-table">'+
   '<thead><tr><th class="customer-select-cell"><input type="checkbox" id="customerSelectAll" aria-label="Pilih semua ONT pada halaman ini"></th><th>Tags</th><th>ProductClass</th><th>ODP</th><th>RxPower</th><th>Status</th><th>PPPoE</th><th>SSID</th><th>Device</th><th>WanBridge</th><th>Last Inform</th><th>Actions ⚙</th></tr></thead>'+
   '<tbody>'+rows+'</tbody></table></div>';
 }
 updateCustomerBulkActions();
 $('customerPrev').disabled=customerPage<=1;
 $('customerNext').disabled=!customerHasMore;
 $('customerPageInfo').textContent=String(customerPage);
}

function openCustomerSignalModal(type){
 const labels={excellent:'Excellent Signal',fair:'Fair Signal',poor:'Poor Signal',offline:'Offline'};
 const modal=$('customerSignalModal');
 // Pindahkan popup langsung ke body agar tidak terpotong stacking context
 // dari layout/header halaman admin.
 if(modal && modal.parentElement!==document.body) document.body.appendChild(modal);
 const body=$('customerSignalModalBody');
 const title=$('customerSignalModalTitle');
 if(!modal||!body||!title)return;
 const rows=customerAllCache.filter(item=>{
  const online=String(item.status||'offline').toLowerCase()==='online';
  const rx=item.rxPower===null||item.rxPower===undefined||item.rxPower===''?null:Number(item.rxPower);
  if(type==='offline')return !online;
  if(!online||rx===null||!Number.isFinite(rx))return false;
  if(type==='excellent')return rx>=customerRxRanges.excellent;
  if(type==='fair')return rx<customerRxRanges.excellent&&rx>=customerRxRanges.fair;
  return rx<customerRxRanges.fair;
 });
 title.textContent=labels[type]||'Daftar Perangkat';
 if(!rows.length){
  body.innerHTML='<div class="customer-empty">Tidak ada perangkat pada kategori ini di halaman yang sedang dimuat.</div>';
 }else{
  body.innerHTML='<div class="customer-signal-modal-count">'+rows.length+' perangkat</div><div class="customer-signal-modal-table-wrap"><table class="customer-signal-modal-table"><thead><tr><th>Nomor WhatsApp</th><th>ProductClass</th><th>RX Power</th><th>Status</th><th>PPPoE</th><th>Device</th><th>Last Inform</th></tr></thead><tbody>'+
   rows.map(item=>{
    const last=item.lastInform?formatLastInformRelative(item.lastInform):'-';
    return '<tr><td>'+escapeOtpHtml(item.phone||'N/A')+'</td><td>'+escapeOtpHtml(item.model||'-')+'</td><td>'+escapeOtpHtml(item.rxPower??'-')+' dBm</td><td>'+escapeOtpHtml(item.status||'offline')+'</td><td>'+escapeOtpHtml(item.pppoe||'-')+'</td><td>'+escapeOtpHtml(item.device??'-')+'</td><td>'+escapeOtpHtml(last)+'</td></tr>';
   }).join('')+'</tbody></table></div>';
 }
 modal.hidden=false;modal.setAttribute('aria-hidden','false');document.body.classList.add('customer-modal-open');
 const close=modal.querySelector('[data-signal-close]');if(close)close.focus();
}
function closeCustomerSignalModal(){
 const modal=$('customerSignalModal');if(!modal)return;
 modal.hidden=true;modal.setAttribute('aria-hidden','true');document.body.classList.remove('customer-modal-open');
}
document.querySelectorAll('[data-signal-filter]').forEach(button=>{
 button.addEventListener('click',()=>openCustomerSignalModal(button.dataset.signalFilter));
});
document.querySelectorAll('#customerSignalModal [data-signal-close]').forEach(button=>button.addEventListener('click',closeCustomerSignalModal));
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!$('customerSignalModal').hidden)closeCustomerSignalModal();});
async function loadCustomers(page=1){
 const result=$('customerResult');
 const button=$('customers');

 customerPage=Math.max(1,page);
 button.disabled=true;
 $('customerLoadStatus').textContent='Memuat dari GenieACS...';
 result.innerHTML='<div class="customer-empty">Mengambil data perangkat dari GenieACS...</div>';

 try{
  const searchQuery=$('customerSearch').value.trim();
  const data=await api(
   '/api/admin/genieacs/devices?page='+customerPage+
   '&perPage='+customerPerPage+
   '&q='+encodeURIComponent(searchQuery)+
   '&status='+encodeURIComponent($('customerStatusFilter')?.value||'')+
   '&odp='+encodeURIComponent($('customerOdpFilter')?.value||'')
  );

  if(!data.success || !Array.isArray(data.devices)){
   throw new Error(data.message||'Respons daftar perangkat GenieACS tidak valid.');
  }

  customerCache=data.devices;
  customerAllCache=Array.isArray(data.signalDevices)?data.signalDevices:data.devices;
  updateCustomerOdpOptions();
  customerSummary=data.summary||{excellent:0,fair:0,poor:0,offline:0};
  customerRxRanges=data.rxPowerRanges||customerRxRanges;
  customerTotal=Number(data.total)||0;
  customerHasMore=!!data.hasMore;
  renderCustomers();
 }catch(e){
  customerCache=[];
  customerAllCache=[];
  customerSummary={excellent:0,fair:0,poor:0,offline:0};
  customerHasMore=false;
  customerTotal=0;
  $('customerCount').textContent='0';
  $('customerLoadStatus').textContent='Gagal dimuat';
  result.innerHTML='<div class="customer-empty customer-error">'+
   escapeOtpHtml(e.message)+'</div>';
  $('customerPrev').disabled=customerPage<=1;
  $('customerNext').disabled=true;
  $('customerPageInfo').textContent='Halaman '+customerPage;
 }finally{
  button.disabled=false;
 }
}

// Tombol lihat memakai tautan native agar navigasi tetap berjalan
// meskipun event handler halaman lain melakukan preventDefault.
let ontDeleteConfirmResolve=null;
function confirmOntDelete(deviceId){
 const modal=$('ontDeleteConfirmModal');
 const device=$('ontDeleteConfirmDevice');
 if(!modal){
  showAdminToast('Dialog konfirmasi Hapus ONT tidak ditemukan. Muat ulang halaman.', 'error');
  return Promise.resolve(false);
 }

 // Letakkan modal langsung di body agar tidak tertutup atau terpotong
 // oleh overflow/transform pada panel tabel ONT.
 if(modal.parentElement!==document.body) document.body.appendChild(modal);

 if(device)device.textContent=deviceId;
 modal.hidden=false;
 modal.setAttribute('aria-hidden','false');
 document.body.classList.add('ont-confirm-open');
 $('ontDeleteConfirmCancel')?.focus();

 return new Promise(resolve=>{ontDeleteConfirmResolve=resolve;});
}
function closeOntDeleteConfirm(confirmed){
 const modal=$('ontDeleteConfirmModal');
 if(!modal||modal.hidden)return;
 modal.hidden=true;
 modal.setAttribute('aria-hidden','true');
 document.body.classList.remove('ont-confirm-open');
 const resolve=ontDeleteConfirmResolve;
 ontDeleteConfirmResolve=null;
 if(resolve)resolve(!!confirmed);
}
$('ontDeleteConfirmCancel')?.addEventListener('click',()=>closeOntDeleteConfirm(false));
$('ontDeleteConfirmAccept')?.addEventListener('click',()=>closeOntDeleteConfirm(true));
$('ontDeleteConfirmModal')?.addEventListener('click',event=>{
 if(event.target===$('ontDeleteConfirmModal')||event.target.classList.contains('ont-confirm-backdrop'))closeOntDeleteConfirm(false);
});
document.addEventListener('keydown',event=>{
 if(event.key==='Escape'&&!$('ontDeleteConfirmModal')?.hidden)closeOntDeleteConfirm(false);
});

function updateCustomerBulkActions(){
 const ids=customerCache.map(item=>String(item.id||'')).filter(Boolean);
 const selected=ids.filter(id=>customerSelectedIds.has(id));
 if($('customerBulkActions'))$('customerBulkActions').hidden=selected.length===0;
 if($('customerSelectedCount'))$('customerSelectedCount').textContent=String(selected.length);
 const all=$('customerSelectAll');
 if(all){all.checked=ids.length>0&&selected.length===ids.length;all.indeterminate=selected.length>0&&selected.length<ids.length;}
}
$('customerResult').addEventListener('change',event=>{
 const checkbox=event.target.closest('input.customer-row-select');
 if(checkbox){
  const id=String(checkbox.dataset.deviceId||'');
  if(id){if(checkbox.checked)customerSelectedIds.add(id);else customerSelectedIds.delete(id);}
  updateCustomerBulkActions();return;
 }
 if(event.target.id==='customerSelectAll'){
  customerCache.forEach(item=>{const id=String(item.id||'');if(id){if(event.target.checked)customerSelectedIds.add(id);else customerSelectedIds.delete(id);}});
  renderCustomers();
 }
});
async function runCustomerBulkAction(action){
 const ids=customerCache.map(item=>String(item.id||'')).filter(id=>customerSelectedIds.has(id));
 if(!ids.length)return;
 if(action==='delete'&&!await confirmOntDelete(ids.length+' perangkat ONT terpilih'))return;
 const summon=$('customerBulkSummon'),remove=$('customerBulkDelete');
 summon.disabled=true;remove.disabled=true;
 try{
  if(action==='summon'){
   showAdminToast('Summon sedang berjalan untuk '+ids.length+' ONT. Mengirim task ke GenieACS...','loading',0);
   const response=await api('/api/admin/genieacs/devices/summon-bulk',{
    method:'POST',
    body:JSON.stringify({deviceIds:ids,objectName:''})
   });
   const success=Number(response.successCount||0);
   const failed=Number(response.failedCount||0);
   if(failed===0){
    showAdminToast('Summon berhasil: '+success+' dari '+ids.length+' ONT. Task diterima GenieACS.','success');
   }else if(success===0){
    showAdminToast('Summon gagal: '+failed+' dari '+ids.length+' ONT tidak berhasil dikirim.','error',5000);
   }else{
    showAdminToast('Summon selesai sebagian: '+success+' berhasil, '+failed+' gagal dari '+ids.length+' ONT.','warning',5000);
   }
   return;
  }

  let success=0;const failed=[];
  for(const deviceId of ids){
   try{
    await api('/api/admin/genieacs/device/delete',{method:'POST',body:JSON.stringify({deviceId})});
    customerSelectedIds.delete(deviceId);
    success++;
   }catch(error){failed.push(deviceId+': '+error.message);}
  }
  showAdminToast(
   success+' dari '+ids.length+' ONT berhasil dihapus'+(failed.length?'; '+failed.length+' gagal':''),
   failed.length?'error':'success'
  );
  await loadCustomers(customerPage);
 }catch(error){
  showAdminToast((action==='summon'?'Summon gagal: ':'Aksi ONT gagal: ')+error.message,'error',5000);
 }finally{
  summon.disabled=false;remove.disabled=false;updateCustomerBulkActions();
 }
}
$('customerBulkSummon')?.addEventListener('click',()=>runCustomerBulkAction('summon'));
$('customerBulkDelete')?.addEventListener('click',()=>runCustomerBulkAction('delete'));
$('customerResult').addEventListener('click',async event=>{
 const remove=event.target.closest('button.customer-action.delete');
 if(remove){
  const deviceId=remove.dataset.deviceId;
  if(!deviceId)return;
  if(!await confirmOntDelete(deviceId))return;
  remove.disabled=true;
  remove.classList.add('is-loading');
  try{
   const response=await api('/api/admin/genieacs/device/delete',{method:'POST',body:JSON.stringify({deviceId})});
   showAdminToast(response.message||'Perangkat berhasil dihapus dari GenieACS.','success');
   await loadCustomers(customerPage);
  }catch(error){
   showAdminToast('Hapus ONT gagal: '+error.message,'error');
  }finally{
   remove.disabled=false;
   remove.classList.remove('is-loading');
  }
  return;
 }
 const refresh=event.target.closest('button.customer-action.refresh');
 if(refresh){
  const deviceId=refresh.dataset.deviceId;
  if(!deviceId)return;
  refresh.disabled=true;
  refresh.classList.add('is-loading');
  showAdminToast('Summon sedang berjalan. Mengirim task ke GenieACS...','loading',0);
  try{
   let response;
   try{
    response=await api('/api/admin/genieacs/device/summon',{method:'POST',body:JSON.stringify({deviceId,objectName:''})});
   }catch(firstError){
    // Kompatibilitas sementara untuk server yang belum memuat route alias /summon.
    if(firstError.status!==404)throw firstError;
    response=await api('/api/admin/genieacs/device/refresh',{method:'POST',body:JSON.stringify({deviceId,objectName:''})});
   }
   showAdminToast(response.message||'Summon berhasil dikirim. Task diterima GenieACS.','success');
  }catch(error){
   showAdminToast('Summon gagal: '+error.message,'error',5000);
  }finally{
   refresh.disabled=false;
   refresh.classList.remove('is-loading');
  }
  return;
 }
 const link=event.target.closest('a.customer-action.view');
 if(link && !link.getAttribute('href'))event.preventDefault();
});
$('customers').onclick=()=>loadCustomers(customerPage);
$('customerStatusFilter')?.addEventListener('change',()=>loadCustomers(1));
$('customerOdpFilter')?.addEventListener('change',()=>loadCustomers(1));
$('customerSearch').addEventListener('input',()=>{
 if(customerSearchTimer)clearTimeout(customerSearchTimer);
 customerSearchTimer=setTimeout(()=>loadCustomers(1),350);
});
$('customerPrev').onclick=()=>loadCustomers(customerPage-1);
$('customerNext').onclick=()=>loadCustomers(customerPage+1);
$('customerPageSize')?.addEventListener('change',event=>{customerPerPage=Math.max(10,Math.min(100,Number(event.target.value)||10));loadCustomers(1);});
$('logs').onclick=async()=>{
 try{$('logsResult').textContent=JSON.stringify(await api('/api/admin/logs'),null,2);}
 catch(e){$('logsResult').textContent=e.message;}
};
function escapeOtpHtml(value){
 return String(value??'').replace(/[&<>"']/g,char=>({
  '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
 }[char]));
}
async function loadOtpDeliveryLogs(){
 const result=$('otpDeliveryLogsResult');
 result.innerHTML='<p class="muted">Memuat riwayat OTP...</p>';
 try{
  const params=new URLSearchParams();
  const from=$('otpLogFrom').value;
  const to=$('otpLogTo').value;
  const phone=$('otpLogPhone').value.trim();
  const status=$('otpLogStatus').value;
  if(from) params.set('from',from);
  if(to) params.set('to',to);
  if(phone) params.set('phone',phone);
  if(status) params.set('status',status);
  const query=params.toString();
  const data=await api('/api/admin/otp-delivery-logs'+(query?'?'+query:''));
  const labels={sent:'Berhasil',failed:'Gagal',customer_not_found:'Nomor tidak ditemukan',system_error:'Gangguan sistem',rate_limited:'Dibatasi'};
  if(!data.logs.length){
   result.innerHTML='<div class="otp-empty">Tidak ada riwayat OTP yang sesuai dengan filter.</div>';
   return;
  }
  const rows=data.logs.map(item=>{
   const success=item.status==='sent';
   const statusLabel=labels[item.status]||item.status;
   return '<tr>'+
    '<td>#'+escapeOtpHtml(item.id)+'</td>'+
    '<td><span class="otp-status '+(success?'ok':'fail')+'">'+escapeOtpHtml(statusLabel)+'</span></td>'+
    '<td>'+escapeOtpHtml(item.phone)+'</td>'+
    '<td>'+escapeOtpHtml(item.device_id||'-')+'</td>'+
    '<td>'+escapeOtpHtml(item.created_at)+'</td>'+
    '<td>'+escapeOtpHtml(item.message||'-')+'</td>'+
   '</tr>';
  }).join('');
  result.innerHTML='<p class="muted">Ditemukan '+escapeOtpHtml(data.count)+' riwayat (maksimal 100 terbaru).</p>'+
   '<div class="otp-table-wrap"><table class="otp-table">'+
    '<thead><tr><th>ID</th><th>Status</th><th>Nomor WhatsApp</th><th>Device</th><th>Waktu</th><th>Keterangan</th></tr></thead>'+
    '<tbody>'+rows+'</tbody></table></div>';
 }catch(e){
  result.textContent=e.message;
 }
}
$('otpDeliveryLogs').onclick=loadOtpDeliveryLogs;
$('otpLogReset').onclick=()=>{
 $('otpLogFrom').value='';
 $('otpLogTo').value='';
 $('otpLogPhone').value='';
 $('otpLogStatus').value='';
 loadOtpDeliveryLogs();
};
$('logout').onclick=async()=>{
 try{await api('/api/admin/auth/logout',{method:'POST'});location.reload();}
 catch(e){alert(e.message);}
};

$('appLogDate').value=new Date(
 Date.now()-new Date().getTimezoneOffset()*60000
).toISOString().slice(0,10);




/* ADMIN MANAGEMENT */
let currentAdminId = 0;

function adminManagementCell(row, value, className=''){
 const cell=document.createElement('td');
 cell.textContent=value ?? '-';
 if(className) cell.className=className;
 row.appendChild(cell);
 return cell;
}

async function loadAdminManagement(){
 const table=$('adminManagementTable');
 const message=$('adminManagementMessage');
 const info=$('adminManagementInfo');

 if(!table)return;

 table.replaceChildren();
 message.textContent='Memuat daftar administrator...';
 info.textContent='';

 try{
  const data=await api('/api/admin/management');
  const admins=Array.isArray(data.admins)?data.admins:[];

  if(!admins.length){
   const row=document.createElement('tr');
   const cell=document.createElement('td');
   cell.colSpan=7;
   cell.textContent='Belum ada akun administrator.';
   row.appendChild(cell);
   table.appendChild(row);
  }else{
   admins.forEach(admin=>{
    const row=document.createElement('tr');

    adminManagementCell(row,admin.id);
    adminManagementCell(row,admin.username);
    adminManagementCell(row,admin.whatsapp_phone);

    const roleCell=adminManagementCell(row,admin.role);
    roleCell.className='customer-device';

    const statusCell=document.createElement('td');
    const status=document.createElement('span');
    status.className='customer-status '+(
     Number(admin.is_active)===1?'active':'inactive'
    );
    status.textContent=Number(admin.is_active)===1?'Aktif':'Nonaktif';
    statusCell.appendChild(status);
    row.appendChild(statusCell);

    const verified=admin.whatsapp_verified_at
     ? 'Terverifikasi'
     : 'Belum diverifikasi';

    const verifiedCell=adminManagementCell(row,verified);
    if(admin.whatsapp_verified_at){
     verifiedCell.className='customer-device';
    }

    const actionCell=document.createElement('td');

    // Akun yang sedang digunakan tidak boleh diedit atau dinonaktifkan dari baris ini.
    if(Number(admin.id)!==currentAdminId){
     const actionWrap=document.createElement('div');
     actionWrap.className='admin-management-actions';

    const editButton=document.createElement('button');
    editButton.type='button';
    editButton.className='secondary admin-icon-button';
    editButton.title='Edit admin';
    editButton.setAttribute('aria-label','Edit admin');
    editButton.innerHTML='<span aria-hidden="true">✎</span>';
    editButton.addEventListener('click',()=>openAdminEdit(admin));

    const isActive=Number(admin.is_active)===1;
    const statusButton=document.createElement('button');
    statusButton.type='button';
    statusButton.className='admin-status-switch '+(isActive?'is-on':'is-off');
    statusButton.title=isActive?'Nonaktifkan admin':'Aktifkan admin';
    statusButton.setAttribute('aria-label',statusButton.title);
    statusButton.setAttribute('aria-pressed',isActive?'true':'false');
    statusButton.innerHTML='<span class="admin-status-switch-thumb"></span>';
    statusButton.addEventListener('click',()=>toggleAdminStatus(admin));

     actionWrap.append(editButton,statusButton);
     actionCell.appendChild(actionWrap);
    }else{
     actionCell.textContent='—';
     actionCell.className='muted';
    }
    row.appendChild(actionCell);

    table.appendChild(row);
   });
  }

  message.textContent='Daftar administrator berhasil dimuat.';
  info.textContent='Total administrator: '+admins.length;
 }catch(error){
  const row=document.createElement('tr');
  const cell=document.createElement('td');
  cell.colSpan=7;
  cell.textContent='Gagal memuat daftar: '+error.message;
  row.appendChild(cell);
  table.appendChild(row);
  message.textContent='Pemeriksaan daftar administrator gagal.';
 }
}

async function createAdminAccount(event){
 event.preventDefault();

 const form=$('createAdminForm');
 const button=$('createAdminSubmit');
 const message=$('createAdminMessage');

 if(!form || !form.reportValidity())return;

 const payload={
  username:$('newAdminUsername').value.trim(),
  whatsapp_phone:$('newAdminPhone').value.trim(),
  password:$('newAdminPassword').value
 };

 button.disabled=true;
 message.textContent='Membuat akun administrator...';

 try{
  const result=await api('/api/admin/management',{
   method:'POST',
   body:JSON.stringify(payload)
  });

  $('adminManagementMessage').textContent=result.message||'Akun admin berhasil dibuat.';
  form.reset();
  closeCreateAdmin();
  await loadAdminManagement();
 }catch(error){
  message.textContent='Gagal membuat akun: '+error.message;
 }finally{
  button.disabled=false;
 }
}

let editingAdminId = null;

function openAdminEdit(admin){
 const card=$('editAdminCard');
 if(!card || !['admin','superadmin'].includes(admin.role))return;

 editingAdminId=Number(admin.id);
 $('editAdminUsername').value=admin.username||'';
 $('editAdminPhone').value=admin.whatsapp_phone||'';
 $('editAdminRole').value=admin.role||'admin';
 $('editAdminPassword').value='';
 $('editAdminMessage').textContent='';
 card.hidden=false;
 document.body.classList.add('wa-modal-open');
 $('closeAdminEdit')?.focus();
}

function closeAdminEdit(){
 editingAdminId=null;
 $('editAdminForm').reset();
 $('editAdminCard').hidden=true;
 document.body.classList.remove('wa-modal-open');
 $('editAdminMessage').textContent='';
}

async function saveAdminEdit(event){
 event.preventDefault();
 if(!editingAdminId)return;

 const form=$('editAdminForm');
 if(!form.reportValidity())return;

 const button=$('saveAdminEdit');
 const message=$('editAdminMessage');
 const payload={
  username:$('editAdminUsername').value.trim(),
  whatsapp_phone:$('editAdminPhone').value.trim(),
  role:$('editAdminRole').value,
  password:$('editAdminPassword').value
 };

 button.disabled=true;
 message.textContent='Menyimpan perubahan...';

 try{
  const result=await api('/api/admin/management/'+editingAdminId,{
   method:'PUT',
   body:JSON.stringify(payload)
  });
  message.textContent=result.message||'Data admin berhasil diperbarui.';
  await loadAdminManagement();
  closeAdminEdit();
 }catch(error){
  message.textContent='Gagal menyimpan: '+error.message;
 }finally{
  button.disabled=false;
 }
}


function showAdminToast(message,type='success',duration=2600){
 let toast=document.getElementById('adminActionToast');
 if(!toast){
  toast=document.createElement('div');
  toast.id='adminActionToast';
  toast.className='admin-action-toast';
  toast.setAttribute('role','status');
  toast.setAttribute('aria-live','polite');
  document.body.appendChild(toast);
 }
 toast.textContent=message;
 const state=['success','error','loading','warning'].includes(type)?type:'success';
 toast.className='admin-action-toast is-'+state;
 toast.classList.add('is-visible');
 clearTimeout(showAdminToast.timer);
 showAdminToast.timer=null;
 if(duration>0){
  showAdminToast.timer=setTimeout(()=>toast.classList.remove('is-visible'),duration);
 }
}

async function toggleAdminStatus(admin){
 if(admin.role!=='admin')return;

 const currentlyActive=Number(admin.is_active)===1;
 const action=currentlyActive?'menonaktifkan':'mengaktifkan';

 if(!window.confirm('Yakin ingin '+action+' akun '+admin.username+'?'))return;

 try{
  const result=await api('/api/admin/management/'+Number(admin.id),{
   method:'PUT',
   body:JSON.stringify({is_active:!currentlyActive})
  });
  showAdminToast(result.message||'Status akun berhasil diperbarui.','success');
  await loadAdminManagement();
 }catch(error){
  showAdminToast('Gagal mengubah status akun: '+error.message,'error');
 }
}

function openCreateAdmin(){
 const modal=$('createAdminCard');
 if(!modal)return;
 $('createAdminMessage').textContent='';
 modal.hidden=false;
 document.body.classList.add('wa-modal-open');
 $('newAdminUsername')?.focus();
}

function closeCreateAdmin(){
 const modal=$('createAdminCard');
 if(!modal)return;
 modal.hidden=true;
 document.body.classList.remove('wa-modal-open');
 $('createAdminMessage').textContent='';
}

(function initAdminManagement(){
 // Tempatkan popup Manajemen Admin langsung di body agar berada di atas
 // header sticky dan tidak terpengaruh stacking context layout halaman.
 ['createAdminCard','editAdminCard'].forEach(id=>{
  const modal=document.getElementById(id);
  if(modal && modal.parentElement!==document.body){
   document.body.appendChild(modal);
  }
 });

 const form=$('createAdminForm');
 const refresh=$('refreshAdminManagement');
 $('openCreateAdmin')?.addEventListener('click',openCreateAdmin);
 $('closeCreateAdmin')?.addEventListener('click',closeCreateAdmin);
 Array.from($('createAdminCard')?.querySelectorAll?.('[data-create-admin-close]') || []).forEach(el=>{
  el.addEventListener('click',closeCreateAdmin);
 });

 if(form){
  form.addEventListener('submit',createAdminAccount);
 }

 const editForm=$('editAdminForm');
 const cancelEdit=$('cancelAdminEdit');

 if(editForm){
  editForm.addEventListener('submit',saveAdminEdit);
 }

 if(cancelEdit){
  cancelEdit.addEventListener('click',closeAdminEdit);
 }
 $('closeAdminEdit')?.addEventListener('click',closeAdminEdit);
 Array.from($('editAdminCard')?.querySelectorAll?.('[data-admin-edit-close]') || []).forEach(el=>{
  el.addEventListener('click',closeAdminEdit);
 });

 if(refresh){
  refresh.addEventListener('click',loadAdminManagement);
 }

 // Tutup popup tambah/edit admin dengan tombol Escape.
 document.addEventListener('keydown',event=>{
  if(event.key!=='Escape')return;
  const createModal=$('createAdminCard');
  const editModal=$('editAdminCard');
  if(createModal && !createModal.hidden){
   event.preventDefault();
   closeCreateAdmin();
  }else if(editModal && !editModal.hidden){
   event.preventDefault();
   closeAdminEdit();
  }
 },true);
})();

function setupAdminAccountMenu(admin){
 const username=String(admin?.username||'Administrator');
 const role=admin?.role==='superadmin'?'Superadmin':'Admin';
 const initials=username.trim().split(/\\s+/).slice(0,2).map(part=>part.charAt(0).toUpperCase()).join('')||'A';
 ['adminHeaderUsername','adminDropdownUsername'].forEach(id=>{
  const el=document.getElementById(id);
  if(el)el.textContent=username;
 });
 ['adminHeaderRole','adminDropdownRole'].forEach(id=>{
  const el=document.getElementById(id);
  if(el)el.textContent=role;
 });
 ['adminHeaderAvatar','adminDropdownAvatar'].forEach(id=>{
  const el=document.getElementById(id);
  if(el)el.textContent=initials;
 });
}

async function init(){
 let d={admin:{}};
 let statusError=null;

 try{
  d=await api('/api/admin/status');
  setupAdminAccountMenu(d.admin||{});
  currentAdminId=Number(d.admin?.id||0);
 }catch(error){
  if(error && error.status===401){
   window.location.replace('/admin/login?next='+encodeURIComponent(location.pathname));
   return;
  }
  statusError=error;
  console.error('Admin status check failed:',error);
 }

 const page=document.body.dataset.adminPage || 'dashboard';

 // Halaman ONU tetap harus mencoba memuat daftar GenieACS meskipun
 // endpoint status admin mengalami gangguan; sebelumnya init berhenti di sini.
 try{
  if(page==='dashboard'){
   await loadDashboardOnus();
  }else if(page==='onu'){
   await loadCustomers();
  }else if(page==='otp-logs'){
   await loadOtpDeliveryLogs();
  }else if(page==='app-logs'){
   await loadApplicationLogs();
  }else if(page==='whatsapp'){
   await loadSettings();
   await loadWaDevices();
   startAutoWaRefresh();
  }else if(page==='health'){
   await loadSystemHealth();
   await loadMonitoringMetrics();
  }else if(page==='settings'){
   await loadSettings();
  }else if(page==='account'){
   $('currentAdminUsername').value=d.admin?.username||'';
   $('newUsername').value=d.admin?.username||'';
  }else if(page==='admin-management'){
   if(d.admin?.role!=='superadmin'){
    window.location.replace('/admin/dashboard');
    return;
   }
   await loadAdminManagement();
  }
 }catch(error){
  statusError=statusError||error;
  console.error('Admin page initialization failed:',error);
 }

 if(statusError){
  let notice=document.getElementById('adminInitError');
  if(!notice){
   notice=document.createElement('div');
   notice.id='adminInitError';
   notice.setAttribute('role','alert');
   notice.style.cssText='margin:12px 0;padding:12px 14px;border:1px solid #b45309;border-radius:8px;background:#78350f;color:#fff;font-size:13px';
   const content=document.querySelector('.admin-page-content')||document.querySelector('.admin-content')||document.body;
   content.prepend(notice);
  }
  notice.textContent='Sebagian data admin gagal dimuat. Halaman tetap mencoba memuat data utama. Detail: '+(statusError?.message||'Kesalahan tidak diketahui');
 }
}

init().catch(error=>console.error('Admin initialization error:',error));

/* ADMIN THEME SWITCH */
(function initAdminTheme(){
    const toggle = document.getElementById('adminThemeToggle');
    if (!toggle) return;

    function applyTheme(theme) {
        const selected = theme === 'light' ? 'light' : 'dark';
        document.documentElement.dataset.theme = selected;

        try {
            localStorage.setItem('admin-theme', selected);
        } catch(e) {}

        toggle.setAttribute(
            'aria-label',
            selected === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'
        );

        toggle.setAttribute(
            'title',
            selected === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'
        );
    }

    applyTheme(document.documentElement.dataset.theme);

    toggle.addEventListener('click', function(){
        const current = document.documentElement.dataset.theme;
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });
})();

/* DASHBOARD SYSTEM OVERVIEW */
async function loadDashboardOverview(){
    const button = $('dashboardOverviewRefresh');
    const message = $('dashboardOverviewMessage');

    if(button) button.disabled = true;
    message.textContent = 'Memeriksa layanan dan sumber daya server...';

    const statusLabels = {
        healthy: 'Normal',
        warning: 'Perlu perhatian',
        down: 'Tidak tersedia'
    };

    const services = [
        ['database', 'overviewDatabase', 'overviewDatabaseDetail'],
        ['genieacs', 'overviewGenieacs', 'overviewGenieacsDetail'],
        ['gowa', 'overviewGowa', 'overviewGowaDetail']
    ];

    try {
        const withTimeout = (promise, ms, label) => Promise.race([
            promise,
            new Promise((_, reject) => setTimeout(
                () => reject(new Error(label + ' melebihi batas waktu pemeriksaan.')),
                ms
            ))
        ]);

        const results = await Promise.allSettled([
            withTimeout(api('/api/admin/health'), 12000, 'Pemeriksaan layanan'),
            withTimeout(api('/api/admin/monitoring/metrics'), 8000, 'Monitoring server')
        ]);

        const healthResult = results[0];
        const metricsResult = results[1];

        if(healthResult.status === 'fulfilled'){
            const data = healthResult.value;

            services.forEach(([key, valueId, detailId]) => {
                const item = data.checks?.[key];
                $(valueId).textContent = item
                    ? (statusLabels[item.status] || 'Tidak diketahui')
                    : 'Tidak tersedia';

                $(detailId).textContent = item
                    ? (item.message || '-')
                    : 'Data layanan tidak tersedia';
            });
        }else{
            services.forEach(([, valueId, detailId]) => {
                $(valueId).textContent = 'Gagal diperiksa';
                $(detailId).textContent = healthResult.reason?.message || 'Koneksi gagal';
            });
        }

        if(metricsResult.status === 'fulfilled'){
            const data = metricsResult.value;
            const disk = data.disk || {};
            const memory = data.phpMemory || {};

            if(disk.available){
                const percent = Math.max(0, Math.min(100, Number(disk.usedPercent) || 0));
                $('overviewDisk').textContent = percent.toFixed(1) + '% terpakai';
                $('overviewDiskBar').style.width = percent + '%';
                $('overviewDiskBar').className =
                    percent >= 90 ? 'danger' : (percent >= 75 ? 'warning' : '');

                $('overviewDiskDetail').textContent =
                    formatBytes(disk.usedBytes) + ' digunakan dari ' +
                    formatBytes(disk.totalBytes);
            }else{
                $('overviewDisk').textContent = 'Tidak tersedia';
                $('overviewDiskBar').style.width = '0%';
                $('overviewDiskDetail').textContent = 'Data disk tidak dapat dibaca';
            }

            const used = Number(memory.usedBytes) || 0;
            const limit = Number(memory.limitBytes) || 0;
            const percent = limit > 0
                ? Math.max(0, Math.min(100, used / limit * 100))
                : 0;

            $('overviewMemory').textContent = formatBytes(used);
            $('overviewMemoryBar').style.width = percent + '%';
            $('overviewMemoryBar').className =
                percent >= 90 ? 'danger' : (percent >= 75 ? 'warning' : '');

            $('overviewMemoryDetail').textContent =
                'Batas PHP: ' + (memory.limit || 'Tidak diketahui') +
                ' · Puncak: ' + formatBytes(memory.peakBytes);
        }else{
            $('overviewDisk').textContent = 'Gagal dimuat';
            $('overviewMemory').textContent = 'Gagal dimuat';
            $('overviewDiskDetail').textContent = 'Tidak dapat mengambil metrik disk';
            $('overviewMemoryDetail').textContent = 'Tidak dapat mengambil metrik memori';
        }

        message.textContent =
            healthResult.status === 'fulfilled' && metricsResult.status === 'fulfilled'
                ? 'Ringkasan sistem berhasil diperbarui.'
                : 'Sebagian informasi sistem gagal dimuat.';

    }catch(error){
        message.textContent = 'Gagal memuat ringkasan: ' + error.message;
    }finally{
        if(button) button.disabled = false;
    }
}


/* DASHBOARD ONT DISTRIBUTION: GenieACS + Network Map ODP + Vendor Profile */
let dashboardOntDistributionLoading = false;
let dashboardOntDistributionDevices = [];

function dashboardOntRenderBars(targetId, groups, groupType) {
    const target = $(targetId);
    if (!target) return;
    target.replaceChildren();
    const totalOnline = groups.reduce((sum, item) => sum + Number(item.online || 0), 0);
    const totalOffline = groups.reduce((sum, item) => sum + Number(item.offline || 0), 0);
    const total = totalOnline + totalOffline;
    if (!total) {
        const empty = document.createElement('p');
        empty.className = 'muted';
        empty.textContent = 'Belum ada data.';
        target.appendChild(empty);
        return;
    }

    const chart = document.createElement('div');
    chart.className = 'dashboard-ont-category-chart';
    const pie = document.createElement('div');
    pie.className = 'dashboard-ont-category-pie';
    const segments = [];
    const stops = [];
    let cursor = 0;
    if (groupType === 'all') {
        const onlineEnd = totalOnline / total * 100;
        stops.push('#22c55e 0 ' + onlineEnd + '%', '#ef4444 ' + onlineEnd + '% 100%');
        segments.push({start:0,end:onlineEnd,name:'Online',status:'online',groupType:'all'});
        if (onlineEnd < 100) segments.push({start:onlineEnd,end:100,name:'Offline',status:'offline',groupType:'all'});
    } else {
        groups.forEach((item, index) => {
            const itemOnline = Number(item.online || 0);
            const itemOffline = Number(item.offline || 0);
            const itemTotal = itemOnline + itemOffline;
            if (!itemTotal) return;
            // Give every ODP/Product Class its own hue. Online uses the stronger shade,
            // Offline uses a lighter shade of the same hue to retain status meaning.
            const hue = Math.round((index * 137.508 + 18) % 360);
            const onlineColor = 'hsl(' + hue + ' 72% 46%)';
            const offlineColor = 'hsl(' + hue + ' 58% 76%)';
            const categoryStart = cursor;
            const categoryEnd = categoryStart + itemTotal / total * 100;
            const onlineEnd = categoryStart + itemOnline / total * 100;
            if (itemOnline > 0) {
                stops.push(onlineColor + ' ' + categoryStart + '% ' + onlineEnd + '%');
                segments.push({start:categoryStart,end:onlineEnd,name:item.name,status:'online',groupType});
            }
            if (itemOffline > 0) {
                stops.push(offlineColor + ' ' + onlineEnd + '% ' + categoryEnd + '%');
                segments.push({start:onlineEnd,end:categoryEnd,name:item.name,status:'offline',groupType});
            }
            item._dashboardOnlineColor = onlineColor;
            item._dashboardOfflineColor = offlineColor;
            cursor = categoryEnd;
        });
    }
    pie.style.background = 'conic-gradient(' + stops.join(',') + ')';
    const hole = document.createElement('span');
    hole.className = 'dashboard-ont-category-hole';
    hole.innerHTML = '<strong>' + total + '</strong><small>ONT</small>';
    pie.appendChild(hole);
    pie._dashboardSegments = segments;
    pie._dashboardGroupType = groupType;
    pie.setAttribute('role','button');
    pie.tabIndex = 0;
    pie.setAttribute('aria-label','Diagram lingkaran. Klik irisan untuk melihat perangkat.');
    chart.appendChild(pie);

    const legend = document.createElement('div');
    legend.className = 'dashboard-ont-category-legend';
    if (groupType === 'all') {
        [{name:'Online',count:totalOnline,color:'online',status:'online'},{name:'Offline',count:totalOffline,color:'offline',status:'offline'}].forEach(item => {
            const entry = document.createElement('button');
            entry.type = 'button';
            entry.className = 'dashboard-ont-category-legend-item';
            entry.innerHTML = '<i class="dashboard-ont-legend-' + item.color + '"></i><span>' + item.name + '</span><strong>' + item.count + '</strong>';
            entry.addEventListener('click', () => openDashboardOntModal('all','',item.status));
            legend.appendChild(entry);
        });
    } else {
        groups.forEach(item => {
            const entry = document.createElement('div');
            entry.className = 'dashboard-ont-category-legend-item';
            const swatches = document.createElement('span');
            swatches.className = 'dashboard-ont-category-swatches';
            const onlineSwatch = document.createElement('i');
            onlineSwatch.className = 'dashboard-ont-category-swatch';
            onlineSwatch.style.background = item._dashboardOnlineColor || '#22c55e';
            const offlineSwatch = document.createElement('i');
            offlineSwatch.className = 'dashboard-ont-category-swatch';
            offlineSwatch.style.background = item._dashboardOfflineColor || '#ef4444';
            swatches.append(onlineSwatch,offlineSwatch);
            const label = document.createElement('span');
            label.textContent = item.name;
            const counts = document.createElement('strong');
            counts.textContent = item.online + ' / ' + item.offline;
            const sub = document.createElement('small');
            sub.textContent = 'Online / Offline';
            entry.append(swatches,label,counts,sub);
            legend.appendChild(entry);
        });
    }
    chart.appendChild(legend);
    const hint = document.createElement('p');
    hint.className = 'dashboard-ont-chart-hint';
    hint.textContent = groupType === 'all'
        ? 'Klik bagian hijau atau merah untuk melihat daftar ONT.'
        : 'Setiap kategori memiliki warna berbeda; warna lebih pekat = Online, warna lebih muda = Offline. Klik irisan untuk melihat ONT.';
    target.append(chart,hint);
}

async function loadDashboardOntDistribution() {
    if (dashboardOntDistributionLoading) return;
    dashboardOntDistributionLoading = true;
    const button = $('dashboardOntDistributionRefresh');
    const message = $('dashboardOntDistributionMessage');
    if (button) button.disabled = true;
    if (message) message.textContent = 'Mengambil status GenieACS dan relasi Mapping Area...';
    try {
        const result = await api('/api/admin/network-map');
        if (!result || result.success !== true || !result.genieacs_available) {
            throw new Error('GenieACS tidak tersedia. Periksa koneksi ACS.');
        }
        const devices = Array.isArray(result.genieacs_devices) ? result.genieacs_devices : [];
        const nodes = Array.isArray(result.nodes) ? result.nodes : [];
        const nodeByDevice = new Map();
        const nodeById = new Map(nodes.map(node => [String(node.id), node]));
        nodes.forEach(node => {
            if (node.node_type === 'ont' && node.genieacs_device_id) {
                nodeByDevice.set(String(node.genieacs_device_id), node);
            }
        });
        const overall = {name:'Seluruh perangkat GenieACS',online:0,offline:0};
        const odpGroups = new Map();
        const productClassGroups = new Map();
        devices.forEach(device => {
            const isOnline = String(device.status).toLowerCase() === 'online';
            if (isOnline) overall.online++; else overall.offline++;
            const productClass = String(device.product_class || 'Belum teridentifikasi').trim() || 'Belum teridentifikasi';
            if (!productClassGroups.has(productClass)) productClassGroups.set(productClass,{name:productClass,online:0,offline:0});
            const productClassGroup = productClassGroups.get(productClass);
            if (isOnline) productClassGroup.online++; else productClassGroup.offline++;
            const mapNode = nodeByDevice.get(String(device.device_id || ''));
            let odpName = 'Belum terhubung ke ODP';
            if (mapNode && mapNode.parent_id) {
                const parent = nodeById.get(String(mapNode.parent_id));
                if (parent && String(parent.node_type).toLowerCase() === 'odp') odpName = parent.name || 'ODP tanpa nama';
                else if (parent) odpName = 'Parent bukan ODP: ' + (parent.name || parent.node_type);
            } else if (mapNode) {
                odpName = 'ONT tanpa ODP';
            }
            device._dashboardOdp = odpName;
            device._dashboardProductClass = productClass;
            if (!odpGroups.has(odpName)) odpGroups.set(odpName,{name:odpName,online:0,offline:0});
            const odpGroup = odpGroups.get(odpName);
            if (isOnline) odpGroup.online++; else odpGroup.offline++;
        });
        dashboardOntDistributionDevices = devices;
        dashboardOntRenderBars('dashboardOntGenieacs', [overall], 'all');
        dashboardOntRenderBars('dashboardOntByOdp', [...odpGroups.values()].sort((a,b)=>(b.online+b.offline)-(a.online+a.offline)), 'odp');
        dashboardOntRenderBars('dashboardOntByProductClass', [...productClassGroups.values()].sort((a,b)=>(b.online+b.offline)-(a.online+a.offline)), 'productClass');
        const linkedCount = devices.filter(device => nodeByDevice.has(String(device.device_id || ''))).length;
        $('dashboardOntSource').textContent = 'Sumber: GenieACS · ' + devices.length + ' perangkat · ' + linkedCount + ' terhubung ke node ONT Mapping Area · ' + (devices.length-linkedCount) + ' belum terhubung';
        if (message) message.textContent = 'Data berhasil diperbarui · ' + new Date().toLocaleString('id-ID');
    } catch (error) {
        $('dashboardOntSource').textContent = 'Data GenieACS belum dapat dibaca.';
        ['dashboardOntGenieacs','dashboardOntByOdp','dashboardOntByProductClass'].forEach(id => {
            const target = $(id);
            if (target) target.replaceChildren();
        });
        if (message) message.textContent = 'Gagal memuat diagram: ' + error.message;
    } finally {
        dashboardOntDistributionLoading = false;
        if (button) button.disabled = false;
    }
}

const dashboardOntDistributionElement = document.getElementById('dashboardOntDistribution');

function openDashboardOntModal(groupType, groupName, statusFilter) {
    const filtered = dashboardOntDistributionDevices.filter(device => {
        if (groupType === 'odp' && device._dashboardOdp !== groupName) return false;
        if (groupType === 'productClass' && device._dashboardProductClass !== groupName) return false;
        if (statusFilter && String(device.status).toLowerCase() !== statusFilter) return false;
        return true;
    });
    const title = groupType === 'odp' ? 'ODP: ' + groupName
        : groupType === 'productClass' ? 'Product Class: ' + groupName
        : 'Seluruh ONT GenieACS';
    $('dashboardOntModalTitle').textContent = title;
    $('dashboardOntModalSubtitle').textContent = 'Daftar perangkat sesuai kelompok diagram' + (statusFilter ? ' · ' + statusFilter.toUpperCase() : '');
    const tbody = $('dashboardOntModalRows');
    tbody.replaceChildren();
    if (!filtered.length) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 7;
        td.className = 'otp-empty';
        td.textContent = 'Tidak ada perangkat pada kelompok ini.';
        tr.appendChild(td);
        tbody.appendChild(tr);
    } else {
        filtered.forEach(device => {
            const tr = document.createElement('tr');
            const values = [
                device.serial_number,
                device.product_class,
                device._dashboardVendor,
                device._dashboardOdp,
                device.status,
                device.rx_power ? String(device.rx_power) + ' dBm' : '-',
                device.last_inform ? new Date(device.last_inform).toLocaleString('id-ID') : '-'
            ];
            values.forEach((value, index) => {
                const td = document.createElement('td');
                if (index === 4) {
                    const badge = document.createElement('span');
                    badge.className = 'otp-status ' + (String(value).toLowerCase() === 'online' ? 'ok' : 'fail');
                    badge.textContent = String(value || '-');
                    td.appendChild(badge);
                } else td.textContent = value === null || value === undefined || value === '' ? '-' : String(value);
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
    }
    $('dashboardOntModalCount').textContent = filtered.length + ' perangkat ONT';
    $('dashboardOntModal').hidden = false;
    document.body.classList.add('dashboard-ont-modal-open');
    $('dashboardOntModalClose').focus();
}
function closeDashboardOntModal() {
    $('dashboardOntModal').hidden = true;
    document.body.classList.remove('dashboard-ont-modal-open');
}
const dashboardOntModalElement = document.getElementById('dashboardOntModal');
if (dashboardOntModalElement && dashboardOntModalElement.parentElement !== document.body) {
    document.body.appendChild(dashboardOntModalElement);
}
if (dashboardOntDistributionElement && dashboardOntModalElement) {
    $('dashboardOntModalClose').addEventListener('click', closeDashboardOntModal);
    dashboardOntModalElement.querySelectorAll('[data-close-ont-modal]').forEach(el => el.addEventListener('click', closeDashboardOntModal));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !dashboardOntModalElement.hidden) closeDashboardOntModal();
    });
    ['dashboardOntGenieacs','dashboardOntByOdp','dashboardOntByProductClass'].forEach(id => {
        const target = $(id);
        target.addEventListener('click', event => {
            const pie = event.target.closest('.dashboard-ont-category-pie');
            if (pie && pie._dashboardSegments) {
                const rect = pie.getBoundingClientRect();
                const dx = event.clientX - (rect.left + rect.width / 2);
                const dy = event.clientY - (rect.top + rect.height / 2);
                let angle = (Math.atan2(dy, dx) * 180 / Math.PI + 90 + 360) % 360;
                const percent = angle / 360 * 100;
                const segment = pie._dashboardSegments.find(item => percent >= item.start && percent < item.end);
                if (segment) openDashboardOntModal(segment.groupType, segment.groupType === 'all' ? '' : segment.name, segment.status);
                return;
            }
        });
        target.addEventListener('keydown', event => {
            if ((event.key === 'Enter' || event.key === ' ') && event.target.matches('[data-ont-group-type]')) {
                event.preventDefault();
                openDashboardOntModal(event.target.dataset.ontGroupType, event.target.dataset.ontGroupName || '');
            }
        });
    });
}

if (dashboardOntDistributionElement) {
    $('dashboardOntDistributionRefresh').addEventListener('click', loadDashboardOntDistribution);
    loadDashboardOntDistribution();
}

/* DASHBOARD ONU MONITORING */
let dashboardOnuData = [];
let dashboardOnuLoading = false;

function dashboardOnuCell(row, value) {
    const cell = document.createElement('td');
    cell.textContent = value === null || value === undefined || value === '' ? '-' : String(value);
    row.appendChild(cell);
}

function dashboardOnuPower(value) {
    if (value === null || value === undefined || value === '') return '-';
    const number = Number(value);
    return Number.isFinite(number) ? number.toFixed(2) + ' dBm' : '-';
}

function renderDashboardOnuRows(filter) {
    const rows = $('dashboardOnuRows');
    const filtered = dashboardOnuData.filter(onu => filter === 'all' || onu.status === filter);
    rows.replaceChildren();

    if (!filtered.length) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 9;
        cell.className = 'otp-empty';
        cell.textContent = 'Tidak ada data ONU untuk kategori ini.';
        row.appendChild(cell);
        rows.appendChild(row);
    } else {
        filtered.forEach(onu => {
            const row = document.createElement('tr');
            dashboardOnuCell(row, onu.onuId);
            dashboardOnuCell(row, onu.name);
            dashboardOnuCell(row, onu.macAddress);
            dashboardOnuCell(row, onu.pon);
            const statusCell = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = 'otp-status ' + (onu.status === 'up' ? 'ok' : onu.status === 'down' ? 'fail' : '');
            badge.textContent = onu.status === 'up' ? 'Online' : onu.status === 'down' ? 'Offline' : 'Tidak diketahui';
            statusCell.appendChild(badge);
            row.appendChild(statusCell);
            dashboardOnuCell(row, onu.version);
            dashboardOnuCell(row, onu.temperature === null ? '-' : Number(onu.temperature).toFixed(2));
            dashboardOnuCell(row, dashboardOnuPower(onu.txPower));
            dashboardOnuCell(row, dashboardOnuPower(onu.rxPower));
            rows.appendChild(row);
        });
    }
    $('dashboardOnuCount').textContent = filtered.length + ' dari ' + dashboardOnuData.length + ' perangkat ONU';
}

function openDashboardOnuModal(filter) {
    const labels = {all:'Seluruh ONU',up:'ONU Online',down:'ONU Offline'};
    $('dashboardOnuTitle').textContent = labels[filter] || labels.all;
    $('dashboardOnuSubtitle').textContent = 'Data perangkat HIOSO OLT sesuai kategori yang dipilih.';
    renderDashboardOnuRows(filter);
    $('dashboardOnuModal').hidden = false;
    document.body.classList.add('dashboard-onu-modal-open');
    $('dashboardOnuClose').focus();
}

function closeDashboardOnuModal() {
    $('dashboardOnuModal').hidden = true;
    document.body.classList.remove('dashboard-onu-modal-open');
}

async function loadDashboardOnus() {
    if (dashboardOnuLoading) return;
    dashboardOnuLoading = true;
    const button = $('dashboardOltRefresh');
    const message = $('dashboardOltMessage');
    button.disabled = true;
    message.textContent = 'Mengambil data ONU dari HIOSO...';
    try {
        const result = await api('/api/admin/hioso/onus');
        if (!result || result.success !== true) throw new Error(result?.message || 'Gagal mengambil data ONU.');
        dashboardOnuData = Array.isArray(result.onus) ? result.onus : [];
        const summary = result.summary || {};
        const total = Number(summary.total ?? dashboardOnuData.length) || 0;
        const online = Number(summary.online ?? dashboardOnuData.filter(x => x.status === 'up').length) || 0;
        const offline = Number(summary.offline ?? dashboardOnuData.filter(x => x.status === 'down').length) || 0;
        $('dashboardOltTotal').textContent = total;
        $('dashboardOltOnline').textContent = online;
        $('dashboardOltOffline').textContent = offline;
        $('dashboardOltTotalBar').style.width = total ? '100%' : '0%';
        $('dashboardOltOnlineBar').style.width = total ? (online / total * 100) + '%' : '0%';
        $('dashboardOltOfflineBar').style.width = total ? (offline / total * 100) + '%' : '0%';
        message.textContent = 'Data ONU berhasil diperbarui · ' + new Date().toLocaleString('id-ID');
    } catch (error) {
        message.textContent = 'Gagal memuat data ONU: ' + error.message;
        $('dashboardOltTotal').textContent = '—';
        $('dashboardOltOnline').textContent = '—';
        $('dashboardOltOffline').textContent = '—';
    } finally {
        dashboardOnuLoading = false;
        button.disabled = false;
    }
}

// Let modal escape the admin shell stacking context so it can cover the sticky header.
const dashboardOnuModalElement = document.getElementById('dashboardOnuModal');
if (dashboardOnuModalElement && dashboardOnuModalElement.parentElement !== document.body) {
    document.body.appendChild(dashboardOnuModalElement);
}

if (dashboardOnuModalElement && $('dashboardOltRefresh')) {
    $('dashboardOltRefresh').addEventListener('click', loadDashboardOnus);
    document.querySelectorAll('[data-onu-filter]').forEach(button => {
        button.addEventListener('click', () => openDashboardOnuModal(button.dataset.onuFilter));
    });
    const dashboardOnuCloseButton = $('dashboardOnuClose');
    if (dashboardOnuCloseButton) {
        dashboardOnuCloseButton.addEventListener('click', closeDashboardOnuModal);
    }
    dashboardOnuModalElement.querySelectorAll('[data-close-onu-modal]').forEach(el => {
        el.addEventListener('click', closeDashboardOnuModal);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !dashboardOnuModalElement.hidden) closeDashboardOnuModal();
    });
}





// Device Status Refresh memperbarui status perangkat pada halaman ONT.
(async function initDeviceStatusAutoRefresh(){
 const target=document.getElementById('customerResult');
 if(!target || !document.getElementById('customers'))return;
 try{
  const config=await api('/api/admin/settings');
  const minutes=Number(config.ontRefreshIntervals?.deviceStatus??0.5);
  if(!Number.isFinite(minutes)||minutes<0.5)return;
  window.setInterval(()=>{
   if(document.hidden || typeof loadCustomers!=='function')return;
   loadCustomers(customerPage||1);
  },Math.max(30000,minutes*60*1000));
 }catch(error){
  console.warn('Konfigurasi Device Status Refresh tidak dapat dimuat:',error.message);
 }
})();

// Mapping Data Refresh memperbarui daftar profil, pemetaan vendor, dan WiFi Security
// pada halaman pengaturan tanpa menimpa nilai form yang mungkin sedang diedit.
(async function initAcsMappingAutoRefresh(){
 const vendorBody=document.getElementById('acsVendorProfilesBody');
 const wifiBody=document.getElementById('acsWifiSecurityConfigsBody');
 if(!vendorBody && !wifiBody)return;
 try{
  const config=await api('/api/admin/settings');
  const minutes=Number(config.ontRefreshIntervals?.mappingData??5);
  if(!Number.isFinite(minutes)||minutes<0.5)return;
  window.setInterval(()=>{
   if(document.hidden)return;
   if(vendorBody && typeof loadAcsVendorProfiles==='function')loadAcsVendorProfiles();
   if(wifiBody && typeof loadAcsWifiSecurityConfigs==='function')loadAcsWifiSecurityConfigs();
  },Math.max(30000,minutes*60*1000));
 }catch(error){
  console.warn('Konfigurasi Mapping Data Refresh tidak dapat dimuat:',error.message);
 }
})();

// Dashboard Data Refresh memperbarui ringkasan sistem dan data ONU HIOSO
// hanya ketika halaman dashboard sedang aktif.
(async function initDashboardAutoRefresh(){
 const overview=document.getElementById('dashboardOverviewRefresh');
 const olt=document.getElementById('dashboardOltRefresh');
 if(!overview && !olt)return;
 try{
  const config=await api('/api/admin/settings');
  const minutes=Number(config.ontRefreshIntervals?.dashboardData??5);
  if(!Number.isFinite(minutes)||minutes<0.5)return;
  window.setInterval(()=>{
   if(document.hidden)return;
   if(overview && typeof loadDashboardOverview==='function')loadDashboardOverview();
   if(olt && typeof loadDashboardOnus==='function')loadDashboardOnus();
  },Math.max(30000,minutes*60*1000));
 }catch(error){
  console.warn('Konfigurasi dashboard auto refresh tidak dapat dimuat:',error.message);
 }
})();


// Refresh relative Inform ages without reloading the ONT list.
setInterval(updateLastInformLabels,30000);


/* Normalize icon-only action controls consistently across all Admin modules. */
(()=>{
 const iconPaths={
  refresh:'<path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"/>',
  edit:'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
  delete:'<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',
  view:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
  search:'<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/>',
  zoom:'<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5M10.8 7.8v6M7.8 10.8h6"/>',
  add:'<path d="M12 5v14M5 12h14"/>',
  save:'<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
  download:'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
  copy:'<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
  qr:'<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v3M14 20h3M20 20h1"/>',
  code:'<path d="m8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>',
  settings:'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.8 1.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5v.2h-2.6v-.2a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1-1.8-1.8.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H6.3v-2.6h.2a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1 1.8-1.8.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.5v-.2H15v.2a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1 1.8 1.8-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.5 1h.2V14h-.2a1.7 1.7 0 0 0-1.5 1Z"/>'
 };
 const classify=el=>{
  const cls=String(el.className?.baseVal||el.className||'').toLowerCase();
  const meta=[el.title,el.getAttribute('aria-label'),el.dataset.iconAction,el.dataset.action,cls].filter(Boolean).join(' ').toLowerCase();
  if(/(?:^|[\s_-])(delete|trash|hapus|remove)(?:$|[\s_-])|action-delete|btn-delete/.test(meta))return 'delete';
  if(/(?:^|[\s_-])(refresh|reload|sync)(?:$|[\s_-])|connection-refresh|customer-refresh|action-refresh/.test(meta))return 'refresh';
  if(/(?:^|[\s_-])(edit|ubah|pencil)(?:$|[\s_-])|vendor-edit|tag-edit/.test(meta))return 'edit';
  if(/(?:^|[\s_-])(zoom|locate)(?:$|[\s_-])/.test(meta))return 'zoom';
  if(/(?:^|[\s_-])(search|cari)(?:$|[\s_-])/.test(meta))return 'search';
  if(/(?:^|[\s_-])(view|detail|lihat|eye)(?:$|[\s_-])/.test(meta))return 'view';
  if(/(?:^|[\s_-])(download|unduh)(?:$|[\s_-])/.test(meta))return 'download';
  if(/(?:^|[\s_-])(copy|salin)(?:$|[\s_-])/.test(meta))return 'copy';
  if(/(?:^|[\s_-])(add|tambah|plus)(?:$|[\s_-])/.test(meta))return 'add';
  if(/(?:^|[\s_-])(save|simpan)(?:$|[\s_-])/.test(meta))return 'save';
  if(/action-qr|qr/.test(meta))return 'qr';
  if(/action-code|pairing|code/.test(meta))return 'code';
  if(/settings|pengaturan|gear/.test(meta))return 'settings';
  if(/\brefresh\b|↻|⟳|⟲/.test((el.textContent||'').trim().toLowerCase()))return 'refresh';
  if(/🗑|⌫/.test(el.textContent||''))return 'delete';
  if(/✎|✏/.test(el.textContent||''))return 'edit';
  if(/🔍|⌕/.test(el.textContent||''))return 'search';
  if(/👁/.test(el.textContent||''))return 'view';
  return null;
 };
 const selector=[
  '.customer-action','.wa-action-icon:not(.is-active):not(.is-set-active)',
  '.wa-icon-button','.admin-icon-button','.connection-refresh','.customer-refresh',
  '.vendor-edit-btn','.vendor-delete-btn','.dd-tag-action',
  '[data-icon-action]','button[class*="icon-button"]','button[class*="-action-icon"]',
  'a[class*="icon-button"]','a[class*="-action-icon"]'
 ].join(',');
 const apply=()=>{
  document.querySelectorAll(selector).forEach(el=>{
   if(el.dataset.uiIconNormalized==='1')return;
   const action=classify(el);if(!action||!iconPaths[action])return;
   el.dataset.uiIconNormalized='1';el.dataset.uiAction=action;el.classList.add('ui-action-icon');
   if(!el.title)el.title=action;
   if(!el.hasAttribute('aria-label'))el.setAttribute('aria-label',el.title);
   el.innerHTML='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'+iconPaths[action]+'</svg>';
  });
 };
 const start=()=>{apply();new MutationObserver(apply).observe(document.body,{childList:true,subtree:true});};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();


/* One-click application updater (superadmin only; backend enforces authorization). */
(()=>{
 const button=$('applicationUpdateButton');
 const message=$('applicationUpdateMessage');
 const version=$('applicationUpdateVersion');
 if(!button||!message||!version)return;

 const showVersion=data=>{
  if(data.version){
   version.hidden=false;
   version.textContent='Versi '+data.version;
  }
 };

 button.addEventListener('click',async()=>{
  if(!window.confirm('Jalankan update Customer Portal dari GitHub? Proses akan memasang dependency dan menjalankan migrasi database. Pastikan backup database terbaru tersedia.'))return;
  button.disabled=true;
  button.textContent='Memproses...';
  message.textContent='Memeriksa dan memasang pembaruan...';
  version.hidden=true;
  try{
   await api('/api/admin/app-update',{method:'POST',body:JSON.stringify({})});
   const startedAt=Date.now();
   while(Date.now()-startedAt<10*60*1000){
    await new Promise(resolve=>window.setTimeout(resolve,2000));
    const status=await api('/api/admin/app-update/status');
    if(status.status==='success'){
     showVersion(status);
     message.textContent='Update berhasil. Versi aplikasi sekarang sudah diperbarui.';
     showAdminToast('Customer Portal berhasil diperbarui.','success');
     button.disabled=false;
     button.textContent='Update Selesai';
     return;
    }
    if(status.status==='failed'){
     message.textContent='Update gagal. Silakan coba kembali atau hubungi administrator.';
     showAdminToast('Update aplikasi gagal.','error');
     button.disabled=false;
     button.textContent='Periksa & Update';
     return;
    }
    message.textContent='Update sedang berjalan. Mohon tunggu...';
   }
   message.textContent='Update masih diproses. Silakan periksa status kembali beberapa saat lagi.';
   button.disabled=false;
   button.textContent='Periksa Status';
  }catch(error){
   message.textContent='Gagal menjalankan update: '+error.message;
   showAdminToast('Gagal menjalankan update: '+error.message,'error');
   button.disabled=false;
   button.textContent='Periksa & Update';
  }
 });
})();
