const body=document.body;
if(localStorage.taskTheme==='dark')body.classList.add('dark');
document.querySelectorAll('.theme-toggle').forEach(b=>b.addEventListener('click',()=>{body.classList.toggle('dark');localStorage.taskTheme=body.classList.contains('dark')?'dark':'light'}));
const sidebar=document.getElementById('sidebar');
document.getElementById('menuToggle')?.addEventListener('click',()=>sidebar?.classList.toggle('open'));
function showToast(message,error=false){const el=document.getElementById('toast');if(!el)return;el.textContent=message;el.className='toast show'+(error?' error':'');setTimeout(()=>el.className='toast',3200)}
document.querySelectorAll('.ad-complete').forEach((button,index)=>{
 let seconds=10;
 const timer=setInterval(()=>{seconds--;button.textContent=seconds>0?`Wait ${seconds}s`:'Complete Ad';if(seconds<=0){clearInterval(timer);button.disabled=false;}},1000);
});
