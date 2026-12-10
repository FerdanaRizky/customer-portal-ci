</main>
<script src="<?= base_url('assets/admin/admin.js') . '?v=20261208-health-telegram-diagnostics-v1' ?>"></script>
<script>
(function(){
 const sidebar=document.getElementById('adminSidebar');
 const menuButton=document.getElementById('mobileMenu');
 const header=document.querySelector('.admin-global-header');
 const syncSidebarOffset=()=>{
  if(!header)return;
  const height=Math.ceil(header.getBoundingClientRect().height);
  document.documentElement.style.setProperty('--admin-header-height',height+'px');
 };
 syncSidebarOffset();
 if(window.ResizeObserver&&header){new ResizeObserver(syncSidebarOffset).observe(header);}
 window.addEventListener('resize',syncSidebarOffset,{passive:true});
 window.addEventListener('orientationchange',()=>setTimeout(syncSidebarOffset,120),{passive:true});
 menuButton?.addEventListener('click',()=>{syncSidebarOffset();sidebar?.classList.toggle('open');});
 document.addEventListener('click',event=>{
  if(window.innerWidth<=760&&sidebar?.classList.contains('open')&&!sidebar.contains(event.target)&&!menuButton?.contains(event.target))sidebar.classList.remove('open');
 });
})();
</script>

<style>
.app-bottom-footer{padding:18px 12px;text-align:center;color:var(--muted,#718096);font-size:12px;border-top:1px solid var(--border,#e5e7eb);margin-top:24px}
.global-password-wrap{position:relative;display:block;width:100%}
.global-password-wrap input{padding-right:48px!important}
.global-password-toggle{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:34px;height:34px;display:flex;align-items:center;justify-content:center;border:0;border-radius:8px;background:transparent;color:var(--muted,#718096);cursor:pointer}
.global-password-toggle svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.required-field-star{color:#ef4444;font-weight:800;margin-left:4px}
</style>
<footer class="app-bottom-footer">© <?= date('Y') ?> Pesona Data Media · Customer Portal v<?= esc(defined('APP_VERSION') ? APP_VERSION : '2.2.15') ?></footer>
<script>
(function(){
 document.querySelectorAll('input[type="password"]').forEach(input=>{
  if(input.closest('.global-password-wrap')||input.closest('.password-wrap')||input.dataset.passwordEnhanced==='1')return;
  input.dataset.passwordEnhanced='1';
  const wrap=document.createElement('div');wrap.className='global-password-wrap';
  input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);
  const button=document.createElement('button');button.type='button';button.className='global-password-toggle';
  button.setAttribute('aria-label','Tampilkan password');
  const eye='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
  const off='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.2 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.8 10.8 0 0 0 4-.8"/></svg>';
  button.innerHTML=eye;
  button.addEventListener('click',()=>{const reveal=input.type==='password';input.type=reveal?'text':'password';button.innerHTML=reveal?off:eye;button.setAttribute('aria-label',reveal?'Sembunyikan password':'Tampilkan password');});
  wrap.appendChild(button);
 });
 document.querySelectorAll('input[required],select[required],textarea[required]').forEach(input=>{
  if(!input.id)return;
  const label=document.querySelector('label[for="'+CSS.escape(input.id)+'"]');
  if(label&&!label.querySelector('.required-field-star,.required-star')){
   const star=document.createElement('span');star.className='required-field-star';star.textContent='*';label.appendChild(star);
  }
 });
})();
</script>

</body></html>
