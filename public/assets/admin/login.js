async function getCsrfHash(){
 const response=await fetch('/api/config',{credentials:'same-origin'});
 const data=await response.json();
 if(!response.ok||!data.csrfHash)throw new Error('Gagal mengambil token keamanan.');
 return data.csrfHash;
}

document.getElementById('loginForm').addEventListener('submit',async event=>{
 event.preventDefault();

 const message=document.getElementById('loginMsg');
 const button=document.getElementById('loginSubmit');

 message.style.setProperty('color','#ef4444','important');
 message.textContent='Memeriksa akun...';
 button.disabled=true;

 try{
  const csrfHash=await getCsrfHash();

  const response=await fetch('/api/admin/auth/login',{
   method:'POST',
   credentials:'same-origin',
   headers:{
    'Content-Type':'application/json',
    'X-CSRF-TOKEN':csrfHash
   },
   body:JSON.stringify({
    username:document.getElementById('username').value,
    password:document.getElementById('password').value
   })
  });

  const data=await response.json();

  if(!response.ok||data.success===false){
   message.style.setProperty('color','#ef4444','important');
   message.textContent=data.message||'Login gagal.';
   throw new Error('__MESSAGE_SHOWN__');
  }

  const requested=new URLSearchParams(location.search).get('next')||'/admin/dashboard';
  const next=requested.startsWith('/admin/')&&!requested.startsWith('/admin/login')
   ?requested
   :'/admin/dashboard';

  location.replace(next);

 }catch(error){
  if(error.message!=='__MESSAGE_SHOWN__'){
   message.style.setProperty('color','#ef4444','important');
   message.textContent=error.message;
  }
 }finally{
  button.disabled=false;
 }
});

(async()=>{
 try{
  const response=await fetch('/api/admin/status',{credentials:'same-origin'});
  if(response.ok)location.replace('/admin/dashboard');
 }catch(e){}
})();
