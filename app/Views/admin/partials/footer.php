</main>
<script src="<?= base_url('assets/admin/admin.js') . '?v=20261203-fix-missing-dom-queryselectorall1' ?>"></script>
<script>
document.getElementById('mobileMenu')?.addEventListener('click',()=>document.getElementById('adminSidebar')?.classList.toggle('open'));
document.addEventListener('click',e=>{const s=document.getElementById('adminSidebar'),b=document.getElementById('mobileMenu');if(window.innerWidth<=760&&s?.classList.contains('open')&&!s.contains(e.target)&&!b?.contains(e.target))s.classList.remove('open');});
</script>
</body></html>
