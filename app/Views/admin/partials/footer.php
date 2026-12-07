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
</body></html>
